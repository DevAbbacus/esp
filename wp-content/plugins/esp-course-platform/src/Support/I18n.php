<?php
/**
 * Multilingual support (Polylang / Polylang Pro).
 *
 * Packages, videos and video categories stay ONE record each, so prices, the
 * video list, purchases and access are shared by every language. Each record
 * stores its text per language (title, short description, description) in
 * `_cp_i18n` meta; the default language uses the normal WordPress fields.
 * Front-end labels are registered on Languages → Translations (group
 * "ESP Course Platform"). Languages added later in Polylang appear everywhere
 * automatically. Without Polylang every method is a no-op.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Language detection, per-language text and string translation.
 */
final class I18n {

	public const META        = '_cp_i18n';
	public const USER_META   = 'espcp_lang';
	public const HEADER      = 'X-ESPCP-Lang';
	public const GROUP       = 'ESP Course Platform';
	public const POST_TYPES  = array( 'cp_package', 'cp_video' );
	public const TAXONOMIES  = array( 'cp_video_category', 'cp_video_tag' );
	public const POST_FIELDS = array( 'title', 'excerpt', 'content' );
	public const TERM_FIELDS = array( 'name', 'description' );

	/** Language forced for emails/cron (null = detect). */
	private static ?string $forced = null;

	/** @var array<string,array<string,string>>|null slug => [name, locale]. */
	private static ?array $langs = null;

	public static function init(): void {
		// One record per package/video/category: Polylang must not split them into copies.
		add_filter( 'pll_get_post_types', array( self::class, 'untranslated_types' ), 20 );
		add_filter( 'pll_get_taxonomies', array( self::class, 'untranslated_taxonomies' ), 20 );

		add_filter( 'the_title', array( self::class, 'filter_title' ), 10, 2 );
		add_filter( 'get_the_excerpt', array( self::class, 'filter_excerpt' ), 10, 2 );
		foreach ( self::TAXONOMIES as $tax ) {
			add_filter( 'get_' . $tax, array( self::class, 'filter_term' ) );
		}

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
	/* Per-language text of packages, videos and categories                */
	/* ------------------------------------------------------------------ */

	/** @return array<string,array<string,string>> lang => field => text */
	public static function post_texts( int $post_id ): array {
		$v = get_post_meta( $post_id, self::META, true );
		return is_array( $v ) ? $v : array();
	}

	/** @return array<string,array<string,string>> */
	public static function term_texts( int $term_id ): array {
		$v = get_term_meta( $term_id, self::META, true );
		return is_array( $v ) ? $v : array();
	}

	/** Translated field, or '' when not translated (callers fall back to the default). */
	public static function post_field( int $post_id, string $field, ?string $lang = null ): string {
		$lang = $lang ?? self::lang();
		if ( '' === $lang || $lang === self::default_lang() ) {
			return '';
		}
		return trim( (string) ( self::post_texts( $post_id )[ $lang ][ $field ] ?? '' ) );
	}

	/** Title in the current language. */
	public static function title( int $post_id ): string {
		$t = self::post_field( $post_id, 'title' );
		return '' !== $t ? $t : get_post_field( 'post_title', $post_id, 'raw' );
	}

	/** Description (post content, unfiltered) in the current language. */
	public static function content( int $post_id ): string {
		$t = self::post_field( $post_id, 'content' );
		return '' !== $t ? $t : (string) get_post_field( 'post_content', $post_id, 'raw' );
	}

	/** Short description in the current language ('' if none). */
	public static function excerpt( int $post_id ): string {
		$t = self::post_field( $post_id, 'excerpt' );
		if ( '' !== $t ) {
			return $t;
		}
		// A translated description without a translated excerpt: trim the description.
		if ( '' !== self::post_field( $post_id, 'content' ) ) {
			return '';
		}
		return (string) get_post_field( 'post_excerpt', $post_id, 'raw' );
	}

	/**
	 * Save per-language texts (only non-default languages).
	 *
	 * @param array<string,array<string,string>> $in lang => field => raw text.
	 */
	public static function save_post_texts( int $post_id, array $in ): void {
		$out = self::post_texts( $post_id );
		foreach ( self::other_languages() as $lang => $info ) {
			if ( ! isset( $in[ $lang ] ) || ! is_array( $in[ $lang ] ) ) {
				continue;
			}
			$row = array(
				'title'   => sanitize_text_field( (string) ( $in[ $lang ]['title'] ?? '' ) ),
				'excerpt' => sanitize_textarea_field( (string) ( $in[ $lang ]['excerpt'] ?? '' ) ),
				'content' => wp_kses_post( (string) ( $in[ $lang ]['content'] ?? '' ) ),
			);
			if ( '' === implode( '', $row ) ) {
				unset( $out[ $lang ] );
			} else {
				$out[ $lang ] = $row;
			}
		}
		if ( $out ) {
			update_post_meta( $post_id, self::META, $out );
		} else {
			delete_post_meta( $post_id, self::META );
		}
	}

	/** @param array<string,array<string,string>> $in */
	public static function save_term_texts( int $term_id, array $in ): void {
		$out = self::term_texts( $term_id );
		foreach ( self::other_languages() as $lang => $info ) {
			if ( ! isset( $in[ $lang ] ) || ! is_array( $in[ $lang ] ) ) {
				continue;
			}
			$row = array(
				'name'        => sanitize_text_field( (string) ( $in[ $lang ]['name'] ?? '' ) ),
				'description' => sanitize_textarea_field( (string) ( $in[ $lang ]['description'] ?? '' ) ),
			);
			if ( '' === implode( '', $row ) ) {
				unset( $out[ $lang ] );
			} else {
				$out[ $lang ] = $row;
			}
		}
		if ( $out ) {
			update_term_meta( $term_id, self::META, $out );
		} else {
			delete_term_meta( $term_id, self::META );
		}
	}

	/** Languages that have a translated title. @return string[] */
	public static function translated_langs( int $post_id ): array {
		return array_keys( array_filter( self::post_texts( $post_id ), static fn( $r ) => '' !== trim( (string) ( $r['title'] ?? '' ) ) ) );
	}

	/* ------------------------------------------------------------------ */
	/* Filters                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * @param array<string,string> $types
	 * @return array<string,string>
	 */
	public static function untranslated_types( $types ) {
		foreach ( self::POST_TYPES as $t ) {
			unset( $types[ $t ] );
		}
		return $types;
	}

	/**
	 * @param array<string,string> $tax
	 * @return array<string,string>
	 */
	public static function untranslated_taxonomies( $tax ) {
		foreach ( self::TAXONOMIES as $t ) {
			unset( $tax[ $t ] );
		}
		return $tax;
	}

	/** @param string $title @param int|\WP_Post $id */
	public static function filter_title( $title, $id = 0 ) {
		if ( ! $id || ! self::front() || ! self::translating() ) {
			return $title;
		}
		$id = is_object( $id ) ? (int) $id->ID : (int) $id;
		if ( ! in_array( get_post_type( $id ), self::POST_TYPES, true ) ) {
			return $title;
		}
		$t = self::post_field( $id, 'title' );
		return '' !== $t ? $t : $title; // Saved with sanitize_text_field (no tags).
	}

	/** @param string $excerpt @param \WP_Post|null $post */
	public static function filter_excerpt( $excerpt, $post = null ) {
		if ( ! $post || ! self::front() || ! self::translating() || ! in_array( $post->post_type, self::POST_TYPES, true ) ) {
			return $excerpt;
		}
		$t = self::excerpt( (int) $post->ID );
		if ( '' === $t && '' !== self::post_field( (int) $post->ID, 'content' ) ) {
			$t = wp_trim_words( wp_strip_all_tags( self::content( (int) $post->ID ) ), 30 );
		}
		return '' !== $t ? $t : $excerpt;
	}

	/** @param \WP_Term $term */
	public static function filter_term( $term ) {
		if ( ! ( $term instanceof \WP_Term ) || ! self::front() || ! self::translating() ) {
			return $term;
		}
		$row = self::term_texts( (int) $term->term_id )[ self::lang() ] ?? array();
		if ( ! empty( $row['name'] ) ) {
			$term->name = (string) $row['name'];
		}
		if ( ! empty( $row['description'] ) ) {
			$term->description = (string) $row['description'];
		}
		return $term;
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
