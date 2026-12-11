<?php
/**
 * Reports: revenue, tax, refunds, package sales, customers, viewing, suspicious sessions.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Support\Csv;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Date-filtered aggregates with CSV export.
 */
final class Reports {

	/** @return array{0:string,1:string} UTC range */
	private static function range(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$from = isset( $_GET['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['from'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : gmdate( 'Y-m-01' );
		$to   = isset( $_GET['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['to'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : gmdate( 'Y-m-d' );
		// phpcs:enable
		return array( $from, $to );
	}

	/**
	 * @return array<string,array{0:string[],1:array<int,array<int,mixed>>}>
	 */
	public static function data( string $from, string $to ): array {
		global $wpdb;
		$o  = Schema::table( 'orders' );
		$oi = Schema::table( 'order_items' );
		$ot = Schema::table( 'order_taxes' );
		$r  = Schema::table( 'refunds' );
		$e  = Schema::table( 'entitlements' );
		$wp = Schema::table( 'watch_progress' );
		$ps = Schema::table( 'playback_sessions' );
		$a  = $from . ' 00:00:00';
		$b  = $to . ' 23:59:59';
		$m  = static fn( $v, $c ) => Money::to_decimal( (int) $v, (string) $c );
		$out = array();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT currency, COUNT(*) n, SUM(subtotal_minor) net, SUM(tax_minor) tax, SUM(total_minor) gross, SUM(refunded_minor) refunded FROM {$o} WHERE paid_at BETWEEN %s AND %s GROUP BY currency", $a, $b ), ARRAY_A );
		$out['revenue'] = array( array( 'Currency', 'Paid orders', 'Net', 'Tax', 'Gross', 'Refunded', 'Gross after refunds' ), array_map( static fn( $x ) => array( $x['currency'], $x['n'], $m( $x['net'], $x['currency'] ), $m( $x['tax'], $x['currency'] ), $m( $x['gross'], $x['currency'] ), $m( $x['refunded'], $x['currency'] ), $m( $x['gross'] - $x['refunded'], $x['currency'] ) ), $rows ) );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT o.currency, t.label, t.jurisdiction, t.rate_ppm, COUNT(*) n, SUM(t.taxable_minor) base, SUM(t.tax_minor) tax FROM {$ot} t INNER JOIN {$o} o ON o.id = t.order_id WHERE o.paid_at BETWEEN %s AND %s GROUP BY o.currency, t.label, t.jurisdiction, t.rate_ppm ORDER BY t.jurisdiction", $a, $b ), ARRAY_A );
		$out['tax'] = array( array( 'Currency', 'Tax', 'Jurisdiction', 'Rate', 'Orders', 'Taxable', 'Tax collected' ), array_map( static fn( $x ) => array( $x['currency'], $x['label'], $x['jurisdiction'], \ESP\CoursePlatform\Billing\Tax::rate_label( (int) $x['rate_ppm'] ), $x['n'], $m( $x['base'], $x['currency'] ), $m( $x['tax'], $x['currency'] ) ), $rows ) );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT currency, kind, is_full, COUNT(*) n, SUM(amount_minor) amt FROM {$r} WHERE created_at BETWEEN %s AND %s GROUP BY currency, kind, is_full", $a, $b ), ARRAY_A );
		$out['refunds'] = array( array( 'Currency', 'Type', 'Full', 'Count', 'Amount' ), array_map( static fn( $x ) => array( $x['currency'], $x['kind'], $x['is_full'] ? 'yes' : 'partial', $x['n'], $m( $x['amt'], $x['currency'] ) ), $rows ) );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT i.title, o.currency, COUNT(*) n, SUM(i.total_minor) amt FROM {$oi} i INNER JOIN {$o} o ON o.id = i.order_id WHERE o.paid_at BETWEEN %s AND %s GROUP BY i.package_id, i.title, o.currency ORDER BY n DESC", $a, $b ), ARRAY_A );
		$out['packages'] = array( array( 'Package', 'Currency', 'Sales', 'Gross' ), array_map( static fn( $x ) => array( $x['title'], $x['currency'], $x['n'], $m( $x['amt'], $x['currency'] ) ), $rows ) );

		$now = Db::now();
		$out['customers'] = array(
			array( 'Metric', 'Value' ),
			array(
				array( 'Customers with active access now', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$e} WHERE status = 'active' AND starts_at <= %s AND expires_at > %s", $now, $now ) ) ),
				array( 'Access periods that expired in range', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$e} WHERE status = 'active' AND expires_at BETWEEN %s AND %s AND expires_at <= %s", $a, $b, $now ) ) ),
				array( 'Complimentary grants in range', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$e} WHERE source = 'complimentary' AND created_at BETWEEN %s AND %s", $a, $b ) ) ),
				array( 'Revoked / refunded access in range', (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$e} WHERE status IN ('revoked','refunded') AND updated_at BETWEEN %s AND %s", $a, $b ) ) ),
			),
		);

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT video_id, COUNT(*) viewers, SUM(completed) completed, AVG(CASE WHEN duration_s > 0 THEN position_s * 100.0 / duration_s ELSE 0 END) pct FROM {$wp} WHERE updated_at BETWEEN %s AND %s GROUP BY video_id ORDER BY viewers DESC LIMIT 100", $a, $b ), ARRAY_A );
		$out['viewing'] = array( array( 'Video', 'Viewers', 'Completed', 'Average position %' ), array_map( static fn( $x ) => array( get_the_title( (int) $x['video_id'] ), $x['viewers'], (int) $x['completed'], round( (float) $x['pct'] ) ), $rows ) );

		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, COUNT(*) sessions, COUNT(DISTINCT ip_hash) networks, COUNT(DISTINCT ua_hash) devices, SUM(CASE WHEN end_reason = 'replaced' THEN 1 ELSE 0 END) replaced FROM {$ps} WHERE started_at BETWEEN %s AND %s GROUP BY user_id HAVING networks >= 3 OR replaced >= 5 ORDER BY networks DESC, replaced DESC LIMIT 100", $a, $b ), ARRAY_A );
		$out['suspicious'] = array( array( 'Customer', 'Sessions', 'Networks', 'Devices', 'Streams replaced' ), array_map( static fn( $x ) => array( Menu::user( (int) $x['user_id'], true ), $x['sessions'], $x['networks'], $x['devices'], $x['replaced'] ), $rows ) );
		// phpcs:enable
		return $out;
	}

	public static function render(): void {
		if ( ! current_user_can( 'cp_view_finance' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		list( $from, $to ) = self::range();
		$data              = self::data( $from, $to );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET['export'] ) && isset( $data[ sanitize_key( $_GET['export'] ) ] ) ) {
			$k = sanitize_key( $_GET['export'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			\ESP\CoursePlatform\Support\Audit::log( 'report_export', 'report', 0, array( 'report' => $k, 'from' => $from, 'to' => $to ) );
			Csv::download( 'report-' . $k . '-' . $from . '-' . $to . '.csv', $data[ $k ][0], $data[ $k ][1] );
		}
		$titles = array(
			'revenue'    => __( 'Revenue', 'esp-course-platform' ),
			'tax'        => __( 'Tax collected', 'esp-course-platform' ),
			'refunds'    => __( 'Refunds and reversals', 'esp-course-platform' ),
			'packages'   => __( 'Package sales', 'esp-course-platform' ),
			'customers'  => __( 'Customers', 'esp-course-platform' ),
			'viewing'    => __( 'Viewing progress', 'esp-course-platform' ),
			'suspicious' => __( 'Suspicious sessions (3+ networks or 5+ replaced streams)', 'esp-course-platform' ),
		);
		echo '<div class="wrap espcp-wrap"><h1>' . esc_html__( 'Reports', 'esp-course-platform' ) . '</h1>';
		echo '<form method="get" class="espcp-range"><input type="hidden" name="page" value="espcp-reports"><label for="rf">' . esc_html__( 'From', 'esp-course-platform' ) . '</label> <input type="date" id="rf" name="from" value="' . esc_attr( $from ) . '"> <label for="rt">' . esc_html__( 'To', 'esp-course-platform' ) . '</label> <input type="date" id="rt" name="to" value="' . esc_attr( $to ) . '"> <button class="button">' . esc_html__( 'Apply', 'esp-course-platform' ) . '</button> <span class="description">' . esc_html__( 'Dates are UTC.', 'esp-course-platform' ) . '</span></form>';
		foreach ( $titles as $k => $title ) {
			$url = add_query_arg( array( 'page' => 'espcp-reports', 'from' => $from, 'to' => $to, 'export' => $k ), admin_url( 'admin.php' ) );
			echo '<h2>' . esc_html( $title ) . ' <a class="page-title-action" href="' . esc_url( $url ) . '">' . esc_html__( 'CSV', 'esp-course-platform' ) . '</a></h2>';
			echo '<table class="widefat striped"><thead><tr>';
			foreach ( $data[ $k ][0] as $h ) {
				echo '<th>' . esc_html( $h ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			if ( ! $data[ $k ][1] ) {
				echo '<tr><td colspan="' . count( $data[ $k ][0] ) . '">' . esc_html__( 'No data for this period.', 'esp-course-platform' ) . '</td></tr>';
			}
			foreach ( $data[ $k ][1] as $row ) {
				echo '<tr>';
				foreach ( $row as $cell ) {
					echo '<td>' . esc_html( (string) $cell ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}
}
