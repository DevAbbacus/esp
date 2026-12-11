<?php
/**
 * Feature band (dark).
 *
 * @package ESP
 * @var array $block
 */

$f   = esp_block_fields( $block );
$tag = (array) $f['tag'];
?>
<section<?php echo esp_section_attrs( $block, 'esp-band esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-band__grid">
		<div class="esp-band__content">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<h2 class="esp-h2 esp-band__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-band__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
			<div class="esp-band__actions">
				<?php
				echo esp_button( $f['primary'], array( 'icon_after' => 'arrow-white' ) ); // phpcs:ignore
				echo esp_button( $f['secondary'], array( 'variant' => 'outline-light', 'icon_before' => 'calendar-white', 'class' => 'esp-btn--wrap esp-band__secondary' ) ); // phpcs:ignore
				?>
			</div>
			<?php if ( $f['note'] ) : ?>
				<p class="esp-band__note"><?php esp_t( $f['note'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="esp-band__media">
			<div class="esp-band__photo esp-reveal"><?php echo esp_img( $f['image'] ); // phpcs:ignore ?></div>
			<?php if ( ! empty( $tag['title'] ) ) : ?>
				<div class="esp-band__tag">
					<span class="esp-band__tag-title"><?php esp_t( $tag['title'] ); ?></span>
					<span class="esp-band__tag-text"><?php esp_t( $tag['text'] ); ?></span>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
