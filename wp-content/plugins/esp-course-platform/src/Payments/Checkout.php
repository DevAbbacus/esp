<?php
/**
 * PayPal checkout: server-side order creation and capture with strict verification.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Payments;

use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The browser only relays "approved"; access is granted solely from a capture
 * response or capture lookup that this server obtained from PayPal and verified.
 */
final class Checkout {

	/**
	 * Create local + PayPal orders. Returns the PayPal order id for the JS SDK.
	 *
	 * @param array<string,string> $billing Clean billing.
	 * @return array{order_id:int,number:string,paypal_order_id:string}
	 */
	public static function start( int $user_id, int $package_id, array $billing ): array {
		if ( ! PayPalClient::configured() ) {
			throw new \DomainException( __( 'Payments are not available yet. Please try again later.', 'esp-course-platform' ) );
		}
		$order = Orders::create( $user_id, $package_id, $billing );
		$items = Orders::items( (int) $order['id'] );
		$cur   = (string) $order['currency'];
		$dec   = static fn( $v ) => Money::to_decimal( (int) $v, $cur );

		$pp_items = array();
		foreach ( $items as $it ) {
			$pp_items[] = array(
				'name'        => mb_substr( (string) $it['title'], 0, 127 ),
				'quantity'    => (string) $it['quantity'],
				'category'    => 'DIGITAL_GOODS',
				'sku'         => 'pkg-' . (int) $it['package_id'],
				'unit_amount' => array( 'currency_code' => $cur, 'value' => $dec( $it['taxable_minor'] ) ),
				'tax'         => array( 'currency_code' => $cur, 'value' => $dec( $it['tax_minor'] ) ),
			);
		}
		$payload = array(
			'intent'              => 'CAPTURE',
			'purchase_units'      => array(
				array(
					'reference_id' => $order['number'],
					'custom_id'    => (string) $order['id'],
					'invoice_id'   => $order['number'],
					'description'  => mb_substr( (string) $items[0]['title'], 0, 127 ),
					'amount'       => array(
						'currency_code' => $cur,
						'value'         => $dec( $order['total_minor'] ),
						'breakdown'     => array(
							'item_total' => array( 'currency_code' => $cur, 'value' => $dec( $order['subtotal_minor'] ) ),
							'tax_total'  => array( 'currency_code' => $cur, 'value' => $dec( $order['tax_minor'] ) ),
						),
					),
					'items'        => $pp_items,
				),
			),
			'application_context' => array(
				'brand_name'          => mb_substr( (string) ( Settings::get( 'paypal.brand_name' ) ?: get_bloginfo( 'name' ) ), 0, 127 ),
				'shipping_preference' => 'NO_SHIPPING',
				'user_action'         => 'PAY_NOW',
			),
		);
		$merchant = (string) Settings::get( 'paypal.merchant_id' );
		if ( '' !== $merchant ) {
			$payload['purchase_units'][0]['payee'] = array( 'merchant_id' => $merchant );
		}

		list( $code, $data ) = PayPalClient::create_order( $payload, 'cp-create-' . $order['number'] );
		if ( $code >= 300 || empty( $data['id'] ) ) {
			Orders::set_status( (int) $order['id'], 'failed' );
			Audit::log( 'paypal_create_failed', 'order', (int) $order['id'], array( 'http' => $code, 'debug_id' => $data['debug_id'] ?? '', 'issue' => $data['details'][0]['issue'] ?? ( $data['name'] ?? '' ) ), $user_id );
			throw new \DomainException( __( 'PayPal could not start the payment. Please try again.', 'esp-course-platform' ) );
		}
		Orders::set_status( (int) $order['id'], 'awaiting_payment', array( 'paypal_order_id' => (string) $data['id'] ) );
		return array( 'order_id' => (int) $order['id'], 'number' => (string) $order['number'], 'paypal_order_id' => (string) $data['id'] );
	}

	/**
	 * Capture after buyer approval. Safe to call repeatedly (idempotency key + local lock).
	 *
	 * @return array<string,mixed> Fresh order row.
	 */
	public static function capture( int $order_id ): array {
		return Lock::with(
			'capture:' . $order_id,
			static function () use ( $order_id ) {
				$order = Orders::get( $order_id );
				if ( ! $order || ! $order['paypal_order_id'] ) {
					throw new \DomainException( __( 'Order not found.', 'esp-course-platform' ) );
				}
				if ( in_array( $order['status'], array( 'paid', 'partially_refunded', 'refunded', 'reversed' ), true ) ) {
					return $order;
				}
				try {
					list( $code, $data ) = PayPalClient::capture_order( (string) $order['paypal_order_id'], 'cp-capture-' . $order['number'] );
				} catch ( \RuntimeException $e ) {
					// Timeout/transport error: PayPal may or may not have captured. Reconcile later.
					Orders::set_status( $order_id, 'capture_uncertain' );
					Audit::log( 'paypal_capture_uncertain', 'order', $order_id, array( 'error' => $e->getMessage() ), 0 );
					return Orders::get( $order_id );
				}
				if ( 422 === $code && 'ORDER_ALREADY_CAPTURED' === ( $data['details'][0]['issue'] ?? '' ) ) {
					list( $code, $data ) = PayPalClient::get_order( (string) $order['paypal_order_id'] );
				}
				if ( 422 === $code && 'INSTRUMENT_DECLINED' === ( $data['details'][0]['issue'] ?? '' ) ) {
					// Buyer can choose another funding source; keep the order open.
					throw new \DomainException( 'INSTRUMENT_DECLINED' );
				}
				if ( $code >= 300 ) {
					Audit::log( 'paypal_capture_failed', 'order', $order_id, array( 'http' => $code, 'debug_id' => $data['debug_id'] ?? '', 'issue' => $data['details'][0]['issue'] ?? ( $data['name'] ?? '' ) ), 0 );
					if ( $code >= 500 ) {
						Orders::set_status( $order_id, 'capture_uncertain' );
						return Orders::get( $order_id );
					}
					Orders::set_status( $order_id, 'failed' );
					return Orders::get( $order_id );
				}
				return self::apply_order_response( $order, $data );
			},
			90,
			30.0
		);
	}

	/**
	 * Interpret a PayPal order representation (from capture or GET) for a local order.
	 *
	 * @param array<string,mixed> $order Local order.
	 * @param array<string,mixed> $data  PayPal order.
	 * @return array<string,mixed> Fresh order row.
	 */
	public static function apply_order_response( array $order, array $data ): array {
		$order_id = (int) $order['id'];
		$capture  = self::extract_capture( $data );
		$problem  = self::validate( $order, $data, $capture );
		if ( null !== $problem ) {
			Orders::add_flag( $order_id, 'verification_failed' );
			Audit::log( 'payment_verification_failed', 'order', $order_id, array( 'reason' => $problem ), 0 );
			Orders::set_status( $order_id, 'failed' );
			return Orders::get( $order_id );
		}
		$status = strtoupper( (string) ( $capture['status'] ?? '' ) );
		if ( 'COMPLETED' === $status ) {
			return Orders::fulfil( $order_id, self::capture_fields( $capture, $data ) );
		}
		if ( 'PENDING' === $status ) {
			Orders::set_status( $order_id, 'payment_pending' );
			Audit::log( 'payment_pending', 'order', $order_id, array( 'reason' => $capture['status_details']['reason'] ?? '' ), 0 );
		} elseif ( in_array( $status, array( 'DECLINED', 'FAILED' ), true ) ) {
			Orders::set_status( $order_id, 'failed' );
		}
		return Orders::get( $order_id );
	}

	/**
	 * First capture in the PayPal order, or null.
	 *
	 * @param array<string,mixed> $data PayPal order.
	 * @return array<string,mixed>|null
	 */
	public static function extract_capture( array $data ): ?array {
		$c = $data['purchase_units'][0]['payments']['captures'][0] ?? null;
		return is_array( $c ) ? $c : null;
	}

	/**
	 * Strict checks. Returns a reason string on failure.
	 *
	 * @param array<string,mixed>      $order   Local order.
	 * @param array<string,mixed>      $data    PayPal order.
	 * @param array<string,mixed>|null $capture Capture.
	 */
	public static function validate( array $order, array $data, ?array $capture ): ?string {
		if ( ( $data['id'] ?? '' ) !== $order['paypal_order_id'] ) {
			return 'paypal_order_id_mismatch';
		}
		$unit = $data['purchase_units'][0] ?? array();
		if ( (string) ( $unit['custom_id'] ?? '' ) !== (string) $order['id'] && (string) ( $capture['custom_id'] ?? '' ) !== (string) $order['id'] ) {
			return 'custom_id_mismatch';
		}
		if ( ! $capture ) {
			return 'no_capture';
		}
		$amount = $capture['amount'] ?? array();
		if ( strtoupper( (string) ( $amount['currency_code'] ?? '' ) ) !== $order['currency'] ) {
			return 'currency_mismatch';
		}
		if ( Money::parse( (string) ( $amount['value'] ?? '' ), (string) $order['currency'] ) !== (int) $order['total_minor'] ) {
			return 'amount_mismatch';
		}
		$expected_merchant = (string) Settings::get( 'paypal.merchant_id' );
		$payee             = (string) ( $unit['payee']['merchant_id'] ?? '' );
		if ( '' !== $expected_merchant && $payee !== $expected_merchant ) {
			return 'merchant_mismatch';
		}
		return null;
	}

	/**
	 * @param array<string,mixed> $capture Capture.
	 * @param array<string,mixed> $data    PayPal order.
	 * @return array{capture_id:string,amount_minor:int,currency:string,payee:string,payer:string,raw_status:string}
	 */
	public static function capture_fields( array $capture, array $data ): array {
		$cur = strtoupper( (string) $capture['amount']['currency_code'] );
		return array(
			'capture_id'   => (string) $capture['id'],
			'amount_minor' => (int) Money::parse( (string) $capture['amount']['value'], $cur ),
			'currency'     => $cur,
			'payee'        => (string) ( $data['purchase_units'][0]['payee']['merchant_id'] ?? '' ),
			'payer'        => (string) ( $data['payer']['payer_id'] ?? '' ),
			'raw_status'   => (string) $capture['status'],
		);
	}
}
