<?php
/**
 * Home hero.
 *
 * @package ESP
 * @var array $block
 */

$f    = esp_block_fields( $block );
$st   = (array) $f['sticker'];
$card = (array) $f['card'];
$primary   = $f['primary'];
$secondary = $f['secondary'];

if ( function_exists( 'esp_get_next_course' ) ) {
	$next = esp_get_next_course();
	if ( $next ) {
		$city      = esp_course_short_location( $next['location'] );
		$when      = trim( $next['day'] . ' ' . $next['month'] );
		$m_parts   = preg_split( '/\s+/', trim( (string) $next['month'] ) );
		$mon_short = ! empty( $m_parts[0] ) ? $m_parts[0] : '';
		$year      = ! empty( $m_parts[1] ) ? $m_parts[1] : ( $next['start_date'] ? substr( $next['start_date'], 0, 4 ) : '' );
		$apply_url = esp_course_apply_url( $next );
		$page_url  = esp_course_page_url( $next );

		$primary = array(
			'title'  => ! empty( $primary['title'] ) ? $primary['title'] : __( 'Apply', 'esp' ),
			'url'    => $apply_url,
			'target' => '',
		);
		$secondary = array(
			'title'  => sprintf(
				/* translators: 1: date, 2: city */
				__( 'Next course: %1$s%2$s', 'esp' ),
				$when,
				$city ? ', ' . $city : ''
			),
			'url'    => $page_url,
			'target' => '',
		);
		$card = array(
			'month'    => $mon_short,
			'days'     => $next['day'],
			'label'    => $year ? sprintf( __( 'NEXT COURSE · %s', 'esp' ), $year ) : __( 'NEXT COURSE', 'esp' ),
			'title'    => $next['title'],
			'location' => $next['location'],
			'language' => $next['language'],
			'link'     => array(
				'title'  => 'open' === $next['status'] ? __( 'Apply', 'esp' ) : __( 'Pre-register', 'esp' ),
				'url'    => $apply_url,
				'target' => '',
			),
		);
	}
}
?>
<section<?php echo esp_section_attrs( $block, 'esp-hero', $f ); // phpcs:ignore ?>>
	<div class="esp-hero__inner esp-container">
		<div class="esp-hero__content">
			<?php if ( $f['chip'] ) : ?>
				<p class="esp-chip esp-chip--caps esp-hero__chip"><?php esp_t( $f['chip'] ); ?></p>
			<?php endif; ?>
			<h1 class="esp-hero__title"><?php esp_t( $f['title'] ); ?></h1>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-hero__text"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
			<div class="esp-hero__actions">
				<?php
				echo esp_button( $primary, array( 'icon_after' => 'arrow-white' ) ); // phpcs:ignore
				echo esp_button( $secondary, array( 'variant' => 'outline', 'icon_before' => 'calendar-blue-18' ) ); // phpcs:ignore
				?>
			</div>
			<?php if ( $f['note'] ) : ?>
				<p class="esp-hero__note"><?php esp_t( $f['note'] ); ?></p>
			<?php endif; ?>
		</div>

		<div class="esp-hero__media" aria-hidden="false">
			<div class="esp-hero__photo esp-reveal">
				<?php echo esp_img( $f['image'], array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ); // phpcs:ignore ?>
			</div>
			<?php if ( $f['image_small'] ) : ?>
				<div class="esp-hero__photo-sm esp-reveal">
					<?php echo esp_img( $f['image_small'] ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $st['big'] ) ) : ?>
				<div class="esp-hero__sticker">
					<span class="esp-hero__sticker-top"><?php esp_t( $st['top'] ); ?></span>
					<span class="esp-hero__sticker-big"><?php esp_t( $st['big'] ); ?></span>
					<span class="esp-hero__sticker-bottom"><?php esp_t( $st['bottom'] ); ?></span>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $card['title'] ) ) : ?>
				<a class="esp-hero__card esp-reveal"<?php echo esp_link_attrs( $card['link'] ); // phpcs:ignore ?>>
					<span class="esp-date-block">
						<span class="esp-date-block__m"><?php esp_t( $card['month'] ); ?></span>
						<span class="esp-date-block__d"><?php esp_t( $card['days'] ); ?></span>
					</span>
					<span class="esp-hero__card-body">
						<span class="esp-hero__card-label"><?php esp_t( $card['label'] ); ?></span>
						<span class="esp-hero__card-title"><?php esp_t( $card['title'] ); ?></span>
						<span class="esp-hero__card-loc"><?php echo esp_icon( 'pin-grey' ); // phpcs:ignore ?><?php esp_t( $card['location'] ); ?></span>
					</span>
					<span class="esp-hero__card-foot">
						<span><?php esp_t( $card['language'] ); ?></span>
						<?php $cl = esp_link( $card['link'] ); ?>
						<span class="esp-hero__card-cta"><?php echo esc_html( $cl ? $cl['title'] : '' ); ?> →</span>
					</span>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>
