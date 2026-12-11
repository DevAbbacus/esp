<?php
/**
 * Default content: PIT page (built from Figma 109:219).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Perineural injection therapy',
		'title'      => 'Perineural Injection Treatment (PIT)',
		'text'       => 'The European School of Prolotherapy offers doctors comprehensive theoretical and practical training in Perineural Injection Treatment (PIT), also known as neuroprolotherapy (NPT).',
		'primary'    => array( 'title' => 'Apply', 'url' => '/apply/?course=pit#apply-form', 'target' => '' ),
		'secondary'  => array( 'title' => 'Next PIT course: 6–7 February 2027, Ferrara', 'url' => '/courses/', 'target' => '' ),
		'note'       => 'The course lasts two days, is taught in Italian and English, and is preceded by six online video lessons. In the hands-on workshops each instructor works with four participants.',
		'image'      => 'img:subcutaneous-injection.jpg',
	),
);

$blocks[] = esp_content_block( 'home', 'esp/split-intro' );
$blocks[] = esp_content_block( 'home', 'esp/comparison-table' );
$blocks[] = esp_content_block( 'home', 'esp/conditions', 1 );

$blocks[] = array(
	'esp/text-cards',
	array(
		'background' => 'tint',
		'columns'    => '3',
		'eyebrow'    => 'Scientific evidence',
		'title'      => 'Neuroprolotherapy and perineural glucose: what the studies say',
		'text'       => 'We group the studies by the clinical question they answer, not by date. Each entry links to its source; we also report negative results.',
		'cards'      => array(
			array( 'title' => 'Carpal tunnel syndrome', 'text' => 'Wu et al., Mayo Clin Proc 2017 — A single ultrasound-guided perineural injection of 5% glucose reduced pain and disability more than saline.' ),
			array( 'title' => 'Low back pain radiating to the leg', 'text' => 'Maniquis-Smigel et al., Anesth Pain Med 2016 — A caudal epidural injection of 5% glucose reduced pain more than saline for up to 48 hours.' ),
			array( 'title' => 'Pain after knee replacement', 'text' => 'Güzel et al., Med Sci Monit 2021 — A retrospective study of 60 patients compared the standard protocol with the same protocol plus three sessions of subcutaneous 5% glucose.' ),
		),
		'button'     => array( 'title' => 'See all the evidence', 'url' => '/evidence/', 'target' => '' ),
	),
);

$blocks[] = esp_content_block( 'prolotherapy', 'esp/cta-band' );

/* @@NEXT@@ */

return $blocks;
