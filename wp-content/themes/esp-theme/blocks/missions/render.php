<?php
/**
 * Missions (dark) section.
 *
 * @package ESP
 * @var array $block
 */

$f      = esp_block_fields( $block );
$photos = array_values( array_filter( (array) $f['photos'] ) );
$stats  = array_values( array_filter( (array) $f['stats'] ) );
$note   = (array) $f['note'];
?>
<section<?php echo esp_section_attrs( $block, 'esp-mis esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'], 'is-light' ); // phpcs:ignore ?>
		<div class="esp-split-head esp-mis__head">
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-split-head__title esp-mis__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-split-head__text esp-mis__intro"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>

		<div class="esp-mis__grid">
			<?php foreach ( $photos as $i => $p ) : ?>
				<figure class="esp-mis__photo esp-mis__photo--<?php echo (int) $i + 1; ?> esp-reveal">
					<?php echo esp_img( $p['image'], array( 'style' => 'object-position:' . ( ! empty( $p['focus'] ) ? $p['focus'] : 'center' ), 'alt' => wp_strip_all_tags( (string) $p['caption'] ) ) ); // phpcs:ignore ?>
					<?php if ( ! empty( $p['caption'] ) ) : ?>
						<figcaption class="esp-mis__caption"><?php echo esp_icon( 'pin-2' ); // phpcs:ignore ?><span><?php esp_t( $p['caption'] ); ?></span></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>

			<?php if ( $stats ) : ?>
				<ul class="esp-mis__stats">
					<?php foreach ( $stats as $s ) : ?>
						<li class="esp-mis__stat esp-reveal<?php echo ! empty( $s['highlight'] ) ? ' is-red' : ''; ?>">
							<span class="esp-mis__num" data-count="<?php echo esc_attr( $s['number'] ); ?>"><?php echo esc_html( $s['number'] ); ?></span>
							<span class="esp-mis__label"><?php esp_t( $s['label'] ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="esp-mis__body">
				<?php if ( $f['body'] ) : ?>
					<p class="esp-mis__text"><?php esp_t( $f['body'] ); ?></p>
				<?php endif; ?>
				<?php if ( $f['primary'] || $f['secondary'] ) : ?>
					<div class="esp-mis__btns">
						<?php echo esp_button( $f['primary'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
						<?php echo esp_button( $f['secondary'], array( 'variant' => 'outline-light', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $note['text'] ) ) : ?>
				<div class="esp-mis__note esp-reveal">
					<?php echo esp_icon( ! empty( $note['icon'] ) ? $note['icon'] : 'shield' ); // phpcs:ignore ?>
					<p><?php esp_t( $note['text'] ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
