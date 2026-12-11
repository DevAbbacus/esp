<?php
/**
 * Instructor.
 *
 * @package ESP
 * @var array $block
 */

$f = esp_block_fields( $block );
?>
<section<?php echo esp_section_attrs( $block, 'esp-instr', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-instr__grid">
		<?php if ( $f['image'] ) : ?>
			<div class="esp-instr__photo esp-reveal">
				<?php echo esp_img( $f['image'], array( 'alt' => wp_strip_all_tags( (string) $f['name'] ), 'style' => 'object-position:center 20%' ), 'large' ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>
		<div class="esp-instr__body">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['name'] ) : ?>
				<h2 class="esp-h2 esp-instr__name"><?php esp_t( $f['name'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['role'] ) : ?>
				<p class="esp-instr__role"><?php esp_t( $f['role'] ); ?></p>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<div class="esp-instr__text"><?php echo esp_paras( $f['text'] ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<?php echo esp_button( $f['button'], array( 'variant' => 'outline', 'icon_after' => 'arrow-navy' ) ); // phpcs:ignore ?>
		</div>
	</div>
</section>
