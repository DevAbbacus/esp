<?php
/**
 * Field schema engine.
 *
 * Every component (block / options page) describes its fields once with a compact
 * schema. From that schema we:
 *  - generate the SCF (ACF-compatible) local field group,
 *  - flatten default content into SCF's storage format (block data / options rows),
 *  - read values back, with or without SCF active.
 *
 * Schema format:
 *   'title' => 'text'                                   (shorthand)
 *   'cta'   => [ 'type' => 'link', 'label' => 'Button' ]
 *   'items' => [ 'type' => 'repeater', 'fields' => [ 'title' => 'text' ] ]
 *   'card'  => [ 'type' => 'group',    'fields' => [ ... ] ]
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Normalise a schema into a list of field definitions.
 */
function esp_schema_normalize( array $schema ) {
	$out = array();
	foreach ( $schema as $name => $def ) {
		if ( is_string( $def ) ) {
			$def = array( 'type' => $def );
		}
		$def['name'] = $name;
		if ( empty( $def['label'] ) ) {
			$def['label'] = ucfirst( trim( str_replace( '_', ' ', $name ) ) );
		}
		if ( ! empty( $def['fields'] ) ) {
			$def['fields'] = esp_schema_normalize( $def['fields'] );
		}
		$out[ $name ] = $def;
	}
	return $out;
}

/**
 * Stable SCF field key for a schema path.
 */
function esp_field_key( $scope, $path ) {
	return 'field_esp_' . preg_replace( '/[^a-z0-9_]/', '_', strtolower( $scope . '__' . $path ) );
}

/**
 * List of bundled icon names (assets/icons/*.svg) for icon select fields.
 */
function esp_icon_choices() {
	static $choices = null;
	if ( null === $choices ) {
		$choices = array();
		foreach ( (array) glob( ESP_DIR . '/assets/icons/*.svg' ) as $file ) {
			$n             = basename( $file, '.svg' );
			$choices[ $n ] = ucwords( str_replace( '-', ' ', $n ) );
		}
		ksort( $choices );
	}
	return $choices;
}

/**
 * Convert a normalised schema to SCF field arrays.
 */
function esp_schema_to_acf( array $schema, $scope, $path_prefix = '' ) {
	$fields = array();
	foreach ( esp_schema_normalize( $schema ) as $name => $def ) {
		$path  = $path_prefix . $name;
		$field = array(
			'key'          => esp_field_key( $scope, $path ),
			'name'         => $name,
			'label'        => $def['label'],
			'instructions' => isset( $def['instructions'] ) ? $def['instructions'] : '',
			'wrapper'      => array( 'width' => isset( $def['width'] ) ? $def['width'] : '' ),
		);
		switch ( $def['type'] ) {
			case 'textarea':
				$field += array(
					'type'      => 'textarea',
					'rows'      => isset( $def['rows'] ) ? $def['rows'] : 3,
					'new_lines' => '',
				);
				if ( empty( $field['instructions'] ) ) {
					$field['instructions'] = __( 'Basic HTML allowed: <em> highlights text in the accent colour, <br> forces a line break.', 'esp' );
				}
				break;
			case 'wysiwyg':
				$field += array(
					'type'         => 'wysiwyg',
					'tabs'         => 'all',
					'toolbar'      => 'basic',
					'media_upload' => 0,
				);
				break;
			case 'image':
				$field += array(
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
				);
				break;
			case 'gallery':
				$field += array(
					'type'          => 'gallery',
					'return_format' => 'id',
					'preview_size'  => 'thumbnail',
					'library'       => 'all',
				);
				break;
			case 'icon':
				$field += array(
					'type'          => 'select',
					'choices'       => esp_icon_choices(),
					'allow_null'    => 1,
					'ui'            => 1,
					'return_format' => 'value',
				);
				break;
			case 'select':
				$field += array(
					'type'          => 'select',
					'choices'       => $def['choices'],
					'return_format' => 'value',
				);
				break;
			case 'checkbox':
				$field += array(
					'type'          => 'checkbox',
					'choices'       => $def['choices'],
					'layout'        => 'horizontal',
					'return_format' => 'value',
				);
				break;
			case 'link':
				$field += array(
					'type'          => 'link',
					'return_format' => 'array',
				);
				break;
			case 'true_false':
				$field += array(
					'type' => 'true_false',
					'ui'   => 1,
				);
				break;
			case 'repeater':
				$first = array_key_first( $def['fields'] );
				$field += array(
					'type'         => 'repeater',
					'layout'       => isset( $def['layout'] ) ? $def['layout'] : 'block',
					'button_label' => isset( $def['button_label'] ) ? $def['button_label'] : __( 'Add item', 'esp' ),
					'collapsed'    => esp_field_key( $scope, $path . '__' . $first ),
					'sub_fields'   => esp_schema_to_acf( $def['fields'], $scope, $path . '__' ),
				);
				break;
			case 'group':
				$field += array(
					'type'       => 'group',
					'layout'     => 'block',
					'sub_fields' => esp_schema_to_acf( $def['fields'], $scope, $path . '__' ),
				);
				break;
			default: // text, url, email, number.
				$field['type'] = $def['type'];
		}
		foreach ( array( 'default_value', 'placeholder', 'min', 'max', 'append', 'prepend' ) as $opt ) {
			if ( isset( $def[ $opt ] ) ) {
				$field[ $opt ] = $def[ $opt ];
			}
		}
		$fields[] = $field;
	}
	return $fields;
}

/**
 * Flatten nested values into SCF storage format (name => value, _name => field key).
 *
 * @param array    $schema   Schema.
 * @param array    $values   Nested values.
 * @param string   $scope    Field-key scope.
 * @param callable $resolver Converts 'img:file.jpg' references to attachment IDs.
 */
function esp_flatten( array $schema, array $values, $scope, $resolver, $name_prefix = '', $path_prefix = '' ) {
	$out = array();
	foreach ( esp_schema_normalize( $schema ) as $name => $def ) {
		if ( ! array_key_exists( $name, $values ) ) {
			continue;
		}
		$value      = $values[ $name ];
		$store_name = $name_prefix . $name;
		$path       = $path_prefix . $name;
		$key        = esp_field_key( $scope, $path );

		switch ( $def['type'] ) {
			case 'repeater':
				$rows                = array_values( (array) $value );
				$out[ $store_name ]  = count( $rows );
				$out[ '_' . $store_name ] = $key;
				foreach ( $rows as $i => $row ) {
					$out += esp_flatten( $def['fields'], (array) $row, $scope, $resolver, $store_name . '_' . $i . '_', $path . '__' );
				}
				break;
			case 'group':
				$out[ $store_name ]       = '';
				$out[ '_' . $store_name ] = $key;
				$out                     += esp_flatten( $def['fields'], (array) $value, $scope, $resolver, $store_name . '_', $path . '__' );
				break;
			case 'image':
				$out[ $store_name ]       = call_user_func( $resolver, $value );
				$out[ '_' . $store_name ] = $key;
				break;
			case 'gallery':
				$out[ $store_name ]       = array_values( array_filter( array_map( $resolver, (array) $value ) ) );
				$out[ '_' . $store_name ] = $key;
				break;
			case 'true_false':
				$out[ $store_name ]       = $value ? 1 : 0;
				$out[ '_' . $store_name ] = $key;
				break;
			default:
				$out[ $store_name ]       = $value;
				$out[ '_' . $store_name ] = $key;
		}
	}
	return $out;
}

/**
 * Rebuild nested values from flat storage (used when SCF is not active).
 *
 * @param array    $schema Schema.
 * @param callable $get    function( $stored_name ) returning the stored value or null.
 */
function esp_unflatten( array $schema, $get, $name_prefix = '' ) {
	$out = array();
	foreach ( esp_schema_normalize( $schema ) as $name => $def ) {
		$store_name = $name_prefix . $name;
		switch ( $def['type'] ) {
			case 'repeater':
				$count = (int) call_user_func( $get, $store_name );
				$rows  = array();
				for ( $i = 0; $i < $count; $i++ ) {
					$rows[] = esp_unflatten( $def['fields'], $get, $store_name . '_' . $i . '_' );
				}
				$out[ $name ] = $rows;
				break;
			case 'group':
				$out[ $name ] = esp_unflatten( $def['fields'], $get, $store_name . '_' );
				break;
			default:
				$out[ $name ] = call_user_func( $get, $store_name );
		}
	}
	return $out;
}

/**
 * True when SCF / ACF is loaded.
 */
function esp_has_scf() {
	return function_exists( 'acf_add_local_field_group' ) && function_exists( 'get_field' );
}
