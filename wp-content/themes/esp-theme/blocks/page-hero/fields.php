<?php
/**
 * Inner page hero.
 *
 * @package ESP
 */

return array(
	'theme'      => array(
		'type'    => 'select',
		'label'   => 'Colour',
		'width'   => 50,
		'choices' => array(
			'dark'  => 'Dark blue',
			'light' => 'Light',
		),
	),
	'breadcrumb' => array( 'type' => 'true_false', 'label' => 'Show breadcrumb', 'width' => 25, 'default_value' => 1 ),
	'compact'    => array( 'type' => 'true_false', 'label' => 'Compact (no photo, less height)', 'width' => 25 ),
	'crumb'      => array( 'type' => 'text', 'label' => 'Breadcrumb label for this page', 'width' => 50, 'placeholder' => 'Page title' ),
	'eyebrow'    => array( 'type' => 'text', 'width' => 50 ),
	'tags'       => array(
		'type'         => 'repeater',
		'label'        => 'Tags (above the title)',
		'layout'       => 'table',
		'button_label' => 'Add tag',
		'fields'       => array(
			'text'  => 'text',
			'style' => array(
				'type'    => 'select',
				'choices' => array(
					'prolotherapy' => 'Light blue',
					'pit'          => 'Light red',
					'advanced'     => 'Dark blue',
					'mission'      => 'Outline',
					'open'         => 'Green (open)',
					'pre'          => 'Amber (pre-registration)',
					'full'         => 'Grey',
				),
			),
		),
	),
	'title'      => array( 'type' => 'textarea', 'rows' => 2 ),
	'text'       => 'textarea',
	'primary'    => array( 'type' => 'link', 'label' => 'Primary button', 'width' => 50 ),
	'secondary'  => array( 'type' => 'link', 'label' => 'Secondary button', 'width' => 50 ),
	'note'       => array( 'type' => 'textarea', 'label' => 'Small note under the buttons' ),
	'chips'      => array(
		'type'         => 'repeater',
		'label'        => 'Facts (icon + text)',
		'button_label' => 'Add fact',
		'fields'       => array(
			'icon' => array( 'type' => 'icon', 'width' => 30 ),
			'text' => array( 'type' => 'text', 'width' => 70 ),
		),
	),
	'image'      => array( 'type' => 'image', 'label' => 'Photo', 'width' => 50 ),
	'focus'      => array( 'type' => 'text', 'label' => 'Photo focal point', 'width' => 50, 'instructions' => 'CSS object-position, e.g. "center 30%".' ),
);
