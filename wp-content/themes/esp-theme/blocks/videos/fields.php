<?php
/**
 * Video gallery section.
 *
 * @package ESP
 */

return array(
	'eyebrow'    => 'text',
	'title'      => array( 'type' => 'text', 'width' => 60 ),
	'text'       => array( 'type' => 'textarea', 'label' => 'Intro (right column)', 'width' => 40 ),
	'featured'   => array(
		'type'         => 'repeater',
		'label'        => 'Featured videos',
		'button_label' => 'Add featured video',
		'fields'       => array(
			'cover' => array( 'type' => 'image', 'width' => 20 ),
			'tag'   => array( 'type' => 'text', 'width' => 20 ),
			'date'  => array( 'type' => 'text', 'width' => 20 ),
			'title' => array( 'type' => 'text', 'width' => 40 ),
			'place' => array( 'type' => 'text', 'width' => 40 ),
			'video' => array( 'type' => 'url', 'label' => 'Video URL', 'width' => 60, 'instructions' => 'YouTube, Vimeo or a video file URL; it plays in a pop-up. Leave empty to open the cover photo instead.' ),
		),
	),
	'more_title' => array( 'type' => 'text', 'label' => 'Second row heading', 'width' => 50 ),
	'button'     => array( 'type' => 'link', 'width' => 50 ),
	'videos'     => array(
		'type'         => 'repeater',
		'label'        => 'More videos',
		'button_label' => 'Add video',
		'fields'       => array(
			'thumb' => array( 'type' => 'image', 'label' => 'Thumbnail', 'width' => 20 ),
			'title' => array( 'type' => 'text', 'width' => 40 ),
			'meta'  => array( 'type' => 'text', 'label' => 'Subtitle', 'width' => 40 ),
			'video' => array( 'type' => 'url', 'label' => 'Video URL' ),
		),
	),
);
