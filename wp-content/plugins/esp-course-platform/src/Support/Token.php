<?php
/**
 * WordPress-side wrapper around the shared media token library.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

require_once ESPCP_DIR . 'gateway/token-lib.php';

/**
 * Issues short-lived media tokens and the scoped cookie that carries them.
 */
final class Token {

	/**
	 * @param array{a:string,s:string,u:int,e:int} $claims Claims.
	 */
	public static function issue( array $claims ): string {
		return espcp_token_sign( $claims, Storage::secret() );
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function verify( string $token, ?int $now = null ): ?array {
		return espcp_token_verify( $token, Storage::secret(), $now );
	}

	/** Public media prefix path (e.g. /cp-media). */
	public static function media_path_prefix(): string {
		$path = wp_parse_url( self::media_base_url(), PHP_URL_PATH );
		return rtrim( is_string( $path ) ? $path : '/cp-media', '/' );
	}

	/** Absolute media base URL (no trailing slash). */
	public static function media_base_url(): string {
		// Basic hosting / PHP delivery: WordPress itself serves /cp-media, so a separate media host is never used.
		$same_site = \ESP\CoursePlatform\Media\BasicHosting::enabled() || \ESP\CoursePlatform\Media\DevDelivery::php_method();
		$url       = $same_site ? '' : (string) Settings::get( 'stream.media_base_url' );
		return rtrim( '' !== $url ? $url : home_url( '/cp-media' ), '/' );
	}

	/**
	 * Send the HttpOnly media cookie scoped to one asset's path.
	 */
	public static function set_cookie( string $asset_uuid, string $token, int $expires ): void {
		if ( headers_sent() ) {
			return;
		}
		$host   = wp_parse_url( self::media_base_url(), PHP_URL_HOST );
		$scheme = wp_parse_url( self::media_base_url(), PHP_URL_SCHEME );
		$secure = 'https' === $scheme || 'localhost' === $host || is_ssl();
		setcookie(
			espcp_media_cookie_name(),
			$token,
			array(
				'expires'  => $expires,
				'path'     => self::media_path_prefix() . '/' . $asset_uuid . '/',
				'secure'   => $secure,
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/** Expire the cookie for an asset. */
	public static function clear_cookie( string $asset_uuid ): void {
		if ( headers_sent() ) {
			return;
		}
		setcookie(
			espcp_media_cookie_name(),
			'',
			array(
				'expires'  => time() - 3600,
				'path'     => self::media_path_prefix() . '/' . $asset_uuid . '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}
}
