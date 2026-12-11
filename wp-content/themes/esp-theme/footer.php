<?php
/**
 * Site footer + cookie notice.
 *
 * @package ESP
 */

$esp_flogo   = esp_opt( 'logo_footer' );
$esp_socials = (array) esp_opt( 'socials' );
$esp_cols    = (array) esp_opt( 'footer_columns' );
$esp_email   = esp_opt( 'email' );
$esp_phone   = esp_opt( 'phone' );
$esp_labels  = array(
	'linkedin'  => 'LinkedIn',
	'instagram' => 'Instagram',
	'youtube'   => 'YouTube',
);
?>
</main>

<footer class="esp-footer">
	<div class="esp-container">
		<div class="esp-footer__grid">
			<div class="esp-footer__brand">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="esp-footer__logo" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
					<?php echo esp_img( $esp_flogo ? $esp_flogo : 'img:logo-white.svg', array( 'alt' => get_bloginfo( 'name' ) ) ); // phpcs:ignore ?>
				</a>
				<p class="esp-footer__text"><?php esp_t( esp_opt( 'footer_text' ) ); ?></p>
				<?php if ( $esp_socials ) : ?>
					<ul class="esp-footer__socials">
						<?php foreach ( $esp_socials as $s ) : ?>
							<?php
							if ( empty( $s['url'] ) ) {
								continue;
							}
							?>
							<li>
								<a href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( isset( $esp_labels[ $s['network'] ] ) ? $esp_labels[ $s['network'] ] : $s['network'] ); ?>">
									<?php echo esp_icon( $s['network'] ); // phpcs:ignore ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div class="esp-footer__col esp-footer__col--menu">
				<p class="esp-footer__title"><?php esp_t( esp_opt( 'footer_menu_title' ) ); ?></p>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer_explore',
						'container'      => false,
						'menu_class'     => 'esp-footer__links',
						'fallback_cb'    => false,
						'depth'          => 1,
					)
				);
				?>
			</div>

			<?php foreach ( array_values( $esp_cols ) as $esp_i => $c ) : ?>
				<div class="esp-footer__col"<?php echo 0 === $esp_i ? ' id="clinics"' : ''; ?>>
					<p class="esp-footer__title"><?php esp_t( $c['title'] ); ?></p>
					<?php if ( ! empty( $c['text'] ) ) : ?>
						<p class="esp-footer__p"><?php esp_t( $c['text'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $c['links'] ) ) : ?>
						<ul class="esp-footer__links">
							<?php foreach ( (array) $c['links'] as $l ) : ?>
								<?php $esp_l = esp_link( $l['link'] ); ?>
								<?php if ( $esp_l ) : ?>
									<li><a<?php echo esp_link_attrs( $esp_l ); // phpcs:ignore ?>><?php esp_t( $esp_l['title'] ); ?></a></li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<div class="esp-footer__col esp-footer__col--contact">
				<p class="esp-footer__title"><?php esp_t( esp_opt( 'contact_title' ) ); ?></p>
				<ul class="esp-footer__links">
					<?php if ( $esp_phone ) : ?>
						<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $esp_phone ) ); ?>"><?php echo esc_html( $esp_phone ); ?></a></li>
					<?php endif; ?>
					<?php if ( $esp_email ) : ?>
						<li><a href="mailto:<?php echo esc_attr( antispambot( $esp_email ) ); ?>"><?php echo esc_html( antispambot( $esp_email ) ); ?></a></li>
					<?php endif; ?>
				</ul>
			</div>
		</div>

		<div class="esp-footer__bottom">
			<p><?php echo esc_html( str_replace( '{year}', gmdate( 'Y' ), (string) esp_opt( 'copyright' ) ) ); ?></p>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer_legal',
					'container'      => 'nav',
					'container_attr' => array( 'aria-label' => __( 'Legal', 'esp' ) ),
					'menu_class'     => 'esp-footer__legal',
					'fallback_cb'    => false,
					'depth'          => 1,
				)
			);
			?>
		</div>
	</div>
</footer>

<div class="esp-cookie" id="esp-cookie" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Cookie settings', 'esp' ); ?>" hidden>
	<div class="esp-cookie__box">
		<p class="esp-cookie__title"><?php esc_html_e( 'Cookie settings', 'esp' ); ?></p>
		<p class="esp-cookie__text"><?php esp_t( esp_opt( 'cookie_text' ) ); ?></p>
		<label class="esp-cookie__opt"><input type="checkbox" checked disabled> <span><?php esc_html_e( 'Necessary cookies (always active)', 'esp' ); ?></span></label>
		<label class="esp-cookie__opt"><input type="checkbox" data-cookie-analytics> <span><?php esc_html_e( 'Analytics and embedded videos', 'esp' ); ?></span></label>
		<div class="esp-cookie__actions">
			<button type="button" class="esp-btn esp-btn--outline esp-btn--sm" data-cookie="necessary"><?php esc_html_e( 'Necessary only', 'esp' ); ?></button>
			<button type="button" class="esp-btn esp-btn--outline esp-btn--sm" data-cookie="save"><?php esc_html_e( 'Save choice', 'esp' ); ?></button>
			<button type="button" class="esp-btn esp-btn--primary esp-btn--sm" data-cookie="all"><?php esc_html_e( 'Accept all', 'esp' ); ?></button>
		</div>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
