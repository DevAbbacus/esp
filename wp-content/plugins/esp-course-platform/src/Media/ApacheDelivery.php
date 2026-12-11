<?php
/**
 * Apache 2 delivery (mod_xsendfile): keeps the site's .htaccess rule and the
 * gateway config file in step with the "Media delivery method" setting.
 *
 * - .htaccess: a marked block placed BEFORE the WordPress block rewrites
 *   /cp-media/... to gateway/xsendfile.php (WordPress would otherwise catch it).
 * - wp-content/espcp-gateway.php: returns the private dir + URL prefix for the
 *   gateway script (paths only, no secrets; prints nothing if requested directly).
 *
 * The vhost part (XSendFile On / XSendFilePath / CP_XSENDFILE) needs server
 * access and is documented in SETTINGS-AND-CPANEL-SETUP.md (Part F).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;
use ESP\CoursePlatform\Support\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Apache X-Sendfile support.
 */
final class ApacheDelivery {

	public const MARKER = 'ESP Course Platform media';

	public static function enabled(): bool {
		return 'xsendfile' === Settings::get( 'stream.delivery' ) && ! BasicHosting::enabled();
	}

	public static function htaccess_file(): string {
		return ABSPATH . '.htaccess';
	}

	public static function config_file(): string {
		return WP_CONTENT_DIR . '/espcp-gateway.php';
	}

	/** Gateway script path relative to the site root, e.g. wp-content/plugins/esp-course-platform/gateway/xsendfile.php. */
	public static function gateway_relative(): string {
		$abs  = wp_normalize_path( ESPCP_DIR . 'gateway/xsendfile.php' );
		$root = wp_normalize_path( ABSPATH );
		return str_starts_with( $abs, $root ) ? substr( $abs, strlen( $root ) ) : 'wp-content/plugins/esp-course-platform/gateway/xsendfile.php';
	}

	/** The rewrite block (without markers). */
	public static function rules(): array {
		$prefix = ltrim( Token::media_path_prefix(), '/' );
		$home   = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$base   = '/' . trim( $home, '/' );
		$base   = '/' === $base ? '/' : $base . '/';
		// The prefix is relative to the domain; strip the WordPress sub-folder if the media path lives under it.
		$sub = trim( $home, '/' );
		if ( '' !== $sub && str_starts_with( $prefix, $sub . '/' ) ) {
			$prefix = substr( $prefix, strlen( $sub ) + 1 );
		}
		return array(
			'# Protected video files: checked by the plugin, sent by Apache (mod_xsendfile).',
			'<IfModule mod_rewrite.c>',
			'RewriteEngine On',
			'RewriteBase ' . $base,
			'RewriteRule ^' . preg_quote( $prefix, '#' ) . '/ ' . self::gateway_relative() . ' [L]',
			'</IfModule>',
		);
	}

	/**
	 * Write or remove the .htaccess block and the gateway config to match the setting.
	 *
	 * @return array{ok:bool,message:string}
	 */
	public static function sync(): array {
		if ( ! self::enabled() ) {
			self::remove();
			return array( 'ok' => true, 'message' => '' );
		}
		$cfg = "<?php\n// Written by ESP Course Platform for gateway/xsendfile.php. Paths only, no secrets.\nreturn " . var_export( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_var_export
			array(
				'private_dir' => Storage::root(),
				'prefix'      => Token::media_path_prefix(),
			),
			true
		) . ";\n";
		$ok_cfg = false !== @file_put_contents( self::config_file(), $cfg ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, WordPress.PHP.NoSilencedErrors.Discouraged
		$ok_ht  = self::write_block( self::rules() );
		if ( $ok_cfg && $ok_ht ) {
			return array( 'ok' => true, 'message' => __( 'Apache rules written to .htaccess. Finish the server part (XSendFile) from the setup guide, then check System Status.', 'esp-course-platform' ) );
		}
		$msg = array();
		if ( ! $ok_ht ) {
			/* translators: %s: file path. */
			$msg[] = sprintf( __( 'Could not write %s. Add these lines above the WordPress block yourself:', 'esp-course-platform' ), self::htaccess_file() ) . "\n" . implode( "\n", self::rules() );
		}
		if ( ! $ok_cfg ) {
			/* translators: %s: file path. */
			$msg[] = sprintf( __( 'Could not write %s. Set CP_PRIVATE_DIR in the Apache vhost instead.', 'esp-course-platform' ), self::config_file() );
		}
		return array( 'ok' => false, 'message' => implode( "\n\n", $msg ) );
	}

	/** Remove our block and config file (method changed, or plugin deactivated). */
	public static function remove(): void {
		if ( self::has_block() ) {
			self::write_block( array() );
		}
		if ( file_exists( self::config_file() ) ) {
			wp_delete_file( self::config_file() );
		}
	}

	public static function has_block(): bool {
		$f = self::htaccess_file();
		return is_readable( $f ) && str_contains( (string) file_get_contents( $f ), '# BEGIN ' . self::MARKER ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * Put the block at the very top of .htaccess (before WordPress), replacing any old copy.
	 * An empty $lines removes it.
	 *
	 * @param string[] $lines Lines.
	 */
	private static function write_block( array $lines ): bool {
		$f       = self::htaccess_file();
		$current = file_exists( $f ) ? (string) file_get_contents( $f ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( file_exists( $f ) && ! is_writable( $f ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			return false;
		}
		if ( ! file_exists( $f ) && ! is_writable( dirname( $f ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable
			return false;
		}
		$re      = '/# BEGIN ' . preg_quote( self::MARKER, '/' ) . '.*?# END ' . preg_quote( self::MARKER, '/' ) . "\R*/s";
		$current = (string) preg_replace( $re, '', $current );
		$block   = $lines ? '# BEGIN ' . self::MARKER . "\n" . implode( "\n", $lines ) . "\n# END " . self::MARKER . "\n\n" : '';
		$out     = $block . ltrim( $current );
		if ( '' === trim( $out ) ) {
			// We created the file and nothing else is in it: leave no empty .htaccess behind.
			return ! file_exists( $f ) || unlink( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		}
		return false !== file_put_contents( $f, $out, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Live check: request a media URL for a random asset without a cookie.
	 * 401 = the request reached the gateway (and the CP_XSENDFILE guard passed);
	 * 500 = gateway reached but X-Sendfile/config missing; anything else = rule not active.
	 *
	 * @return array{code:int,ok:bool,detail:string}
	 */
	public static function probe(): array {
		$url = Token::media_base_url() . '/' . str_repeat( '0', 32 ) . '/master.m3u8';
		$res = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // Loopback to this site only.
			)
		);
		if ( is_wp_error( $res ) ) {
			return array( 'code' => 0, 'ok' => false, 'detail' => $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$map  = array(
			401 => 'media requests are checked (401 without a cookie, as expected)',
			500 => '500: the gateway runs but X-Sendfile is not confirmed (CP_XSENDFILE) or the private directory is not found',
			404 => '404: the /cp-media rule is not active (WordPress answered)',
		);
		return array( 'code' => $code, 'ok' => 401 === $code, 'detail' => $map[ $code ] ?? ( 'HTTP ' . $code . ': unexpected' ) );
	}
}
