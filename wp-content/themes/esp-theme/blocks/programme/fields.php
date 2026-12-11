<?php
/**
 * Course programme.
 *
 * @package ESP
 */

return array(
	'eyebrow'  => array( 'type' => 'text', 'width' => 40 ),
	'title'    => array( 'type' => 'textarea', 'rows' => 2, 'width' => 60 ),
	'text'     => 'textarea',
	'legend'   => array( 'type' => 'true_false', 'label' => 'Show the legend of session types', 'default_value' => 1 ),
	'days'     => array(
		'type'         => 'repeater',
		'button_label' => 'Add day',
		'fields'       => array(
			'label'    => array( 'type' => 'text', 'label' => 'Day label', 'width' => 40, 'instructions' => 'e.g. DAY 1 · SATURDAY 6 MARCH 2027' ),
			'title'    => array( 'type' => 'text', 'width' => 60 ),
			'sessions' => array(
				'type'         => 'repeater',
				'layout'       => 'table',
				'button_label' => 'Add session',
				'fields'       => array(
					'time'  => array( 'type' => 'text', 'width' => 15 ),
					'title' => array( 'type' => 'text', 'width' => 35 ),
					'type'  => array(
						'type'    => 'select',
						'width'   => 25,
						'choices' => array(
							''         => 'Break / other',
							'theory'   => 'Theory',
							'workshop' => 'Workshop',
							'live'     => 'Live treatment',
							'exam'     => 'Exam',
							'talk'     => 'Talk',
							'lectures' => 'Lectures',
							'social'   => 'Social',
							'welcome'  => 'Welcome',
						),
					),
					'tag'   => array( 'type' => 'text', 'label' => 'Tag text', 'width' => 15, 'instructions' => 'Optional, replaces the type name.' ),
					'talks' => array( 'type' => 'textarea', 'rows' => 3, 'width' => 15, 'instructions' => 'One talk per line: Title | Speaker' ),
				),
			),
		),
	),
	'footnote' => 'textarea',
);
