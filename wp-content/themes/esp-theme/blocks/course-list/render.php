<?php
/**
 * Course calendar.
 *
 * @package ESP
 * @var array $block
 */

$f        = esp_block_fields( $block );
$cat_set  = array_filter( (array) $f['categories'] );
$limit    = (int) $f['limit'];
$picked   = array_filter( (array) ( isset( $f['courses'] ) ? $f['courses'] : array() ) );
$courses  = $picked
	? esp_get_courses( array( 'slugs' => $picked ) )
	: esp_get_courses(
		array(
			'category' => $cat_set ? $cat_set : $f['category'],
			'limit'    => $f['exclude_current'] ? 0 : $limit,
		)
	);
if ( ! $picked && $f['exclude_current'] && get_the_ID() ) {
	$current_id = (int) get_the_ID();
	$here       = untrailingslashit( (string) get_permalink( $current_id ) );
	$courses    = array_values(
		array_filter(
			$courses,
			function ( $c ) use ( $current_id, $here ) {
				if ( (int) $c['id'] === $current_id ) {
					return false;
				}
				$l = ! empty( $c['page'] ) ? esp_link( $c['page'] ) : array( 'url' => get_permalink( $c['id'] ) );
				return ! $l || untrailingslashit( $l['url'] ) !== $here;
			}
		)
	);
	if ( $limit > 0 ) {
		$courses = array_slice( $courses, 0, $limit );
	}
}
$cats     = esp_course_categories();
$statuses = esp_course_statuses();
$notice   = (array) $f['notice'];
$hist     = (array) $f['history'];
$present  = array_unique( wp_list_pluck( $courses, 'category' ) );
?>
<section<?php echo esp_section_attrs( $block, 'esp-cal', $f ); // phpcs:ignore ?>>
	<div class="esp-container">
		<div class="esp-cal__head">
			<div>
				<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
				<h2 class="esp-h2 esp-cal__title"><?php esp_t( $f['title'] ); ?></h2>
			</div>
			<?php if ( $f['button'] ) : ?>
				<?php echo esp_button( $f['button'], array( 'variant' => 'outline', 'icon_after' => 'arrow-navy', 'class' => 'esp-btn--sm' ) ); // phpcs:ignore ?>
			<?php endif; ?>
			<?php if ( $f['filters'] && ! $f['category'] && ! $cat_set ) : ?>
				<div class="esp-cal__filters" role="toolbar" aria-label="<?php esc_attr_e( 'Filter courses', 'esp' ); ?>">
					<button type="button" class="esp-filter is-active" data-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'esp' ); ?></button>
					<?php foreach ( $cats as $k => $label ) : ?>
						<?php
						if ( 'mission' === $k ) {
							$label = __( 'Missions', 'esp' );
						}
						?>
						<button type="button" class="esp-filter" data-filter="<?php echo esc_attr( $k ); ?>" aria-pressed="false"<?php echo in_array( $k, $present, true ) ? '' : ' disabled'; ?>><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="esp-cal__list" data-esp-filter-list aria-live="polite">
			<?php if ( ! $courses ) : ?>
				<p class="esp-cal__empty"><?php esc_html_e( 'New dates will be published soon.', 'esp' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $courses as $c ) : ?>
				<?php
				$is_open  = 'open' === $c['status'];
				$label    = $c['cta'] ? $c['cta'] : ( $is_open ? __( 'Apply', 'esp' ) : __( 'Pre-register', 'esp' ) );
				$featured = ! empty( $c['featured'] );
				$page     = esp_link( $c['page'] );
				if ( ! $page && ! empty( $c['id'] ) ) {
					$permalink = get_permalink( $c['id'] );
					if ( $permalink ) {
						$page = array(
							'url'    => $permalink,
							'title'  => $c['title'],
							'target' => '',
						);
					}
				}
				?>
				<article class="esp-event<?php echo $featured ? ' is-featured' : ''; ?>" data-cat="<?php echo esc_attr( $c['category'] ); ?>">
					<div class="esp-event__date">
						<span class="esp-event__day"><?php echo esc_html( $c['day'] ); ?></span>
						<span class="esp-event__month"><?php echo esc_html( $c['month'] ); ?></span>
					</div>
					<div class="esp-event__main">
						<div class="esp-event__tags">
							<span class="esp-tag esp-tag--<?php echo esc_attr( $c['category'] ); ?>"><?php echo esc_html( isset( $cats[ $c['category'] ] ) ? $cats[ $c['category'] ] : '' ); ?></span>
							<span class="esp-tag esp-tag--<?php echo esc_attr( $c['status'] ); ?>"><?php echo esc_html( isset( $statuses[ $c['status'] ] ) ? $statuses[ $c['status'] ] : '' ); ?></span>
						</div>
						<h3 class="esp-event__title">
							<?php if ( $page ) : ?>
								<a<?php echo esp_link_attrs( $page ); // phpcs:ignore ?>><?php echo esc_html( $c['title'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $c['title'] ); ?>
							<?php endif; ?>
						</h3>
					</div>
					<p class="esp-event__meta"><?php echo esp_icon( 'pin-ink' ); // phpcs:ignore ?><span><?php echo esc_html( $c['location'] ); ?></span></p>
					<p class="esp-event__meta"><?php echo esp_icon( 'globe-ink' ); // phpcs:ignore ?><span><?php echo esc_html( $c['language'] ); ?></span></p>
					<div class="esp-event__cta">
						<?php if ( 'full' !== $c['status'] ) : ?>
							<a class="esp-btn esp-btn--sm <?php echo $featured ? 'esp-btn--primary' : 'esp-btn--outline'; ?>" href="<?php echo esc_url( esp_course_apply_url( $c ) ); ?>">
								<span><?php echo esc_html( $label ); ?></span><?php echo esp_icon( $featured ? 'arrow-white-17' : 'arrow-navy' ); // phpcs:ignore ?>
							</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
			<p class="esp-cal__empty" data-esp-filter-empty hidden><?php esc_html_e( 'No dates in this category at the moment.', 'esp' ); ?></p>
		</div>

		<?php if ( ! empty( $notice['text'] ) ) : ?>
			<div class="esp-cal__notice">
				<?php echo esp_icon( 'info' ); // phpcs:ignore ?>
				<p><strong><?php esp_t( $notice['label'] ); ?></strong> <?php esp_t( $notice['text'] ); ?></p>
			</div>
		<?php endif; ?>
		<?php if ( $f['info'] ) : ?>
			<p class="esp-cal__info"><?php echo esp_icon( 'users-red' ); // phpcs:ignore ?><span><?php esp_t( $f['info'] ); ?></span></p>
		<?php endif; ?>

		<?php if ( ! empty( $hist['places'] ) ) : ?>
			<div class="esp-cal__history esp-reveal">
				<h3 class="esp-cal__history-title"><?php echo esp_icon( 'history' ); // phpcs:ignore ?><?php esp_t( $hist['title'] ); ?></h3>
				<ul class="esp-cal__places">
					<?php foreach ( (array) $hist['places'] as $p ) : ?>
						<li class="esp-chip esp-chip--dark esp-chip--sm"><?php echo esp_icon( 'pin-coral-14' ); // phpcs:ignore ?><?php echo esc_html( $p['text'] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( ! empty( $hist['footnote'] ) ) : ?>
					<p class="esp-cal__footnote"><?php esp_t( $hist['footnote'] ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
