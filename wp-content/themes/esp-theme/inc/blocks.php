<?php
/**
 * SCF block registration.
 *
 * Each folder in /blocks contains:
 *   block.json  – block metadata (SCF reads the "acf" key)
 *   fields.php  – field schema (see inc/fields.php)
 *   render.php  – the component template
 *
 * When SCF is active the blocks are full SCF blocks edited in the sidebar.
 * When SCF is missing they are still registered as dynamic blocks rendering
 * the same saved data, so the front end never breaks.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * All block directories keyed by block name (esp/slug).
 */
function esp_block_dirs() {
	static $dirs = null;
	if ( null === $dirs ) {
		$dirs = array();
		foreach ( (array) glob( ESP_DIR . '/blocks/*/block.json' ) as $json ) {
			$dirs[ 'esp/' . basename( dirname( $json ) ) ] = dirname( $json );
		}
	}
	return $dirs;
}

/**
 * Field schema for a block.
 */
function esp_block_schema( $block_name ) {
	static $cache = array();
	if ( ! isset( $cache[ $block_name ] ) ) {
		$dirs                 = esp_block_dirs();
		$file                 = isset( $dirs[ $block_name ] ) ? $dirs[ $block_name ] . '/fields.php' : '';
		$schema               = ( $file && file_exists( $file ) ) ? include $file : array();
		// Every section gets the same spacing controls (px, empty = design default).
		$schema['space_top']    = array( 'type' => 'number', 'label' => __( 'Space above (px)', 'esp' ), 'width' => 50, 'instructions' => __( 'Leave empty for the default spacing.', 'esp' ) );
		$schema['space_bottom'] = array( 'type' => 'number', 'label' => __( 'Space below (px)', 'esp' ), 'width' => 50, 'instructions' => __( 'Leave empty for the default spacing.', 'esp' ) );
		$cache[ $block_name ]   = $schema;
	}
	return $cache[ $block_name ];
}

add_filter(
	'block_categories_all',
	function ( $categories ) {
		array_unshift(
			$categories,
			array(
				'slug'  => 'esp',
				'title' => __( 'ESP Sections', 'esp' ),
				'icon'  => null,
			)
		);
		return $categories;
	}
);

add_action(
	'init',
	function () {
		foreach ( esp_block_dirs() as $name => $dir ) {
			$args = array();
			if ( ! esp_has_scf() ) {
				$args = array(
					'render_callback' => 'esp_render_block_fallback',
					'attributes'      => array(
						'name' => array( 'type' => 'string' ),
						'data' => array( 'type' => 'object' ),
						'mode' => array( 'type' => 'string' ),
					),
				);
			}
			register_block_type( $dir, $args );
		}
	},
	5
);

/*
 * Since WordPress 6.9 the styles of blocks rendered in the page body are moved
 * into the head right after wp-block-library, which prints before the theme
 * stylesheet. Printing main.css ahead of wp-block-library keeps the cascade
 * intended by esp_block_style_order(): shared base first, then each section.
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		$lib = wp_styles()->query( 'wp-block-library', 'registered' );
		if ( $lib && ! in_array( 'esp-main', $lib->deps, true ) ) {
			$lib->deps[] = 'esp-main';
		}
	},
	100
);

/**
 * Register SCF field groups for every block.
 */
add_action(
	'acf/init',
	function () {
		foreach ( esp_block_dirs() as $name => $dir ) {
			$schema = esp_block_schema( $name );
			if ( empty( $schema ) ) {
				continue;
			}
			$meta  = json_decode( (string) file_get_contents( $dir . '/block.json' ), true );
			$scope = str_replace( 'esp/', 'block_', $name );
			acf_add_local_field_group(
				array(
					'key'      => 'group_esp_' . $scope,
					'title'    => isset( $meta['title'] ) ? $meta['title'] : $name,
					'fields'   => esp_schema_to_acf( $schema, $scope ),
					'location' => array(
						array(
							array(
								'param'    => 'block',
								'operator' => '==',
								'value'    => $name,
							),
						),
					),
				)
			);
		}
	}
);

/**
 * Render callback used only when SCF is not active.
 */
function esp_render_block_fallback( $attributes, $content, $wp_block ) {
	$dirs = esp_block_dirs();
	if ( ! isset( $dirs[ $wp_block->name ] ) ) {
		return '';
	}
	$block         = $attributes;
	$block['name'] = $wp_block->name;
	$block['data'] = isset( $attributes['data'] ) ? (array) $attributes['data'] : array();
	$is_preview    = false;
	$post_id       = get_the_ID();
	ob_start();
	include $dirs[ $wp_block->name ] . '/render.php';
	return ob_get_clean();
}

/**
 * Values of the current block as a nested array.
 */
function esp_block_fields( $block ) {
	$schema = esp_block_schema( $block['name'] );
	if ( esp_has_scf() ) {
		$values = array();
		foreach ( esp_schema_normalize( $schema ) as $name => $def ) {
			$values[ $name ] = get_field( $name );
		}
		return $values;
	}
	$data = isset( $block['data'] ) ? (array) $block['data'] : array();
	return esp_unflatten(
		$schema,
		function ( $n ) use ( $data ) {
			return isset( $data[ $n ] ) ? $data[ $n ] : null;
		}
	);
}

/**
 * Wrapper attributes (id / extra classes) for a section.
 */
function esp_section_attrs( $block, $class, $f = null ) {
	$classes = array( 'esp-section', $class );
	if ( ! empty( $block['className'] ) ) {
		$classes[] = $block['className'];
	}
	if ( null === $f ) {
		$f = esp_block_fields( $block );
	}
	$style = '';
	if ( isset( $f['space_top'] ) && '' !== (string) $f['space_top'] ) {
		$style .= 'padding-top:' . (int) $f['space_top'] . 'px;';
	}
	if ( isset( $f['space_bottom'] ) && '' !== (string) $f['space_bottom'] ) {
		$style .= 'padding-bottom:' . (int) $f['space_bottom'] . 'px;';
	}
	$id = ! empty( $block['anchor'] ) ? $block['anchor'] : '';
	return ( $id ? ' id="' . esc_attr( $id ) . '"' : '' )
		. ' class="' . esc_attr( implode( ' ', $classes ) ) . '"'
		. ( $style ? ' style="' . esc_attr( $style ) . '"' : '' );
}

/**
 * Serialise a block with default values into post content.
 */
function esp_serialize_block( $name, array $values, $resolver ) {
	$scope = str_replace( 'esp/', 'block_', $name );
	$attrs = array(
		'name' => $name,
		'data' => esp_flatten( esp_block_schema( $name ), $values, $scope, $resolver ),
		'mode' => 'preview',
	);
	if ( ! empty( $values['__anchor'] ) ) {
		$attrs['anchor'] = $values['__anchor'];
	}
	return serialize_block(
		array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
}

/**
 * Section styles load after main.css (so they can refine shared rules such as
 * .esp-h2) and get a file-based version for cache busting.
 */
function esp_block_style_order() {
	$styles = wp_styles();
	foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $type ) {
		if ( 0 !== strpos( $name, 'esp/' ) ) {
			continue;
		}
		$slug = substr( $name, 4 );
		foreach ( (array) $type->style_handles as $handle ) {
			if ( isset( $styles->registered[ $handle ] ) ) {
				$obj = $styles->registered[ $handle ];
				if ( ! in_array( 'esp-main', $obj->deps, true ) ) {
					$obj->deps[] = 'esp-main';
				}
				$obj->ver = esp_asset_ver( 'blocks/' . $slug . '/style.css' );
			}
		}
	}
}
add_action( 'init', 'esp_block_style_order', 99 );
