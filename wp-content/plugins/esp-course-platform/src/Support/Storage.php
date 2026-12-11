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
		if ( ! file_exists( $root . '/.htaccess' ) ) {
			file_put_contents( $root . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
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
