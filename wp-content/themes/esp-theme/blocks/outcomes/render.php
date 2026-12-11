<?php
/**
 * Numbered icon cards.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$items = array_values( array_filter( (array) $f['items'] ) );
$bg    = $f['background'] ? $f['background'] : 'tint';
?>
<section<?php echo esp_section_attrs( $block, 'esp-outc is-' . $bg, $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] ) : ?>
			<h2 class="esp-h2 esp-outc__title"><?php esp_t( $f['title'] ); ?></h2>
		<?php endif; ?>
		<?php if ( $f['text'] ) : ?>
			<p class="esp-outc__text"><?php esp_t( $f['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( $items ) : ?>
			<ol class="esp-outc__grid">
				<?php foreach ( $items as $i => $it ) : ?>
					<li class="esp-outc__card esp-reveal<?php echo ! empty( $it['highlight'] ) ? ' is-highlight' : ''; ?>">
						<div class="esp-outc__top">
							<span class="esp-outc__icon"><?php echo esp_icon( $it['icon'] ); // phpcs:ignore ?></span>
							<span class="esp-outc__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						</div>
						<h3 class="esp-outc__card-title"><?php esp_t( $it['title'] ); ?></h3>
						<p class="esp-outc__card-text"><?php esp_t( $it['text'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
</section>
