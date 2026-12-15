<?php
/**
 * ESP theme bootstrap.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

define( 'ESP_VERSION', '1.0.0' );
define( 'ESP_DIR', get_template_directory() );
define( 'ESP_URI', get_template_directory_uri() );

require_once ESP_DIR . '/inc/helpers.php';
require_once ESP_DIR . '/inc/fields.php';
require_once ESP_DIR . '/inc/setup.php';
require_once ESP_DIR . '/inc/options.php';
require_once ESP_DIR . '/inc/polylang.php';
require_once ESP_DIR . '/inc/blocks.php';
require_once ESP_DIR . '/inc/courses.php';
require_once ESP_DIR . '/inc/gallery.php';
require_once ESP_DIR . '/inc/forms.php';
require_once ESP_DIR . '/inc/bibliography.php';
require_once ESP_DIR . '/inc/account.php';
require_once ESP_DIR . '/inc/cf7.php';
require_once ESP_DIR . '/inc/activation.php';
