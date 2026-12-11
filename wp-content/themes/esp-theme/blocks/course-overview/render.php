<?php
/**
 * Course overview + booking card.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$b     = (array) $f['booking'];
$b     = wp_parse_args( $b, array_fill_keys( array( 'label', 'day', 'month', 'date_text', 'venue', 'price', 'price_label', 'items', 'small', 'apply', 'calendar', 'start', 'end', 'address', 'timezone', 'note', 'note_icon', 'secondary' ), '' ) );
$list  = esp_lines( $f['list'] );
$themes = array_values( array_filter( (array) $f['themes'], function ( $t ) {
	return ! empty( $t['title'] ) || ! empty( $t['text'] );
} ) );
$chips = esp_lines( $f['chips'] );
$incl  = esp_lines( $b['items'] );
$ics   = '';
$utc   = array();
if ( $b['calendar'] && $b['start'] ) {
	try {
		$tz      = new DateTimeZone( ! empty( $b['timezone'] ) ? $b['timezone'] : 'Europe/Rome' );
		$start   = new DateTime( $b['start'], $tz );
		$end     = new DateTime( $b['end'] ? $b['end'] : $b['start'], $tz );
		if ( $end <= $start ) {
			$end = ( clone $start )->modify( '+1 hour' );
		}
		$gmt     = new DateTimeZone( 'UTC' );
		$utc     = array(
			'start' => $start->setTimezone( $gmt )->format( 'Ymd\THis\Z' ),
			'end'   => $end->setTimezone( $gmt )->format( 'Ymd\THis\Z' ),
		);
		$ics     = add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => rawurlencode( wp_strip_all_tags( get_the_title() ) ),
				'dates'    => $utc['start'] . '/' . $utc['end'],
				'location' => rawurlencode( $b['address'] ? $b['address'] : $b['venue'] ),
				'details'  => rawurlencode( get_permalink() ),
			),
			'https://calendar.google.com/calendar/render'
		);
	} catch ( Exception $e ) {
		$ics = '';
	}
}
?>
<section<?php echo esp_section_attrs( $block, 'esp-cov', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-cov__grid">
		<div class="esp-cov__body">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-cov__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<div class="esp-cov__text"><?php echo esp_paras( $f['text'] ); // phpcs:ignore ?></div>
			<?php endif; ?>
			<?php if ( $themes ) : ?>
				<ol class="esp-cov__themes">
					<?php foreach ( $themes as $i => $t ) : ?>
						<li class="esp-cov__theme">
							<span class="esp-cov__theme-no" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
							<span class="esp-cov__theme-body">
								<?php if ( ! empty( $t['title'] ) ) : ?>
									<b><?php esp_t( $t['title'] ); ?></b>
								<?php endif; ?>
								<?php if ( ! empty( $t['text'] ) ) : ?>
									<span><?php esp_t( $t['text'] ); ?></span>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
			<?php if ( $list ) : ?>
				<div class="esp-cov__box">
					<?php if ( $f['list_title'] ) : ?>
						<h3 class="esp-cov__h3"><?php esp_t( $f['list_title'] ); ?></h3>
					<?php endif; ?>
					<ul class="esp-cov__list">
						<?php foreach ( $list as $li ) : ?>
							<li><?php echo esp_icon( 'check-red' ); // phpcs:ignore ?><span><?php esp_t( $li ); ?></span></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<?php if ( $chips ) : ?>
				<?php if ( $f['chips_title'] ) : ?>
					<h3 class="esp-cov__h3"><?php esp_t( $f['chips_title'] ); ?></h3>
				<?php endif; ?>
				<ul class="esp-cov__chips">
					<?php foreach ( $chips as $c ) : ?>
						<li><?php esp_t( $c ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<aside class="esp-cov__card" aria-label="<?php esc_attr_e( 'Booking', 'esp' ); ?>">
			<?php if ( $b['label'] ) : ?>
				<p class="esp-cov__label"><?php esp_t( $b['label'] ); ?></p>
			<?php endif; ?>
			<?php if ( $b['day'] || $b['date_text'] ) : ?>
				<div class="esp-cov__date">
					<?php if ( $b['day'] ) : ?>
						<span class="esp-cov__dblock"><b><?php echo esc_html( $b['day'] ); ?></b><small><?php echo esc_html( $b['month'] ); ?></small></span>
					<?php endif; ?>
					<span class="esp-cov__dtext"><b><?php esp_t( $b['date_text'] ); ?></b><small><?php esp_t( $b['venue'] ); ?></small></span>
				</div>
			<?php endif; ?>
			<?php if ( $b['price'] ) : ?>
				<p class="esp-cov__price<?php echo preg_match( '/\d/', $b['price'] ) ? '' : ' is-text'; ?>"><b><?php echo esc_html( $b['price'] ); ?></b><small><?php esp_t( $b['price_label'] ); ?></small></p>
			<?php endif; ?>
			<?php if ( $incl ) : ?>
				<ul class="esp-cov__incl">
					<?php foreach ( $incl as $li ) : ?>
						<li><?php echo esp_icon( 'check-white' ); // phpcs:ignore ?><span><?php esp_t( $li ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $b['small'] ) : ?>
				<p class="esp-cov__small"><?php esp_t( $b['small'] ); ?></p>
			<?php endif; ?>
			<?php echo esp_button( $b['apply'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white', 'class' => 'esp-btn--block' ) ); // phpcs:ignore ?>
			<?php echo esp_button( $b['secondary'], array( 'variant' => 'outline-light', 'class' => 'esp-btn--block' ) ); // phpcs:ignore ?>
			<?php if ( $b['calendar'] && function_exists( 'esp_render_add_to_calendar' ) ) : ?>
				<?php
				$cal_links = array();
				if ( $b['start'] ) {
					$cal_course = array(
						'id'         => get_the_ID(),
						'title'      => wp_strip_all_tags( get_the_title() ),
						'start_date' => substr( trim( (string) $b['start'] ), 0, 10 ),
						'end_date'   => $b['end'] ? substr( trim( (string) $b['end'] ), 0, 10 ) : substr( trim( (string) $b['start'] ), 0, 10 ),
						'location'   => $b['address'] ? $b['address'] : $b['venue'],
					);
					$cal_links = esp_course_calendar_links( $cal_course );
				}
				echo esp_render_add_to_calendar(
					get_the_ID(),
					array(
						'label'     => $b['calendar'],
						'btn_class' => 'esp-btn esp-btn--outline-light esp-btn--block',
						'icon'      => 'calendar-white',
						'block'     => true,
						'links'     => $cal_links,
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			<?php endif; ?>
			<?php if ( $b['note'] ) : ?>
				<p class="esp-cov__note"><?php echo esp_icon( 'mail' === $b['note_icon'] ? 'mail-coral' : 'users-coral' ); // phpcs:ignore ?><span><?php echo make_clickable( esp_kses( $b['note'] ) ); // phpcs:ignore ?></span></p>
			<?php endif; ?>
		</aside>
	</div>
</section>
