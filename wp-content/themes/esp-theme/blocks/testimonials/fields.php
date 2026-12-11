<?php
/**
 * Testimonials section.
 *
 * @package ESP
 */

return array(
	'eyebrow' => 'text',
	'title'   => 'text',
	'text'    => 'textarea',
	'items'   => array(
		'type'         => 'repeater',
		'label'        => 'Testimonials',
		'button_label' => 'Add testimonial',
		'fields'       => array(
			'quote'    => array( 'type' => 'textarea', 'rows' => 5 ),
			'photo'    => array( 'type' => 'image', 'label' => 'Photo (optional)', 'width' => 25, 'instructions' => 'Without a photo, the initials are shown.' ),
			'name'     => array( 'type' => 'text', 'width' => 40 ),
			'initials' => array( 'type' => 'text', 'width' => 35, 'instructions' => 'Leave empty to generate them from the name.' ),
			'role'     => array( 'type' => 'text', 'label' => 'Role and place', 'width' => 50 ),
			'course'   => array( 'type' => 'text', 'label' => 'ESP course', 'width' => 50 ),
			'link'     => array( 'type' => 'link', 'label' => 'Link (optional)' ),
		),
	),
);
