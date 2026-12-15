<?php
/**
 * Polylang: per-language ESP Settings and an automatic language switcher.
 *
 * - ESP Settings (SCF options page) are stored per language. The default
 *   language keeps the plain "options_*" rows (existing data), every other
 *   language uses "options_{slug}_*" (e.g. options_it_footer_text).
 * - A field that has never been saved in a language shows the default
 *   language value, so a new language starts as a copy and is never blank.
 * - Works for any language added later in Languages → Languages.
 *
 * Does nothing when Polylang is not active.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is Polylang active with at least one language?
 */
function esp_pll_active() {
	return function_exists( 'pll_current_language' ) && function_exists( 'pll_default_language' ) && function_exists( 'pll_languages_list' ) && pll_default_language();
}

/**
 * Language whose ESP Settings are read/saved now. Empty = default language.
 * Front end: the visitor's language. Admin: the language picked in the admin
 * bar language filter ("Show all languages" edits the default language).
 */
function esp_pll_options_lang() {
	if ( ! esp_pll_active() ) {
		return '';
	}
	$lang    = (string) pll_current_language( 'slug' );
	$default = (string) pll_default_language( 'slug' );
	if ( '' === $lang || $lang === $default || ! in_array( $lang, (array) pll_languages_list( array( 'fields' => 'slug' ) ), true ) ) {
		return '';
	}
	return sanitize_key( $lang );
}

/**
 * SCF storage id for the options page in the current language.
 */
function esp_pll_options_id() {
	$lang = esp_pll_options_lang();
	return '' === $lang ? 'options' : 'options_' . $lang;
}

/**
 * Route get_field( …, 'option' ), the ESP Settings form and its save to the
 * current language's storage.
 */
add_filter(
	'acf/validate_post_id',
	function ( $post_id ) {
		if ( 'options' === $post_id || 'option' === $post_id ) {
			return esp_pll_options_id();
		}
		return $post_id;
	},
	20
);

/**
 * Fallback: a value never saved in this language uses the default language
 * value (also pre-fills the admin form). Works at the storage level, so
 * repeaters, groups and links fall back as a whole. A field saved empty in a
 * language stays empty there.
 */
add_filter(
	'acf/pre_load_metadata',
	function ( $value, $post_id, $name, $hidden ) {
		if ( null !== $value || ! is_string( $post_id ) || ! str_starts_with( $post_id, 'options_' ) || '' === (string) $name ) {
			return $value;
		}
		if ( ! esp_pll_active() || ! in_array( substr( $post_id, 8 ), (array) pll_languages_list( array( 'fields' => 'slug' ) ), true ) ) {
			return $value;
		}
		$prefix = $hidden ? '_' : '';
		$own    = get_option( $prefix . $post_id . '_' . $name, null );
		if ( null !== $own ) {
			return $own;
		}
		$default = get_option( $prefix . 'options_' . $name, null );
		return null === $default ? '__return_null' : $default;
	},
	10,
	4
);

/**
 * Show which language is being edited on the ESP Settings page.
 */
add_action(
	'admin_notices',
	function () {
		if ( ! esp_pll_active() || ! is_admin() || empty( $_GET['page'] ) || 'esp-settings' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$current = esp_pll_options_lang();
		$default = (string) pll_default_language( 'slug' );
		$names   = (array) pll_languages_list( array( 'fields' => 'name' ) );
		$slugs   = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$links   = array();
		foreach ( $slugs as $i => $slug ) {
			$label = esc_html( $names[ $i ] ?? strtoupper( $slug ) );
			$on    = ( '' === $current ? $default : $current ) === $slug;
			$links[] = $on ? '<strong>' . $label . '</strong>' : '<a href="' . esc_url( add_query_arg( 'lang', $slug ) ) . '">' . $label . '</a>';
		}
		$editing = '' === $current ? ( $names[ array_search( $default, $slugs, true ) ] ?? $default ) : ( $names[ array_search( $current, $slugs, true ) ] ?? $current );
		echo '<div class="notice notice-info"><p>'
			. sprintf(
				/* translators: %s: language name. */
				esc_html__( 'You are editing the ESP Settings for: %s.', 'esp' ),
				'<strong>' . esc_html( $editing ) . '</strong>'
			)
			. ' ' . esc_html__( 'Switch language:', 'esp' ) . ' ' . implode( ' · ', $links ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			. '<br><span class="description">' . esc_html__( 'Each language is saved separately. Fields not yet saved in a language show the default language text until you change and save them.', 'esp' ) . '</span>'
			. '</p></div>';
	}
);

/**
 * Language switcher items for the top bar.
 * Polylang active: every language with its translated URL (new languages
 * appear automatically). Otherwise: the "Language switcher" setting.
 *
 * @return array<int, array{label:string, url:string, current:bool, code:string}>
 */
function esp_languages() {
	if ( esp_pll_active() && function_exists( 'pll_the_languages' ) && apply_filters( 'esp_polylang_switcher', true ) ) {
		$raw = pll_the_languages(
			array(
				'raw'                    => 1,
				'hide_if_empty'          => 0,
				'hide_if_no_translation' => 0,
				'hide_current'           => 0,
			)
		);
		$out = array();
		foreach ( (array) $raw as $l ) {
			$out[] = array(
				'label'   => strtoupper( (string) $l['slug'] ),
				'url'     => (string) $l['url'],
				'current' => ! empty( $l['current_lang'] ),
				'code'    => (string) $l['slug'],
			);
		}
		if ( count( $out ) > 1 ) {
			return $out;
		}
	}
	$out = array();
	foreach ( (array) esp_opt( 'languages' ) as $l ) {
		if ( empty( $l['label'] ) ) {
			continue;
		}
		$out[] = array(
			'label'   => (string) $l['label'],
			'url'     => esp_url( (string) ( $l['url'] ?? '' ) ),
			'current' => ! empty( $l['current'] ),
			'code'    => strtolower( (string) $l['label'] ),
		);
	}
	return $out;
}

/*
 * ---------------------------------------------------------------------------
 * Fixed theme labels (cookie banner, form messages, buttons, …).
 * Every __( '…', 'esp' ) string of the theme is listed in Languages →
 * Translations (group "ESP theme") and translated there for each language.
 * ---------------------------------------------------------------------------
 */

/**
 * All translatable theme strings, found by scanning the theme's PHP files.
 *
 * @return string[]
 */
function esp_pll_theme_strings() {
	$found = array();
	$it    = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( ESP_DIR, FilesystemIterator::SKIP_DOTS ) );
	$q     = "'((?:[^'\\\\]|\\\\.)*)'";
	$re    = array(
		'/\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*' . $q . '\s*,\s*\'esp\'\s*\)/',
		'/\b(?:_x|_ex|esc_html_x|esc_attr_x)\(\s*' . $q . '\s*,\s*' . $q . '\s*,\s*\'esp\'\s*\)/',
		'/\b_n\(\s*' . $q . '\s*,\s*' . $q . '\s*,[^;]*?\'esp\'\s*\)/',
	);
	foreach ( $it as $file ) {
		if ( 'php' !== $file->getExtension() || false !== strpos( $file->getPathname(), '/node_modules/' ) ) {
			continue;
		}
		$src = (string) file_get_contents( $file->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		foreach ( $re as $i => $pattern ) {
			if ( preg_match_all( $pattern, $src, $m ) ) {
				foreach ( $m[1] as $s ) {
					$found[] = str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $s );
				}
				if ( 2 === $i ) {
					foreach ( $m[2] as $s ) {
						$found[] = str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $s );
					}
				}
			}
		}
	}
	$found = array_values( array_unique( array_filter( $found, 'strlen' ) ) );
	sort( $found );
	return $found;
}

/**
 * Register the strings on Polylang's Translations screen.
 */
add_action(
	'admin_init',
	function () {
		if ( ! function_exists( 'pll_register_string' ) || empty( $_GET['page'] ) || 'mlang_strings' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		foreach ( esp_pll_theme_strings() as $s ) {
			pll_register_string( wp_html_excerpt( $s, 40, '…' ), $s, 'ESP theme', strlen( $s ) > 80 );
		}
		foreach ( esp_pll_choice_labels() as $s ) {
			pll_register_string( wp_html_excerpt( $s, 40, '…' ), $s, 'ESP theme', false );
		}
	}
);

/**
 * Dropdown / radio / checkbox choice labels of the theme's SCF fields
 * (programme session types and the like), including fields added in the SCF screens.
 *
 * @return string[]
 */
function esp_pll_choice_labels() {
	if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
		return array();
	}
	$out  = array();
	$walk = function ( $fields ) use ( &$walk, &$out ) {
		foreach ( (array) $fields as $f ) {
			if ( ! empty( $f['choices'] ) && is_array( $f['choices'] ) ) {
				foreach ( $f['choices'] as $label ) {
					if ( is_string( $label ) && '' !== trim( $label ) ) {
						$out[] = $label;
					}
				}
			}
			foreach ( array( 'sub_fields', 'layouts' ) as $k ) {
				if ( ! empty( $f[ $k ] ) ) {
					$walk( 'layouts' === $k ? array_merge( ...array_map( static fn( $l ) => (array) ( $l['sub_fields'] ?? array() ), (array) $f[ $k ] ) ) : $f[ $k ] );
				}
			}
		}
	};
	foreach ( acf_get_field_groups() as $group ) {
		$walk( acf_get_fields( $group ) );
	}
	// Course names (translated with the course itself) and contact form names are content, not labels.
	$dynamic = array_values( function_exists( 'esp_course_choices' ) ? esp_course_choices() : array() );
	if ( function_exists( 'esp_cf7_form_choices' ) ) {
		$dynamic = array_merge( $dynamic, array_slice( array_values( esp_cf7_form_choices() ), 1 ) );
	}
	return array_values( array_diff( array_unique( $out ), $dynamic ) );
}

/**
 * Fill in the starting Italian (inc/content/choices-it.php) for every choice label
 * that has no translation yet. Runs once per change of that file; translations
 * typed on Languages → Translations are never overwritten.
 */
add_action(
	'admin_init',
	function () {
		if ( ! esp_pll_active() || ! class_exists( 'PLL_MO' ) || ! function_exists( 'PLL' ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$file  = ESP_DIR . '/inc/content/choices-it.php';
		$stamp = (string) filemtime( $file );
		if ( get_option( 'esp_choices_it_seeded' ) === $stamp ) {
			return;
		}
		$lang = PLL()->model->get_language( 'it' );
		if ( $lang ) {
			$map = (array) include $file;
			$mo  = new PLL_MO();
			$mo->import_from_db( $lang );
			$added = 0;
			foreach ( $map as $en => $it ) {
				if ( $mo->translate( $en ) === $en && $it !== $en ) {
					$mo->add_entry( $mo->make_entry( $en, $it ) );
					++$added;
				}
			}
			if ( $added ) {
				$mo->export_to_db( $lang );
			}
		}
		update_option( 'esp_choices_it_seeded', $stamp, false );
	}
);

/**
 * Language of the post being edited in the admin (block editor, AJAX block
 * forms, and "+" new translations), or '' when not editing a post.
 */
function esp_pll_edit_lang() {
	if ( ! function_exists( 'pll_get_post_language' ) ) {
		return '';
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only: picks a display language.
	if ( ! empty( $_GET['new_lang'] ) ) {
		return sanitize_key( wp_unslash( $_GET['new_lang'] ) );
	}
	$pid = 0;
	foreach ( array( 'post_id', 'post' ) as $k ) {
		if ( ! empty( $_REQUEST[ $k ] ) && is_numeric( $_REQUEST[ $k ] ) ) {
			$pid = (int) $_REQUEST[ $k ];
			break;
		}
	}
	// phpcs:enable
	if ( ! $pid && ! empty( $GLOBALS['post'] ) && $GLOBALS['post'] instanceof WP_Post ) {
		$pid = (int) $GLOBALS['post']->ID;
	}
	return $pid ? (string) pll_get_post_language( $pid ) : '';
}

/**
 * Show dropdown choices in the language of the course/page being edited
 * (the same translations as Languages → Translations, group "ESP theme").
 * Only labels change; the saved values (theory, workshop, live…) stay the same.
 */
foreach ( array( 'select', 'radio', 'checkbox', 'button_group' ) as $esp_choice_type ) {
	add_filter(
		'acf/load_field/type=' . $esp_choice_type,
		function ( $field ) {
			if ( ! is_admin() || empty( $field['choices'] ) || ! is_array( $field['choices'] ) || ! function_exists( 'pll_translate_string' ) ) {
				return $field;
			}
			// Never on the SCF field editor itself, where the labels are edited.
			if ( function_exists( 'get_current_screen' ) && get_current_screen() && 'acf-field-group' === get_current_screen()->post_type ) {
				return $field;
			}
			$lang = esp_pll_edit_lang();
			if ( '' === $lang && function_exists( 'get_current_screen' ) && get_current_screen() && false !== strpos( (string) get_current_screen()->id, 'esp-settings' ) ) {
				$lang = esp_pll_options_lang(); // ESP Settings: language picked in the admin bar.
			}
			if ( '' === $lang ) {
				return $field;
			}
			$courses = function_exists( 'esp_course_choices' ) ? esp_course_choices() : array();
			foreach ( $field['choices'] as $value => $label ) {
				if ( ! is_string( $label ) || '' === $label ) {
					continue;
				}
				if ( isset( $courses[ $value ] ) && $courses[ $value ] === $label ) {
					// Course: show the title of its translation in this language (the saved value stays the same).
					$cid = get_page_by_path( (string) $value, OBJECT, 'esp_course' );
					$tr  = $cid ? (int) pll_get_post( $cid->ID, $lang ) : 0;
					if ( $tr ) {
						$when                       = trim( get_post_meta( $cid->ID, 'day', true ) . ' ' . get_post_meta( $cid->ID, 'month', true ) );
						$field['choices'][ $value ] = get_the_title( $tr ) . ( $when ? ' · ' . $when : '' );
					}
					continue;
				}
				$field['choices'][ $value ] = pll_translate_string( $label, $lang );
			}
			return $field;
		}
	);
}
unset( $esp_choice_type );

/**
 * Use the Polylang translation of a theme string on the front end
 * (also in AJAX/REST answers such as form messages). Admin screens stay in
 * the editor's own language.
 */
function esp_pll_translate( $translation, $text ) {
	if ( ! function_exists( 'pll__' ) || ! did_action( 'pll_language_defined' ) || ( is_admin() && ! wp_doing_ajax() ) ) {
		return $translation;
	}
	$t = pll__( $text );
	return ( $t !== $text ) ? $t : $translation;
}
add_filter( 'gettext_esp', 'esp_pll_translate', 10, 2 );
add_filter(
	'gettext_with_context_esp',
	function ( $translation, $text ) {
		return esp_pll_translate( $translation, $text );
	},
	10,
	2
);
add_filter(
	'ngettext_esp',
	function ( $translation, $single, $plural, $number ) {
		return esp_pll_translate( $translation, 1 === (int) $number ? $single : $plural );
	},
	10,
	4
);

/**
 * Contact Form 7 submissions arrive over the REST API without a language,
 * so accept courses of every language in the "Course of interest" check.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		if ( '' !== $route && false !== strpos( $route, '/contact-form-7/' ) && 'esp_course' === $q->get( 'post_type' ) ) {
			$q->set( 'lang', '' );
		}
	},
	0
);

/**
 * "+" (add translation) copies the whole page: blocks, block images, featured
 * image, fields and categories, so only the text has to be changed. This is
 * Polylang Pro's "content duplication" button (Languages panel), switched on by
 * default for every translatable type. Switching it off there is respected.
 */
add_filter(
	'get_user_metadata',
	function ( $value, $user_id, $meta_key, $single ) {
		if ( 'pll_duplicate_content' !== $meta_key || ! function_exists( 'pll_is_translated_post_type' ) ) {
			return $value;
		}
		static $busy = false;
		if ( $busy ) {
			return $value;
		}
		$busy  = true;
		$saved = get_user_meta( (int) $user_id, 'pll_duplicate_content', true );
		$busy  = false;
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( get_post_types( array( 'show_ui' => true ) ) as $type ) {
			if ( ! array_key_exists( $type, $saved ) && pll_is_translated_post_type( $type ) ) {
				$saved[ $type ] = true;
			}
		}
		return array( $saved ); // get_metadata() unwraps index 0 for $single.
	},
	10,
	4
);
