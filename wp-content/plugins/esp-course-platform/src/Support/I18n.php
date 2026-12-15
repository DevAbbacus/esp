<?php
/**
 * Multilingual support (Polylang / Polylang Pro).
 *
 * Packages, videos, video categories and video tags are translated the Polylang
 * way: the + icon creates a copy per language, where only the text changes.
 * The default-language (English) item stays the "main" one: it holds the price,
 * the video file, the package/video list, orders, access and watch progress,
 * so every language shares them. Front-end labels are translated on
 * Languages > Translations (group "ESP Course Platform"). Languages added later
 * in Polylang work the same way. Without Polylang every method is a no-op.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Language detection, per-language text and string translation.
 */
final class I18n {

	public const USER_META   = 'espcp_lang';
	public const HEADER      = 'X-ESPCP-Lang';
	public const GROUP       = 'ESP Course Platform';
	public const POST_TYPES  = array( 'cp_package', 'cp_video' );
	public const TAXONOMIES  = array( 'cp_video_category', 'cp_video_tag' );

	/** Language forced for emails/cron (null = detect). */
	private static ?string $forced = null;

	/** @var array<string,array<string,string>>|null slug => [name, locale]. */
	private static ?array $langs = null;

	public static function init(): void {
		// Always translatable with Polylang's + icon (videos and video categories are not public, so Polylang would not offer them).
		add_filter( 'pll_get_post_types', array( self::class, 'translated_types' ), 20, 2 );
		add_filter( 'pll_get_taxonomies', array( self::class, 'translated_taxonomies' ), 20, 2 );
		add_action( 'admin_init', array( self::class, 'assign_missing_languages' ) );

		$domain = 'esp-course-platform';
		add_filter( 'gettext_' . $domain, array( self::class, 'filter_gettext' ), 10, 2 );
		add_filter( 'gettext_with_context_' . $domain, array( self::class, 'filter_gettext' ), 10, 2 );
		add_filter( 'ngettext_' . $domain, array( self::class, 'filter_ngettext' ), 10, 4 );
		add_filter( 'ngettext_with_context_' . $domain, array( self::class, 'filter_ngettext' ), 10, 4 );

		add_action( 'admin_init', array( self::class, 'register_strings' ) );
		add_action( 'template_redirect', array( self::class, 'remember_user_language' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Languages                                                           */
	/* ------------------------------------------------------------------ */

	/** Is Polylang loaded? */
	public static function active(): bool {
		return function_exists( 'pll_languages_list' ) && function_exists( 'pll_default_language' );
	}

	/**
	 * Languages configured in Polylang, default first.
	 *
	 * @return array<string,array{name:string,locale:string}>
	 */
	public static function languages(): array {
		if ( null !== self::$langs ) {
			return self::$langs;
		}
		if ( ! self::active() ) {
			return array();
		}
		$slugs   = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$names   = (array) pll_languages_list( array( 'fields' => 'name' ) );
		$locales = (array) pll_languages_list( array( 'fields' => 'locale' ) );
		$out     = array();
		foreach ( $slugs as $i => $slug ) {
			$out[ (string) $slug ] = array(
				'name'   => (string) ( $names[ $i ] ?? $slug ),
				'locale' => (string) ( $locales[ $i ] ?? '' ),
			);
		}
		$default = (string) pll_default_language();
		if ( isset( $out[ $default ] ) ) {
			$out = array( $default => $out[ $default ] ) + $out;
		}
		if ( $out && did_action( 'pll_init' ) ) {
			self::$langs = $out; // Cache only once Polylang is fully loaded.
		}
		return $out;
	}

	/** More than one language? (Translation fields only show then.) */
	public static function multilingual(): bool {
		return count( self::languages() ) > 1;
	}

	public static function default_lang(): string {
		return self::active() ? (string) pll_default_language() : '';
	}

	/** Non-default languages (the ones edited in the "Translations" boxes). @return array<string,array{name:string,locale:string}> */
	public static function other_languages(): array {
		$all = self::languages();
		unset( $all[ self::default_lang() ] );
		return $all;
	}

	public static function valid( string $lang ): bool {
		return '' !== $lang && isset( self::languages()[ $lang ] );
	}

	/**
	 * Language of the current output: forced (emails) → REST header/param sent
	 * by our scripts → Polylang's current language → default.
	 */
	public static function lang(): string {
		if ( null !== self::$forced ) {
			return self::$forced;
		}
		if ( ! self::active() ) {
			return '';
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$h = isset( $_SERVER['HTTP_X_ESPCP_LANG'] ) ? sanitize_key( wp_unslash( $_SERVER['HTTP_X_ESPCP_LANG'] ) ) : '';
			$h = $h ?: ( isset( $_GET['lang'] ) ? sanitize_key( wp_unslash( $_GET['lang'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( self::valid( $h ) ) {
				return $h;
			}
		}
		$cur = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : '';
		return self::valid( $cur ) ? $cur : self::default_lang();
	}

	/** Is the current output in a language other than the default? */
	public static function translating(): bool {
		$l = self::lang();
		return '' !== $l && $l !== self::default_lang();
	}

	/**
	 * Run $fn in a language (emails, invoices, cron). Also switches the
	 * WordPress locale so dates and core strings match.
	 *
	 * @template T
	 * @param callable():T $fn
	 * @return T
	 */
	public static function with_lang( string $lang, callable $fn ) {
		if ( ! self::valid( $lang ) ) {
			return $fn();
		}
		$prev         = self::$forced;
		self::$forced = $lang;
		$locale       = self::languages()[ $lang ]['locale'];
		$switched     = $locale && function_exists( 'switch_to_locale' ) && switch_to_locale( $locale );
		try {
			return $fn();
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
			self::$forced = $prev;
		}
	}

	/** Language a customer last used on the site (default if unknown). */
	public static function user_lang( int $user_id ): string {
		$l = (string) get_user_meta( $user_id, self::USER_META, true );
		return self::valid( $l ) ? $l : self::default_lang();
	}

	/** @template T @param callable():T $fn @return T */
	public static function for_user( int $user_id, callable $fn ) {
		return self::active() && $user_id ? self::with_lang( self::user_lang( $user_id ), $fn ) : $fn();
	}

	/** Remember the language of logged-in visitors so their emails match. */
	public static function remember_user_language(): void {
		if ( ! self::multilingual() || ! is_user_logged_in() ) {
			return;
		}
		self::save_user_lang( get_current_user_id() );
	}

	public static function save_user_lang( int $user_id ): void {
		$l = self::lang();
		if ( $user_id && self::valid( $l ) && get_user_meta( $user_id, self::USER_META, true ) !== $l ) {
			update_user_meta( $user_id, self::USER_META, $l );
		}
	}

	/** Front-end, REST and AJAX output (never the admin edit screens). */
	private static function front(): bool {
		return ! is_admin() || wp_doing_ajax();
	}

	/* ------------------------------------------------------------------ */
	/* Translated packages, videos and terms                               */
	/* ------------------------------------------------------------------ */

	/** Does Polylang translate this post type? */
	public static function translates( string $post_type ): bool {
		return function_exists( 'pll_is_translated_post_type' ) && function_exists( 'pll_get_post' ) && pll_is_translated_post_type( $post_type );
	}

	/**
	 * The main item of a translation group: the default-language post (holds the
	 * price, video file, access…). $id itself without Polylang or English version.
	 */
	public static function main_post( int $id, string $post_type ): int {
		if ( $id && self::translates( $post_type ) ) {
			$d = (int) pll_get_post( $id, self::default_lang() );
			if ( $d && get_post_type( $d ) === $post_type ) {
				return $d;
			}
		}
		return $id;
	}

	/** The translation to show in the current language (published), else $id. */
	public static function shown_post( int $id, string $post_type ): int {
		if ( $id && self::translates( $post_type ) ) {
			$lang = self::lang();
			$t    = $lang ? (int) pll_get_post( $id, $lang ) : 0;
			if ( $t && 'publish' === get_post_status( $t ) ) {
				return $t;
			}
		}
		return $id;
	}

	/**
	 * Items made before Polylang translated them have no language, so Polylang hides
	 * them (pages 404, terms vanish) and cannot link translations. Give them the
	 * default language, like Polylang's own "content without language" tool.
	 */
	public static function assign_missing_languages(): void {
		if ( ! self::active() || ! function_exists( 'pll_set_post_language' ) || ! current_user_can( 'cp_manage_courses' ) ) {
			return;
		}
		$default = self::default_lang();
		foreach ( self::POST_TYPES as $type ) {
			if ( ! self::translates( $type ) ) {
				continue;
			}
			$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'lang' => '', 'suppress_filters' => false ) );
			foreach ( $ids as $id ) {
				if ( ! pll_get_post_language( (int) $id ) ) {
					pll_set_post_language( (int) $id, $default );
				}
			}
		}
		foreach ( self::TAXONOMIES as $tax ) {
			if ( ! function_exists( 'pll_is_translated_taxonomy' ) || ! pll_is_translated_taxonomy( $tax ) ) {
				continue;
			}
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids', 'lang' => '' ) );
			foreach ( is_array( $terms ) ? $terms : array() as $tid ) {
				if ( ! pll_get_term_language( (int) $tid ) ) {
					pll_set_term_language( (int) $tid, $default );
				}
			}
		}
	}

	/**
	 * Packages and videos are always translatable (no checkbox in Languages > Settings).
	 *
	 * @param array<string,string> $types
	 * @param bool                 $is_settings
	 * @return array<string,string>
	 */
	public static function translated_types( $types, $is_settings = false ) {
		foreach ( self::POST_TYPES as $t ) {
			if ( $is_settings ) {
				unset( $types[ $t ] );
			} else {
				$types[ $t ] = $t;
			}
		}
		return $types;
	}

	/**
	 * Video categories and tags are always translatable.
	 *
	 * @param array<string,string> $tax
	 * @param bool                 $is_settings
	 * @return array<string,string>
	 */
	public static function translated_taxonomies( $tax, $is_settings = false ) {
		foreach ( self::TAXONOMIES as $t ) {
			if ( $is_settings ) {
				unset( $tax[ $t ] );
			} else {
				$tax[ $t ] = $t;
			}
		}
		return $tax;
	}

	/** Translate a plugin label with Polylang's string translations. */
	public static function translate( string $translation, string $text ): string {
		if ( ! function_exists( 'pll_translate_string' ) ) {
			return $translation;
		}
		if ( null === self::$forced ) {
			// Admin screens stay in the admin's language; front-end waits for Polylang to pick the language.
			if ( ! self::front() || ( ! did_action( 'pll_language_defined' ) && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) ) {
				return $translation;
			}
		}
		$lang = self::lang();
		if ( ! self::valid( $lang ) ) {
			return $translation;
		}
		$t = (string) pll_translate_string( $text, $lang );
		return ( '' !== $t && $t !== $text ) ? $t : $translation;
	}

	/** @param string $translation @param string $text */
	public static function filter_gettext( $translation, $text ) {
		return self::translate( (string) $translation, (string) $text );
	}

	/** @param string $translation @param string $single @param string $plural @param int $n */
	public static function filter_ngettext( $translation, $single, $plural, $n ) {
		return self::translate( (string) $translation, 1 === (int) $n ? (string) $single : (string) $plural );
	}

	/** Free text from settings (invoice footer/terms): translatable on Languages → Translations. */
	public static function setting_text( string $value ): string {
		if ( '' === trim( $value ) || ! function_exists( 'pll_translate_string' ) ) {
			return $value;
		}
		$lang = self::lang();
		return self::valid( $lang ) ? (string) pll_translate_string( $value, $lang ) : $value;
	}

	/* ------------------------------------------------------------------ */
	/* Languages → Translations screen                                     */
	/* ------------------------------------------------------------------ */

	public static function register_strings(): void {
		if ( ! function_exists( 'pll_register_string' ) || empty( $_GET['page'] ) || 'mlang_strings' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		foreach ( self::strings() as $s ) {
			pll_register_string( wp_html_excerpt( $s, 40, '…' ), $s, self::GROUP, strlen( $s ) > 80 );
		}
		foreach ( array( 'invoice.footer', 'invoice.terms' ) as $key ) {
			$v = (string) Settings::get( $key );
			if ( '' !== trim( $v ) ) {
				pll_register_string( $key, $v, self::GROUP . ' – ' . __( 'settings', 'esp-course-platform' ), true );
			}
		}
	}

	/**
	 * Every customer-facing label in the plugin (admin-only screens excluded).
	 *
	 * @return string[]
	 */
	public static function strings(): array {
		$found = array();
		$q     = "'((?:[^'\\\\]|\\\\.)*)'";
		$d     = "\\s*,\\s*'esp-course-platform'\\s*\\)";
		$re    = array(
			'/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*' . $q . $d . '/',
			'/\b(?:_x|_ex|esc_html_x|esc_attr_x)\(\s*' . $q . '\s*,\s*' . $q . $d . '/',
			'/\b(?:_n|_n_noop)\(\s*' . $q . '\s*,\s*' . $q . '\s*,[^;]*?\'esp-course-platform\'\s*\)/',
		);
		$files = array_merge(
			glob( ESPCP_DIR . 'templates/*.php' ) ?: array(),
			glob( ESPCP_DIR . 'src/{Frontend,Notifications,Payments,Billing,Access,Api}/*.php', GLOB_BRACE ) ?: array(),
			array( ESPCP_DIR . 'src/Support/Dates.php', ESPCP_DIR . 'src/Support/Money.php' )
		);
		foreach ( $files as $file ) {
			if ( ! is_readable( $file ) ) {
				continue;
			}
			$src = (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			foreach ( $re as $i => $pattern ) {
				if ( ! preg_match_all( $pattern, $src, $m ) ) {
					continue;
				}
				$groups = 2 === $i ? array( $m[1], $m[2] ) : array( $m[1] );
				foreach ( $groups as $g ) {
					foreach ( $g as $s ) {
						$found[] = str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $s );
					}
				}
			}
		}
		$found = array_values( array_unique( array_filter( $found, 'strlen' ) ) );
		sort( $found );
		return $found;
	}
}
