<?php
/**
 * Template helpers shared by all components.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed inline HTML in editable headings / text.
 */
function esp_kses( $text ) {
	return wp_kses(
		(string) $text,
		array(
			'em'     => array( 'class' => true ),
			'strong' => array(),
			'b'      => array(),
			'i'      => array(),
			'br'     => array(),
			'span'   => array( 'class' => true ),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
				'class'  => true,
			),
			'sup'    => array(),
		)
	);
}

/**
 * Echo inline-safe text.
 */
function esp_t( $text ) {
	echo esp_kses( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Resolve a stored URL: site-relative paths ("/apply/") become absolute.
 */
function esp_url( $url ) {
	$url = (string) $url;
	if ( '' === $url ) {
		return '';
	}
	if ( '/' === $url[0] && ( ! isset( $url[1] ) || '/' !== $url[1] ) ) {
		return home_url( $url );
	}
	return $url;
}

/**
 * Normalise a link field value to array( url, title, target ).
 */
function esp_link( $link ) {
	if ( empty( $link ) ) {
		return null;
	}
	if ( is_string( $link ) ) {
		$link = array( 'url' => $link );
	}
	$link = wp_parse_args(
		(array) $link,
		array(
			'url'    => '',
			'title'  => '',
			'target' => '',
		)
	);
	if ( '' === $link['url'] && '' === $link['title'] ) {
		return null;
	}
	$link['url'] = esp_url( $link['url'] );
	return $link;
}

/**
 * href / target attributes for a link.
 */
function esp_link_attrs( $link ) {
	$link = esp_link( $link );
	if ( ! $link ) {
		return '';
	}
	$attrs = ' href="' . esc_url( $link['url'] ) . '"';
	$ext   = 0 === strpos( $link['url'], 'http' ) && false === strpos( $link['url'], wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( '_blank' === $link['target'] || $ext ) {
		$attrs .= ' target="_blank" rel="noopener"';
	}
	return $attrs;
}

/**
 * Theme asset URL.
 */
function esp_asset( $path ) {
	return ESP_URI . '/assets/' . ltrim( $path, '/' );
}

/**
 * URL for an image value (attachment ID or "img:file" theme asset).
 */
function esp_img_url( $value, $size = 'full' ) {
	if ( empty( $value ) ) {
		return '';
	}
	if ( is_array( $value ) && isset( $value['ID'] ) ) {
		$value = $value['ID'];
	}
	if ( is_numeric( $value ) ) {
		$url = wp_get_attachment_image_url( (int) $value, $size );
		return $url ? $url : '';
	}
	$value = preg_replace( '/^img:/', '', (string) $value );
	if ( preg_match( '#^https?://#', $value ) ) {
		return $value;
	}
	return esp_asset( 'img/' . $value );
}

/**
 * <img> markup for an image value.
 *
 * @param mixed  $value Attachment ID or theme asset reference.
 * @param array  $attrs Extra attributes (class, alt, loading...).
 * @param string $size  Image size.
 */
function esp_img( $value, $attrs = array(), $size = 'full' ) {
	if ( empty( $value ) ) {
		return '';
	}
	$attrs = wp_parse_args(
		$attrs,
		array(
			'alt'      => '',
			'loading'  => 'lazy',
			'decoding' => 'async',
		)
	);
	if ( is_numeric( $value ) ) {
		if ( '' === $attrs['alt'] ) {
			$attrs['alt'] = (string) get_post_meta( (int) $value, '_wp_attachment_image_alt', true );
		}
		return wp_get_attachment_image( (int) $value, $size, false, $attrs );
	}
	$html = '<img src="' . esc_url( esp_img_url( $value ) ) . '"';
	foreach ( $attrs as $k => $v ) {
		$html .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
	}
	return $html . '>';
}

/**
 * Inline icon from assets/icons.
 */
function esp_icon( $name, $class = '' ) {
	if ( empty( $name ) ) {
		return '';
	}
	// Not sanitize_file_name(): it rewrites names that look like file extensions ("key" → "unnamed-file.key").
	$name = preg_replace( '/[^a-z0-9_-]/', '', strtolower( (string) $name ) );
	if ( '' === $name ) {
		return '';
	}
	if ( ! file_exists( ESP_DIR . '/assets/icons/' . $name . '.svg' ) ) {
		return '';
	}
	return '<img class="esp-icon ' . esc_attr( $class ) . '" src="' . esc_url( esp_asset( 'icons/' . $name . '.svg' ) ) . '" alt="" aria-hidden="true">';
}

/**
 * Button component.
 *
 * @param mixed $link Link field value.
 * @param array $args variant (primary|outline|outline-light|ghost), icon_before, icon_after, class.
 */
function esp_button( $link, $args = array() ) {
	$link = esp_link( $link );
	if ( ! $link ) {
		return '';
	}
	$args  = wp_parse_args(
		$args,
		array(
			'variant'     => 'primary',
			'icon_before' => '',
			'icon_after'  => '',
			'class'       => '',
		)
	);
	$html  = '<a class="esp-btn esp-btn--' . esc_attr( $args['variant'] ) . ' ' . esc_attr( $args['class'] ) . '"' . esp_link_attrs( $link ) . '>';
	$html .= esp_icon( $args['icon_before'] );
	$html .= '<span>' . esp_kses( $link['title'] ) . '</span>';
	$html .= esp_icon( $args['icon_after'] );
	return $html . '</a>';
}

/**
 * Eyebrow label ("— WHAT IS PROLOTHERAPY").
 */
function esp_eyebrow( $text, $variant = '' ) {
	if ( '' === (string) $text ) {
		return '';
	}
	return '<p class="esp-eyebrow ' . esc_attr( $variant ) . '"><span class="esp-eyebrow__line" aria-hidden="true"></span>' . esp_kses( $text ) . '</p>';
}

/**
 * Paragraphs from a textarea/wysiwyg value.
 */
function esp_paras( $text, $class = '' ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}
	if ( false === strpos( $text, '<p' ) ) {
		$text = wpautop( $text );
	}
	if ( $class ) {
		$text = str_replace( '<p>', '<p class="' . esc_attr( $class ) . '">', $text );
	}
	return wp_kses_post( $text );
}

/**
 * Global option value (SCF options page, falls back to raw stored rows).
 */
function esp_opt( $name ) {
	static $cache = array();
	$key = ( function_exists( 'esp_pll_options_id' ) ? esp_pll_options_id() : 'options' ) . '|' . $name; // Per language (Polylang).
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}
	if ( esp_has_scf() ) {
		$value = get_field( $name, 'option' );
	} else {
		$schema = esp_options_schema();
		$value  = null;
		if ( isset( $schema[ $name ] ) ) {
			$vals  = esp_unflatten(
				array( $name => $schema[ $name ] ),
				function ( $n ) {
					// Current language first (Polylang), then the default language.
					$id = function_exists( 'esp_pll_options_id' ) ? esp_pll_options_id() : 'options';
					$v  = 'options' !== $id ? get_option( $id . '_' . $n, null ) : null;
					return null !== $v ? $v : get_option( 'options_' . $n, null );
				}
			);
			$value = $vals[ $name ];
		}
	}
	$cache[ $key ] = $value;
	return $value;
}

/**
 * Initials of a person's name (skips titles such as "Dr" and text after a comma).
 */
function esp_initials( $name ) {
	$name  = preg_replace( '/,.*$/', '', wp_strip_all_tags( (string) $name ) );
	$parts = array_values(
		array_filter(
			preg_split( '/\s+/', trim( $name ) ),
			function ( $p ) {
				return '' !== $p && ! preg_match( '/^(dr|prof|mr|mrs|ms)\.?$/i', $p ) && ! preg_match( '/^[A-Z]\.$/', $p );
			}
		)
	);
	if ( ! $parts ) {
		return '';
	}
	$last = count( $parts ) > 1 ? end( $parts ) : '';
	return mb_strtoupper( mb_substr( $parts[0], 0, 1 ) . ( $last ? mb_substr( $last, 0, 1 ) : '' ) );
}
