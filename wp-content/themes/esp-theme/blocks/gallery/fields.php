<?php
/**
 * Gallery section: filterable photo mosaic (lightbox) + dynamic esp_gallery albums with Load More.
 *
 * @package ESP
 */

$esp_gal_cats = function_exists( 'esp_gallery_categories' )
	? esp_gallery_categories()
	: array(
		'course'      => 'Course',
		'mission'     => 'Mission',
		'masterclass' => 'Master Class',
	);

return array(
	'eyebrow'      => 'text',
	'title'        => array( 'type' => 'text', 'width' => 50 ),
	'filters'      => array( 'type' => 'true_false', 'label' => 'Show category filters', 'width' => 50 ),
	'text'         => 'textarea',
	'photos'       => array(
		'type'         => 'repeater',
		'label'        => 'Photo mosaic (optional)',
		'button_label' => 'Add photo',
		'instructions' => 'The first photo is shown large. Photos open in a lightbox.',
		'fields'       => array(
			'image'    => array( 'type' => 'image', 'width' => 25 ),
			'caption'  => array( 'type' => 'text', 'width' => 50 ),
			'category' => array( 'type' => 'select', 'choices' => $esp_gal_cats, 'width' => 25 ),
		),
	),
	'albums_title' => array( 'type' => 'text', 'label' => 'Albums heading', 'width' => 50 ),
	'albums_note'  => array( 'type' => 'text', 'label' => 'Albums note (right)', 'width' => 50 ),
	'per_page'     => array(
		'type'         => 'number',
		'label'        => 'Galleries per load',
		'width'        => 50,
		'instructions' => 'Defaults to 5. Clicking "Load more" loads this many more galleries.',
	),
	'category'     => array(
		'type'         => 'select',
		'label'        => 'Only this category (optional)',
		'width'        => 50,
		'choices'      => array( '' => 'All categories' ) + $esp_gal_cats,
	),
);
