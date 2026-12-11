<?php
/**
 * Testimonials section.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$items = array_values( array_filter( (array) $f['items'] ) );
if ( ! function_exists( 'esp_initials' ) ) {
	/**
	 * Initials from a name, ignoring titles such as "Dr".
	 */
	function esp_initials( $name ) {
		$words = preg_split( '/[\s\-]+/u', trim( wp_strip_all_tags( (string) $name ) ) );
		$words = array_values( array_diff( $words, array( 'Dr', 'Dr.', 'Prof', 'Prof.', 'Mr', 'Mrs', 'Ms', '' ) ) );
		$out   = '';
		foreach ( array_slice( $words, 0, 2 ) as $w ) {
			$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
		}
		return $out;
	}
}
?>
<section<?php echo esp_section_attrs( $block, 'esp-tst esp-section', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] ) : ?>
			<h2 class="esp-h2 esp-tst__title"><?php esp_t( $f['title'] ); ?></h2>
		<?php endif; ?>
		<?php if ( $f['text'] ) : ?>
			<p class="esp-tst__text"><?php esp_t( $f['text'] ); ?></p>
		<?php endif; ?>

		<?php if ( $items ) : ?>
			<div class="esp-slider esp-tst__slider" data-esp-slider data-slider-mobile-only data-slider-label="<?php esc_attr_e( 'Testimonial', 'esp' ); ?>">
				<div class="esp-tst__grid esp-slider__track" data-slider-track>
					<?php foreach ( $items as $i => $t ) : ?>
						<?php $esp_l = esp_link( isset( $t['link'] ) ? $t['link'] : null ); ?>
						<figure class="esp-tst__card esp-slider__slide esp-reveal" data-slide>
							<?php echo esp_icon( 'quote-2', 'esp-tst__quote' ); // phpcs:ignore ?>
							<blockquote class="esp-tst__body"><p><?php esp_t( $t['quote'] ); ?></p></blockquote>
							<figcaption class="esp-tst__author">
								<span class="esp-tst__avatar">
									<?php if ( ! empty( $t['photo'] ) ) : ?>
										<?php echo esp_img( $t['photo'], array( 'alt' => '' ), 'thumbnail' ); // phpcs:ignore ?>
									<?php else : ?>
										<?php echo esc_html( ! empty( $t['initials'] ) ? $t['initials'] : esp_initials( $t['name'] ) ); ?>
									<?php endif; ?>
								</span>
								<span class="esp-tst__meta">
									<strong class="esp-tst__name"><?php esp_t( $t['name'] ); ?></strong>
									<?php if ( ! empty( $t['role'] ) ) : ?>
										<span class="esp-tst__role"><?php esp_t( $t['role'] ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $t['course'] ) ) : ?>
										<span class="esp-tst__course"><?php esp_t( $t['course'] ); ?></span>
									<?php endif; ?>
									<?php if ( $esp_l ) : ?>
										<a class="esp-tst__link"<?php echo esp_link_attrs( $esp_l ); // phpcs:ignore ?>><?php esp_t( $esp_l['title'] ); ?> <span aria-hidden="true">→</span></a>
									<?php endif; ?>
								</span>
							</figcaption>
						</figure>
					<?php endforeach; ?>
				</div>
				<div class="esp-slider__nav" data-slider-nav hidden>
					<button type="button" class="esp-slider__arrow" data-slider-prev aria-label="<?php esc_attr_e( 'Previous testimonial', 'esp' ); ?>"><?php echo esp_icon( 'arrow-navy' ); // phpcs:ignore ?></button>
					<div class="esp-slider__dots" data-slider-dots></div>
					<button type="button" class="esp-slider__arrow" data-slider-next aria-label="<?php esc_attr_e( 'Next testimonial', 'esp' ); ?>"><?php echo esp_icon( 'arrow-navy' ); // phpcs:ignore ?></button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
