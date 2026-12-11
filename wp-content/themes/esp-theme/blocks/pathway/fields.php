<?php
/**
 * Training pathway.
 *
 * @package ESP
 */

return array(
	'eyebrow' => 'text',
	'title'   => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'stages'  => array(
		'type'         => 'repeater',
		'button_label' => 'Add stage',
		'fields'       => array(
			'image'     => array( 'type' => 'image', 'width' => 25 ),
			'chip_icon' => array( 'type' => 'icon', 'width' => 25 ),
			'chip'      => array( 'type' => 'text', 'width' => 25 ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Highlighted (white card)', 'width' => 25 ),
			'label'     => array( 'type' => 'text', 'width' => 30 ),
			'title'     => array( 'type' => 'text', 'width' => 70 ),
			'text'      => 'textarea',
		),
	),
	'note'    => array(
		'type'   => 'group',
		'fields' => array(
			'icon' => array( 'type' => 'icon', 'width' => 25 ),
			'text' => array( 'type' => 'text', 'width' => 75 ),
		),
	),
);
