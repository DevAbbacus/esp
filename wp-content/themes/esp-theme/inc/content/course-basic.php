<?php
/**
 * Default content: Basic prolotherapy course page (built from Figma 117:2).
 *
 * @package ESP
 */

$blocks = array();

$esp_apply_basic = '/apply/?course=prolo-basic-ferrara-2027-03#apply-form';

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Prolotherapy · Ferrara',
		'tags'       => array(
			array( 'text' => 'Prolotherapy', 'style' => 'prolotherapy' ),
			array( 'text' => 'Registration open', 'style' => 'open' ),
		),
		'title'      => 'Basic prolotherapy course',
		'text'       => 'The European School of Prolotherapy offers doctors both theoretical and practical training in prolotherapy.',
		'primary'    => array( 'title' => 'Apply', 'url' => $esp_apply_basic, 'target' => '' ),
		'secondary'  => array( 'title' => 'Download the programme', 'url' => '#programme', 'target' => '' ),
		'image'      => 'img:stage-workshop.jpg',
	),
);

$blocks[] = array(
	'esp/key-facts',
	array(
		'facts' => array(
			array( 'icon' => 'calendar-navy', 'label' => 'Dates', 'value' => '6–7 March 2027' ),
			array( 'icon' => 'pin-navy', 'label' => 'Venue', 'value' => 'Hotel Radisson, Ferrara' ),
			array( 'icon' => 'globe-navy', 'label' => 'Language', 'value' => 'Italian and English' ),
			array( 'icon' => '', 'symbol' => '€', 'label' => 'Fee', 'value' => '€1,600' ),
			array( 'icon' => 'users-navy', 'label' => 'Places', 'value' => '1 instructor : 4 participants' ),
		),
	),
);

$blocks[] = array(
	'esp/course-overview',
	array(
		'__anchor'    => 'overview',
		'eyebrow'     => 'Course content',
		'title'       => 'Upper limb, lower limb and spine',
		'text'        => 'In the classroom we cover one area at a time: anatomy, functional anatomy and biotensegrity, clinical examination, differential diagnosis and injection technique. In the hands-on workshops you learn to palpate, mark the points on live models and set up the correct needle entry. Each instructor works with four participants. In the classroom you also watch the treatments Dr Cavallino performs on his real patients; during the courses participants do not inject patients. The course ends with a written exam.',
		'list_title'  => 'What the course covers',
		'list'        => "Introduction to prolotherapy\nProlotherapy of the upper limb, lower limb and spine\nFunctional anatomy and biotensegrity, clinical examination and differential diagnosis\nInjection technique, marking and needle approach",
		'chips_title' => 'Areas covered',
		'chips'       => "Knee\nShoulder\nElbow\nHip\nLumbar spine\nFoot and ankle\nWrist and hand",
		'booking'     => array(
			'label'       => 'Basic course · Ferrara',
			'day'         => '6–7',
			'month'       => 'MAR 2027',
			'date_text'   => 'Saturday 6 – Sunday 7 March 2027',
			'venue'       => 'Hotel Radisson, Ferrara, Italy',
			'price'       => '€1,600',
			'price_label' => 'Course fee',
			'items'       => "Video course with the theory lessons\nTwo days of in-person training\nESP kit · official diploma\nTwo lunches and three coffee breaks",
			'small'       => 'Travel, dinners and accommodation not included · discounted rate at the course hotel.',
			'apply'       => array( 'title' => 'Apply for a place', 'url' => $esp_apply_basic, 'target' => '' ),
			'calendar'    => 'Add to calendar',
			'start'       => '2027-03-06 08:30',
			'end'         => '2027-03-07 17:30',
			'address'     => 'Hotel Radisson, Piazzale della Stazione 11, 44122 Ferrara, Italy',
			'timezone'    => 'Europe/Rome',
			'note'        => 'Places are limited because each instructor works with four participants.',
		),
	),
);

$blocks[] = array(
	'esp/programme',
	array(
		'__anchor' => 'programme',
		'eyebrow'  => 'Programme',
		'title'    => 'Two days, one area at a time',
		'text'     => 'Each area starts with theory, moves to a hands-on workshop and ends with live treatments, which you watch in the classroom on the big screen.',
		'legend'   => 1,
		'days'     => array(
			array(
				'label'    => 'Day 1 · Saturday 6 March 2027',
				'title'    => 'Knee, shoulder and elbow',
				'sessions' => array(
					array( 'time' => '8:30 – 8:45', 'title' => 'Registration with the ESP secretariat', 'type' => '' ),
					array( 'time' => '8:45 – 9:30', 'title' => 'How to prepare the prolotherapy solutions', 'type' => 'theory' ),
					array( 'time' => '9:30 – 10:00', 'title' => 'Knee: anatomy, functional anatomy and biotensegrity, clinical examination, differential diagnosis and injection technique', 'type' => 'theory' ),
					array( 'time' => '10:00 – 10:45', 'title' => 'Knee workshop: palpation, marking and injection technique', 'type' => 'workshop' ),
					array( 'time' => '10:45 – 11:15', 'title' => 'Coffee break', 'type' => '' ),
					array( 'time' => '11:15 – 12:00', 'title' => 'Shoulder and elbow: anatomy, clinical examination, differential diagnosis and injection technique', 'type' => 'theory' ),
					array( 'time' => '12:00 – 13:30', 'title' => 'Shoulder and elbow workshop: palpation, marking and injection technique', 'type' => 'workshop' ),
					array( 'time' => '13:30 – 14:30', 'title' => 'Lunch', 'type' => '' ),
					array( 'time' => '14:30 – 15:30', 'title' => 'Patients with knee problems', 'type' => 'live' ),
					array( 'time' => '15:30 – 16:30', 'title' => 'Patients with shoulder problems', 'type' => 'live' ),
					array( 'time' => '16:30 – 17:00', 'title' => 'Coffee break', 'type' => '' ),
					array( 'time' => '17:00 – 18:30', 'title' => 'Patients with shoulder, elbow and knee problems', 'type' => 'live' ),
				),
			),
			array(
				'label'    => 'Day 2 · Sunday 7 March 2027',
				'title'    => 'Hip, lumbar spine, foot and ankle, wrist and hand',
				'sessions' => array(
					array( 'time' => '8:30 – 9:00', 'title' => 'Hip and lumbar spine: anatomy, clinical examination, differential diagnosis and injection technique', 'type' => 'theory' ),
					array( 'time' => '9:00 – 10:30', 'title' => 'Hip and lumbar spine workshop: palpation, marking and injection technique', 'type' => 'workshop' ),
					array( 'time' => '10:30 – 11:00', 'title' => 'Coffee break', 'type' => '' ),
					array( 'time' => '11:00 – 11:45', 'title' => 'Foot and ankle, wrist and hand: anatomy, clinical examination, differential diagnosis and injection technique', 'type' => 'theory' ),
					array( 'time' => '11:45 – 13:00', 'title' => 'Foot and ankle, wrist and hand workshop: palpation, marking and injection technique', 'type' => 'workshop' ),
					array( 'time' => '13:00 – 14:00', 'title' => 'Lunch', 'type' => '' ),
					array( 'time' => '14:00 – 14:30', 'title' => 'Written exam and presentation of the diplomas', 'type' => 'exam' ),
					array( 'time' => '14:30 – 15:30', 'title' => 'Patients with lumbar spine problems', 'type' => 'live' ),
					array( 'time' => '15:30 – 16:30', 'title' => 'Patients with hip problems', 'type' => 'live' ),
					array( 'time' => '16:30 – 17:30', 'title' => 'Patients with foot and ankle, wrist and hand problems', 'type' => 'live' ),
				),
			),
		),
		'footnote' => 'Live treatments take place in the classroom: you watch on the big screen while Dr Cavallino examines and treats his patients. During the courses participants do not inject patients.',
	),
);

$blocks[] = array(
	'esp/fee-info',
	array(
		'__anchor' => 'fee',
		'eyebrow'  => 'Fee and practical information',
		'title'    => 'What the €1,600 fee covers',
		'included' => array(
			'title' => 'The fee includes',
			'items' => "Video course with the theory lessons, to study before the classroom days\nTwo days of intensive in-person training\nEducational materials\nESP kit: tote bag, notepad, pen, name badge and ESP T-shirt\nOfficial diploma of the European School of Prolotherapy\nTwo lunches and three coffee breaks",
		),
		'excluded' => array(
			'title' => 'Not included',
			'items' => "Travel to the venue\nDinners\nAccommodation: course participants get a discounted rate at the Radisson Hotel Ferrara",
		),
		'venue'    => array(
			'label'   => 'Venue',
			'name'    => 'Hotel Radisson, Ferrara',
			'address' => "Piazzale della Stazione, 11\n44122 Ferrara, Italy",
			'map'     => 'img:venue-map-ferrara.jpg',
			'link'    => array( 'title' => 'Open in Google Maps', 'url' => 'https://www.google.com/maps/search/?api=1&query=Hotel+Radisson+Piazzale+della+Stazione+11+Ferrara', 'target' => '_blank' ),
		),
	),
);

$blocks[] = array(
	'esp/info-panels',
	array(
		'background' => 'tint',
		'left'       => array(
			'eyebrow' => 'Who can attend',
			'title'   => 'Open to doctors and authorised healthcare professionals',
			'text'    => 'The course is open to medical graduates and to healthcare professionals whom the law of their country authorises to perform injection therapies. Good knowledge of neuroanatomy is required.',
			'note'    => 'We assess each application individually and check your registration with your medical council or professional register.',
		),
		'right'      => array(
			'eyebrow' => 'Before the course',
			'title'   => 'Nine video lessons to study before the classroom days',
			'text'    => 'Once we receive your payment, we send you the video course with the theory lessons. We ask you to study the lessons before the classroom days.',
			'chips'   => "Knee\nShoulder\nLumbosacral spine\nHip\nFoot and ankle\nWrist and hand\nElbow\nCervical spine\nPost-treatment care and other applications",
		),
	),
);

$blocks[] = array(
	'esp/instructor',
	array(
		'image'   => 'img:dr-cavallino.png',
		'eyebrow' => 'Your instructor',
		'name'    => 'Dr Stephen G. Cavallino',
		'role'    => 'Founder and Director of the European School of Prolotherapy',
		'text'    => 'He is one of Italy’s leading experts in prolotherapy: in 1999 he introduced the discipline to Italy, bringing it directly from the United States. He directs the European School of Prolotherapy and personally teaches all course modules. In the hands-on workshops he is assisted by other experienced ESP prolotherapists.',
		'button'  => array( 'title' => 'Meet the faculty', 'url' => '/faculty/', 'target' => '' ),
	),
);

$blocks[] = array(
	'esp/course-list',
	array(
		'eyebrow'         => 'Calendar',
		'title'           => 'Other upcoming courses',
		'filters'         => 0,
		'category'        => '',
		'categories'      => array( 'prolotherapy', 'pit' ),
		'limit'           => 3,
		'exclude_current' => 1,
		'button'          => array( 'title' => 'See all course dates', 'url' => '/courses/', 'target' => '' ),
	),
);

/* @@NEXT@@ */

return $blocks;
