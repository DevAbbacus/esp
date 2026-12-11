<?php
/**
 * Card grid.
 *
 * @package ESP
 */

return array(
	'background' => array(
		'type'    => 'select',
		'choices' => array(
			'tint'  => 'Light blue',
			'white' => 'White',
		),
	),
	'eyebrow'    => 'text',
	'title'      => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'text'       => 'textarea',
	'columns'    => array(
		'type'    => 'select',
		'choices' => array(
			'3' => '3 columns',
			'2' => '2 columns',
			'4' => '4 columns',
		),
	),
	'numbers'    => array( 'type' => 'true_false', 'label' => 'Show numbers (01, 02…)' ),
	'cards'      => array(
		'type'         => 'repeater',
		'button_label' => 'Add card',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 25 ),
			'title' => array( 'type' => 'text', 'width' => 50 ),
			'dark'  => array( 'type' => 'true_false', 'label' => 'Dark card', 'width' => 25 ),
			'text'  => 'textarea',
		),
	),
);
