<?php
/**
 * Venue with photo collage.
 *
 * @package ESP
 */

return array(
	'eyebrow'  => array( 'type' => 'text', 'width' => 40 ),
	'title'    => array( 'type' => 'text', 'width' => 60 ),
	'subtitle' => array( 'type' => 'text', 'label' => 'Location line', 'width' => 50 ),
	'link'     => array( 'type' => 'link', 'width' => 50 ),
	'text'     => array( 'type' => 'textarea', 'instructions' => 'Blank line = new paragraph.' ),
	'photo'    => array( 'type' => 'image', 'label' => 'Main photo', 'width' => 34 ),
	'photo_2'  => array( 'type' => 'image', 'label' => 'Small photo (top)', 'width' => 33 ),
	'photo_3'  => array( 'type' => 'image', 'label' => 'Small photo (bottom)', 'width' => 33 ),
);
