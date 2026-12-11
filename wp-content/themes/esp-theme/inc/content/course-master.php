<?php
/**
 * Default content: Regeneration Therapies Master Class 2026 (built from Figma 121:2).
 *
 * @package ESP
 */

$blocks = array();

$esp_apply_master = '/apply/?course=masterclass-abano-2026-12#apply-form';
$esp_prog_pdf     = array( 'title' => 'Download the programme (PDF)', 'url' => '#print-programme', 'target' => '' );

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'crumb'      => 'Regeneration Therapies Master Class',
		'eyebrow'    => '6th Annual Master Class · Abano Terme',
		'tags'       => array(
			array( 'text' => 'Advanced', 'style' => 'prolotherapy' ),
			array( 'text' => 'Registration open', 'style' => 'open' ),
		),
		'title'      => 'Regeneration Therapies Master Class 2026',
		'text'       => 'Four days of lectures, ultrasound and hands-on workshops, and live patient consultations on the knee, shoulder and spine, with an international faculty.',
		'primary'    => array( 'title' => 'Apply', 'url' => $esp_apply_master, 'target' => '' ),
		'secondary'  => array( 'title' => 'Download the programme', 'url' => '#print-programme', 'target' => '' ),
		'image'      => 'img:masterclass-cover-2026.jpg',
	),
);

$blocks[] = array(
	'esp/key-facts',
	array(
		'facts' => array(
			array( 'icon' => 'calendar-navy', 'label' => 'Dates', 'value' => '10–13 December 2026' ),
			array( 'icon' => 'pin-navy', 'label' => 'Venue', 'value' => 'Hotel Plaza, Abano Terme (PD)' ),
			array( 'icon' => 'globe-navy', 'label' => 'Language', 'value' => 'English' ),
			array( 'icon' => '', 'symbol' => '€', 'label' => 'Fee', 'value' => 'On request' ),
			array( 'icon' => 'users-navy', 'label' => 'Faculty', 'value' => '12 speakers · 1 moderator' ),
		),
	),
);

$blocks[] = array(
	'esp/course-overview',
	array(
		'__anchor' => 'overview',
		'eyebrow'  => 'Key themes of the Master Class',
		'title'    => 'Regenerative therapies for the knee, shoulder and spine',
		'text'     => 'The Master Class brings together prolotherapists from Europe, the Americas and Asia. Two days of lectures are followed by two days of ultrasound and palpation workshops, with live patient consultations in small teams that rotate every hour.',
		'themes'   => array(
			array( 'title' => 'Innovations', 'text' => 'Evidence-based advances in tissue regeneration strategies and cutting-edge therapies.' ),
			array( 'title' => 'Ultrasound and hands-on', 'text' => 'Practical applications for diagnosis and therapy enhancement techniques.' ),
			array( 'title' => 'Workshops', 'text' => 'Interactive sessions on knee, spine and shoulder regenerative therapies.' ),
		),
		'booking'  => array(
			'label'       => 'Master Class · Abano Terme',
			'day'         => '10–13',
			'month'       => 'DEC 2026',
			'date_text'   => 'Thursday 10 – Sunday 13 December',
			'venue'       => 'Hotel Plaza, Abano Terme, Padova',
			'price'       => 'Fee on request',
			'price_label' => 'Contact us for registration, costs and payments',
			'items'       => "Two days of lectures: knee, shoulder, cervical spine and spine\nTwo days of ultrasound and hands-on workshops\nLive patient consultations in teams, 1-hour rotation\nGala dinner on Saturday 12 December",
			'apply'       => array( 'title' => 'Apply for a place', 'url' => $esp_apply_master, 'target' => '' ),
			'secondary'   => $esp_prog_pdf,
			'calendar'    => '',
			'start'       => '2026-12-10 14:00',
			'end'         => '2026-12-13 12:30',
			'address'     => 'Hotel Plaza, Piazza Repubblica 23, 35031 Abano Terme (PD), Italy',
			'timezone'    => 'Europe/Rome',
			'note'        => 'Questions about registration, costs and payments: s.cavallino@gmail.com',
			'note_icon'   => 'mail',
		),
	),
);

$blocks[] = array(
	'esp/programme',
	array(
		'__anchor' => 'programme',
		'eyebrow'  => 'Programme',
		'title'    => 'Four days: two of lectures, two of workshops',
		'text'     => 'In the workshops participants work in small teams that rotate every hour between stations, combining palpation, ultrasound and live patient consultations.',
		'legend'   => 0,
		'days'     => array(
			array(
				'label'    => 'Day 1 · Thursday 10 December',
				'title'    => 'Knee',
				'sessions' => array(
					array( 'time' => '14:00 – 14:30', 'title' => 'Registration, welcome and Master Class information for all participants', 'type' => 'welcome' ),
					array(
						'time'  => '14:30 – 18:30',
						'title' => 'Knee lectures',
						'type'  => 'lectures',
						'talks' => implode(
							"\n",
							array(
								'The keys of the posterior knee compartment in palpation-guided prolotherapy | Dr Stephen Cavallino, Italy',
								'The role of the anterior cruciate ligament in knee pain | Dr Gonzalo Mora, Spain',
								'Prolotherapy approach to osteoarthritis: long-term results for knee function and pain | Dr Iñigo Orradre, Spain',
								'Treatment of high-grade knee osteoarthritis | Dr Gonzalo Mora, Spain',
								'Clinical review of ultrasound-guided assessment and treatment techniques for posterior knee pain | Dr Andrea Piccozzi, Italy',
								'Beyond the knee: the hidden connections between spinal and knee pain through biotensegrity | Dr Teinny Suryadi, Indonesia',
								'Anterior knee pain: patellofemoral syndrome and tendon issues in regenerative therapies | Dr John Broussard, USA',
							)
						),
					),
				),
			),
			array(
				'label'    => 'Day 2 · Friday 11 December',
				'title'    => 'Shoulder, cervical spine and spine',
				'sessions' => array(
					array(
						'time'  => '9:00 – 12:30',
						'title' => 'Shoulder and cervical spine lectures',
						'type'  => 'lectures',
						'talks' => implode(
							"\n",
							array(
								'Ultrasound diagnosis of rotator cuff pathology | Dr Andrea Piccozzi, Italy',
								'The role of the long head of the biceps (LHB) tendon in shoulder pain | Dr Iñigo Orradre, Spain',
								'Regenerative treatment of rotator cuff tears | Dr Andrea Piccozzi, Italy',
								'Glenohumeral capsule involvement in shoulder pain: when and how to treat it | Dr John Broussard, USA',
								'Fascia, nuchal ligament, curve correction and medullary syndrome: craniocervical instability | Dr Ryan R. Wood, USA',
								'Frozen shoulder after prolotherapy: myth or truth? | Dr Matteo Catania, Italy',
							)
						),
					),
					array(
						'time'  => '14:30 – 17:30',
						'title' => 'Spine lectures',
						'type'  => 'lectures',
						'talks' => implode(
							"\n",
							array(
								'Spinal segmental sensitisation as a comprehensive system of pain management patterns | Dr Marta Imamura, Brazil',
								'Cranial nerve treatments using subcutaneous glucose (NPT/PIT) | Dr Stephen Cavallino, Italy',
								'Ultrasound or clinical guidance for dextrose injections: choosing the right target and the right precision | Dr Jacques Beco, Belgium',
								'The hidden connection between cervicothoracic and upper limb pain through biotensegrity | Dr Teinny Suryadi, Indonesia',
								'Post-traumatic stress disorder: technique and results after stellate blocks and 5% dextrose of the investing fascia | Dr Ryan R. Wood, USA',
								'Treating locally but thinking globally: fascia, tensegrity and mechanotransduction | Dr John Sharkey, Ireland',
							)
						),
					),
				),
			),
			array(
				'label'    => 'Day 3 · Saturday 12 December',
				'title'    => 'Knee and shoulder workshops',
				'sessions' => array(
					array(
						'time'  => '9:00 – 12:30',
						'title' => 'Knee workshop and live knee patient consultation “on a team” · 1-hour rotation',
						'type'  => 'workshop',
						'tag'   => 'Workshop + live patients',
						'talks' => implode(
							"\n",
							array(
								'Prolotherapy clinical understanding of anterior cruciate ligament (ACL) therapy. Palpation and ultrasound examination for knee osteoarthritis | Dr Gonzalo Mora, Dr Iñigo Orradre',
								'Prolotherapy clinical understanding of palpation vs ultrasound-guided therapies of the posterior knee | Dr Stephen Cavallino, Dr Andrea Piccozzi',
								'Ultrasound vs palpation examination of the anterior knee using prolotherapy | Dr John Broussard',
							)
						),
					),
					array(
						'time'  => '14:00 – 17:30',
						'title' => 'Shoulder workshop and live shoulder patient consultation “on a team” · 1-hour rotation',
						'type'  => 'workshop',
						'tag'   => 'Workshop + live patients',
						'talks' => implode(
							"\n",
							array(
								'Ultrasound and palpation-guided diagnosis of shoulder instability and clinical understanding | Dr John Broussard',
								'Ultrasound and palpation-guided treatment of long head of the biceps (LHB) tendon and capsule pathology | Dr Iñigo Orradre',
								'Ultrasound diagnosis of the rotator cuff and shoulder physio-prolotherapy lab | Dr Andrea Piccozzi, Stefano Andreassich (physiotherapist)',
							)
						),
					),
					array( 'time' => '20:00 – 23:00', 'title' => 'Gala dinner', 'type' => 'social' ),
				),
			),
			array(
				'label'    => 'Day 4 · Sunday 13 December',
				'title'    => 'Spine workshop',
				'sessions' => array(
					array(
						'time'  => '9:00 – 12:30',
						'title' => 'Spine workshop and live spine patient consultation “on a team” · 1-hour rotation',
						'type'  => 'workshop',
						'tag'   => 'Workshop + live patients',
						'talks' => implode(
							"\n",
							array(
								'Integrating prolotherapy for SI joint pain on the fascial layers: the role of the thoracolumbar fascia | Dr Andrea Piccozzi',
								'Neuromodulation of the cranial nerves: palpation-guided vagus nerve treatment protocols; ultrasound-guided stellate ganglion and vagus nerve blocks | Dr Ryan R. Wood, Dr Stephen Cavallino',
								'Fascia: clinical understanding and ultrasound-guided therapy of the spine | Dr Teinny Suryadi',
							)
						),
					),
					array( 'time' => '12:30', 'title' => 'End of the Master Class', 'type' => 'welcome' ),
				),
			),
		),
		'footnote' => '',
	),
);

$blocks[] = array(
	'esp/speakers',
	array(
		'__anchor'  => 'speakers',
		'eyebrow'   => 'International faculty',
		'title'     => 'Master Class speakers',
		'text'      => 'Twelve speakers from nine countries, led by Dr Stephen Cavallino, Director of the European School of Prolotherapy.',
		'moderator' => array(
			'photo'   => 'img:dr-mulder.png',
			'label'   => 'Master Class moderator',
			'name'    => 'Dr Bjorn Mulder, MD',
			'country' => 'Netherlands',
		),
		'speakers'  => array(
			array( 'photo' => '', 'name' => 'Dr Stephen Cavallino, MD', 'country' => 'Italy', 'role' => 'ESP Director', 'highlight' => 1 ),
			array( 'photo' => '', 'name' => 'Dr Iñigo Orradre, MD', 'country' => 'Spain', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Teinny Suryadi, MD', 'country' => 'Indonesia', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Andrea Piccozzi, MD', 'country' => 'Italy', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr John Broussard, DO', 'country' => 'USA', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Marta Imamura, MD', 'country' => 'Brazil', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Ryan R. Wood, ND', 'country' => 'USA', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Gonzalo Mora, MD', 'country' => 'Spain', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Jacques Beco, MD', 'country' => 'Belgium', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Stefano Andreassich', 'country' => 'Italy', 'role' => 'Physiotherapist', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr Matteo Catania, MD', 'country' => 'Italy', 'role' => '', 'highlight' => 0 ),
			array( 'photo' => '', 'name' => 'Dr John Sharkey, MD', 'country' => 'Ireland', 'role' => '', 'highlight' => 0 ),
		),
	),
);

$blocks[] = array(
	'esp/venue',
	array(
		'__anchor' => 'venue',
		'eyebrow'  => 'Location of the Master Class',
		'title'    => 'Hotel Plaza, Abano Terme',
		'subtitle' => 'Abano Terme, Padova, Italy',
		'text'     => 'A four-star spa hotel in the centre of Abano Terme, run by the Carraro family for three generations. For over 50 years it has offered thermal water and bio-thermal clay treatments, and its Plaza Med centre combines them with preventive and rehabilitative medicine, in partnership with the neighbouring Vyta Longevity Clinic.',
		'link'     => array( 'title' => 'Visit the hotel website', 'url' => 'https://www.plaza.it/', 'target' => '_blank' ),
		'photo'    => 'img:gallery-masterclass-abano-2025.jpg',
		'photo_2'  => 'img:stage-theory.jpg',
		'photo_3'  => 'img:stage-supervision.jpg',
	),
);

$blocks[] = array(
	'esp/contact-band',
	array(
		'__anchor'  => 'contact',
		'eyebrow'   => 'Contact information',
		'title'     => 'We look forward to welcoming you to the 6th Annual Regeneration Therapies Master Class',
		'text'      => 'For any enquiries about registration, costs and payments, please contact us.',
		'email'     => 's.cavallino@gmail.com',
		'primary'   => array( 'title' => 'Apply for a place', 'url' => $esp_apply_master, 'target' => '' ),
		'secondary' => $esp_prog_pdf,
		'image'     => 'img:masterclass-group.jpg',
	),
);

$blocks[] = esp_content_block( 'course-basic', 'esp/course-list', 0, array( 'categories' => array( 'prolotherapy', 'pit' ), 'courses' => array( 'pit-basic-ferrara-2027-02', 'pit-basic-tampa-2027-03', 'prolo-basic-london-2027-09' ) ) );

/* @@NEXT@@ */

return $blocks;
