<?php
/**
 * Text cards section.
 *
 * @package ESP
 */

return array(
	'background' => array(
		'type'    => 'select',
		'width'   => 33,
		'choices' => array(
			'tint'  => 'Light blue',
			'white' => 'White',
			'steps' => 'White, outlined steps',
		),
	),
	'columns'    => array(
		'type'    => 'select',
		'width'   => 33,
		'choices' => array(
			'3' => '3 columns',
			'2' => '2 columns',
			'4' => '4 columns',
		),
	),
	'numbers'    => array( 'type' => 'true_false', 'label' => 'Number the cards', 'width' => 34 ),
	'eyebrow'    => 'text',
	'title'      => 'textarea',
	'text'       => 'textarea',
	'cards'      => array(
		'type'         => 'repeater',
		'button_label' => 'Add card',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 20 ),
			'title' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => array( 'type' => 'textarea', 'width' => 50 ),
		),
	),
	'button'     => 'link',
);
