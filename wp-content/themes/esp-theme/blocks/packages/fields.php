<?php
/**
 * Course packages.
 *
 * @package ESP
 */

return array(
	'eyebrow'  => array( 'type' => 'text', 'width' => 40 ),
	'title'    => array( 'type' => 'text', 'width' => 60 ),
	'text'     => 'textarea',
	'packages' => array(
		'type'         => 'repeater',
		'button_label' => 'Add package',
		'fields'       => array(
			'chip'      => array( 'type' => 'text', 'width' => 25, 'instructions' => 'e.g. Best value' ),
			'title'     => array( 'type' => 'text', 'width' => 50 ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Highlight (navy)', 'width' => 25 ),
			'items'     => array( 'type' => 'textarea', 'label' => 'Included courses (one per line)', 'rows' => 3 ),
			'price'     => array( 'type' => 'text', 'width' => 50, 'instructions' => 'e.g. €490 package price' ),
			'button'    => array( 'type' => 'link', 'width' => 50 ),
		),
	),
);
