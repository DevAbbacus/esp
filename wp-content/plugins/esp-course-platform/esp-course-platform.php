<?php
/**
 * Plugin Name:       ESP Course Platform
 * Description:       Video packages with PayPal checkout, time-limited access, tax-aware PDF invoices and protected HLS streaming.
 * Version:           1.1.1
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            ESP
 * License:           GPL-2.0-or-later
 * Text Domain:       esp-course-platform
 * Domain Path:       /languages
 *
 * @package ESP\CoursePlatform
 */

defined( 'ABSPATH' ) || exit;

define( 'ESPCP_VERSION', '1.1.1' );
define( 'ESPCP_FILE', __FILE__ );
define( 'ESPCP_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESPCP_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'ESP Course Platform needs PHP 8.1 or newer.', 'esp-course-platform' ) . '</p></div>';
		}
	);
	return;
}

if ( ! file_exists( ESPCP_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'ESP Course Platform is missing its vendor folder. Run composer install or use the release ZIP.', 'esp-course-platform' ) . '</p></div>';
		}
	);
	return;
}

require_once ESPCP_DIR . 'vendor/autoload.php';

register_activation_hook( __FILE__, array( \ESP\CoursePlatform\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \ESP\CoursePlatform\Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \ESP\CoursePlatform\Plugin::class, 'boot' ) );
