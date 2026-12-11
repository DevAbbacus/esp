<?php
/**
 * Key facts row.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$facts = array_values( array_filter( (array) $f['facts'], function ( $r ) { return ! empty( $r['value'] ); } ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-facts', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<dl class="esp-facts__card">
			<?php foreach ( $facts as $r ) : ?>
				<div class="esp-facts__item">
					<span class="esp-facts__icon" aria-hidden="true">
						<?php if ( ! empty( $r['icon'] ) ) : ?>
							<?php echo esp_icon( $r['icon'] ); // phpcs:ignore ?>
						<?php else : ?>
							<b><?php echo esc_html( $r['symbol'] ); ?></b>
						<?php endif; ?>
					</span>
					<div>
						<dt class="esp-facts__label"><?php echo esc_html( $r['label'] ); ?></dt>
						<dd class="esp-facts__value"><?php esp_t( $r['value'] ); ?></dd>
					</div>
				</div>
			<?php endforeach; ?>
		</dl>
	</div>
</section>
