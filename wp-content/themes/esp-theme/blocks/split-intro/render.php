<?php
/**
 * Split heading + text.
 *
 * @package ESP
 * @var array $block
 */

$f = esp_block_fields( $block );
?>
<section<?php echo esp_section_attrs( $block, 'esp-split is-' . ( $f['background'] ? $f['background'] : 'white' ), $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-split__grid">
		<div class="esp-split__left">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<h2 class="esp-h2 esp-split__title"><?php esp_t( $f['title'] ); ?></h2>
		</div>
		<div class="esp-split__right">
			<?php if ( $f['lead'] ) : ?>
				<p class="esp-split__lead"><?php esp_t( $f['lead'] ); ?></p>
			<?php endif; ?>
			<div class="esp-split__body"><?php echo esp_paras( $f['body'] ); // phpcs:ignore ?></div>
		</div>
	</div>
</section>
