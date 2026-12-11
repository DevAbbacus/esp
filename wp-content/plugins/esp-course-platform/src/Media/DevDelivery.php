<?php
/**
 * DEVELOPMENT-ONLY same-origin media delivery for hosts without NGINX
 * (e.g. WordPress Studio, where the site runs behind a local HTTPS domain).
 *
 * Off by default. Uses exactly the same checks as gateway/auth.php
 * (signed, expiring, asset-scoped cookie + strict path whitelist), but PHP
 * streams the bytes, which the production design forbids. System Status
 * reports it as a production blocker while enabled.
 *
 * Enable with: wp course-platform dev-media on   (or ESPCP_STREAM_DEV_PHP_DELIVERY true)
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;
use ESP\CoursePlatform\Support\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Serves /cp-media/... from private storage after token validation.
 */
final class DevDelivery {

	private const TYPES = array(
		'm3u8' => 'application/vnd.apple.mpegurl',
		'ts'   => 'video/mp2t',
		'key'  => 'application/octet-stream',
		'vtt'  => 'text/vtt; charset=utf-8',
		'mp4'  => 'video/mp4',
		'm4v'  => 'video/mp4',
		'webm' => 'video/webm',
	);

	/** PHP delivery is active for the development flag, Basic hosting or the "php" delivery method. */
	public static function enabled(): bool {
		return self::dev_flag() || BasicHosting::enabled() || self::php_method();
	}

	/** Streaming & Security → Media delivery method = PHP (shared hosting, .htaccess only). */
	public static function php_method(): bool {
		return 'php' === Settings::get( 'stream.delivery' );
	}

	/** The development-only flag itself (System Status blocker). */
	public static function dev_flag(): bool {
		return (bool) Settings::get( 'stream.dev_php_delivery' );
	}

	/** Called on plugins_loaded, before WordPress routing. */
	public static function maybe_serve(): void {
		if ( ! self::enabled() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$uri    = (string) $_SERVER['REQUEST_URI']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$prefix = Token::media_path_prefix();
		$path   = (string) wp_parse_url( $uri, PHP_URL_PATH );
		if ( ! str_starts_with( $path, $prefix . '/' ) ) {
			return;
		}
		$method = strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			self::deny( 405 );
		}
		$target = espcp_media_path( $uri, $prefix );
		if ( null === $target && preg_match( '#^' . preg_quote( $prefix, '#' ) . '/([a-f0-9]{32})/original\.(mp4|m4v|webm)$#', $path, $m ) ) {
			// Basic hosting: the original upload of a "direct" asset (never for HLS assets).
			$asset = Assets::by_uuid( $m[1] );
			if ( $asset && 'ready' === $asset['status'] && BasicHosting::is_direct( $asset ) && BasicHosting::ext( $asset ) === $m[2] ) {
				$target = array( 'asset' => $m[1], 'file' => 'sources/' . basename( (string) $asset['source_name'] ) );
			}
		}
		if ( null === $target ) {
			self::deny( 403 );
		}
		$cookie = isset( $_COOKIE[ espcp_media_cookie_name() ] ) ? (string) $_COOKIE[ espcp_media_cookie_name() ] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		try {
			$claims = '' !== $cookie ? espcp_token_verify( $cookie, Storage::secret() ) : null;
		} catch ( \Throwable $e ) {
			self::deny( 500 );
		}
		if ( null === $claims ) {
			self::deny( 401 );
		}
		if ( ! hash_equals( (string) $claims['a'], $target['asset'] ) ) {
			self::deny( 403 );
		}
		$file = Storage::path( $target['file'] );
		if ( ! is_file( $file ) ) {
			self::deny( 404 );
		}
		$size = (int) filesize( $file );
		$ext  = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		header( 'Content-Type: ' . ( self::TYPES[ $ext ] ?? 'application/octet-stream' ) );
		header( 'Cache-Control: no-store' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Accept-Ranges: bytes' );
		$start = 0;
		$end   = $size - 1;
		if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/^bytes=(\d*)-(\d*)$/', (string) $_SERVER['HTTP_RANGE'], $m ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( '' === $m[1] && '' !== $m[2] ) {
				$start = max( 0, $size - (int) $m[2] );
			} else {
				$start = (int) $m[1];
				$end   = '' !== $m[2] ? min( (int) $m[2], $size - 1 ) : $end;
			}
			if ( $start > $end || $start >= $size ) {
				header( 'Content-Range: bytes */' . $size );
				self::deny( 416 );
			}
			status_header( 206 );
			header( sprintf( 'Content-Range: bytes %d-%d/%d', $start, $end, $size ) );
		} else {
			status_header( 200 );
		}
		header( 'Content-Length: ' . ( $end - $start + 1 ) );
		if ( 'HEAD' === $method ) {
			exit;
		}
		$fh = fopen( $file, 'rb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fseek( $fh, $start );
		$left = $end - $start + 1;
		while ( $left > 0 && ! feof( $fh ) ) {
			$chunk = fread( $fh, (int) min( 262144, $left ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			$left -= strlen( $chunk );
			echo $chunk; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			flush();
		}
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	private static function deny( int $code ): void {
		status_header( $code );
		header( 'Cache-Control: no-store' );
		header( 'Content-Length: 0' );
		exit;
	}
}
