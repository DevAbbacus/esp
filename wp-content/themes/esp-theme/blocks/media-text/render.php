<?php
/**
 * Media and text.
 *
 * @package ESP
 * @var array $block
 */

$f   = esp_block_fields( $block );
$bg  = $f['background'] ? $f['background'] : 'white';
$pos = 'right' === $f['position'] ? 'right' : 'left';
?>
<section<?php echo esp_section_attrs( $block, 'esp-mt is-' . $bg . ' is-media-' . $pos, $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-mt__grid">
		<?php if ( $f['image'] ) : ?>
			<div class="esp-mt__media esp-reveal">
				<?php if ( $f['video'] ) : ?>
					<a class="esp-mt__play" href="<?php echo esc_url( $f['video'] ); ?>" data-video>
						<?php echo esp_img( $f['image'] ); // phpcs:ignore ?>
						<span class="esp-mt__play-icon"><?php echo esp_icon( 'play-lg' ); // phpcs:ignore ?></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Play video', 'esp' ); ?></span>
					</a>
				<?php else : ?>
					<?php echo esp_img( $f['image'] ); // phpcs:ignore ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="esp-mt__body">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-mt__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<div class="esp-mt__text"><?php echo esp_paras( $f['text'] ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<?php if ( $f['primary'] || $f['secondary'] ) : ?>
				<div class="esp-mt__btns">
					<?php echo esp_button( $f['primary'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
					<?php echo esp_button( $f['secondary'], array( 'variant' => 'outline' ) ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
