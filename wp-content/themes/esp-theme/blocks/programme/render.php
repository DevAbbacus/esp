<?php
/**
 * Course programme.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$days  = array_values( array_filter( (array) $f['days'] ) );
$types = array(
	'theory'   => __( 'Theory', 'esp' ),
	'workshop' => __( 'Workshop', 'esp' ),
	'live'     => __( 'Live treatment', 'esp' ),
	'exam'     => __( 'Exam', 'esp' ),
	'talk'     => __( 'Talk', 'esp' ),
	'lectures' => __( 'Lectures', 'esp' ),
	'social'   => __( 'Social', 'esp' ),
	'welcome'  => __( 'Welcome', 'esp' ),
);
$used    = array();
$is_rich = false;
foreach ( $days as $d ) {
	foreach ( (array) ( isset( $d['sessions'] ) ? $d['sessions'] : array() ) as $s ) {
		if ( ! empty( $s['type'] ) ) {
			$used[ $s['type'] ] = true;
		}
		if ( ! empty( $s['talks'] ) ) {
			$is_rich = true;
		}
	}
}
?>
<section<?php echo esp_section_attrs( $block, 'esp-prog', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-prog__head">
			<div>
				<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
				<?php if ( $f['title'] ) : ?>
					<h2 class="esp-h2 esp-prog__title"><?php esp_t( $f['title'] ); ?></h2>
				<?php endif; ?>
			</div>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-prog__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( ( null === $f['legend'] || $f['legend'] ) && $used ) : ?>
			<ul class="esp-prog__legend" aria-label="<?php esc_attr_e( 'Session types', 'esp' ); ?>">
				<?php foreach ( $types as $k => $label ) : ?>
					<?php if ( isset( $used[ $k ] ) ) : ?>
						<li class="esp-tag esp-tag--s-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( $days ) : ?>
			<div class="esp-prog__days<?php echo 1 === count( $days ) ? ' is-single' : ''; ?>">
				<?php foreach ( $days as $d ) : ?>
					<article class="esp-prog__day esp-reveal">
						<header class="esp-prog__day-head">
							<?php if ( ! empty( $d['label'] ) ) : ?>
								<p class="esp-prog__day-label"><?php esp_t( $d['label'] ); ?></p>
							<?php endif; ?>
							<h3 class="esp-prog__day-title"><?php esp_t( $d['title'] ); ?></h3>
						</header>
						<ol class="esp-prog__sessions">
							<?php foreach ( (array) ( isset( $d['sessions'] ) ? $d['sessions'] : array() ) as $s ) : ?>
								<?php
								$t     = ! empty( $s['type'] ) && isset( $types[ $s['type'] ] ) ? $s['type'] : '';
								$tag   = ! empty( $s['tag'] ) ? $s['tag'] : ( $t ? $types[ $t ] : '' );
								$talks = array();
								foreach ( esp_lines( isset( $s['talks'] ) ? $s['talks'] : '' ) as $line ) {
									$bits    = array_map( 'trim', explode( '|', $line, 2 ) );
									$talks[] = array( $bits[0], isset( $bits[1] ) ? $bits[1] : '' );
								}
								?>
								<li class="esp-prog__session<?php echo $t || $tag ? '' : ' is-break'; ?><?php echo $talks ? ' has-talks' : ''; ?><?php echo $is_rich ? ' is-rich' : ''; ?>">
									<span class="esp-prog__time"><?php echo esc_html( $s['time'] ); ?></span>
									<span class="esp-prog__what"><?php esp_t( $s['title'] ); ?></span>
									<?php if ( $tag ) : ?>
										<span class="esp-tag esp-tag--xs esp-tag--s-<?php echo esc_attr( $t ? $t : 'talk' ); ?>"><?php esp_t( $tag ); ?></span>
									<?php endif; ?>
									<?php if ( $talks ) : ?>
										<ul class="esp-prog__talks">
											<?php foreach ( $talks as $talk ) : ?>
												<li><span><?php esp_t( $talk[0] ); ?></span><?php if ( $talk[1] ) : ?><small><?php esp_t( $talk[1] ); ?></small><?php endif; ?></li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ol>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<?php if ( $f['footnote'] ) : ?>
			<p class="esp-prog__foot"><?php esp_t( $f['footnote'] ); ?></p>
		<?php endif; ?>
	</div>
</section>
