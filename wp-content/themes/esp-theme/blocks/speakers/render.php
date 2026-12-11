<?php
/**
 * Speakers.
 *
 * @package ESP
 * @var array $block
 */

$f        = esp_block_fields( $block );
$m        = wp_parse_args( (array) $f['moderator'], array( 'photo' => '', 'label' => '', 'name' => '', 'country' => '' ) );
$speakers = array_values( array_filter( (array) $f['speakers'], function ( $s ) {
	return ! empty( $s['name'] );
} ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-spk', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-spk__head">
			<div class="esp-spk__intro">
				<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
				<?php if ( $f['title'] ) : ?>
					<h2 class="esp-h2 esp-spk__title"><?php esp_t( $f['title'] ); ?></h2>
				<?php endif; ?>
				<?php if ( $f['text'] ) : ?>
					<p class="esp-spk__text"><?php esp_t( $f['text'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( $m['name'] ) : ?>
				<div class="esp-spk__mod">
					<span class="esp-spk__mod-photo">
						<?php if ( $m['photo'] ) : ?>
							<?php echo esp_img( $m['photo'], array( 'alt' => wp_strip_all_tags( $m['name'] ), 'width' => 72, 'height' => 72 ), 'thumbnail' ); // phpcs:ignore ?>
						<?php else : ?>
							<span aria-hidden="true"><?php echo esc_html( esp_initials( $m['name'] ) ); ?></span>
						<?php endif; ?>
					</span>
					<span class="esp-spk__mod-text">
						<?php if ( $m['label'] ) : ?>
							<small class="esp-spk__mod-label"><?php esp_t( $m['label'] ); ?></small>
						<?php endif; ?>
						<b><?php esp_t( $m['name'] ); ?></b>
						<?php if ( $m['country'] ) : ?>
							<small class="esp-spk__mod-country"><?php esp_t( $m['country'] ); ?></small>
						<?php endif; ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $speakers ) : ?>
			<ul class="esp-spk__grid">
				<?php foreach ( $speakers as $s ) : ?>
					<li class="esp-spk__card esp-reveal<?php echo empty( $s['highlight'] ) ? '' : ' is-highlight'; ?>">
						<span class="esp-spk__photo">
							<?php if ( ! empty( $s['photo'] ) ) : ?>
								<?php echo esp_img( $s['photo'], array( 'alt' => wp_strip_all_tags( $s['name'] ), 'width' => 120, 'height' => 120 ), 'medium' ); // phpcs:ignore ?>
							<?php else : ?>
								<span aria-hidden="true"><?php echo esc_html( esp_initials( $s['name'] ) ); ?></span>
							<?php endif; ?>
						</span>
						<h3 class="esp-spk__name"><?php esp_t( $s['name'] ); ?></h3>
						<?php if ( ! empty( $s['country'] ) || ! empty( $s['role'] ) ) : ?>
							<p class="esp-spk__meta">
								<?php if ( ! empty( $s['country'] ) ) : ?>
									<span class="esp-spk__country"><?php esp_t( $s['country'] ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $s['role'] ) ) : ?>
									<span class="esp-spk__role"><?php esp_t( $s['role'] ); ?></span>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
</section>
