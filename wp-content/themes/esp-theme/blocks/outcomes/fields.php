<?php
/**
 * Numbered icon cards (e.g. learning outcomes).
 *
 * @package ESP
 */

return array(
	'background' => array(
		'type'    => 'select',
		'width'   => 50,
		'choices' => array(
			'tint'  => 'Light blue',
			'white' => 'White',
		),
	),
	'eyebrow'    => array( 'type' => 'text', 'width' => 50 ),
	'title'      => 'textarea',
	'text'       => 'textarea',
	'items'      => array(
		'type'         => 'repeater',
		'label'        => 'Cards',
		'button_label' => 'Add card',
		'fields'       => array(
			'icon'      => array( 'type' => 'icon', 'width' => 20 ),
			'title'     => array( 'type' => 'text', 'width' => 30 ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Highlight (dark)', 'width' => 20 ),
			'text'      => array( 'type' => 'textarea', 'width' => 100 ),
		),
	),
);
