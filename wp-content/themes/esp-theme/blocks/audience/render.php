<?php
/**
 * Audience section.
 *
 * @package ESP
 * @var array $block
 */

$f  = esp_block_fields( $block );
$hl = (array) $f['highlight'];
?>
<section<?php echo esp_section_attrs( $block, 'esp-aud', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-aud__grid">
		<div class="esp-aud__left">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<h2 class="esp-h2 esp-aud__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-aud__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
			<?php if ( $f['image'] ) : ?>
				<div class="esp-aud__photo esp-reveal"><?php echo esp_img( $f['image'] ); // phpcs:ignore ?></div>
			<?php endif; ?>
		</div>
		<div class="esp-aud__cards">
			<?php foreach ( (array) $f['items'] as $it ) : ?>
				<article class="esp-aud__card esp-reveal">
					<div class="esp-aud__head">
						<span class="esp-aud__icon"><?php echo esp_icon( $it['icon'] ); // phpcs:ignore ?></span>
						<h3 class="esp-aud__card-title"><?php esp_t( $it['title'] ); ?></h3>
					</div>
					<p class="esp-aud__card-text"><?php esp_t( $it['text'] ); ?></p>
				</article>
			<?php endforeach; ?>
			<?php if ( ! empty( $hl['items'] ) ) : ?>
				<div class="esp-aud__card is-dark esp-reveal">
					<p class="esp-aud__hl-label"><?php esp_t( $hl['label'] ); ?></p>
					<ul class="esp-aud__hl-list">
						<?php foreach ( (array) $hl['items'] as $li ) : ?>
							<li><?php echo esp_icon( 'check' ); // phpcs:ignore ?><span><?php esp_t( $li['text'] ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
