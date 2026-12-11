<?php
/**
 * Course calendar.
 *
 * @package ESP
 */

return array(
	'eyebrow'      => 'text',
	'title'        => 'text',
	'filters'      => array( 'type' => 'true_false', 'label' => 'Show category filters', 'width' => 33 ),
	'category'     => array(
		'type'    => 'select',
		'label'   => 'Only this category',
		'width'   => 33,
		'choices' => array( '' => 'All categories' ) + esp_course_categories(),
	),
	'limit'        => array( 'type' => 'number', 'label' => 'Max courses (0 = all)', 'width' => 33 ),
	'categories'   => array(
		'type'         => 'checkbox',
		'label'        => 'Or only these categories',
		'width'        => 50,
		'choices'      => esp_course_categories(),
		'instructions' => 'Leave empty to use the setting above.',
	),
	'courses'      => array(
		'type'         => 'checkbox',
		'label'        => 'Or only these courses',
		'choices'      => function_exists( 'esp_course_choices' ) ? esp_course_choices() : array(),
		'instructions' => 'Pick specific course dates. Overrides the category settings and the limit.',
	),
	'exclude_current' => array( 'type' => 'true_false', 'label' => 'Hide the course of the current page', 'width' => 50, 'instructions' => 'For "other upcoming courses" lists on a course page.' ),
	'button'       => array( 'type' => 'link', 'label' => 'Header button (e.g. See all course dates)' ),
	'notice'       => array(
		'type'   => 'group',
		'label'  => 'Yellow notice',
		'fields' => array(
			'label' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => array( 'type' => 'textarea', 'width' => 70 ),
		),
	),
	'info'         => array( 'type' => 'text', 'label' => 'Info line (with icon)' ),
	'history'      => array(
		'type'   => 'group',
		'label'  => 'History panel',
		'fields' => array(
			'title'    => 'text',
			'places'   => array(
				'type'         => 'repeater',
				'layout'       => 'table',
				'button_label' => 'Add place',
				'fields'       => array( 'text' => 'text' ),
			),
			'footnote' => 'text',
		),
	),
);
