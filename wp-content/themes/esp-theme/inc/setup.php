<?php
/**
 * Theme supports, menus and assets.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'esp', ESP_DIR . '/languages' );
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/css/fonts.css', 'assets/css/main.css' ) );
		remove_theme_support( 'core-block-patterns' );

		register_nav_menus(
			array(
				'primary'        => __( 'Primary navigation', 'esp' ),
				'footer_explore' => __( 'Footer column 1', 'esp' ),
				'footer_learn'   => __( 'Footer column 2', 'esp' ),
				'footer_legal'   => __( 'Footer legal links', 'esp' ),
			)
		);
	}
);

/**
 * Asset version: theme version + file modification time (cache busting after edits).
 */
function esp_asset_ver( $rel ) {
	$file = ESP_DIR . '/' . ltrim( $rel, '/' );
	return ESP_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
}

/*
 * Register the global styles early so block styles can depend on them: the
 * shared base (main.css) must load before each section's own stylesheet.
 */
add_action(
	'init',
	function () {
		wp_register_style( 'esp-fonts', ESP_URI . '/assets/css/fonts.css', array(), esp_asset_ver( 'assets/css/fonts.css' ) );
		wp_register_style( 'esp-main', ESP_URI . '/assets/css/main.css', array( 'esp-fonts' ), esp_asset_ver( 'assets/css/main.css' ) );
	},
	1
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'esp-main' );
		wp_enqueue_script( 'esp-main', ESP_URI . '/assets/js/main.js', array(), esp_asset_ver( 'assets/js/main.js' ), true );
		wp_localize_script(
			'esp-main',
			'ESP',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'esp_apply' ),
				'i18n'  => array(
					'required' => __( 'This field is required.', 'esp' ),
					'email'    => __( 'Please enter a valid email address.', 'esp' ),
					'minlength' => __( 'Please use at least %d characters.', 'esp' ),
					'consent'  => __( 'Please accept the privacy policy.', 'esp' ),
					'error'    => __( 'Something went wrong. Please try again or email us.', 'esp' ),
					'sending'  => __( 'Sending…', 'esp' ),
					'viewer'   => __( 'Media viewer', 'esp' ),
					'close'    => __( 'Close', 'esp' ),
					'prev'     => __( 'Previous', 'esp' ),
					'next'     => __( 'Next', 'esp' ),
					/* translators: %s: video provider, e.g. YouTube */
					'videoConsent' => __( 'This video is hosted on %s, which may set its own cookies when it plays.', 'esp' ),
					'playVideo'    => __( 'Play video', 'esp' ),
					/* translators: %s: video provider */
					'watchOn'      => __( 'Watch on %s', 'esp' ),
				),
			)
		);
		// Block styles are bundled in main.css; no core block library needed on the front end.
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	},
	20
);

/**
 * Allow SVG uploads for administrators (logo / icons).
 */
add_filter(
	'upload_mimes',
	function ( $mimes ) {
		if ( current_user_can( 'manage_options' ) || doing_action( 'after_switch_theme' ) || ( defined( 'ESP_IMPORTING' ) && ESP_IMPORTING ) ) {
			$mimes['svg'] = 'image/svg+xml';
		}
		return $mimes;
	}
);

add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename, $mimes ) {
		if ( '.svg' === strtolower( substr( $filename, -4 ) ) && isset( $mimes['svg'] ) ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}
		return $data;
	},
	10,
	4
);

/**
 * Page-level body class from the page slug (used for small per-page tweaks).
 */
add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_page() ) {
			$classes[] = 'page-' . get_post_field( 'post_name', get_the_ID() );
		}
		return $classes;
	}
);

/**
 * Restrict the inserter on ESP pages to ESP sections + a few core blocks.
 */
add_filter(
	'allowed_block_types_all',
	function ( $allowed, $context ) {
		if ( empty( $context->post ) || 'page' !== $context->post->post_type ) {
			return $allowed;
		}
		return array_merge(
			array_keys( esp_block_dirs() ),
			array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/image', 'core/shortcode', 'core/html', 'core/spacer' )
		);
	},
	10,
	2
);
