<?php
/**
 * Reconciles orders whose payment state is uncertain (cron).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Payments;

use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Runs every 15 minutes: looks up PayPal for awaiting/pending/uncertain orders.
 */
final class Reconciler {

	/** @return array<string,int> Counts per outcome. */
	public static function run( int $limit = 25 ): array {
		global $wpdb;
		$counts = array( 'checked' => 0, 'paid' => 0, 'cancelled' => 0, 'errors' => 0 );
		if ( ! PayPalClient::configured() ) {
			return $counts;
		}
		$t    = Schema::table( 'orders' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE status IN ('awaiting_payment','payment_pending','capture_uncertain') AND paypal_order_id IS NOT NULL AND updated_at < %s ORDER BY updated_at ASC LIMIT %d", Db::now( -300 ), $limit ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $rows as $order ) {
			++$counts['checked'];
			try {
				list( $code, $data ) = PayPalClient::get_order( (string) $order['paypal_order_id'] );
				if ( 404 === $code || ( 'awaiting_payment' === $order['status'] && 'CREATED' === ( $data['status'] ?? '' ) && $order['created_at'] < Db::now( -3 * HOUR_IN_SECONDS ) ) ) {
					Orders::set_status( (int) $order['id'], 'cancelled' );
					++$counts['cancelled'];
					continue;
				}
				if ( 200 !== $code ) {
					Orders::set_status( (int) $order['id'], (string) $order['status'] ); // Touch updated_at.
					continue;
				}
				$status = (string) ( $data['status'] ?? '' );
				if ( 'APPROVED' === $status ) {
					$fresh = Checkout::capture( (int) $order['id'] );
				} elseif ( 'COMPLETED' === $status ) {
					$fresh = Checkout::apply_order_response( $order, $data );
				} else {
					Orders::set_status( (int) $order['id'], (string) $order['status'] );
					continue;
				}
				if ( 'paid' === ( $fresh['status'] ?? '' ) ) {
					++$counts['paid'];
					Audit::log( 'order_reconciled', 'order', (int) $order['id'], array(), 0 );
				}
			} catch ( \Throwable $e ) {
				++$counts['errors'];
			}
		}
		return $counts;
	}
}
