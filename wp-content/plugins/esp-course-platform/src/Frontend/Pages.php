<?php
/**
 * Front-end pages, URLs, template routing, assets and cache headers.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Frontend;

use ESP\CoursePlatform\Payments\PayPalClient;
use ESP\CoursePlatform\Support\I18n;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Pages are ordinary WordPress pages holding a shortcode, so the theme's page
 * template, header and footer wrap them. Nothing in the theme is modified.
 */
final class Pages {

	public const OPTION = 'espcp_pages';

	/** key => [title, slug, shortcode, private?] */
	public const PAGES = array(
		'packages'  => array( 'Video Packages', 'video-packages', '[cp_packages]', false ),
		'checkout'  => array( 'Checkout', 'checkout', '[cp_checkout]', true ),
		'result'    => array( 'Payment', 'payment', '[cp_checkout_result]', true ),
		'dashboard' => array( 'My Courses', 'my-courses', '[cp_dashboard]', true ),
		'watch'     => array( 'Watch', 'watch', '[cp_player]', true ),
	);

	public static function init(): void {
		add_filter( 'template_include', array( self::class, 'template' ) );
		add_action( 'template_redirect', array( self::class, 'no_cache' ), 1 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'register_assets' ) );
		add_filter( 'body_class', array( self::class, 'body_class' ) );
		add_filter( 'wp_nav_menu_items', array( self::class, 'account_menu_item' ), 20, 2 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'header_style' ), 20 );
		add_action( 'admin_init', array( self::class, 'ensure_translations' ) );
		add_filter( 'pll_translation_url', array( self::class, 'keep_args_on_language_switch' ), 10, 2 );
	}

	/**
	 * Logged-in users get an account icon (with a small menu) at the end of the
	 * theme's primary menu. Added from the plugin so the theme stays untouched.
	 * Disable with add_filter( 'espcp_header_account_icon', '__return_false' ).
	 *
	 * @param string    $items Menu HTML.
	 * @param \stdClass $args  wp_nav_menu() args.
	 */
	public static function account_menu_item( $items, $args ): string {
		$items = (string) $items;
		if ( empty( $args->theme_location ) || 'primary' !== $args->theme_location || ! apply_filters( 'espcp_header_account_icon', true ) ) {
			return $items;
		}
		$dash = self::url( 'dashboard' );
		$here = is_page() && self::id( 'dashboard' ) === get_queried_object_id();
		$icon = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		if ( ! is_user_logged_in() ) {
			// Same icon: opens My courses, which shows the log in / create account card.
			return $items . '<li class="menu-item espcp-nav-user espcp-nav-user--guest' . ( $here ? ' current-menu-item' : '' ) . '">'
				. '<a href="' . esc_url( $dash ) . '" class="espcp-nav-user__btn" aria-label="' . esc_attr__( 'Log in', 'esp-course-platform' ) . '" title="' . esc_attr__( 'Log in', 'esp-course-platform' ) . '">' . $icon . '</a></li>';
		}
		$user  = wp_get_current_user();
		$links = array(
			array( $dash . '#courses', __( 'My courses', 'esp-course-platform' ) ),
			array( $dash . '#orders', __( 'Orders', 'esp-course-platform' ) ),
			array( $dash . '#invoices', __( 'Invoices', 'esp-course-platform' ) ),
			array( $dash . '#profile', __( 'Profile', 'esp-course-platform' ) ),
		);
		if ( current_user_can( 'cp_manage_courses' ) ) {
			$links[] = array( admin_url( 'admin.php?page=espcp' ), __( 'Course admin', 'esp-course-platform' ) );
		}
		$links[] = array( wp_logout_url( home_url( '/' ) ), __( 'Log out', 'esp-course-platform' ) );
		$sub     = '<li class="menu-item espcp-nav-user__who" aria-hidden="true"><span>' . esc_html( $user->display_name ) . '</span></li>';
		foreach ( $links as $l ) {
			$sub .= '<li class="menu-item"><a href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a></li>';
		}
		return $items . '<li class="menu-item menu-item-has-children espcp-nav-user' . ( $here ? ' current-menu-item' : '' ) . '">'
			. '<a href="' . esc_url( $dash ) . '" class="espcp-nav-user__btn" aria-label="' . esc_attr__( 'My account', 'esp-course-platform' ) . '" title="' . esc_attr__( 'My account', 'esp-course-platform' ) . '">' . $icon . '</a>'
			. '<ul class="sub-menu">' . $sub . '</ul></li>';
	}

	/** Header icon styles: tiny inline CSS, loaded on every page. */
	public static function header_style(): void {
		if ( ! apply_filters( 'espcp_header_account_icon', true ) ) {
			return;
		}
		wp_register_style( 'espcp-header', false, array(), ESPCP_VERSION );
		wp_enqueue_style( 'espcp-header' );
		wp_add_inline_style(
			'espcp-header',
			'.esp-nav__list > .espcp-nav-user{margin-left:8px}'
			. '.esp-nav__list > .espcp-nav-user > a.espcp-nav-user__btn{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;padding:0;border-radius:50%;background:var(--esp-chip,#e7eef9);color:var(--esp-navy,#113275)}'
			. '.esp-nav__list > .espcp-nav-user > a.espcp-nav-user__btn::after{display:none}'
			. '.esp-nav__list > .espcp-nav-user > a.espcp-nav-user__btn:hover,.esp-nav__list > .espcp-nav-user.current-menu-item > a.espcp-nav-user__btn{background:var(--esp-navy,#113275);color:#fff}'
			. '.esp-header .espcp-nav-user > .sub-menu{left:auto;right:-10px}'
			. '.espcp-nav-user__who span{display:block;padding:8px 12px 10px;margin-bottom:6px;border-bottom:1px solid var(--esp-border,#dde3ec);font-size:13px;font-weight:600;color:var(--esp-text,#4c5b6d);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px}'
			. '.esp-drawer .espcp-nav-user > a.espcp-nav-user__btn{margin-top:8px}'
		);
	}

	/** Create missing pages (activation). Existing pages are never overwritten. */
	public static function install(): void {
		$ids = get_option( self::OPTION, array() );
		$ids = is_array( $ids ) ? $ids : array();
		foreach ( self::PAGES as $key => $def ) {
			if ( ! empty( $ids[ $key ] ) && get_post( (int) $ids[ $key ] ) ) {
				continue;
			}
			$existing = get_page_by_path( $def[1] );
			if ( $existing && str_contains( (string) $existing->post_content, strtok( $def[2], ']' ) ) ) {
				$ids[ $key ] = (int) $existing->ID;
				continue;
			}
			$ids[ $key ] = (int) wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $def[0],
					'post_name'    => $existing ? $def[1] . '-cp' : $def[1],
					'post_content' => '<!-- wp:shortcode -->' . $def[2] . '<!-- /wp:shortcode -->',
				)
			);
		}
		update_option( self::OPTION, $ids, false );
	}

	/** Page id in the current language (Polylang translation when it exists). */
	public static function id( string $key ): int {
		$id = self::base_id( $key );
		if ( $id && function_exists( 'pll_get_post' ) && I18n::lang() ) {
			$tr = (int) pll_get_post( $id, I18n::lang() );
			if ( $tr && 'publish' === get_post_status( $tr ) ) {
				return $tr;
			}
		}
		return $id;
	}

	/** Page id as stored (default language). */
	public static function base_id( string $key ): int {
		$ids = get_option( self::OPTION, array() );
		return (int) ( $ids[ $key ] ?? 0 );
	}

	/**
	 * With Polylang: give every plugin page a language and a translation in
	 * every language (created as a copy with the same shortcode). Runs again
	 * whenever a language is added. Existing translations are never touched.
	 */
	public static function ensure_translations(): void {
		if ( ! I18n::multilingual() || ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_save_post_translations' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$langs = array_keys( I18n::languages() );
		$sig   = md5( wp_json_encode( array( $langs, get_option( self::OPTION ) ) ) );
		if ( get_option( 'espcp_pages_i18n' ) === $sig ) {
			return;
		}
		$default = I18n::default_lang();
		foreach ( self::PAGES as $key => $def ) {
			$base = self::base_id( $key );
			$page = $base ? get_post( $base ) : null;
			if ( ! $page || 'page' !== $page->post_type ) {
				continue;
			}
			$base_lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $base ) : '';
			if ( '' === $base_lang ) {
				pll_set_post_language( $base, $default );
				$base_lang = $default;
			}
			$group = function_exists( 'pll_get_post_translations' ) ? (array) pll_get_post_translations( $base ) : array();
			$group[ $base_lang ] = $base;
			$changed = false;
			foreach ( $langs as $lang ) {
				if ( ! empty( $group[ $lang ] ) && get_post( (int) $group[ $lang ] ) ) {
					continue;
				}
				$new = wp_insert_post(
					array(
						'post_type'    => 'page',
						'post_status'  => 'publish',
						'post_title'   => $page->post_title,
						'post_content' => $page->post_content,
						'post_name'    => $page->post_name . '-' . $lang,
					),
					true
				);
				if ( is_wp_error( $new ) ) {
					continue;
				}
				pll_set_post_language( (int) $new, $lang );
				// Polylang Pro allows the same slug in each language (/it/checkout/); otherwise WordPress keeps "-{lang}".
				wp_update_post( array( 'ID' => (int) $new, 'post_name' => $page->post_name ) );
				$group[ $lang ] = (int) $new;
				$changed        = true;
			}
			if ( $changed ) {
				pll_save_post_translations( array_map( 'intval', $group ) );
			}
		}
		update_option( 'espcp_pages_i18n', $sig, false );
	}

	/**
	 * Language switcher on our pages: Polylang links to the translated page but
	 * drops the query string. Keep it, so switching on /watch/?video=760 opens the
	 * same video on /it/watch/ (the Italian translation when it exists).
	 *
	 * @param string|null $url  Translation URL from Polylang.
	 * @param string      $lang Target language.
	 * @return string|null
	 */
	public static function keep_args_on_language_switch( $url, $lang ) {
		if ( ! $url || ! is_page() ) {
			return $url;
		}
		$id   = get_queried_object_id();
		$keep = array(
			'watch'    => array( 'video' => 'cp_video' ),
			'checkout' => array( 'package' => 'cp_package' ),
			'result'   => array( 'order' => '' ),
			'packages' => array( 'cp_q' => '', 'cp_length' => '', 'cp_sort' => '', 'cp_page' => '' ),
		);
		foreach ( $keep as $key => $args ) {
			if ( ! in_array( $id, self::all_ids( $key ), true ) ) {
				continue;
			}
			foreach ( $args as $arg => $type ) {
				if ( ! isset( $_GET[ $arg ] ) || '' === $_GET[ $arg ] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					continue;
				}
				if ( $type ) {
					// Point to the item in the target language (same video file/price either way).
					$main = I18n::main_post( absint( $_GET[ $arg ] ), $type ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					$tr   = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $main, (string) $lang ) : 0;
					$val  = ( $tr && 'publish' === get_post_status( $tr ) ) ? $tr : $main;
				} else {
					$val = sanitize_text_field( wp_unslash( $_GET[ $arg ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				}
				$url = add_query_arg( $arg, rawurlencode( (string) $val ), $url );
			}
			break;
		}
		return $url;
	}

	/** Every page id (all languages) for a key. @return int[] */
	public static function all_ids( string $key ): array {
		$base = self::base_id( $key );
		$ids  = array( $base );
		if ( $base && function_exists( 'pll_get_post_translations' ) ) {
			$ids = array_merge( $ids, array_values( (array) pll_get_post_translations( $base ) ) );
		}
		return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	}

	public static function url( string $key ): string {
		$id = self::id( $key );
		return $id ? (string) get_permalink( $id ) : home_url( '/' );
	}

	public static function watch_url( int $video_id ): string {
		return add_query_arg( 'video', $video_id, self::url( 'watch' ) );
	}

	public static function checkout_url( int $package_id ): string {
		return add_query_arg( 'package', $package_id, self::url( 'checkout' ) );
	}

	public static function result_url( int $order_id ): string {
		return add_query_arg( 'order', $order_id, self::url( 'result' ) );
	}

	/** Is the current request one of our private pages? */
	public static function is_private_page(): bool {
		if ( ! is_page() ) {
			return false;
		}
		$id = get_queried_object_id();
		foreach ( self::PAGES as $key => $def ) {
			if ( $def[3] && in_array( $id, self::all_ids( $key ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/** Authenticated pages must never be stored by page caches or proxies. */
	public static function no_cache(): void {
		if ( self::is_private_page() ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
			header( 'Cache-Control: no-store, private, max-age=0' );
		}
	}

	/**
	 * Package detail pages use the plugin template unless the theme provides
	 * course-platform/single-package.php.
	 */
	public static function template( string $template ): string {
		if ( is_singular( 'cp_package' ) ) {
			return Templates::locate( 'single-package.php' );
		}
		return $template;
	}

	/**
	 * @param string[] $classes Classes.
	 * @return string[]
	 */
	public static function body_class( array $classes ): array {
		if ( is_singular( 'cp_package' ) || self::is_private_page() || ( is_page() && in_array( get_queried_object_id(), self::all_ids( 'packages' ), true ) ) ) {
			$classes[] = 'espcp-page';
			foreach ( array_keys( self::PAGES ) as $key ) {
				if ( is_page() && in_array( get_queried_object_id(), self::all_ids( $key ), true ) ) {
					$classes[] = 'espcp-page--' . $key;
				}
			}
		}
		return $classes;
	}

	public static function register_assets(): void {
		// Cache-bust on file change so CSS/JS updates show without a hard refresh.
		$v = ESPCP_VERSION . '.' . (int) max( @filemtime( ESPCP_DIR . 'assets/css/front.css' ), @filemtime( ESPCP_DIR . 'assets/js/checkout.js' ), @filemtime( ESPCP_DIR . 'assets/js/packages.js' ), @filemtime( ESPCP_DIR . 'assets/js/account.js' ), @filemtime( ESPCP_DIR . 'assets/js/dashboard.js' ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_register_style( 'espcp-front', ESPCP_URL . 'assets/css/front.css', array(), $v );
		wp_register_script( 'espcp-hls', ESPCP_URL . 'assets/vendor/hls.js/hls.min.js', array(), '1.7.5', true );
		wp_register_script( 'espcp-player', ESPCP_URL . 'assets/js/player.js', array( 'espcp-hls' ), $v, true );
		wp_register_script( 'espcp-account', ESPCP_URL . 'assets/js/account.js', array(), $v, true );
		wp_register_script( 'espcp-packages', ESPCP_URL . 'assets/js/packages.js', array(), $v, true );
		wp_register_script( 'espcp-checkout', ESPCP_URL . 'assets/js/checkout.js', array(), $v, true );
		wp_register_script( 'espcp-dashboard', ESPCP_URL . 'assets/js/dashboard.js', array(), $v, true );
		if ( is_singular( 'cp_package' ) ) {
			wp_enqueue_style( 'espcp-front' );
		}
	}

	/** Enqueue the PayPal JS SDK (checkout only). */
	public static function enqueue_paypal( string $currency ): bool {
		$client = (string) Settings::get( 'paypal.client_id' );
		if ( '' === $client || ! PayPalClient::configured() ) {
			return false;
		}
		$src = add_query_arg(
			array(
				'client-id'       => rawurlencode( $client ),
				'currency'        => rawurlencode( $currency ),
				'intent'          => 'capture',
				'components'      => 'buttons',
				'disable-funding' => 'card',
			),
			'https://www.paypal.com/sdk/js'
		);
		wp_enqueue_script( 'espcp-paypal-sdk', $src, array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		return true;
	}
}
