<?php
/**
 * Key figures.
 *
 * @package ESP
 * @var array $block
 */

$f    = esp_block_fields( $block );
$link = esp_link( $f['link'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-figures esp-dark', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-figures__stats">
			<?php foreach ( (array) $f['stats'] as $s ) : ?>
				<div class="esp-figures__stat esp-reveal">
					<p class="esp-figures__num" data-count="<?php echo esc_attr( $s['number'] ); ?>"><?php echo esc_html( $s['number'] ); ?></p>
					<span class="esp-figures__bar" aria-hidden="true"></span>
					<p class="esp-figures__text"><?php esp_t( $s['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
			<?php if ( $link ) : ?>
				<div class="esp-figures__stat esp-figures__stat--link esp-reveal">
					<div class="esp-figures__icon"><?php echo esp_icon( $f['link_icon'] ); // phpcs:ignore ?></div>
					<span class="esp-figures__bar" aria-hidden="true"></span>
					<a class="esp-figures__link"<?php echo esp_link_attrs( $link ); // phpcs:ignore ?>><?php esp_t( $link['title'] ); ?></a>
				</div>
			<?php endif; ?>
		</div>

		<div class="esp-figures__countries">
			<div class="esp-figures__col">
				<p class="esp-figures__label"><?php esp_t( $f['taught_label'] ); ?></p>
				<ul class="esp-figures__chips">
					<?php foreach ( (array) $f['taught'] as $c ) : ?>
						<li class="esp-chip esp-chip--dark"><?php echo esp_icon( 'pin-coral' ); // phpcs:ignore ?><?php echo esc_html( $c['name'] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $f['note'] ) : ?>
					<p class="esp-figures__note"><?php esp_t( $f['note'] ); ?></p>
				<?php endif; ?>
			</div>
			<div class="esp-figures__col esp-figures__col--side">
				<p class="esp-figures__label"><?php esp_t( $f['upcoming_label'] ); ?></p>
				<ul class="esp-figures__chips">
					<?php foreach ( (array) $f['upcoming'] as $c ) : ?>
						<li class="esp-chip esp-chip--white"><?php echo esp_icon( 'sparkle' ); // phpcs:ignore ?><?php echo esc_html( $c['name'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>
</section>
