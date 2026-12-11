<?php
/**
 * Default content: Apply page (built from Figma 109:2015).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'theme'      => 'light',
		'compact'    => 1,
		'breadcrumb' => 1,
		'eyebrow'    => 'Admissions',
		'title'      => 'Apply for a place',
		'text'       => 'The course is open to medical graduates and to healthcare professionals whom the law of their country authorises to perform injection therapies. Places are limited because each instructor works with four participants.',
	),
);

$blocks[] = esp_content_block(
	'home',
	'esp/apply',
	0,
	array(
		'eyebrow' => '',
		'title'   => '',
	)
);
$blocks[] = esp_content_block( 'home', 'esp/faq' );

/* @@NEXT@@ */

return $blocks;
