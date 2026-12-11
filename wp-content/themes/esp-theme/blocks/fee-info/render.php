<?php
/**
 * Fee and venue.
 *
 * @package ESP
 * @var array $block
 */

$f   = esp_block_fields( $block );
$in  = (array) $f['included'];
$out = (array) $f['excluded'];
$v   = wp_parse_args( (array) $f['venue'], array_fill_keys( array( 'label', 'name', 'address', 'map', 'link' ), '' ) );
$ml  = esp_link( $v['link'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-fee', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] ) : ?>
			<h2 class="esp-h2 esp-fee__title"><?php esp_t( $f['title'] ); ?></h2>
		<?php endif; ?>
		<div class="esp-fee__grid">
			<?php foreach ( array( 'in' => $in, 'out' => $out ) as $k => $card ) : ?>
				<?php $items = esp_lines( isset( $card['items'] ) ? $card['items'] : '' ); ?>
				<?php if ( $items ) : ?>
					<div class="esp-fee__card is-<?php echo esc_attr( $k ); ?> esp-reveal">
						<h3 class="esp-fee__card-title">
							<span class="esp-fee__mark" aria-hidden="true"><?php echo 'in' === $k ? esp_icon( 'check-green' ) : '✕'; // phpcs:ignore ?></span>
							<?php esp_t( $card['title'] ); ?>
						</h3>
						<ul class="esp-fee__list">
							<?php foreach ( $items as $li ) : ?>
								<li><?php esp_t( $li ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $v['name'] ) : ?>
				<div class="esp-fee__venue esp-reveal">
					<?php if ( $v['map'] ) : ?>
						<?php if ( $ml ) : ?>
							<a class="esp-fee__map"<?php echo esp_link_attrs( $ml ); // phpcs:ignore ?> tabindex="-1" aria-hidden="true"><?php echo esp_img( $v['map'], array(), 'large' ); // phpcs:ignore ?></a>
						<?php else : ?>
							<div class="esp-fee__map"><?php echo esp_img( $v['map'], array(), 'large' ); // phpcs:ignore ?></div>
						<?php endif; ?>
					<?php endif; ?>
					<div class="esp-fee__venue-body">
						<?php if ( $v['label'] ) : ?>
							<p class="esp-fee__venue-label"><?php esp_t( $v['label'] ); ?></p>
						<?php endif; ?>
						<h3 class="esp-fee__venue-name"><?php esp_t( $v['name'] ); ?></h3>
						<?php if ( $v['address'] ) : ?>
							<address class="esp-fee__address"><?php echo nl2br( esc_html( $v['address'] ) ); // phpcs:ignore ?></address>
						<?php endif; ?>
						<?php if ( $ml ) : ?>
							<a class="esp-fee__maplink"<?php echo esp_link_attrs( $ml ); // phpcs:ignore ?>><?php esp_t( $ml['title'] ); ?><?php echo esp_icon( 'arrow-red' ); // phpcs:ignore ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
