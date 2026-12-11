<?php
/**
 * Missions (dark) section.
 *
 * @package ESP
 */

return array(
	'eyebrow'   => 'text',
	'title'     => array( 'type' => 'textarea', 'label' => 'Heading', 'width' => 60 ),
	'text'      => array( 'type' => 'textarea', 'label' => 'Intro (right column)', 'width' => 40 ),
	'photos'    => array(
		'type'         => 'repeater',
		'button_label' => 'Add photo',
		'instructions' => 'The first photo is shown large, the next two stacked beside it.',
		'max'          => 3,
		'fields'       => array(
			'image'   => array( 'type' => 'image', 'width' => 30 ),
			'caption' => array( 'type' => 'text', 'width' => 45 ),
			'focus'   => array( 'type' => 'text', 'label' => 'Image focal point', 'width' => 25, 'instructions' => 'CSS object-position, e.g. "center 90%".' ),
		),
	),
	'stats'     => array(
		'type'         => 'repeater',
		'button_label' => 'Add figure',
		'max'          => 3,
		'fields'       => array(
			'number'    => array( 'type' => 'text', 'width' => 25 ),
			'label'     => array( 'type' => 'text', 'width' => 50 ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Red card', 'width' => 25 ),
		),
	),
	'body'      => array( 'type' => 'textarea', 'label' => 'Text under the photos' ),
	'note'      => array(
		'type'   => 'group',
		'label'  => 'Note card',
		'fields' => array(
			'icon' => array( 'type' => 'icon', 'width' => 25 ),
			'text' => array( 'type' => 'textarea', 'width' => 75 ),
		),
	),
	'primary'   => array( 'type' => 'link', 'label' => 'Primary button', 'width' => 50 ),
	'secondary' => array( 'type' => 'link', 'label' => 'Secondary button', 'width' => 50 ),
);
