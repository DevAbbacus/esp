<?php
/**
 * Fee and venue.
 *
 * @package ESP
 */

return array(
	'eyebrow'  => 'text',
	'title'    => 'textarea',
	'included' => array(
		'type'   => 'group',
		'label'  => 'Included card',
		'fields' => array(
			'title' => array( 'type' => 'text', 'width' => 40 ),
			'items' => array( 'type' => 'textarea', 'label' => 'Items (one per line)', 'rows' => 6, 'width' => 60 ),
		),
	),
	'excluded' => array(
		'type'   => 'group',
		'label'  => 'Not included card',
		'fields' => array(
			'title' => array( 'type' => 'text', 'width' => 40 ),
			'items' => array( 'type' => 'textarea', 'label' => 'Items (one per line)', 'rows' => 4, 'width' => 60 ),
		),
	),
	'venue'    => array(
		'type'   => 'group',
		'label'  => 'Venue card',
		'fields' => array(
			'label'   => array( 'type' => 'text', 'width' => 30 ),
			'name'    => array( 'type' => 'text', 'width' => 70 ),
			'address' => array( 'type' => 'textarea', 'rows' => 2 ),
			'map'     => array( 'type' => 'image', 'label' => 'Map image', 'width' => 50 ),
			'link'    => array( 'type' => 'link', 'label' => 'Map link', 'width' => 50 ),
		),
	),
);
