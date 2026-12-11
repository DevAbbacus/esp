<?php
/**
 * Feature band (dark).
 *
 * @package ESP
 */

return array(
	'eyebrow'   => 'text',
	'title'     => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'text'      => 'textarea',
	'primary'   => array( 'type' => 'link', 'label' => 'Primary button', 'width' => 50 ),
	'secondary' => array( 'type' => 'link', 'label' => 'Secondary button (calendar)', 'width' => 50, 'instructions' => 'Use <br> in the link text to break it on two lines.' ),
	'note'      => 'textarea',
	'image'     => 'image',
	'tag'       => array(
		'type'   => 'group',
		'label'  => 'Floating tag',
		'fields' => array(
			'title' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => array( 'type' => 'text', 'width' => 70 ),
		),
	),
);
