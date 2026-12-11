<?php
/**
 * Home hero fields.
 *
 * @package ESP
 */

return array(
	'chip'         => 'text',
	'title'        => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'text'         => array( 'type' => 'textarea', 'label' => 'Intro text' ),
	'primary'      => array( 'type' => 'link', 'label' => 'Primary button', 'width' => 50 ),
	'secondary'    => array( 'type' => 'link', 'label' => 'Secondary button (calendar)', 'width' => 50 ),
	'note'         => array( 'type' => 'textarea', 'label' => 'Small note' ),
	'image'        => array( 'type' => 'image', 'label' => 'Main image', 'width' => 50 ),
	'image_small'  => array( 'type' => 'image', 'label' => 'Small photo', 'width' => 50 ),
	'sticker'      => array(
		'type'   => 'group',
		'label'  => 'Round sticker',
		'fields' => array(
			'top'    => array( 'type' => 'text', 'width' => 33 ),
			'big'    => array( 'type' => 'text', 'label' => 'Big text', 'width' => 33 ),
			'bottom' => array( 'type' => 'text', 'width' => 33 ),
		),
	),
	'card'         => array(
		'type'   => 'group',
		'label'  => 'Floating next-course card',
		'fields' => array(
			'month'    => array( 'type' => 'text', 'width' => 25 ),
			'days'     => array( 'type' => 'text', 'width' => 25 ),
			'label'    => array( 'type' => 'text', 'width' => 50 ),
			'title'    => 'text',
			'location' => array( 'type' => 'text', 'width' => 50 ),
			'language' => array( 'type' => 'text', 'width' => 50 ),
			'link'     => 'link',
		),
	),
);
