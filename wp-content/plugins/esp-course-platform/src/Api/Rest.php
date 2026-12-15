<?php
/**
 * REST API: course-platform/v1.
 *
 * Authentication: WordPress cookie + X-WP-Nonce (wp_rest). The user is always
 * taken from the session, never from a submitted id.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Api;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Access\Playback;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Media\Library;
use ESP\CoursePlatform\Media\Uploads;
use ESP\CoursePlatform\Payments\Checkout;
use ESP\CoursePlatform\Payments\Webhooks;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\RateLimit;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Storage;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Route registration and handlers.
 */
final class Rest {

	public const NS = 'course-platform/v1';

	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( self::class, 'no_store' ), 10, 3 );
	}

	/**
	 * Authorisation responses must never be cached.
	 */
	public static function no_store( $response, $server, $request ) {
		if ( $response instanceof WP_REST_Response && str_starts_with( (string) $request->get_route(), '/' . self::NS ) ) {
			$response->header( 'Cache-Control', 'no-store, private' );
			$response->header( 'Pragma', 'no-cache' );
		}
		return $response;
	}

	public static function routes(): void {
		$auth    = static fn() => is_user_logged_in() ? true : new WP_Error( 'login_required', __( 'Please log in.', 'esp-course-platform' ), array( 'status' => 401 ) );
		$courses = static fn() => current_user_can( 'cp_manage_courses' );
		$id      = array( 'id' => array( 'validate_callback' => static fn( $v ) => is_numeric( $v ) && (int) $v > 0 ) );

		// Catalogue.
		register_rest_route( self::NS, '/packages', array( 'methods' => 'GET', 'callback' => array( self::class, 'packages' ), 'permission_callback' => '__return_true' ) );

		// Customer data.
		register_rest_route( self::NS, '/videos', array( 'methods' => 'GET', 'callback' => array( self::class, 'my_videos' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/orders', array( 'methods' => 'GET', 'callback' => array( self::class, 'my_orders' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/invoices', array( 'methods' => 'GET', 'callback' => array( self::class, 'my_invoices' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/invoices/(?P<id>\d+)/download', array( 'methods' => 'GET', 'callback' => array( self::class, 'download_invoice' ), 'permission_callback' => $auth, 'args' => $id ) );
		register_rest_route( self::NS, '/credit-notes/(?P<id>\d+)/download', array( 'methods' => 'GET', 'callback' => array( self::class, 'download_credit' ), 'permission_callback' => $auth, 'args' => $id ) );

		// Playback.
		register_rest_route( self::NS, '/playback', array( 'methods' => 'POST', 'callback' => array( self::class, 'playback' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/playback/refresh', array( 'methods' => 'POST', 'callback' => array( self::class, 'playback_refresh' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/playback/heartbeat', array( 'methods' => 'POST', 'callback' => array( self::class, 'playback_heartbeat' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/playback/end', array( 'methods' => 'POST', 'callback' => array( self::class, 'playback_end' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/progress', array( 'methods' => 'POST', 'callback' => array( self::class, 'progress' ), 'permission_callback' => $auth ) );

		// Checkout.
		register_rest_route( self::NS, '/checkout/quote', array( 'methods' => 'POST', 'callback' => array( self::class, 'checkout_quote' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/checkout', array( 'methods' => 'POST', 'callback' => array( self::class, 'checkout_start' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/checkout/capture', array( 'methods' => 'POST', 'callback' => array( self::class, 'checkout_capture' ), 'permission_callback' => $auth ) );
		register_rest_route( self::NS, '/checkout/cancel', array( 'methods' => 'POST', 'callback' => array( self::class, 'checkout_cancel' ), 'permission_callback' => $auth ) );

		// PayPal webhooks (authenticated by signature verification, not cookies).
		register_rest_route( self::NS, '/paypal/webhook', array( 'methods' => 'POST', 'callback' => array( self::class, 'webhook' ), 'permission_callback' => '__return_true' ) );

		// Admin: uploads and video tools.
		register_rest_route( self::NS, '/admin/uploads', array( 'methods' => 'POST', 'callback' => array( self::class, 'upload_start' ), 'permission_callback' => $courses ) );
		register_rest_route(
			self::NS,
			'/admin/uploads/(?P<id>[a-f0-9]{32})',
			array(
				array( 'methods' => 'GET', 'callback' => array( self::class, 'upload_status' ), 'permission_callback' => $courses ),
				array( 'methods' => 'PUT', 'callback' => array( self::class, 'upload_chunk' ), 'permission_callback' => $courses ),
			)
		);
		register_rest_route( self::NS, '/admin/uploads/(?P<id>[a-f0-9]{32})/complete', array( 'methods' => 'POST', 'callback' => array( self::class, 'upload_complete' ), 'permission_callback' => $courses ) );
		register_rest_route( self::NS, '/admin/videos/search', array( 'methods' => 'GET', 'callback' => array( self::class, 'video_search' ), 'permission_callback' => $courses ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/status', array( 'methods' => 'GET', 'callback' => array( self::class, 'video_status' ), 'permission_callback' => $courses, 'args' => $id ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/thumbnail', array( 'methods' => 'POST', 'callback' => array( self::class, 'video_thumbnail' ), 'permission_callback' => $courses, 'args' => $id ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/thumbs/(?P<index>\d+)', array( 'methods' => 'GET', 'callback' => array( self::class, 'video_thumb_file' ), 'permission_callback' => $courses ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/retry', array( 'methods' => 'POST', 'callback' => array( self::class, 'video_retry' ), 'permission_callback' => $courses, 'args' => $id ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/captions', array( 'methods' => 'POST', 'callback' => array( self::class, 'caption_add' ), 'permission_callback' => $courses, 'args' => $id ) );
		register_rest_route( self::NS, '/admin/videos/(?P<id>\d+)/captions/(?P<lang>[a-z0-9-]{2,12})', array( 'methods' => 'DELETE', 'callback' => array( self::class, 'caption_remove' ), 'permission_callback' => $courses ) );
	}

	/* --------------------------------------------------------------------- Catalogue */

	public static function packages(): WP_REST_Response {
		$out = array();
		foreach ( Packages::listed() as $p ) {
			$out[] = self::package_public( $p );
		}
		return new WP_REST_Response( $out );
	}

	/**
	 * @param array<string,mixed> $p Package.
	 * @return array<string,mixed>
	 */
	public static function package_public( array $p ): array {
		$videos = Packages::videos( (int) $p['id'], true );
		return array(
			'id'          => $p['id'],
			'title'       => $p['title'],
			'slug'        => $p['slug'],
			'url'         => $p['url'],
			'excerpt'     => $p['excerpt'],
			'cover'       => get_the_post_thumbnail_url( (int) $p['id'], 'large' ) ?: '',
			'price'       => Money::format( (int) $p['price_minor'], $p['currency'] ),
			'sale_price'  => null !== $p['sale_minor'] ? Money::format( (int) $p['sale_minor'], $p['currency'] ) : null,
			'currency'    => $p['currency'],
			'duration'    => Dates::label( (int) $p['duration_value'], (string) $p['duration_unit'] ),
			'video_count' => count( $videos ),
			'total_s'     => array_sum( array_column( $videos, 'duration' ) ),
			'videos'      => array_map( static fn( $v ) => array( 'title' => $v['title'], 'duration' => $v['duration'], 'thumbnail' => $v['thumbnail'] ), $videos ),
		);
	}

	/* --------------------------------------------------------------------- Customer */

	public static function my_videos(): WP_REST_Response {
		$uid      = get_current_user_id();
		$summary  = Entitlements::summary( $uid );
		$progress = Playback::progress_map( $uid );
		$out      = array();
		foreach ( $summary as $pid => $s ) {
			if ( ! $s['active'] ) {
				continue;
			}
			foreach ( Packages::videos( (int) $pid, true ) as $v ) {
				if ( isset( $out[ $v['id'] ] ) ) {
					continue;
				}
				$p              = $progress[ $v['id'] ] ?? null;
				$out[ $v['id'] ] = array(
					'id'        => $v['id'],
					'title'     => $v['title'],
					'duration'  => $v['duration'],
					'thumbnail' => $v['thumbnail'],
					'ready'     => $v['ready'],
					'position'  => $p ? (int) $p['position_s'] : 0,
					'completed' => $p ? (bool) $p['completed'] : false,
					'url'       => \ESP\CoursePlatform\Frontend\Pages::watch_url( (int) $v['id'] ),
				);
			}
		}
		return new WP_REST_Response( array_values( $out ) );
	}

	public static function my_orders(): WP_REST_Response {
		$out = array();
		foreach ( Orders::for_user( get_current_user_id() ) as $o ) {
			$out[] = array(
				'id'       => (int) $o['id'],
				'number'   => $o['number'],
				'status'   => $o['status'],
				'label'    => Orders::status_label( $o['status'] ),
				'total'    => Money::format( (int) $o['total_minor'], $o['currency'] ),
				'created'  => $o['created_at'],
				'paid_at'  => $o['paid_at'],
			);
		}
		return new WP_REST_Response( $out );
	}

	public static function my_invoices(): WP_REST_Response {
		$out = array();
		foreach ( Invoices::for_user( get_current_user_id() ) as $i ) {
			$out[] = array(
				'id'       => (int) $i['id'],
				'type'     => $i['type'],
				'number'   => $i['number'],
				'total'    => Money::format( (int) $i['total_minor'], $i['currency'] ),
				'issued'   => $i['issued_at'],
				'download' => Invoices::download_url( $i['type'], (int) $i['id'] ),
			);
		}
		return new WP_REST_Response( $out );
	}

	public static function download_invoice( WP_REST_Request $r ) {
		return self::download( 'invoice', (int) $r['id'] );
	}

	public static function download_credit( WP_REST_Request $r ) {
		return self::download( 'credit', (int) $r['id'] );
	}

	private static function download( string $type, int $id ) {
		if ( ! Invoices::can_access( $type, $id, get_current_user_id() ) ) {
			// Same answer for "not yours" and "does not exist".
			return new WP_Error( 'not_found', __( 'Document not found.', 'esp-course-platform' ), array( 'status' => 404 ) );
		}
		Invoices::stream( $type, $id ); // Exits.
		return null;
	}

	/* --------------------------------------------------------------------- Playback */

	public static function playback( WP_REST_Request $r ) {
		$res = Playback::start( get_current_user_id(), absint( $r->get_param( 'video_id' ) ) );
		return is_wp_error( $res ) ? $res : new WP_REST_Response( $res );
	}

	public static function playback_refresh( WP_REST_Request $r ) {
		$res = Playback::refresh( get_current_user_id(), (string) $r->get_param( 'session' ) );
		return is_wp_error( $res ) ? $res : new WP_REST_Response( $res );
	}

	public static function playback_heartbeat( WP_REST_Request $r ) {
		if ( ! RateLimit::hit( 'hb:' . get_current_user_id(), 30, 60 ) ) {
			return new WP_Error( 'rate_limited', __( 'Too many requests.', 'esp-course-platform' ), array( 'status' => 429 ) );
		}
		$res = Playback::heartbeat( get_current_user_id(), (string) $r->get_param( 'session' ), absint( $r->get_param( 'position' ) ), absint( $r->get_param( 'duration' ) ) );
		return is_wp_error( $res ) ? $res : new WP_REST_Response( $res );
	}

	public static function playback_end( WP_REST_Request $r ): WP_REST_Response {
		$uid = get_current_user_id();
		$sid = (string) $r->get_param( 'session' );
		if ( preg_match( '/^[a-f0-9]{32}$/', $sid ) ) {
			global $wpdb;
			$t = Schema::table( 'playback_sessions' );
			$s = $wpdb->get_row( $wpdb->prepare( "SELECT video_id, status FROM {$t} WHERE uuid = %s AND user_id = %d", $sid, $uid ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $s && 'active' === $s['status'] && null !== $r->get_param( 'position' ) ) {
				Playback::save_progress( $uid, (int) $s['video_id'], absint( $r->get_param( 'position' ) ), absint( $r->get_param( 'duration' ) ) );
			}
			Playback::end( $uid, $sid, 'ended' );
		}
		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function progress( WP_REST_Request $r ) {
		$uid = get_current_user_id();
		$vid = absint( $r->get_param( 'video_id' ) );
		if ( ! RateLimit::hit( 'prog:' . $uid, 30, 60 ) ) {
			return new WP_Error( 'rate_limited', __( 'Too many requests.', 'esp-course-platform' ), array( 'status' => 429 ) );
		}
		if ( 'ok' !== Playback::authorise( $uid, $vid )['code'] ) {
			return new WP_Error( 'forbidden', __( 'Not allowed.', 'esp-course-platform' ), array( 'status' => 403 ) );
		}
		Playback::save_progress( $uid, $vid, absint( $r->get_param( 'position' ) ), absint( $r->get_param( 'duration' ) ) );
		return new WP_REST_Response( array( 'ok' => true ) );
	}

	/* --------------------------------------------------------------------- Checkout */

	public static function checkout_quote( WP_REST_Request $r ) {
		$pkg = Packages::get( absint( $r->get_param( 'package_id' ) ) );
		if ( ! $pkg || ! Packages::is_purchasable( $pkg ) ) {
			return new WP_Error( 'unavailable', __( 'This package is not available for purchase.', 'esp-course-platform' ), array( 'status' => 404 ) );
		}
		$billing = (array) $r->get_param( 'billing' );
		$q       = Orders::quote(
			$pkg,
			array(
				'country' => strtoupper( substr( sanitize_text_field( (string) ( $billing['country'] ?? '' ) ), 0, 2 ) ),
				'region'  => strtoupper( sanitize_text_field( (string) ( $billing['region'] ?? '' ) ) ),
				'tax_id'  => sanitize_text_field( (string) ( $billing['tax_id'] ?? '' ) ),
			)
		);
		$cur = $pkg['currency'];
		return new WP_REST_Response(
			array(
				'subtotal'   => Money::format( $q['taxable_minor'], $cur ),
				'tax'        => Money::format( $q['tax_minor'], $cur ),
				'total'      => Money::format( $q['total_minor'], $cur ),
				'inclusive'  => $q['inclusive'],
				'components' => array_map( static fn( $c ) => array( 'label' => $c['label'] . ' ' . \ESP\CoursePlatform\Billing\Tax::rate_label( $c['rate_ppm'] ), 'amount' => Money::format( $c['tax_minor'], $cur ) ), $q['components'] ),
				'notes'      => $q['notes'],
			)
		);
	}

	public static function checkout_start( WP_REST_Request $r ) {
		$uid = get_current_user_id();
		if ( ! RateLimit::hit( 'checkout:' . $uid, 10, 300 ) ) {
			return new WP_Error( 'rate_limited', __( 'Too many attempts. Please wait a few minutes.', 'esp-course-platform' ), array( 'status' => 429 ) );
		}
		try {
			$billing = Orders::clean_billing( (array) $r->get_param( 'billing' ) );
			update_user_meta( $uid, 'espcp_billing', $billing );
			\ESP\CoursePlatform\Support\I18n::save_user_lang( $uid ); // Emails and invoice in the language used at checkout.
			$res = Checkout::start( $uid, absint( $r->get_param( 'package_id' ) ), $billing );
		} catch ( \InvalidArgumentException | \DomainException $e ) {
			return new WP_Error( 'checkout_error', $e->getMessage(), array( 'status' => 400 ) );
		} catch ( \Throwable $e ) {
			// Customers get a generic message; the cause goes to the audit log and, for admins testing checkout, the response.
			\ESP\CoursePlatform\Support\Audit::log( 'checkout_start_failed', 'package', absint( $r->get_param( 'package_id' ) ), array( 'error' => $e->getMessage() ) );
			$msg = __( 'Payment could not be started. Please try again.', 'esp-course-platform' );
			if ( current_user_can( 'cp_manage_settings' ) ) {
				$msg .= ' [' . __( 'Admin only', 'esp-course-platform' ) . ': ' . $e->getMessage() . ']';
			}
			return new WP_Error( 'checkout_error', $msg, array( 'status' => 502 ) );
		}
		return new WP_REST_Response( array( 'order_id' => $res['order_id'], 'paypal_order_id' => $res['paypal_order_id'] ) );
	}

	public static function checkout_capture( WP_REST_Request $r ) {
		$order = Orders::get( absint( $r->get_param( 'order_id' ) ) );
		if ( ! $order || (int) $order['user_id'] !== get_current_user_id() ) {
			return new WP_Error( 'not_found', __( 'Order not found.', 'esp-course-platform' ), array( 'status' => 404 ) );
		}
		try {
			$fresh = Checkout::capture( (int) $order['id'] );
		} catch ( \DomainException $e ) {
			if ( 'INSTRUMENT_DECLINED' === $e->getMessage() ) {
				return new WP_Error( 'instrument_declined', __( 'Your payment method was declined. Please choose another one.', 'esp-course-platform' ), array( 'status' => 402, 'restart' => true ) );
			}
			return new WP_Error( 'capture_error', $e->getMessage(), array( 'status' => 400 ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'capture_error', __( 'We could not confirm the payment yet. We will keep checking and email you.', 'esp-course-platform' ), array( 'status' => 502 ) );
		}
		return new WP_REST_Response(
			array(
				'status'   => $fresh['status'],
				'label'    => Orders::status_label( $fresh['status'] ),
				'redirect' => \ESP\CoursePlatform\Frontend\Pages::result_url( (int) $fresh['id'] ),
			)
		);
	}

	public static function checkout_cancel( WP_REST_Request $r ): WP_REST_Response {
		$order = Orders::get( absint( $r->get_param( 'order_id' ) ) );
		if ( $order && (int) $order['user_id'] === get_current_user_id() && in_array( $order['status'], array( 'pending', 'awaiting_payment' ), true ) ) {
			Orders::set_status( (int) $order['id'], 'cancelled' );
		}
		return new WP_REST_Response( array( 'ok' => true ) );
	}

	public static function webhook( WP_REST_Request $r ): WP_REST_Response {
		$headers = array();
		foreach ( $r->get_headers() as $k => $v ) {
			$headers[ str_replace( '_', '-', strtolower( $k ) ) ] = is_array( $v ) ? (string) reset( $v ) : (string) $v;
		}
		$code = Webhooks::receive( $headers, (string) $r->get_body() );
		return new WP_REST_Response( array( 'received' => $code < 300 ), $code );
	}

	/* --------------------------------------------------------------------- Admin */

	public static function upload_start( WP_REST_Request $r ) {
		try {
			return new WP_REST_Response( Uploads::start( (string) $r->get_param( 'filename' ), absint( $r->get_param( 'size' ) ), get_current_user_id() ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'upload_error', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	public static function upload_status( WP_REST_Request $r ) {
		try {
			$m = Uploads::meta( (string) $r['id'], get_current_user_id() );
			return new WP_REST_Response( array( 'received' => $m['received'], 'size' => $m['size'] ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'upload_error', $e->getMessage(), array( 'status' => 404 ) );
		}
	}

	public static function upload_chunk( WP_REST_Request $r ) {
		try {
			$received = Uploads::append( (string) $r['id'], get_current_user_id(), absint( $r->get_param( 'offset' ) ), (string) $r->get_body() );
			return new WP_REST_Response( array( 'received' => $received ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'upload_error', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	public static function upload_complete( WP_REST_Request $r ) {
		try {
			$video_id = absint( $r->get_param( 'video_id' ) );
			if ( $video_id && ! current_user_can( 'edit_post', $video_id ) ) {
				return new WP_Error( 'forbidden', 'Forbidden', array( 'status' => 403 ) );
			}
			return new WP_REST_Response( Uploads::complete( (string) $r['id'], get_current_user_id(), $video_id, sanitize_text_field( (string) $r->get_param( 'title' ) ), absint( $r->get_param( 'duration' ) ) ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'upload_error', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	public static function video_search( WP_REST_Request $r ): WP_REST_Response {
		$q   = new \WP_Query(
			array(
				'post_type'      => 'cp_video',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				's'              => sanitize_text_field( (string) $r->get_param( 'q' ) ),
				'posts_per_page' => 20,
				'fields'         => 'ids',
			) + ( \ESP\CoursePlatform\Support\I18n::translates( 'cp_video' ) ? array( 'lang' => \ESP\CoursePlatform\Support\I18n::default_lang() ) : array() ) // Packages list the main (English) videos.
		);
		$out = array();
		foreach ( $q->posts as $id ) {
			$asset = Assets::latest( (int) $id );
			$out[] = array(
				'id'        => (int) $id,
				'title'     => get_the_title( $id ),
				'status'    => get_post_status( $id ),
				'asset'     => $asset['status'] ?? 'none',
				'duration'  => Assets::duration( (int) $id ),
				'thumbnail' => get_the_post_thumbnail_url( (int) $id, 'thumbnail' ) ?: '',
			);
		}
		return new WP_REST_Response( $out );
	}

	public static function video_status( WP_REST_Request $r ): WP_REST_Response {
		$a = Assets::latest( (int) $r['id'] );
		return new WP_REST_Response(
			array(
				'status' => $a['status'] ?? 'none',
				'error'  => $a['error'] ?? '',
			)
		);
	}

	public static function video_thumbnail( WP_REST_Request $r ) {
		try {
			$att = Library::use_thumbnail( (int) $r['id'], absint( $r->get_param( 'index' ) ) );
			return new WP_REST_Response( array( 'attachment' => $att, 'url' => wp_get_attachment_image_url( $att, 'medium' ) ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'thumb_error', $e->getMessage(), array( 'status' => 400 ) );
		}
	}

	public static function video_thumb_file( WP_REST_Request $r ) {
		$asset  = Assets::latest( (int) $r['id'] );
		$thumbs = $asset ? ( json_decode( (string) $asset['thumbnails'], true ) ?: array() ) : array();
		$name   = $thumbs[ (int) $r['index'] ] ?? null;
		if ( ! $name ) {
			return new WP_Error( 'not_found', 'Not found', array( 'status' => 404 ) );
		}
		$file = Storage::path( 'thumbs/' . $asset['uuid'] . '/' . basename( (string) $name ) );
		nocache_headers();
		header( 'Content-Type: image/jpeg' );
		header( 'Content-Length: ' . filesize( $file ) );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	public static function video_retry( WP_REST_Request $r ) {
		$asset = Assets::latest( (int) $r['id'] );
		if ( ! $asset || 'failed' !== $asset['status'] ) {
			return new WP_Error( 'not_failed', __( 'Only failed processing can be retried.', 'esp-course-platform' ), array( 'status' => 400 ) );
		}
		Assets::mark_status( (int) $asset['id'], 'queued', null );
		global $wpdb;
		$t   = Schema::table( 'jobs' );
		$job = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE type = 'transcode' AND object_id = %d ORDER BY id DESC LIMIT 1", $asset['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$job ? Jobs::retry( (int) $job ) : Jobs::push( 'transcode', (int) $asset['id'] );
		\ESP\CoursePlatform\Support\Audit::log( 'video_retry', 'video', (int) $r['id'] );
		return new WP_REST_Response( array( 'status' => 'queued' ) );
	}

	public static function caption_add( WP_REST_Request $r ) {
		$files = $r->get_file_params();
		if ( empty( $files['file']['tmp_name'] ) || ! is_uploaded_file( $files['file']['tmp_name'] ) ) {
			return new WP_Error( 'no_file', __( 'Choose a .vtt file.', 'esp-course-platform' ), array( 'status' => 400 ) );
		}
		try {
			Library::add_caption( (int) $r['id'], $files['file']['tmp_name'], (string) $r->get_param( 'lang' ), (string) $r->get_param( 'label' ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'caption_error', $e->getMessage(), array( 'status' => 400 ) );
		}
		return new WP_REST_Response( array( 'captions' => Assets::captions( (int) $r['id'] ) ) );
	}

	public static function caption_remove( WP_REST_Request $r ): WP_REST_Response {
		Library::remove_caption( (int) $r['id'], (string) $r['lang'] );
		return new WP_REST_Response( array( 'captions' => Assets::captions( (int) $r['id'] ) ) );
	}
}
