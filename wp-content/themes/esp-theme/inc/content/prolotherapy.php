<?php
/**
 * Default content: Prolotherapy page (built from Figma 109:2).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Regenerative injection therapy',
		'title'      => 'Prolotherapy',
		'text'       => 'The European School of Prolotherapy offers doctors both theoretical and practical training in prolotherapy.',
		'primary'    => array( 'title' => 'Apply', 'url' => '/apply/?course=prolotherapy#apply-form', 'target' => '' ),
		'secondary'  => array( 'title' => 'Next course: 6–7 March 2027, Ferrara', 'url' => '/courses/', 'target' => '' ),
		'note'       => 'The prolotherapy course lasts two days. In Italy it is taught in Italian and English; abroad, in English. In the hands-on workshops each instructor works with four participants.',
		'image'      => 'img:stage-supervision.jpg',
	),
);

$blocks[] = esp_content_block( 'home', 'esp/intro-steps' );
$blocks[] = esp_content_block( 'home', 'esp/conditions', 0 );

$blocks[] = array(
	'esp/text-cards',
	array(
		'background' => 'tint',
		'columns'    => '3',
		'eyebrow'    => 'Scientific evidence',
		'title'      => 'What the studies say',
		'text'       => 'We group the studies by the clinical question they answer, not by date. Each entry links to its source; we also report negative results.',
		'cards'      => array(
			array( 'title' => 'Knee osteoarthritis', 'text' => 'Rabago et al., Ann Fam Med 2013 — At 52 weeks the glucose group had reduced pain and stiffness and improved function (WOMAC) more than both control groups.' ),
			array( 'title' => 'Hand osteoarthritis', 'text' => 'Reeves and Hassanein, J Altern Complement Med 2000 — At six months, pain on movement had decreased by 42% with glucose and by 15% with the control solution.' ),
			array( 'title' => 'Chronic low back pain', 'text' => 'Conflicting evidence. Dagenais et al., Cochrane 2007: used alone prolotherapy is not effective; combined with other treatments it may improve pain and disability.' ),
		),
		'button'     => array( 'title' => 'See all the evidence', 'url' => '/evidence/', 'target' => '' ),
	),
);

$blocks[] = array(
	'esp/cta-band',
	array(
		'eyebrow'   => 'Train with the ESP',
		'title'     => 'Learn the technique hands-on, with an instructor for every four participants.',
		'text'      => 'Next courses in Ferrara: Perineural Injection Treatment (PIT), 6–7 February 2027 · Prolotherapy, 6–7 March 2027.',
		'primary'   => array( 'title' => 'Apply for a place', 'url' => '/apply/#apply-form', 'target' => '' ),
		'secondary' => array( 'title' => 'See all course dates', 'url' => '/courses/', 'target' => '' ),
	),
);

/* @@NEXT@@ */

return $blocks;
