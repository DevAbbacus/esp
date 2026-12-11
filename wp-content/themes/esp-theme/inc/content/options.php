<?php
/**
 * Default global settings (ESP Settings options page).
 *
 * @package ESP
 */

return array(
	'logo'              => 'img:logo.svg',
	'logo_footer'       => 'img:logo-white.svg',
	'topbar_text'       => 'Dr Cavallino sees patients in Carpi · Ferrara · Rome · Treviso',
	'email'             => 'info@proloterapia.it',
	'phone'             => '+39 392 058 1185',
	'languages'         => array(
		array( 'label' => 'EN', 'url' => '/', 'current' => 1 ),
		array( 'label' => 'IT', 'url' => 'https://www.proloterapia.it', 'current' => 0 ),
	),
	'header_chip'       => array( 'title' => 'Next: 6–7 Feb · Ferrara', 'url' => '/courses/', 'target' => '' ),
	'header_cta'        => array( 'title' => 'Apply', 'url' => '/apply/', 'target' => '' ),
	'footer_text'       => 'The European School of Prolotherapy trains doctors and healthcare professionals in prolotherapy and Perineural Injection Treatment (PIT).',
	'socials'           => array(
		array( 'network' => 'linkedin', 'url' => 'https://www.linkedin.com/' ),
		array( 'network' => 'instagram', 'url' => 'https://www.instagram.com/' ),
		array( 'network' => 'youtube', 'url' => 'https://www.youtube.com/' ),
	),
	'footer_menu_title' => 'School',
	'footer_columns'    => array(
		array(
			'title' => 'Clinics for patients · Italy',
			'text'  => 'Dr Cavallino sees patients in Carpi (MO), Ferrara, Rome and Treviso',
			'links' => array(
				array( 'link' => array( 'title' => 'See the map of the Italian Prolotherapy Society (Società Italiana di Proloterapia) →', 'url' => 'https://www.proloterapia.it', 'target' => '_blank' ) ),
			),
		),
		array(
			'title' => 'Clinics abroad',
			'text'  => 'Clinics where experienced ESP-trained doctors see patients:',
			'links' => array(
				array( 'link' => array( 'title' => 'Proback Clinic, London (UK) →', 'url' => 'https://www.google.com/maps/search/Proback+Clinic+London', 'target' => '_blank' ) ),
				array( 'link' => array( 'title' => 'Pôle Santé Sport, Rouen (France) →', 'url' => 'https://www.google.com/maps/search/P%C3%B4le+Sant%C3%A9+Sport+Rouen', 'target' => '_blank' ) ),
			),
		),
	),
	'contact_title'     => 'Contact',
	'copyright'         => '© {year} European School of Prolotherapy',
	'apply_recipient'   => 'info@proloterapia.it',
	'cookie_text'       => 'We use necessary cookies to make this site work. With your consent we also load analytics and embedded videos (YouTube). You can change your choice at any time from “Cookie settings” in the footer.',
);
