<?php
/**
 * Default content: Evidence page (built from Figma 109:1229).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'crumb'      => 'Scientific evidence',
		'eyebrow'    => 'Scientific evidence',
		'title'      => 'Seventy years of literature, organised by clinical question',
		'text'       => 'We group the studies by the clinical question they answer, not by date. Each entry links to its source; we also report negative results.',
		'primary'    => array( 'title' => 'Download the full bibliography', 'url' => '/?esp_bibliography=1', 'target' => '' ),
		'image'      => 'img:hero-ultrasound.jpg',
	),
);

$blocks[] = esp_content_block(
	'home',
	'esp/evidence',
	0,
	array(
		'__anchor' => 'bibliography',
		'eyebrow'  => '',
		'title'    => '',
		'text'     => '',
	)
);

$blocks[] = esp_content_block( 'prolotherapy', 'esp/cta-band' );

/* @@NEXT@@ */

return $blocks;
