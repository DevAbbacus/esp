<?php
/**
 * Login / registration. Override: your-theme/course-platform/account.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

defined( 'ABSPATH' ) || exit;

$errors   = $vars['errors'];
$is_reg   = ( isset( $_POST['espcp_action'] ) && 'register' === $_POST['espcp_action'] ) || ( isset( $_GET['register'] ) && $vars['can_register'] ); // phpcs:ignore WordPress.Security.NonceVerification
$tick     = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="m5 12 5 5 9-10" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$eye      = '<button type="button" class="espcp-reveal" aria-label="' . esc_attr__( 'Show password', 'esp-course-platform' ) . '" data-label-show="' . esc_attr__( 'Show password', 'esp-course-platform' ) . '" data-label-hide="' . esc_attr__( 'Hide password', 'esp-course-platform' ) . '" hidden><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg></button>';
$posted   = static fn( $k ) => isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
$err      = static function ( $k ) use ( $errors ) {
	if ( ! empty( $errors[ $k ] ) ) {
		echo '<p class="espcp-field__error" id="espcp-err-' . esc_attr( $k ) . '">' . esc_html( $errors[ $k ] ) . '</p>';
	}
};
?>
<div class="espcp espcp-account espcp-wide">
	<div class="espcp-auth<?php echo $vars['can_register'] ? '' : ' espcp-auth--single'; ?>" data-mode="<?php echo $is_reg ? 'register' : 'login'; ?>">
		<aside class="espcp-auth__side">
			<p class="espcp-auth__eyebrow"><?php esc_html_e( 'Online video courses', 'esp-course-platform' ); ?></p>
			<h2 class="espcp-auth__title"><?php echo esc_html( $vars['intro'] ?: __( 'Log in to watch your courses', 'esp-course-platform' ) ); ?></h2>
			<ul class="espcp-auth__perks" role="list">
				<li><?php echo $tick; // phpcs:ignore ?><?php esc_html_e( 'Watch your lessons in HD on any device', 'esp-course-platform' ); ?></li>
				<li><?php echo $tick; // phpcs:ignore ?><?php esc_html_e( 'Pick up where you left off', 'esp-course-platform' ); ?></li>
				<li><?php echo $tick; // phpcs:ignore ?><?php esc_html_e( 'Download invoices from your account', 'esp-course-platform' ); ?></li>
			</ul>
		</aside>

		<div class="espcp-auth__main">
			<?php if ( $vars['can_register'] ) : ?>
				<div class="espcp-auth__switch" role="tablist" aria-label="<?php esc_attr_e( 'Account', 'esp-course-platform' ); ?>" hidden>
					<button type="button" role="tab" id="espcp-auth-tab-login" aria-controls="espcp-auth-login" aria-selected="<?php echo $is_reg ? 'false' : 'true'; ?>" data-mode="login"><?php esc_html_e( 'Log in', 'esp-course-platform' ); ?></button>
					<button type="button" role="tab" id="espcp-auth-tab-register" aria-controls="espcp-auth-register" aria-selected="<?php echo $is_reg ? 'true' : 'false'; ?>" data-mode="register"><?php esc_html_e( 'Create account', 'esp-course-platform' ); ?></button>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $errors['form'] ) ) : ?><div class="espcp-alert" role="alert"><?php echo esc_html( $errors['form'] ); ?></div><?php endif; ?>

			<form class="espcp-auth__form" id="espcp-auth-login" data-mode="login" method="post" novalidate role="tabpanel" aria-labelledby="espcp-auth-tab-login">
				<h3 class="espcp-auth__h"><?php esc_html_e( 'Welcome back', 'esp-course-platform' ); ?></h3>
				<p class="espcp-hint espcp-auth__sub"><?php esc_html_e( 'Log in with the email you used to buy your course.', 'esp-course-platform' ); ?></p>
				<input type="hidden" name="espcp_action" value="login">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( $vars['redirect'] ); ?>">
				<?php wp_nonce_field( 'espcp_login', '_espcp_nonce' ); ?>
				<p class="espcp-field">
					<label for="espcp-log"><?php esc_html_e( 'Email or username', 'esp-course-platform' ); ?></label>
					<input id="espcp-log" name="log" type="text" autocomplete="username" required value="<?php echo $is_reg ? '' : esc_attr( $posted( 'log' ) ); ?>">
				</p>
				<p class="espcp-field espcp-field--pw">
					<span class="espcp-field__row">
						<label for="espcp-pwd"><?php esc_html_e( 'Password', 'esp-course-platform' ); ?></label>
						<a class="espcp-link espcp-auth__forgot" href="<?php echo esc_url( $vars['lost_url'] ); ?>"><?php esc_html_e( 'Forgot password?', 'esp-course-platform' ); ?></a>
					</span>
					<span class="espcp-pw"><input id="espcp-pwd" name="pwd" type="password" autocomplete="current-password" required><?php echo $eye; // phpcs:ignore ?></span>
				</p>
				<p class="espcp-check"><label><input type="checkbox" name="rememberme" value="1"> <?php esc_html_e( 'Keep me logged in', 'esp-course-platform' ); ?></label></p>
				<button class="espcp-btn espcp-btn--block espcp-btn--navy" type="submit"><?php esc_html_e( 'Log in', 'esp-course-platform' ); ?></button>
				<?php if ( $vars['can_register'] ) : ?>
					<p class="espcp-auth__alt"><?php esc_html_e( 'New here?', 'esp-course-platform' ); ?> <a class="espcp-link" href="<?php echo esc_url( add_query_arg( 'register', '1' ) ); ?>" data-mode="register"><?php esc_html_e( 'Create an account', 'esp-course-platform' ); ?></a></p>
				<?php endif; ?>
			</form>

			<?php if ( $vars['can_register'] ) : ?>
			<form class="espcp-auth__form" id="espcp-auth-register" data-mode="register" method="post" novalidate role="tabpanel" aria-labelledby="espcp-auth-tab-register">
				<h3 class="espcp-auth__h"><?php esc_html_e( 'Create your account', 'esp-course-platform' ); ?></h3>
				<p class="espcp-hint espcp-auth__sub"><?php esc_html_e( 'It takes a minute. You will use it to watch your courses.', 'esp-course-platform' ); ?></p>
				<input type="hidden" name="espcp_action" value="register">
				<input type="hidden" name="redirect_to" value="<?php echo esc_url( $vars['redirect'] ); ?>">
				<?php wp_nonce_field( 'espcp_register', '_espcp_nonce' ); ?>
				<p class="espcp-field">
					<label for="espcp-name"><?php esc_html_e( 'Full name', 'esp-course-platform' ); ?></label>
					<input id="espcp-name" name="full_name" type="text" autocomplete="name" required value="<?php echo esc_attr( $posted( 'full_name' ) ); ?>" <?php echo ! empty( $errors['name'] ) ? 'aria-invalid="true" aria-describedby="espcp-err-name"' : ''; ?>>
					<?php $err( 'name' ); ?>
				</p>
				<p class="espcp-field">
					<label for="espcp-email"><?php esc_html_e( 'Email', 'esp-course-platform' ); ?></label>
					<input id="espcp-email" name="email" type="email" autocomplete="email" required value="<?php echo esc_attr( $posted( 'email' ) ); ?>" <?php echo ! empty( $errors['email'] ) ? 'aria-invalid="true" aria-describedby="espcp-err-email"' : ''; ?>>
					<?php $err( 'email' ); ?>
				</p>
				<p class="espcp-field espcp-field--pw">
					<label for="espcp-pass"><?php esc_html_e( 'Password', 'esp-course-platform' ); ?></label>
					<span class="espcp-pw"><input id="espcp-pass" name="password" type="password" autocomplete="new-password" minlength="10" required aria-describedby="espcp-pass-hint<?php echo ! empty( $errors['password'] ) ? ' espcp-err-password' : ''; ?>" <?php echo ! empty( $errors['password'] ) ? 'aria-invalid="true"' : ''; ?>><?php echo $eye; // phpcs:ignore ?></span>
					<span class="espcp-hint espcp-field__hint" id="espcp-pass-hint"><?php esc_html_e( 'At least 10 characters.', 'esp-course-platform' ); ?></span>
					<?php $err( 'password' ); ?>
				</p>
				<p class="espcp-check">
					<label><input type="checkbox" name="terms" value="1" required>
					<?php
					$privacy = get_privacy_policy_url();
					if ( $privacy ) {
						/* translators: %s: privacy policy link. */
						printf( esc_html__( 'I accept the terms and the %s.', 'esp-course-platform' ), '<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'esp-course-platform' ) . '</a>' );
					} else {
						esc_html_e( 'I accept the terms and the privacy policy.', 'esp-course-platform' );
					}
					?>
					</label>
					<?php $err( 'terms' ); ?>
				</p>
				<button class="espcp-btn espcp-btn--block" type="submit"><?php esc_html_e( 'Create account', 'esp-course-platform' ); ?></button>
				<p class="espcp-auth__alt"><?php esc_html_e( 'Already have an account?', 'esp-course-platform' ); ?> <a class="espcp-link" href="<?php echo esc_url( remove_query_arg( 'register' ) ); ?>" data-mode="login"><?php esc_html_e( 'Log in', 'esp-course-platform' ); ?></a></p>
			</form>
			<?php endif; ?>
		</div>
	</div>
</div>
