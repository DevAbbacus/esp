<?php
/**
 * Package catalogue: filters, grid, pagination. Override: your-theme/course-platform/packages.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;

defined( 'ABSPATH' ) || exit;

$f        = $vars['filters'];
$filtered = '' !== $f['q'] || '' !== $f['topic'] || '' !== $f['length'];
$from     = $vars['total'] ? ( $vars['page'] - 1 ) * $vars['per_page'] + 1 : 0;
$to       = min( $vars['total'], $vars['page'] * $vars['per_page'] );
$url      = static function ( array $args ) use ( $vars, $f ) {
	$q = array_filter(
		array_merge(
			array(
				'cp_q'      => $f['q'],
				'cp_topic'  => $f['topic'],
				'cp_length' => $f['length'],
				'cp_sort'   => $f['sort'],
			),
			$args
		),
		static fn( $v ) => '' !== $v && null !== $v && 1 !== $v
	);
	return add_query_arg( array_map( 'rawurlencode', $q ), $vars['base'] ) . '#espcp-catalogue';
};
?>
<div class="espcp espcp-packages espcp-wide" id="espcp-catalogue">
	<?php if ( ! $vars['all'] ) : ?>
		<p class="espcp-empty"><?php esc_html_e( 'No packages are available right now.', 'esp-course-platform' ); ?></p>
	<?php else : ?>
		<form class="espcp-filters" method="get" action="<?php echo esc_url( $vars['base'] ); ?>#espcp-catalogue" role="search" aria-label="<?php esc_attr_e( 'Filter packages', 'esp-course-platform' ); ?>">
			<div class="espcp-filters__search">
				<label class="screen-reader-text" for="espcp-f-q"><?php esc_html_e( 'Search packages', 'esp-course-platform' ); ?></label>
				<svg class="espcp-filters__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="11" cy="11" r="7" fill="none" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
				<input id="espcp-f-q" type="search" name="cp_q" value="<?php echo esc_attr( $f['q'] ); ?>" placeholder="<?php esc_attr_e( 'Search packages or lessons…', 'esp-course-platform' ); ?>">
			</div>
			<?php if ( $vars['topics'] ) : ?>
				<div class="espcp-filters__field">
					<label for="espcp-f-topic"><?php esc_html_e( 'Topic', 'esp-course-platform' ); ?></label>
					<select id="espcp-f-topic" name="cp_topic">
						<option value=""><?php esc_html_e( 'All topics', 'esp-course-platform' ); ?></option>
						<?php foreach ( $vars['topics'] as $slug => $name ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $f['topic'], $slug ); ?>><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<div class="espcp-filters__field">
				<label for="espcp-f-length"><?php esc_html_e( 'Access', 'esp-course-platform' ); ?></label>
				<select id="espcp-f-length" name="cp_length">
					<option value=""><?php esc_html_e( 'Any length', 'esp-course-platform' ); ?></option>
					<?php foreach ( $vars['lengths'] as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['length'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="espcp-filters__field">
				<label for="espcp-f-sort"><?php esc_html_e( 'Sort by', 'esp-course-platform' ); ?></label>
				<select id="espcp-f-sort" name="cp_sort">
					<?php foreach ( $vars['sorts'] as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $f['sort'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button type="submit" class="espcp-btn espcp-filters__go"><?php esc_html_e( 'Search', 'esp-course-platform' ); ?></button>
		</form>

		<div class="espcp-results" aria-live="polite">
			<p class="espcp-results__count">
				<?php
				if ( $vars['total'] ) {
					/* translators: 1: first shown, 2: last shown, 3: total. */
					echo esc_html( sprintf( _n( 'Showing %1$d–%2$d of %3$d package', 'Showing %1$d–%2$d of %3$d packages', $vars['total'], 'esp-course-platform' ), $from, $to, $vars['total'] ) );
				}
				?>
			</p>
			<?php if ( $filtered ) : ?>
				<a class="espcp-link" href="<?php echo esc_url( $vars['base'] . '#espcp-catalogue' ); ?>"><?php esc_html_e( 'Clear filters', 'esp-course-platform' ); ?></a>
			<?php endif; ?>
		</div>

		<?php if ( ! $vars['items'] ) : ?>
			<div class="espcp-noresults">
				<p class="espcp-h3"><?php esc_html_e( 'No packages match your search', 'esp-course-platform' ); ?></p>
				<p><?php esc_html_e( 'Try another topic or fewer filters.', 'esp-course-platform' ); ?></p>
				<a class="espcp-btn" href="<?php echo esc_url( $vars['base'] . '#espcp-catalogue' ); ?>"><?php esc_html_e( 'Show all packages', 'esp-course-platform' ); ?></a>
			</div>
		<?php else : ?>
			<ul class="espcp-grid" role="list">
				<?php foreach ( $vars['items'] as $i ) : ?>
					<?php
					$p      = $i['p'];
					$videos = $i['videos'];
					$total  = array_sum( array_column( $videos, 'duration' ) );
					?>
					<li class="espcp-card">
						<a class="espcp-card__media" href="<?php echo esc_url( $p['url'] ); ?>" tabindex="-1" aria-hidden="true">
							<?php if ( has_post_thumbnail( $p['display_id'] ?? $p['id'] ) ) : ?>
								<?php echo get_the_post_thumbnail( $p['display_id'] ?? $p['id'], 'medium_large', array( 'alt' => '' ) ); ?>
							<?php else : ?>
								<span class="espcp-card__placeholder"></span>
							<?php endif; ?>
							<span class="espcp-chip"><?php echo esc_html( Dates::label( (int) $p['duration_value'], $p['duration_unit'] ) ); ?></span>
							<?php if ( null !== $p['sale_minor'] ) : ?>
								<span class="espcp-chip espcp-chip--sale"><?php esc_html_e( 'Sale', 'esp-course-platform' ); ?></span>
							<?php endif; ?>
						</a>
						<div class="espcp-card__body">
							<?php if ( $i['topics'] ) : ?>
								<p class="espcp-card__topics"><?php echo esc_html( implode( ' · ', array_slice( array_values( $i['topics'] ), 0, 2 ) ) ); ?></p>
							<?php endif; ?>
							<h2 class="espcp-card__title"><a href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['title'] ); ?></a></h2>
							<?php if ( $p['excerpt'] ) : ?><p class="espcp-card__text"><?php echo esc_html( $p['excerpt'] ); ?></p><?php endif; ?>
							<p class="espcp-meta espcp-card__meta">
								<span>
								<?php
								/* translators: %d: number of videos. */
								echo esc_html( sprintf( _n( '%d video', '%d videos', count( $videos ), 'esp-course-platform' ), count( $videos ) ) );
								?>
								</span>
								<?php if ( $total ) : ?><span><?php echo esc_html( Shortcodes::total( $total ) ); ?></span><?php endif; ?>
							</p>
							<div class="espcp-card__foot">
								<p class="espcp-price">
									<?php if ( null !== $p['sale_minor'] ) : ?>
										<del><?php echo esc_html( Money::format( (int) $p['price_minor'], $p['currency'] ) ); ?></del>
									<?php endif; ?>
									<strong><?php echo esc_html( Money::format( (int) $p['charge_minor'], $p['currency'] ) ); ?></strong>
								</p>
								<a class="espcp-btn espcp-btn--sm" href="<?php echo esc_url( $p['url'] ); ?>">
									<?php esc_html_e( 'View package', 'esp-course-platform' ); ?>
									<span class="screen-reader-text">: <?php echo esc_html( $p['title'] ); ?></span>
								</a>
							</div>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( $vars['pages'] > 1 ) : ?>
				<nav class="espcp-pager" aria-label="<?php esc_attr_e( 'Packages pages', 'esp-course-platform' ); ?>">
					<?php if ( $vars['page'] > 1 ) : ?>
						<a class="espcp-pager__step" href="<?php echo esc_url( $url( array( 'cp_page' => $vars['page'] - 1 ) ) ); ?>" rel="prev"><span aria-hidden="true">‹</span> <?php esc_html_e( 'Previous', 'esp-course-platform' ); ?></a>
					<?php endif; ?>
					<ul role="list">
						<?php for ( $n = 1; $n <= $vars['pages']; $n++ ) : ?>
							<li>
								<?php if ( $n === $vars['page'] ) : ?>
									<span class="espcp-pager__num is-current" aria-current="page"><?php echo esc_html( (string) $n ); ?></span>
								<?php else : ?>
									<a class="espcp-pager__num" href="<?php echo esc_url( $url( array( 'cp_page' => $n ) ) ); ?>">
										<span class="screen-reader-text"><?php esc_html_e( 'Page', 'esp-course-platform' ); ?> </span><?php echo esc_html( (string) $n ); ?>
									</a>
								<?php endif; ?>
							</li>
						<?php endfor; ?>
					</ul>
					<?php if ( $vars['page'] < $vars['pages'] ) : ?>
						<a class="espcp-pager__step" href="<?php echo esc_url( $url( array( 'cp_page' => $vars['page'] + 1 ) ) ); ?>" rel="next"><?php esc_html_e( 'Next', 'esp-course-platform' ); ?> <span aria-hidden="true">›</span></a>
					<?php endif; ?>
				</nav>
			<?php endif; ?>
		<?php endif; ?>
	<?php endif; ?>
</div>
