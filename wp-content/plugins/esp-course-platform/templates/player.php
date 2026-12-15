<?php
/**
 * Video player page. Override: your-theme/course-platform/player.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Frontend\Pages;
use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;

defined( 'ABSPATH' ) || exit;

$v    = $vars['video']; // English video: file, access, playlist position.
$show = $vars['shown'] ?? $v; // Same video in the visitor's language: title and text.
$auth = $vars['auth'];
$ok   = 'ok' === $auth['code'];
$list = $vars['playlist'];
$ids  = array_map( 'intval', array_column( $list, 'id' ) );
$pos  = array_search( (int) $v->ID, $ids, true );
$prev = ( false !== $pos && $pos > 0 ) ? $list[ $pos - 1 ] : null;
$next = ( false !== $pos && isset( $list[ $pos + 1 ] ) ) ? $list[ $pos + 1 ] : null;
$done = 0;
foreach ( $ids as $vid ) {
	$done += ! empty( $vars['progress'][ $vid ]['completed'] ) ? 1 : 0;
}
$pct        = $ids ? (int) round( $done / count( $ids ) * 100 ) : 0;
$instructor = get_post_meta( $v->ID, '_cp_instructor', true );
$chev       = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<div class="espcp espcp-watch-page espcp-wide">
	<nav class="espcp-crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'esp-course-platform' ); ?>">
		<a href="<?php echo esc_url( Pages::url( 'dashboard' ) ); ?>"><?php esc_html_e( 'My courses', 'esp-course-platform' ); ?></a>
		<?php if ( $vars['package'] ) : ?>
			<span aria-hidden="true">/</span>
			<a href="<?php echo esc_url( $vars['package']['url'] ); ?>"><?php echo esc_html( $vars['package']['title'] ); ?></a>
		<?php endif; ?>
		<span aria-hidden="true">/</span>
		<span aria-current="page"><?php echo esc_html( get_the_title( $show ) ); ?></span>
	</nav>

	<div class="espcp-watch">
		<div class="espcp-watch__main">
			<?php if ( $ok ) : ?>
				<div class="espcp-player" id="espcp-player" data-state="idle">
					<video id="espcp-video" playsinline preload="none" controls controlslist="nodownload noremoteplayback" disablepictureinpicture
						<?php if ( has_post_thumbnail( $v ) ) : ?>poster="<?php echo esc_url( get_the_post_thumbnail_url( $v, 'large' ) ); ?>"<?php endif; ?>
						aria-label="<?php echo esc_attr( get_the_title( $show ) ); ?>"></video>
					<div class="espcp-player__wm" aria-hidden="true"></div>
					<button type="button" class="espcp-player__start" id="espcp-start">
						<svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
						<span><?php esc_html_e( 'Play video', 'esp-course-platform' ); ?></span>
					</button>
					<div class="espcp-player__msg" id="espcp-player-msg" role="status" aria-live="polite"></div>
				</div>
				<div class="espcp-player__bar">
					<div class="espcp-player__settings">
						<label><span><?php esc_html_e( 'Quality', 'esp-course-platform' ); ?></span>
							<select id="espcp-quality" disabled><option value="-1"><?php esc_html_e( 'Auto', 'esp-course-platform' ); ?></option></select></label>
						<label><span><?php esc_html_e( 'Speed', 'esp-course-platform' ); ?></span>
							<select id="espcp-speed"><?php foreach ( array( '0.75', '1', '1.25', '1.5', '1.75', '2' ) as $sp ) : ?><option value="<?php echo esc_attr( $sp ); ?>" <?php selected( '1', $sp ); ?>><?php echo esc_html( $sp ); ?>×</option><?php endforeach; ?></select></label>
					</div>
					<div class="espcp-player__nav">
						<?php if ( $prev ) : ?>
							<a class="espcp-btn espcp-btn--ghost espcp-btn--sm" href="<?php echo esc_url( Pages::watch_url( (int) $prev['id'] ) ); ?>" rel="prev"><span class="espcp-flip"><?php echo $chev; // phpcs:ignore ?></span><?php esc_html_e( 'Previous', 'esp-course-platform' ); ?></a>
						<?php endif; ?>
						<?php if ( $next ) : ?>
							<a class="espcp-btn espcp-btn--sm" href="<?php echo esc_url( Pages::watch_url( (int) $next['id'] ) ); ?>" rel="next"><?php esc_html_e( 'Next lesson', 'esp-course-platform' ); ?><?php echo $chev; // phpcs:ignore ?></a>
						<?php endif; ?>
					</div>
				</div>
			<?php else : ?>
				<div class="espcp-player espcp-player--locked">
					<?php if ( has_post_thumbnail( $v ) ) : ?><?php echo get_the_post_thumbnail( $v, 'large', array( 'alt' => '' ) ); ?><?php endif; ?>
					<div class="espcp-player__locked">
						<span class="espcp-player__lockicon"><svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17 9V7a5 5 0 0 0-10 0v2H5v13h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg></span>
						<p>
							<?php
							if ( 'not_ready' === $auth['code'] ) {
								esc_html_e( 'This video is still being prepared. Please check back soon.', 'esp-course-platform' );
							} else {
								esc_html_e( 'Your access to this video has ended or has not started yet.', 'esp-course-platform' );
							}
							?>
						</p>
					</div>
				</div>
				<?php if ( $vars['offers'] ) : ?>
					<div class="espcp-offers">
						<h2 class="espcp-offers__title"><?php esc_html_e( 'Get access to this lesson', 'esp-course-platform' ); ?></h2>
						<ul role="list">
							<?php foreach ( $vars['offers'] as $o ) : ?>
								<li>
									<div>
										<a class="espcp-offers__name" href="<?php echo esc_url( $o['url'] ); ?>"><?php echo esc_html( $o['title'] ); ?></a>
										<span class="espcp-meta"><?php echo esc_html( Money::format( (int) $o['charge_minor'], $o['currency'] ) . ' · ' . Dates::label( (int) $o['duration_value'], $o['duration_unit'] ) ); ?></span>
									</div>
									<a class="espcp-btn espcp-btn--sm" href="<?php echo esc_url( Pages::checkout_url( (int) $o['id'] ) ); ?>"><?php esc_html_e( 'Buy or renew', 'esp-course-platform' ); ?></a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<div class="espcp-lesson">
				<?php if ( false !== $pos && $ids ) : ?>
					<p class="espcp-lesson__eyebrow">
						<?php
						/* translators: 1: lesson number, 2: total lessons. */
						echo esc_html( sprintf( __( 'Lesson %1$d of %2$d', 'esp-course-platform' ), $pos + 1, count( $ids ) ) );
						?>
					</p>
				<?php endif; ?>
				<h1 class="espcp-watch__title"><?php echo esc_html( get_the_title( $show ) ); ?></h1>
				<ul class="espcp-lesson__facts" role="list">
					<?php if ( $instructor ) : ?>
						<li><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="12" cy="8" r="4" fill="none" stroke="currentColor" stroke-width="2"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?php echo esc_html( $instructor ); ?></li>
					<?php endif; ?>
					<?php $dur = false !== $pos ? (int) $list[ $pos ]['duration'] : 0; ?>
					<?php if ( $dur ) : ?>
						<li><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 7v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><?php echo esc_html( Shortcodes::duration( $dur ) ); ?></li>
					<?php endif; ?>
					<?php if ( $ok && $vars['until'] ) : ?>
						<li><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
							<?php
							/* translators: %s: date. */
							echo esc_html( sprintf( __( 'Access until %s', 'esp-course-platform' ), Dates::display( $vars['until'] ) ) );
							?>
						</li>
					<?php endif; ?>
				</ul>
				<?php $espcp_body = (string) $show->post_content; $espcp_ex = has_excerpt( $show ) ? get_the_excerpt( $show ) : ''; ?>
				<?php if ( trim( $espcp_body ) ) : ?>
					<div class="espcp-lesson__body espcp-prose"><?php echo wp_kses_post( wpautop( $espcp_body ) ); ?></div>
				<?php elseif ( trim( $espcp_ex ) ) : ?>
					<div class="espcp-lesson__body espcp-prose"><p><?php echo esc_html( $espcp_ex ); ?></p></div>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $list ) : ?>
			<aside class="espcp-playlist" aria-label="<?php esc_attr_e( 'Videos in this package', 'esp-course-platform' ); ?>">
				<div class="espcp-playlist__head">
					<?php if ( $vars['package'] ) : ?><p class="espcp-playlist__title"><?php echo esc_html( $vars['package']['title'] ); ?></p><?php endif; ?>
					<p class="espcp-playlist__progress">
						<?php
						/* translators: 1: watched, 2: total. */
						echo esc_html( sprintf( __( '%1$d of %2$d watched', 'esp-course-platform' ), $done, count( $ids ) ) );
						?>
						<span><?php echo esc_html( $pct . '%' ); ?></span>
					</p>
					<span class="espcp-progress" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) $pct ); ?>%"></span></span>
				</div>
				<ol>
					<?php foreach ( $list as $i => $item ) : ?>
						<?php
						$pr      = $vars['progress'][ $item['id'] ] ?? null;
						$current = (int) $item['id'] === (int) $v->ID;
						$state   = $current ? 'current' : ( $pr && $pr['completed'] ? 'done' : 'todo' );
						?>
						<li>
							<a href="<?php echo esc_url( Pages::watch_url( (int) $item['id'] ) ); ?>" class="is-<?php echo esc_attr( $state ); ?>" <?php echo $current ? 'aria-current="page"' : ''; ?>>
								<span class="espcp-playlist__n" aria-hidden="true">
									<?php if ( 'done' === $state ) : ?>
										<svg viewBox="0 0 24 24" width="14" height="14"><path d="m5 12 5 5 9-10" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
									<?php elseif ( $current ) : ?>
										<svg viewBox="0 0 24 24" width="12" height="12"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
									<?php else : ?>
										<?php echo (int) $i + 1; ?>
									<?php endif; ?>
								</span>
								<span class="espcp-playlist__t"><?php echo esc_html( $item['title'] ); ?><?php if ( 'done' === $state ) : ?><span class="screen-reader-text"> (<?php esc_html_e( 'watched', 'esp-course-platform' ); ?>)</span><?php endif; ?></span>
								<span class="espcp-playlist__d"><?php echo esc_html( Shortcodes::duration( (int) $item['duration'] ) ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</aside>
		<?php endif; ?>
	</div>
</div>
