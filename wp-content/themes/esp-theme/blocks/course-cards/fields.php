<?php
/**
 * Course cards (video course catalogue).
 *
 * @package ESP
 */

return array(
	'eyebrow' => array( 'type' => 'text', 'width' => 40 ),
	'title'   => array( 'type' => 'text', 'width' => 60 ),
	'text'    => 'textarea',
	'cards'   => array(
		'type'         => 'repeater',
		'button_label' => 'Add course',
		'fields'       => array(
			'image'  => array( 'type' => 'image', 'width' => 25 ),
			'chip'   => array( 'type' => 'text', 'width' => 25, 'instructions' => 'e.g. 9 video lessons' ),
			'title'  => array( 'type' => 'text', 'width' => 50 ),
			'text'   => array( 'type' => 'textarea', 'rows' => 3 ),
			'price'  => array( 'type' => 'text', 'width' => 50, 'instructions' => 'e.g. €290' ),
			'button' => array( 'type' => 'link', 'width' => 50, 'instructions' => 'Link to the checkout or product page.' ),
		),
	),
);
