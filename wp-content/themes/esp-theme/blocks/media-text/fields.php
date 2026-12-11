<?php
/**
 * Media and text.
 *
 * @package ESP
 */

return array(
	'background' => array(
		'type'    => 'select',
		'width'   => 33,
		'choices' => array(
			'white' => 'White',
			'tint'  => 'Light blue',
		),
	),
	'position'   => array(
		'type'    => 'select',
		'label'   => 'Photo position',
		'width'   => 33,
		'choices' => array(
			'left'  => 'Left',
			'right' => 'Right',
		),
	),
	'image'      => array( 'type' => 'image', 'width' => 34 ),
	'video'      => array( 'type' => 'url', 'label' => 'Optional video URL (photo becomes a play button)' ),
	'eyebrow'    => 'text',
	'title'      => 'textarea',
	'text'       => array( 'type' => 'textarea', 'instructions' => 'Blank line = new paragraph.' ),
	'primary'    => array( 'type' => 'link', 'label' => 'Primary button', 'width' => 50 ),
	'secondary'  => array( 'type' => 'link', 'label' => 'Secondary button', 'width' => 50 ),
);
