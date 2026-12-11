<?php
/**
 * Conditions / cases section.
 *
 * @package ESP
 * @var array $block
 */

$f       = esp_block_fields( $block );
$bg      = $f['background'] ? $f['background'] : 'white';
$style   = $f['case_style'] ? $f['case_style'] : 'numbered';
$cases   = array_filter( (array) $f['cases'] );
$ev      = (array) $f['evidence'];
$alert   = (array) $f['alert'];
$regions = array_filter( (array) $f['regions'] );
$boxes   = array_filter( (array) $f['boxes'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-cond is-' . $bg, $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] ) : ?>
			<h2 class="esp-h2 esp-cond__title"><?php esp_t( $f['title'] ); ?></h2>
		<?php endif; ?>
		<?php if ( $f['text'] ) : ?>
			<p class="esp-cond__text"><?php esp_t( $f['text'] ); ?></p>
		<?php endif; ?>

		<?php if ( $cases ) : ?>
			<div class="esp-cond__cases is-<?php echo esc_attr( $style ); ?>" style="--cols:<?php echo (int) count( $cases ); ?>">
				<?php foreach ( array_values( $cases ) as $i => $c ) : ?>
					<article class="esp-case esp-reveal">
						<div class="esp-case__head">
							<?php if ( 'quote' === $style ) : ?>
								<?php echo esp_icon( 'quote', 'esp-case__quote' ); // phpcs:ignore ?>
							<?php else : ?>
								<span class="esp-case__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
							<?php endif; ?>
							<h3 class="esp-case__title"><?php esp_t( $c['title'] ); ?></h3>
						</div>
						<p class="esp-case__text"><?php esp_t( $c['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $ev['title'] ) ) : ?>
			<div class="esp-cond__evidence">
				<div class="esp-cond__photo esp-reveal"><?php echo esp_img( $ev['image'] ); // phpcs:ignore ?></div>
				<div class="esp-cond__panel esp-reveal">
					<h3 class="esp-cond__panel-title"><?php esp_t( $ev['title'] ); ?></h3>
					<p class="esp-cond__panel-text"><?php esp_t( $ev['text'] ); ?></p>
					<?php foreach ( (array) $ev['studies'] as $s ) : ?>
						<div class="esp-study">
							<div class="esp-study__meta">
								<span class="esp-study__badge"><?php esp_t( $s['badge'] ); ?></span>
								<span class="esp-study__author"><?php esp_t( $s['author'] ); ?></span>
							</div>
							<p class="esp-study__text"><?php esp_t( $s['text'] ); ?></p>
						</div>
					<?php endforeach; ?>
					<?php if ( ! empty( $ev['conclusion'] ) ) : ?>
						<p class="esp-cond__conclusion"><?php esp_t( $ev['conclusion'] ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $alert['lead'] ) ) : ?>
			<div class="esp-cond__alert esp-reveal">
				<?php echo esp_icon( $alert['icon'] ? $alert['icon'] : 'alert', 'esp-cond__alert-icon' ); // phpcs:ignore ?>
				<div>
					<p class="esp-cond__alert-lead"><?php esp_t( $alert['lead'] ); ?></p>
					<?php if ( ! empty( $alert['text'] ) ) : ?>
						<p class="esp-cond__alert-text"><?php echo nl2br( esp_kses( $alert['text'] ) ); // phpcs:ignore ?></p>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $regions ) : ?>
			<?php if ( $f['regions_title'] ) : ?>
				<h3 class="esp-cond__subtitle"><?php esp_t( $f['regions_title'] ); ?></h3>
			<?php endif; ?>
			<div class="esp-cond__regions" style="--cols:<?php echo (int) count( $regions ); ?>">
				<?php foreach ( $regions as $r ) : ?>
					<article class="esp-region esp-reveal">
						<div class="esp-region__img"><?php echo esp_img( $r['image'], array( 'style' => 'object-position:' . ( $r['focus'] ? $r['focus'] : 'center' ) ) ); // phpcs:ignore ?></div>
						<div class="esp-region__body">
							<span class="esp-region__icon"><?php echo esp_icon( $r['icon'] ); // phpcs:ignore ?></span>
							<h4 class="esp-region__title"><?php esp_t( $r['title'] ); ?></h4>
							<p class="esp-region__text"><?php esp_t( $r['text'] ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $boxes ) : ?>
			<div class="esp-cond__boxes" style="--cols:<?php echo (int) count( $boxes ); ?>">
				<?php foreach ( $boxes as $b ) : ?>
					<article class="esp-box esp-reveal<?php echo ! empty( $b['dark'] ) ? ' is-dark' : ''; ?>">
						<div class="esp-box__head">
							<span class="esp-box__tile"><?php echo esp_icon( $b['icon'] ); // phpcs:ignore ?></span>
							<h3 class="esp-box__title"><?php esp_t( $b['title'] ); ?></h3>
						</div>
						<p class="esp-box__text"><?php esp_t( $b['text'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
