<?php
/**
 * Pages created on activation (order matters: parents first).
 *
 * key => title, slug, parent key, menu order. Content: inc/content/{key}.php
 *
 * @package ESP
 */

return array(
	'home'          => array( 'title' => 'Home', 'slug' => 'home', 'order' => 0 ),
	'prolotherapy'  => array( 'title' => 'Prolotherapy', 'slug' => 'prolotherapy', 'order' => 1 ),
	'pit'           => array( 'title' => 'Perineural Injection Treatment (PIT)', 'slug' => 'pit', 'order' => 2 ),
	'training'      => array( 'title' => 'Training', 'slug' => 'training', 'order' => 3 ),
	'video-courses' => array( 'title' => 'Video courses', 'slug' => 'video-courses', 'parent' => 'training', 'order' => 1 ),
	'courses'       => array( 'title' => 'Courses and dates', 'slug' => 'courses', 'order' => 4 ),
	'course-basic'  => array( 'title' => 'Basic prolotherapy course', 'slug' => 'basic-prolotherapy-course', 'parent' => 'courses', 'order' => 1 ),
	'course-master' => array( 'title' => 'Master Class 2026', 'slug' => 'master-class-2026', 'parent' => 'courses', 'order' => 2 ),
	'evidence'      => array( 'title' => 'Evidence', 'slug' => 'evidence', 'order' => 5 ),
	'faculty'       => array( 'title' => 'Faculty', 'slug' => 'faculty', 'order' => 6 ),
	'missions'      => array( 'title' => 'Missions', 'slug' => 'missions', 'order' => 7 ),
	'apply'         => array( 'title' => 'Apply', 'slug' => 'apply', 'order' => 8 ),
	'privacy'       => array( 'title' => 'Privacy policy', 'slug' => 'privacy-policy', 'order' => 20 ),
	'terms'         => array( 'title' => 'Terms and conditions', 'slug' => 'terms-and-conditions', 'order' => 21 ),
);
