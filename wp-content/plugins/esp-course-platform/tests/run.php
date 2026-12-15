<?php
/**
 * Integration test runner. Run inside WordPress:
 *
 *   wp eval-file wp-content/plugins/esp-course-platform/tests/run.php
 *
 * PayPal is MOCKED here via the pre_http_request filter: these tests prove the
 * plugin's own logic (validation, idempotency, entitlements, invoices, refunds,
 * webhook dedupe/forgery). They do NOT prove the sandbox integration; that needs
 * real sandbox credentials (see docs/PAYPAL_SETUP.md).
 *
 * All test data is created with an "espcp-test" marker and removed at the end.
 *
 * @package ESP\CoursePlatform
 */

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Access\Playback;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Billing\Tax;
use ESP\CoursePlatform\Payments\Checkout;
use ESP\CoursePlatform\Payments\Refunds;
use ESP\CoursePlatform\Payments\Webhooks;
use ESP\CoursePlatform\Support\Csv;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;
use ESP\CoursePlatform\Support\Token;

defined( 'ABSPATH' ) || exit( 1 );

final class ESPCP_T {
	public static int $pass = 0;
	public static array $fail = array();
	public static string $group = '';

	public static function group( string $g ): void {
		self::$group = $g;
		echo "\n## {$g}\n";
	}

	public static function ok( bool $cond, string $name, $detail = '' ): void {
		if ( $cond ) {
			++self::$pass;
			echo "  PASS  {$name}\n";
		} else {
			self::$fail[] = self::$group . ' › ' . $name;
			echo "  FAIL  {$name}" . ( '' !== $detail ? '  → ' . ( is_string( $detail ) ? $detail : wp_json_encode( $detail ) ) : '' ) . "\n";
		}
	}

	public static function eq( $actual, $expected, string $name ): void {
		self::ok( $actual === $expected, $name, array( 'expected' => $expected, 'actual' => $actual ) );
	}

	public static function throws( callable $fn, string $name ): void {
		try {
			$fn();
			self::ok( false, $name, 'no exception' );
		} catch ( \Throwable $e ) {
			self::ok( true, $name );
		}
	}
}

/* ------------------------------------------------------------------ Fake PayPal */

final class ESPCP_FakePayPal {
	public static array $orders = array();
	public static array $calls = array();
	public static array $idem = array();
	public static string $capture_mode = 'ok'; // ok | amount | currency | timeout | declined
	public static bool $verify = true;

	public static function handle( $pre, $args, $url ) {
		if ( ! str_contains( $url, 'paypal.com' ) ) {
			return $pre;
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$key  = $args['headers']['PayPal-Request-Id'] ?? '';
		self::$calls[] = ( $args['method'] ?? 'GET' ) . ' ' . $path;
		if ( '' !== $key && isset( self::$idem[ $key ] ) ) {
			return self::$idem[ $key ]; // PayPal replays the original response.
		}
		$body = isset( $args['body'] ) && is_string( $args['body'] ) ? json_decode( $args['body'], true ) : null;
		$r    = self::route( $path, $body ?? array(), $args );
		if ( '' !== $key && ! is_wp_error( $r ) ) {
			self::$idem[ $key ] = $r;
		}
		return $r;
	}

	private static function res( int $code, array $data ) {
		return array( 'headers' => array(), 'body' => wp_json_encode( $data ), 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array(), 'filename' => null );
	}

	private static function route( string $path, array $body, array $args ) {
		if ( '/v1/oauth2/token' === $path ) {
			return self::res( 200, array( 'access_token' => 'FAKE', 'expires_in' => 32400 ) );
		}
		if ( '/v1/notifications/verify-webhook-signature' === $path ) {
			return self::res( 200, array( 'verification_status' => self::$verify ? 'SUCCESS' : 'FAILURE' ) );
		}
		if ( '/v2/checkout/orders' === $path ) {
			$id                  = 'PP' . strtoupper( substr( md5( uniqid( '', true ) ), 0, 15 ) );
			self::$orders[ $id ] = array( 'id' => $id, 'status' => 'CREATED', 'purchase_units' => $body['purchase_units'] );
			return self::res( 201, self::$orders[ $id ] );
		}
		if ( preg_match( '#^/v2/checkout/orders/([A-Z0-9]+)/capture$#', $path, $m ) ) {
			if ( 'timeout' === self::$capture_mode ) {
				return new WP_Error( 'http_request_failed', 'cURL error 28: timeout' );
			}
			if ( 'declined' === self::$capture_mode ) {
				return self::res( 422, array( 'name' => 'UNPROCESSABLE_ENTITY', 'details' => array( array( 'issue' => 'INSTRUMENT_DECLINED' ) ) ) );
			}
			$o = &self::$orders[ $m[1] ];
			if ( 'COMPLETED' === $o['status'] ) {
				return self::res( 422, array( 'name' => 'UNPROCESSABLE_ENTITY', 'details' => array( array( 'issue' => 'ORDER_ALREADY_CAPTURED' ) ) ) );
			}
			$amt = $o['purchase_units'][0]['amount'];
			if ( 'amount' === self::$capture_mode ) {
				$amt['value'] = '0.01';
			}
			if ( 'currency' === self::$capture_mode ) {
				$amt['currency_code'] = 'JPY';
			}
			$o['status']                                     = 'COMPLETED';
			$o['payer']                                      = array( 'payer_id' => 'BUYER1' );
			$o['purchase_units'][0]['payments']['captures'] = array(
				array( 'id' => 'CAP' . substr( $m[1], 2 ), 'status' => 'COMPLETED', 'amount' => array( 'currency_code' => $amt['currency_code'], 'value' => $amt['value'] ), 'custom_id' => $o['purchase_units'][0]['custom_id'] ),
			);
			return self::res( 201, $o );
		}
		if ( preg_match( '#^/v2/checkout/orders/([A-Z0-9]+)$#', $path, $m ) ) {
			return isset( self::$orders[ $m[1] ] ) ? self::res( 200, self::$orders[ $m[1] ] ) : self::res( 404, array( 'name' => 'RESOURCE_NOT_FOUND' ) );
		}
		if ( preg_match( '#^/v2/payments/captures/([A-Z0-9]+)/refund$#', $path, $m ) ) {
			return self::res( 201, array( 'id' => 'RF' . strtoupper( substr( md5( uniqid( '', true ) ), 0, 12 ) ), 'status' => 'COMPLETED', 'amount' => $body['amount'] ) );
		}
		if ( preg_match( '#^/v2/payments/captures/([A-Z0-9]+)$#', $path, $m ) ) {
			foreach ( self::$orders as $o ) {
				$c = $o['purchase_units'][0]['payments']['captures'][0] ?? null;
				if ( $c && $c['id'] === $m[1] ) {
					$c['supplementary_data'] = array( 'related_ids' => array( 'order_id' => $o['id'] ) );
					return self::res( 200, $c );
				}
			}
			return self::res( 404, array( 'name' => 'RESOURCE_NOT_FOUND' ) );
		}
		return self::res( 404, array( 'name' => 'NOT_MOCKED', 'path' => $path ) );
	}
}

/* ------------------------------------------------------------------ Setup */

global $wpdb;
$started      = microtime( true );
$orig_options = get_option( Settings::OPTION );
$cleanup      = array( 'users' => array(), 'posts' => array(), 'tax_rules' => array() );
$wpdb->query( 'START TRANSACTION' ) && $wpdb->query( 'ROLLBACK' ); // Warm up.

add_filter( 'pre_http_request', array( ESPCP_FakePayPal::class, 'handle' ), 10, 3 );
add_filter( 'pre_wp_mail', '__return_true' ); // Do not send real email during tests.

Settings::update(
	array(
		'paypal.client_id'             => 'test-client',
		'paypal.client_secret'         => 'test-secret',
		'paypal.webhook_id'            => 'WH-TEST',
		'paypal.merchant_id'           => '',
		'paypal.environment'           => 'sandbox',
		'paypal.live_approved'         => 0,
		'paypal.partial_refund_policy' => 'keep_access',
		'tax.enabled'                  => 1,
		'tax.prices_include_tax'       => 0,
		'tax.rounding'                 => 'half_up',
		'general.currency'             => 'EUR',
	)
);
Settings::flush();

$mk_user = static function ( string $tag ) use ( &$cleanup ) {
	$id = wp_insert_user( array( 'user_login' => 'espcp-test-' . $tag . '-' . wp_rand(), 'user_pass' => wp_generate_password( 24 ), 'user_email' => 'espcp-test-' . $tag . wp_rand() . '@example.invalid', 'role' => 'cp_customer' ) );
	$cleanup['users'][] = $id;
	return (int) $id;
};
$mk_video = static function ( string $title, bool $ready = true ) use ( &$cleanup ) {
	$id                 = (int) wp_insert_post( array( 'post_type' => 'cp_video', 'post_status' => 'publish', 'post_title' => 'espcp-test ' . $title ) );
	$cleanup['posts'][] = $id;
	if ( $ready ) {
		Db::insert( 'video_assets', array( 'video_id' => $id, 'uuid' => Db::uuid(), 'status' => 'ready', 'is_current' => 1, 'duration_ms' => 60000, 'renditions' => '[]', 'thumbnails' => '[]', 'created_at' => Db::now(), 'updated_at' => Db::now(), 'ready_at' => Db::now() ) );
	}
	return $id;
};
$mk_package = static function ( string $title, int $price, int $value, string $unit, array $videos ) use ( &$cleanup ) {
	$id                 = (int) wp_insert_post( array( 'post_type' => 'cp_package', 'post_status' => 'publish', 'post_title' => 'espcp-test ' . $title ) );
	$cleanup['posts'][] = $id;
	update_post_meta( $id, '_cp_price_minor', $price );
	update_post_meta( $id, '_cp_currency', 'EUR' );
	update_post_meta( $id, '_cp_duration_value', $value );
	update_post_meta( $id, '_cp_duration_unit', $unit );
	Packages::set_videos( $id, $videos );
	return $id;
};
$billing = array( 'name' => 'Test Buyer', 'email' => 'buyer@example.invalid', 'country' => 'IT', 'region' => '', 'address1' => 'Via Roma 1', 'city' => 'Roma', 'postcode' => '00100', 'company' => '', 'address2' => '', 'tax_id' => '' );

try {
	/* ============================================================== Money */
	ESPCP_T::group( 'Money' );
	ESPCP_T::eq( Money::parse( '12.34', 'EUR' ), 1234, 'parse 12.34 EUR' );
	ESPCP_T::eq( Money::parse( '12', 'EUR' ), 1200, 'parse integer' );
	ESPCP_T::eq( Money::parse( '12.345', 'EUR' ), null, 'reject 3 decimals for EUR' );
	ESPCP_T::eq( Money::parse( '1000', 'JPY' ), 1000, 'JPY has no minor unit' );
	ESPCP_T::eq( Money::parse( '10.5', 'JPY' ), null, 'reject decimals for JPY' );
	ESPCP_T::eq( Money::parse( '-5', 'EUR' ), null, 'reject negative' );
	ESPCP_T::eq( Money::parse( '12,50', 'EUR' ), 1250, 'comma decimal separator' );
	ESPCP_T::eq( Money::parse( '1,234.50', 'EUR' ), null, 'reject thousands separators (ambiguous)' );
	ESPCP_T::eq( Money::parse( '1e3', 'EUR' ), null, 'reject exponent' );
	ESPCP_T::eq( Money::to_decimal( 5, 'EUR' ), '0.05', 'to_decimal 5 cents' );
	ESPCP_T::eq( Money::div_round( 5, 2, 'half_up' ), 3, 'half_up 2.5 → 3' );
	ESPCP_T::eq( Money::div_round( 5, 2, 'half_even' ), 2, 'half_even 2.5 → 2' );
	ESPCP_T::eq( Money::div_round( 7, 2, 'half_even' ), 4, 'half_even 3.5 → 4' );
	ESPCP_T::eq( Money::div_round( 9, 4, 'down' ), 2, 'down 2.25 → 2' );

	/* ============================================================== Dates */
	ESPCP_T::group( 'Calendar arithmetic (UTC, end-of-month clamp)' );
	ESPCP_T::eq( Dates::add( '2026-01-31 10:00:00', 1, 'months' ), '2026-02-28 10:00:00', 'Jan 31 + 1 month = Feb 28' );
	ESPCP_T::eq( Dates::add( '2028-01-31 10:00:00', 1, 'months' ), '2028-02-29 10:00:00', 'leap year Feb 29' );
	ESPCP_T::eq( Dates::add( '2026-08-31 00:00:00', 6, 'months' ), '2027-02-28 00:00:00', 'Aug 31 + 6 months = Feb 28' );
	ESPCP_T::eq( Dates::add( '2028-02-29 12:00:00', 1, 'years' ), '2029-02-28 12:00:00', 'Feb 29 + 1 year = Feb 28' );
	ESPCP_T::eq( Dates::add( '2026-03-15 08:30:00', 6, 'months' ), '2026-09-15 08:30:00', 'mid-month 6 months' );
	ESPCP_T::eq( Dates::add( '2026-12-31 23:59:59', 10, 'days' ), '2027-01-10 23:59:59', 'days across year end' );

	/* ============================================================== Tax */
	ESPCP_T::group( 'Tax' );
	$vat  = array( 'id' => 1, 'label' => 'VAT', 'country' => 'IT', 'region' => '*', 'rate_ppm' => 220000, 'exempt_with_tax_id' => 0, 'exempt_note' => '' );
	$r    = Tax::compute( 10000, array( $vat ), $billing, false, 'half_up' );
	ESPCP_T::eq( array( $r['taxable_minor'], $r['tax_minor'], $r['total_minor'] ), array( 10000, 2200, 12200 ), 'exclusive 22% on 100.00' );
	$r = Tax::compute( 12200, array( $vat ), $billing, true, 'half_up' );
	ESPCP_T::eq( array( $r['taxable_minor'], $r['tax_minor'], $r['total_minor'] ), array( 10000, 2200, 12200 ), 'inclusive 22% from 122.00' );
	$r = Tax::compute( 999, array( $vat ), $billing, true, 'half_up' );
	ESPCP_T::eq( $r['total_minor'], 999, 'inclusive: customer pays exactly the shown price (9.99)' );
	$gst = array( 'id' => 2, 'label' => 'GST', 'country' => 'CA', 'region' => '*', 'rate_ppm' => 50000, 'exempt_with_tax_id' => 0, 'exempt_note' => '' );
	$pst = array( 'id' => 3, 'label' => 'PST', 'country' => 'CA', 'region' => 'BC', 'rate_ppm' => 70000, 'exempt_with_tax_id' => 0, 'exempt_note' => '' );
	$r   = Tax::compute( 1999, array( $gst, $pst ), $billing, false, 'half_up' );
	ESPCP_T::eq( array( $r['components'][0]['tax_minor'], $r['components'][1]['tax_minor'], $r['total_minor'] ), array( 100, 140, 2239 ), 'two components, per-component rounding' );
	$rc = array( 'id' => 4, 'label' => 'VAT', 'country' => 'DE', 'region' => '*', 'rate_ppm' => 190000, 'exempt_with_tax_id' => 1, 'exempt_note' => 'Reverse charge' );
	$r  = Tax::compute( 10000, array( $rc ), array_merge( $billing, array( 'tax_id' => 'DE123' ) ), false, 'half_up' );
	ESPCP_T::ok( 0 === $r['tax_minor'] && in_array( 'Reverse charge', $r['notes'], true ), 'exempt with tax ID adds note, no tax' );
	ESPCP_T::eq( Tax::parse_rate( '22' ), 220000, 'parse rate 22' );
	ESPCP_T::eq( Tax::parse_rate( '7.25' ), 72500, 'parse rate 7.25' );
	ESPCP_T::eq( Tax::parse_rate( '101' ), null, 'reject rate > 100' );
	$rule_id                  = Tax::save_rule( array( 'label' => 'espcp-test VAT', 'tax_class' => 'standard', 'country' => 'IT', 'region' => '*', 'rate_ppm' => 220000, 'priority' => 1, 'exempt_with_tax_id' => 0, 'exempt_note' => '', 'effective_from' => null, 'effective_to' => null, 'active' => 1 ) );
	$cleanup['tax_rules'][] = $rule_id;
	$rules                    = Tax::rules_for( 'standard', 'IT', '' );
	ESPCP_T::ok( in_array( $rule_id, array_map( 'intval', array_column( $rules, 'id' ) ), true ), 'stored rule matches IT' );
	ESPCP_T::ok( ! in_array( $rule_id, array_map( 'intval', array_column( Tax::rules_for( 'standard', 'FR', '' ), 'id' ) ), true ), 'IT rule does not match FR' );

	/* ============================================================== Token & paths */
	ESPCP_T::group( 'Media tokens and path whitelist' );
	$asset = str_repeat( 'a', 32 );
	$tok   = Token::issue( array( 'a' => $asset, 's' => 'sess', 'u' => 1, 'e' => time() + 300 ) );
	ESPCP_T::ok( is_array( Token::verify( $tok ) ), 'valid token verifies' );
	ESPCP_T::eq( Token::verify( $tok, time() + 301 ), null, 'expired token rejected' );
	$parts    = explode( '.', $tok );
	$parts[1] = espcp_b64url( wp_json_encode( array( 'a' => $asset, 's' => 'sess', 'u' => 2, 'e' => time() + 9999 ) ) );
	ESPCP_T::eq( Token::verify( implode( '.', $parts ) ), null, 'tampered claims rejected' );
	ESPCP_T::eq( espcp_token_verify( $tok, 'wrong-secret' ), null, 'wrong secret rejected' );
	$p = espcp_media_path( '/cp-media/' . $asset . '/720p/seg_00001.ts' );
	ESPCP_T::eq( $p['file'] ?? null, 'hls/' . $asset . '/720p/seg_00001.ts', 'segment path maps into hls/' );
	ESPCP_T::eq( ( espcp_media_path( '/cp-media/' . $asset . '/enc.key' ) )['file'] ?? null, 'keys/' . $asset . '.key', 'key path maps into keys/' );
	foreach ( array( '/cp-media/' . $asset . '/../keys/x.key', '/cp-media/' . $asset . '/%2e%2e/secret/media.key', '/cp-media/' . $asset . '/720p/../../x', '/cp-media/' . $asset . '/master.m3u8/../../secret', '/cp-media/ABC/master.m3u8', '/cp-media/' . $asset . '/source.mp4' ) as $bad ) {
		ESPCP_T::eq( espcp_media_path( $bad ), null, 'blocked: ' . $bad );
	}
	ESPCP_T::throws( static fn() => Storage::path( '../wp-config.php' ), 'Storage::path rejects ..' );

	ESPCP_T::group( 'CSV formula injection' );
	ESPCP_T::eq( Csv::cell( '=HYPERLINK("x")' ), "'=HYPERLINK(\"x\")", '= prefixed' );
	ESPCP_T::eq( Csv::cell( '+cmd|x' ), "'+cmd|x", '+ prefixed' );
	ESPCP_T::eq( Csv::cell( '-cmd' ), "'-cmd", '- prefixed' );
	ESPCP_T::eq( Csv::cell( '-12.50' ), '-12.50', 'negative numbers stay numeric' );
	ESPCP_T::eq( Csv::cell( '@SUM' ), "'@SUM", '@ prefixed' );
	ESPCP_T::eq( Csv::cell( 'plain' ), 'plain', 'plain untouched' );

	/* ============================================================== Entitlements */
	ESPCP_T::group( 'Packages, mapping and entitlements' );
	$v1   = $mk_video( 'Intro' );
	$v2   = $mk_video( 'Shared lesson' );
	$v3   = $mk_video( 'Other only' );
	$pA   = $mk_package( 'A', 10000, 6, 'months', array( $v1, $v2 ) );
	$pB   = $mk_package( 'B', 20000, 1, 'years', array( $v2, $v3 ) );
	$alice = $mk_user( 'alice' );
	$bob   = $mk_user( 'bob' );
	ESPCP_T::eq( array_map( 'intval', array_column( Packages::videos( $pA ), 'id' ) ), array( $v1, $v2 ), 'package A video order' );
	ESPCP_T::ok( in_array( $pA, ESP\CoursePlatform\Media\Assets::package_ids( $v2 ), true ) && in_array( $pB, ESP\CoursePlatform\Media\Assets::package_ids( $v2 ), true ), 'video shared by two packages (many-to-many)' );
	ESPCP_T::eq( Playback::authorise( 0, $v1 )['code'], 'login_required', 'anonymous → login_required' );
	ESPCP_T::eq( Playback::authorise( $alice, $v1 )['code'], 'purchase_required', 'no purchase → purchase_required' );

	$e1 = Entitlements::grant_complimentary( $alice, $pA, 6, 'months', 'test', 1 );
	ESPCP_T::eq( Playback::authorise( $alice, $v1 )['code'], 'ok', 'access after grant' );
	ESPCP_T::eq( Playback::authorise( $alice, $v2 )['code'], 'ok', 'shared video accessible via A' );
	ESPCP_T::eq( Playback::authorise( $alice, $v3 )['code'], 'purchase_required', 'video only in B not accessible' );
	ESPCP_T::eq( Playback::authorise( $bob, $v1 )['code'], 'purchase_required', 'other user has no access (cross-user)' );
	$row1 = Db::row( 'entitlements', $e1 );
	$e2   = Entitlements::grant_complimentary( $alice, $pA, 6, 'months', 'renewal', 1 );
	$row2 = Db::row( 'entitlements', $e2 );
	ESPCP_T::eq( $row2['starts_at'], $row1['expires_at'], 'renewal stacks from current expiry' );
	ESPCP_T::eq( $row2['expires_at'], Dates::add( $row1['expires_at'], 6, 'months' ), 'stacked expiry = +6 calendar months' );

	// Expired row does not grant access.
	Db::update( 'entitlements', array( 'starts_at' => Db::now( -400 * DAY_IN_SECONDS ), 'expires_at' => Db::now( -1 ) ), array( 'id' => $e1 ) );
	Db::update( 'entitlements', array( 'status' => 'revoked' ), array( 'id' => $e2 ) );
	ESPCP_T::eq( Playback::authorise( $alice, $v1 )['code'], 'purchase_required', 'expired + revoked → no access' );
	Entitlements::restore( $e2, 'restore test', 1 );
	Db::update( 'entitlements', array( 'starts_at' => Db::now( -60 ) ), array( 'id' => $e2 ) );
	ESPCP_T::eq( Playback::authorise( $alice, $v1 )['code'], 'ok', 'restored access works' );

	// Removing a video from the package removes access immediately.
	Packages::set_videos( $pA, array( $v2 ) );
	ESPCP_T::eq( Playback::authorise( $alice, $v1 )['code'], 'not_available', 'video removed from package → no access' );
	Packages::set_videos( $pA, array( $v1, $v2 ) );

	ESPCP_T::group( 'Locks and sequences' );
	$a = Lock::next_sequence( 'espcp-test-seq' );
	$b = Lock::next_sequence( 'espcp-test-seq' );
	ESPCP_T::eq( $b, $a + 1, 'sequence increments by one' );
	ESPCP_T::ok( Lock::acquire( 'espcp-test-lock', 30, 0 ), 'acquire free lock' );
	$other = new ReflectionClass( Lock::class );
	$held  = $other->getProperty( 'held' );
	$saved = $held->getValue();
	$held->setValue( null, array() ); // Simulate a second process (no knowledge of the first holder).
	ESPCP_T::ok( ! Lock::acquire( 'espcp-test-lock', 30, 0.2 ), 'second holder blocked' );
	$held->setValue( null, $saved );
	Lock::release( 'espcp-test-lock' );

	/* ============================================================== Checkout (mocked PayPal) */
	ESPCP_T::group( 'Checkout with mocked PayPal' );
	$buyer = $mk_user( 'buyer' );
	$start = Checkout::start( $buyer, $pA, $billing );
	$order = Orders::get( $start['order_id'] );
	ESPCP_T::eq( $order['status'], 'awaiting_payment', 'order awaiting payment after create' );
	ESPCP_T::eq( (int) $order['total_minor'], 12200, 'server-side total with 22% IT VAT' );
	ESPCP_T::ok( (bool) preg_match( '/^CP-\d{8}-\d+$/', $order['number'] ), 'order number format', $order['number'] );
	$pp = ESPCP_FakePayPal::$orders[ $start['paypal_order_id'] ];
	ESPCP_T::eq( $pp['purchase_units'][0]['amount']['value'], '122.00', 'PayPal amount sent from server data' );
	ESPCP_T::eq( $pp['purchase_units'][0]['custom_id'], (string) $order['id'], 'custom_id ties PayPal order to local order' );
	ESPCP_T::eq( Playback::authorise( $buyer, $v1 )['code'], 'purchase_required', 'no access before capture' );

	$fresh = Checkout::capture( $order['id'] );
	ESPCP_T::eq( $fresh['status'], 'paid', 'captured → paid' );
	ESPCP_T::eq( Playback::authorise( $buyer, $v1 )['code'], 'ok', 'access granted after verified capture' );
	$again = Checkout::capture( $order['id'] );
	ESPCP_T::eq( $again['status'], 'paid', 'second capture call is a no-op' );
	$ents = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::table( 'entitlements' ) . ' WHERE order_id = %d', $order['id'] ) ); // phpcs:ignore
	ESPCP_T::eq( (int) $ents, 1, 'exactly one entitlement per paid item' );
	$pays = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::table( 'payments' ) . ' WHERE order_id = %d', $order['id'] ) ); // phpcs:ignore
	ESPCP_T::eq( (int) $pays, 1, 'exactly one payment row' );
	$inv = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'invoices' ) . ' WHERE order_id = %d', $order['id'] ), ARRAY_A ); // phpcs:ignore
	ESPCP_T::ok( (bool) $inv, 'invoice issued for paid order' );
	ESPCP_T::eq( (int) $inv['total_minor'], 12200, 'invoice total matches order' );
	ESPCP_T::ok( Invoices::can_access( 'invoice', (int) $inv['id'], $buyer ), 'buyer can download own invoice' );
	ESPCP_T::ok( ! Invoices::can_access( 'invoice', (int) $inv['id'], $bob ), 'other customer cannot download invoice' );
	ESPCP_T::eq( Invoices::create_for_order( (int) $order['id'] ), (int) $inv['id'], 'invoice creation is idempotent' );

	// Re-fulfil directly (e.g. webhook + browser racing) stays idempotent.
	$cap = Checkout::extract_capture( ESPCP_FakePayPal::$orders[ $start['paypal_order_id'] ] );
	Orders::fulfil( (int) $order['id'], Checkout::capture_fields( $cap, ESPCP_FakePayPal::$orders[ $start['paypal_order_id'] ] ) );
	ESPCP_T::eq( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::table( 'entitlements' ) . ' WHERE order_id = %d', $order['id'] ) ), 1, 'duplicate fulfil does not double access' ); // phpcs:ignore

	// PDF generation (Dompdf).
	try {
		$file = Storage::path( Invoices::generate_pdf( 'invoice', (int) $inv['id'] ) );
		ESPCP_T::ok( is_file( $file ) && '%PDF' === substr( (string) file_get_contents( $file ), 0, 4 ), 'invoice PDF generated' );
		ESPCP_T::ok( str_starts_with( $file, Storage::root() ), 'invoice PDF stored in private storage' );
	} catch ( \Throwable $e ) {
		ESPCP_T::ok( false, 'invoice PDF generated', $e->getMessage() );
	}

	ESPCP_T::group( 'Payment verification failures' );
	foreach ( array( 'amount' => 'amount_mismatch', 'currency' => 'currency_mismatch' ) as $mode => $why ) {
		ESPCP_FakePayPal::$capture_mode = $mode;
		$s = Checkout::start( $buyer, $pB, $billing );
		$o = Checkout::capture( $s['order_id'] );
		ESPCP_T::ok( 'failed' === $o['status'] && str_contains( (string) $o['flags'], 'verification_failed' ), "{$mode} mismatch → failed, flagged" );
		ESPCP_T::eq( Playback::authorise( $buyer, $v3 )['code'], 'purchase_required', "{$mode} mismatch grants no access" );
	}
	ESPCP_FakePayPal::$capture_mode = 'timeout';
	$s = Checkout::start( $buyer, $pB, $billing );
	$o = Checkout::capture( $s['order_id'] );
	ESPCP_T::eq( $o['status'], 'capture_uncertain', 'transport timeout → capture_uncertain (reconciled later)' );
	ESPCP_FakePayPal::$capture_mode = 'declined';
	$s2 = Checkout::start( $buyer, $pB, $billing );
	ESPCP_T::throws( static fn() => Checkout::capture( $s2['order_id'] ), 'INSTRUMENT_DECLINED surfaces to the buyer' );
	ESPCP_T::eq( Orders::get( $s2['order_id'] )['status'], 'awaiting_payment', 'declined order stays open for another funding source' );
	ESPCP_FakePayPal::$capture_mode = 'ok';
	// Reconciler resolves the uncertain capture: PayPal really captured it.
	ESPCP_FakePayPal::$orders[ $s['paypal_order_id'] ]['status'] = 'APPROVED';
	Db::update( 'orders', array( 'updated_at' => Db::now( -3600 ) ), array( 'id' => $s['order_id'] ) );
	\ESP\CoursePlatform\Payments\Reconciler::run();
	ESPCP_T::eq( Orders::get( $s['order_id'] )['status'], 'paid', 'reconciler completes uncertain capture' );
	ESPCP_T::eq( Playback::authorise( $buyer, $v3 )['code'], 'ok', 'access after reconciliation' );

	/* ============================================================== Webhooks */
	ESPCP_T::group( 'Webhooks' );
	$hdr  = array( 'paypal-auth-algo' => 'SHA256withRSA', 'paypal-cert-url' => 'https://api.sandbox.paypal.com/cert.pem', 'paypal-transmission-id' => 't1', 'paypal-transmission-sig' => 'sig', 'paypal-transmission-time' => gmdate( 'c' ) );
	$evt  = wp_json_encode( array( 'id' => 'WH-espcp-test-' . wp_rand(), 'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => array( 'id' => $cap['id'] ) ) );
	ESPCP_FakePayPal::$verify = false;
	ESPCP_T::eq( Webhooks::receive( $hdr, $evt ), 401, 'forged event (signature fails) → 401' );
	ESPCP_T::eq( Webhooks::receive( array_merge( $hdr, array( 'paypal-cert-url' => 'https://evil.example/cert.pem' ) ), $evt ), 401, 'non-PayPal cert URL → 401' );
	ESPCP_FakePayPal::$verify = true;
	ESPCP_T::eq( Webhooks::receive( $hdr, $evt ), 200, 'verified event processed' );
	ESPCP_T::eq( Webhooks::receive( $hdr, $evt ), 200, 'duplicate delivery acknowledged' );
	$n = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . Schema::table( 'payment_events' ) . ' WHERE event_id = %s', json_decode( $evt, true )['id'] ) ); // phpcs:ignore
	ESPCP_T::eq( (int) $n, 1, 'event stored once' );
	ESPCP_T::eq( Webhooks::receive( $hdr, '{"nope":1}' ), 400, 'malformed event → 400' );

	/* ============================================================== Refunds */
	ESPCP_T::group( 'Refunds and credit notes' );
	$rid = Refunds::issue( (int) $order['id'], 2000, 'partial test', 1 );
	$o   = Orders::get( $order['id'] );
	ESPCP_T::eq( $o['status'], 'partially_refunded', 'partial refund → partially_refunded' );
	ESPCP_T::eq( Playback::authorise( $buyer, $v1 )['code'], 'ok', 'keep_access policy: partial refund keeps access' );
	$cn = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'credit_notes' ) . ' WHERE refund_id = %d', $rid ), ARRAY_A ); // phpcs:ignore
	ESPCP_T::ok( $cn && 2000 === (int) $cn['total_minor'], 'credit note for partial refund' );
	ESPCP_T::ok( $cn && (int) $cn['tax_minor'] > 0 && (int) $cn['tax_minor'] < 2000, 'credit note tax proportional', $cn['tax_minor'] ?? null );
	ESPCP_T::throws( static fn() => Refunds::issue( (int) $order['id'], 999999, 'too much', 1 ), 'refund above remaining rejected' );
	$same = Refunds::record( (int) $order['id'], (string) Db::row( 'refunds', $rid )['provider_refund_id'], 2000, 'EUR', 'refund', 'dup webhook' );
	ESPCP_T::eq( $same, $rid, 'refund webhook for an existing refund is idempotent' );
	Refunds::issue( (int) $order['id'], null, 'rest', 1 );
	ESPCP_T::eq( Orders::get( $order['id'] )['status'], 'refunded', 'full refund → refunded' );
	ESPCP_T::eq( Playback::authorise( $buyer, $v1 )['code'], 'purchase_required', 'full refund revokes access' );
	ESPCP_T::throws( static fn() => Refunds::issue( (int) $order['id'], 100, 'more', 1 ), 'cannot refund a fully refunded order' );

	ESPCP_T::group( 'Invoice numbering' );
	$nums = $wpdb->get_col( 'SELECT number FROM ' . Schema::table( 'invoices' ) ); // phpcs:ignore
	ESPCP_T::eq( count( $nums ), count( array_unique( $nums ) ), 'invoice numbers unique' );
	$x = Invoices::allocate_number( 'TST-{Y}-', 'espcp-test' );
	$y = Invoices::allocate_number( 'TST-{Y}-', 'espcp-test' );
	ESPCP_T::ok( $x !== $y && (int) substr( $y, -5 ) === (int) substr( $x, -5 ) + 1, 'sequential allocation', array( $x, $y ) );

	/* ============================================================== Basic hosting */
	ESPCP_T::group( 'Basic hosting (no FFmpeg)' );
	$bh_dev = Settings::get( 'stream.dev_php_delivery' );
	$bh_del = Settings::get( 'stream.delivery' );
	Settings::update( array( 'stream.basic_hosting' => 1, 'stream.delivery' => 'xsendfile', 'stream.dev_php_delivery' => 0, 'stream.rate_playback_per_min' => 100 ) );
	Settings::flush();
	ESPCP_T::ok( null !== \ESP\CoursePlatform\Media\BasicHosting::validate_ext( 'mov' ), 'MOV upload refused (needs FFmpeg)' );
	ESPCP_T::ok( null === \ESP\CoursePlatform\Media\BasicHosting::validate_ext( 'mp4' ), 'MP4 upload allowed' );
	ESPCP_T::ok( \ESP\CoursePlatform\Media\DevDelivery::enabled() && ! \ESP\CoursePlatform\Media\DevDelivery::dev_flag(), 'PHP delivery active without the development flag' );
	ESPCP_T::ok( ! \ESP\CoursePlatform\Media\ApacheDelivery::enabled(), 'Apache X-Sendfile rule not used in Basic hosting' );
	$vb   = $mk_video( 'Basic', false );
	$buid = Db::uuid();
	$baid = Db::insert( 'video_assets', array( 'video_id' => $vb, 'uuid' => $buid, 'status' => 'queued', 'source_name' => $buid . '.mp4', 'is_current' => 0, 'created_at' => Db::now(), 'updated_at' => Db::now() ) );
	\ESP\CoursePlatform\Media\BasicHosting::make_ready( $baid, 0 );
	$bcur = \ESP\CoursePlatform\Media\Assets::current( $vb );
	ESPCP_T::ok( $bcur && \ESP\CoursePlatform\Media\BasicHosting::is_direct( $bcur ), 'upload is ready at once as an original-file asset' );
	$pb   = $mk_package( 'Basic pkg', 1000, 1, 'months', array( $vb ) );
	$dave = $mk_user( 'dave' );
	$bs   = Playback::start( $dave, $vb );
	ESPCP_T::ok( is_wp_error( $bs ), 'no package: playback still refused' );
	Entitlements::grant_complimentary( $dave, $pb, 1, 'months', 'test', 1 );
	$bs = Playback::start( $dave, $vb );
	ESPCP_T::ok( is_array( $bs ) && 'file' === $bs['type'] && str_ends_with( $bs['manifest'], '/' . $buid . '/original.mp4' ), 'with package: player gets the original file URL', is_array( $bs ) ? $bs['manifest'] : $bs->get_error_code() );
	if ( is_array( $bs ) ) {
		Playback::heartbeat( $dave, $bs['session'], 5, 42 );
		ESPCP_T::eq( \ESP\CoursePlatform\Media\Assets::duration( $vb ), 42, 'duration learned from the player' );
		Playback::end( $dave, $bs['session'] );
	}
	ESPCP_T::ok( is_wp_error( Playback::start( $dave, $v1 ) ), 'package scope unchanged (other videos refused)' );
	Settings::update( array( 'stream.basic_hosting' => 0, 'stream.delivery' => $bh_del, 'stream.dev_php_delivery' => $bh_dev ) );
	Settings::flush();
	ESPCP_T::ok( null === \ESP\CoursePlatform\Media\BasicHosting::validate_ext( 'mov' ), 'off: MOV allowed again (FFmpeg converts it)' );

	/* ============================================================== PHP delivery method */
	ESPCP_T::group( 'PHP delivery method (shared hosting)' );
	$pd_url = Settings::get( 'stream.media_base_url' );
	Settings::update( array( 'stream.basic_hosting' => 0, 'stream.delivery' => 'php', 'stream.dev_php_delivery' => 0, 'stream.media_base_url' => 'https://media.example.com/cp-media' ) );
	Settings::flush();
	ESPCP_T::ok( \ESP\CoursePlatform\Media\DevDelivery::enabled() && \ESP\CoursePlatform\Media\DevDelivery::php_method(), 'PHP serves /cp-media' );
	ESPCP_T::ok( ! \ESP\CoursePlatform\Media\DevDelivery::dev_flag(), 'not the development flag (no production blocker)' );
	ESPCP_T::ok( ! \ESP\CoursePlatform\Media\ApacheDelivery::enabled(), 'no Apache X-Sendfile rule written' );
	ESPCP_T::eq( \ESP\CoursePlatform\Support\Token::media_base_url(), home_url( '/cp-media' ), 'media URL stays on this site' );
	ESPCP_T::ok( null === \ESP\CoursePlatform\Media\BasicHosting::validate_ext( 'mov' ), 'MOV allowed (FFmpeg converts it to HLS)' );
	$pd_dev = array_filter( \ESP\CoursePlatform\Admin\Status::checks(), static fn( $c ) => 'Development PHP media delivery off' === $c[0] );
	ESPCP_T::ok( $pd_dev && true === reset( $pd_dev )[1], 'System Status: development check passes' );
	Settings::update( array( 'stream.delivery' => $bh_del, 'stream.media_base_url' => $pd_url ) );
	Settings::flush();

	/* ============================================================== Private storage inside uploads */
	ESPCP_T::group( 'Private storage inside uploads' );
	if ( defined( 'ESPCP_PRIVATE_DIR' ) ) {
		ESPCP_T::ok( true, 'ESPCP_PRIVATE_DIR is set in wp-config.php: storage-setting tests skipped' );
	} else {
		$ps_old = Settings::get( 'storage.private_dir' );
		$ps_up  = wp_get_upload_dir();
		$ps_dir = $ps_up['basedir'] . '/espcp-test-private-' . wp_generate_password( 6, false );
		Settings::update( array( 'storage.private_dir' => $ps_dir ) );
		Settings::flush();
		ESPCP_T::ok( \ESP\CoursePlatform\Support\Storage::ensure(), 'folder created inside uploads' );
		ESPCP_T::ok( ! \ESP\CoursePlatform\Support\Storage::is_outside_webroot(), 'recognised as inside the website' );
		ESPCP_T::eq( \ESP\CoursePlatform\Support\Storage::public_url(), rtrim( $ps_up['baseurl'], '/' ) . '/' . basename( $ps_dir ), 'browser URL worked out for the live check' );
		ESPCP_T::eq( (string) file_get_contents( $ps_dir . '/.htaccess' ), \ESP\CoursePlatform\Support\Storage::HTACCESS, 'deny-all .htaccess written' );
		file_put_contents( $ps_dir . '/.htaccess', "Require all denied\nDeny from all\n" );
		\ESP\CoursePlatform\Support\Storage::ensure();
		ESPCP_T::eq( (string) file_get_contents( $ps_dir . '/.htaccess' ), \ESP\CoursePlatform\Support\Storage::HTACCESS, 'old .htaccess upgraded' );
		ESPCP_T::ok( is_dir( $ps_dir . '/keys' ) && is_dir( $ps_dir . '/hls' ), 'sub-folders created' );
		Settings::update( array( 'storage.private_dir' => $ps_old ) );
		Settings::flush();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $ps_dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST ) as $ps_f ) {
			$ps_f->isDir() ? rmdir( $ps_f->getPathname() ) : unlink( $ps_f->getPathname() );
		}
		rmdir( $ps_dir );
	}

	/* ============================================================== Playback sessions */
	ESPCP_T::group( 'Playback sessions' );
	$carol = $mk_user( 'carol' );
	Entitlements::grant_complimentary( $carol, $pA, 1, 'months', 'test', 1 );
	Settings::update( array( 'stream.max_sessions' => 1, 'stream.session_policy' => 'deny_new', 'stream.rate_playback_per_min' => 100 ) );
	Settings::flush();
	$s1 = Playback::start( $carol, $v1 );
	ESPCP_T::ok( is_array( $s1 ) && ! empty( $s1['session'] ), 'first stream starts', is_wp_error( $s1 ) ? $s1->get_error_code() : '' );
	$s2 = Playback::start( $carol, $v2 );
	ESPCP_T::ok( is_wp_error( $s2 ), 'deny_new: second concurrent stream refused' );
	if ( is_array( $s1 ) ) {
		ESPCP_T::ok( ! isset( $s1['token'] ), 'token is not exposed to JavaScript (HttpOnly cookie only)' );
		ESPCP_T::ok( $s1['expires_in'] > 0 && $s1['expires_in'] <= 300, 'token TTL ≤ 300 s', $s1['expires_in'] );
		ESPCP_T::ok( ! is_wp_error( Playback::refresh( $carol, $s1['session'] ) ), 'owner can refresh' );
		ESPCP_T::ok( is_wp_error( Playback::refresh( $bob, $s1['session'] ) ), 'another user cannot refresh this session' );
		Playback::end( $carol, $s1['session'] );
	}
	Settings::update( array( 'stream.session_policy' => 'replace_oldest' ) );
	Settings::flush();
	$s3 = Playback::start( $carol, $v1 );
	$s4 = Playback::start( $carol, $v2 );
	ESPCP_T::ok( is_array( $s4 ), 'replace_oldest: new stream allowed' );
	if ( is_array( $s3 ) ) {
		ESPCP_T::ok( is_wp_error( Playback::heartbeat( $carol, $s3['session'], 10, 60 ) ), 'replaced stream stops on next heartbeat' );
	}
	// Token never outlives the entitlement.
	$dave = $mk_user( 'dave' );
	$de   = Entitlements::grant_complimentary( $dave, $pA, 1, 'months', 'test', 1 );
	Db::update( 'entitlements', array( 'expires_at' => Db::now( 90 ) ), array( 'id' => $de ) );
	$s5 = Playback::start( $dave, $v1 );
	if ( is_array( $s5 ) ) {
		ESPCP_T::ok( $s5['expires_in'] <= 91, 'token expiry capped at entitlement expiry', $s5['expires_in'] );
	} else {
		ESPCP_T::ok( is_array( $s5 ), 'short entitlement stream starts', is_wp_error( $s5 ) ? $s5->get_error_code() : '' );
	}

	/* ============================================================== Multilingual (Polylang) */
	ESPCP_T::group( 'Multilingual (Polylang)' );
	$ml_title = get_post_field( 'post_title', $pA );
	if ( ! function_exists( 'pll_languages_list' ) ) {
		ESPCP_T::ok( ! \ESP\CoursePlatform\Support\I18n::multilingual() && \ESP\CoursePlatform\Frontend\Pages::id( 'checkout' ) === \ESP\CoursePlatform\Frontend\Pages::base_id( 'checkout' ) && $ml_title === Packages::get( $pA )['title'], 'without Polylang nothing changes' );
		// Minimal Polylang stand-in: EN default + IT, translation groups kept in a global.
		$GLOBALS['espcp_t_lang']   = 'en';
		$GLOBALS['espcp_t_groups'] = array();
		function pll_current_language( $f = 'slug' ) { return $GLOBALS['espcp_t_lang']; }
		function pll_default_language( $f = 'slug' ) { return 'en'; }
		function pll_languages_list( $a = array() ) { $f = $a['fields'] ?? 'slug'; return 'name' === $f ? array( 'English', 'Italiano' ) : ( 'locale' === $f ? array( 'en_US', 'it_IT' ) : array( 'en', 'it' ) ); }
		function pll_translate_string( $s, $l ) { return ( 'it' === $l && 'Video packages' === $s ) ? 'Pacchetti video' : $s; }
		function pll_is_translated_post_type( $t ) { return in_array( $t, array( 'cp_package', 'cp_video' ), true ); }
		function pll_get_post( $id, $l ) { return $GLOBALS['espcp_t_groups'][ $id ][ $l ] ?? false; }
		$ml_tr = static function ( int $en, array $args ) use ( &$cleanup ) {
			$it = (int) wp_insert_post( $args + array( 'post_status' => 'publish', 'post_type' => get_post_type( $en ) ) );
			$cleanup['posts'][] = $it;
			$GLOBALS['espcp_t_groups'][ $en ] = $GLOBALS['espcp_t_groups'][ $it ] = array( 'en' => $en, 'it' => $it );
			return $it;
		};
		$pA_it = $ml_tr( $pA, array( 'post_title' => 'Pacchetto A', 'post_excerpt' => 'Breve' ) );
		$v1_it = $ml_tr( $v1, array( 'post_title' => 'Lezione uno' ) );
		ESPCP_T::eq( Packages::canonical( $pA_it ), $pA, 'Italian package (made with +) points to the English one' );
		ESPCP_T::eq( Packages::get( $pA )['title'], $ml_title, 'EN shows the English title' );
		ESPCP_T::eq( Packages::get( $pA_it )['id'], $pA, 'orders and access use the English package' );
		ESPCP_T::eq( Packages::get( $pA_it )['price_minor'], (int) get_post_meta( $pA, '_cp_price_minor', true ), 'price shared by every language' );
		ESPCP_T::eq( Packages::videos( $pA_it ), Packages::videos( $pA ), 'same video list in every language' );
		$GLOBALS['espcp_t_lang'] = 'it';
		ESPCP_T::eq( Packages::get( $pA )['title'], 'Pacchetto A', 'IT shows the Italian package title' );
		ESPCP_T::eq( Packages::get( $pA )['excerpt'], 'Breve', 'IT short description' );
		ESPCP_T::eq( Packages::videos( $pA )[0]['title'] ?? '', 'Lezione uno', 'IT video title in the package list' );
		ESPCP_T::eq( Packages::videos( $pA )[0]['id'] ?? 0, $v1, 'video list still plays the English video file' );
		ESPCP_T::eq( \ESP\CoursePlatform\Media\Assets::current( $v1_it )['id'] ?? 0, \ESP\CoursePlatform\Media\Assets::current( $v1 )['id'] ?? -1, 'Italian video uses the English video file' );
		ESPCP_T::eq( \ESP\CoursePlatform\Support\I18n::with_lang( 'it', static fn() => __( 'Video packages', 'esp-course-platform' ) ), 'Pacchetti video', 'labels translated in the customer language (emails, PDF)' );
		$GLOBALS['espcp_t_lang'] = 'en';
		$GLOBALS['espcp_t_groups'] = array();
		ESPCP_T::ok( in_array( 'Log in to watch your courses', \ESP\CoursePlatform\Support\I18n::strings(), true ), 'front-end labels listed for Languages → Translations' );
	} else {
		ESPCP_T::ok( true, 'Polylang is active: multilingual stand-in tests skipped' );
	}
} catch ( \Throwable $e ) {
	ESPCP_T::ok( false, 'UNCAUGHT ' . get_class( $e ), $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine() );
} finally {
	/* ------------------------------------------------------------------ Cleanup */
	$users = array_filter( $cleanup['users'] );
	$posts = array_filter( $cleanup['posts'] );
	if ( $users ) {
		$in = implode( ',', array_map( 'intval', $users ) );
		$order_ids = $wpdb->get_col( 'SELECT id FROM ' . Schema::table( 'orders' ) . " WHERE user_id IN ({$in})" ); // phpcs:ignore
		if ( $order_ids ) {
			$oin = implode( ',', array_map( 'intval', $order_ids ) );
			foreach ( array( 'order_items', 'order_taxes', 'payments', 'refunds', 'payment_events' ) as $t ) {
				$wpdb->query( 'DELETE FROM ' . Schema::table( $t ) . " WHERE order_id IN ({$oin})" ); // phpcs:ignore
			}
			$inv_ids = $wpdb->get_col( 'SELECT id FROM ' . Schema::table( 'invoices' ) . " WHERE order_id IN ({$oin})" ); // phpcs:ignore
			foreach ( $inv_ids as $iid ) {
				$f = Invoices::pdf_file( 'invoice', (int) $iid );
				if ( $f && is_file( $f ) ) {
					wp_delete_file( $f );
				}
			}
			if ( $inv_ids ) {
				$wpdb->query( 'DELETE FROM ' . Schema::table( 'invoice_items' ) . ' WHERE invoice_id IN (' . implode( ',', array_map( 'intval', $inv_ids ) ) . ')' ); // phpcs:ignore
			}
			foreach ( array( 'invoices', 'credit_notes' ) as $t ) {
				$wpdb->query( 'DELETE FROM ' . Schema::table( $t ) . " WHERE order_id IN ({$oin})" ); // phpcs:ignore
			}
			$wpdb->query( 'DELETE FROM ' . Schema::table( 'orders' ) . " WHERE id IN ({$oin})" ); // phpcs:ignore
			$wpdb->query( 'DELETE FROM ' . Schema::table( 'jobs' ) . " WHERE type IN ('invoice_pdf','credit_pdf','email_purchase','email_invoice','email_refund') AND status <> 'running'" ); // phpcs:ignore
		}
		foreach ( array( 'entitlements', 'playback_sessions', 'watch_progress', 'email_logs' ) as $t ) {
			$wpdb->query( 'DELETE FROM ' . Schema::table( $t ) . " WHERE user_id IN ({$in})" ); // phpcs:ignore
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $users as $u ) {
			wp_delete_user( (int) $u );
		}
	}
	foreach ( $posts as $p ) {
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::table( 'video_assets' ) . ' WHERE video_id = %d', $p ) ); // phpcs:ignore
		wp_delete_post( (int) $p, true );
	}
	foreach ( $cleanup['tax_rules'] as $r ) {
		$wpdb->delete( Schema::table( 'tax_rules' ), array( 'id' => (int) $r ) );
	}
	$wpdb->query( 'DELETE FROM ' . Schema::table( 'sequences' ) . " WHERE name LIKE 'espcp-test%'" ); // phpcs:ignore
	$wpdb->query( 'DELETE FROM ' . Schema::table( 'locks' ) . " WHERE name LIKE 'espcp-test%'" ); // phpcs:ignore
	update_option( Settings::OPTION, $orig_options );
	Settings::flush();
	foreach ( array( 'sandbox', 'live' ) as $env ) {
		delete_transient( 'espcp_pp_tok_' . $env . '_' . substr( md5( 'test-client' ), 0, 8 ) );
	}
	remove_filter( 'pre_http_request', array( ESPCP_FakePayPal::class, 'handle' ), 10 );

	$total = ESPCP_T::$pass + count( ESPCP_T::$fail );
	printf( "\n==== %d passed, %d failed, %d total (%.1fs) ====\n", ESPCP_T::$pass, count( ESPCP_T::$fail ), $total, microtime( true ) - $started );
	foreach ( ESPCP_T::$fail as $f ) {
		echo "  ✗ {$f}\n";
	}
	if ( ESPCP_T::$fail ) {
		exit( 1 );
	}
}
