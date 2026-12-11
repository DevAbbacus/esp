<?php
/**
 * Refunds and reversals: PayPal refund calls and idempotent local recording.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Payments;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Full refund/reversal → that order's entitlements become "refunded".
 * Partial refund → policy setting (keep access by default).
 */
final class Refunds {

	/**
	 * Admin-initiated refund through PayPal.
	 *
	 * @param int|null $amount_minor Null = remaining balance.
	 */
	public static function issue( int $order_id, ?int $amount_minor, string $reason, int $actor ): int {
		global $wpdb;
		$order = Orders::get( $order_id );
		if ( ! $order || ! in_array( $order['status'], array( 'paid', 'partially_refunded' ), true ) ) {
			throw new \DomainException( __( 'Only paid orders can be refunded.', 'esp-course-platform' ) );
		}
		$pt      = Schema::table( 'payments' );
		$payment = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$pt} WHERE order_id = %d AND status IN ('completed','partially_refunded') ORDER BY id ASC LIMIT 1", $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $payment ) {
			throw new \DomainException( __( 'No captured payment found for this order.', 'esp-course-platform' ) );
		}
		$remaining = (int) $order['total_minor'] - (int) $order['refunded_minor'];
		$amount    = $amount_minor ?? $remaining;
		if ( $amount <= 0 || $amount > $remaining ) {
			throw new \InvalidArgumentException( __( 'Refund amount must be between zero and the remaining paid amount.', 'esp-course-platform' ) );
		}
		$rt    = Schema::table( 'refunds' );
		$count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$rt} WHERE order_id = %d", $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$body  = array(
			'amount'        => array( 'currency_code' => $order['currency'], 'value' => Money::to_decimal( $amount, $order['currency'] ) ),
			'note_to_payer' => mb_substr( $reason ?: __( 'Refund', 'esp-course-platform' ), 0, 255 ),
			'invoice_id'    => $order['number'] . '-R' . ( $count + 1 ),
		);
		list( $code, $data ) = PayPalClient::refund_capture( (string) $payment['capture_id'], $body, 'cp-refund-' . $order['number'] . '-' . ( $count + 1 ) . '-' . $amount );
		if ( $code >= 300 || empty( $data['id'] ) ) {
			Audit::log( 'paypal_refund_failed', 'order', $order_id, array( 'http' => $code, 'debug_id' => $data['debug_id'] ?? '', 'issue' => $data['details'][0]['issue'] ?? ( $data['name'] ?? '' ) ), $actor );
			throw new \DomainException( __( 'PayPal refused the refund. See the audit log for details.', 'esp-course-platform' ) );
		}
		$status = strtoupper( (string) ( $data['status'] ?? '' ) );
		if ( ! in_array( $status, array( 'COMPLETED', 'PENDING' ), true ) ) {
			throw new \DomainException( 'Refund status: ' . $status );
		}
		return self::record( $order_id, (string) $data['id'], $amount, (string) $order['currency'], 'refund', $reason, $actor, strtolower( $status ) );
	}

	/**
	 * Record a refund/reversal once (webhooks and admin share this path).
	 */
	public static function record( int $order_id, string $provider_refund_id, int $amount_minor, string $currency, string $kind, string $reason, int $actor = 0, string $status = 'completed' ): int {
		global $wpdb;
		return Lock::with(
			'order:' . $order_id,
			static function () use ( $wpdb, $order_id, $provider_refund_id, $amount_minor, $currency, $kind, $reason, $actor, $status ) {
				$rt       = Schema::table( 'refunds' );
				$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$rt} WHERE provider_refund_id = %s", $provider_refund_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $existing ) {
					return (int) $existing;
				}
				$order = Orders::get( $order_id );
				if ( ! $order ) {
					throw new \RuntimeException( 'Order not found.' );
				}
				if ( strtoupper( $currency ) !== $order['currency'] ) {
					throw new \RuntimeException( 'Refund currency mismatch.' );
				}
				$refunded = (int) $order['refunded_minor'] + $amount_minor;
				$full     = $refunded >= (int) $order['total_minor'];
				$payment  = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Schema::table( 'payments' ) . ' WHERE order_id = %d ORDER BY id ASC LIMIT 1', $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$id       = Db::transaction(
					static function () use ( $order, $order_id, $payment, $provider_refund_id, $kind, $amount_minor, $currency, $full, $status, $reason, $actor, $refunded ) {
						$id = Db::insert(
							'refunds',
							array(
								'order_id'           => $order_id,
								'payment_id'         => $payment ? (int) $payment : null,
								'provider_refund_id' => $provider_refund_id,
								'kind'               => $kind,
								'amount_minor'       => $amount_minor,
								'currency'           => strtoupper( $currency ),
								'is_full'            => $full ? 1 : 0,
								'status'             => $status,
								'reason'             => substr( $reason, 0, 255 ),
								'initiated_by'       => $actor ?: null,
								'created_at'         => Db::now(),
							)
						);
						$new_status = $full ? ( 'reversal' === $kind ? 'reversed' : 'refunded' ) : 'partially_refunded';
						// An unpaid order (refund event arrived first) keeps its status until completion is processed.
						$paid_like = in_array( $order['status'], array( 'paid', 'partially_refunded', 'refunded', 'reversed' ), true );
						Db::update(
							'orders',
							array_merge( array( 'refunded_minor' => min( $refunded, (int) $order['total_minor'] ), 'updated_at' => Db::now() ), $paid_like ? array( 'status' => $new_status ) : array() ),
							array( 'id' => $order_id )
						);
						if ( $payment ) {
							Db::update( 'payments', array( 'status' => $full ? 'refunded' : 'partially_refunded', 'updated_at' => Db::now() ), array( 'id' => (int) $payment ) );
						}
						return $id;
					}
				);
				if ( $full ) {
					Entitlements::revoke_for_order( $order_id, 'reversal' === $kind ? 'Payment reversed' : 'Refunded', 'refunded' );
				} elseif ( 'revoke' === Settings::get( 'paypal.partial_refund_policy' ) ) {
					Entitlements::revoke_for_order( $order_id, 'Partial refund (policy: revoke)', 'refunded' );
				}
				Invoices::create_credit_note( $id );
				Audit::log( 'refund_recorded', 'order', $order_id, array( 'refund' => $provider_refund_id, 'kind' => $kind, 'amount' => Money::to_decimal( $amount_minor, $currency ), 'full' => $full ), $actor );
				return $id;
			},
			60,
			20.0
		);
	}
}
