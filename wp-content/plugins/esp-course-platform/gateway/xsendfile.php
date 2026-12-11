<?php
/**
 * Apache 2 protected HLS delivery with mod_xsendfile. Does NOT load WordPress.
 *
 * Flow: .htaccess rewrites /cp-media/<uuid>/<file> to this script → the signed,
 * expiring, asset-scoped cookie is checked exactly like gateway/auth.php →
 * on success PHP sends only headers plus "X-Sendfile: /private/path", and Apache
 * streams the file itself (Range requests included). PHP never reads media bytes.
 *
 * Configuration (first match wins):
 *   1. Environment: CP_PRIVATE_DIR (+ optional CP_MEDIA_PREFIX), e.g. SetEnv in the vhost.
 *   2. wp-content/espcp-gateway.php, written by the plugin when the delivery
 *      method is set to "Apache X-Sendfile" (contains paths only, no secrets).
 *
 * Safety: mod_xsendfile must be active, or Apache would return an empty 200 with the
 * internal header. The vhost snippet sets CP_XSENDFILE=1 only inside
 * <IfModule mod_xsendfile.c>; without it this script answers 500.
 *
 * Responses: 200 via X-Sendfile, 401 (no/expired/forged token), 403 (wrong asset or
 * path), 404 (file missing), 405 (method), 500 (not configured).
 *
 * @package ESP\CoursePlatform
 */

require __DIR__ . '/token-lib.php';

header( 'Cache-Control: no-store' );
header( 'X-Content-Type-Options: nosniff' );

/** Read a server variable, including the REDIRECT_ copy Apache makes after a rewrite. */
function espcp_gw_env( string $name ): string {
	foreach ( array( $name, 'REDIRECT_' . $name, 'REDIRECT_REDIRECT_' . $name ) as $n ) {
		$v = getenv( $n );
		if ( false === $v || '' === $v ) {
			$v = $_SERVER[ $n ] ?? '';
		}
		if ( is_string( $v ) && '' !== $v ) {
			return $v;
		}
	}
	return '';
}

function espcp_gw_deny( int $code ): void {
	http_response_code( $code );
	header( 'Content-Length: 0' );
	exit;
}

$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
if ( 'GET' !== $method && 'HEAD' !== $method ) {
	header( 'Allow: GET, HEAD' );
	espcp_gw_deny( 405 );
}

if ( '1' !== espcp_gw_env( 'CP_XSENDFILE' ) ) {
	espcp_gw_deny( 500 ); // mod_xsendfile not confirmed by the server config.
}

$private = espcp_gw_env( 'CP_PRIVATE_DIR' );
$prefix  = espcp_gw_env( 'CP_MEDIA_PREFIX' );
if ( '' === $private ) {
	$cfg_file = dirname( __DIR__, 3 ) . '/espcp-gateway.php'; // gateway → plugin → plugins → wp-content.
	$cfg      = is_readable( $cfg_file ) ? include $cfg_file : null;
	if ( is_array( $cfg ) ) {
		$private = (string) ( $cfg['private_dir'] ?? '' );
		$prefix  = '' !== $prefix ? $prefix : (string) ( $cfg['prefix'] ?? '' );
	}
}
$prefix  = '' !== $prefix ? $prefix : '/cp-media';
$private = rtrim( $private, '/' );
if ( '' === $private || ! is_dir( $private ) ) {
	espcp_gw_deny( 500 );
}

$secret_file = $private . '/secret/media.key';
if ( ! is_readable( $secret_file ) ) {
	espcp_gw_deny( 500 );
}
$secret = trim( (string) file_get_contents( $secret_file ) );

$target = espcp_media_path( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), $prefix );
if ( null === $target ) {
	espcp_gw_deny( 403 );
}

$token  = $_COOKIE[ espcp_media_cookie_name() ] ?? '';
$claims = ( is_string( $token ) && '' !== $token && '' !== $secret ) ? espcp_token_verify( $token, $secret ) : null;
if ( null === $claims ) {
	espcp_gw_deny( 401 );
}
if ( ! hash_equals( $claims['a'], $target['asset'] ) ) {
	espcp_gw_deny( 403 );
}

// espcp_media_path() only allows a fixed set of names, so no traversal is possible; check anyway.
$file = realpath( $private . '/' . $target['file'] );
$root = realpath( $private );
if ( false === $file || false === $root || 0 !== strpos( $file, $root . '/' ) || ! is_file( $file ) ) {
	espcp_gw_deny( 404 );
}

$types = array(
	'm3u8' => 'application/vnd.apple.mpegurl',
	'ts'   => 'video/mp2t',
	'key'  => 'application/octet-stream',
	'vtt'  => 'text/vtt; charset=utf-8',
);
$ext = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
header( 'Content-Type: ' . ( $types[ $ext ] ?? 'application/octet-stream' ) );
header( 'X-Sendfile: ' . $file );
exit;
