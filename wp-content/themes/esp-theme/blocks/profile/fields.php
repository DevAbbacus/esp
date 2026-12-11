<?php
/**
 * Profile (faculty) section.
 *
 * @package ESP
 */

return array(
	'image'       => array( 'type' => 'image', 'label' => 'Portrait', 'width' => 30 ),
	'eyebrow'     => array( 'type' => 'text', 'width' => 35 ),
	'name'        => array( 'type' => 'text', 'width' => 35 ),
	'role'        => 'text',
	'lead'        => array( 'type' => 'textarea', 'label' => 'First paragraph (dark)' ),
	'text'        => array( 'type' => 'textarea', 'label' => 'Further paragraphs', 'instructions' => 'Separate paragraphs with an empty line.' ),
	'credentials' => array(
		'type'         => 'repeater',
		'button_label' => 'Add credential',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 25 ),
			'title' => array( 'type' => 'text', 'width' => 35 ),
			'text'  => array( 'type' => 'text', 'width' => 40 ),
		),
	),
	'buttons'     => array(
		'type'         => 'repeater',
		'button_label' => 'Add button',
		'fields'       => array(
			'link'     => array( 'type' => 'link', 'width' => 50 ),
			'icon'     => array( 'type' => 'icon', 'width' => 25 ),
			'position' => array(
				'type'    => 'select',
				'label'   => 'Icon position',
				'width'   => 25,
				'choices' => array(
					'before' => 'Before text',
					'after'  => 'After text',
				),
			),
		),
	),
);
