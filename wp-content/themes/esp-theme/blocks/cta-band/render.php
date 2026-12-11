<?php
/**
 * Call to action band.
 *
 * @package ESP
 * @var array $block
 */

$f = esp_block_fields( $block );
?>
<section<?php echo esp_section_attrs( $block, 'esp-ctab esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-ctab__inner">
		<div class="esp-ctab__text">
			<?php echo esp_eyebrow( $f['eyebrow'], 'is-light' ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-ctab__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-ctab__lead"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $f['primary'] || $f['secondary'] ) : ?>
			<div class="esp-ctab__btns">
				<?php echo esp_button( $f['primary'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
				<?php echo esp_button( $f['secondary'], array( 'variant' => 'outline-light' ) ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>
	</div>
</section>
