<?php
/**
 * Conditions / cases section.
 *
 * Every part is optional: leave a repeater empty to hide it.
 *
 * @package ESP
 */

return array(
	'background'    => array(
		'type'    => 'select',
		'choices' => array(
			'white' => 'White',
			'tint'  => 'Light blue',
		),
	),
	'eyebrow'       => 'text',
	'title'         => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'text'          => 'textarea',
	'case_style'    => array(
		'type'    => 'select',
		'label'   => 'Case card style',
		'choices' => array(
			'numbered' => 'Numbered (01, 02…)',
			'quote'    => 'Quote icon',
		),
	),
	'cases'         => array(
		'type'         => 'repeater',
		'button_label' => 'Add case',
		'fields'       => array(
			'title' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => array( 'type' => 'textarea', 'width' => 70, 'rows' => 2 ),
		),
	),
	'evidence'      => array(
		'type'   => 'group',
		'label'  => 'Photo + evidence panel',
		'fields' => array(
			'image'      => 'image',
			'title'      => 'text',
			'text'       => 'textarea',
			'studies'    => array(
				'type'         => 'repeater',
				'button_label' => 'Add study',
				'fields'       => array(
					'badge'  => array( 'type' => 'text', 'width' => 20 ),
					'author' => array( 'type' => 'text', 'width' => 25 ),
					'text'   => array( 'type' => 'textarea', 'width' => 55, 'rows' => 2 ),
				),
			),
			'conclusion' => 'textarea',
		),
	),
	'alert'         => array(
		'type'   => 'group',
		'label'  => 'Highlighted panel',
		'fields' => array(
			'icon' => 'icon',
			'lead' => 'textarea',
			'text' => array( 'type' => 'textarea', 'instructions' => 'Separate paragraphs with a line break.' ),
		),
	),
	'regions_title' => 'text',
	'regions'       => array(
		'type'         => 'repeater',
		'button_label' => 'Add card',
		'fields'       => array(
			'image' => array( 'type' => 'image', 'width' => 30 ),
			'focus' => array( 'type' => 'text', 'label' => 'Image focal point', 'width' => 20, 'instructions' => 'CSS object-position, e.g. "center 10%".' ),
			'icon'  => array( 'type' => 'icon', 'width' => 20 ),
			'title' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => 'textarea',
		),
	),
	'boxes'         => array(
		'type'         => 'repeater',
		'button_label' => 'Add box',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 25 ),
			'title' => array( 'type' => 'text', 'width' => 50 ),
			'dark'  => array( 'type' => 'true_false', 'label' => 'Dark card', 'width' => 25 ),
			'text'  => 'textarea',
		),
	),
);
