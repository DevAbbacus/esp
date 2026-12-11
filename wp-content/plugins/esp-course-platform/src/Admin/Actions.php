<?php
/**
 * Admin form handlers (admin-post.php). Every handler: capability + nonce + audit.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Billing\Tax;
use ESP\CoursePlatform\Payments\Checkout;
use ESP\CoursePlatform\Payments\PayPalClient;
use ESP\CoursePlatform\Payments\Refunds;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * POST/GET action handlers with redirect-and-notice pattern.
 */
final class Actions {

	public static function init(): void {
		$map = array(
			'espcp_grant'          => 'grant',
			'espcp_entitlement'    => 'entitlement',
			'espcp_refund'         => 'refund',
			'espcp_download'       => 'download',
			'espcp_regen_pdf'      => 'regen_pdf',
			'espcp_resend_invoice' => 'resend_invoice',
			'espcp_reconcile'      => 'reconcile',
			'espcp_tax_rule'       => 'tax_rule',
			'espcp_tax_rule_delete' => 'tax_rule_delete',
			'espcp_paypal_test'    => 'paypal_test',
			'espcp_email_test'     => 'email_test',
			'espcp_run_jobs'       => 'run_jobs',
			'espcp_retry_job'      => 'retry_job',
		);
		foreach ( $map as $action => $method ) {
			add_action( 'admin_post_' . $action, array( self::class, $method ) );
		}
	}

	private static function check( string $cap, string $nonce ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $nonce );
	}

	private static function back( string $msg, string $type = 'success', string $url = '' ): void {
		set_transient( 'espcp_notice_' . get_current_user_id(), array( $type, $msg ), 60 );
		wp_safe_redirect( $url ?: ( wp_get_referer() ?: admin_url( 'admin.php?page=espcp' ) ) );
		exit;
	}

	public static function notices(): void {
		$n = get_transient( 'espcp_notice_' . get_current_user_id() );
		if ( is_array( $n ) ) {
			delete_transient( 'espcp_notice_' . get_current_user_id() );
			echo '<div class="notice notice-' . esc_attr( 'error' === $n[0] ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
	}

	private static function post( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- verified in check().
		return isset( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
	}

	/** Row buttons on the Customer Access screen. */
	public static function entitlement_buttons( array $r ): string {
		$url  = admin_url( 'admin-post.php' );
		$out  = '';
		$form = static function ( string $op, string $label, string $extra = '', string $class = 'button-small' ) use ( $url, $r ) {
			return '<form method="post" action="' . esc_url( $url ) . '" class="espcp-inline espcp-reason" data-confirm="' . esc_attr__( 'Reason (stored in the audit log):', 'esp-course-platform' ) . '">'
				. wp_nonce_field( 'espcp_entitlement', '_wpnonce', true, false )
				. '<input type="hidden" name="action" value="espcp_entitlement"><input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="op" value="' . esc_attr( $op ) . '"><input type="hidden" name="reason" value="">'
				. $extra . '<button class="button ' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
		};
		if ( 'active' === $r['status'] ) {
			$sel  = '<label class="screen-reader-text" for="espcp-ext-' . (int) $r['id'] . '">' . esc_html__( 'Extend by', 'esp-course-platform' ) . '</label><select id="espcp-ext-' . (int) $r['id'] . '" name="extend">';
			foreach ( array( '7:days' => '7 days', '1:months' => '1 month', '3:months' => '3 months', '6:months' => '6 months', '1:years' => '1 year' ) as $v => $l ) {
				$sel .= '<option value="' . esc_attr( $v ) . '">+' . esc_html( $l ) . '</option>';
			}
			$sel .= '</select>';
			$out .= $form( 'extend', __( 'Extend', 'esp-course-platform' ), $sel );
			$out .= $form( 'revoke', __( 'Revoke', 'esp-course-platform' ), '', 'button-small button-link-delete' );
		} elseif ( 'revoked' === $r['status'] ) {
			$out .= $form( 'restore', __( 'Restore', 'esp-course-platform' ) );
		}
		if ( $r['order_id'] && current_user_can( 'cp_view_finance' ) ) {
			$o    = Orders::get( (int) $r['order_id'] );
			$out .= $o ? ' <a href="' . esc_url( admin_url( 'admin.php?page=espcp-orders&view=' . (int) $o['id'] ) ) . '">' . esc_html( $o['number'] ) . '</a>' : '';
		}
		return $out;
	}

	public static function grant_form(): void {
		$packages = get_posts( array( 'post_type' => 'cp_package', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		?>
		<div class="postbox espcp-grant"><div class="inside">
			<h2><?php esc_html_e( 'Grant complimentary access', 'esp-course-platform' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Creates access without an order or payment record. If the customer already has access, the new period starts when it ends.', 'esp-course-platform' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="espcp-grid-form">
				<?php wp_nonce_field( 'espcp_grant' ); ?>
				<input type="hidden" name="action" value="espcp_grant">
				<p><label for="espcp-g-user"><?php esc_html_e( 'Customer email or user ID', 'esp-course-platform' ); ?></label><input id="espcp-g-user" name="user" type="text" required class="regular-text"></p>
				<p><label for="espcp-g-pkg"><?php esc_html_e( 'Package', 'esp-course-platform' ); ?></label>
					<select id="espcp-g-pkg" name="package_id" required><?php foreach ( $packages as $p ) : ?><option value="<?php echo (int) $p->ID; ?>"><?php echo esc_html( $p->post_title ); ?></option><?php endforeach; ?></select></p>
				<p><label for="espcp-g-val"><?php esc_html_e( 'Duration', 'esp-course-platform' ); ?></label>
					<input id="espcp-g-val" name="value" type="number" min="1" max="120" value="6" style="width:80px">
					<select name="unit" aria-label="<?php esc_attr_e( 'Unit', 'esp-course-platform' ); ?>"><option value="days"><?php esc_html_e( 'days', 'esp-course-platform' ); ?></option><option value="months" selected><?php esc_html_e( 'months', 'esp-course-platform' ); ?></option><option value="years"><?php esc_html_e( 'years', 'esp-course-platform' ); ?></option></select></p>
				<p><label for="espcp-g-reason"><?php esc_html_e( 'Reason', 'esp-course-platform' ); ?></label><input id="espcp-g-reason" name="reason" type="text" required class="regular-text"></p>
				<p><?php submit_button( __( 'Grant access', 'esp-course-platform' ), 'primary', 'submit', false ); ?></p>
			</form>
		</div></div>
		<?php
	}

	public static function grant(): void {
		self::check( 'cp_manage_customers', 'espcp_grant' );
		$who  = self::post( 'user' );
		$user = ctype_digit( $who ) ? get_userdata( (int) $who ) : get_user_by( 'email', $who );
		$pkg  = absint( self::post( 'package_id' ) );
		$val  = max( 1, min( 120, absint( self::post( 'value' ) ) ) );
		$unit = in_array( self::post( 'unit' ), Dates::UNITS, true ) ? self::post( 'unit' ) : 'months';
		$why  = self::post( 'reason' );
		if ( ! $user || 'cp_package' !== get_post_type( $pkg ) || '' === $why ) {
			self::back( __( 'Check the customer, package and reason.', 'esp-course-platform' ), 'error' );
		}
		Entitlements::grant_complimentary( (int) $user->ID, $pkg, $val, $unit, $why, get_current_user_id() );
		self::back( __( 'Access granted.', 'esp-course-platform' ) );
	}

	public static function entitlement(): void {
		self::check( 'cp_manage_customers', 'espcp_entitlement' );
		$id  = absint( self::post( 'id' ) );
		$op  = self::post( 'op' );
		$why = self::post( 'reason' );
		if ( '' === $why ) {
			self::back( __( 'A reason is required.', 'esp-course-platform' ), 'error' );
		}
		try {
			if ( 'extend' === $op ) {
				list( $v, $u ) = array_pad( explode( ':', self::post( 'extend' ) ), 2, 'months' );
				Entitlements::extend( $id, max( 1, (int) $v ), in_array( $u, Dates::UNITS, true ) ? $u : 'months', $why, get_current_user_id() );
			} elseif ( 'revoke' === $op ) {
				Entitlements::revoke( $id, $why, get_current_user_id() );
			} elseif ( 'restore' === $op ) {
				Entitlements::restore( $id, $why, get_current_user_id() );
			}
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
		self::back( __( 'Access updated.', 'esp-course-platform' ) );
	}

	public static function refund(): void {
		self::check( 'cp_manage_finance', 'espcp_refund' );
		$order = Orders::get( absint( self::post( 'order_id' ) ) );
		if ( ! $order ) {
			self::back( __( 'Order not found.', 'esp-course-platform' ), 'error' );
		}
		$raw    = self::post( 'amount' );
		$amount = '' === $raw ? null : Money::parse( $raw, $order['currency'] );
		if ( '' !== $raw && null === $amount ) {
			self::back( __( 'Enter a valid amount.', 'esp-course-platform' ), 'error' );
		}
		try {
			Refunds::issue( (int) $order['id'], $amount, self::post( 'reason' ), get_current_user_id() );
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
		self::back( __( 'Refund recorded.', 'esp-course-platform' ) );
	}

	public static function download(): void {
		self::check( 'cp_view_finance', 'espcp_download' );
		$type = 'credit' === self::post( 'type' ) ? 'credit' : 'invoice';
		Invoices::stream( $type, absint( self::post( 'id' ) ) );
	}

	public static function regen_pdf(): void {
		self::check( 'cp_view_finance', 'espcp_regen_pdf' );
		$type = 'credit' === self::post( 'type' ) ? 'credit' : 'invoice';
		try {
			Invoices::generate_pdf( $type, absint( self::post( 'id' ) ) );
			Audit::log( 'pdf_regenerated', $type, absint( self::post( 'id' ) ) );
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
		self::back( __( 'PDF regenerated.', 'esp-course-platform' ) );
	}

	public static function resend_invoice(): void {
		self::check( 'cp_view_finance', 'espcp_resend_invoice' );
		$id = absint( self::post( 'id' ) );
		global $wpdb;
		// Allow a new send: remove the previous dedupe entry for this invoice only.
		$wpdb->delete( Schema::table( 'email_logs' ), array( 'dedupe_key' => 'invoice:' . $id ) );
		try {
			\ESP\CoursePlatform\Notifications\Emails::invoice( $id );
			Audit::log( 'invoice_resent', 'invoice', $id );
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
		self::back( __( 'Invoice email sent.', 'esp-course-platform' ) );
	}

	public static function reconcile(): void {
		self::check( 'cp_manage_finance', 'espcp_reconcile' );
		$order = Orders::get( absint( self::post( 'order_id' ) ) );
		if ( ! $order || ! $order['paypal_order_id'] ) {
			self::back( __( 'Order not found.', 'esp-course-platform' ), 'error' );
		}
		try {
			list( $code, $data ) = PayPalClient::get_order( (string) $order['paypal_order_id'] );
			if ( 200 !== $code ) {
				self::back( sprintf( 'PayPal returned HTTP %d.', $code ), 'error' );
			}
			$status = (string) ( $data['status'] ?? '' );
			if ( 'APPROVED' === $status ) {
				$fresh = Checkout::capture( (int) $order['id'] );
			} elseif ( 'COMPLETED' === $status ) {
				$fresh = Checkout::apply_order_response( $order, $data );
			} else {
				$fresh = $order;
			}
			Audit::log( 'order_manual_check', 'order', (int) $order['id'], array( 'paypal_status' => $status ) );
			/* translators: 1: PayPal status, 2: local status. */
			self::back( sprintf( __( 'PayPal status: %1$s. Order status: %2$s.', 'esp-course-platform' ), $status, Orders::status_label( $fresh['status'] ) ) );
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
	}

	public static function tax_rule(): void {
		self::check( 'cp_manage_finance', 'espcp_tax_rule' );
		$rate = Tax::parse_rate( self::post( 'rate' ) );
		if ( null === $rate || '' === self::post( 'label' ) ) {
			self::back( __( 'Enter a label and a rate between 0 and 100.', 'esp-course-platform' ), 'error' );
		}
		$date = static fn( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : null;
		$country = strtoupper( self::post( 'country' ) );
		$data = array(
			'label'              => substr( self::post( 'label' ), 0, 80 ),
			'tax_class'          => sanitize_key( self::post( 'tax_class' ) ) ?: 'standard',
			'country'            => preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '*',
			'region'             => '' === self::post( 'region' ) ? '*' : strtoupper( substr( self::post( 'region' ), 0, 40 ) ),
			'rate_ppm'           => $rate,
			'priority'           => max( 1, min( 9, absint( self::post( 'priority' ) ) ?: 1 ) ),
			'exempt_with_tax_id' => self::post( 'exempt_with_tax_id' ) ? 1 : 0,
			'exempt_note'        => substr( self::post( 'exempt_note' ), 0, 255 ),
			'effective_from'     => $date( self::post( 'effective_from' ) ),
			'effective_to'       => $date( self::post( 'effective_to' ) ),
			'active'             => self::post( 'active' ) ? 1 : 0,
		);
		$id = Tax::save_rule( $data, absint( self::post( 'id' ) ) );
		Audit::log( 'tax_rule_saved', 'tax_rule', $id, $data );
		self::back( __( 'Tax rule saved. It applies to new orders only.', 'esp-course-platform' ), 'success', admin_url( 'admin.php?page=espcp-tax' ) );
	}

	public static function tax_rule_delete(): void {
		self::check( 'cp_manage_finance', 'espcp_tax_rule_delete' );
		$id = absint( self::post( 'id' ) );
		// Rules are deactivated, not deleted, so historical references stay meaningful.
		Db::update( 'tax_rules', array( 'active' => 0, 'updated_at' => Db::now() ), array( 'id' => $id ) );
		Audit::log( 'tax_rule_disabled', 'tax_rule', $id );
		self::back( __( 'Tax rule disabled.', 'esp-course-platform' ) );
	}

	public static function paypal_test(): void {
		self::check( 'cp_manage_finance', 'espcp_paypal_test' );
		try {
			PayPalClient::token( true );
			Audit::log( 'paypal_test', 'settings', 0, array( 'result' => 'ok', 'env' => PayPalClient::environment() ) );
			/* translators: %s: environment. */
			self::back( sprintf( __( 'Connected to PayPal (%s). Credentials are valid.', 'esp-course-platform' ), PayPalClient::environment() ) );
		} catch ( \Throwable $e ) {
			self::back( $e->getMessage(), 'error' );
		}
	}

	public static function email_test(): void {
		self::check( 'cp_manage_settings', 'espcp_email_test' );
		$u = wp_get_current_user();
		try {
			\ESP\CoursePlatform\Notifications\Emails::send( 'test:' . time() . ':' . wp_rand(), 'test', (int) $u->ID, $u->user_email, __( 'Course Platform test email', 'esp-course-platform' ), '<p>' . esc_html__( 'If you can read this, email delivery works.', 'esp-course-platform' ) . '</p>' );
			/* translators: %s: email. */
			self::back( sprintf( __( 'Test email handed to the mail system for %s. Check the inbox and spam folder.', 'esp-course-platform' ), $u->user_email ) );
		} catch ( \Throwable $e ) {
			self::back( __( 'wp_mail() failed. Configure SMTP.', 'esp-course-platform' ), 'error' );
		}
	}

	public static function run_jobs(): void {
		self::check( 'cp_manage_settings', 'espcp_run_jobs' );
		$n = Jobs::run_light( 20, 25 );
		/* translators: %d: count. */
		self::back( sprintf( ( \ESP\CoursePlatform\Media\BasicHosting::enabled() ? __( '%d jobs processed (emails, PDFs).', 'esp-course-platform' ) : __( '%d light jobs processed. Video processing runs only in the CLI worker.', 'esp-course-platform' ) ), $n ) );
	}

	public static function retry_job(): void {
		self::check( 'cp_manage_settings', 'espcp_retry_job' );
		Jobs::retry( absint( self::post( 'id' ) ) );
		Audit::log( 'job_retry', 'job', absint( self::post( 'id' ) ) );
		self::back( __( 'Job re-queued.', 'esp-course-platform' ) );
	}
}
