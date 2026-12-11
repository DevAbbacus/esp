<?php
/**
 * Orders: creation with server-side totals, and idempotent fulfilment.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Billing;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Status flow: pending → awaiting_payment → (payment_pending | capture_uncertain) → paid
 *              → partially_refunded | refunded | reversed. Also failed, cancelled.
 */
final class Orders {

	public const STATUSES = array( 'pending', 'awaiting_payment', 'payment_pending', 'capture_uncertain', 'paid', 'partially_refunded', 'refunded', 'reversed', 'failed', 'cancelled' );

	/** Billing fields collected at checkout. */
	public const BILLING_FIELDS = array( 'name', 'company', 'email', 'address1', 'address2', 'city', 'postcode', 'region', 'country', 'tax_id' );

	/**
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		return Db::row( 'orders', $id );
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function by_paypal_id( string $paypal_order_id ): ?array {
		global $wpdb;
		$t = Schema::table( 'orders' );
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE paypal_order_id = %s", $paypal_order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $r ?: null;
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function items( int $order_id ): array {
		global $wpdb;
		$t = Schema::table( 'order_items' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE order_id = %d ORDER BY id ASC", $order_id ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function taxes( int $order_id ): array {
		global $wpdb;
		$t = Schema::table( 'order_taxes' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE order_id = %d ORDER BY id ASC", $order_id ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Validate and normalise billing input.
	 *
	 * @param array<string,mixed> $input Raw.
	 * @return array<string,string>
	 * @throws \InvalidArgumentException With a user-facing message.
	 */
	public static function clean_billing( array $input ): array {
		$b = array();
		foreach ( self::BILLING_FIELDS as $f ) {
			$b[ $f ] = isset( $input[ $f ] ) ? sanitize_text_field( wp_unslash( (string) $input[ $f ] ) ) : '';
			$b[ $f ] = substr( $b[ $f ], 0, 190 );
		}
		$b['country'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $b['country'] ), 0, 2 ) );
		$b['region']  = strtoupper( $b['region'] );
		$b['email']   = sanitize_email( $b['email'] );
		$b['tax_id']  = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', $b['tax_id'] ) );
		if ( '' === $b['name'] ) {
			throw new \InvalidArgumentException( __( 'Please enter your full name.', 'esp-course-platform' ) );
		}
		if ( ! is_email( $b['email'] ) ) {
			throw new \InvalidArgumentException( __( 'Please enter a valid email address.', 'esp-course-platform' ) );
		}
		if ( 2 !== strlen( $b['country'] ) ) {
			throw new \InvalidArgumentException( __( 'Please choose your country.', 'esp-course-platform' ) );
		}
		if ( Settings::get( 'tax.require_billing_address' ) && ( '' === $b['address1'] || '' === $b['city'] || '' === $b['postcode'] ) ) {
			throw new \InvalidArgumentException( __( 'Please enter your billing address.', 'esp-course-platform' ) );
		}
		return $b;
	}

	/**
	 * Quote a package for a billing address (no persistence).
	 *
	 * @param array<string,mixed>  $pkg     Package.
	 * @param array<string,string> $billing Billing.
	 * @return array<string,mixed>
	 */
	public static function quote( array $pkg, array $billing ): array {
		return Tax::calculate( (int) $pkg['charge_minor'], (string) $pkg['currency'], (string) $pkg['tax_class'], $billing );
	}

	/**
	 * Create a local pending order for the authenticated user from server-side data.
	 *
	 * @param array<string,string> $billing Clean billing.
	 * @return array<string,mixed> Order row.
	 */
	public static function create( int $user_id, int $package_id, array $billing ): array {
		$pkg = Packages::get( $package_id );
		if ( ! $pkg || ! Packages::is_purchasable( $pkg ) ) {
			throw new \InvalidArgumentException( __( 'This package is not available for purchase.', 'esp-course-platform' ) );
		}
		$tax = self::quote( $pkg, $billing );
		if ( $tax['total_minor'] <= 0 ) {
			throw new \InvalidArgumentException( __( 'This package is not available for purchase.', 'esp-course-platform' ) );
		}
		$env = (string) Settings::get( 'paypal.environment', 'sandbox' );
		return Db::transaction(
			static function () use ( $user_id, $pkg, $billing, $tax, $env ) {
				$id = Db::insert(
					'orders',
					array(
						'number'             => 'TMP-' . Db::uuid(),
						'user_id'            => $user_id,
						'status'             => 'pending',
						'currency'           => $pkg['currency'],
						'subtotal_minor'     => $tax['taxable_minor'],
						'discount_minor'     => 0,
						'tax_minor'          => $tax['tax_minor'],
						'total_minor'        => $tax['total_minor'],
						'prices_include_tax' => $tax['inclusive'] ? 1 : 0,
						'billing'            => wp_json_encode( $billing ),
						'tax_snapshot'       => wp_json_encode(
							array(
								'components'   => $tax['components'],
								'notes'        => $tax['notes'],
								'inclusive'    => $tax['inclusive'],
								'seller'       => Settings::get( 'tax.seller_country' ),
								'jurisdiction' => Settings::get( 'tax.jurisdiction_label' ),
								'rounding'     => Settings::get( 'tax.rounding' ),
							)
						),
						'paypal_env'         => 'live' === $env ? 'live' : 'sandbox',
						'created_at'         => Db::now(),
						'updated_at'         => Db::now(),
					)
				);
				$number = 'CP-' . gmdate( 'Ymd' ) . '-' . str_pad( (string) $id, 6, '0', STR_PAD_LEFT );
				Db::update( 'orders', array( 'number' => $number ), array( 'id' => $id ) );
				Db::insert(
					'order_items',
					array(
						'order_id'         => $id,
						'package_id'       => $pkg['id'],
						'title'            => $pkg['title'],
						'quantity'         => 1,
						'unit_price_minor' => $pkg['charge_minor'],
						'discount_minor'   => 0,
						'taxable_minor'    => $tax['taxable_minor'],
						'tax_minor'        => $tax['tax_minor'],
						'total_minor'      => $tax['total_minor'],
						'tax_class'        => $pkg['tax_class'],
						'duration_value'   => $pkg['duration_value'],
						'duration_unit'    => $pkg['duration_unit'],
					)
				);
				foreach ( $tax['components'] as $c ) {
					Db::insert(
						'order_taxes',
						array(
							'order_id'      => $id,
							'rule_id'       => $c['rule_id'] ?: null,
							'label'         => $c['label'],
							'jurisdiction'  => $c['jurisdiction'],
							'rate_ppm'      => $c['rate_ppm'],
							'taxable_minor' => $c['taxable_minor'],
							'tax_minor'     => $c['tax_minor'],
						)
					);
				}
				return Db::row( 'orders', $id );
			}
		);
	}

	public static function set_status( int $order_id, string $status, array $extra = array() ): void {
		Db::update( 'orders', array_merge( $extra, array( 'status' => $status, 'updated_at' => Db::now() ) ), array( 'id' => $order_id ) );
	}

	public static function add_flag( int $order_id, string $flag ): void {
		$o = self::get( $order_id );
		if ( ! $o ) {
			return;
		}
		$flags = array_filter( explode( ',', (string) $o['flags'] ) );
		if ( ! in_array( $flag, $flags, true ) ) {
			$flags[] = $flag;
			Db::update( 'orders', array( 'flags' => implode( ',', $flags ), 'updated_at' => Db::now() ), array( 'id' => $order_id ) );
		}
	}

	/**
	 * Fulfil a verified, completed capture. Idempotent and serialised per order:
	 * one payment row (unique capture id), entitlements (unique per item), one invoice.
	 *
	 * @param array{capture_id:string,amount_minor:int,currency:string,payee:string,payer:string,raw_status:string} $capture Verified capture.
	 * @return array<string,mixed> Fresh order row.
	 */
	public static function fulfil( int $order_id, array $capture ): array {
		return Lock::with(
			'order:' . $order_id,
			static function () use ( $order_id, $capture ) {
				$order = self::get( $order_id );
				if ( ! $order ) {
					throw new \RuntimeException( 'Order not found.' );
				}
				if ( (int) $capture['amount_minor'] !== (int) $order['total_minor'] || strtoupper( $capture['currency'] ) !== $order['currency'] ) {
					self::add_flag( $order_id, 'amount_mismatch' );
					Audit::log( 'payment_amount_mismatch', 'order', $order_id, array( 'expected' => (int) $order['total_minor'], 'got' => (int) $capture['amount_minor'], 'currency' => $capture['currency'] ), 0 );
					throw new \DomainException( 'Captured amount or currency does not match the order.' );
				}
				$already = in_array( $order['status'], array( 'paid', 'partially_refunded', 'refunded', 'reversed' ), true );
				$paid_at = $order['paid_at'] ?: Db::now();

				Db::transaction(
					static function () use ( $order, $capture, $already, $paid_at ) {
						global $wpdb;
						$pt = Schema::table( 'payments' );
						$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$pt} WHERE capture_id = %s", $capture['capture_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						if ( ! $exists ) {
							Db::insert(
								'payments',
								array(
									'order_id'          => (int) $order['id'],
									'provider'          => 'paypal',
									'capture_id'        => $capture['capture_id'],
									'status'            => 'completed',
									'amount_minor'      => (int) $capture['amount_minor'],
									'currency'          => strtoupper( $capture['currency'] ),
									'payee_merchant_id' => (string) $capture['payee'],
									'payer_id'          => (string) $capture['payer'],
									'raw_status'        => (string) $capture['raw_status'],
									'created_at'        => Db::now(),
									'updated_at'        => Db::now(),
								)
							);
						} else {
							$wpdb->update( $pt, array( 'status' => 'completed', 'raw_status' => $capture['raw_status'], 'updated_at' => Db::now() ), array( 'id' => $exists ) );
						}
						if ( ! $already ) {
							self::set_status( (int) $order['id'], 'paid', array( 'paid_at' => $paid_at ) );
						}
					}
				);

				$order = self::get( $order_id );
				// A refund/reversal recorded before completion (out-of-order events) means no access.
				$fully_refunded = (int) $order['refunded_minor'] >= (int) $order['total_minor'];
				if ( $fully_refunded && 'paid' === $order['status'] ) {
					self::set_status( $order_id, 'refunded' );
				} elseif ( (int) $order['refunded_minor'] > 0 && 'paid' === $order['status'] ) {
					self::set_status( $order_id, 'partially_refunded' );
				}
				if ( ! $fully_refunded && ! in_array( $order['status'], array( 'refunded', 'reversed' ), true ) ) {
					foreach ( self::items( $order_id ) as $item ) {
						Entitlements::grant_for_item( $order, $item, $paid_at );
					}
				}
				$invoice_id = Invoices::create_for_order( $order_id );
				global $wpdb;
				$refund_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . Schema::table( 'refunds' ) . ' WHERE order_id = %d', $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				foreach ( $refund_ids as $rid ) {
					Invoices::create_credit_note( (int) $rid );
				}
				if ( ! $already ) {
					Jobs::push( 'invoice_pdf', $invoice_id );
					Jobs::push( 'email_purchase', $order_id, array(), 5 );
					Audit::log( 'order_paid', 'order', $order_id, array( 'capture' => $capture['capture_id'], 'amount' => Money::to_decimal( (int) $capture['amount_minor'], $capture['currency'] ) ), 0 );
					do_action( 'espcp_order_paid', $order_id );
				}
				return self::get( $order_id );
			},
			60,
			20.0
		);
	}

	/**
	 * Orders for a user (dashboard).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_user( int $user_id, int $limit = 50 ): array {
		global $wpdb;
		$t = Schema::table( 'orders' );
		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d AND status NOT IN ('pending','cancelled') ORDER BY id DESC LIMIT %d", $user_id, $limit ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/** @return array<string,string> */
	public static function billing( array $order ): array {
		$b = json_decode( (string) $order['billing'], true );
		return is_array( $b ) ? $b : array();
	}

	public static function status_label( string $status ): string {
		$labels = array(
			'pending'            => __( 'Pending', 'esp-course-platform' ),
			'awaiting_payment'   => __( 'Awaiting payment', 'esp-course-platform' ),
			'payment_pending'    => __( 'Payment pending', 'esp-course-platform' ),
			'capture_uncertain'  => __( 'Checking payment', 'esp-course-platform' ),
			'paid'               => __( 'Paid', 'esp-course-platform' ),
			'partially_refunded' => __( 'Partially refunded', 'esp-course-platform' ),
			'refunded'           => __( 'Refunded', 'esp-course-platform' ),
			'reversed'           => __( 'Reversed', 'esp-course-platform' ),
			'failed'             => __( 'Failed', 'esp-course-platform' ),
			'cancelled'          => __( 'Cancelled', 'esp-course-platform' ),
		);
		return $labels[ $status ] ?? $status;
	}
}
