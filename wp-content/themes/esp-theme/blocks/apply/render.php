<?php
/**
 * Application section + form.
 *
 * @package ESP
 * @var array $block
 */

$f       = esp_block_fields( $block );
$d       = esp_apply_defaults();
$form    = wp_parse_args( array_filter( (array) $f['form'] ), array() );
$steps   = array_values( array_filter( (array) $f['steps'] ) );
$refer   = (array) $f['refer'];
$specs   = esp_lines( isset( $form['specialties'] ) ? $form['specialties'] : '', $d['specialties'] );
$sets    = esp_lines( isset( $form['settings'] ) ? $form['settings'] : '', $d['settings'] );
$langs   = esp_lines( isset( $form['languages'] ) ? $form['languages'] : '', $d['languages'] );
$courses = esp_apply_course_options();
$pre     = esp_apply_preselect();
$phone   = esp_opt( 'phone' );
$email   = esp_opt( 'email' );
$uid     = 'esp-apply-' . substr( md5( isset( $block['id'] ) ? $block['id'] : 'apply' ), 0, 5 );
$is_prev = ! empty( $is_preview );

// Contact Form 7 form (ID or shortcode in the block, else the seeded form).
$cf7_id = 0;
if ( function_exists( 'esp_cf7_active' ) && esp_cf7_active() ) {
	$cf7_raw = isset( $form['cf7'] ) ? trim( (string) $form['cf7'] ) : '';
	if ( preg_match( '/\bid\s*=\s*["\']?([0-9a-f]+)/i', $cf7_raw, $m ) || preg_match( '/^([0-9a-f]+)$/i', $cf7_raw, $m ) ) {
		$cf7_post = ctype_digit( $m[1] ) ? (int) $m[1] : ( function_exists( 'wpcf7_get_contact_form_by_hash' ) && wpcf7_get_contact_form_by_hash( $m[1] ) ? wpcf7_get_contact_form_by_hash( $m[1] )->id() : 0 );
		$cf7_id   = 'wpcf7_contact_form' === get_post_type( $cf7_post ) ? (int) $cf7_post : 0;
	}
	if ( ! $cf7_id ) {
		$cf7_id = esp_cf7_form_id() ? esp_cf7_form_id() : esp_cf7_setup();
	}
}

// Result of a no-JS submission.
$applied   = isset( $_GET['applied'] ); // phpcs:ignore WordPress.Security.NonceVerification
$app_error = isset( $_GET['apply_error'] ) ? sanitize_key( $_GET['apply_error'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

$consent = isset( $form['consent'] ) ? $form['consent'] : __( 'I consent to the processing of my personal data (required)', 'esp' );
$privacy = get_privacy_policy_url();
$consent = str_replace( '{privacy}', $privacy ? '<a href="' . esc_url( $privacy ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'esp' ) . '</a>' : esc_html__( 'privacy policy', 'esp' ), esp_kses( $consent ) );
$success = isset( $form['success'] ) ? $form['success'] : __( 'Thank you. We have received your application and will contact you by e-mail after checking your registration.', 'esp' );

/**
 * Print a <select>.
 */
$esp_select = function ( $name, $id, $options, $placeholder, $selected = '' ) {
	echo '<span class="esp-form__select">';
	echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" required aria-required="true">';
	echo '<option value="">' . esc_html( $placeholder ) . '</option>';
	foreach ( $options as $value => $label ) {
		$value = is_int( $value ) ? $label : $value;
		echo '<option value="' . esc_attr( $value ) . '"' . selected( $selected, $value, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select>';
	echo esp_icon( 'chev' ); // phpcs:ignore
	echo '</span>';
};
?>
<section<?php echo esp_section_attrs( $block, 'esp-apply esp-dark', $f ); // phpcs:ignore ?>>
	<?php if ( $f['background'] ) : ?>
		<div class="esp-apply__bg" aria-hidden="true"><?php echo esp_img( $f['background'], array( 'alt' => '' ), 'full' ); // phpcs:ignore ?></div>
	<?php endif; ?>
	<div class="esp-container esp-apply__grid">
		<div class="esp-apply__info">
			<?php echo esp_eyebrow( $f['eyebrow'], 'is-light' ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-apply__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-apply__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>

			<?php if ( $steps ) : ?>
				<ol class="esp-apply__steps">
					<?php foreach ( $steps as $i => $s ) : ?>
						<li class="esp-apply__step<?php echo 0 === $i ? ' is-first' : ''; ?>">
							<span class="esp-apply__step-icon"><?php echo esp_icon( $s['icon'] ); // phpcs:ignore ?></span>
							<span class="esp-apply__step-body">
								<strong class="esp-apply__step-title"><?php esp_t( $s['title'] ); ?></strong>
								<span class="esp-apply__step-text"><?php esp_t( $s['text'] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>

			<?php $esp_rl = esp_link( isset( $refer['link'] ) ? $refer['link'] : null ); ?>
			<?php if ( ! empty( $refer['text'] ) || $esp_rl ) : ?>
				<div class="esp-apply__refer">
					<?php echo esp_icon( 'heart' ); // phpcs:ignore ?>
					<p>
						<?php esp_t( $refer['text'] ); ?>
						<?php if ( $esp_rl ) : ?>
							<a<?php echo esp_link_attrs( $esp_rl ); // phpcs:ignore ?>><?php esp_t( $esp_rl['title'] ); ?> <span aria-hidden="true">→</span></a>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>

			<?php if ( $f['show_contact'] && ( $phone || $email ) ) : ?>
				<ul class="esp-apply__contact">
					<?php if ( $phone ) : ?>
						<li><?php echo esp_icon( 'phone' ); // phpcs:ignore ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
					<?php endif; ?>
					<?php if ( $email ) : ?>
						<li><?php echo esp_icon( 'mail-2' ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esc_html( antispambot( $email ) ); ?></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="esp-apply__card" id="apply-form" tabindex="-1">
			<div class="esp-apply__success" data-form-success role="status"<?php echo $applied ? '' : ' hidden'; ?>>
				<span class="esp-apply__success-icon"><?php echo esp_icon( 'check-2' ); // phpcs:ignore ?></span>
				<h3 class="esp-apply__form-title"><?php esc_html_e( 'Application sent', 'esp' ); ?></h3>
				<p><?php esp_t( $success ); ?></p>
			</div>

			<?php if ( $cf7_id ) : ?>
				<div class="esp-cf7" data-esp-cf7>
					<h3 class="esp-apply__form-title"><?php echo esc_html( ! empty( $form['title'] ) ? wp_strip_all_tags( $form['title'] ) : __( 'Your details', 'esp' ) ); ?></h3>
					<?php echo do_shortcode( '[contact-form-7 id="' . (int) $cf7_id . '" html_class="esp-form"]' ); // phpcs:ignore ?>
				</div>
			<?php else : ?>
			<form class="esp-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-esp-form<?php echo $applied ? ' hidden' : ''; ?>>
				<h3 class="esp-apply__form-title"><?php echo esc_html( ! empty( $form['title'] ) ? wp_strip_all_tags( $form['title'] ) : __( 'Your details', 'esp' ) ); ?></h3>

				<div class="esp-form__alert" data-form-alert role="alert"<?php echo $app_error ? '' : ' hidden'; ?>>
					<?php
					if ( 'expired' === $app_error ) {
						esc_html_e( 'Your session has expired. Please try again.', 'esp' );
					} elseif ( $app_error ) {
						esc_html_e( 'Please check the form: some required fields were missing or not valid.', 'esp' );
					}
					?>
				</div>

				<input type="hidden" name="action" value="esp_apply">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'esp_apply' ) ); ?>">
				<input type="hidden" name="esp_t" value="<?php echo esc_attr( time() ); ?>">
				<input type="hidden" name="esp_source" value="<?php echo esc_url( get_permalink() ? get_permalink() : home_url( '/' ) ); ?>">
				<p class="esp-form__hp" aria-hidden="true">
					<label for="<?php echo esc_attr( $uid ); ?>-website">Website</label>
					<input type="text" id="<?php echo esc_attr( $uid ); ?>-website" name="esp_website" tabindex="-1" autocomplete="off">
				</p>

				<div class="esp-form__grid">
					<div class="esp-form__field is-full">
						<label for="<?php echo esc_attr( $uid ); ?>-name"><?php esc_html_e( 'Full name', 'esp' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $uid ); ?>-name" name="name" placeholder="<?php esc_attr_e( 'Dr Maria Rossi', 'esp' ); ?>" autocomplete="name" required aria-required="true" maxlength="200">
					</div>
					<div class="esp-form__field is-full">
						<label for="<?php echo esc_attr( $uid ); ?>-email"><?php esc_html_e( 'Email', 'esp' ); ?></label>
						<input type="email" id="<?php echo esc_attr( $uid ); ?>-email" name="email" placeholder="<?php esc_attr_e( 'name@example.com', 'esp' ); ?>" autocomplete="email" required aria-required="true" maxlength="200">
					</div>
					<div class="esp-form__field is-full">
						<label for="<?php echo esc_attr( $uid ); ?>-register"><?php esc_html_e( 'Medical council / register number and country', 'esp' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $uid ); ?>-register" name="register" placeholder="<?php esc_attr_e( 'e.g. OMCeO 12345 · Italy', 'esp' ); ?>" required aria-required="true" maxlength="200">
					</div>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-specialty"><?php esc_html_e( 'Specialty or profession', 'esp' ); ?></label>
						<?php $esp_select( 'specialty', $uid . '-specialty', $specs, __( 'Select', 'esp' ) ); ?>
					</div>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-location"><?php esc_html_e( 'Country and city where you work', 'esp' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $uid ); ?>-location" name="location" placeholder="<?php esc_attr_e( 'e.g. Bologna, Italy', 'esp' ); ?>" autocomplete="address-level2" required aria-required="true" maxlength="200">
					</div>
					<div class="esp-form__field is-full">
						<label for="<?php echo esc_attr( $uid ); ?>-setting"><?php esc_html_e( 'Work setting', 'esp' ); ?></label>
						<?php $esp_select( 'setting', $uid . '-setting', $sets, __( 'Hospital, private clinic, general practice, other', 'esp' ) ); ?>
					</div>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-course"><?php esc_html_e( 'Course of interest', 'esp' ); ?></label>
						<?php $esp_select( 'course', $uid . '-course', $courses, __( 'Select a course', 'esp' ), $pre ); ?>
					</div>
					<div class="esp-form__field">
						<label for="<?php echo esc_attr( $uid ); ?>-language"><?php esc_html_e( 'Preferred language', 'esp' ); ?></label>
						<?php $esp_select( 'language', $uid . '-language', $langs, __( 'Italian or English', 'esp' ) ); ?>
					</div>
					<div class="esp-form__field is-full">
						<label for="<?php echo esc_attr( $uid ); ?>-experience"><?php esc_html_e( 'Experience with injections (optional)', 'esp' ); ?></label>
						<textarea id="<?php echo esc_attr( $uid ); ?>-experience" name="experience" rows="3" placeholder="<?php esc_attr_e( 'Briefly describe', 'esp' ); ?>" maxlength="3000"></textarea>
					</div>
					<div class="esp-form__field is-full esp-form__check">
						<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-consent" name="consent" value="1" required aria-required="true">
						<label for="<?php echo esc_attr( $uid ); ?>-consent"><?php echo $consent; // phpcs:ignore ?></label>
					</div>
				</div>

				<button type="submit" class="esp-btn esp-btn--primary esp-form__submit"<?php echo $is_prev ? ' disabled' : ''; ?>>
					<span data-label><?php echo esc_html( ! empty( $form['submit'] ) ? wp_strip_all_tags( $form['submit'] ) : __( 'Submit application', 'esp' ) ); ?></span>
					<?php echo esp_icon( 'arrow-white' ); // phpcs:ignore ?>
				</button>
			</form>
			<?php endif; ?>
		</div>
	</div>
</section>
