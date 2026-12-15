<?php
/**
 * Customer dashboard. Override: your-theme/course-platform/dashboard.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Frontend\Pages;
use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;

defined( 'ABSPATH' ) || exit;

$b    = $vars['billing'];
$user = $vars['user'];
$tabs = array(
	'courses'  => array( __( 'My packages', 'esp-course-platform' ), count( $vars['packages'] ) ),
	'orders'   => array( __( 'Orders', 'esp-course-platform' ), count( $vars['orders'] ) ),
	'invoices' => array( __( 'Invoices', 'esp-course-platform' ), count( $vars['documents'] ) ),
	'profile'  => array( __( 'Profile', 'esp-course-platform' ), null ),
);
$remaining = static function ( string $until ): string {
	$s = Dates::seconds_until( $until );
	if ( $s <= 0 ) {
		return '';
	}
	$d = (int) ceil( $s / DAY_IN_SECONDS );
	/* translators: %d: days. */
	return sprintf( _n( '%d day left', '%d days left', $d, 'esp-course-platform' ), $d );
};
// Totals for the summary cards.
$active_n = 0;
$done_all = 0;
$vids_all = array();
$next_exp = '';
foreach ( $vars['packages'] as $row ) {
	if ( $row['summary']['active'] ) {
		++$active_n;
		$exp = (string) $row['summary']['expires_at'];
		if ( $exp && ( '' === $next_exp || $exp < $next_exp ) ) {
			$next_exp = $exp;
		}
		foreach ( $row['videos'] as $v ) {
			$vids_all[ (int) $v['id'] ] = true;
		}
	}
}
foreach ( array_keys( $vids_all ) as $vid ) {
	$done_all += ! empty( $vars['progress'][ $vid ]['completed'] ) ? 1 : 0;
}
$words    = preg_split( '/\s+/', trim( (string) $user->display_name ) );
$initials = strtoupper( mb_substr( $words[0] ?? '', 0, 1 ) . ( count( $words ) > 1 ? mb_substr( (string) end( $words ), 0, 1 ) : '' ) );
$play     = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>';
$lock     = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17 9V7a5 5 0 0 0-10 0v2H5v13h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg>';
$check    = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="m5 12 5 5 9-10" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$opened   = false; // First active package starts expanded.
?>
<div class="espcp espcp-dash espcp-wide">
	<section class="espcp-dash__hero" aria-label="<?php esc_attr_e( 'Account summary', 'esp-course-platform' ); ?>">
		<div class="espcp-dash__who">
			<span class="espcp-avatar" aria-hidden="true"><?php echo esc_html( $initials ?: '?' ); ?></span>
			<div>
				<p class="espcp-dash__hello">
					<?php
					/* translators: %s: name. */
					echo esc_html( sprintf( __( 'Welcome back, %s', 'esp-course-platform' ), $user->display_name ) );
					?>
				</p>
				<p class="espcp-meta"><?php echo esc_html( $user->user_email ); ?> · <a class="espcp-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Log out', 'esp-course-platform' ); ?></a></p>
			</div>
		</div>
		<dl class="espcp-stats">
			<div><dt><?php esc_html_e( 'Active packages', 'esp-course-platform' ); ?></dt><dd><?php echo esc_html( (string) $active_n ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Lessons watched', 'esp-course-platform' ); ?></dt><dd><?php echo esc_html( $done_all . ' / ' . count( $vids_all ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Next expiry', 'esp-course-platform' ); ?></dt><dd class="espcp-stats__small"><?php echo esc_html( $next_exp ? Dates::display( $next_exp ) : '—' ); ?></dd></div>
		</dl>
	</section>

	<?php if ( $vars['notice'] ) : ?><div class="espcp-alert espcp-alert--ok" role="status"><?php echo esc_html( $vars['notice'] ); ?></div><?php endif; ?>

	<div class="espcp-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Account sections', 'esp-course-platform' ); ?>">
		<?php $first = true; foreach ( $tabs as $key => $t ) : ?>
			<button type="button" role="tab" id="espcp-tab-<?php echo esc_attr( $key ); ?>" aria-controls="espcp-panel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $t[0] ); ?><?php if ( null !== $t[1] ) : ?> <span class="espcp-tabs__count"><?php echo esc_html( (string) $t[1] ); ?></span><?php endif; ?></button>
		<?php $first = false; endforeach; ?>
	</div>

	<section class="espcp-tabpanel" role="tabpanel" id="espcp-panel-courses" aria-labelledby="espcp-tab-courses" tabindex="0">
		<?php if ( $vars['continue'] ) : ?>
			<h2 class="espcp-dash__h"><?php esc_html_e( 'Continue watching', 'esp-course-platform' ); ?></h2>
			<ul class="espcp-continue" role="list">
				<?php foreach ( $vars['continue'] as $c ) : ?>
					<li>
						<a href="<?php echo esc_url( Pages::watch_url( $c['id'] ) ); ?>" class="espcp-continue__item">
							<span class="espcp-continue__thumb"><?php if ( $c['thumbnail'] ) : ?><img src="<?php echo esc_url( $c['thumbnail'] ); ?>" alt="" loading="lazy"><?php endif; ?><span class="espcp-continue__play"><?php echo $play; // phpcs:ignore ?></span></span>
							<span class="espcp-continue__title"><?php echo esc_html( $c['title'] ); ?></span>
							<span class="espcp-progress" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) ( $c['duration'] ? min( 100, round( $c['position'] / $c['duration'] * 100 ) ) : 0 ) ); ?>%"></span></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<?php if ( ! $vars['packages'] ) : ?>
			<div class="espcp-noresults">
				<p class="espcp-h3"><?php esc_html_e( 'You have no packages yet', 'esp-course-platform' ); ?></p>
				<p><?php esc_html_e( 'Choose a package to start watching. Access starts as soon as your payment is confirmed.', 'esp-course-platform' ); ?></p>
				<a class="espcp-btn" href="<?php echo esc_url( Pages::url( 'packages' ) ); ?>"><?php esc_html_e( 'Browse packages', 'esp-course-platform' ); ?></a>
			</div>
		<?php else : ?>
			<h2 class="espcp-dash__h"><?php esc_html_e( 'Your packages', 'esp-course-platform' ); ?></h2>

		<?php foreach ( $vars['packages'] as $row ) : ?>
			<?php
			$p      = $row['package'];
			$s      = $row['summary'];
			$videos = $row['videos'];
			$done   = 0;
			$resume = null;
			foreach ( $videos as $v ) {
				$c     = ! empty( $vars['progress'][ $v['id'] ]['completed'] );
				$done += $c ? 1 : 0;
				if ( ! $c && ! $resume && $v['ready'] ) {
					$resume = $v;
				}
			}
			$resume = $resume ?: ( $videos[0] ?? null );
			$pct    = $videos ? (int) round( $done / count( $videos ) * 100 ) : 0;
			$open   = $s['active'] && ! $opened;
			$opened = $opened || $open;
			?>
			<article class="espcp-mypkg <?php echo $s['active'] ? 'is-active' : 'is-expired'; ?>">
				<div class="espcp-mypkg__head">
					<a class="espcp-mypkg__cover" href="<?php echo esc_url( $p['url'] ); ?>" tabindex="-1" aria-hidden="true">
						<?php if ( has_post_thumbnail( $p['display_id'] ?? $p['id'] ) ) : ?><?php echo get_the_post_thumbnail( $p['display_id'] ?? $p['id'], 'medium', array( 'alt' => '' ) ); ?><?php else : ?><span class="espcp-card__placeholder"></span><?php endif; ?>
					</a>
					<div class="espcp-mypkg__info">
						<p class="espcp-mypkg__status">
							<?php if ( $s['active'] ) : ?>
								<span class="espcp-badge espcp-badge--ok"><?php esc_html_e( 'Active', 'esp-course-platform' ); ?></span>
								<?php
								/* translators: 1: date, 2: remaining. */
								echo esc_html( sprintf( __( 'Until %1$s · %2$s', 'esp-course-platform' ), Dates::display( $s['expires_at'] ), $remaining( (string) $s['expires_at'] ) ) );
								?>
							<?php elseif ( $s['expires_at'] ) : ?>
								<span class="espcp-badge"><?php esc_html_e( 'Starts soon', 'esp-course-platform' ); ?></span>
								<?php echo esc_html( Dates::display( $s['starts_at'] ) ); ?>
							<?php else : ?>
								<span class="espcp-badge espcp-badge--off"><?php esc_html_e( 'Expired', 'esp-course-platform' ); ?></span>
								<?php
								if ( $s['last_expired'] ) {
									/* translators: %s: date. */
									echo esc_html( sprintf( __( 'Ended %s', 'esp-course-platform' ), Dates::display( $s['last_expired'] ) ) );
								}
								?>
							<?php endif; ?>
						</p>
						<h3 class="espcp-mypkg__title"><a href="<?php echo esc_url( $p['url'] ); ?>"><?php echo esc_html( $p['title'] ); ?></a></h3>
						<div class="espcp-mypkg__progress">
							<span class="espcp-progress" aria-hidden="true"><span style="width:<?php echo esc_attr( (string) $pct ); ?>%"></span></span>
							<span class="espcp-meta">
								<?php
								/* translators: 1: done, 2: total, 3: percent. */
								echo esc_html( sprintf( __( '%1$d of %2$d lessons watched · %3$d%%', 'esp-course-platform' ), $done, count( $videos ), $pct ) );
								?>
							</span>
						</div>
					</div>
					<div class="espcp-mypkg__actions">
						<?php if ( $s['active'] && $resume ) : ?>
							<a class="espcp-btn espcp-btn--sm" href="<?php echo esc_url( Pages::watch_url( (int) $resume['id'] ) ); ?>"><?php echo $play; // phpcs:ignore ?><?php echo esc_html( $done ? __( 'Continue', 'esp-course-platform' ) : __( 'Start watching', 'esp-course-platform' ) ); ?></a>
						<?php endif; ?>
						<?php if ( Packages::is_purchasable( $p ) ) : ?>
							<a class="espcp-btn espcp-btn--sm <?php echo $s['active'] ? 'espcp-btn--ghost' : ''; ?>" href="<?php echo esc_url( Pages::checkout_url( (int) $p['id'] ) ); ?>"><?php echo esc_html( $s['active'] ? __( 'Extend access', 'esp-course-platform' ) : __( 'Renew', 'esp-course-platform' ) ); ?></a>
						<?php endif; ?>
					</div>
				</div>
				<details class="espcp-mypkg__lessons" <?php echo $open ? 'open' : ''; ?>>
					<summary>
						<?php
						/* translators: %d: lessons. */
						echo esc_html( sprintf( _n( '%d lesson', '%d lessons', count( $videos ), 'esp-course-platform' ), count( $videos ) ) );
						?>
					</summary>
					<ol class="espcp-videolist">
						<?php foreach ( $videos as $i => $v ) : ?>
							<?php
							$pr  = $vars['progress'][ $v['id'] ] ?? null;
							$can = $s['active'] && $v['ready'];
							?>
							<li class="espcp-videolist__item<?php echo $pr && $pr['completed'] ? ' is-done' : ''; ?>">
								<span class="espcp-videolist__n" aria-hidden="true"><?php echo $pr && $pr['completed'] ? $check : (int) $i + 1; // phpcs:ignore ?></span>
								<span class="espcp-videolist__thumb"><?php if ( $v['thumbnail'] ) : ?><img src="<?php echo esc_url( $v['thumbnail'] ); ?>" alt="" loading="lazy"><?php endif; ?></span>
								<span class="espcp-videolist__title">
									<?php if ( $can ) : ?><a href="<?php echo esc_url( Pages::watch_url( (int) $v['id'] ) ); ?>"><?php echo esc_html( $v['title'] ); ?></a><?php else : ?><?php echo esc_html( $v['title'] ); ?><?php endif; ?>
									<?php if ( $pr && $pr['completed'] ) : ?><span class="espcp-badge espcp-badge--ok"><?php esc_html_e( 'Watched', 'esp-course-platform' ); ?></span><?php elseif ( $pr && $pr['position_s'] > 5 ) : ?><span class="espcp-badge"><?php esc_html_e( 'In progress', 'esp-course-platform' ); ?></span><?php endif; ?>
								</span>
								<span class="espcp-videolist__meta"><?php echo esc_html( Shortcodes::duration( (int) $v['duration'] ) ); ?></span>
								<?php if ( $can ) : ?>
									<a class="espcp-videolist__play" href="<?php echo esc_url( Pages::watch_url( (int) $v['id'] ) ); ?>"><?php echo $play; // phpcs:ignore ?><span class="screen-reader-text"><?php esc_html_e( 'Watch', 'esp-course-platform' ); ?> <?php echo esc_html( $v['title'] ); ?></span></a>
								<?php else : ?>
									<span class="espcp-lock" role="img" aria-label="<?php esc_attr_e( 'Locked', 'esp-course-platform' ); ?>"><?php echo $lock; // phpcs:ignore ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</details>
			</article>
		<?php endforeach; ?>
		<?php endif; ?>
	</section>

	<section class="espcp-tabpanel" role="tabpanel" id="espcp-panel-orders" aria-labelledby="espcp-tab-orders" tabindex="0" hidden>
		<?php if ( ! $vars['orders'] ) : ?>
			<div class="espcp-noresults"><p><?php esc_html_e( 'No orders yet.', 'esp-course-platform' ); ?></p></div>
		<?php else : ?>
			<div class="espcp-tablewrap espcp-card-table"><table class="espcp-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Order', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Date', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Package', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Total', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'esp-course-platform' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $vars['orders'] as $o ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $o['number'] ); ?></strong></td>
						<td><?php echo esc_html( Dates::display( $o['paid_at'] ?: $o['created_at'] ) ); ?></td>
						<td><?php echo esc_html( implode( ', ', array_column( Orders::items( (int) $o['id'] ), 'title' ) ) ); ?></td>
						<td><?php echo esc_html( Money::format( (int) $o['total_minor'], $o['currency'] ) ); ?></td>
						<td><span class="espcp-pill espcp-pill--<?php echo esc_attr( sanitize_html_class( $o['status'] ) ); ?>"><?php echo esc_html( Orders::status_label( $o['status'] ) ); ?></span></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>
	</section>

	<section class="espcp-tabpanel" role="tabpanel" id="espcp-panel-invoices" aria-labelledby="espcp-tab-invoices" tabindex="0" hidden>
		<?php if ( ! $vars['documents'] ) : ?>
			<div class="espcp-noresults"><p><?php esc_html_e( 'No invoices yet. They appear here after a payment.', 'esp-course-platform' ); ?></p></div>
		<?php else : ?>
			<div class="espcp-tablewrap espcp-card-table"><table class="espcp-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Document', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Date', 'esp-course-platform' ); ?></th><th scope="col"><?php esc_html_e( 'Amount', 'esp-course-platform' ); ?></th><th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Download', 'esp-course-platform' ); ?></span></th></tr></thead>
				<tbody>
				<?php foreach ( $vars['documents'] as $d ) : ?>
					<tr>
						<td><?php echo esc_html( ( 'credit' === $d['type'] ? __( 'Credit note', 'esp-course-platform' ) : __( 'Invoice', 'esp-course-platform' ) ) . ' ' . $d['number'] ); ?></td>
						<td><?php echo esc_html( Dates::display( $d['issued_at'] ) ); ?></td>
						<td><?php echo esc_html( ( 'credit' === $d['type'] ? '−' : '' ) . Money::format( (int) $d['total_minor'], $d['currency'] ) ); ?></td>
						<td><a class="espcp-btn espcp-btn--ghost espcp-btn--sm" href="<?php echo esc_url( Invoices::download_url( $d['type'], (int) $d['id'] ) ); ?>"><?php esc_html_e( 'Download PDF', 'esp-course-platform' ); ?><span class="screen-reader-text"> <?php echo esc_html( $d['number'] ); ?></span></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		<?php endif; ?>
	</section>

	<section class="espcp-tabpanel" role="tabpanel" id="espcp-panel-profile" aria-labelledby="espcp-tab-profile" tabindex="0" hidden>
		<form class="espcp-panel espcp-profile" method="post">
			<h2 class="espcp-dash__h"><?php esc_html_e( 'Billing details', 'esp-course-platform' ); ?></h2>
			<p class="espcp-hint espcp-checkout__intro"><?php esc_html_e( 'Used to fill in checkout and printed on your invoices.', 'esp-course-platform' ); ?></p>
			<input type="hidden" name="espcp_action" value="profile">
			<?php wp_nonce_field( 'espcp_profile', '_espcp_nonce' ); ?>
			<div class="espcp-fields">
				<?php
				$labels = array(
					'name'     => __( 'Full name', 'esp-course-platform' ),
					'email'    => __( 'Invoice email', 'esp-course-platform' ),
					'company'  => __( 'Company', 'esp-course-platform' ),
					'tax_id'   => __( 'VAT / tax ID', 'esp-course-platform' ),
					'address1' => __( 'Address', 'esp-course-platform' ),
					'address2' => __( 'Address line 2', 'esp-course-platform' ),
					'city'     => __( 'City', 'esp-course-platform' ),
					'postcode' => __( 'Postcode', 'esp-course-platform' ),
					'region'   => __( 'State / province', 'esp-course-platform' ),
				);
				foreach ( $labels as $k => $l ) {
					printf( '<p class="espcp-field' . ( in_array( $k, array( 'address1', 'address2' ), true ) ? ' espcp-field--full' : '' ) . '"><label for="espcp-p-%1$s">%2$s</label><input id="espcp-p-%1$s" name="billing[%1$s]" type="%3$s" value="%4$s"></p>', esc_attr( $k ), esc_html( $l ), 'email' === $k ? 'email' : 'text', esc_attr( $b[ $k ] ?? '' ) );
				}
				?>
				<p class="espcp-field"><label for="espcp-p-country"><?php esc_html_e( 'Country', 'esp-course-platform' ); ?></label>
					<select id="espcp-p-country" name="billing[country]"><option value=""><?php esc_html_e( 'Choose…', 'esp-course-platform' ); ?></option>
						<?php foreach ( $vars['countries'] as $code => $name ) : ?><option value="<?php echo esc_attr( $code ); ?>" <?php selected( $b['country'] ?? '', $code ); ?>><?php echo esc_html( $name ); ?></option><?php endforeach; ?>
					</select></p>
			</div>
			<p><button class="espcp-btn espcp-btn--navy" type="submit"><?php esc_html_e( 'Save details', 'esp-course-platform' ); ?></button></p>
			<p class="espcp-hint"><?php esc_html_e( 'Changes apply to future invoices only.', 'esp-course-platform' ); ?> <a class="espcp-link" href="<?php echo esc_url( wp_lostpassword_url( Pages::url( 'dashboard' ) ) ); ?>"><?php esc_html_e( 'Change password', 'esp-course-platform' ); ?></a></p>
		</form>
	</section>
</div>
