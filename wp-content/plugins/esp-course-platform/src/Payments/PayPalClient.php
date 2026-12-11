<?php
/**
 * Minimal PayPal REST client (OAuth2, Orders v2, Payments v2, webhook verification).
 * Uses the WordPress HTTP API; secrets are never logged or returned to the browser.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Payments;

use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper; every call returns [status code, decoded body].
 */
final class PayPalClient {

	public static function environment(): string {
		$env = (string) Settings::get( 'paypal.environment', 'sandbox' );
		// Live requires an explicit approval flag in settings.
		return ( 'live' === $env && Settings::get( 'paypal.live_approved' ) ) ? 'live' : 'sandbox';
	}

	public static function base(): string {
		return 'live' === self::environment() ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
	}

	public static function configured(): bool {
		return '' !== (string) Settings::get( 'paypal.client_id' ) && '' !== (string) Settings::get( 'paypal.client_secret' );
	}

	/**
	 * OAuth2 access token, cached until shortly before it expires.
	 *
	 * @throws \RuntimeException When PayPal rejects the credentials.
	 */
	public static function token( bool $fresh = false ): string {
		$key   = 'espcp_pp_tok_' . self::environment() . '_' . substr( md5( (string) Settings::get( 'paypal.client_id' ) ), 0, 8 );
		$token = $fresh ? false : get_transient( $key );
		if ( is_string( $token ) && '' !== $token ) {
			return $token;
		}
		if ( ! self::configured() ) {
			throw new \RuntimeException( 'PayPal is not configured.' );
		}
		$res = wp_remote_post(
			self::base() . '/v1/oauth2/token',
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Basic ' . base64_encode( Settings::get( 'paypal.client_id' ) . ':' . Settings::get( 'paypal.client_secret' ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
					'Accept'        => 'application/json',
				),
				'body'    => array( 'grant_type' => 'client_credentials' ),
			)
		);
		if ( is_wp_error( $res ) ) {
			throw new \RuntimeException( 'PayPal connection failed: ' . $res->get_error_message() );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $res ) || empty( $body['access_token'] ) ) {
			throw new \RuntimeException( 'PayPal authentication failed (' . wp_remote_retrieve_response_code( $res ) . ').' );
		}
		set_transient( $key, $body['access_token'], max( 60, (int) ( $body['expires_in'] ?? 3600 ) - 120 ) );
		return (string) $body['access_token'];
	}

	/**
	 * @param array<string,mixed>|string|null $body Body (array → JSON, string sent raw).
	 * @return array{0:int,1:array<string,mixed>}
	 * @throws \RuntimeException On transport errors (status unknown).
	 */
	public static function request( string $method, string $path, $body = null, string $idempotency_key = '', int $timeout = 30 ): array {
		$headers = array(
			'Authorization' => 'Bearer ' . self::token(),
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json',
			'Prefer'        => 'return=representation',
		);
		if ( '' !== $idempotency_key ) {
			$headers['PayPal-Request-Id'] = $idempotency_key;
		}
		$args = array(
			'method'  => $method,
			'timeout' => $timeout,
			'headers' => $headers,
		);
		if ( null !== $body ) {
			$args['body'] = is_string( $body ) ? $body : wp_json_encode( $body );
		}
		$res = wp_remote_request( self::base() . $path, $args );
		if ( is_wp_error( $res ) ) {
			throw new \RuntimeException( 'PayPal request failed: ' . $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 401 === $code ) {
			delete_transient( 'espcp_pp_tok_' . self::environment() . '_' . substr( md5( (string) Settings::get( 'paypal.client_id' ) ), 0, 8 ) );
		}
		$data = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		return array( $code, is_array( $data ) ? $data : array() );
	}

	/**
	 * @param array<string,mixed> $payload Orders v2 body.
	 * @return array{0:int,1:array<string,mixed>}
	 */
	public static function create_order( array $payload, string $idem ): array {
		return self::request( 'POST', '/v2/checkout/orders', $payload, $idem );
	}

	/** @return array{0:int,1:array<string,mixed>} */
	public static function capture_order( string $paypal_order_id, string $idem ): array {
		return self::request( 'POST', '/v2/checkout/orders/' . rawurlencode( $paypal_order_id ) . '/capture', '{}', $idem, 45 );
	}

	/** @return array{0:int,1:array<string,mixed>} */
	public static function get_order( string $paypal_order_id ): array {
		return self::request( 'GET', '/v2/checkout/orders/' . rawurlencode( $paypal_order_id ) );
	}

	/** @return array{0:int,1:array<string,mixed>} */
	public static function get_capture( string $capture_id ): array {
		return self::request( 'GET', '/v2/payments/captures/' . rawurlencode( $capture_id ) );
	}

	/**
	 * @param array<string,mixed> $payload Refund body ({} = full).
	 * @return array{0:int,1:array<string,mixed>}
	 */
	public static function refund_capture( string $capture_id, array $payload, string $idem ): array {
		return self::request( 'POST', '/v2/payments/captures/' . rawurlencode( $capture_id ) . '/refund', $payload ? $payload : '{}', $idem );
	}

	/**
	 * Verify a webhook with PayPal's verify-webhook-signature API.
	 * The raw event body is embedded verbatim so re-encoding cannot break verification.
	 *
	 * @param array<string,string> $headers Lower-cased request headers.
	 */
	public static function verify_webhook( array $headers, string $raw_body ): bool {
		$webhook_id = (string) Settings::get( 'paypal.webhook_id' );
		$need       = array( 'paypal-auth-algo', 'paypal-cert-url', 'paypal-transmission-id', 'paypal-transmission-sig', 'paypal-transmission-time' );
		foreach ( $need as $h ) {
			if ( empty( $headers[ $h ] ) ) {
				return false;
			}
		}
		if ( '' === $webhook_id || null === json_decode( $raw_body ) ) {
			return false;
		}
		// The certificate must come from PayPal (defence in depth; PayPal also checks).
		$cert_host = wp_parse_url( $headers['paypal-cert-url'], PHP_URL_HOST );
		if ( ! is_string( $cert_host ) || ! preg_match( '/(^|\.)paypal\.com$/', $cert_host ) ) {
			return false;
		}
		$body = '{"auth_algo":' . wp_json_encode( $headers['paypal-auth-algo'] )
			. ',"cert_url":' . wp_json_encode( $headers['paypal-cert-url'] )
			. ',"transmission_id":' . wp_json_encode( $headers['paypal-transmission-id'] )
			. ',"transmission_sig":' . wp_json_encode( $headers['paypal-transmission-sig'] )
			. ',"transmission_time":' . wp_json_encode( $headers['paypal-transmission-time'] )
			. ',"webhook_id":' . wp_json_encode( $webhook_id )
			. ',"webhook_event":' . $raw_body . '}';
		list( $code, $data ) = self::request( 'POST', '/v1/notifications/verify-webhook-signature', $body );
		return 200 === $code && 'SUCCESS' === ( $data['verification_status'] ?? '' );
	}
}
