<?php
/**
 * Doctor accounts: log in and registration handlers for the Account block.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

// Move the My Account icon out of the primary nav into .esp-header__actions (between course date chip and Apply button).
add_filter( 'espcp_header_account_icon', '__return_false' );

/**
 * Render the My Account icon / dropdown for .esp-header__actions.
 */
function esp_header_account_html() {
	if ( ! class_exists( '\\ESP\\CoursePlatform\\Frontend\\Pages' ) ) {
		return '';
	}
	$dash = \ESP\CoursePlatform\Frontend\Pages::url( 'dashboard' );
	$here = is_page() && \ESP\CoursePlatform\Frontend\Pages::id( 'dashboard' ) === get_queried_object_id();
	$icon = '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

	$css = '<style>'
		. '.esp-header__actions .espcp-nav-user{position:relative;display:inline-flex;align-items:center}'
		. '.esp-header__actions .espcp-nav-user__btn{display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;padding:0;border-radius:50%;background:var(--esp-chip,#e7eef9);color:var(--esp-navy,#113275);transition:background .2s ease,color .2s ease,box-shadow .2s ease}'
		. '.esp-header__actions .espcp-nav-user__btn:hover,.esp-header__actions .espcp-nav-user.current-menu-item .espcp-nav-user__btn{background:var(--esp-navy,#113275);color:#fff;box-shadow:0 6px 16px rgba(17,50,117,.22)}'
		. '.esp-header__actions .espcp-nav-user .sub-menu{position:absolute;right:0;top:calc(100% + 10px);min-width:236px;margin:0;padding:8px;list-style:none;background:#fff;border:1px solid #dde4ef;border-radius:14px;box-shadow:0 18px 40px rgba(10,31,77,.15);opacity:0;visibility:hidden;transform:translateY(6px);transition:opacity .18s ease,transform .18s ease,visibility .18s ease;z-index:50}'
		. '.esp-header__actions .espcp-nav-user:hover .sub-menu,.esp-header__actions .espcp-nav-user:focus-within .sub-menu{opacity:1;visibility:visible;transform:none}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li.espcp-nav-user__who{display:flex;align-items:center;gap:10px;padding:8px 10px 10px;margin-bottom:6px;border-bottom:1px solid #eef2f7}'
		. '.esp-header__actions .espcp-nav-user__avatar{flex:none;display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:50%;background:var(--esp-navy,#113275);color:#fff;font-weight:700;font-size:13px;letter-spacing:.03em}'
		. '.esp-header__actions .espcp-nav-user__meta{min-width:0;display:flex;flex-direction:column;line-height:1.25}'
		. '.esp-header__actions .espcp-nav-user__name{font-weight:700;font-size:14px;color:var(--esp-ink,#0a1f4d);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
		. '.esp-header__actions .espcp-nav-user__email{font-size:12px;color:var(--esp-text,#52607a);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li a{display:flex;align-items:center;gap:10px;padding:9px 10px;border-radius:9px;font-size:14px;font-weight:500;color:var(--esp-ink,#0a1f4d);text-decoration:none;transition:background .15s ease,color .15s ease}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li a svg{width:17px;height:17px;flex:none;color:var(--esp-navy,#113275);opacity:.85}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li a:hover,.esp-header__actions .espcp-nav-user .sub-menu li a:focus-visible{background:var(--esp-tint,#f4f7fb);color:var(--esp-navy,#113275)}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li a:hover svg{opacity:1}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li.espcp-nav-user__sep{margin-top:6px;padding-top:6px;border-top:1px solid #eef2f7}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li.espcp-nav-user__logout a{color:#b42318}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li.espcp-nav-user__logout a svg{color:#b42318}'
		. '.esp-header__actions .espcp-nav-user .sub-menu li.espcp-nav-user__logout a:hover{background:#fef3f2;color:#b42318}'
		. '</style>';

	if ( ! is_user_logged_in() ) {
		return $css . '<div class="espcp-nav-user espcp-nav-user--guest' . ( $here ? ' current-menu-item' : '' ) . '">'
			. '<a href="' . esc_url( $dash ) . '" class="espcp-nav-user__btn" aria-label="' . esc_attr__( 'Log in', 'esp' ) . '" title="' . esc_attr__( 'Log in', 'esp' ) . '">' . $icon . '</a></div>';
	}

	$user     = wp_get_current_user();
	$initials = '';
	foreach ( preg_split( '/\s+/', trim( (string) $user->display_name ) ) as $part ) {
		if ( '' !== $part ) {
			$initials .= strtoupper( substr( $part, 0, 1 ) );
		}
		if ( strlen( $initials ) >= 2 ) {
			break;
		}
	}
	if ( '' === $initials ) {
		$initials = 'U';
	}

	$icons = array(
		'courses'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><polygon points="10 9 15 12 10 15 10 9" fill="currentColor" stroke="none"/></svg>',
		'orders'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 12H7L6 7z"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/></svg>',
		'invoices' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><polyline points="14 3 14 8 19 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/></svg>',
		'profile'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20c0-3.9 3.1-6.5 7-6.5s7 2.6 7 6.5"/></svg>',
		'admin'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12l1.7 1.7 3.5-3.7"/></svg>',
		'logout'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
	);

	$links = array(
		array( $dash . '#courses', __( 'My courses', 'esp' ), 'courses', '' ),
		array( $dash . '#orders', __( 'Orders', 'esp' ), 'orders', '' ),
		array( $dash . '#invoices', __( 'Invoices', 'esp' ), 'invoices', '' ),
		array( $dash . '#profile', __( 'Profile', 'esp' ), 'profile', '' ),
	);
	if ( current_user_can( 'cp_manage_courses' ) ) {
		$links[] = array( admin_url( 'admin.php?page=espcp' ), __( 'Course admin', 'esp' ), 'admin', 'espcp-nav-user__sep' );
	}
	$links[] = array( wp_logout_url( home_url( '/' ) ), __( 'Log out', 'esp' ), 'logout', 'espcp-nav-user__sep espcp-nav-user__logout' );

	$sub = '<li class="espcp-nav-user__who" aria-hidden="true">'
		. '<span class="espcp-nav-user__avatar">' . esc_html( $initials ) . '</span>'
		. '<span class="espcp-nav-user__meta">'
		. '<span class="espcp-nav-user__name">' . esc_html( $user->display_name ) . '</span>'
		. '<span class="espcp-nav-user__email">' . esc_html( $user->user_email ) . '</span>'
		. '</span></li>';
	foreach ( $links as $l ) {
		$li_cls = $l[3] ? ' class="' . esc_attr( $l[3] ) . '"' : '';
		$sub   .= '<li' . $li_cls . '><a href="' . esc_url( $l[0] ) . '">' . $icons[ $l[2] ] . '<span>' . esc_html( $l[1] ) . '</span></a></li>';
	}

	return $css . '<div class="espcp-nav-user' . ( $here ? ' current-menu-item' : '' ) . '">'
		. '<a href="' . esc_url( $dash ) . '" class="espcp-nav-user__btn" aria-label="' . esc_attr__( 'My account', 'esp' ) . '" title="' . esc_attr__( 'My account', 'esp' ) . '">' . $icon . '</a>'
		. '<ul class="sub-menu">' . $sub . '</ul></div>';
}

/**
 * Whether doctors can create an account from the site.
 * On by default; turn off with add_filter( 'esp_allow_registration', '__return_false' ).
 */
function esp_registration_open() {
	return (bool) apply_filters( 'esp_allow_registration', true );
}

/**
 * Status messages: code => array( form, type, text ).
 */
function esp_account_messages() {
	return array(
		'login_failed' => array( 'login', 'error', __( 'The email or password is not correct.', 'esp' ) ),
		'login_empty'  => array( 'login', 'error', __( 'Please enter your email and password.', 'esp' ) ),
		'expired'      => array( 'login', 'error', __( 'The form has expired. Please try again.', 'esp' ) ),
		'reg_fields'   => array( 'register', 'error', __( 'Please fill in every field. The password needs at least 8 characters.', 'esp' ) ),
		'reg_email'    => array( 'register', 'error', __( 'Please enter a valid email address.', 'esp' ) ),
		'reg_exists'   => array( 'register', 'error', __( 'An account with this email already exists. Please log in or reset your password.', 'esp' ) ),
		'reg_closed'   => array( 'register', 'error', __( 'Registration is currently closed. Please contact us.', 'esp' ) ),
		'reg_failed'   => array( 'register', 'error', __( 'We could not create your account. Please try again or contact us.', 'esp' ) ),
		'registered'   => array( 'register', 'ok', __( 'Your account has been created and you are now logged in.', 'esp' ) ),
		'logged_in'    => array( 'login', 'ok', __( 'You are now logged in.', 'esp' ) ),
	);
}

/**
 * Redirect back to the form with a status code.
 */
function esp_account_back( $code ) {
	$back = isset( $_POST['back'] ) ? esc_url_raw( wp_unslash( $_POST['back'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$back = wp_validate_redirect( $back, home_url( '/' ) );
	wp_safe_redirect( add_query_arg( 'esp_auth', $code, remove_query_arg( 'esp_auth', $back ) ) . '#account' );
	exit;
}

/**
 * Where to go after a successful log in / registration.
 */
function esp_account_target( $code ) {
	$to = isset( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$to = wp_validate_redirect( $to, home_url( '/' ) );
	wp_safe_redirect( add_query_arg( 'esp_auth', $code, remove_query_arg( 'esp_auth', $to ) ) . '#account' );
	exit;
}

/**
 * Log in.
 */
function esp_handle_login() {
	if ( ! isset( $_POST['_esp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_esp_nonce'] ) ), 'esp_login' ) ) {
		esp_account_back( 'expired' );
	}
	if ( is_user_logged_in() ) {
		esp_account_target( 'logged_in' );
	}
	$login = isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '';
	$pwd   = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( '' === $login || '' === $pwd ) {
		esp_account_back( 'login_empty' );
	}
	if ( is_email( $login ) ) {
		$u = get_user_by( 'email', $login );
		if ( $u ) {
			$login = $u->user_login;
		}
	}
	$user = wp_signon(
		array(
			'user_login'    => $login,
			'user_password' => $pwd,
			'remember'      => true,
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		esp_account_back( 'login_failed' );
	}
	esp_account_target( 'logged_in' );
}
add_action( 'admin_post_nopriv_esp_login', 'esp_handle_login' );
add_action( 'admin_post_esp_login', 'esp_handle_login' );

/**
 * Create an account.
 */
function esp_handle_register() {
	if ( ! isset( $_POST['_esp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_esp_nonce'] ) ), 'esp_register' ) ) {
		esp_account_back( 'expired' );
	}
	if ( ! esp_registration_open() ) {
		esp_account_back( 'reg_closed' );
	}
	if ( is_user_logged_in() ) {
		esp_account_target( 'logged_in' );
	}
	if ( ! empty( $_POST['website'] ) ) { // Honeypot filled in: most likely a bot.
		esp_account_back( 'reg_failed' );
	}
	$name     = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$register = isset( $_POST['register'] ) ? sanitize_text_field( wp_unslash( $_POST['register'] ) ) : '';
	$pwd      = isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( '' === $name || '' === $register || strlen( $pwd ) < 8 ) {
		esp_account_back( 'reg_fields' );
	}
	if ( ! is_email( $email ) ) {
		esp_account_back( 'reg_email' );
	}
	if ( email_exists( $email ) ) {
		esp_account_back( 'reg_exists' );
	}

	$base  = sanitize_user( current( explode( '@', $email ) ), true );
	$base  = $base ? $base : 'doctor';
	$login = $base;
	$i     = 2;
	while ( username_exists( $login ) ) {
		$login = $base . $i;
		++$i;
	}
	$parts = preg_split( '/\s+/', trim( preg_replace( '/^(dr|prof)\.?\s+/i', '', $name ) ), 2 );
	$id    = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_email'   => $email,
			'user_pass'    => $pwd,
			'display_name' => $name,
			'first_name'   => isset( $parts[0] ) ? $parts[0] : '',
			'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
			'role'         => get_option( 'default_role', 'subscriber' ),
		)
	);
	if ( is_wp_error( $id ) ) {
		esp_account_back( 'reg_failed' );
	}
	update_user_meta( $id, 'esp_register_number', $register );
	wp_new_user_notification( $id, null, 'admin' );

	wp_set_current_user( $id );
	wp_set_auth_cookie( $id, true, is_ssl() );
	esp_account_target( 'registered' );
}
add_action( 'admin_post_nopriv_esp_register', 'esp_handle_register' );
add_action( 'admin_post_esp_register', 'esp_handle_register' );

/**
 * Show the register number on the user profile screen.
 */
function esp_user_register_field( $user ) {
	?>
	<h2><?php esc_html_e( 'ESP', 'esp' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="esp_register_number"><?php esc_html_e( 'Medical council / register number and country', 'esp' ); ?></label></th>
			<td><input type="text" class="regular-text" id="esp_register_number" name="esp_register_number" value="<?php echo esc_attr( get_user_meta( $user->ID, 'esp_register_number', true ) ); ?>"></td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'esp_user_register_field' );
add_action( 'edit_user_profile', 'esp_user_register_field' );

/**
 * Save the register number from the profile screen.
 */
function esp_user_register_save( $user_id ) {
	if ( ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['esp_register_number'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	check_admin_referer( 'update-user_' . $user_id );
	update_user_meta( $user_id, 'esp_register_number', sanitize_text_field( wp_unslash( $_POST['esp_register_number'] ) ) );
}
add_action( 'personal_options_update', 'esp_user_register_save' );
add_action( 'edit_user_profile_update', 'esp_user_register_save' );
