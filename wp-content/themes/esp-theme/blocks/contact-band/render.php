<?php
/**
 * Contact band.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$email = sanitize_email( (string) $f['email'] );
$phone = trim( (string) $f['phone'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-contact esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-contact__grid<?php echo $f['image'] ? '' : ' is-text-only'; ?>">
		<div class="esp-contact__body">
			<?php echo esp_eyebrow( $f['eyebrow'], 'is-light' ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-contact__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-contact__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
			<?php if ( $email || $phone ) : ?>
				<ul class="esp-contact__list">
					<?php if ( $email ) : ?>
						<li><a href="mailto:<?php echo esc_attr( antispambot( $email ) ); ?>"><?php echo esp_icon( 'mail-coral' ); // phpcs:ignore ?><span><?php echo esc_html( antispambot( $email ) ); ?></span></a></li>
					<?php endif; ?>
					<?php if ( $phone ) : ?>
						<li><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ); ?>"><?php echo esp_icon( 'phone' ); // phpcs:ignore ?><span><?php echo esc_html( $phone ); ?></span></a></li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $f['primary'] || $f['secondary'] ) : ?>
				<div class="esp-contact__actions">
					<?php echo esp_button( $f['primary'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
					<?php echo esp_button( $f['secondary'], array( 'variant' => 'outline-light' ) ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $f['image'] ) : ?>
			<figure class="esp-contact__photo esp-reveal"><?php echo esp_img( $f['image'], array(), 'large' ); // phpcs:ignore ?></figure>
		<?php endif; ?>
	</div>
</section>
