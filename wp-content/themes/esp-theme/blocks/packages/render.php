<?php
/**
 * Course packages.
 *
 * @package ESP
 * @var array $block
 */

$f    = esp_block_fields( $block );
$pkgs = array_values( array_filter( (array) $f['packages'], function ( $p ) {
	return ! empty( $p['title'] );
} ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-pkgs', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-shead">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-shead__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-shead__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $pkgs ) : ?>
			<div class="esp-pkgs__grid">
				<?php foreach ( $pkgs as $p ) : ?>
					<article class="esp-pkg esp-reveal<?php echo empty( $p['highlight'] ) ? '' : ' is-highlight'; ?>">
						<?php if ( ! empty( $p['chip'] ) ) : ?>
							<span class="esp-pkg__chip"><?php esp_t( $p['chip'] ); ?></span>
						<?php endif; ?>
						<h3 class="esp-pkg__title"><?php esp_t( $p['title'] ); ?></h3>
						<?php $items = esp_lines( isset( $p['items'] ) ? $p['items'] : '' ); ?>
						<?php if ( $items ) : ?>
							<ul class="esp-pkg__list">
								<?php foreach ( $items as $li ) : ?>
									<li><?php esp_t( $li ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
						<div class="esp-pkg__foot">
							<span class="esp-pkg__price"><?php echo esc_html( ! empty( $p['price'] ) ? $p['price'] : '€ —  package price' ); ?></span>
							<?php echo esp_button( isset( $p['button'] ) ? $p['button'] : '', array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
