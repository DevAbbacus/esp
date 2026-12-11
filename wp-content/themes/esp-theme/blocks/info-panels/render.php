<?php
/**
 * Two info panels.
 *
 * @package ESP
 * @var array $block
 */

$f  = esp_block_fields( $block );
$bg = $f['background'] ? $f['background'] : 'tint';
?>
<section<?php echo esp_section_attrs( $block, 'esp-panels is-' . $bg, $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-panels__grid">
		<?php foreach ( array( 'left', 'right' ) as $side ) : ?>
			<?php
			$p = wp_parse_args( (array) $f[ $side ], array_fill_keys( array( 'eyebrow', 'title', 'text', 'note', 'chips', 'link' ), '' ) );
			if ( ! $p['title'] && ! $p['text'] ) {
				continue;
			}
			$chips = esp_lines( $p['chips'] );
			?>
			<div class="esp-panels__card esp-reveal">
				<?php echo esp_eyebrow( $p['eyebrow'] ); // phpcs:ignore ?>
				<?php if ( $p['title'] ) : ?>
					<h2 class="esp-panels__title"><?php esp_t( $p['title'] ); ?></h2>
				<?php endif; ?>
				<?php if ( $p['text'] ) : ?>
					<div class="esp-panels__text"><?php echo esp_paras( $p['text'] ); // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php if ( $p['note'] ) : ?>
					<p class="esp-panels__note"><?php echo esp_icon( 'users-navy' ); // phpcs:ignore ?><span><?php esp_t( $p['note'] ); ?></span></p>
				<?php endif; ?>
				<?php if ( $chips ) : ?>
					<ol class="esp-panels__chips">
						<?php foreach ( $chips as $i => $c ) : ?>
							<li><b><?php echo (int) ( $i + 1 ); ?></b><span><?php esp_t( $c ); ?></span></li>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>
				<?php echo esp_button( $p['link'], array( 'variant' => 'outline', 'icon_after' => 'arrow-navy', 'class' => 'esp-btn--sm' ) ); // phpcs:ignore ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
