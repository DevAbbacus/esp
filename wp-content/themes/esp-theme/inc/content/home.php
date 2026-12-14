<?php
/**
 * Default content: Home page (Figma "Final New").
 *
 * Each entry: array( block name, values ). Values follow the block's fields.php schema.
 * Images use "img:<file>" (imported into the Media Library on activation).
 *
 * @package ESP
 */

$blocks = array();

$blocks[] = array(
	'esp/home-hero',
	array(
		'chip'        => 'Regenerative injection therapy',
		'title'       => 'Learn to treat chronic musculoskeletal pain with a non-surgical option.',
		'text'        => 'The European School of Prolotherapy offers doctors both theoretical and practical training in prolotherapy.',
		'primary'     => array( 'title' => 'Apply', 'url' => '/apply/', 'target' => '' ),
		'secondary'   => array( 'title' => 'Next course: 6–7 March 2027, Ferrara', 'url' => '/courses/basic-prolotherapy-course/', 'target' => '' ),
		'note'        => 'The prolotherapy course lasts two days. In Italy it is taught in Italian and English; abroad, in English. In the hands-on workshops each instructor works with four participants.',
		'image'       => 'img:hero-anatomy.png',
		'image_small' => 'img:hero-ultrasound.jpg',
		'sticker'     => array( 'top' => 'SINCE', 'big' => '1999', 'bottom' => 'IN ITALY' ),
		'card'        => array(
			'month'    => 'MAR',
			'days'     => '6–7',
			'label'    => 'NEXT COURSE · 2027',
			'title'    => 'Basic prolotherapy course',
			'location' => 'Hotel Radisson, Ferrara',
			'language' => 'Italian and English',
			'link'     => array( 'title' => 'Apply', 'url' => '/apply/', 'target' => '' ),
		),
	),
);

$blocks[] = array(
	'esp/intro-steps',
	array(
		'eyebrow' => 'What is prolotherapy',
		'title'   => 'A non-surgical injection therapy for chronic musculoskeletal pain',
		'image'   => 'img:marking-injection-points.jpg',
		'lead'    => 'Prolotherapy is a non-surgical orthopaedic injection therapy for chronic musculoskeletal pain. It was developed in the United States in the 1950s by the surgeon George S. Hackett, who described the technique and coined its name.',
		'body'    => "The doctor injects a hyperosmolar glucose solution (usually 12–25%) with local anaesthetic at the points where ligaments and tendons attach to bone. The solution triggers a local, controlled inflammatory response: it increases blood flow to the area and then initiates the repair and strengthening of the connective tissue. It is used mainly when pain is caused by ligament laxity or insertional tendinopathy, and in osteoarthritis.\n\nBefore treatment the doctor assesses each patient with a clinical examination and, where needed, a review of the relevant imaging and laboratory tests. Sessions are usually repeated every 3–4 weeks, because tissue repair takes time. The number of sessions depends on the clinical picture: in the experience of clinicians who practise prolotherapy, three sessions are often enough. The treatment requires simple materials and is performed in an outpatient clinic.",
		'steps'   => array(
			array( 'label' => 'STEP 1', 'title' => 'Assess', 'icon' => 'steth', 'highlight' => 0, 'text' => 'Clinical examination and, where needed, imaging and laboratory tests.' ),
			array( 'label' => 'STEP 2', 'title' => 'Inject', 'icon' => 'syringe', 'highlight' => 1, 'text' => 'Hyperosmolar glucose (12–25%) with local anaesthetic at the enthesis.' ),
			array( 'label' => 'STEP 3', 'title' => 'Repeat', 'icon' => 'repeat', 'highlight' => 0, 'text' => 'Every 3–4 weeks, because tissue repair takes time. The number of sessions depends on the clinical picture.' ),
		),
	),
);

$blocks[] = array(
	'esp/key-figures',
	array(
		'stats'          => array(
			array( 'number' => '400', 'text' => 'doctors have completed ESP training' ),
			array( 'number' => '1999', 'text' => 'is the year prolotherapy arrived in Italy' ),
			array( 'number' => '11', 'text' => 'countries have hosted our courses and missions: Greece and Bulgaria (ESP), Honduras and Mexico (with the Hackett Hemwall Patterson Foundation)' ),
		),
		'link_icon'      => 'map',
		'link'           => array( 'title' => 'The other clinics in the network are shown on the map of the Italian Prolotherapy Society (Società Italiana di Proloterapia) →', 'url' => 'https://www.proloterapia.it', 'target' => '_blank' ),
		'taught_label'   => 'The ESP has taught courses in',
		'taught'         => array(
			array( 'name' => 'Italy' ), array( 'name' => 'Greece' ), array( 'name' => 'Bulgaria' ), array( 'name' => 'Indonesia' ), array( 'name' => 'Germany' ),
			array( 'name' => 'Spain' ), array( 'name' => 'Serbia' ), array( 'name' => 'Honduras' ), array( 'name' => 'Mexico' ), array( 'name' => 'Turkey' ),
		),
		'upcoming_label' => 'Coming in 2027',
		'upcoming'       => array( array( 'name' => 'United Kingdom' ), array( 'name' => 'France' ), array( 'name' => 'United States' ) ),
		'note'           => 'In 2027 we will return to the United Kingdom and also teach in France and the United States. The missions in Honduras and Mexico are run in collaboration with the Hackett Hemwall Patterson Foundation, while those in Greece and Bulgaria are organised by the ESP alone.',
	),
);

$blocks[] = array(
	'esp/feature-band',
	array(
		'eyebrow'   => 'Perineural injection therapy',
		'title'     => 'Learn to treat the causes of neuropathic pain, both acute and chronic, with subcutaneous injections of <em>5% glucose.</em>',
		'text'      => 'The European School of Prolotherapy offers doctors comprehensive theoretical and practical training in Perineural Injection Treatment (PIT), also known as neuroprolotherapy (NPT).',
		'primary'   => array( 'title' => 'Apply', 'url' => '/apply/', 'target' => '' ),
		'secondary' => array( 'title' => 'Next Perineural Injection Treatment (PIT) course:<br>6–7 February 2027, Ferrara', 'url' => '/courses/', 'target' => '' ),
		'note'      => 'The course lasts two days, is taught in Italian and English, and is preceded by six online video lessons. In the hands-on workshops each instructor works with four participants.',
		'image'     => 'img:subcutaneous-injection.jpg',
		'tag'       => array( 'title' => 'D5W', 'text' => '5% glucose · 27–30 G · 13 mm needle' ),
	),
);

$blocks[] = array(
	'esp/split-intro',
	array(
		'title'        => 'What is Perineural Injection Treatment (PIT)',
		'lead'         => 'Perineural Injection Treatment (PIT) was developed by the New Zealand doctor John Lyftogt, a specialist in sports and musculoskeletal medicine. Lyftogt had trained in traditional prolotherapy and observed that small subcutaneous injections of glucose, without anaesthetic, quickly reduced pain and skin hypersensitivity around the treated point.',
		'body'         => 'The doctor uses palpation to locate tender points along the course of the sensory cutaneous nerves, following precise anatomical maps. These points are then treated with subcutaneous injections of 5% glucose (D5W), using fine 27–30 G, 13 mm needles. Sessions are usually weekly, for at least three treatments. 5% glucose does not cause inflammation. According to the most widely accepted hypothesis, it reduces neurogenic inflammation by acting on the TRPV1 receptors of sensory nerve fibres. This mechanism has not yet been proven and is still being studied.',
		'background'   => 'white',
		'space_bottom' => 74,
	),
);

$blocks[] = array(
	'esp/comparison-table',
	array(
		'title' => 'Prolotherapy and Perineural Injection Treatment (PIT) compared',
		'col_a' => array( 'icon' => 'syringe-28', 'title' => 'Prolotherapy' ),
		'col_b' => array( 'icon' => 'waves', 'title' => 'Perineural Injection Treatment (PIT)' ),
		'rows'  => array(
			array( 'icon' => 'target-red', 'label' => 'Injection site', 'a' => 'Insertion of ligaments and tendons into bone (enthesis)', 'b' => 'Sensory cutaneous nerves in the anatomical territory affected by neuropathic inflammation, in the subcutaneous space' ),
			array( 'icon' => 'flask', 'label' => 'Solution', 'a' => 'Hyperosmolar glucose (12–25%) with local anaesthetic', 'b' => '5% glucose, without anaesthetic' ),
			array( 'icon' => 'sparkle-red-22', 'label' => 'Intended effect', 'a' => 'Controlled inflammatory response that initiates tissue repair', 'b' => 'Reduction of neurogenic inflammation, without causing inflammation' ),
			array( 'icon' => 'syringe-red-22', 'label' => 'Needle', 'a' => 'Needle length varies according to the area being treated', 'b' => 'Fine, short needle, 27–30 G and 13 mm' ),
			array( 'icon' => 'repeat-red-22', 'label' => 'Frequency', 'a' => 'One session every 3–4 weeks', 'b' => 'One session a week, for at least three sessions' ),
		),
		'note'  => 'The two techniques are not mutually exclusive. In the same patient, the doctor can use prolotherapy for the structural component of pain and Perineural Injection Treatment (PIT) for neuropathic inflammation.',
	),
);

$blocks[] = array(
	'esp/conditions',
	array(
		'background' => 'white',
		'eyebrow'    => 'For many musculoskeletal conditions',
		'title'      => 'We assess every patient according to their clinical picture. We are also often consulted by patients who have not found a solution with other therapies.',
		'text'       => 'Here are some classic examples of cases that are difficult to resolve. It is up to the doctor to assess the patient and choose which of the two regenerative therapies is more appropriate: prolotherapy or Perineural Injection Treatment (PIT).',
		'case_style' => 'numbered',
		'cases'      => array(
			array( 'title' => 'Ankle', 'text' => 'An ankle is still unstable months after a sprain.' ),
			array( 'title' => 'Elbow', 'text' => 'Lateral epicondylopathy does not improve even after a third course of anti-inflammatories.' ),
			array( 'title' => 'Knee', 'text' => 'Grade II–III knee osteoarthritis is too advanced for physiotherapy alone, but does not yet warrant joint replacement.' ),
			array( 'title' => 'Lower back', 'text' => 'Chronic low back pain persists even though imaging does not explain the symptoms.' ),
		),
		'evidence'   => array(
			'image'      => 'img:knee-injection.jpg',
			'title'      => 'Why standard options fall short',
			'text'       => 'For these conditions, standard options have well-known limitations. NSAIDs act on the symptom, and their risk profile advises against long-term use. Corticosteroid injections often provide relief in the first few weeks.',
			'studies'    => array(
				array( 'badge' => 'JAMA 2013', 'author' => 'Coombes et al.', 'text' => 'In lateral epicondylopathy, however, at one year patients treated with corticosteroids recover less often and relapse more often than those given placebo.' ),
				array( 'badge' => 'JAMA 2017', 'author' => 'McAlindon et al.', 'text' => 'In knee osteoarthritis, intra-articular triamcinolone injections repeated every three months for two years caused greater cartilage loss than saline and did not reduce pain any further.' ),
			),
			'conclusion' => 'Prolotherapy does not replace surgery, but it is an option to be assessed clinically. The doctor integrates it into the treatment pathway to act on a different structure.',
		),
		'boxes'      => array(
			array( 'icon' => 'target', 'title' => 'Where we treat', 'dark' => 0, 'text' => 'The doctor injects at the insertion of ligaments and tendons into bone (enthesis), because clinically this site shows laxity, degenerative tendinopathy or, probably, degenerative osteoarthritis. The injection does not target the joint surface and does not act only on the pain signal, because the prolotherapist clinically assesses each condition as a whole.' ),
			array( 'icon' => 'sparkle-white', 'title' => 'How it works', 'dark' => 1, 'text' => 'Hyperosmolar glucose triggers a local, controlled inflammatory response at the injection site. This response starts the repair process: fibroblasts produce new collagen, which then matures and reorganises. Animal studies have documented an increase in the thickness of the treated tissue, but the mechanism is not yet fully understood.' ),
			array( 'icon' => 'key', 'title' => 'The key point', 'dark' => 0, 'text' => 'The outcome of prolotherapy depends on a thorough assessment of the patient and a precise diagnosis, which guide the doctor towards the therapy best suited to the clinical case. For this reason our training combines theoretical study with practice, under the guidance of experienced instructors.' ),
		),
	),
);

$blocks[] = array(
	'esp/conditions',
	array(
		'background'    => 'tint',
		'eyebrow'       => 'When pain is typically neuropathic',
		'title'         => 'PIT is effective for acute and chronic pain that resists other therapies, even when imaging does not confirm the clinical diagnosis.',
		'text'          => 'Here are some common cases in which pain persists despite treatment.',
		'case_style'    => 'quote',
		'cases'         => array(
			array( 'title' => 'Chronic headache', 'text' => 'A woman with chronic headache has tried conventional therapies and still depends on painkillers.' ),
			array( 'title' => 'Recurrent low back pain', 'text' => 'A man with recurrent low back pain has an MRI showing disc protrusions, but no herniation that explains his symptoms.' ),
			array( 'title' => 'Advanced knee osteoarthritis', 'text' => 'A woman with advanced knee osteoarthritis has medial knee pain that keeps her awake at night. After a knee replacement, pain persists despite rehabilitation.' ),
		),
		'alert'         => array(
			'icon' => 'alert',
			'lead' => 'In many of these patients, clinical examination reveals tender points along the course of a cutaneous nerve, sometimes with allodynia or hyperalgesia. These are signs of a neuropathic component, that is, pain caused by a lesion or disease of the somatosensory nervous system, as defined by the International Association for the Study of Pain (Jensen et al., Pain 2011).',
			'text' => "Painkillers and injections into the joint structure often fail to give effective results, because they do not address the causes of pain.\nPerineural Injection Treatment (PIT) does not replace diagnosis or other treatments. The doctor uses it after recognising this component, treating the anatomical territory of the nerve involved.",
		),
		'regions_title' => 'Conditions for which the doctor may consider Perineural Injection Treatment (PIT)',
		'regions'       => array(
			array( 'image' => 'img:region-head-spine.png', 'focus' => 'center 11%', 'icon' => 'brain', 'title' => 'Head and spine', 'text' => 'Chronic headache, neck pain and cervicobrachial pain, thoracic and intercostal pain, low back pain, trigeminal neuralgia.' ),
			array( 'image' => 'img:region-upper-limb.png', 'focus' => 'center', 'icon' => 'arm', 'title' => 'Upper limb', 'text' => 'Shoulder pain, rotator cuff tendinopathies, epicondylopathy, pain and burning in the arm.' ),
			array( 'image' => 'img:region-lower-limb.png', 'focus' => 'center', 'icon' => 'foot', 'title' => 'Lower limb', 'text' => 'Hip and groin pain, anterior and medial knee pain, Achilles tendinopathy, plantar fasciitis, Morton’s neuroma and metatarsalgia, restless legs syndrome.' ),
			array( 'image' => 'img:region-other.png', 'focus' => 'center', 'icon' => 'scar', 'title' => 'Other conditions', 'text' => 'Painful scars and persistent pain after surgery, for example after knee replacement.' ),
		),
		'boxes'         => array(
			array( 'icon' => 'target', 'title' => 'Where we treat', 'dark' => 0, 'text' => 'The doctor injects into the subcutaneous space, in the territory of the sensory cutaneous nerves and at the points where a nerve may become entrapped: for example the saphenous nerve at the knee, the cluneal nerves in the lumbar region and the occipital nerves in headache. With this therapy, the aim is not to reach the enthesis or the joint.' ),
			array( 'icon' => 'sparkle-white', 'title' => 'How it works', 'dark' => 1, 'text' => '5% glucose does not cause inflammation. According to the proposed hypothesis, it reduces neurogenic inflammation by acting on the TRPV1 receptors of sensory fibres. Many patients feel relief during the session itself, although the mechanism of action has not yet been proven and is still being studied.' ),
			array( 'icon' => 'key', 'title' => 'The key point', 'dark' => 0, 'text' => 'Perineural Injection Treatment (PIT) is simple to perform, but it requires precise knowledge of the anatomy of the cutaneous nerves. The outcome depends on how carefully the doctor examines the patient, identifies the causes of pain, maps the painful points and recognises the nerves involved in their anatomical territory. This is why, in the workshops, much of the time is devoted to palpation and drawing nerve maps.' ),
		),
	),
);

$blocks[] = array(
	'esp/audience',
	array(
		'eyebrow'   => 'Who the training is for',
		'title'     => 'Who our courses are for',
		'text'      => 'The course is open to medical graduates and to healthcare professionals whom the law of their country authorises to perform injection therapies. Good knowledge of neuroanatomy is required. For Perineural Injection Treatment (PIT), no previous experience with injections is needed.',
		'image'     => 'img:masterclass-group.jpg',
		'items'     => array(
			array( 'icon' => 'bone', 'title' => 'Orthopaedic surgeons', 'text' => 'Can offer a conservative option to patients who are not yet candidates for surgery.' ),
			array( 'icon' => 'activity', 'title' => 'Physiatrists (rehabilitation physicians)', 'text' => 'Can integrate the treatment into the rehabilitation programme, without replacing it.' ),
			array( 'icon' => 'dumbbell', 'title' => 'Sports physicians', 'text' => 'Can treat athletes’ ligament injuries and chronic tendinopathies.' ),
			array( 'icon' => 'steth', 'title' => 'General practitioners', 'text' => 'Can treat some cases of chronic musculoskeletal pain in their own practice.' ),
			array( 'icon' => 'zap', 'title' => 'Pain specialists and anaesthetists', 'text' => 'Can add a therapy that acts on the structure to treatments that act on the pain pathways.' ),
			array( 'icon' => 'heartp', 'title' => 'Rheumatologists', 'text' => 'Can treat enthesopathies and osteoarthritis.' ),
			array( 'icon' => 'globe', 'title' => 'Doctors working in low-resource settings', 'text' => 'Can offer a treatment that requires simple, inexpensive materials.' ),
		),
		'highlight' => array(
			'label' => 'ALSO ELIGIBLE',
			'items' => array(
				array( 'text' => 'Physiotherapists (United Kingdom)' ),
				array( 'text' => 'Naturopathic Doctors (United States)' ),
				array( 'text' => 'Physician Assistants (United States)' ),
			),
		),
	),
);

$blocks[] = array(
	'esp/card-grid',
	array(
		'background' => 'tint',
		'eyebrow'    => 'Learning outcomes',
		'title'      => 'What you will be able to do after the course',
		'columns'    => '3',
		'numbers'    => 1,
		'cards'      => array(
			array( 'icon' => 'clip', 'title' => 'Assess the patient', 'dark' => 0, 'text' => 'You will be able to recognise ligament laxity, insertional tendinopathy and degenerative osteoarthritis on clinical examination, and to correlate them correctly with imaging. You will also be able to identify contraindications, such as local or systemic infection, an unmanaged coagulation disorder, a tumour in the area to be treated or active inflammatory arthritis.' ),
			array( 'icon' => 'route', 'title' => 'Map the pain and mark the points', 'dark' => 0, 'text' => 'You will learn to identify the pain-generating structure by palpation, taking into account the referred pain patterns described by Hackett. You will then mark the anatomical points to be treated on the skin of live models (as you will do with your own patients) every time you perform injection therapy, whether deep or subcutaneous.' ),
			array( 'icon' => 'flask-navy', 'title' => 'Prepare the solutions', 'dark' => 0, 'text' => 'You will learn to prepare the glucose and local anaesthetic solutions used in prolotherapy and to choose the one suited to the area being treated.' ),
			array( 'icon' => 'syringe', 'title' => 'Set up the injection technique', 'dark' => 1, 'text' => 'In the hands-on workshops you will learn to hold the syringe and approach with the needle at the correct angle for each area: knee, shoulder, elbow, hip, lumbar spine, foot and ankle, wrist and hand. In the classroom you will also watch, including on the big screen, the treatments Dr Cavallino performs on his patients.' ),
			array( 'icon' => 'scan', 'title' => 'Work under ultrasound guidance', 'dark' => 0, 'text' => 'In the advanced courses you will learn to orient the probe, visualise the needle and reach, under ultrasound guidance, structures that are deep or close to nerves, vessels or the pleura. In the basic courses, by contrast, you will learn the palpation-guided technique.' ),
			array( 'icon' => 'waves-navy', 'title' => 'Perform Perineural Injection Treatment (PIT)', 'dark' => 0, 'text' => 'In the dedicated course you will learn to recognise the territories of the superficial cutaneous nerves and to treat them with subcutaneous injections of low-concentration glucose, for the neuropathic component of acute or chronic pain.' ),
			array( 'icon' => 'pill', 'title' => 'Manage the post-injection period', 'dark' => 0, 'text' => 'You will be able to explain to patients how the inflammatory phase develops, which usually lasts a few days. You will understand why NSAIDs are avoided for the following 2–3 weeks and which painkillers to recommend instead.' ),
			array( 'icon' => 'alert-navy', 'title' => 'Recognise and manage complications', 'dark' => 0, 'text' => 'You will be able to recognise the most common complications: transient post-injection pain, bruising, swelling and stiffness. You will also know the rare but important ones, such as infection, pneumothorax with thoracic injections and post-dural puncture headache with spinal injections.' ),
			array( 'icon' => 'msg', 'title' => 'Explain the treatment and add it to your practice', 'dark' => 0, 'text' => 'You will be able to present prolotherapy to patients and help them form realistic expectations: sessions are usually repeated every 3–4 weeks and their number depends on the clinical picture. You will also be able to obtain informed consent and organise the treatment in your own practice.' ),
		),
	),
);

$blocks[] = array(
	'esp/pathway',
	array(
		'eyebrow' => 'Training pathway',
		'title'   => 'From video lessons to the classroom, from the classroom to your clinic',
		'stages'  => array(
			array( 'image' => 'img:stage-theory.jpg', 'chip_icon' => 'monitor', 'chip' => 'Online', 'highlight' => 0, 'label' => 'Stage 01', 'title' => 'Foundations', 'text' => 'After enrolling you receive the video course with the theory lessons. The basic prolotherapy course includes nine video lessons: knee, shoulder, lumbosacral spine, hip, foot and ankle, wrist and hand, elbow, cervical spine, post-treatment care and other applications. The basic Perineural Injection Treatment (PIT) course includes six. We ask you to study the lessons before the classroom days.' ),
			array( 'image' => 'img:stage-workshop.jpg', 'chip_icon' => 'users', 'chip' => 'Two days · in person', 'highlight' => 1, 'label' => 'Stage 02', 'title' => 'Practical course', 'text' => 'In the classroom we cover one area at a time: anatomy, functional anatomy and biotensegrity, clinical examination, differential diagnosis and injection technique. In the hands-on workshops you learn to palpate, mark the points on live models and set up the correct needle entry. Each instructor works with four participants. In the classroom you also watch the treatments Dr Cavallino performs on his real patients; during the courses participants do not inject patients. The course ends with a written exam.' ),
			array( 'image' => 'img:stage-supervision.jpg', 'chip_icon' => 'globe-white', 'chip' => 'Over time', 'highlight' => 0, 'label' => 'Stage 03', 'title' => 'Consolidation', 'text' => 'After the basic course you can enrol in the advanced courses, dedicated to the ultrasound-guided technique, and take part in the international missions. During the missions you perform the injections on patients yourself, under the direct supervision of the instructors.' ),
		),
		'note'    => array( 'icon' => 'award', 'text' => 'Those who pass the written exam receive the official diploma of the European School of Prolotherapy.' ),
	),
);

$blocks[] = array(
	'esp/course-list',
	array(
		'__anchor' => 'calendar',
		'eyebrow'  => 'Calendar',
		'title'    => 'Upcoming courses',
		'filters'  => 1,
		'category' => '',
		'limit'    => 0,
		'notice'   => array(
			'label' => 'Pre-registration:',
			'text'  => 'please do not make any payment or book travel or accommodation at this stage. You only need to express your intention to enrol. Once the minimum number of participants needed to run the course has been reached, we will let you know that you can proceed with payment.',
		),
		'info'     => 'Each course page shows the fee and what it includes. Places are limited because each instructor works with four participants.',
		'history'  => array(
			'title'    => 'Where we have taught since 2016',
			'places'   => array(
				array( 'text' => 'Ferrara — November 2026' ), array( 'text' => 'Ferrara — October 2026' ), array( 'text' => 'Sofia, Bulgaria — ESP mission, September 2026' ),
				array( 'text' => 'Ferrara — June 2026' ), array( 'text' => 'London, Proback Clinic — March 2026' ), array( 'text' => 'Pescara — February 2026' ),
				array( 'text' => 'Ferrara — January 2026' ), array( 'text' => 'Ferrara — November 2025' ), array( 'text' => 'Ferrara — October 2025' ),
				array( 'text' => 'Sofia, Bulgaria — mission, September 2025' ), array( 'text' => 'London, Proback Clinic — June 2025' ), array( 'text' => 'Abano Terme — Master Class, May 2025' ),
				array( 'text' => 'Ferrara — April 2025' ), array( 'text' => 'Honduras — HHPF mission, March 2025' ), array( 'text' => 'Ferrara — February 2025' ),
				array( 'text' => 'Istanbul — December 2024' ), array( 'text' => 'Syracuse — June 2024' ),
			),
			'footnote' => 'In previous years: Italy (many cities), Greece (Crete, Anogia), Bulgaria (Sofia and Varna).',
		),
	),
);

$esp_pm = 'https://pubmed.ncbi.nlm.nih.gov/?term=';

$blocks[] = array(
	'esp/evidence',
	array(
		'__anchor' => 'evidence',
		'eyebrow'  => 'Scientific evidence',
		'title'    => 'Seventy years of literature, organised by clinical question',
		'text'     => 'We group the studies by the clinical question they answer, not by date. Each entry links to its source; we also report negative results.',
		'table'    => array(
			'icon'   => 'chart',
			'title'  => 'Knee osteoarthritis',
			'chip'   => 'The condition with the strongest evidence',
			'labels' => array( 'study' => 'Study', 'design' => 'Design', 'result' => 'Result' ),
			'rows'   => array(
				array( 'author' => 'Rabago et al.', 'journal' => 'Ann Fam Med 2013', 'url' => $esp_pm . 'Rabago+dextrose+prolotherapy+knee+osteoarthritis+Ann+Fam+Med+2013', 'design' => 'Three-arm randomised trial in 90 patients: glucose versus blinded saline and versus home exercise', 'result' => 'At 52 weeks the glucose group had reduced pain and stiffness and improved function (WOMAC) more than both control groups. The authors recorded no adverse events.' ),
				array( 'author' => 'Reeves and Hassanein', 'journal' => 'Altern Ther Health Med 2000', 'url' => $esp_pm . 'Reeves+Hassanein+dextrose+knee+osteoarthritis+ACL+laxity+2000', 'design' => 'Double-blind randomised trial in 68 patients (111 knees): 10% glucose with anaesthetic versus anaesthetic alone', 'result' => 'At six months the overall analysis favoured glucose. In the subgroup with anterior cruciate ligament laxity, laxity measured by arthrometer decreased significantly.' ),
				array( 'author' => 'Sit et al.', 'journal' => 'Sci Rep 2016', 'url' => $esp_pm . 'Sit+hypertonic+dextrose+injections+knee+osteoarthritis+meta-analysis+Sci+Rep+2016', 'design' => 'Systematic review and meta-analysis', 'result' => 'The authors found a positive and significant effect, but call for larger trials with uniform outcomes.' ),
				array( 'author' => 'Waluyo et al.', 'journal' => 'J Rehabil Med 2023', 'url' => $esp_pm . 'Waluyo+prolotherapy+osteoarthritis+systematic+review+J+Rehabil+Med+2023', 'design' => 'Systematic review of osteoarthritis in general', 'result' => 'The authors acknowledge a possible benefit on pain and function, but consider the studies at high risk of bias.' ),
				array( 'author' => 'Khateri et al.', 'journal' => 'Health Sci Rep 2024', 'url' => $esp_pm . 'Khateri+prolotherapy+knee+osteoarthritis+meta-analysis+Health+Sci+Rep+2024', 'design' => 'Systematic review and meta-analysis', 'result' => 'The authors describe promising efficacy on pain, stiffness and function.' ),
			),
		),
		'topics'   => array(
			array( 'icon' => 'hand', 'title' => 'Hand osteoarthritis', 'column' => 'left', 'entries' => array(
				array( 'title' => 'Reeves and Hassanein, J Altern Complement Med 2000', 'text' => 'A double-blind randomised trial included 27 patients with osteoarthritis of the interphalangeal and trapeziometacarpal joints. At six months, pain on movement had decreased by 42% with glucose and by 15% with the control, and flexion also improved more.' ),
			) ),
			array( 'icon' => 'activity-2', 'title' => 'Lateral epicondylopathy', 'column' => 'right', 'entries' => array(
				array( 'title' => 'Scarpone et al., Clin J Sport Med 2008', 'text' => 'A double-blind pilot trial in 24 patients compared glucose and sodium morrhuate with saline. Treated patients had less pain and more strength, and the improvement lasted up to 52 weeks.' ),
				array( 'title' => 'Rabago et al., 2013', 'text' => 'A three-arm pilot trial in 26 patients showed improved pain and function compared with watchful waiting.' ),
				array( 'title' => 'Yelland et al., BMC Musculoskelet Disord 2019', 'text' => 'A randomised trial in 120 patients compared prolotherapy, physiotherapy and their combination. At 12 months the three groups did not differ, while at 12 weeks physiotherapy had reduced symptoms more than prolotherapy.' ),
			) ),
			array( 'icon' => 'foot-2', 'title' => 'Achilles tendinopathy', 'column' => 'left', 'entries' => array(
				array( 'title' => 'Yelland et al., Br J Sports Med 2011', 'text' => 'A randomised trial in 43 patients compared eccentric exercises, glucose injections and their combination. The injections, alone or with exercise, reduced symptoms more quickly, but at 12 months scores were similar. John Lyftogt is one of the authors.' ),
			) ),
			array( 'icon' => 'bolt', 'title' => 'Athletic pubalgia', 'column' => 'left', 'entries' => array(
				array( 'title' => 'Topol and Reeves, Am J Phys Med Rehabil 2008', 'text' => 'In a consecutive series of 72 elite athletes with chronic groin pain, 66 returned to sport without restrictions after an average of three months. The series has no control group.' ),
			) ),
			array( 'icon' => 'waves-2', 'title' => 'Neuroprolotherapy and perineural glucose', 'column' => 'right', 'entries' => array(
				array( 'title' => 'Wu et al., Mayo Clin Proc 2017', 'text' => 'In a double-blind trial in patients with mild to moderate carpal tunnel syndrome, a single ultrasound-guided perineural injection of 5% glucose reduced pain and disability more than saline. It also improved electrophysiological parameters for up to six months.' ),
				array( 'title' => 'Maniquis-Smigel et al., Anesth Pain Med 2016', 'text' => 'In a double-blind trial in 35 patients with chronic low back pain radiating to the leg, a caudal epidural injection of 5% glucose reduced pain more than saline for up to 48 hours. At two weeks the difference was no longer significant.' ),
				array( 'title' => 'Güzel et al., Med Sci Monit 2021', 'text' => 'A retrospective study of 60 patients with chronic pain after knee replacement compared the standard protocol alone with the same protocol plus three sessions of subcutaneous 5% glucose injections. Both groups improved; significant pain remained in 6% of patients treated with NPT and in 21% of controls. The study was neither randomised nor blinded and had no placebo group. John Lyftogt is one of the authors.' ),
				array( 'title' => 'Note on the evidence', 'text' => 'The Wu and Maniquis-Smigel studies used deep perineural or epidural injections. The subcutaneous technique developed by John Lyftogt is so far supported mainly by case series and small, non-randomised studies such as Güzel’s. A review by the American Academy of Physical Medicine and Rehabilitation rates the certainty of the evidence on perineural glucose as low to moderate. The proposed mechanism, an action of glucose on the TRPV1 receptors of sensory nerve fibres, remains a hypothesis.' ),
			) ),
			array( 'icon' => 'back', 'title' => 'Chronic low back pain — conflicting evidence', 'column' => 'left', 'entries' => array(
				array( 'title' => 'Ongley et al., Lancet 1987', 'text' => 'A double-blind trial in 81 patients combined spinal manipulation with injections of a glucose, glycerine and phenol solution. The treated group achieved a greater reduction in disability than the control group at one, three and six months. The design, however, does not allow the effect of the injections to be separated from that of the other treatments.' ),
				array( 'title' => 'Yelland et al., Spine 2004', 'text' => 'A trial in 110 patients compared injections of 20% glucose and saline, with or without exercise. Pain and disability decreased lastingly in all groups, but glucose gave no additional benefit.' ),
				array( 'title' => 'Dagenais et al., Cochrane 2007', 'text' => 'The review concludes that prolotherapy used alone is not effective for chronic low back pain. When the doctor combines it with manipulation, exercise and other treatments, it may improve pain and disability.' ),
			) ),
			array( 'icon' => 'book', 'title' => 'Reviews and teaching material', 'column' => 'right', 'entries' => array(
				array( 'title' => 'Yelland, Am Fam Physician 2011', 'text' => 'The article introduces prolotherapy to general practitioners and summarises the evidence.' ),
				array( 'title' => 'American Association of Orthopaedic Medicine', 'text' => 'Has published a position statement on prolotherapy.' ),
				array( 'title' => 'ESP teaching monographs', 'text' => 'The school has prepared teaching monographs on individual regions and conditions, including plantar fasciitis, ankle instability, tarsal tunnel syndrome, pubalgia, lateral epicondylopathy and functional anatomy of the shoulder.' ),
			) ),
			array( 'icon' => 'micro', 'title' => 'Mechanism and histology', 'column' => 'left', 'entries' => array(
				array( 'title' => 'Hackett and Henderson, Am J Surg 1955', 'text' => 'In this experimental study Hackett described the histological effects of proliferant injections on ligaments and discussed their clinical application.' ),
				array( 'title' => 'Liu et al., Connect Tissue Res 1983', 'text' => 'The authors studied in rabbits the effects of a sclerosing solution on the medial collateral ligament and on the strength of its junction with bone.' ),
				array( 'title' => 'Jensen et al., Am J Sports Med 2008', 'text' => 'In a rat model of medial collateral ligament injury, glucose injections increased the ligament’s cross-sectional area by about 30% compared with saline. They did not, however, change laxity or the other properties measured.' ),
			) ),
		),
		'limits'   => array(
			'icon'   => 'alert-2',
			'title'  => 'Where the evidence is still limited',
			'text'   => 'Most trials are small, some studies have no control group, and protocols vary in concentration, volumes and injection sites. In low back pain, saline-controlled studies have not shown a specific effect of glucose. The strongest evidence concerns knee osteoarthritis and, to a lesser extent, lateral epicondylopathy and hand osteoarthritis. This heterogeneity is one of the reasons we teach a standardised technique.',
			'button' => array( 'title' => 'Download the full bibliography', 'url' => '/?esp_bibliography=1', 'target' => '' ),
		),
	),
);

$blocks[] = array(
	'esp/profile',
	array(
		'__anchor'    => 'faculty',
		'image'       => 'img:dr-cavallino.png',
		'eyebrow'     => 'Faculty',
		'name'        => 'Dr Stephen G. Cavallino',
		'role'        => 'Founder and Director of the European School of Prolotherapy',
		'lead'        => 'Dr Stephen G. Cavallino was born in the United States in 1955. He graduated in Medicine and Surgery from the University of Bologna and specialised in emergency medicine. He is one of Italy’s leading experts in prolotherapy: in 1999 he introduced the discipline to Italy, bringing it directly from the United States. He has worked in non-surgical orthopaedic medicine for more than twenty-five years.',
		'text'        => 'He directs the European School of Prolotherapy, the only European school dedicated to training doctors in prolotherapy, and personally teaches all course modules. In the hands-on workshops he is assisted by other experienced ESP prolotherapists. He leads international missions with doctors from all over the world in Mexico, Honduras, Bulgaria and Greece; those in Honduras and Mexico are run in collaboration with the Hackett Hemwall Patterson Foundation. During these volunteer missions, doctors receive training and offer free prolotherapy to patients with chronic musculoskeletal pain who have no access to care.',
		'credentials' => array(
			array( 'icon' => 'grad', 'title' => 'Medicine & Surgery', 'text' => 'University of Bologna' ),
			array( 'icon' => 'steth', 'title' => 'Emergency medicine', 'text' => 'Specialist training' ),
			array( 'icon' => 'flag', 'title' => 'Prolotherapy in Italy', 'text' => 'Introduced in 1999' ),
			array( 'icon' => 'users-2', 'title' => 'Teaches every module', 'text' => 'Assisted by ESP prolotherapists' ),
		),
		'buttons'     => array(
			array( 'link' => array( 'title' => 'Full CV', 'url' => '/faculty/#cv', 'target' => '' ), 'icon' => 'file', 'position' => 'before' ),
			array( 'link' => array( 'title' => 'Publications and presentations', 'url' => '/faculty/#publications', 'target' => '' ), 'icon' => 'ext-2', 'position' => 'after' ),
		),
	),
);

$blocks[] = array(
	'esp/testimonials',
	array(
		'__anchor' => 'testimonials',
		'eyebrow'  => 'Testimonials',
		'title'    => 'What has changed in their practice',
		'text'     => 'Doctors and clinicians who have trained with the ESP describe how prolotherapy and Perineural Injection Treatment (PIT) have changed their practice.',
		'items'    => array(
			array(
				'quote'  => '“ESP has changed the way I approach musculoskeletal pain. Since my first course in Ferrara in 2024, prolotherapy has become part of my daily rheumatology practice, with very encouraging results, particularly for elbow conditions. Learning from experienced trainers and colleagues worldwide—especially during the annual missions—has strengthened my confidence and broadened my approach to patient care. I warmly recommend the experience.”',
				'name'   => 'Dr Hyuliya Ahmedova-Pazardzhakla',
				'initials' => 'HA',
				'role'   => 'Rheumatologist · Regenera Medical · Ruse, Bulgaria',
				'course' => 'First ESP course: Basic Course, Ferrara, Italy 2024',
			),
			array(
				'quote'  => '“I was looking for a minimally invasive therapeutic solution—one without side effects—to treat the aftereffects of sports injuries, accidents, or overuse, for which current treatment options had reached a dead end. […] I use it daily, performing both standard prolotherapy and PIT (Perineural Injection Therapy using 5% glucose). I use ultrasound alongside clinical palpation to ensure precise injections.”',
				'name'   => 'Dr Guillaume Levavasseur',
				'initials' => 'GL',
				'role'   => 'Sports physician and osteopath · Pôle Santé Sport · Rouen, France',
				'course' => 'First ESP course: Prolotherapy Basic Course, London, March 2026 · Neuroprolotherapy Basic Course, Ferrara, October 2026',
				'link'   => array( 'title' => 'Prolothérapie – Pôle Santé Sport de Rouen', 'url' => 'https://www.google.com/search?q=Proloth%C3%A9rapie+P%C3%B4le+Sant%C3%A9+Sport+Rouen', 'target' => '_blank' ),
			),
			array(
				'quote'  => '“I use prolotherapy as an additional treatment to my general knowledge as an orthopedic surgeon. […] In some cases I may combine neuroprolotherapy also for better results in the same patient. I have changed a lot of things in my general approach and I believe that I offer a better treatment options since I followed the prolotherapy and neuroprolotherapy courses.”',
				'name'   => 'Dr Barmpounakis Nikolaos',
				'initials' => 'BN',
				'role'   => 'Orthopedic surgeon · Athens, Greece',
				'course' => 'First ESP courses: neuroprolotherapy (NPT), Jan 2026 · prolotherapy, June 2026',
			),
			array(
				'quote'  => '“We now treat a variety of conditions but mainly knee patients and low back pain patients. […] Prolotherapy for stabilising the pelvic ligaments improved our results dramatically as unstable patients tend to respond poorly to any treatments except prolotherapy.”',
				'name'   => 'Dr Christian Allard',
				'initials' => 'CA',
				'role'   => 'Doctor of Chiropractic · Clinic Director, ProBack Clinic Victoria · London, UK',
				'course' => 'ESP prolotherapy courses',
				'link'   => array( 'title' => 'ProBack Clinic Victoria', 'url' => 'https://www.google.com/search?q=ProBack+Clinic+Victoria+London', 'target' => '_blank' ),
			),
		),
	),
);

$blocks[] = array(
	'esp/missions',
	array(
		'__anchor'  => 'missions',
		'eyebrow'   => 'Missions',
		'title'     => 'Educational Centre: where prolotherapy and Perineural Injection Treatment (PIT) are practised to learn the technique you have studied',
		'text'      => 'In just a few days of mission, doctors treat many patients across different anatomical areas, while an instructor at their side corrects their technique in real time.',
		'photos'    => array(
			array( 'image' => 'img:mission-sofia-2026.jpg', 'caption' => 'ESP mission — Sofia, Bulgaria, 2026', 'focus' => 'center 94%' ),
			array( 'image' => 'img:mission-honduras-2025.jpg', 'caption' => 'HHPF mission — Honduras, 2025', 'focus' => 'center' ),
			array( 'image' => 'img:course-proback-london-2026.jpg', 'caption' => 'Course at the Proback Clinic — London, 2026', 'focus' => 'center' ),
		),
		'stats'     => array(
			array( 'number' => '25', 'label' => 'doctors', 'highlight' => 0 ),
			array( 'number' => '166', 'label' => 'patients treated free of charge', 'highlight' => 1 ),
			array( 'number' => '4', 'label' => 'days of training', 'highlight' => 0 ),
		),
		'body'      => 'Every year doctors from many countries around the world take part in ESP teaching missions. The missions in Honduras and Mexico are run in collaboration with the Hackett Hemwall Patterson Foundation, while those in Bulgaria and Greece are organised by the ESP. Under the direct supervision of the instructors, participants treat, free of charge, patients with chronic musculoskeletal pain who have no access to this care. On the most recent mission, in Sofia in September 2026, a team of 25 doctors treated 166 patients free of charge over four days of training.',
		'note'      => array( 'icon' => 'shield', 'text' => 'The missions are open not only to doctors who have completed a basic prolotherapy course, but also to healthcare professionals authorised to perform injections in their own country who have completed the courses and obtained the official ESP diploma.' ),
		'primary'   => array( 'title' => 'Register interest in the next one', 'url' => '/apply/?course=mission#apply-form', 'target' => '' ),
		'secondary' => array( 'title' => 'Past missions', 'url' => '/missions/', 'target' => '' ),
	),
);

$esp_albums = 'https://www.proloterapia.it/';

$blocks[] = array(
	'esp/gallery',
	array(
		'__anchor'     => 'gallery',
		'eyebrow'      => 'Gallery',
		'title'        => 'Our courses and missions in pictures',
		'filters'      => 1,
		'text'         => 'Photos from ESP courses, Master Classes and teaching missions, from the albums published on proloterapia.it. Choose an event to open the full album.',
		'photos'       => array(
			array( 'image' => 'img:gallery-workshop-london-2026.jpg', 'caption' => 'Hands-on workshop · London, March 2026', 'category' => 'course' ),
			array( 'image' => 'img:gallery-sofia-2026.jpg', 'caption' => 'Sofia mission · 2026', 'category' => 'mission' ),
			array( 'image' => 'img:gallery-masterclass-abano-2025.jpg', 'caption' => 'Master Class · Abano Terme, 2025', 'category' => 'masterclass' ),
			array( 'image' => 'img:gallery-sofia-2025.jpg', 'caption' => 'Sofia mission · 2025', 'category' => 'mission' ),
			array( 'image' => 'img:gallery-ferrara-oct-2025.jpg', 'caption' => 'Basic course · Ferrara, Oct 2025', 'category' => 'course' ),
		),
		'albums_title' => 'Browse by event',
		'albums_note'  => '{count} event albums since 2024',
		'albums'       => array(
			array( 'cover' => 'img:album-ferrara-nov-2026.jpg', 'category' => 'course', 'date' => '14–15 November 2026', 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'count' => 47, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-ferrara-pit-oct-2026.jpg', 'category' => 'course', 'date' => '17–18 October 2026', 'title' => 'Basic neuroprolotherapy (PIT) course · Ferrara, Italy', 'count' => 49, 'url' => $esp_albums ),
			array( 'cover' => 'img:mission-sofia-2026.jpg', 'category' => 'mission', 'date' => '31 Aug – 4 Sep 2026', 'title' => 'ESP mission · Sofia, Bulgaria', 'count' => 175, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-ferrara-jun-2026.jpg', 'category' => 'course', 'date' => '20–21 June 2026', 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'count' => 90, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-london-mar-2026.jpg', 'category' => 'course', 'date' => '28–29 March 2026', 'title' => 'Basic prolotherapy course · Proback Clinic, London', 'count' => 78, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-pescara-feb-2026.jpg', 'category' => 'course', 'date' => '21–22 February 2026', 'title' => 'Practical prolotherapy training · Pescara, Italy', 'count' => 10, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-ferrara-pit-jan-2026.jpg', 'category' => 'course', 'date' => '31 Jan – 1 Feb 2026', 'title' => 'Basic neuroprolotherapy (PIT) course · Ferrara, Italy', 'count' => 29, 'url' => $esp_albums ),
			array( 'cover' => 'img:album-ferrara-nov-2025.jpg', 'category' => 'course', 'date' => '8–9 November 2025', 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'count' => 29, 'url' => $esp_albums ),
		),
		'button'       => array( 'title' => 'View all 18 event albums', 'url' => $esp_albums, 'target' => '_blank' ),
	),
);

$blocks[] = array(
	'esp/videos',
	array(
		'__anchor'   => 'videos',
		'eyebrow'    => 'Video gallery',
		'title'      => 'Our latest courses on video',
		'text'       => 'Highlights from ESP courses. Each event opens with the group photo of the doctors who attended.',
		'featured'   => array(
			array( 'cover' => 'img:album-ferrara-nov-2026.jpg', 'tag' => 'Course video', 'date' => '14–15 November 2026', 'title' => 'Basic prolotherapy course', 'place' => 'Ferrara, Italy', 'video' => '' ),
			array( 'cover' => 'img:album-ferrara-pit-oct-2026.jpg', 'tag' => 'Course video', 'date' => '17–18 October 2026', 'title' => 'Basic neuroprolotherapy (PIT) course', 'place' => 'Ferrara, Italy', 'video' => '' ),
		),
		'more_title' => 'More videos from the ESP',
		'button'     => array( 'title' => 'All videos on YouTube', 'url' => 'https://www.youtube.com/results?search_query=European+School+of+Prolotherapy+Cavallino', 'target' => '_blank' ),
		'videos'     => array(
			array( 'thumb' => 'img:yt-sintesi-corso.jpg', 'title' => 'Sintesi Corso Proloterapia', 'meta' => 'Course summary · YouTube', 'video' => 'https://www.youtube.com/watch?v=qoYflcvzNEQ' ),
			array( 'thumb' => 'img:yt-npt-introduction.jpg', 'title' => 'NPT Introduction', 'meta' => 'Perineural Injection Treatment · YouTube', 'video' => 'https://www.youtube.com/watch?v=suYwnlkbQ_k' ),
			array( 'thumb' => 'img:yt-knee-prolotherapy.jpg', 'title' => 'Regenerative Medicine Treatment of the Knee with Prolotherapy', 'meta' => 'Knee · YouTube', 'video' => 'https://www.youtube.com/watch?v=5GtwXYPbkIc' ),
		),
	),
);

$blocks[] = array(
	'esp/faq',
	array(
		'__anchor' => 'faq',
		'eyebrow'  => 'Frequently asked questions',
		'title'    => 'The questions doctors ask us before enrolling',
		'card'     => array(
			'label' => 'Basic course · Ferrara',
			'price' => '€1,600',
			'items' => array(
				array( 'text' => 'Video course with the theory lessons' ),
				array( 'text' => 'Two days of in-person training' ),
				array( 'text' => 'ESP kit · official diploma' ),
				array( 'text' => 'Two lunches and three coffee breaks' ),
			),
			'note'  => 'Travel, dinners and accommodation not included · discounted rate at the course hotel.',
		),
		'single'   => 0,
		'open'     => 1,
		'items'    => array(
			array( 'question' => 'Do I need an ultrasound machine to get started?', 'answer' => 'No. The basic courses cover the palpation-guided technique, which was used in many of the published studies. The advanced courses cover the ultrasound-guided technique, which is useful for structures that are deep or close to nerves, vessels or the pleura.' ),
			array( 'question' => 'What materials do I need?', 'answer' => 'Prolotherapy requires simple materials in common use in outpatient clinics: glucose and local anaesthetic solutions, syringes, needles and antiseptic supplies. During the course the instructors explain in detail how to choose and prepare the materials for each area.' ),
			array( 'question' => 'After the course, when can I start treating my patients?', 'answer' => 'The course gives you the protocol for each area and ends with a written exam; those who pass receive the official ESP diploma. You can then introduce the technique in your practice, within the rules that apply to your profession in your country. Many doctors begin with the areas they feel most confident about and take part in a mission to practise under the direct supervision of the instructors.' ),
			array( 'question' => 'Is the technique safe? What are the side effects?', 'answer' => 'The most common effects are transient post-injection pain, bruising, swelling and stiffness, linked to the inflammatory phase that usually lasts a few days. Rare but important complications include infection, pneumothorax with thoracic injections and post-dural puncture headache with spinal injections. The course teaches you to recognise contraindications, prevent complications and manage them.' ),
			array( 'question' => 'Are prolotherapy and Perineural Injection Treatment (PIT) covered by public health services?', 'answer' => 'Coverage depends on the country and on the health service. In most cases these treatments are offered privately, so we recommend checking the rules that apply where you practise.' ),
			array( 'question' => 'How much does the basic course cost and what does it include?', 'answer' => 'The basic course in Ferrara costs €1,600. The fee includes the video course with the theory lessons, two days of in-person training, the ESP kit, the official diploma for those who pass the exam, two lunches and three coffee breaks. Travel, dinners and accommodation are not included; participants have a discounted rate at the course hotel. Each course page shows its own fee.' ),
			array( 'question' => 'Do I need experience with injections?', 'answer' => 'No specific experience with prolotherapy is required: the course starts from anatomy, clinical examination and the basics of the injection technique, and each instructor works with four participants. The courses are for doctors and for healthcare professionals authorised to perform injections in their own country.' ),
		),
	),
);

$blocks[] = array(
	'esp/apply',
	array(
		'__anchor'     => 'apply',
		'background'   => 'img:apply-bg-workshop.jpg',
		'eyebrow'      => 'Apply',
		'title'        => 'Apply for a place',
		'text'         => 'We assess each application individually.',
		'steps'        => array(
			array( 'icon' => 'file-2', 'title' => 'Send your application', 'text' => 'Complete the short application form on this page.' ),
			array( 'icon' => 'shield-2', 'title' => 'We verify your registration', 'text' => 'We check your registration with your medical council or professional register.' ),
			array( 'icon' => 'card', 'title' => 'We confirm your place', 'text' => 'We confirm your place and send you the payment instructions.' ),
			array( 'icon' => 'monitor-2', 'title' => 'Receive the video course', 'text' => 'Once we receive your payment, we send you the video course with the theory lessons.' ),
		),
		'refer'        => array(
			'text' => 'Not ready for the course yet but have a patient to refer?',
			'link' => array( 'title' => 'Contact one of our clinics', 'url' => '#clinics', 'target' => '' ),
		),
		'show_contact' => 1,
		'form'         => array(
			'title'       => 'Your details',
			'submit'      => 'Submit application',
			'specialties' => implode( "\n", esp_apply_defaults()['specialties'] ),
			'settings'    => implode( "\n", esp_apply_defaults()['settings'] ),
			'languages'   => implode( "\n", esp_apply_defaults()['languages'] ),
			'consent'     => 'I consent to the processing of my personal data under the {privacy} (required)',
			'success'     => 'Thank you. We have received your application and will contact you by e-mail after checking your registration with your medical council or professional register.',
		),
	),
);

/* @@NEXT@@ */

return $blocks;
