<?php
/**
 * Comparison table.
 *
 * @package ESP
 * @var array $block
 */

$f = esp_block_fields( $block );
$a = (array) $f['col_a'];
$b = (array) $f['col_b'];
?>
<section<?php echo esp_section_attrs( $block, 'esp-compare', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-compare__card esp-reveal">
			<?php if ( $f['title'] ) : ?>
				<h3 class="esp-compare__title"><?php esp_t( $f['title'] ); ?></h3>
			<?php endif; ?>
			<div class="esp-compare__table" role="table">
				<div class="esp-compare__head" role="row">
					<span role="columnheader" class="esp-compare__corner"><span class="screen-reader-text"><?php esc_html_e( 'Criterion', 'esp' ); ?></span></span>
					<span role="columnheader" class="esp-compare__colhead"><?php echo esp_icon( $a['icon'] ); // phpcs:ignore ?><?php esp_t( $a['title'] ); ?></span>
					<span role="columnheader" class="esp-compare__colhead is-dark"><?php echo esp_icon( $b['icon'] ); // phpcs:ignore ?><?php esp_t( $b['title'] ); ?></span>
				</div>
				<?php foreach ( (array) $f['rows'] as $r ) : ?>
					<div class="esp-compare__row" role="row">
						<span class="esp-compare__label" role="rowheader"><?php echo esp_icon( $r['icon'] ); // phpcs:ignore ?><?php esp_t( $r['label'] ); ?></span>
						<span class="esp-compare__cell" role="cell" data-label="<?php echo esc_attr( wp_strip_all_tags( $a['title'] ) ); ?>"><?php esp_t( $r['a'] ); ?></span>
						<span class="esp-compare__cell" role="cell" data-label="<?php echo esc_attr( wp_strip_all_tags( $b['title'] ) ); ?>"><?php esp_t( $r['b'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $f['note'] ) : ?>
				<div class="esp-compare__note">
					<span class="esp-compare__plus"><?php echo esp_icon( 'plus' ); // phpcs:ignore ?></span>
					<p><?php esp_t( $f['note'] ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
