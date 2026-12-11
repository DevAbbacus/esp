<?php
/**
 * Text cards section.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$cards = array_values( array_filter( (array) $f['cards'] ) );
$bg    = $f['background'] ? $f['background'] : 'tint';
$cols  = $f['columns'] ? (int) $f['columns'] : 3;
?>
<section<?php echo esp_section_attrs( $block, 'esp-tcards is-' . $bg, $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-tcards__head">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-tcards__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-tcards__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $cards ) : ?>
			<div class="esp-tcards__grid is-<?php echo (int) $cols; ?>" style="--cols:<?php echo (int) $cols; ?>">
				<?php foreach ( $cards as $i => $c ) : ?>
					<article class="esp-tcard esp-reveal">
						<?php if ( $f['numbers'] ) : ?>
							<span class="esp-tcard__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
						<?php elseif ( ! empty( $c['icon'] ) ) : ?>
							<span class="esp-tcard__icon"><?php echo esp_icon( $c['icon'] ); // phpcs:ignore ?></span>
						<?php endif; ?>
						<h3 class="esp-tcard__title"><?php esp_t( $c['title'] ); ?></h3>
						<p class="esp-tcard__text"><?php esp_t( $c['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $f['button'] ) : ?>
			<div class="esp-tcards__more"><?php echo esp_button( $f['button'], array( 'variant' => 'outline' ) ); // phpcs:ignore ?></div>
		<?php endif; ?>
	</div>
</section>
