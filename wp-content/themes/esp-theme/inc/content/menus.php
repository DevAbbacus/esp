<?php
/**
 * Menus created on activation. "page" refers to a key in pages.php.
 *
 * @package ESP
 */

return array(
	'primary'        => array(
		'name'  => 'Primary menu',
		'items' => array(
			array( 'title' => 'Prolotherapy', 'page' => 'prolotherapy' ),
			array( 'title' => 'PIT', 'page' => 'pit' ),
			array(
				'title'    => 'Training',
				'page'     => 'training',
				'children' => array(
					array( 'title' => 'Training pathway', 'page' => 'training' ),
					array( 'title' => 'Video courses', 'page' => 'video-courses' ),
				),
			),
			array(
				'title'    => 'Courses',
				'url'      => '/courses/',
				'children' => array(
					array( 'title' => 'Courses and dates', 'url' => '/courses/' ),
					array( 'title' => 'Basic prolotherapy course', 'url' => '/courses/basic-prolotherapy-course/' ),
					array( 'title' => 'Master Class 2026', 'url' => '/courses/master-class-2026/' ),
				),
			),
			array( 'title' => 'Evidence', 'page' => 'evidence' ),
			array( 'title' => 'Faculty', 'page' => 'faculty' ),
			array( 'title' => 'Missions', 'page' => 'missions' ),
		),
	),
	'footer_explore' => array(
		'name'  => 'Footer – School',
		'items' => array(
			array( 'title' => 'Training', 'page' => 'training' ),
			array( 'title' => 'Courses and dates', 'url' => '/courses/' ),
			array( 'title' => 'Evidence', 'page' => 'evidence' ),
			array( 'title' => 'Faculty', 'page' => 'faculty' ),
			array( 'title' => 'Missions', 'page' => 'missions' ),
		),
	),
	'footer_legal'   => array(
		'name'  => 'Footer – Legal',
		'items' => array(
			array( 'title' => 'Privacy policy', 'page' => 'privacy' ),
			array( 'title' => 'Cookie settings', 'url' => '#cookie-settings' ),
			array( 'title' => 'Terms and conditions', 'page' => 'terms' ),
		),
	),
);
