<?php
/**
 * Course cards (video course catalogue).
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$cards = array_values( array_filter( (array) $f['cards'], function ( $c ) {
	return ! empty( $c['title'] );
} ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-ccards', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-shead">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-shead__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-shead__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $cards ) : ?>
			<div class="esp-ccards__grid">
				<?php foreach ( $cards as $c ) : ?>
					<article class="esp-ccard esp-reveal">
						<?php if ( ! empty( $c['image'] ) ) : ?>
							<div class="esp-ccard__photo"><?php echo esp_img( $c['image'], array(), 'medium_large' ); // phpcs:ignore ?></div>
						<?php endif; ?>
						<div class="esp-ccard__body">
							<?php if ( ! empty( $c['chip'] ) ) : ?>
								<span class="esp-ccard__chip"><?php esp_t( $c['chip'] ); ?></span>
							<?php endif; ?>
							<h3 class="esp-ccard__title"><?php esp_t( $c['title'] ); ?></h3>
							<?php if ( ! empty( $c['text'] ) ) : ?>
								<p class="esp-ccard__text"><?php esp_t( $c['text'] ); ?></p>
							<?php endif; ?>
							<div class="esp-ccard__foot">
								<span class="esp-ccard__price"><?php echo esc_html( ! empty( $c['price'] ) ? $c['price'] : '€ —' ); ?></span>
								<?php echo esp_button( isset( $c['button'] ) ? $c['button'] : '', array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
