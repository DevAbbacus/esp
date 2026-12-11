<?php
/**
 * Default content: Courses and dates page (built from Figma 109:751).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Calendar 2026–27',
		'title'      => 'Courses and dates',
		'text'       => 'Each course page shows the fee and what it includes. Places are limited because each instructor works with four participants.',
		'primary'    => array( 'title' => 'Apply', 'url' => '/apply/#apply-form', 'target' => '' ),
		'secondary'  => array( 'title' => 'Download the programme', 'url' => '/courses/basic-prolotherapy-course/#programme', 'target' => '' ),
		'image'      => 'img:gallery-workshop-london-2026.jpg',
	),
);

$blocks[] = esp_content_block(
	'home',
	'esp/course-list',
	0,
	array(
		'eyebrow' => '',
		'info'    => '',
	)
);

$blocks[] = array(
	'esp/text-cards',
	array(
		'background' => 'tint',
		'columns'    => '4',
		'numbers'    => 1,
		'eyebrow'    => 'What every course includes',
		'title'      => 'How our courses work',
		'cards'      => array(
			array( 'title' => 'Online video lessons', 'text' => 'After enrolling you receive the video course with the theory lessons: nine for the basic prolotherapy course and six for the basic Perineural Injection Treatment (PIT) course.' ),
			array( 'title' => 'Two days in person', 'text' => 'In the classroom we cover one area at a time: anatomy, functional anatomy and biotensegrity, clinical examination, differential diagnosis and injection technique.' ),
			array( 'title' => 'Hands-on workshops', 'text' => 'You learn to palpate, mark the points on live models and set up the correct needle entry. Each instructor works with four participants.' ),
			array( 'title' => 'Written exam and diploma', 'text' => 'The course ends with a written exam. Those who pass receive the official diploma of the European School of Prolotherapy.' ),
		),
	),
);

$blocks[] = esp_content_block( 'home', 'esp/faq' );

/* @@NEXT@@ */

return $blocks;
