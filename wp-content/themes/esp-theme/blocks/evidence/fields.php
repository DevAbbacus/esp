<?php
/**
 * Scientific evidence section.
 *
 * @package ESP
 */

return array(
	'eyebrow' => 'text',
	'title'   => array( 'type' => 'textarea', 'label' => 'Heading', 'width' => 60 ),
	'text'    => array( 'type' => 'textarea', 'label' => 'Intro (right column)', 'width' => 40 ),
	'table'   => array(
		'type'   => 'group',
		'label'  => 'Featured table',
		'fields' => array(
			'icon'    => array( 'type' => 'icon', 'width' => 20 ),
			'title'   => array( 'type' => 'text', 'width' => 40 ),
			'chip'    => array( 'type' => 'text', 'width' => 40 ),
			'labels'  => array(
				'type'   => 'group',
				'label'  => 'Column labels',
				'fields' => array(
					'study'  => array( 'type' => 'text', 'width' => 33 ),
					'design' => array( 'type' => 'text', 'width' => 33 ),
					'result' => array( 'type' => 'text', 'width' => 34 ),
				),
			),
			'rows'    => array(
				'type'         => 'repeater',
				'button_label' => 'Add study',
				'fields'       => array(
					'author'  => array( 'type' => 'text', 'width' => 25 ),
					'journal' => array( 'type' => 'text', 'width' => 25 ),
					'url'     => array( 'type' => 'url', 'label' => 'Source URL', 'width' => 50 ),
					'design'  => array( 'type' => 'textarea', 'rows' => 2, 'width' => 50 ),
					'result'  => array( 'type' => 'textarea', 'rows' => 2, 'width' => 50 ),
				),
			),
		),
	),
	'topics'  => array(
		'type'         => 'repeater',
		'label'        => 'Topic cards',
		'button_label' => 'Add topic',
		'fields'       => array(
			'icon'    => array( 'type' => 'icon', 'width' => 25 ),
			'title'   => array( 'type' => 'text', 'width' => 50 ),
			'column'  => array(
				'type'    => 'select',
				'width'   => 25,
				'choices' => array(
					'left'  => 'Left column',
					'right' => 'Right column',
				),
			),
			'entries' => array(
				'type'         => 'repeater',
				'button_label' => 'Add entry',
				'fields'       => array(
					'title' => array( 'type' => 'text', 'label' => 'Reference', 'width' => 35 ),
					'text'  => array( 'type' => 'textarea', 'rows' => 3, 'width' => 65 ),
				),
			),
		),
	),
	'limits'  => array(
		'type'   => 'group',
		'label'  => 'Limits box',
		'fields' => array(
			'icon'   => array( 'type' => 'icon', 'width' => 20 ),
			'title'  => array( 'type' => 'text', 'width' => 80 ),
			'text'   => 'textarea',
			'button' => array( 'type' => 'link', 'instructions' => 'Link to the bibliography: an uploaded PDF, or /?esp_bibliography=1 for a text file generated from the studies on the Evidence page.' ),
		),
	),
);
