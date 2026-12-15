<?php
/**
 * Invoices and credit notes: atomic numbering, immutable snapshots, private PDFs.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Billing;

use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Invoice numbers come from a locked counter (one sequence per prefix after
 * placeholder expansion, e.g. per year), so retries never burn or reuse numbers.
 */
final class Invoices {

	public static function init(): void {
		Jobs::register( 'invoice_pdf', static fn( array $job ) => self::generate_pdf( 'invoice', (int) $job['object_id'] ) );
		Jobs::register( 'credit_pdf', static fn( array $job ) => self::generate_pdf( 'credit', (int) $job['object_id'] ) );
	}

	/**
	 * Expand "{Y}" / "{m}" placeholders and allocate the next number.
	 */
	public static function allocate_number( string $prefix_template, string $sequence_base ): string {
		$prefix  = strtr( $prefix_template, array( '{Y}' => gmdate( 'Y' ), '{m}' => gmdate( 'm' ) ) );
		$seq     = Lock::next_sequence( $sequence_base . ':' . $prefix );
		$padding = max( 1, min( 10, (int) Settings::get( 'invoice.padding', 5 ) ) );
		return $prefix . str_pad( (string) $seq, $padding, '0', STR_PAD_LEFT );
	}

	/** Seller details frozen into each document. */
	public static function seller(): array {
		return array(
			'legal_name'      => (string) Settings::get( 'invoice.legal_name' ),
			'trading_name'    => (string) Settings::get( 'invoice.trading_name' ),
			'address'         => (string) Settings::get( 'invoice.address' ),
			'email'           => (string) Settings::get( 'invoice.email' ),
			'phone'           => (string) Settings::get( 'invoice.phone' ),
			'tax_id'          => (string) Settings::get( 'invoice.tax_id' ),
			'registration_id' => (string) Settings::get( 'invoice.registration_id' ),
			'logo_id'         => (int) Settings::get( 'invoice.logo_id' ),
			'footer'          => (string) Settings::get( 'invoice.footer' ),
			'terms'           => (string) Settings::get( 'invoice.terms' ),
			'date_format'     => (string) Settings::get( 'invoice.date_format', 'd/m/Y' ),
		);
	}

	/**
	 * Create the (single) invoice for a paid order. Idempotent.
	 */
	public static function create_for_order( int $order_id ): int {
		global $wpdb;
		$t = Schema::table( 'invoices' );
		return Lock::with(
			'invoice:order:' . $order_id,
			static function () use ( $wpdb, $t, $order_id ) {
				$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE order_id = %d", $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $existing ) {
					return (int) $existing;
				}
				$order    = Orders::get( $order_id );
				$items    = Orders::items( $order_id );
				$taxes    = Orders::taxes( $order_id );
				$payment  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'payments' ) . " WHERE order_id = %d AND status = 'completed' ORDER BY id ASC LIMIT 1", $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$ents     = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'entitlements' ) . ' WHERE order_id = %d', $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				$by_item  = array();
				foreach ( (array) $ents as $e ) {
					$by_item[ (int) $e['order_item_id'] ] = $e;
				}
				$tax_snap = json_decode( (string) $order['tax_snapshot'], true ) ?: array();
				$number   = self::allocate_number( (string) Settings::get( 'invoice.prefix', 'INV-{Y}-' ), 'invoice' );
				$lines    = array();
				foreach ( $items as $it ) {
					$e       = $by_item[ (int) $it['id'] ] ?? null;
					$lines[] = array(
						'description'      => $it['title'],
						'quantity'         => (int) $it['quantity'],
						'unit_price_minor' => (int) $it['unit_price_minor'],
						'discount_minor'   => (int) $it['discount_minor'],
						'taxable_minor'    => (int) $it['taxable_minor'],
						'tax_minor'        => (int) $it['tax_minor'],
						'total_minor'      => (int) $it['total_minor'],
						'duration'         => array( (int) $it['duration_value'], (string) $it['duration_unit'] ),
						'access_start'     => $e['starts_at'] ?? null,
						'access_end'       => $e['expires_at'] ?? null,
					);
				}
				$snapshot = array(
					'type'      => 'invoice',
					'number'    => $number,
					'issued_at' => Db::now(),
					'seller'    => self::seller(),
					'buyer'     => Orders::billing( $order ),
					'order'     => array(
						'number'          => $order['number'],
						'paypal_order_id' => $order['paypal_order_id'],
						'capture_id'      => $payment['capture_id'] ?? '',
						'paid_at'         => $order['paid_at'],
						'payment_method'  => 'PayPal',
					),
					'currency'  => $order['currency'],
					'inclusive' => (bool) $order['prices_include_tax'],
					'lines'     => $lines,
					'taxes'     => array_map(
						static fn( $x ) => array( 'label' => $x['label'], 'jurisdiction' => $x['jurisdiction'], 'rate_ppm' => (int) $x['rate_ppm'], 'taxable_minor' => (int) $x['taxable_minor'], 'tax_minor' => (int) $x['tax_minor'] ),
						$taxes
					),
					'notes'     => (array) ( $tax_snap['notes'] ?? array() ),
					'totals'    => array(
						'subtotal_minor' => (int) $order['subtotal_minor'],
						'discount_minor' => (int) $order['discount_minor'],
						'tax_minor'      => (int) $order['tax_minor'],
						'total_minor'    => (int) $order['total_minor'],
						'paid_minor'     => (int) ( $payment['amount_minor'] ?? 0 ),
						'balance_minor'  => (int) $order['total_minor'] - (int) ( $payment['amount_minor'] ?? 0 ),
					),
				);
				$id = Db::transaction(
					static function () use ( $order, $number, $snapshot, $lines ) {
						$id = Db::insert(
							'invoices',
							array(
								'number'      => $number,
								'order_id'    => (int) $order['id'],
								'user_id'     => (int) $order['user_id'],
								'status'      => 'final',
								'currency'    => $order['currency'],
								'total_minor' => (int) $order['total_minor'],
								'tax_minor'   => (int) $order['tax_minor'],
								'snapshot'    => wp_json_encode( $snapshot ),
								'pdf_status'  => 'pending',
								'issued_at'   => $snapshot['issued_at'],
							)
						);
						foreach ( $lines as $l ) {
							Db::insert(
								'invoice_items',
								array(
									'invoice_id'       => $id,
									'description'      => $l['description'],
									'quantity'         => $l['quantity'],
									'unit_price_minor' => $l['unit_price_minor'],
									'discount_minor'   => $l['discount_minor'],
									'taxable_minor'    => $l['taxable_minor'],
									'tax_minor'        => $l['tax_minor'],
									'total_minor'      => $l['total_minor'],
									'access_start'     => $l['access_start'],
									'access_end'       => $l['access_end'],
								)
							);
						}
						return $id;
					}
				);
				Audit::log( 'invoice_issued', 'invoice', $id, array( 'number' => $number, 'order' => $order_id ), 0 );
				return $id;
			}
		);
	}

	/**
	 * Credit note for a recorded refund. Idempotent (unique refund_id).
	 */
	public static function create_credit_note( int $refund_id ): ?int {
		global $wpdb;
		$t = Schema::table( 'credit_notes' );
		return Lock::with(
			'credit:' . $refund_id,
			static function () use ( $wpdb, $t, $refund_id ) {
				$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE refund_id = %d", $refund_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $existing ) {
					return (int) $existing;
				}
				$refund  = Db::row( 'refunds', $refund_id );
				$invoice = $refund ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'invoices' ) . ' WHERE order_id = %d', $refund['order_id'] ), ARRAY_A ) : null; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				if ( ! $refund || ! $invoice ) {
					return null;
				}
				$inv    = json_decode( (string) $invoice['snapshot'], true );
				$amount = (int) $refund['amount_minor'];
				$total  = max( 1, (int) $invoice['total_minor'] );
				$tax    = $refund['is_full'] ? (int) $invoice['tax_minor'] : \ESP\CoursePlatform\Support\Money::div_round( $amount * (int) $invoice['tax_minor'], $total );
				$number = self::allocate_number( (string) Settings::get( 'invoice.credit_prefix', 'CN-{Y}-' ), 'credit' );
				$snap   = array(
					'type'       => 'credit',
					'number'     => $number,
					'issued_at'  => Db::now(),
					'seller'     => self::seller(),
					'buyer'      => $inv['buyer'] ?? array(),
					'invoice'    => array( 'number' => $invoice['number'], 'issued_at' => $invoice['issued_at'] ),
					'order'      => $inv['order'] ?? array(),
					'refund'     => array( 'id' => $refund['provider_refund_id'], 'kind' => $refund['kind'], 'reason' => $refund['reason'], 'full' => (bool) $refund['is_full'] ),
					'currency'   => $invoice['currency'],
					'lines'      => array_map(
						static fn( $l ) => array( 'description' => $l['description'] ),
						(array) ( $inv['lines'] ?? array() )
					),
					'taxes'      => $refund['is_full'] ? (array) ( $inv['taxes'] ?? array() ) : array(),
					'totals'     => array(
						'net_minor'   => $amount - $tax,
						'tax_minor'   => $tax,
						'total_minor' => $amount,
					),
				);
				$id = Db::insert(
					'credit_notes',
					array(
						'number'      => $number,
						'refund_id'   => $refund_id,
						'invoice_id'  => (int) $invoice['id'],
						'order_id'    => (int) $refund['order_id'],
						'user_id'     => (int) $invoice['user_id'],
						'currency'    => $invoice['currency'],
						'total_minor' => $amount,
						'tax_minor'   => $tax,
						'snapshot'    => wp_json_encode( $snap ),
						'pdf_status'  => 'pending',
						'issued_at'   => $snap['issued_at'],
					)
				);
				Jobs::push( 'credit_pdf', $id );
				Audit::log( 'credit_note_issued', 'credit_note', $id, array( 'number' => $number ), 0 );
				return $id;
			}
		);
	}

	/**
	 * Render and store a PDF. Re-running replaces only the file; the number never changes.
	 */
	public static function generate_pdf( string $type, int $id ): string {
		$table = 'credit' === $type ? 'credit_notes' : 'invoices';
		$row   = Db::row( $table, $id );
		if ( ! $row ) {
			throw new \RuntimeException( 'Document not found.' );
		}
		$snapshot = json_decode( (string) $row['snapshot'], true );
		$pdf      = \ESP\CoursePlatform\Support\I18n::for_user( (int) ( $row['user_id'] ?? 0 ), static fn() => InvoicePdf::render( $snapshot ) ); // Customer's language.
		$dir      = 'invoices/' . substr( (string) $row['issued_at'], 0, 4 );
		wp_mkdir_p( Storage::path( $dir ) );
		$rel = $row['pdf_path'] ?: $dir . '/' . sanitize_file_name( $row['number'] ) . '-' . substr( Db::uuid(), 0, 12 ) . '.pdf';
		if ( false === file_put_contents( Storage::path( $rel ), $pdf ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			throw new \RuntimeException( 'Could not write PDF.' );
		}
		Db::update( $table, array( 'pdf_path' => $rel, 'pdf_status' => 'ready' ), array( 'id' => $id ) );
		if ( 'invoice' === $type ) {
			Jobs::push( 'email_invoice', $id, array(), 0 );
		} else {
			Jobs::push( 'email_refund', $id, array(), 0 );
		}
		return $rel;
	}

	/**
	 * Absolute PDF path, generating it on demand if missing.
	 */
	public static function pdf_file( string $type, int $id ): ?string {
		$table = 'credit' === $type ? 'credit_notes' : 'invoices';
		$row   = Db::row( $table, $id );
		if ( ! $row ) {
			return null;
		}
		if ( 'ready' !== $row['pdf_status'] || ! is_file( Storage::path( (string) $row['pdf_path'] ) ) ) {
			$rel = self::generate_pdf( $type, $id );
			return Storage::path( $rel );
		}
		return Storage::path( (string) $row['pdf_path'] );
	}

	/** Can this user download the document? Owner or finance staff only. */
	public static function can_access( string $type, int $id, int $user_id ): bool {
		$row = Db::row( 'credit' === $type ? 'credit_notes' : 'invoices', $id );
		if ( ! $row || ! $user_id ) {
			return false;
		}
		return (int) $row['user_id'] === $user_id || user_can( $user_id, 'cp_view_finance' );
	}

	/** Stream a PDF after an ownership check (caller verifies). */
	public static function stream( string $type, int $id ): void {
		$file = self::pdf_file( $type, $id );
		$row  = Db::row( 'credit' === $type ? 'credit_notes' : 'invoices', $id );
		if ( ! $file || ! is_file( $file ) ) {
			wp_die( esc_html__( 'Document unavailable.', 'esp-course-platform' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $row['number'] ) . '.pdf"' );
		header( 'Content-Length: ' . filesize( $file ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		exit;
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_user( int $user_id ): array {
		global $wpdb;
		$t = Schema::table( 'invoices' );
		$c = Schema::table( 'credit_notes' );
		$inv = $wpdb->get_results( $wpdb->prepare( "SELECT id, number, order_id, currency, total_minor, issued_at, 'invoice' AS type FROM {$t} WHERE user_id = %d", $user_id ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$cn  = $wpdb->get_results( $wpdb->prepare( "SELECT id, number, order_id, currency, total_minor, issued_at, 'credit' AS type FROM {$c} WHERE user_id = %d", $user_id ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$all = array_merge( $inv, $cn );
		usort( $all, static fn( $a, $b ) => strcmp( $b['issued_at'], $a['issued_at'] ) );
		return $all;
	}

	/** Private download URL (REST; owner check on request). */
	public static function download_url( string $type, int $id ): string {
		return add_query_arg(
			array( '_wpnonce' => wp_create_nonce( 'wp_rest' ) ),
			rest_url( 'course-platform/v1/' . ( 'credit' === $type ? 'credit-notes' : 'invoices' ) . '/' . $id . '/download' )
		);
	}
}
