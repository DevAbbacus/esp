<?php
/**
 * Template loader with theme overrides (theme/course-platform/<file>).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Renders plugin templates into strings.
 */
final class Templates {

	public static function locate( string $file ): string {
		$file  = basename( $file );
		$theme = locate_template( array( 'course-platform/' . $file ) );
		return $theme ?: ESPCP_DIR . 'templates/' . $file;
	}

	/**
	 * @param array<string,mixed> $vars Variables available in the template as $vars.
	 */
	public static function render( string $file, array $vars = array() ): string {
		ob_start();
		( static function ( string $__file, array $vars ) {
			include $__file;
		} )( self::locate( $file ), $vars );
		return (string) ob_get_clean();
	}
}
