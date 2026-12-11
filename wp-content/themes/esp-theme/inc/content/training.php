<?php
/**
 * Default content: Training page (built from Figma 109:460).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/page-hero',
	array(
		'breadcrumb' => 1,
		'eyebrow'    => 'Training for doctors',
		'title'      => 'Training for doctors',
		'text'       => 'The European School of Prolotherapy offers doctors theoretical and practical training in prolotherapy and in Perineural Injection Treatment (PIT), also known as neuroprolotherapy (NPT).',
		'primary'    => array( 'title' => 'Apply', 'url' => '/apply/#apply-form', 'target' => '' ),
		'secondary'  => array( 'title' => 'See course dates', 'url' => '/courses/', 'target' => '' ),
		'image'      => 'img:masterclass-group.jpg',
	),
);

$blocks[] = esp_content_block( 'home', 'esp/audience' );
$blocks[] = esp_content_block( 'home', 'esp/pathway' );

$blocks[] = array(
	'esp/outcomes',
	array(
		'background' => 'tint',
		'eyebrow'    => 'Learning outcomes',
		'title'      => 'What you will be able to do after the course',
		'items'      => array(
			array( 'icon' => 'clip', 'title' => 'Assess the patient', 'text' => 'You will be able to recognise ligament laxity, insertional tendinopathy and degenerative osteoarthritis on clinical examination, and to correlate them correctly with imaging. You will also be able to identify contraindications, such as local or systemic infection, an unmanaged coagulation disorder, a tumour in the area to be treated or active inflammatory arthritis.' ),
			array( 'icon' => 'route', 'title' => 'Map the pain and mark the points', 'text' => 'You will learn to identify the pain-generating structure by palpation, taking into account the referred pain patterns described by Hackett. You will then mark the anatomical points to be treated on the skin of live models (as you will do with your own patients) every time you perform injection therapy, whether deep or subcutaneous.' ),
			array( 'icon' => 'flask', 'title' => 'Prepare the solutions', 'text' => 'You will learn to prepare the glucose and local anaesthetic solutions used in prolotherapy and to choose the one suited to the area being treated.' ),
			array( 'icon' => 'syringe', 'highlight' => 1, 'title' => 'Set up the injection technique', 'text' => 'In the hands-on workshops you will learn to hold the syringe and approach with the needle at the correct angle for each area: knee, shoulder, elbow, hip, lumbar spine, foot and ankle, wrist and hand. In the classroom you will also watch, including on the big screen, the treatments Dr Cavallino performs on his patients.' ),
			array( 'icon' => 'scan', 'title' => 'Work under ultrasound guidance', 'text' => 'In the advanced courses you will learn to orient the probe, visualise the needle and reach, under ultrasound guidance, structures that are deep or close to nerves, vessels or the pleura. In the basic courses, by contrast, you will learn the palpation-guided technique.' ),
			array( 'icon' => 'waves', 'title' => 'Perform Perineural Injection Treatment (PIT)', 'text' => 'In the dedicated course you will learn to recognise the territories of the superficial cutaneous nerves and to treat them with subcutaneous injections of low-concentration glucose, for the neuropathic component of acute or chronic pain.' ),
			array( 'icon' => 'pill', 'title' => 'Manage the post-injection period', 'text' => 'You will be able to explain to patients how the inflammatory phase develops, which usually lasts a few days. You will understand why NSAIDs are avoided for the following 2–3 weeks and which painkillers to recommend instead.' ),
			array( 'icon' => 'alert', 'title' => 'Recognise and manage complications', 'text' => 'You will be able to recognise the most common complications: transient post-injection pain, bruising, swelling and stiffness. You will also know the rare but important ones, such as infection, pneumothorax with thoracic injections and post-dural puncture headache with spinal injections.' ),
			array( 'icon' => 'msg', 'title' => 'Explain the treatment and add it to your practice', 'text' => 'You will be able to present prolotherapy to patients and help them form realistic expectations: sessions are usually repeated every 3–4 weeks and their number depends on the clinical picture. You will also be able to obtain informed consent and organise the treatment in your own practice.' ),
		),
	),
);

$blocks[] = array(
	'esp/media-text',
	array(
		'__anchor'   => 'video-lessons',
		'background' => 'white',
		'position'   => 'left',
		'image'      => 'img:yt-sintesi-corso.jpg',
		'eyebrow'    => 'Online video lessons',
		'title'      => 'Study the theory before the classroom days',
		'text'       => 'After enrolling you receive the video course with the theory lessons. The basic prolotherapy course includes nine video lessons: knee, shoulder, lumbosacral spine, hip, foot and ankle, wrist and hand, elbow, cervical spine, post-treatment care and other applications. The basic Perineural Injection Treatment (PIT) course includes six. We ask you to study the lessons before the classroom days.',
		'primary'    => array( 'title' => 'Browse the video courses', 'url' => '/training/video-courses/', 'target' => '' ),
		'secondary'  => array( 'title' => 'Course participant login', 'url' => '/training/video-courses/#account', 'target' => '' ),
	),
);

$blocks[] = esp_content_block( 'prolotherapy', 'esp/cta-band' );

/* @@NEXT@@ */

return $blocks;
