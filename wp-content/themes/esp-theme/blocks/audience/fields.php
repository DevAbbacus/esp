<?php
/**
 * Audience section.
 *
 * @package ESP
 */

return array(
	'eyebrow'   => 'text',
	'title'     => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'text'      => 'textarea',
	'image'     => 'image',
	'items'     => array(
		'type'         => 'repeater',
		'label'        => 'Specialty cards',
		'button_label' => 'Add card',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 25 ),
			'title' => array( 'type' => 'text', 'width' => 75 ),
			'text'  => 'textarea',
		),
	),
	'highlight' => array(
		'type'   => 'group',
		'label'  => 'Highlight card (last cell)',
		'fields' => array(
			'label' => 'text',
			'items' => array(
				'type'         => 'repeater',
				'layout'       => 'table',
				'button_label' => 'Add line',
				'fields'       => array( 'text' => 'text' ),
			),
		),
	),
);
