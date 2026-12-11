<?php
/**
 * Account panels (log in / create account).
 *
 * @package ESP
 * @var array $block
 */

$f      = esp_block_fields( $block );
$here   = get_permalink() ? get_permalink() : home_url( '/' );
$after  = esp_link( $f['redirect'] );
$to     = $after ? esp_url( $after['url'] ) : $here;
$status = isset( $_GET['esp_auth'] ) ? sanitize_key( wp_unslash( $_GET['esp_auth'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
$msgs   = esp_account_messages();
$msg    = isset( $msgs[ $status ] ) ? $msgs[ $status ] : null;
$form   = $msg ? $msg[0] : '';
$uid    = 'esp-acc-' . substr( md5( isset( $block['id'] ) ? $block['id'] : wp_rand() ), 0, 6 );
$terms  = (string) $f['terms'];
$terms  = str_replace(
	array( '{terms}', '{privacy}' ),
	array(
		'<a href="' . esc_url( home_url( '/terms-and-conditions/' ) ) . '">' . esc_html__( 'terms and conditions', 'esp' ) . '</a>',
		'<a href="' . esc_url( get_privacy_policy_url() ? get_privacy_policy_url() : home_url( '/privacy-policy/' ) ) . '">' . esc_html__( 'privacy policy', 'esp' ) . '</a>',
	),
	esc_html( $terms )
);
$post   = esc_url( admin_url( 'admin-post.php' ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-acc esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php if ( is_user_logged_in() ) : ?>
			<?php $u = wp_get_current_user(); ?>
			<div class="esp-acc__panel esp-acc__panel--in">
				<h2 class="esp-acc__title"><?php echo esc_html( sprintf( /* translators: %s: name */ __( 'Welcome, %s', 'esp' ), $u->display_name ) ); ?></h2>
				<?php if ( $msg && 'ok' === $msg[1] ) : ?>
					<p class="esp-acc__notice is-ok" role="status"><?php echo esc_html( $msg[2] ); ?></p>
				<?php endif; ?>
				<p class="esp-acc__text"><?php esc_html_e( 'You are logged in. Your courses are available in your account.', 'esp' ); ?></p>
				<div class="esp-acc__actions">
					<?php if ( $after ) : ?>
						<?php echo esp_button( $after, array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
					<?php endif; ?>
					<a class="esp-btn esp-btn--outline" href="<?php echo esc_url( wp_logout_url( $here ) ); ?>"><span><?php esc_html_e( 'Log out', 'esp' ); ?></span></a>
				</div>
			</div>
		<?php else : ?>
			<div class="esp-acc__grid">
				<form class="esp-acc__panel esp-form" method="post" action="<?php echo $post; // phpcs:ignore ?>" data-esp-validate novalidate>
					<h2 class="esp-acc__title"><?php esp_t( $f['login_title'] ? $f['login_title'] : __( 'Log in', 'esp' ) ); ?></h2>
					<?php if ( $f['login_text'] ) : ?>
						<p class="esp-acc__text"><?php esp_t( $f['login_text'] ); ?></p>
					<?php endif; ?>
					<?php if ( 'login' === $form ) : ?>
						<p class="esp-acc__notice is-<?php echo esc_attr( $msg[1] ); ?>" role="alert"><?php echo esc_html( $msg[2] ); ?></p>
					<?php endif; ?>
					<input type="hidden" name="action" value="esp_login">
					<input type="hidden" name="redirect_to" value="<?php echo esc_url( $to ); ?>">
					<input type="hidden" name="back" value="<?php echo esc_url( $here ); ?>">
					<?php wp_nonce_field( 'esp_login', '_esp_nonce' ); ?>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-le"><?php esc_html_e( 'Email', 'esp' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $uid ); ?>-le" name="log" autocomplete="username" placeholder="name@clinic.com" required>
					</div>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-lp"><?php esc_html_e( 'Password', 'esp' ); ?></label>
						<input type="password" id="<?php echo esc_attr( $uid ); ?>-lp" name="pwd" autocomplete="current-password" placeholder="••••••••" required>
					</div>
					<button type="submit" class="esp-btn esp-btn--primary esp-btn--block"><span><?php esc_html_e( 'Log in', 'esp' ); ?></span><?php echo esp_icon( 'arrow-white' ); // phpcs:ignore ?></button>
					<p class="esp-acc__small"><?php esc_html_e( 'Forgotten your password?', 'esp' ); ?> <a href="<?php echo esc_url( wp_lostpassword_url( $here ) ); ?>"><?php esc_html_e( 'Reset it', 'esp' ); ?></a></p>
				</form>

				<form class="esp-acc__panel esp-form" method="post" action="<?php echo $post; // phpcs:ignore ?>" data-esp-validate novalidate>
					<h2 class="esp-acc__title"><?php esp_t( $f['register_title'] ? $f['register_title'] : __( 'Create your account', 'esp' ) ); ?></h2>
					<?php if ( $f['register_text'] ) : ?>
						<p class="esp-acc__text"><?php esp_t( $f['register_text'] ); ?></p>
					<?php endif; ?>
					<?php if ( 'register' === $form ) : ?>
						<p class="esp-acc__notice is-<?php echo esc_attr( $msg[1] ); ?>" role="alert"><?php echo esc_html( $msg[2] ); ?></p>
					<?php endif; ?>
					<?php if ( ! esp_registration_open() ) : ?>
						<p class="esp-acc__notice is-error"><?php esc_html_e( 'Registration is currently closed. Please contact us.', 'esp' ); ?></p>
					<?php else : ?>
						<input type="hidden" name="action" value="esp_register">
						<input type="hidden" name="redirect_to" value="<?php echo esc_url( $to ); ?>">
						<input type="hidden" name="back" value="<?php echo esc_url( $here ); ?>">
						<?php wp_nonce_field( 'esp_register', '_esp_nonce' ); ?>
						<div class="esp-form__hp" aria-hidden="true"><label for="<?php echo esc_attr( $uid ); ?>-hp">Website</label><input type="text" id="<?php echo esc_attr( $uid ); ?>-hp" name="website" tabindex="-1" autocomplete="off"></div>
						<div class="esp-form__field">
							<label for="<?php echo esc_attr( $uid ); ?>-rn"><?php esc_html_e( 'Full name', 'esp' ); ?></label>
							<input type="text" id="<?php echo esc_attr( $uid ); ?>-rn" name="full_name" autocomplete="name" placeholder="Dr First Last" required>
						</div>
						<div class="esp-form__field">
							<label for="<?php echo esc_attr( $uid ); ?>-re"><?php esc_html_e( 'Email', 'esp' ); ?></label>
							<input type="email" id="<?php echo esc_attr( $uid ); ?>-re" name="email" autocomplete="email" placeholder="name@clinic.com" required>
						</div>
						<div class="esp-form__field">
							<label for="<?php echo esc_attr( $uid ); ?>-rr"><?php esc_html_e( 'Medical council / register number and country', 'esp' ); ?></label>
							<input type="text" id="<?php echo esc_attr( $uid ); ?>-rr" name="register" placeholder="<?php esc_attr_e( 'e.g. 12345 · Italy', 'esp' ); ?>" required>
						</div>
						<div class="esp-form__field">
							<label for="<?php echo esc_attr( $uid ); ?>-rp"><?php esc_html_e( 'Password', 'esp' ); ?></label>
							<input type="password" id="<?php echo esc_attr( $uid ); ?>-rp" name="pwd" autocomplete="new-password" placeholder="<?php esc_attr_e( 'At least 8 characters', 'esp' ); ?>" minlength="8" required>
						</div>
						<button type="submit" class="esp-btn esp-btn--primary esp-btn--block"><span><?php esc_html_e( 'Create account', 'esp' ); ?></span><?php echo esp_icon( 'arrow-white' ); // phpcs:ignore ?></button>
						<?php if ( $terms ) : ?>
							<p class="esp-acc__small"><?php echo wp_kses_post( $terms ); ?></p>
						<?php endif; ?>
					<?php endif; ?>
				</form>
			</div>
		<?php endif; ?>
	</div>
</section>
