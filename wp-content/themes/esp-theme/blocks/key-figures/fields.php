<?php
/**
 * Key figures.
 *
 * @package ESP
 */

return array(
	'stats'          => array(
		'type'         => 'repeater',
		'layout'       => 'table',
		'button_label' => 'Add figure',
		'fields'       => array(
			'number' => array( 'type' => 'text', 'width' => 30 ),
			'text'   => 'textarea',
		),
	),
	'link_icon'      => array( 'type' => 'icon', 'label' => 'Link column icon', 'width' => 50 ),
	'link'           => array( 'type' => 'link', 'label' => 'Link column (text = link label)', 'width' => 50 ),
	'taught_label'   => 'text',
	'taught'         => array(
		'type'         => 'repeater',
		'layout'       => 'table',
		'label'        => 'Countries taught',
		'button_label' => 'Add country',
		'fields'       => array( 'name' => 'text' ),
	),
	'upcoming_label' => 'text',
	'upcoming'       => array(
		'type'         => 'repeater',
		'layout'       => 'table',
		'label'        => 'Upcoming countries',
		'button_label' => 'Add country',
		'fields'       => array( 'name' => 'text' ),
	),
	'note'           => 'textarea',
);
