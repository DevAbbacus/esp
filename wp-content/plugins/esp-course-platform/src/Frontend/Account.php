<?php
/**
 * Customer login, registration and profile forms (native WordPress accounts).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Frontend;

use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\RateLimit;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Forms post to the current page; handled on template_redirect with nonces.
 */
final class Account {

	/** @var array<string,string> Field errors for re-rendering. */
	public static array $errors = array();
	public static string $notice = '';

	public static function init(): void {
		add_action( 'template_redirect', array( self::class, 'handle' ), 5 );
		add_action( 'admin_init', array( self::class, 'block_admin' ) );
		add_filter( 'show_admin_bar', array( self::class, 'admin_bar' ) );
		add_filter( 'login_redirect', array( self::class, 'login_redirect' ), 10, 3 );
	}

	public static function is_customer_only( ?\WP_User $u = null ): bool {
		$u = $u ?? wp_get_current_user();
		return $u->exists() && ! $u->has_cap( 'edit_posts' ) && ! $u->has_cap( 'cp_manage_courses' ) && ! $u->has_cap( 'cp_view_finance' );
	}

	/** Customers have no admin access. */
	public static function block_admin(): void {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( self::is_customer_only() && in_array( 'cp_customer', (array) wp_get_current_user()->roles, true ) ) {
			wp_safe_redirect( Pages::url( 'dashboard' ) );
			exit;
		}
	}

	public static function admin_bar( bool $show ): bool {
		return self::is_customer_only() ? false : $show;
	}

	public static function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof \WP_User && self::is_customer_only( $user ) && ( ! $requested || str_contains( (string) $requested, 'wp-admin' ) ) ) {
			return Pages::url( 'dashboard' );
		}
		return $to;
	}

	public static function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['espcp_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		$action = sanitize_key( wp_unslash( $_POST['espcp_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! isset( $_POST['_espcp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_espcp_nonce'] ) ), 'espcp_' . $action ) ) {
			self::$errors['form'] = __( 'Your session expired. Please try again.', 'esp-course-platform' );
			return;
		}
		$redirect = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), Pages::url( 'dashboard' ) ) : Pages::url( 'dashboard' );
		switch ( $action ) {
			case 'login':
				self::login( $redirect );
				break;
			case 'register':
				self::register( $redirect );
				break;
			case 'profile':
				self::profile();
				break;
		}
	}

	private static function login( string $redirect ): void {
		if ( ! RateLimit::hit( 'login:' . RateLimit::client(), 10, 600 ) ) {
			self::$errors['form'] = __( 'Too many attempts. Please wait a few minutes.', 'esp-course-platform' );
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle().
		$user = wp_signon(
			array(
				'user_login'    => isset( $_POST['log'] ) ? sanitize_text_field( wp_unslash( $_POST['log'] ) ) : '',
				'user_password' => isset( $_POST['pwd'] ) ? (string) wp_unslash( $_POST['pwd'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'remember'      => ! empty( $_POST['rememberme'] ),
			),
			is_ssl()
		);
		// phpcs:enable
		if ( is_wp_error( $user ) ) {
			self::$errors['form'] = __( 'The email/username or password is incorrect.', 'esp-course-platform' );
			return;
		}
		wp_safe_redirect( $redirect );
		exit;
	}

	private static function register( string $redirect ): void {
		if ( ! Settings::get( 'general.allow_registration' ) ) {
			self::$errors['form'] = __( 'Registration is closed.', 'esp-course-platform' );
			return;
		}
		if ( ! RateLimit::hit( 'register:' . RateLimit::client(), 5, 3600 ) ) {
			self::$errors['form'] = __( 'Too many attempts. Please try again later.', 'esp-course-platform' );
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle().
		// Not "name": WordPress reads that POST field as a post slug and answers 404.
		$name  = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$pass  = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$terms = ! empty( $_POST['terms'] );
		// phpcs:enable
		if ( '' === $name ) {
			self::$errors['name'] = __( 'Please enter your name.', 'esp-course-platform' );
		}
		if ( ! is_email( $email ) ) {
			self::$errors['email'] = __( 'Please enter a valid email address.', 'esp-course-platform' );
		} elseif ( email_exists( $email ) ) {
			self::$errors['email'] = __( 'An account with this email already exists. Please log in.', 'esp-course-platform' );
		}
		if ( strlen( $pass ) < 10 ) {
			self::$errors['password'] = __( 'Use at least 10 characters.', 'esp-course-platform' );
		}
		if ( ! $terms ) {
			self::$errors['terms'] = __( 'Please accept the terms and privacy policy.', 'esp-course-platform' );
		}
		if ( self::$errors ) {
			return;
		}
		$login = sanitize_user( strtolower( strtok( $email, '@' ) ), true ) ?: 'customer';
		$base  = $login;
		$i     = 1;
		while ( username_exists( $login ) ) {
			$login = $base . ++$i;
		}
		$uid = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $pass,
				'display_name' => $name,
				'first_name'   => $name,
				'role'         => 'cp_customer',
			)
		);
		if ( is_wp_error( $uid ) ) {
			self::$errors['form'] = $uid->get_error_message();
			return;
		}
		update_user_meta( $uid, 'espcp_billing', array( 'name' => $name, 'email' => $email ) );
		\ESP\CoursePlatform\Support\I18n::save_user_lang( (int) $uid );
		wp_set_current_user( $uid );
		wp_set_auth_cookie( $uid, false, is_ssl() );
		do_action( 'espcp_customer_registered', $uid );
		wp_safe_redirect( $redirect );
		exit;
	}

	private static function profile(): void {
		$uid = get_current_user_id();
		if ( ! $uid ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle().
		$input = isset( $_POST['billing'] ) && is_array( $_POST['billing'] ) ? wp_unslash( $_POST['billing'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$b     = array();
		foreach ( Orders::BILLING_FIELDS as $f ) {
			$b[ $f ] = isset( $input[ $f ] ) ? substr( sanitize_text_field( (string) $input[ $f ] ), 0, 190 ) : '';
		}
		$b['country'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $b['country'] ), 0, 2 ) );
		$b['email']   = is_email( $b['email'] ) ? $b['email'] : wp_get_current_user()->user_email;
		update_user_meta( $uid, 'espcp_billing', $b );
		if ( '' !== $b['name'] ) {
			wp_update_user( array( 'ID' => $uid, 'display_name' => $b['name'] ) );
		}
		self::$notice = __( 'Your details were saved.', 'esp-course-platform' );
	}

	/**
	 * Saved billing details for the current user.
	 *
	 * @return array<string,string>
	 */
	public static function billing( int $uid ): array {
		$b = get_user_meta( $uid, 'espcp_billing', true );
		$b = is_array( $b ) ? $b : array();
		$u = get_userdata( $uid );
		$b += array_fill_keys( Orders::BILLING_FIELDS, '' );
		if ( '' === $b['email'] && $u ) {
			$b['email'] = $u->user_email;
		}
		if ( '' === $b['name'] && $u ) {
			$b['name'] = $u->display_name;
		}
		return $b;
	}
}
