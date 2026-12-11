<?php
/**
 * PayPal webhook receiver: verify, store once, process idempotently.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Payments;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handled: CHECKOUT.ORDER.APPROVED, PAYMENT.CAPTURE.COMPLETED/PENDING/DENIED/DECLINED/
 * REFUNDED/REVERSED, CUSTOMER.DISPUTE.CREATED/RESOLVED. Every state is re-read from
 * PayPal's API before it changes access, so a payload alone never grants anything.
 */
final class Webhooks {

	public const HANDLED = array(
		'CHECKOUT.ORDER.APPROVED',
		'PAYMENT.CAPTURE.COMPLETED',
		'PAYMENT.CAPTURE.PENDING',
		'PAYMENT.CAPTURE.DENIED',
		'PAYMENT.CAPTURE.DECLINED',
		'PAYMENT.CAPTURE.REFUNDED',
		'PAYMENT.CAPTURE.REVERSED',
		'CUSTOMER.DISPUTE.CREATED',
		'CUSTOMER.DISPUTE.RESOLVED',
	);

	/**
	 * Entry point. Returns an HTTP status for PayPal (non-2xx → PayPal retries).
	 *
	 * @param array<string,string> $headers Lower-cased headers.
	 */
	public static function receive( array $headers, string $raw ): int {
		global $wpdb;
		$event = json_decode( $raw, true );
		if ( ! is_array( $event ) || empty( $event['id'] ) || empty( $event['event_type'] ) ) {
			return 400;
		}
		try {
			$verified = PayPalClient::verify_webhook( $headers, $raw );
		} catch ( \Throwable $e ) {
			return 503; // PayPal unreachable: ask PayPal to retry.
		}
		if ( ! $verified ) {
			Audit::log( 'webhook_rejected', 'event', 0, array( 'type' => (string) $event['event_type'] ), 0 );
			return 401;
		}

		$t        = Schema::table( 'payment_events' );
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE event_id = %s", $event['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $existing && in_array( $existing['status'], array( 'processed', 'ignored' ), true ) ) {
			return 200; // Duplicate delivery.
		}
		if ( ! $existing ) {
			$suppress = $wpdb->suppress_errors( true );
			$ok       = $wpdb->insert(
				$t,
				array(
					'event_id'    => substr( (string) $event['id'], 0, 80 ),
					'event_type'  => substr( (string) $event['event_type'], 0, 80 ),
					'resource_id' => substr( (string) ( $event['resource']['id'] ?? '' ), 0, 80 ),
					'verified'    => 1,
					'status'      => 'received',
					'payload'     => $raw,
					'received_at' => Db::now(),
				)
			);
			$wpdb->suppress_errors( $suppress );
			if ( ! $ok ) {
				return 200; // A concurrent delivery inserted it first.
			}
			$event_row_id = (int) $wpdb->insert_id;
		} else {
			$event_row_id = (int) $existing['id'];
		}
		return self::process( $event_row_id, $event );
	}

	/**
	 * @param array<string,mixed> $event Event.
	 */
	public static function process( int $row_id, array $event ): int {
		$type = (string) $event['event_type'];
		$res  = (array) ( $event['resource'] ?? array() );
		try {
			if ( ! in_array( $type, self::HANDLED, true ) ) {
				self::finish( $row_id, 'ignored', null, 'unhandled type' );
				return 200;
			}
			$order_id = self::handle( $type, $res );
			self::finish( $row_id, 'processed', $order_id );
			return 200;
		} catch ( \Throwable $e ) {
			self::finish( $row_id, 'error', null, substr( $e->getMessage(), 0, 250 ) );
			return 500;
		}
	}

	private static function finish( int $row_id, string $status, ?int $order_id, string $note = '' ): void {
		global $wpdb;
		$t = Schema::table( 'payment_events' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s, order_id = %d, note = %s, attempts = attempts + 1, processed_at = %s WHERE id = %d", $status, (int) $order_id, $note, Db::now(), $row_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @param array<string,mixed> $res Resource.
	 * @return int|null Local order id.
	 */
	private static function handle( string $type, array $res ): ?int {
		switch ( $type ) {
			case 'CHECKOUT.ORDER.APPROVED':
				// Buyer approved but the browser may have closed before calling capture.
				$order = Orders::by_paypal_id( (string) ( $res['id'] ?? '' ) );
				if ( $order && in_array( $order['status'], array( 'awaiting_payment', 'capture_uncertain' ), true ) ) {
					Checkout::capture( (int) $order['id'] );
				}
				return $order ? (int) $order['id'] : null;

			case 'PAYMENT.CAPTURE.COMPLETED':
			case 'PAYMENT.CAPTURE.PENDING':
			case 'PAYMENT.CAPTURE.DENIED':
			case 'PAYMENT.CAPTURE.DECLINED':
				return self::sync_capture( (string) ( $res['id'] ?? '' ) );

			case 'PAYMENT.CAPTURE.REFUNDED':
			case 'PAYMENT.CAPTURE.REVERSED':
				return self::refund_event( $type, $res );

			case 'CUSTOMER.DISPUTE.CREATED':
			case 'CUSTOMER.DISPUTE.RESOLVED':
				return self::dispute_event( $type, $res );
		}
		return null;
	}

	/**
	 * Re-read a capture from PayPal and apply it to its local order.
	 */
	public static function sync_capture( string $capture_id ): ?int {
		if ( '' === $capture_id ) {
			return null;
		}
		list( $code, $cap ) = PayPalClient::get_capture( $capture_id );
		if ( 200 !== $code ) {
			throw new \RuntimeException( 'Capture lookup failed (' . $code . ').' );
		}
		$order = self::order_for_capture( $cap );
		if ( ! $order ) {
			return null; // Not one of ours.
		}
		$status = strtoupper( (string) ( $cap['status'] ?? '' ) );
		$cur    = strtoupper( (string) ( $cap['amount']['currency_code'] ?? '' ) );
		$amount = Money::parse( (string) ( $cap['amount']['value'] ?? '' ), $cur );
		if ( 'COMPLETED' === $status || 'REFUNDED' === $status || 'PARTIALLY_REFUNDED' === $status ) {
			$merchant = (string) Settings::get( 'paypal.merchant_id' );
			$payee    = (string) ( $cap['payee']['merchant_id'] ?? '' );
			if ( '' !== $merchant && '' !== $payee && $payee !== $merchant ) {
				Orders::add_flag( (int) $order['id'], 'merchant_mismatch' );
				throw new \RuntimeException( 'Merchant mismatch.' );
			}
			Orders::fulfil(
				(int) $order['id'],
				array(
					'capture_id'   => (string) $cap['id'],
					'amount_minor' => (int) $amount,
					'currency'     => $cur,
					'payee'        => $payee,
					'payer'        => '',
					'raw_status'   => $status,
				)
			);
		} elseif ( 'PENDING' === $status ) {
			if ( ! in_array( $order['status'], array( 'paid', 'partially_refunded', 'refunded', 'reversed' ), true ) ) {
				Orders::set_status( (int) $order['id'], 'payment_pending' );
			}
		} elseif ( in_array( $status, array( 'DECLINED', 'FAILED' ), true ) ) {
			if ( ! in_array( $order['status'], array( 'paid', 'partially_refunded', 'refunded', 'reversed' ), true ) ) {
				Orders::set_status( (int) $order['id'], 'failed' );
			}
		}
		return (int) $order['id'];
	}

	/**
	 * Local order for a PayPal capture (custom_id, then related order id).
	 *
	 * @param array<string,mixed> $cap Capture.
	 * @return array<string,mixed>|null
	 */
	public static function order_for_capture( array $cap ): ?array {
		$custom = (string) ( $cap['custom_id'] ?? '' );
		if ( ctype_digit( $custom ) ) {
			$o = Orders::get( (int) $custom );
			$pp = (string) ( $cap['supplementary_data']['related_ids']['order_id'] ?? '' );
			if ( $o && ( '' === $pp || $pp === $o['paypal_order_id'] ) ) {
				return $o;
			}
		}
		$pp = (string) ( $cap['supplementary_data']['related_ids']['order_id'] ?? '' );
		return '' !== $pp ? Orders::by_paypal_id( $pp ) : null;
	}

	/**
	 * @param array<string,mixed> $res Refund resource.
	 */
	private static function refund_event( string $type, array $res ): ?int {
		$capture_id = '';
		foreach ( (array) ( $res['links'] ?? array() ) as $l ) {
			if ( 'up' === ( $l['rel'] ?? '' ) && preg_match( '#/captures/([A-Z0-9]+)#', (string) $l['href'], $m ) ) {
				$capture_id = $m[1];
			}
		}
		if ( 'PAYMENT.CAPTURE.REVERSED' === $type && '' === $capture_id ) {
			$capture_id = (string) ( $res['id'] ?? '' ); // Reversal events carry the capture.
		}
		if ( '' === $capture_id ) {
			throw new \RuntimeException( 'Refund without capture reference.' );
		}
		list( $code, $cap ) = PayPalClient::get_capture( $capture_id );
		if ( 200 !== $code ) {
			throw new \RuntimeException( 'Capture lookup failed (' . $code . ').' );
		}
		$order = self::order_for_capture( $cap );
		if ( ! $order ) {
			return null;
		}
		$cur    = strtoupper( (string) ( $res['amount']['currency_code'] ?? $order['currency'] ) );
		$amount = Money::parse( (string) ( $res['amount']['value'] ?? '' ), $cur );
		if ( null === $amount || $amount <= 0 ) {
			$amount = (int) $order['total_minor'] - (int) $order['refunded_minor']; // Reversal of the remainder.
		}
		$kind = 'PAYMENT.CAPTURE.REVERSED' === $type ? 'reversal' : 'refund';
		$ref  = 'reversal' === $kind ? 'REV-' . $capture_id : (string) $res['id'];
		Refunds::record( (int) $order['id'], $ref, (int) $amount, $cur, $kind, (string) ( $res['note_to_payer'] ?? ( 'reversal' === $kind ? 'PayPal reversal' : 'PayPal refund' ) ) );
		return (int) $order['id'];
	}

	/**
	 * @param array<string,mixed> $res Dispute resource.
	 */
	private static function dispute_event( string $type, array $res ): ?int {
		$order_id = null;
		foreach ( (array) ( $res['disputed_transactions'] ?? array() ) as $tx ) {
			$capture_id = (string) ( $tx['seller_transaction_id'] ?? '' );
			if ( '' === $capture_id ) {
				continue;
			}
			global $wpdb;
			$pt  = Schema::table( 'payments' );
			$oid = $wpdb->get_var( $wpdb->prepare( "SELECT order_id FROM {$pt} WHERE capture_id = %s", $capture_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( ! $oid ) {
				continue;
			}
			$order_id = (int) $oid;
			if ( 'CUSTOMER.DISPUTE.CREATED' === $type ) {
				Orders::add_flag( $order_id, 'disputed' );
				if ( 'suspend' === Settings::get( 'paypal.dispute_policy' ) ) {
					Entitlements::revoke_for_order( $order_id, 'Suspended: PayPal dispute ' . ( $res['dispute_id'] ?? '' ), 'revoked' );
				}
			}
			Audit::log( strtolower( str_replace( '.', '_', $type ) ), 'order', $order_id, array( 'dispute' => (string) ( $res['dispute_id'] ?? '' ), 'reason' => (string) ( $res['reason'] ?? '' ), 'outcome' => (string) ( $res['dispute_outcome']['outcome_code'] ?? '' ) ), 0 );
		}
		return $order_id;
	}
}
