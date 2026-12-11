<?php
/**
 * NGINX auth_request target for protected HLS media. Does NOT load WordPress.
 *
 * NGINX passes:
 *   fastcgi_param CP_SECRET_FILE /srv/esp-private/secret/media.key;
 *   fastcgi_param CP_MEDIA_PREFIX /cp-media;
 *   X-Original-URI header (proxy_set_header / fastcgi_param HTTP_X_ORIGINAL_URI $request_uri)
 *
 * Responds 204 (allow), 401 (no/expired token) or 403 (wrong scope / path).
 * NGINX then serves the bytes itself from the private directory.
 *
 * @package ESP\CoursePlatform
 */

require __DIR__ . '/token-lib.php';

header( 'Cache-Control: no-store' );

$secret_file = getenv( 'CP_SECRET_FILE' ) ?: ( $_SERVER['CP_SECRET_FILE'] ?? '' );
$prefix      = getenv( 'CP_MEDIA_PREFIX' ) ?: ( $_SERVER['CP_MEDIA_PREFIX'] ?? '/cp-media' );
$uri         = $_SERVER['HTTP_X_ORIGINAL_URI'] ?? '';

if ( '' === $secret_file || ! is_readable( $secret_file ) ) {
	http_response_code( 500 );
	exit;
}
$secret = trim( (string) file_get_contents( $secret_file ) );

$target = espcp_media_path( $uri, $prefix );
if ( null === $target ) {
	http_response_code( 403 );
	exit;
}

$token  = $_COOKIE[ espcp_media_cookie_name() ] ?? '';
$claims = is_string( $token ) && '' !== $token ? espcp_token_verify( $token, $secret ) : null;
if ( null === $claims ) {
	http_response_code( 401 );
	exit;
}
if ( ! hash_equals( $claims['a'], $target['asset'] ) ) {
	http_response_code( 403 );
	exit;
}
http_response_code( 204 );
