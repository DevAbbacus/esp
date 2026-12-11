<?php
/**
 * Intro with process steps.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$steps = array_filter( (array) $f['steps'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-intro', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-intro__grid">
			<div class="esp-intro__left">
				<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
				<h2 class="esp-h2 esp-intro__title"><?php esp_t( $f['title'] ); ?></h2>
				<?php if ( $f['image'] ) : ?>
					<div class="esp-intro__photo esp-reveal"><?php echo esp_img( $f['image'] ); // phpcs:ignore ?></div>
				<?php endif; ?>
			</div>
			<div class="esp-intro__right">
				<?php if ( $f['lead'] ) : ?>
					<p class="esp-lead"><?php esp_t( $f['lead'] ); ?></p>
				<?php endif; ?>
				<div class="esp-body esp-intro__body"><?php echo esp_paras( $f['body'] ); // phpcs:ignore ?></div>
			</div>
		</div>

		<?php if ( $steps ) : ?>
			<ol class="esp-steps">
				<?php foreach ( $steps as $i => $s ) : ?>
					<li class="esp-step esp-reveal<?php echo ! empty( $s['highlight'] ) ? ' is-dark' : ''; ?>" style="--d:<?php echo (int) $i * 90; ?>ms">
						<?php if ( $i > 0 ) : ?>
							<span class="esp-step__arrow" aria-hidden="true"><?php echo esp_icon( 'arrow-red' ); // phpcs:ignore ?></span>
						<?php endif; ?>
						<span class="esp-step__tile"><?php echo esp_icon( $s['icon'] ); // phpcs:ignore ?></span>
						<span class="esp-step__label"><?php esp_t( $s['label'] ); ?></span>
						<h3 class="esp-step__title"><?php esp_t( $s['title'] ); ?></h3>
						<p class="esp-step__text"><?php esp_t( $s['text'] ); ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
</section>
