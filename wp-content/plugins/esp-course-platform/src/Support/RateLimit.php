<?php
/**
 * Fixed-window rate limiter backed by transients / object cache.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Throttles playback, login, registration and checkout endpoints.
 */
final class RateLimit {

	/**
	 * Count a hit; returns false when the limit is exceeded.
	 */
	public static function hit( string $bucket, int $limit, int $window = 60 ): bool {
		$slot = (int) floor( time() / $window );
		$key  = 'espcp_rl_' . md5( $bucket . '|' . $slot );
		$n    = (int) get_transient( $key );
		if ( $n >= $limit ) {
			return false;
		}
		set_transient( $key, $n + 1, $window + 5 );
		return true;
	}

	/** Anonymised client key (hashed IP). */
	public static function client(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 16 );
	}
}
