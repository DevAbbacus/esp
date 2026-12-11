<?php
/**
 * Payment result. Override: your-theme/course-platform/checkout-result.php
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Frontend\Pages;
use ESP\CoursePlatform\Support\Money;

defined( 'ABSPATH' ) || exit;

$o       = $vars['order'];
$status  = $o['status'];
$paid    = in_array( $status, array( 'paid', 'partially_refunded' ), true );
$waiting = in_array( $status, array( 'awaiting_payment', 'payment_pending', 'capture_uncertain' ), true );
$pkg_id  = (int) ( $vars['items'][0]['package_id'] ?? 0 );
?>
<div class="espcp espcp-result">
	<?php if ( $paid ) : ?>
		<div class="espcp-notice espcp-notice--ok" role="status">
			<h2 class="espcp-h3"><?php esc_html_e( 'Payment confirmed', 'esp-course-platform' ); ?></h2>
			<p>
				<?php
				/* translators: 1: order number, 2: amount. */
				echo esc_html( sprintf( __( 'Thank you! Order %1$s is paid (%2$s). Your invoice is on its way by email.', 'esp-course-platform' ), $o['number'], Money::format( (int) $o['total_minor'], $o['currency'] ) ) );
				?>
			</p>
			<p><a class="esp-btn esp-btn--primary espcp-btn" href="<?php echo esc_url( Pages::url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Start watching', 'esp-course-platform' ); ?></a></p>
		</div>
	<?php elseif ( $waiting ) : ?>
		<div class="espcp-notice" role="status">
			<h2 class="espcp-h3"><?php esc_html_e( 'We are confirming your payment', 'esp-course-platform' ); ?></h2>
			<p><?php esc_html_e( 'PayPal has not confirmed this payment yet. This page refreshes automatically; we will also email you as soon as access is active. You will not be charged twice.', 'esp-course-platform' ); ?></p>
			<p class="espcp-meta"><?php echo esc_html( Orders::status_label( $status ) . ' · ' . $o['number'] ); ?></p>
			<meta http-equiv="refresh" content="15">
		</div>
	<?php else : ?>
		<div class="espcp-notice espcp-notice--err" role="alert">
			<h2 class="espcp-h3"><?php esc_html_e( 'Payment not completed', 'esp-course-platform' ); ?></h2>
			<p><?php esc_html_e( 'The payment was not completed, so no access was granted and you were not charged by us.', 'esp-course-platform' ); ?></p>
			<p class="espcp-meta"><?php echo esc_html( Orders::status_label( $status ) . ' · ' . $o['number'] ); ?></p>
			<?php if ( $pkg_id ) : ?><p><a class="esp-btn esp-btn--primary espcp-btn" href="<?php echo esc_url( Pages::checkout_url( $pkg_id ) ); ?>"><?php esc_html_e( 'Try again', 'esp-course-platform' ); ?></a></p><?php endif; ?>
		</div>
	<?php endif; ?>
</div>
