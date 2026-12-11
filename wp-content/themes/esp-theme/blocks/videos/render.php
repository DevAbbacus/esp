<?php
/**
 * Video gallery section.
 *
 * @package ESP
 * @var array $block
 */

$f        = esp_block_fields( $block );
$featured = array_values( array_filter( (array) $f['featured'] ) );
$videos   = array_values( array_filter( (array) $f['videos'] ) );
$group    = 'vid-' . substr( md5( wp_json_encode( $videos ) . wp_json_encode( $featured ) ), 0, 6 );

/**
 * Opening <a> for a video (or the cover image when there is no video).
 */
$esp_video_link = function ( $url, $img, $caption, $class ) use ( $group ) {
	$caption = wp_strip_all_tags( (string) $caption );
	if ( $url ) {
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" data-video="' . esc_attr( $group ) . '" data-caption="' . esc_attr( $caption ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: video title */ __( 'Play video: %s', 'esp' ), $caption ) ) . '">';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( esp_img_url( $img, 'large' ) ) . '" data-lightbox="' . esc_attr( $group ) . '-img" data-caption="' . esc_attr( $caption ) . '">';
};
?>
<section<?php echo esp_section_attrs( $block, 'esp-vid esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'], 'is-light' ); // phpcs:ignore ?>
		<div class="esp-split-head esp-vid__head">
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-split-head__title esp-vid__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-split-head__text esp-vid__intro"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $featured ) : ?>
			<div class="esp-vid__featured">
				<?php foreach ( $featured as $v ) : ?>
					<?php $caption = trim( wp_strip_all_tags( $v['title'] . ' · ' . $v['place'] ), ' ·' ); ?>
					<?php echo $esp_video_link( $v['video'], $v['cover'], $caption, 'esp-vcard esp-reveal' ); // phpcs:ignore ?>
						<span class="esp-vcard__cover"><?php echo esp_img( $v['cover'], array( 'alt' => '' ), 'large' ); // phpcs:ignore ?></span>
						<span class="esp-vcard__overlay" aria-hidden="true"></span>
						<?php if ( ! empty( $v['tag'] ) ) : ?>
							<span class="esp-vcard__tag"><?php esp_t( $v['tag'] ); ?></span>
						<?php endif; ?>
						<?php if ( $v['video'] ) : ?>
							<span class="esp-vcard__play" aria-hidden="true"><?php echo esp_icon( 'play-lg' ); // phpcs:ignore ?></span>
						<?php else : ?>
							<span class="esp-vcard__zoom" aria-hidden="true"></span>
						<?php endif; ?>
						<span class="esp-vcard__caption">
							<span class="esp-vcard__date"><?php esp_t( $v['date'] ); ?></span>
							<strong class="esp-vcard__title"><?php esp_t( $v['title'] ); ?></strong>
							<span class="esp-vcard__place"><?php esp_t( $v['place'] ); ?></span>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $videos ) : ?>
			<div class="esp-vid__more-head">
				<?php if ( $f['more_title'] ) : ?>
					<h3 class="esp-vid__more-title"><?php esp_t( $f['more_title'] ); ?></h3>
				<?php endif; ?>
				<?php echo esp_button( $f['button'], array( 'variant' => 'outline-light', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
			</div>
			<div class="esp-slider" data-esp-slider data-slider-mobile-only data-slider-label="<?php esc_attr_e( 'Video', 'esp' ); ?>">
				<div class="esp-vid__list esp-slider__track" data-slider-track>
					<?php foreach ( $videos as $v ) : ?>
						<div class="esp-vthumb esp-slider__slide esp-reveal" data-slide>
							<?php echo $esp_video_link( $v['video'], $v['thumb'], $v['title'], 'esp-vthumb__media' ); // phpcs:ignore ?>
								<?php echo esp_img( $v['thumb'], array( 'alt' => '' ), 'medium_large' ); // phpcs:ignore ?>
								<span class="esp-vthumb__play" aria-hidden="true"><?php echo esp_icon( 'play-sm' ); // phpcs:ignore ?></span>
							</a>
							<p class="esp-vthumb__title"><?php esp_t( $v['title'] ); ?></p>
							<?php if ( ! empty( $v['meta'] ) ) : ?>
								<p class="esp-vthumb__meta"><?php esp_t( $v['meta'] ); ?></p>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="esp-slider__nav" data-slider-nav hidden>
					<button type="button" class="esp-slider__arrow" data-slider-prev aria-label="<?php esc_attr_e( 'Previous video', 'esp' ); ?>"><?php echo esp_icon( 'arrow-navy' ); // phpcs:ignore ?></button>
					<div class="esp-slider__dots" data-slider-dots></div>
					<button type="button" class="esp-slider__arrow" data-slider-next aria-label="<?php esc_attr_e( 'Next video', 'esp' ); ?>"><?php echo esp_icon( 'arrow-navy' ); // phpcs:ignore ?></button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
