<?php
/**
 * Card grid.
 *
 * @package ESP
 * @var array $block
 */

$f    = esp_block_fields( $block );
$bg   = $f['background'] ? $f['background'] : 'tint';
$cols = $f['columns'] ? (int) $f['columns'] : 3;
?>
<section<?php echo esp_section_attrs( $block, 'esp-cards is-' . $bg, $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] ) : ?>
			<h2 class="esp-h2 esp-cards__title"><?php esp_t( $f['title'] ); ?></h2>
		<?php endif; ?>
		<?php if ( $f['text'] ) : ?>
			<p class="esp-cards__text"><?php esp_t( $f['text'] ); ?></p>
		<?php endif; ?>
		<div class="esp-cards__grid" style="--cols:<?php echo (int) $cols; ?>">
			<?php foreach ( array_values( (array) $f['cards'] ) as $i => $c ) : ?>
				<article class="esp-card esp-reveal<?php echo ! empty( $c['dark'] ) ? ' is-dark' : ''; ?>">
					<span class="esp-card__tile"><?php echo esp_icon( $c['icon'] ); // phpcs:ignore ?></span>
					<?php if ( $f['numbers'] ) : ?>
						<span class="esp-card__num" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<?php endif; ?>
					<h3 class="esp-card__title"><?php esp_t( $c['title'] ); ?></h3>
					<p class="esp-card__text"><?php esp_t( $c['text'] ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
