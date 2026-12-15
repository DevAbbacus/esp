<?php
/**
 * Global settings (SCF options page): top bar, header, footer, contact, forms.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Options schema (same format as block fields).
 */
function esp_options_schema() {
	return array(
		// Brand.
		'logo'                => array( 'type' => 'image', 'label' => 'Logo (header)', 'width' => 50 ),
		'logo_footer'         => array( 'type' => 'image', 'label' => 'Logo (footer, light)', 'width' => 50 ),

		// Top bar.
		'topbar_text'         => array( 'type' => 'text', 'label' => 'Top bar text' ),
		'email'               => array( 'type' => 'email', 'label' => 'Contact email', 'width' => 50 ),
		'phone'               => array( 'type' => 'text', 'label' => 'Contact phone', 'width' => 50 ),
		'languages'           => array(
			'type'         => 'repeater',
			'layout'       => 'table',
			'label'        => 'Language switcher',
			'instructions' => 'Not used while Polylang is active: the top bar then lists every Polylang language automatically.',
			'button_label' => 'Add language',
			'fields'       => array(
				'label'   => 'text',
				'url'     => 'url',
				'current' => array( 'type' => 'true_false', 'label' => 'Current' ),
			),
		),

		// Header.
		'header_chip'         => array( 'type' => 'link', 'label' => 'Header chip (next course)', 'width' => 50 ),
		'header_cta'          => array( 'type' => 'link', 'label' => 'Header button', 'width' => 50 ),

		// Footer.
		'footer_text'         => array( 'type' => 'textarea', 'label' => 'Footer description' ),
		'socials'             => array(
			'type'         => 'repeater',
			'layout'       => 'table',
			'button_label' => 'Add network',
			'fields'       => array(
				'network' => array(
					'type'    => 'select',
					'choices' => array(
						'linkedin'  => 'LinkedIn',
						'instagram' => 'Instagram',
						'youtube'   => 'YouTube',
					),
				),
				'url'     => 'url',
			),
		),
		'footer_menu_title'   => array( 'type' => 'text', 'label' => 'Footer menu column title', 'instructions' => 'Links come from the "Footer column 1" menu (Appearance → Menus).' ),
		'footer_columns'      => array(
			'type'         => 'repeater',
			'button_label' => 'Add column',
			'fields'       => array(
				'title' => 'text',
				'text'  => 'textarea',
				'links' => array(
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => 'Add link',
					'fields'       => array( 'link' => 'link' ),
				),
			),
		),
		'contact_title'       => array( 'type' => 'text', 'label' => 'Contact column title' ),
		'copyright'           => array( 'type' => 'text', 'instructions' => '{year} is replaced with the current year.' ),

		// Forms & privacy.
		'apply_recipient'     => array( 'type' => 'email', 'label' => 'Application recipient email', 'instructions' => 'Applications are saved under "Applications" and emailed here.' ),
		'apply_form'          => array(
			'type'         => 'select',
			'label'        => 'Application form (Contact Form 7)',
			'instructions' => 'Form shown on the Apply page in this language. For another language: Contact → Contact Forms → Duplicate the application form, translate its labels, messages and mail, then choose it here while that language is selected. Applications from every chosen form are saved and emailed the same way.',
			'choices'      => function_exists( 'esp_cf7_form_choices' ) ? esp_cf7_form_choices() : array( '' => 'Default application form' ),
		),
		'cookie_text'         => array( 'type' => 'textarea', 'label' => 'Cookie notice text' ),
	);
}

add_action(
	'acf/init',
	function () {
		if ( function_exists( 'acf_add_options_page' ) ) {
			acf_add_options_page(
				array(
					'page_title' => __( 'ESP Settings', 'esp' ),
					'menu_title' => __( 'ESP Settings', 'esp' ),
					'menu_slug'  => 'esp-settings',
					'capability' => 'manage_options',
					'icon_url'   => 'dashicons-admin-site-alt3',
					'position'   => 59,
					'redirect'   => false,
				)
			);
		}
		acf_add_local_field_group(
			array(
				'key'      => 'group_esp_options',
				'title'    => __( 'ESP Settings', 'esp' ),
				'fields'   => esp_schema_to_acf( esp_options_schema(), 'options' ),
				'location' => array(
					array(
						array(
							'param'    => 'options_page',
							'operator' => '==',
							'value'    => 'esp-settings',
						),
					),
				),
			)
		);
	}
);
