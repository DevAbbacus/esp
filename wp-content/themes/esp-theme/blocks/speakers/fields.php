<?php
/**
 * Speakers.
 *
 * @package ESP
 */

return array(
	'eyebrow'   => array( 'type' => 'text', 'width' => 40 ),
	'title'     => array( 'type' => 'textarea', 'rows' => 2, 'width' => 60 ),
	'text'      => 'textarea',
	'moderator' => array(
		'type'   => 'group',
		'label'  => 'Moderator card',
		'fields' => array(
			'photo'   => array( 'type' => 'image', 'width' => 25 ),
			'label'   => array( 'type' => 'text', 'width' => 25, 'instructions' => 'e.g. MASTER CLASS MODERATOR' ),
			'name'    => array( 'type' => 'text', 'width' => 25 ),
			'country' => array( 'type' => 'text', 'width' => 25 ),
		),
	),
	'speakers'  => array(
		'type'         => 'repeater',
		'button_label' => 'Add speaker',
		'layout'       => 'table',
		'fields'       => array(
			'photo'     => array( 'type' => 'image', 'width' => 15, 'instructions' => 'Square. Initials are shown if empty.' ),
			'name'      => array( 'type' => 'text', 'width' => 30 ),
			'country'   => array( 'type' => 'text', 'width' => 20 ),
			'role'      => array( 'type' => 'text', 'width' => 20, 'instructions' => 'Optional badge' ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Highlight', 'width' => 15 ),
		),
	),
);
