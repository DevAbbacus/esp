<?php
/**
 * Private storage outside the public web root.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Layout:
 *   sources/   original uploads (never served)
 *   hls/<uuid>/  HLS output, served only through the authorised gateway
 *   keys/<uuid>.key  AES-128 keys, served only through the gateway
 *   thumbs/<uuid>/   thumbnail candidates
 *   captions/  (inside hls/<uuid>/captions)
 *   invoices/  PDFs (served only by WordPress after an ownership check)
 *   tmp/       chunked uploads and processing scratch
 *   secret/media.key  HMAC secret shared with the gateway
 */
final class Storage {

	public const SUBDIRS = array( 'sources', 'hls', 'keys', 'thumbs', 'invoices', 'tmp', 'tmp/uploads', 'tmp/work', 'secret' );

	/** Deny-all rules for Apache 2.2/2.4 and LiteSpeed, written to the private root. */
	public const HTACCESS = "# ESP Course Platform: private files. Nothing here may be served to browsers.\n"
		. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n";

	/** Absolute private root without trailing slash. */
	public static function root(): string {
		if ( defined( 'ESPCP_PRIVATE_DIR' ) && ESPCP_PRIVATE_DIR ) {
			return rtrim( (string) ESPCP_PRIVATE_DIR, '/\\' );
		}
		$set = (string) Settings::get( 'storage.private_dir' );
		if ( '' !== $set ) {
			return rtrim( $set, '/\\' );
		}
		return rtrim( dirname( untrailingslashit( ABSPATH ) ), '/\\' ) . '/esp-cp-private';
	}

	public static function path( string $relative = '' ): string {
		$relative = ltrim( $relative, '/' );
		if ( str_contains( $relative, '..' ) || str_contains( $relative, "\0" ) ) {
			throw new \InvalidArgumentException( 'Invalid storage path.' );
		}
		return self::root() . ( '' === $relative ? '' : '/' . $relative );
	}

	/**
	 * Create directories, deny files (in case the root is ever placed under a web root) and the secret.
	 */
	/**
	 * Whether the web server (NGINX) runs as a different system user than PHP and must
	 * read keys/ and hls/ through the group or an ACL (typical on cPanel: PHP-FPM runs as
	 * the account user, NGINX as "nobody"). Set ESPCP_WEBSERVER_READS_MEDIA true in wp-config.php.
	 * secret/ always stays private to PHP.
	 */
	public static function shared_read(): bool {
		return defined( 'ESPCP_WEBSERVER_READS_MEDIA' ) && ESPCP_WEBSERVER_READS_MEDIA;
	}

	public static function ensure(): bool {
		$root = self::root();
		if ( ! wp_mkdir_p( $root ) ) {
			return false;
		}
		foreach ( self::SUBDIRS as $dir ) {
			wp_mkdir_p( $root . '/' . $dir );
		}
		@chmod( $root, 0750 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		@chmod( $root . '/secret', 0700 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		@chmod( $root . '/keys', self::shared_read() ? 0750 : 0700 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_file( $root . '/.htaccess' ) || self::HTACCESS !== (string) file_get_contents( $root . '/.htaccess' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			file_put_contents( $root . '/.htaccess', self::HTACCESS ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		if ( ! file_exists( $root . '/index.php' ) ) {
			file_put_contents( $root . '/index.php', "<?php\n// Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
		self::secret();
		return is_writable( $root );
	}

	/** HMAC secret for media tokens (created once, 0600). */
	public static function secret(): string {
		static $secret = null;
		if ( null !== $secret ) {
			return $secret;
		}
		$file = self::path( 'secret/media.key' );
		if ( ! is_readable( $file ) ) {
			wp_mkdir_p( dirname( $file ) );
			$value = bin2hex( random_bytes( 32 ) );
			$fh    = fopen( $file, 'x' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
			if ( $fh ) {
				fwrite( $fh, $value ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
				fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				@chmod( $file, 0600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
		}
		$value = is_readable( $file ) ? trim( (string) file_get_contents( $file ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( strlen( $value ) < 32 ) {
			throw new \RuntimeException( 'Media secret unavailable. Check private storage permissions.' );
		}
		$secret = $value;
		return $secret;
	}

	/**
	 * False when PHP's open_basedir would block the private root. Some hosts
	 * (and WordPress Studio's built-in server) limit PHP to the site folder.
	 */
	public static function basedir_allows(): bool {
		$allowed = (string) ini_get( 'open_basedir' );
		if ( '' === $allowed ) {
			return true;
		}
		$root = rtrim( self::root(), '/' ) . '/';
		foreach ( explode( PATH_SEPARATOR, $allowed ) as $base ) {
			$base = rtrim( trim( $base ), '/' ) . '/';
			if ( '/' !== $base && str_starts_with( $root, $base ) ) {
				return true;
			}
		}
		return false;
	}

	/** True when the private root is not inside ABSPATH or the uploads dir. */
	public static function is_outside_webroot(): bool {
		$root = ( self::basedir_allows() ? realpath( self::root() ) : false ) ?: self::root();
		$web  = realpath( ABSPATH ) ?: ABSPATH;
		$up   = wp_get_upload_dir();
		$upd  = realpath( $up['basedir'] ) ?: $up['basedir'];
		foreach ( array( $web, $upd, WP_CONTENT_DIR ) as $base ) {
			$base = rtrim( (string) $base, '/' ) . '/';
			if ( str_starts_with( rtrim( $root, '/' ) . '/', $base ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Browser URL of the private root when it lies inside a public folder
	 * (uploads, wp-content or the WordPress folder); null when it is outside.
	 */
	public static function public_url(): ?string {
		$root  = rtrim( ( self::basedir_allows() ? realpath( self::root() ) : false ) ?: self::root(), '/' );
		$up    = wp_get_upload_dir();
		$pairs = array(
			array( $up['basedir'], $up['baseurl'] ),
			array( WP_CONTENT_DIR, content_url() ),
			array( ABSPATH, site_url( '/' ) ),
		);
		foreach ( $pairs as $pair ) {
			$base = rtrim( (string) ( realpath( $pair[0] ) ?: $pair[0] ), '/' );
			if ( '' !== $base && str_starts_with( $root . '/', $base . '/' ) ) {
				return rtrim( (string) $pair[1], '/' ) . substr( $root, strlen( $base ) );
			}
		}
		return null;
	}

	/**
	 * Live check for a private root inside a public folder: writes a random
	 * probe file and asks this site for it over HTTP. Cached for 5 minutes.
	 *
	 * @return array{exposed: ?bool, code: int, detail: string} exposed null = could not check.
	 */
	public static function web_probe( bool $fresh = false ): array {
		$url = self::public_url();
		if ( null === $url ) {
			return array( 'exposed' => false, 'code' => 0, 'detail' => 'outside the website folders' );
		}
		$cache = 'espcp_storage_probe_' . md5( $url );
		$hit   = $fresh ? false : get_transient( $cache );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		self::ensure();
		$name  = 'web-probe-' . bin2hex( random_bytes( 6 ) ) . '.txt';
		$token = bin2hex( random_bytes( 16 ) );
		file_put_contents( self::path( $name ), $token ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		$res = wp_remote_get(
			$url . '/' . $name,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // Loopback to this site only.
			)
		);
		wp_delete_file( self::path( $name ) );
		if ( is_wp_error( $res ) ) {
			return array( 'exposed' => null, 'code' => 0, 'detail' => $res->get_error_message() );
		}
		$code   = (int) wp_remote_retrieve_response_code( $res );
		$result = array(
			'exposed' => 200 === $code && str_contains( (string) wp_remote_retrieve_body( $res ), $token ),
			'code'    => $code,
			'detail'  => $url . '/… → HTTP ' . $code,
		);
		set_transient( $cache, $result, 5 * MINUTE_IN_SECONDS );
		return $result;
	}

	/**
	 * Recursively delete a directory inside the private root.
	 */
	public static function delete_tree( string $relative ): void {
		$dir = self::path( $relative );
		if ( ! is_dir( $dir ) ) {
			if ( is_file( $dir ) ) {
				wp_delete_file( $dir );
			}
			return;
		}
		$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $f ) {
			$f->isDir() ? @rmdir( $f->getPathname() ) : @unlink( $f->getPathname() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	/** Bytes used by a directory (for status page). */
	public static function size( string $relative ): int {
		$dir = self::path( $relative );
		if ( ! self::basedir_allows() || ! is_dir( $dir ) ) {
			return 0;
		}
		$total = 0;
		$it    = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) {
			$total += $f->getSize();
		}
		return $total;
	}
}
