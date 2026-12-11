<?php
/**
 * Plugin settings with defaults. Secrets are encrypted at rest and never echoed.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Settings repository (single autoloaded option, grouped).
 */
final class Settings {

	public const OPTION = 'espcp_settings';

	/** Keys whose values are secrets. */
	public const SECRETS = array( 'paypal.client_secret' );

	/** @var array<string,mixed>|null */
	private static ?array $cache = null;

	/**
	 * Default values, grouped by settings tab.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			// General / storage.
			'general.currency'            => 'EUR',
			'general.allow_registration'  => 1,
			'general.delete_data_on_uninstall' => 0,
			'general.content_policy'      => 'current', // Buyers see current package mappings.
			'storage.private_dir'         => '',
			'storage.max_upload_mb'       => 4096,
			'storage.allowed_types'       => 'mp4,mov,m4v,webm,mkv',
			'media.ffmpeg_path'           => '',
			'media.ffprobe_path'          => '',
			'media.threads'               => 2,
			'media.timeout_s'             => 7200,
			'media.segment_s'             => 6,
			'media.thumb_count'           => 5,
			// Streaming / security.
			'stream.media_base_url'       => '',
			'stream.basic_hosting'        => 0, // 1 = no FFmpeg: play original MP4 files through PHP (Media\BasicHosting).
			'stream.delivery'             => 'nginx', // nginx (auth_request), xsendfile (Apache 2 + mod_xsendfile) or php (shared hosting).
			'stream.token_ttl'            => 300,
			'stream.heartbeat_s'          => 45,
			'stream.max_sessions'         => 2,
			'stream.session_policy'       => 'replace_oldest', // or deny_new.
			'stream.stale_after_s'        => 120,
			'stream.watermark'            => 1,
			'stream.rate_playback_per_min' => 20,
			'stream.dev_php_delivery'     => 0, // DEV ONLY: PHP serves /cp-media when no NGINX.
			// Tax.
			'tax.enabled'                 => 1,
			'tax.prices_include_tax'      => 0,
			'tax.seller_country'          => '',
			'tax.jurisdiction_label'      => '',
			'tax.rounding'                => 'half_up',
			'tax.require_billing_address' => 1,
			'tax.classes'                 => "standard\nreduced\nzero",
			// Invoices.
			'invoice.legal_name'          => '',
			'invoice.trading_name'        => '',
			'invoice.logo_id'             => 0,
			'invoice.address'             => '',
			'invoice.email'               => '',
			'invoice.phone'               => '',
			'invoice.tax_id'              => '',
			'invoice.registration_id'     => '',
			'invoice.prefix'              => 'INV-{Y}-',
			'invoice.padding'             => 5,
			'invoice.credit_prefix'       => 'CN-{Y}-',
			'invoice.date_format'         => 'd/m/Y',
			'invoice.footer'              => '',
			'invoice.terms'               => '',
			'invoice.attach_pdf'          => 1,
			// PayPal.
			'paypal.environment'          => 'sandbox',
			'paypal.client_id'            => '',
			'paypal.client_secret'        => '',
			'paypal.webhook_id'           => '',
			'paypal.merchant_id'          => '',
			'paypal.brand_name'           => '',
			'paypal.live_approved'        => 0,
			'paypal.partial_refund_policy' => 'keep_access', // or revoke.
			'paypal.dispute_policy'       => 'flag', // or suspend.
			// Email.
			'email.from_name'             => '',
			'email.from_address'          => '',
			'email.reminder_days'         => '7,1',
			'email.send_purchase'         => 1,
			'email.send_expiry'           => 1,
			'email.send_refund'           => 1,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	/**
	 * Read one setting. Secrets are decrypted; wp-config constants win.
	 *
	 * @param mixed $fallback Value when unset.
	 * @return mixed
	 */
	public static function get( string $key, $fallback = null ) {
		$const = 'ESPCP_' . strtoupper( str_replace( '.', '_', $key ) );
		if ( defined( $const ) ) {
			return constant( $const );
		}
		$all = self::all();
		if ( ! array_key_exists( $key, $all ) ) {
			return $fallback;
		}
		$value = $all[ $key ];
		if ( in_array( $key, self::SECRETS, true ) && is_string( $value ) && '' !== $value ) {
			return Crypto::decrypt( $value );
		}
		return $value;
	}

	/**
	 * Whether a value is locked by a wp-config constant.
	 */
	public static function is_constant( string $key ): bool {
		return defined( 'ESPCP_' . strtoupper( str_replace( '.', '_', $key ) ) );
	}

	/**
	 * Save a group of values (already sanitised by the caller).
	 *
	 * @param array<string,mixed> $values Values.
	 */
	public static function update( array $values ): void {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		foreach ( $values as $key => $value ) {
			if ( ! array_key_exists( $key, self::defaults() ) ) {
				continue;
			}
			if ( in_array( $key, self::SECRETS, true ) ) {
				if ( '' === $value ) {
					continue; // Empty field keeps the saved secret.
				}
				$value = Crypto::encrypt( (string) $value );
			}
			$stored[ $key ] = $value;
		}
		update_option( self::OPTION, $stored, true );
		self::$cache = null;
	}

	/**
	 * Whether a secret has a stored value (without revealing it).
	 */
	public static function has_secret( string $key ): bool {
		if ( self::is_constant( $key ) ) {
			return '' !== (string) self::get( $key );
		}
		$all = self::all();
		return ! empty( $all[ $key ] );
	}

	/**
	 * Tax classes from the textarea setting.
	 *
	 * @return string[]
	 */
	public static function tax_classes(): array {
		$lines = preg_split( '/\R/', (string) self::get( 'tax.classes' ) );
		$out   = array();
		foreach ( (array) $lines as $line ) {
			$line = sanitize_key( trim( (string) $line ) );
			if ( '' !== $line ) {
				$out[] = $line;
			}
		}
		return $out ? array_values( array_unique( $out ) ) : array( 'standard' );
	}

	/**
	 * Clears the in-memory cache (tests).
	 */
	public static function flush(): void {
		self::$cache = null;
	}
}
