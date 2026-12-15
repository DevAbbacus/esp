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
