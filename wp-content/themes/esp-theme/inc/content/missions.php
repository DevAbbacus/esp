<?php
/**
 * Default content: Missions page (built from Figma 109:1685).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'theme'      => 'light',
		'breadcrumb' => 1,
		'eyebrow'    => 'International missions',
		'title'      => 'Teaching missions',
		'text'       => 'The missions in Honduras and Mexico are run in collaboration with the Hackett Hemwall Patterson Foundation, while those in Greece and Bulgaria are organised by the ESP alone.',
		'primary'    => array( 'title' => 'Register interest in the next one', 'url' => '/apply/?course=mission#apply-form', 'target' => '' ),
		'note'       => 'During the missions you perform the injections on patients yourself, under the direct supervision of the instructors.',
		'image'      => 'img:mission-sofia-2026.jpg',
	),
);

$blocks[] = esp_content_block( 'home', 'esp/missions', 0, array( 'eyebrow' => '' ) );
$blocks[] = esp_content_block( 'home', 'esp/gallery' );
$blocks[] = esp_content_block( 'home', 'esp/videos' );
$blocks[] = esp_content_block( 'prolotherapy', 'esp/cta-band' );

/* @@NEXT@@ */

return $blocks;
