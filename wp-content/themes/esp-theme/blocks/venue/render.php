<?php
/**
 * Venue with photo collage.
 *
 * @package ESP
 * @var array $block
 */

$f      = esp_block_fields( $block );
$photos = array_filter( array( $f['photo'], $f['photo_2'], $f['photo_3'] ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-venue', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-venue__grid<?php echo $photos ? '' : ' is-text-only'; ?>">
		<div class="esp-venue__body">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-venue__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['subtitle'] ) : ?>
				<p class="esp-venue__sub"><?php esp_t( $f['subtitle'] ); ?></p>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<div class="esp-venue__text"><?php echo esp_paras( $f['text'] ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<?php $l = esp_link( $f['link'] ); ?>
			<?php if ( $l ) : ?>
				<a class="esp-venue__link"<?php echo esp_link_attrs( $l ); // phpcs:ignore ?>><span><?php esp_t( $l['title'] ); ?></span><?php echo esp_icon( 'arrow-red' ); // phpcs:ignore ?></a>
			<?php endif; ?>
		</div>
		<?php if ( $photos ) : ?>
			<div class="esp-venue__photos is-<?php echo (int) count( $photos ); ?>">
				<?php foreach ( array_values( $photos ) as $i => $p ) : ?>
					<figure class="esp-venue__photo esp-reveal"><?php echo esp_img( $p, array(), 0 === $i ? 'large' : 'medium_large' ); // phpcs:ignore ?></figure>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
