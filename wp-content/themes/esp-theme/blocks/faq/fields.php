<?php
/**
 * FAQ section.
 *
 * @package ESP
 */

return array(
	'eyebrow'  => 'text',
	'title'    => 'textarea',
	'card'     => array(
		'type'   => 'group',
		'label'  => 'Price card (optional)',
		'fields' => array(
			'label' => array( 'type' => 'text', 'width' => 50 ),
			'price' => array( 'type' => 'text', 'width' => 50 ),
			'items' => array(
				'type'         => 'repeater',
				'label'        => 'Included',
				'button_label' => 'Add item',
				'fields'       => array( 'text' => 'text' ),
			),
			'note'  => 'textarea',
		),
	),
	'single'   => array( 'type' => 'true_false', 'label' => 'Keep only one answer open at a time', 'width' => 50 ),
	'open'     => array( 'type' => 'number', 'label' => 'Answer open on load (0 = none)', 'width' => 50 ),
	'items'    => array(
		'type'         => 'repeater',
		'label'        => 'Questions',
		'button_label' => 'Add question',
		'fields'       => array(
			'question' => 'text',
			'answer'   => array( 'type' => 'textarea', 'rows' => 4, 'instructions' => 'Separate paragraphs with an empty line.' ),
		),
	),
);
