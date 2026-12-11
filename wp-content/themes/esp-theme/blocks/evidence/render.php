<?php
/**
 * Scientific evidence section.
 *
 * @package ESP
 * @var array $block
 */

$f      = esp_block_fields( $block );
$table  = (array) $f['table'];
$rows   = ! empty( $table['rows'] ) ? (array) $table['rows'] : array();
$labels = ! empty( $table['labels'] ) ? (array) $table['labels'] : array();
$limits = (array) $f['limits'];
$cols   = array(
	'left'  => array(),
	'right' => array(),
);
foreach ( array_values( array_filter( (array) $f['topics'] ) ) as $i => $t ) {
	$side            = ( isset( $t['column'] ) && 'right' === $t['column'] ) ? 'right' : ( ( isset( $t['column'] ) && 'left' === $t['column'] ) ? 'left' : ( $i % 2 ? 'right' : 'left' ) );
	$cols[ $side ][] = $t;
}
$labels = wp_parse_args(
	array_filter( $labels ),
	array(
		'study'  => __( 'Study', 'esp' ),
		'design' => __( 'Design', 'esp' ),
		'result' => __( 'Result', 'esp' ),
	)
);
?>
<section<?php echo esp_section_attrs( $block, 'esp-ev', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<?php if ( $f['title'] || $f['text'] ) : ?>
		<div class="esp-split-head">
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-split-head__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-split-head__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( $rows ) : ?>
			<div class="esp-ev__table esp-reveal">
				<div class="esp-ev__thead">
					<?php echo esp_icon( $table['icon'] ? $table['icon'] : 'chart', 'esp-ev__thead-icon' ); // phpcs:ignore ?>
					<h3 class="esp-ev__thead-title"><?php esp_t( $table['title'] ); ?></h3>
					<?php if ( ! empty( $table['chip'] ) ) : ?>
						<span class="esp-ev__chip"><?php esp_t( $table['chip'] ); ?></span>
					<?php endif; ?>
				</div>
				<div class="esp-ev__grid" role="table" aria-label="<?php echo esc_attr( wp_strip_all_tags( (string) $table['title'] ) ); ?>">
					<div class="esp-ev__row esp-ev__row--head" role="row">
						<span role="columnheader"><?php echo esc_html( $labels['study'] ); ?></span>
						<span role="columnheader"><?php echo esc_html( $labels['design'] ); ?></span>
						<span role="columnheader"><?php echo esc_html( $labels['result'] ); ?></span>
					</div>
					<?php foreach ( $rows as $r ) : ?>
						<div class="esp-ev__row" role="row">
							<div class="esp-ev__study" role="cell">
								<p class="esp-ev__author"><?php esp_t( $r['author'] ); ?></p>
								<p class="esp-ev__journal"><?php esp_t( $r['journal'] ); ?></p>
								<?php if ( ! empty( $r['url'] ) ) : ?>
									<a class="esp-ev__src" href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener"><?php echo esp_icon( 'ext' ); // phpcs:ignore ?><span><?php esc_html_e( 'Source', 'esp' ); ?></span><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'esp' ); ?></span></a>
								<?php endif; ?>
							</div>
							<p class="esp-ev__design" role="cell" data-label="<?php echo esc_attr( $labels['design'] ); ?>"><?php esp_t( $r['design'] ); ?></p>
							<p class="esp-ev__result" role="cell" data-label="<?php echo esc_attr( $labels['result'] ); ?>"><?php esp_t( $r['result'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( $cols['left'] || $cols['right'] ) : ?>
			<div class="esp-ev__topics">
				<?php foreach ( $cols as $side => $items ) : ?>
					<div class="esp-ev__col esp-ev__col--<?php echo esc_attr( $side ); ?>">
						<?php foreach ( $items as $t ) : ?>
							<article class="esp-ev__card esp-reveal">
								<div class="esp-ev__card-head">
									<span class="esp-ev__tile"><?php echo esp_icon( $t['icon'] ); // phpcs:ignore ?></span>
									<h3 class="esp-ev__card-title"><?php esp_t( $t['title'] ); ?></h3>
								</div>
								<?php foreach ( (array) $t['entries'] as $e ) : ?>
									<div class="esp-ev__entry">
										<p class="esp-ev__entry-title"><?php esp_t( $e['title'] ); ?></p>
										<p class="esp-ev__entry-text"><?php esp_t( $e['text'] ); ?></p>
									</div>
								<?php endforeach; ?>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $limits['title'] ) ) : ?>
			<div class="esp-ev__limits esp-reveal">
				<?php echo esp_icon( ! empty( $limits['icon'] ) ? $limits['icon'] : 'alert-2', 'esp-ev__limits-icon' ); // phpcs:ignore ?>
				<div class="esp-ev__limits-body">
					<h3 class="esp-ev__limits-title"><?php esp_t( $limits['title'] ); ?></h3>
					<p class="esp-ev__limits-text"><?php esp_t( $limits['text'] ); ?></p>
				</div>
				<?php echo esp_button( $limits['button'], array( 'variant' => 'navy', 'icon_before' => 'download', 'class' => 'esp-ev__limits-btn' ) ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>
	</div>
</section>
