<?php
/**
 * Default content: Video courses page (built from Figma 113:915).
 *
 * "Buy" buttons point to the account panel until a checkout URL is set
 * in each card's Button field.
 *
 * @package ESP
 */

$blocks = array();

$esp_buy = array( 'title' => 'Buy course', 'url' => '#account', 'target' => '' );
$esp_pkg = array( 'title' => 'Buy package', 'url' => '#account', 'target' => '' );

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'compact'    => 1,
		'eyebrow'    => 'Online video courses',
		'title'      => 'Video courses for doctors',
		'text'       => 'Register, buy a single course or a package, and watch the lessons online from your account. Course videos can only be viewed by doctors who have purchased the relevant course or package.',
		'primary'    => array( 'title' => 'Create your account', 'url' => '#account', 'target' => '' ),
		'secondary'  => array( 'title' => 'Log in', 'url' => '#account', 'target' => '' ),
	),
);

$blocks[] = array(
	'esp/course-cards',
	array(
		'__anchor' => 'courses',
		'eyebrow'  => 'Courses',
		'title'    => 'Choose a course',
		'text'     => 'Buy a single course, or save with a package. Each course stays in your account once purchased.',
		'cards'    => array(
			array(
				'image'  => 'img:video-course-prolo.jpg',
				'chip'   => '9 video lessons',
				'title'  => 'Basic prolotherapy',
				'text'   => 'Knee, shoulder, lumbosacral spine, hip, foot and ankle, wrist and hand, elbow, cervical spine, post-treatment care and other applications.',
				'price'  => '',
				'button' => $esp_buy,
			),
			array(
				'image'  => 'img:video-course-pit.jpg',
				'chip'   => '6 video lessons',
				'title'  => 'Basic Perineural Injection Treatment (PIT)',
				'text'   => 'The theory lessons for the basic PIT course: anatomy of the cutaneous nerves, palpation, nerve maps and treatment by region.',
				'price'  => '',
				'button' => $esp_buy,
			),
			array(
				'image'  => 'img:video-course-us.jpg',
				'chip'   => 'Advanced',
				'title'  => 'Ultrasound-guided prolotherapy',
				'text'   => 'For doctors who have already attended a basic prolotherapy course. Course content to be confirmed.',
				'price'  => '',
				'button' => $esp_buy,
			),
		),
	),
);

$blocks[] = array(
	'esp/packages',
	array(
		'__anchor' => 'packages',
		'eyebrow'  => 'Packages',
		'title'    => 'Save with a course package',
		'text'     => 'Packages contain two, three or more courses at a combined price. Payment unlocks every course in the package.',
		'packages' => array(
			array(
				'chip'      => '',
				'title'     => 'Prolotherapy + PIT',
				'highlight' => 0,
				'items'     => "Basic prolotherapy (9 video lessons)\nBasic Perineural Injection Treatment (PIT) (6 video lessons)",
				'price'     => '',
				'button'    => $esp_pkg,
			),
			array(
				'chip'      => 'Best value',
				'title'     => 'Complete package',
				'highlight' => 1,
				'items'     => "Basic prolotherapy\nBasic Perineural Injection Treatment (PIT)\nUltrasound-guided prolotherapy",
				'price'     => '',
				'button'    => $esp_pkg,
			),
		),
	),
);

$blocks[] = array(
	'esp/text-cards',
	array(
		'background' => 'steps',
		'columns'    => '4',
		'numbers'    => 1,
		'eyebrow'    => 'How it works',
		'title'      => 'From registration to your first lesson',
		'cards'      => array(
			array( 'title' => 'Register', 'text' => 'Create your doctor account and log in.' ),
			array( 'title' => 'Choose', 'text' => 'Browse the courses, see details and prices, and pick a course or a package.' ),
			array( 'title' => 'Pay online', 'text' => 'Pay securely by card through the payment gateway. Failed or incomplete payments do not unlock access.' ),
			array( 'title' => 'Watch', 'text' => 'Your courses appear in your account straight away. An invoice is emailed to you after every purchase.' ),
		),
	),
);

$blocks[] = array(
	'esp/account',
	array(
		'__anchor'       => 'account',
		'login_title'    => 'Log in',
		'login_text'     => 'For doctors who already have an account.',
		'register_title' => 'Create your account',
		'register_text'  => 'Registration is for doctors and healthcare professionals.',
		'terms'          => 'By registering you accept the {terms} and the {privacy}.',
	),
);

/* @@NEXT@@ */

return $blocks;
