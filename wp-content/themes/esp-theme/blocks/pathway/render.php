<?php
/**
 * Training pathway.
 *
 * @package ESP
 * @var array $block
 */

$f      = esp_block_fields( $block );
$stages = array_values( array_filter( (array) $f['stages'] ) );
$note   = (array) $f['note'];
?>
<section<?php echo esp_section_attrs( $block, 'esp-path esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<h2 class="esp-h2 esp-path__title"><?php esp_t( $f['title'] ); ?></h2>
		<ol class="esp-path__stages" style="--cols:<?php echo (int) max( 1, count( $stages ) ); ?>">
			<?php foreach ( $stages as $i => $s ) : ?>
				<li class="esp-path__stage esp-reveal<?php echo ! empty( $s['highlight'] ) ? ' is-light' : ''; ?>">
					<span class="esp-path__dot" aria-hidden="true"><?php echo (int) $i + 1; ?></span>
					<div class="esp-path__card">
						<div class="esp-path__img"><?php echo esp_img( $s['image'] ); // phpcs:ignore ?></div>
						<div class="esp-path__body">
							<?php if ( $s['chip'] ) : ?>
								<span class="esp-path__chip"><?php echo esp_icon( $s['chip_icon'] ); // phpcs:ignore ?><?php esp_t( $s['chip'] ); ?></span>
							<?php endif; ?>
							<p class="esp-path__label"><?php esp_t( $s['label'] ); ?></p>
							<h3 class="esp-path__name"><?php esp_t( $s['title'] ); ?></h3>
							<p class="esp-path__text"><?php esp_t( $s['text'] ); ?></p>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( ! empty( $note['text'] ) ) : ?>
			<p class="esp-path__note"><?php echo esp_icon( $note['icon'] ? $note['icon'] : 'award' ); // phpcs:ignore ?><span><?php esp_t( $note['text'] ); ?></span></p>
		<?php endif; ?>
	</div>
</section>
