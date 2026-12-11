<?php
/**
 * Application section + form.
 *
 * Submissions are saved under "Applications" in the dashboard and e-mailed to
 * the address set in ESP Settings → Applications recipient.
 *
 * @package ESP
 */

$d = esp_apply_defaults();

return array(
	'background'   => array( 'type' => 'image', 'label' => 'Background photo', 'width' => 30 ),
	'eyebrow'      => array( 'type' => 'text', 'width' => 35 ),
	'title'        => array( 'type' => 'text', 'width' => 35 ),
	'text'         => 'textarea',
	'steps'        => array(
		'type'         => 'repeater',
		'button_label' => 'Add step',
		'fields'       => array(
			'icon'  => array( 'type' => 'icon', 'width' => 20 ),
			'title' => array( 'type' => 'text', 'width' => 30 ),
			'text'  => array( 'type' => 'textarea', 'rows' => 2, 'width' => 50 ),
		),
	),
	'refer'        => array(
		'type'   => 'group',
		'label'  => 'Referral box',
		'fields' => array(
			'text' => array( 'type' => 'text', 'width' => 50 ),
			'link' => array( 'type' => 'link', 'width' => 50 ),
		),
	),
	'show_contact' => array( 'type' => 'true_false', 'label' => 'Show phone and e-mail (from ESP Settings)' ),
	'form'         => array(
		'type'   => 'group',
		'label'  => 'Form',
		'fields' => array(
			'cf7'         => array( 'type' => 'text', 'label' => 'Contact Form 7 form', 'instructions' => 'Form ID or shortcode. Leave empty to use “ESP – Course application”, created automatically. Edit its fields and e-mails in Contact → Contact Forms.' ),
			'title'       => array( 'type' => 'text', 'width' => 50 ),
			'submit'      => array( 'type' => 'text', 'label' => 'Button label', 'width' => 50 ),
			'specialties' => array( 'type' => 'textarea', 'label' => 'Specialty options', 'width' => 33, 'instructions' => 'One per line. Built-in form only (when Contact Form 7 is not active).', 'default_value' => implode( "\n", $d['specialties'] ) ),
			'settings'    => array( 'type' => 'textarea', 'label' => 'Work setting options', 'width' => 33, 'instructions' => 'One per line.', 'default_value' => implode( "\n", $d['settings'] ) ),
			'languages'   => array( 'type' => 'textarea', 'label' => 'Language options', 'width' => 34, 'instructions' => 'One per line.', 'default_value' => implode( "\n", $d['languages'] ) ),
			'consent'     => array( 'type' => 'textarea', 'label' => 'Consent text', 'rows' => 2, 'instructions' => 'Use {privacy} to link the privacy policy.' ),
			'success'     => array( 'type' => 'textarea', 'label' => 'Message after sending', 'rows' => 3 ),
		),
	),
);
