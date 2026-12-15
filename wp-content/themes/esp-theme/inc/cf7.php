<?php
/**
 * Contact Form 7 integration for the application form.
 *
 * - Creates the "ESP – Course application" form once (on theme setup or in the
 *   dashboard) with the design's fields, e-mails and messages.
 * - Fills the "Course of interest" list from the course dates and pre-selects
 *   the course from ?course=.
 * - Saves every submission as an Application in the dashboard, like the
 *   built-in form did, before the e-mails go out.
 *
 * Without Contact Form 7 the Apply block falls back to the built-in form.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

const ESP_CF7_TITLE = 'ESP – Course application';

/**
 * Whether Contact Form 7 is available.
 */
function esp_cf7_active() {
	return class_exists( 'WPCF7_ContactForm' );
}

/**
 * Is this ID a usable Contact Form 7 form?
 */
function esp_cf7_valid_form( $id ) {
	$id = (int) $id;
	return $id && 'wpcf7_contact_form' === get_post_type( $id ) && 'trash' !== get_post_status( $id );
}

/**
 * ID of the seeded (default language) application form (0 when missing).
 */
function esp_cf7_main_form_id() {
	$id = (int) get_option( 'esp_cf7_apply_form' );
	return esp_cf7_valid_form( $id ) ? $id : 0;
}

/**
 * Application form for the current language: ESP Settings → Application form
 * (saved per language with Polylang), else the seeded form.
 */
function esp_cf7_form_id() {
	$chosen = function_exists( 'esp_opt' ) ? (int) esp_opt( 'apply_form' ) : 0;
	return esp_cf7_valid_form( $chosen ) ? $chosen : esp_cf7_main_form_id();
}

/**
 * Every form used as the application form, in any language.
 *
 * @return int[]
 */
function esp_cf7_all_form_ids() {
	$ids   = array( esp_cf7_main_form_id(), (int) get_option( 'options_apply_form' ) );
	$langs = function_exists( 'pll_languages_list' ) ? (array) pll_languages_list( array( 'fields' => 'slug' ) ) : array();
	foreach ( $langs as $slug ) {
		$ids[] = (int) get_option( 'options_' . sanitize_key( $slug ) . '_apply_form' );
	}
	return array_values( array_unique( array_filter( $ids, 'esp_cf7_valid_form' ) ) );
}

/**
 * Choices for ESP Settings → Application form.
 *
 * @return array<string,string>
 */
function esp_cf7_form_choices() {
	$choices = array( '' => __( 'Default application form', 'esp' ) );
	if ( ! esp_cf7_active() ) { // Fields are built before CF7 registers its post type, so query by name.
		return $choices;
	}
	$forms = get_posts(
		array(
			'post_type'        => 'wpcf7_contact_form',
			'post_status'      => 'publish',
			'posts_per_page'   => 100,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'suppress_filters' => true,
			'lang'             => '',
		)
	);
	foreach ( $forms as $f ) {
		$choices[ (string) $f->ID ] = $f->post_title . ' (#' . $f->ID . ')';
	}
	return $choices;
}

/**
 * Form template (CF7 form-tags inside the theme's form markup).
 */
function esp_cf7_template() {
	$d       = esp_apply_defaults();
	$quote   = function ( $list ) {
		return implode(
			' ',
			array_map(
				function ( $v ) {
					return '"' . str_replace( '"', '', $v ) . '"';
				},
				$list
			)
		);
	};
	$privacy = get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy-policy/' );
	$privacy = wp_make_link_relative( $privacy );

	return '<p class="esp-form__hp" aria-hidden="true"><label for="esp-cf7-website">Website</label>[text esp-website id:esp-cf7-website autocomplete:off]</p>
<div class="esp-form__grid">
	<div class="esp-form__field is-full">
		<label for="esp-cf7-name">Full name</label>
		[text* full-name id:esp-cf7-name autocomplete:name maxlength:200 placeholder "Dr Maria Rossi"]
	</div>
	<div class="esp-form__field is-full">
		<label for="esp-cf7-email">Email</label>
		[email* your-email id:esp-cf7-email autocomplete:email maxlength:200 placeholder "name@example.com"]
	</div>
	<div class="esp-form__field is-full">
		<label for="esp-cf7-register">Medical council / register number and country</label>
		[text* register id:esp-cf7-register maxlength:200 placeholder "e.g. OMCeO 12345 · Italy"]
	</div>
	<div class="esp-form__field">
		<label for="esp-cf7-specialty">Specialty or profession</label>
		[select* specialty id:esp-cf7-specialty first_as_label "Select" ' . $quote( $d['specialties'] ) . ']
	</div>
	<div class="esp-form__field">
		<label for="esp-cf7-location">Country and city where you work</label>
		[text* location id:esp-cf7-location autocomplete:address-level2 maxlength:200 placeholder "e.g. Bologna, Italy"]
	</div>
	<div class="esp-form__field is-full">
		<label for="esp-cf7-setting">Work setting</label>
		[select* setting id:esp-cf7-setting first_as_label "Hospital, private clinic, general practice, other" ' . $quote( $d['settings'] ) . ']
	</div>
	<div class="esp-form__field">
		<label for="esp-cf7-course">Course of interest</label>
		[select* course id:esp-cf7-course first_as_label "Select a course"]
	</div>
	<div class="esp-form__field">
		<label for="esp-cf7-language">Preferred language</label>
		[select* language id:esp-cf7-language first_as_label "Italian or English" ' . $quote( $d['languages'] ) . ']
	</div>
	<div class="esp-form__field is-full">
		<label for="esp-cf7-experience">Experience with injections (optional)</label>
		[textarea experience id:esp-cf7-experience x3 maxlength:3000 placeholder "Briefly describe"]
	</div>
	<div class="esp-form__field is-full esp-form__check">
		[acceptance consent] I consent to the processing of my <a href="' . esc_url( $privacy ) . '">personal data</a> (required) [/acceptance]
	</div>
</div>
<button type="submit" class="esp-btn esp-btn--primary esp-form__submit esp-form__submit--arrow">Submit application</button>';
}

/**
 * Create the application form once. Never overwrites an existing form, so
 * edits made in Contact → Contact Forms are kept.
 *
 * @return int Form ID (0 when Contact Form 7 is not active).
 */
function esp_cf7_setup() {
	if ( ! esp_cf7_active() ) {
		return 0;
	}
	$id = esp_cf7_main_form_id();
	if ( $id ) {
		return $id;
	}
	$found = get_posts(
		array(
			'post_type'   => 'wpcf7_contact_form',
			'title'       => ESP_CF7_TITLE,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $found ) {
		update_option( 'esp_cf7_apply_form', (int) $found[0] );
		return (int) $found[0];
	}

	$to   = esp_opt( 'apply_recipient' );
	$to   = is_email( $to ) ? $to : '[_site_admin_email]';
	$site = '[_site_title]';
	$form = WPCF7_ContactForm::get_template( array( 'title' => ESP_CF7_TITLE ) );
	$msgs = (array) $form->prop( 'messages' );

	$form->set_properties(
		array(
			'form'                => esp_cf7_template(),
			'mail'                => array(
				'active'             => true,
				'subject'            => 'New course application: [full-name]',
				'sender'             => $site . ' <wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST ) . '>',
				'recipient'          => $to,
				'body'               => "Full name: [full-name]\nEmail: [your-email]\nMedical council / register number and country: [register]\nSpecialty or profession: [specialty]\nCountry and city where you work: [location]\nWork setting: [setting]\nCourse of interest: [course]\nPreferred language: [language]\nExperience with injections: [experience]\n\nSent from: [_url]\nAll applications: [_site_url]/wp-admin/edit.php?post_type=esp_application",
				'additional_headers' => 'Reply-To: [full-name] <[your-email]>',
				'attachments'        => '',
				'use_html'           => false,
				'exclude_blank'      => false,
			),
			'mail_2'              => array(
				'active'             => true,
				'subject'            => 'We have received your application — ' . $site,
				'sender'             => $site . ' <wordpress@' . wp_parse_url( home_url(), PHP_URL_HOST ) . '>',
				'recipient'          => '[your-email]',
				'body'               => "Dear [full-name],\n\nthank you for applying for: [course].\nWe assess each application individually: we will check your registration and get back to you with the next steps.\n\nEuropean School of Prolotherapy",
				'additional_headers' => 'Reply-To: ' . $to,
				'attachments'        => '',
				'use_html'           => false,
				'exclude_blank'      => false,
			),
			'messages'            => array_merge(
				$msgs,
				array(
					'mail_sent_ok'     => 'Thank you. We have received your application.',
					'mail_sent_ng'     => 'Your application could not be sent. Please try again or email us.',
					'validation_error' => 'Please check the highlighted fields.',
					'spam'             => 'Your application could not be sent. Please try again later or email us.',
					'accept_terms'     => 'Please accept the privacy policy.',
					'invalid_required' => 'This field is required.',
					'invalid_email'    => 'Please enter a valid email address.',
				)
			),
			'additional_settings' => '',
		)
	);
	$id = (int) $form->save();
	if ( $id ) {
		update_option( 'esp_cf7_apply_form', $id );
		update_option( 'esp_cf7_template_md5', md5( esp_cf7_template() ), false );
	}
	return $id;
}
add_action( 'admin_init', 'esp_cf7_setup' );

/**
 * Is this the ESP application form?
 */
function esp_cf7_is_apply( $contact_form ) {
	return $contact_form && in_array( (int) $contact_form->id(), esp_cf7_all_form_ids(), true );
}

/**
 * "Course of interest" & "Preferred language": dynamically populated from
 * esp_course posts and pre-selected from ?course=.
 */
add_filter(
	'wpcf7_form_tag',
	function ( $tag ) {
		if ( empty( $tag['name'] ) || 'select' !== $tag['basetype'] ) {
			return $tag;
		}
		if ( 'course' === $tag['name'] ) {
			$opts              = esp_apply_course_options();
			$first             = isset( $tag['values'][0] ) ? $tag['values'][0] : __( 'Select a course', 'esp' );
			$tag['values']     = array_merge( array( $first ), array_map( 'strval', array_keys( $opts ) ) );
			$tag['labels']     = array_merge( array( $first ), array_values( $opts ) );
			$tag['raw_values'] = $tag['values'];
			$tag['pipes']      = class_exists( 'WPCF7_Pipes' ) ? new WPCF7_Pipes( $tag['values'] ) : null;
			if ( ! in_array( 'first_as_label', $tag['options'], true ) ) {
				$tag['options'][] = 'first_as_label';
			}
			$pre = esp_apply_preselect();
			if ( $pre && ! is_admin() ) {
				$_GET['course'] = $pre; // phpcs:ignore WordPress.Security.NonceVerification -- read back by CF7's "default:get".
				if ( ! in_array( 'default:get', $tag['options'], true ) ) {
					$tag['options'][] = 'default:get';
				}
			}
		} elseif ( 'language' === $tag['name'] ) {
			$langs             = esp_apply_language_options();
			$first             = isset( $tag['values'][0] ) ? $tag['values'][0] : __( 'Select a language', 'esp' );
			$tag['values']     = array_merge( array( $first ), $langs );
			$tag['labels']     = $tag['values'];
			$tag['raw_values'] = $tag['values'];
			$tag['pipes']      = class_exists( 'WPCF7_Pipes' ) ? new WPCF7_Pipes( $tag['values'] ) : null;
			if ( ! in_array( 'first_as_label', $tag['options'], true ) ) {
				$tag['options'][] = 'first_as_label';
			}
			$pre_lang = esp_apply_preselect_language();
			if ( $pre_lang && ! is_admin() ) {
				$_GET['language'] = $pre_lang; // phpcs:ignore WordPress.Security.NonceVerification -- read back by CF7's "default:get".
				if ( ! in_array( 'default:get', $tag['options'], true ) ) {
					$tag['options'][] = 'default:get';
				}
			}
		}
		return $tag;
	}
);

/**
 * Show the course name (not its slug) in the e-mails.
 */
add_filter(
	'wpcf7_mail_tag_replaced',
	function ( $replaced, $submitted, $html, $mail_tag ) {
		if ( is_object( $mail_tag ) && 'course' === $mail_tag->field_name() ) {
			$opts = esp_apply_course_options();
			$key  = is_array( $submitted ) ? reset( $submitted ) : $submitted;
			if ( isset( $opts[ $key ] ) ) {
				return $html ? esc_html( $opts[ $key ] ) : $opts[ $key ];
			}
		}
		return $replaced;
	},
	10,
	4
);

/**
 * Keep the honeypot out of the keyboard order.
 */
add_filter(
	'wpcf7_form_elements',
	function ( $html ) {
		$html = str_replace( 'id="esp-cf7-website"', 'id="esp-cf7-website" tabindex="-1"', $html );
		if ( false !== strpos( $html, 'id="esp-cf7-course"' ) && false !== strpos( $html, 'id="esp-cf7-language"' ) ) {
			$map   = wp_json_encode( esp_apply_course_languages() );
			$html .= '<script>(function(){var c=document.getElementById("esp-cf7-course"),l=document.getElementById("esp-cf7-language"),m=' . $map . ';if(!c||!l)return;c.addEventListener("change",function(){var v=m[c.value];if(v){for(var i=0;i<l.options.length;i++){if(l.options[i].value===v){l.value=v;break;}}}});})();</script>';
		}
		return $html;
	}
);

/**
 * Spam: honeypot filled in, or more than 5 applications in 10 minutes from one connection.
 */
add_filter(
	'wpcf7_spam',
	function ( $spam, $submission ) {
		if ( $spam || ! esp_cf7_is_apply( $submission->get_contact_form() ) ) {
			return $spam;
		}
		if ( '' !== trim( (string) $submission->get_posted_data( 'esp-website' ) ) ) {
			return true;
		}
		$key = 'esp_apply_' . md5( (string) $submission->get_meta( 'remote_ip' ) );
		if ( (int) get_transient( $key ) >= 5 ) {
			return true;
		}
		return false;
	},
	20,
	2
);

/**
 * Save the submission as an Application before the e-mails are sent.
 */
add_action(
	'wpcf7_before_send_mail',
	function ( $contact_form, &$abort, $submission ) {
		if ( ! esp_cf7_is_apply( $contact_form ) || $abort ) {
			return;
		}
		$get  = function ( $name ) use ( $submission ) {
			$v = $submission->get_posted_data( $name );
			return is_array( $v ) ? (string) reset( $v ) : (string) $v;
		};
		$opts = esp_apply_course_options();
		$data = array(
			'name'       => sanitize_text_field( $get( 'full-name' ) ),
			'email'      => sanitize_email( $get( 'your-email' ) ),
			'register'   => sanitize_text_field( $get( 'register' ) ),
			'specialty'  => sanitize_text_field( $get( 'specialty' ) ),
			'location'   => sanitize_text_field( $get( 'location' ) ),
			'setting'    => sanitize_text_field( $get( 'setting' ) ),
			'course'     => sanitize_title( $get( 'course' ) ),
			'language'   => sanitize_text_field( $get( 'language' ) ),
			'experience' => sanitize_textarea_field( $get( 'experience' ) ),
		);
		$data['course_label'] = isset( $opts[ $data['course'] ] ) ? $opts[ $data['course'] ] : $data['course'];

		$id = wp_insert_post(
			array(
				'post_type'   => 'esp_application',
				'post_status' => 'private',
				'post_title'  => $data['name'],
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return;
		}
		foreach ( $data as $k => $v ) {
			update_post_meta( $id, '_esp_' . $k, $v );
		}
		update_post_meta( $id, '_esp_source', esc_url_raw( (string) $submission->get_meta( 'url' ) ) );
		update_post_meta( $id, '_esp_mail_sent', 0 );
		$GLOBALS['esp_cf7_application'] = $id;

		$key = 'esp_apply_' . md5( (string) $submission->get_meta( 'remote_ip' ) );
		set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );

		do_action( 'esp_application_received', $id, $data );
	},
	10,
	3
);

add_action(
	'wpcf7_mail_sent',
	function ( $contact_form ) {
		if ( esp_cf7_is_apply( $contact_form ) && ! empty( $GLOBALS['esp_cf7_application'] ) ) {
			update_post_meta( (int) $GLOBALS['esp_cf7_application'], '_esp_mail_sent', 1 );
		}
	}
);

/**
 * Dashboard notice when Contact Form 7 is missing.
 */
add_action(
	'admin_notices',
	function () {
		if ( esp_cf7_active() || ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		$url = admin_url( 'plugin-install.php?s=contact-form-7&tab=search&type=term' );
		echo '<div class="notice notice-info"><p>' . wp_kses_post(
			sprintf(
				/* translators: %s: link */
				__( 'The ESP application form works with <strong>Contact Form 7</strong>. <a href="%s">Install and activate it</a>; the form is then created for you. Until then the built-in form is used.', 'esp' ),
				esc_url( $url )
			)
		) . '</p></div>';
	}
);

/**
 * The theme form is laid out with its own markup: no automatic <p>/<br>.
 */
add_filter(
	'wpcf7_autop_or_not',
	function ( $autop ) {
		$form = class_exists( 'WPCF7_ContactForm' ) ? WPCF7_ContactForm::get_current() : null;
		if ( $form && esp_cf7_is_apply( $form ) ) {
			return false;
		}
		return $autop;
	}
);

/**
 * Bring the seeded form up to date when the theme's template changes.
 * Only a form whose fields still match an earlier theme template is updated,
 * so edits made in Contact → Contact Forms are never overwritten.
 */
function esp_cf7_migrate() {
	$id = esp_cf7_main_form_id(); // Never the translated copies.
	if ( ! $id || ! function_exists( 'wpcf7_contact_form' ) ) {
		return;
	}
	$current = esp_cf7_template();
	if ( get_option( 'esp_cf7_template_md5' ) === md5( $current ) ) {
		return;
	}
	$form = wpcf7_contact_form( $id );
	if ( ! $form ) {
		return;
	}
	$known = array(
		'5bb6e96fd047b0e17bc0c9a40f3c5133', // 1.0: first Contact Form 7 template.
		(string) get_option( 'esp_cf7_template_md5' ),
	);
	$stored = md5( (string) $form->prop( 'form' ) );
	if ( md5( $current ) !== $stored && in_array( $stored, $known, true ) ) {
		$form->set_properties( array( 'form' => $current ) );
		$form->save();
	}
	update_option( 'esp_cf7_template_md5', md5( $current ), false );
}
add_action( 'admin_init', 'esp_cf7_migrate', 20 );
add_action( 'after_switch_theme', 'esp_cf7_migrate', 20 );
