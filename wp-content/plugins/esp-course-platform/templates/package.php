<?php
/**
 * Package detail content. Override: your-theme/course-platform/package.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Frontend\Pages;
use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

$p      = $vars['package'];
$videos = $vars['videos'];
$access = $vars['access'];
$total  = array_sum( array_column( $videos, 'duration' ) );
$active = $access && $access['active'];
?>
<div class="espcp espcp-package">
	<div class="espcp-package__main">
		<?php if ( has_post_thumbnail( $p['display_id'] ?? $p['id'] ) ) : ?>
			<div class="espcp-package__cover"><?php echo get_the_post_thumbnail( $p['display_id'] ?? $p['id'], 'large' ); ?></div>
		<?php endif; ?>
		<div class="espcp-prose"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', (int) ( $p['display_id'] ?? $p['id'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>

		<h2 class="espcp-h3"><?php esc_html_e( 'Videos in this package', 'esp-course-platform' ); ?></h2>
		<?php if ( ! $videos ) : ?>
			<p class="espcp-empty"><?php esc_html_e( 'Videos will be added soon.', 'esp-course-platform' ); ?></p>
		<?php else : ?>
			<ol class="espcp-videolist">
				<?php foreach ( $videos as $i => $v ) : ?>
					<li class="espcp-videolist__item">
						<span class="espcp-videolist__thumb">
							<?php if ( $v['thumbnail'] ) : ?><img src="<?php echo esc_url( $v['thumbnail'] ); ?>" alt="" loading="lazy"><?php endif; ?>
						</span>
						<span class="espcp-videolist__title"><?php echo esc_html( ( $i + 1 ) . '. ' . $v['title'] ); ?></span>
						<span class="espcp-videolist__meta"><?php echo esc_html( Shortcodes::duration( (int) $v['duration'] ) ); ?></span>
						<?php if ( $active ) : ?>
							<a class="espcp-link" href="<?php echo esc_url( Pages::watch_url( (int) $v['id'] ) ); ?>"><?php esc_html_e( 'Watch', 'esp-course-platform' ); ?><span class="screen-reader-text"> <?php echo esc_html( $v['title'] ); ?></span></a>
						<?php else : ?>
							<span class="espcp-lock" aria-label="<?php esc_attr_e( 'Locked', 'esp-course-platform' ); ?>">
								<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17 9V7a5 5 0 0 0-10 0v2H5v13h14V9h-2zm-8-2a3 3 0 0 1 6 0v2H9V7z"/></svg>
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>

	<aside class="espcp-buybox" aria-label="<?php esc_attr_e( 'Purchase', 'esp-course-platform' ); ?>">
		<p class="espcp-price espcp-price--lg">
			<?php if ( null !== $p['sale_minor'] ) : ?><del><?php echo esc_html( Money::format( (int) $p['price_minor'], $p['currency'] ) ); ?></del><?php endif; ?>
			<strong><?php echo esc_html( Money::format( (int) $p['charge_minor'], $p['currency'] ) ); ?></strong>
		</p>
		<p class="espcp-taxnote">
			<?php echo esc_html( Settings::get( 'tax.prices_include_tax' ) ? __( 'Price includes applicable tax.', 'esp-course-platform' ) : __( 'Plus applicable tax, calculated at checkout.', 'esp-course-platform' ) ); ?>
		</p>
		<ul class="espcp-facts">
			<li><strong><?php echo esc_html( Dates::label( (int) $p['duration_value'], $p['duration_unit'] ) ); ?></strong> <?php esc_html_e( 'of access from purchase', 'esp-course-platform' ); ?></li>
			<li>
				<?php
				/* translators: %d: number. */
				echo esc_html( sprintf( _n( '%d video', '%d videos', count( $videos ), 'esp-course-platform' ), count( $videos ) ) );
				if ( $total ) {
					echo ' · ' . esc_html( Shortcodes::total( $total ) );
				}
				?>
			</li>
			<li><?php esc_html_e( 'One-time payment, no automatic renewal', 'esp-course-platform' ); ?></li>
			<li><?php esc_html_e( 'Invoice emailed after payment', 'esp-course-platform' ); ?></li>
		</ul>
		<?php if ( $active ) : ?>
			<p class="espcp-status espcp-status--ok">
				<?php
				/* translators: %s: date. */
				echo esc_html( sprintf( __( 'You have access until %s.', 'esp-course-platform' ), Dates::display( $access['expires_at'] ) ) );
				?>
			</p>
			<a class="esp-btn esp-btn--navy espcp-btn espcp-btn--block" href="<?php echo esc_url( $videos ? Pages::watch_url( (int) $videos[0]['id'] ) : Pages::url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Watch now', 'esp-course-platform' ); ?></a>
			<?php if ( Packages::is_purchasable( $p ) ) : ?>
				<a class="espcp-link espcp-renew" href="<?php echo esc_url( Pages::checkout_url( (int) $p['id'] ) ); ?>"><?php esc_html_e( 'Extend access (starts when the current period ends)', 'esp-course-platform' ); ?></a>
			<?php endif; ?>
		<?php elseif ( Packages::is_purchasable( $p ) ) : ?>
			<a class="esp-btn esp-btn--primary espcp-btn espcp-btn--block" href="<?php echo esc_url( Pages::checkout_url( (int) $p['id'] ) ); ?>">
				<?php echo esc_html( $access && $access['last_expired'] ? __( 'Renew access', 'esp-course-platform' ) : __( 'Buy package', 'esp-course-platform' ) ); ?>
			</a>
		<?php else : ?>
			<p class="espcp-status"><?php esc_html_e( 'This package is not on sale right now.', 'esp-course-platform' ); ?></p>
		<?php endif; ?>
	</aside>
</div>
