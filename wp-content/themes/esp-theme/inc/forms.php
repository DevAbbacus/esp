<?php
/**
 * Application form: storage (private post type), AJAX + no-JS handlers, e-mails.
 *
 * Submissions are saved as "Applications" in the dashboard before any e-mail is
 * sent, so nothing is lost if the server cannot send mail.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Form fields shared by the template, the validator and the admin screen.
 * Choice lists come from the block settings; these are the defaults.
 */
function esp_apply_defaults() {
	return array(
		'specialties' => array(
			'Orthopaedics',
			'Physical medicine and rehabilitation',
			'Sports medicine',
			'Rheumatology',
			'Anaesthesia and pain medicine',
			'General practice',
			'Other medical specialty',
			'Other healthcare professional authorised to inject',
		),
		'settings'    => array( 'Hospital', 'Private clinic', 'General practice', 'Other' ),
		'languages'   => array( 'Italian', 'English' ),
	);
}

/**
 * Field labels (used in e-mails and the admin screen).
 */
function esp_apply_labels() {
	return array(
		'name'       => __( 'Full name', 'esp' ),
		'email'      => __( 'Email', 'esp' ),
		'register'   => __( 'Medical council / register number and country', 'esp' ),
		'specialty'  => __( 'Specialty or profession', 'esp' ),
		'location'   => __( 'Country and city where you work', 'esp' ),
		'setting'    => __( 'Work setting', 'esp' ),
		'course'     => __( 'Course of interest', 'esp' ),
		'language'   => __( 'Preferred language', 'esp' ),
		'experience' => __( 'Experience with injections', 'esp' ),
	);
}

/**
 * Split a textarea (one option per line) into a clean list.
 */
function esp_lines( $text, $fallback = array() ) {
	$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ) ) );
	return $lines ? $lines : $fallback;
}

/**
 * Course options for the select: upcoming course dates + "not decided".
 *
 * @return array slug => label
 */
function esp_apply_course_options() {
	$out = array();
	foreach ( esp_get_courses( array( 'include_hidden' => true ) ) as $c ) {
		$when               = trim( $c['day'] . ' ' . $c['month'] );
		$out[ $c['slug'] ] = $c['title'] . ( $when ? ' · ' . $when : '' ) . ( $c['location'] ? ' · ' . $c['location'] : '' );
	}
	$out['undecided'] = __( 'Not decided yet', 'esp' );
	return $out;
}

/**
 * Map of course slug => language from published esp_course posts.
 *
 * @return array slug => language
 */
function esp_apply_course_languages() {
	$map = array();
	foreach ( esp_get_courses( array( 'include_hidden' => true ) ) as $c ) {
		$lang = trim( (string) $c['language'] );
		if ( '' !== $lang ) {
			$map[ $c['slug'] ] = $lang;
		}
	}
	return $map;
}

/**
 * Dynamic language options from esp_course posts + defaults.
 *
 * @return array
 */
function esp_apply_language_options() {
	$langs = array();
	foreach ( esp_apply_course_languages() as $lang ) {
		if ( ! in_array( $lang, $langs, true ) ) {
			$langs[] = $lang;
		}
	}
	foreach ( esp_apply_defaults()['languages'] as $def ) {
		if ( ! in_array( $def, $langs, true ) ) {
			$langs[] = $def;
		}
	}
	return $langs;
}

/**
 * Pre-selected language from ?language= or the pre-selected ?course=.
 */
function esp_apply_preselect_language() {
	$opts = esp_apply_language_options();
	if ( isset( $_GET['language'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$want = sanitize_text_field( wp_unslash( $_GET['language'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $want, $opts, true ) ) {
			return $want;
		}
	}
	$course = esp_apply_preselect();
	if ( $course ) {
		$map = esp_apply_course_languages();
		if ( isset( $map[ $course ] ) && in_array( $map[ $course ], $opts, true ) ) {
			return $map[ $course ];
		}
	}
	return '';
}

/**
 * The course to pre-select from ?course= (a course slug or a category).
 */
function esp_apply_preselect() {
	$want = isset( $_GET['course'] ) ? sanitize_title( wp_unslash( $_GET['course'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( '' === $want ) {
		return '';
	}
	$opts = esp_apply_course_options();
	if ( isset( $opts[ $want ] ) ) {
		return $want;
	}
	foreach ( esp_get_courses( array( 'include_hidden' => true ) ) as $c ) {
		if ( $c['category'] === $want ) {
			return $c['slug'];
		}
	}
	return '';
}

/*
 * Post type.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'esp_application',
			array(
				'labels'          => array(
					'name'          => __( 'Applications', 'esp' ),
					'singular_name' => __( 'Application', 'esp' ),
					'edit_item'     => __( 'Application', 'esp' ),
					'menu_name'     => __( 'Applications', 'esp' ),
					'not_found'     => __( 'No applications yet.', 'esp' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-id-alt',
				'menu_position'   => 22,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
	}
);

add_filter(
	'manage_esp_application_posts_columns',
	function () {
		return array(
			'cb'         => '<input type="checkbox" />',
			'title'      => __( 'Name', 'esp' ),
			'esp_email'  => __( 'Email', 'esp' ),
			'esp_course' => __( 'Course', 'esp' ),
			'esp_spec'   => __( 'Specialty', 'esp' ),
			'date'       => __( 'Received', 'esp' ),
		);
	}
);
add_action(
	'manage_esp_application_posts_custom_column',
	function ( $col, $id ) {
		$map = array(
			'esp_email'  => '_esp_email',
			'esp_course' => '_esp_course_label',
			'esp_spec'   => '_esp_specialty',
		);
		if ( isset( $map[ $col ] ) ) {
			$v = get_post_meta( $id, $map[ $col ], true );
			if ( 'esp_email' === $col && $v ) {
				echo '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
			} else {
				echo esc_html( $v );
			}
		}
	},
	10,
	2
);

add_action(
	'add_meta_boxes_esp_application',
	function () {
		add_meta_box(
			'esp_application_details',
			__( 'Application details', 'esp' ),
			function ( $post ) {
				echo '<table class="widefat striped"><tbody>';
				foreach ( esp_apply_labels() as $k => $label ) {
					$key = 'course' === $k ? '_esp_course_label' : '_esp_' . $k;
					$v   = get_post_meta( $post->ID, $key, true );
					if ( 'email' === $k && $v ) {
						$v = '<a href="mailto:' . esc_attr( $v ) . '">' . esc_html( $v ) . '</a>';
					} else {
						$v = nl2br( esc_html( $v ) );
					}
					echo '<tr><th style="width:30%">' . esc_html( $label ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore
				}
				$mail = get_post_meta( $post->ID, '_esp_mail_sent', true );
				echo '<tr><th>' . esc_html__( 'Notification e-mail', 'esp' ) . '</th><td>' . ( $mail ? esc_html__( 'Sent', 'esp' ) : esc_html__( 'Not sent (check the site mail settings)', 'esp' ) ) . '</td></tr>';
				echo '<tr><th>' . esc_html__( 'Page', 'esp' ) . '</th><td>' . esc_html( get_post_meta( $post->ID, '_esp_source', true ) ) . '</td></tr>';
				echo '</tbody></table>';
			},
			'esp_application',
			'normal',
			'high'
		);
	}
);

/**
 * Validate and store a submission.
 *
 * @param array $raw Unslashed $_POST.
 * @return array { ok: bool, errors: array field => message, message: string }
 */
function esp_apply_process( $raw ) {
	$i18n   = array(
		'required' => __( 'This field is required.', 'esp' ),
		'email'    => __( 'Please enter a valid email address.', 'esp' ),
		'consent'  => __( 'Please accept the privacy policy.', 'esp' ),
		'choice'   => __( 'Please choose an option from the list.', 'esp' ),
	);
	$errors = array();

	// Spam traps: hidden field must stay empty, form must take longer than 3 seconds.
	if ( ! empty( $raw['esp_website'] ) || ( isset( $raw['esp_t'] ) && ( time() - (int) $raw['esp_t'] ) < 3 ) ) {
		return array(
			'ok'      => false,
			'errors'  => array(),
			'message' => __( 'Your application could not be sent. Please try again.', 'esp' ),
		);
	}

	// Simple rate limit per visitor.
	$ip_key = 'esp_apply_' . md5( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x' );
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		return array(
			'ok'      => false,
			'errors'  => array(),
			'message' => __( 'Too many applications from this connection. Please try again later or write to us.', 'esp' ),
		);
	}

	$data = array(
		'name'       => sanitize_text_field( isset( $raw['name'] ) ? $raw['name'] : '' ),
		'email'      => sanitize_email( isset( $raw['email'] ) ? $raw['email'] : '' ),
		'register'   => sanitize_text_field( isset( $raw['register'] ) ? $raw['register'] : '' ),
		'specialty'  => sanitize_text_field( isset( $raw['specialty'] ) ? $raw['specialty'] : '' ),
		'location'   => sanitize_text_field( isset( $raw['location'] ) ? $raw['location'] : '' ),
		'setting'    => sanitize_text_field( isset( $raw['setting'] ) ? $raw['setting'] : '' ),
		'course'     => sanitize_title( isset( $raw['course'] ) ? $raw['course'] : '' ),
		'language'   => sanitize_text_field( isset( $raw['language'] ) ? $raw['language'] : '' ),
		'experience' => sanitize_textarea_field( isset( $raw['experience'] ) ? $raw['experience'] : '' ),
	);
	foreach ( array( 'name', 'register', 'specialty', 'location', 'setting', 'course', 'language' ) as $req ) {
		if ( '' === $data[ $req ] ) {
			$errors[ $req ] = $i18n['required'];
		}
	}
	if ( '' === $data['email'] ) {
		$errors['email'] = $i18n['required'];
	} elseif ( ! is_email( $data['email'] ) ) {
		$errors['email'] = $i18n['email'];
	}
	$courses = esp_apply_course_options();
	if ( $data['course'] && ! isset( $courses[ $data['course'] ] ) ) {
		$errors['course'] = $i18n['choice'];
	}
	if ( empty( $raw['consent'] ) ) {
		$errors['consent'] = $i18n['consent'];
	}
	foreach ( array( 'name', 'register', 'location' ) as $k ) {
		if ( mb_strlen( $data[ $k ] ) > 200 ) {
			$data[ $k ] = mb_substr( $data[ $k ], 0, 200 );
		}
	}
	$data['experience'] = mb_substr( $data['experience'], 0, 3000 );

	if ( $errors ) {
		return array(
			'ok'      => false,
			'errors'  => $errors,
			'message' => __( 'Please check the highlighted fields.', 'esp' ),
		);
	}

	$data['course_label'] = $courses[ $data['course'] ];
	$source               = isset( $raw['esp_source'] ) ? esc_url_raw( $raw['esp_source'] ) : '';

	$id = wp_insert_post(
		array(
			'post_type'   => 'esp_application',
			'post_status' => 'private',
			'post_title'  => $data['name'],
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return array(
			'ok'      => false,
			'errors'  => array(),
			'message' => __( 'Something went wrong. Please try again or email us.', 'esp' ),
		);
	}
	foreach ( $data as $k => $v ) {
		update_post_meta( $id, '_esp_' . $k, $v );
	}
	update_post_meta( $id, '_esp_source', $source );
	set_transient( $ip_key, $count + 1, 10 * MINUTE_IN_SECONDS );

	// Notify the school.
	$to = esp_opt( 'apply_recipient' );
	$to = is_email( $to ) ? $to : get_option( 'admin_email' );
	$lines = array();
	foreach ( esp_apply_labels() as $k => $label ) {
		$lines[] = $label . ': ' . ( 'course' === $k ? $data['course_label'] : $data[ $k ] );
	}
	$lines[] = '';
	$lines[] = __( 'View in the dashboard:', 'esp' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' );
	/* translators: %s: applicant name */
	$subject = sprintf( __( 'New course application: %s', 'esp' ), $data['name'] );
	$sent    = wp_mail( $to, $subject, implode( "\n", $lines ), array( 'Reply-To: ' . $data['name'] . ' <' . $data['email'] . '>' ) );
	update_post_meta( $id, '_esp_mail_sent', $sent ? 1 : 0 );

	// Confirmation to the applicant.
	/* translators: %s: site name */
	$csubject = sprintf( __( 'We have received your application — %s', 'esp' ), get_bloginfo( 'name' ) );
	$cbody    = sprintf(
		/* translators: 1: applicant name, 2: course */
		__( "Dear %1\$s,\n\nthank you for applying for: %2\$s.\nWe assess each application individually: we will check your registration and get back to you with the next steps.\n\nEuropean School of Prolotherapy", 'esp' ),
		$data['name'],
		$data['course_label']
	);
	wp_mail( $data['email'], $csubject, $cbody, array( 'Reply-To: ' . $to ) );

	do_action( 'esp_application_received', $id, $data );

	return array(
		'ok'      => true,
		'errors'  => array(),
		'message' => '',
	);
}

/*
 * AJAX handler.
 */
function esp_apply_ajax() {
	if ( ! check_ajax_referer( 'esp_apply', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page and try again.', 'esp' ) ), 403 );
	}
	$res = esp_apply_process( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( $res['ok'] ) {
		wp_send_json_success();
	}
	wp_send_json_error(
		array(
			'message' => $res['message'],
			'errors'  => $res['errors'],
		),
		422
	);
}
add_action( 'wp_ajax_esp_apply', 'esp_apply_ajax' );
add_action( 'wp_ajax_nopriv_esp_apply', 'esp_apply_ajax' );

/*
 * No-JS fallback: regular POST to admin-post.php, then back to the form.
 */
function esp_apply_post() {
	$back = isset( $_POST['esp_source'] ) ? esc_url_raw( wp_unslash( $_POST['esp_source'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	$back = remove_query_arg( array( 'applied', 'apply_error' ), $back );
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'esp_apply' ) ) {
		wp_safe_redirect( add_query_arg( 'apply_error', 'expired', $back ) . '#apply-form' );
		exit;
	}
	$res = esp_apply_process( wp_unslash( $_POST ) );
	wp_safe_redirect( add_query_arg( $res['ok'] ? 'applied' : 'apply_error', $res['ok'] ? '1' : 'invalid', $back ) . '#apply-form' );
	exit;
}
add_action( 'admin_post_esp_apply', 'esp_apply_post' );
add_action( 'admin_post_nopriv_esp_apply', 'esp_apply_post' );
