<?php
/**
 * Default content: Faculty page (built from Figma 109:1487).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Faculty',
		'title'      => 'Taught by doctors who practise what they teach',
		'text'       => 'Dr Stephen G. Cavallino brought prolotherapy to Italy in 1999. He leads the European School of Prolotherapy and its courses, with instructors who work with four participants each in the hands-on workshops.',
		'primary'    => array( 'title' => 'Apply', 'url' => '/apply/#apply-form', 'target' => '' ),
		'image'      => 'img:stage-theory.jpg',
	),
);

$blocks[] = esp_content_block( 'home', 'esp/profile', 0, array( 'eyebrow' => '' ) );
$blocks[] = esp_content_block( 'home', 'esp/testimonials' );
$blocks[] = esp_content_block( 'prolotherapy', 'esp/cta-band' );

/* @@NEXT@@ */

return $blocks;
