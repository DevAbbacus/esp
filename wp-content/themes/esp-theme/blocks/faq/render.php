<?php
/**
 * FAQ section.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$items = array_values( array_filter( (array) $f['items'] ) );
$card  = (array) $f['card'];
$open  = '' === (string) $f['open'] || null === $f['open'] ? 1 : (int) $f['open'];
$uid   = 'faq-' . substr( md5( wp_json_encode( $items ) ), 0, 6 );
?>
<section<?php echo esp_section_attrs( $block, 'esp-faq', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-faq__grid">
		<div class="esp-faq__aside">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-faq__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( ! empty( $card['price'] ) ) : ?>
				<div class="esp-faq__card esp-reveal">
					<p class="esp-faq__card-label"><?php esp_t( $card['label'] ); ?></p>
					<p class="esp-faq__price"><?php esp_t( $card['price'] ); ?></p>
					<?php if ( ! empty( $card['items'] ) ) : ?>
						<ul class="esp-faq__list">
							<?php foreach ( (array) $card['items'] as $it ) : ?>
								<li><?php echo esp_icon( 'check-2' ); // phpcs:ignore ?><span><?php esp_t( $it['text'] ); ?></span></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<?php if ( ! empty( $card['note'] ) ) : ?>
						<p class="esp-faq__note"><?php esp_t( $card['note'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $items ) : ?>
			<div class="esp-faq__items" data-accordion<?php echo $f['single'] ? ' data-accordion-single' : ''; ?>>
				<?php foreach ( $items as $i => $q ) : ?>
					<?php
					$is_open = ( $i + 1 ) === $open;
					$id      = $uid . '-' . $i;
					?>
					<div class="esp-faq__item<?php echo $is_open ? ' is-open' : ''; ?>" data-acc-item>
						<h3 class="esp-faq__q">
							<button type="button" class="esp-faq__btn" id="<?php echo esc_attr( $id ); ?>-btn" aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $id ); ?>" data-acc-trigger>
								<span><?php esp_t( $q['question'] ); ?></span>
								<span class="esp-faq__toggle" aria-hidden="true">
									<?php echo esp_icon( 'plus-2', 'esp-faq__plus' ); // phpcs:ignore ?>
									<?php echo esp_icon( 'minus', 'esp-faq__minus' ); // phpcs:ignore ?>
								</span>
							</button>
						</h3>
						<div class="esp-faq__panel" id="<?php echo esc_attr( $id ); ?>" role="region" aria-labelledby="<?php echo esc_attr( $id ); ?>-btn">
							<div class="esp-faq__a"><?php echo esp_paras( $q['answer'] ); // phpcs:ignore ?></div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
