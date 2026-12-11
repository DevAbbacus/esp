<?php
/**
 * Media token library shared by WordPress and the web-server auth endpoint.
 * No WordPress dependencies: this file is loaded by gateway/auth.php on every
 * media request, so it must stay tiny and side-effect free.
 *
 * Token: "v1." . b64url(json claims) . "." . b64url(HMAC-SHA256(secret, "v1." . b64url(claims)))
 * Claims: a = asset uuid (32 hex), s = playback session uuid, u = user id, e = expiry (unix).
 *
 * @package ESP\CoursePlatform
 */

if ( ! function_exists( 'espcp_b64url' ) ) {

	function espcp_b64url( string $bin ): string {
		return rtrim( strtr( base64_encode( $bin ), '+/', '-_' ), '=' );
	}

	function espcp_b64url_decode( string $s ) {
		$s = strtr( $s, '-_', '+/' );
		$pad = strlen( $s ) % 4;
		if ( $pad ) {
			$s .= str_repeat( '=', 4 - $pad );
		}
		return base64_decode( $s, true );
	}

	/** Cookie name carrying the media token. */
	function espcp_media_cookie_name(): string {
		return 'espcp_media';
	}

	function espcp_token_sign( array $claims, string $secret ): string {
		$body = 'v1.' . espcp_b64url( json_encode( $claims, JSON_UNESCAPED_SLASHES ) );
		return $body . '.' . espcp_b64url( hash_hmac( 'sha256', $body, $secret, true ) );
	}

	/**
	 * Verify a token. Returns claims or null. $now injectable for tests.
	 */
	function espcp_token_verify( string $token, string $secret, ?int $now = null ): ?array {
		if ( strlen( $token ) > 600 || substr_count( $token, '.' ) !== 2 ) {
			return null;
		}
		list( $v, $payload, $sig ) = explode( '.', $token );
		if ( 'v1' !== $v ) {
			return null;
		}
		$expected = espcp_b64url( hash_hmac( 'sha256', 'v1.' . $payload, $secret, true ) );
		if ( ! hash_equals( $expected, $sig ) ) {
			return null;
		}
		$json = espcp_b64url_decode( $payload );
		$claims = false === $json ? null : json_decode( $json, true );
		if ( ! is_array( $claims ) || ! isset( $claims['a'], $claims['s'], $claims['e'] ) ) {
			return null;
		}
		if ( ! is_string( $claims['a'] ) || ! preg_match( '/^[a-f0-9]{32}$/', $claims['a'] ) ) {
			return null;
		}
		if ( (int) $claims['e'] < ( $now ?? time() ) ) {
			return null;
		}
		return $claims;
	}

	/**
	 * Map a media URI path to a file relative to the private root, or null when not allowed.
	 * $prefix is the public path prefix, e.g. "/cp-media".
	 *
	 * @return array{asset:string,file:string}|null
	 */
	function espcp_media_path( string $uri, string $prefix = '/cp-media' ): ?array {
		$path = parse_url( $uri, PHP_URL_PATH );
		if ( ! is_string( $path ) || strlen( $path ) > 300 ) {
			return null;
		}
		$prefix = rtrim( $prefix, '/' );
		$re = '#^' . preg_quote( $prefix, '#' ) . '/([a-f0-9]{32})/(master\.m3u8|enc\.key|[a-z0-9]{2,12}/index\.m3u8|[a-z0-9]{2,12}/seg_[0-9]{5}\.ts|captions/[a-z]{2,3}(?:-[a-z0-9]{2,8})?\.vtt)$#';
		if ( ! preg_match( $re, $path, $m ) ) {
			return null;
		}
		$file = 'enc.key' === $m[2] ? 'keys/' . $m[1] . '.key' : 'hls/' . $m[1] . '/' . $m[2];
		return array( 'asset' => $m[1], 'file' => $file );
	}
}
