<?php
/**
 * Intro with process steps.
 *
 * @package ESP
 */

return array(
	'eyebrow' => 'text',
	'title'   => array( 'type' => 'textarea', 'label' => 'Heading' ),
	'image'   => 'image',
	'lead'    => array( 'type' => 'textarea', 'label' => 'Lead paragraph' ),
	'body'    => array( 'type' => 'textarea', 'label' => 'Body text', 'rows' => 8, 'instructions' => 'Separate paragraphs with an empty line.' ),
	'steps'   => array(
		'type'         => 'repeater',
		'button_label' => 'Add step',
		'fields'       => array(
			'label'     => array( 'type' => 'text', 'width' => 25 ),
			'title'     => array( 'type' => 'text', 'width' => 25 ),
			'icon'      => array( 'type' => 'icon', 'width' => 25 ),
			'highlight' => array( 'type' => 'true_false', 'label' => 'Dark card', 'width' => 25 ),
			'text'      => 'textarea',
		),
	),
);
