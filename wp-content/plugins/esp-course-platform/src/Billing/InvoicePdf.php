<?php
/**
 * PDF rendering for invoices and credit notes (Dompdf, LGPL-2.1).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Billing;

use Dompdf\Dompdf;
use Dompdf\Options;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Renders only from the frozen snapshot, so a PDF can be regenerated identically.
 */
final class InvoicePdf {

	/**
	 * @param array<string,mixed> $s Snapshot.
	 */
	public static function render( array $s ): string {
		$options = new Options();
		$options->set( 'isRemoteEnabled', false );
		$options->set( 'isPhpEnabled', false );
		$options->set( 'isJavascriptEnabled', false );
		$options->set( 'defaultFont', 'DejaVu Sans' );
		$options->set( 'chroot', array( Storage::path( 'tmp' ), ESPCP_DIR . 'vendor/dompdf/dompdf' ) );
		$options->set( 'tempDir', Storage::path( 'tmp' ) );
		$options->set( 'fontCache', Storage::path( 'tmp' ) );
		$dompdf = new Dompdf( $options );
		$dompdf->loadHtml( self::html( $s ), 'UTF-8' );
		$dompdf->setPaper( 'A4' );
		$dompdf->render();
		return (string) $dompdf->output();
	}

	/**
	 * Escaped HTML for the document. Filterable layout via template override.
	 *
	 * @param array<string,mixed> $s Snapshot.
	 */
	public static function html( array $s ): string {
		$cur     = (string) $s['currency'];
		$m       = static fn( $v ) => esc_html( Money::format( (int) $v, $cur ) );
		$fmt     = (string) ( $s['seller']['date_format'] ?? 'd/m/Y' );
		$d       = static fn( $v ) => esc_html( $v ? wp_date( $fmt, strtotime( $v . ' UTC' ) ) : '—' );
		$credit  = 'credit' === $s['type'];
		$seller  = (array) $s['seller'];
		foreach ( array( 'footer', 'terms' ) as $k ) { // Translated on Languages → Translations.
			$seller[ $k ] = \ESP\CoursePlatform\Support\I18n::setting_text( (string) ( $seller[ $k ] ?? '' ) );
		}
		$buyer   = (array) $s['buyer'];
		$logo    = '';
		if ( ! empty( $seller['logo_id'] ) ) {
			$path = get_attached_file( (int) $seller['logo_id'] );
			if ( $path && is_readable( $path ) && preg_match( '/\.(png|jpe?g)$/i', $path ) ) {
				$data = base64_encode( (string) file_get_contents( $path ) ); // phpcs:ignore
				$mime = preg_match( '/\.png$/i', $path ) ? 'image/png' : 'image/jpeg';
				$logo = '<img src="data:' . $mime . ';base64,' . $data . '" style="max-height:60px;max-width:220px">';
			}
		}
		$title = $credit ? __( 'Credit note', 'esp-course-platform' ) : __( 'Invoice', 'esp-course-platform' );

		ob_start();
		?>
<!DOCTYPE html><html><head><meta charset="utf-8"><style>
@page { margin: 36px 40px; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #0f1b33; }
h1 { font-size: 22px; color: #113275; margin: 0 0 4px; }
.muted { color: #4c5b6d; }
table { width: 100%; border-collapse: collapse; }
.head td { vertical-align: top; }
.parties { margin-top: 24px; }
.parties td { width: 50%; vertical-align: top; padding-right: 16px; }
.label { font-size: 8px; text-transform: uppercase; letter-spacing: .06em; color: #4c5b6d; margin-bottom: 3px; }
.lines { margin-top: 24px; }
.lines th { background: #f3f6fb; text-align: left; padding: 7px 6px; font-size: 8.5px; text-transform: uppercase; color: #113275; }
.lines td { padding: 8px 6px; border-bottom: 1px solid #dde3ec; vertical-align: top; }
.num { text-align: right; white-space: nowrap; }
.totals { margin-top: 14px; width: 46%; margin-left: 54%; }
.totals td { padding: 4px 6px; }
.totals .grand td { border-top: 2px solid #113275; font-weight: bold; font-size: 12px; padding-top: 7px; }
.notes { margin-top: 22px; font-size: 9px; color: #4c5b6d; }
.footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 8px; color: #4c5b6d; text-align: center; }
</style></head><body>
<table class="head"><tr>
	<td><?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above from a local file. ?>
		<div style="margin-top:6px;font-weight:bold;font-size:12px"><?php echo esc_html( $seller['legal_name'] ?: $seller['trading_name'] ); ?></div>
		<?php if ( $seller['trading_name'] && $seller['legal_name'] ) : ?><div class="muted"><?php echo esc_html( $seller['trading_name'] ); ?></div><?php endif; ?>
		<div class="muted"><?php echo nl2br( esc_html( $seller['address'] ) ); ?></div>
		<?php if ( $seller['tax_id'] ) : ?><div class="muted"><?php esc_html_e( 'Tax ID', 'esp-course-platform' ); ?>: <?php echo esc_html( $seller['tax_id'] ); ?></div><?php endif; ?>
		<?php if ( $seller['registration_id'] ) : ?><div class="muted"><?php esc_html_e( 'Registration', 'esp-course-platform' ); ?>: <?php echo esc_html( $seller['registration_id'] ); ?></div><?php endif; ?>
		<?php if ( $seller['email'] || $seller['phone'] ) : ?><div class="muted"><?php echo esc_html( trim( $seller['email'] . '  ' . $seller['phone'] ) ); ?></div><?php endif; ?>
	</td>
	<td style="text-align:right">
		<h1><?php echo esc_html( $title ); ?></h1>
		<div><strong><?php echo esc_html( $s['number'] ); ?></strong></div>
		<div class="muted"><?php esc_html_e( 'Date', 'esp-course-platform' ); ?>: <?php echo $d( $s['issued_at'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php if ( $credit ) : ?>
			<div class="muted"><?php esc_html_e( 'For invoice', 'esp-course-platform' ); ?>: <?php echo esc_html( $s['invoice']['number'] ); ?></div>
		<?php endif; ?>
		<div class="muted"><?php esc_html_e( 'Order', 'esp-course-platform' ); ?>: <?php echo esc_html( $s['order']['number'] ?? '' ); ?></div>
		<?php if ( ! empty( $s['order']['capture_id'] ) ) : ?><div class="muted"><?php esc_html_e( 'PayPal transaction', 'esp-course-platform' ); ?>: <?php echo esc_html( $s['order']['capture_id'] ); ?></div><?php endif; ?>
		<?php if ( $credit && ! empty( $s['refund']['id'] ) ) : ?><div class="muted"><?php esc_html_e( 'Refund reference', 'esp-course-platform' ); ?>: <?php echo esc_html( $s['refund']['id'] ); ?></div><?php endif; ?>
	</td>
</tr></table>

<table class="parties"><tr>
	<td>
		<div class="label"><?php esc_html_e( 'Billed to', 'esp-course-platform' ); ?></div>
		<div><strong><?php echo esc_html( $buyer['name'] ?? '' ); ?></strong></div>
		<?php if ( ! empty( $buyer['company'] ) ) : ?><div><?php echo esc_html( $buyer['company'] ); ?></div><?php endif; ?>
		<div class="muted"><?php echo esc_html( trim( ( $buyer['address1'] ?? '' ) . ' ' . ( $buyer['address2'] ?? '' ) ) ); ?></div>
		<div class="muted"><?php echo esc_html( trim( ( $buyer['postcode'] ?? '' ) . ' ' . ( $buyer['city'] ?? '' ) . ' ' . ( $buyer['region'] ?? '' ) ) ); ?></div>
		<div class="muted"><?php echo esc_html( $buyer['country'] ?? '' ); ?></div>
		<?php if ( ! empty( $buyer['tax_id'] ) ) : ?><div class="muted"><?php esc_html_e( 'Tax ID', 'esp-course-platform' ); ?>: <?php echo esc_html( $buyer['tax_id'] ); ?></div><?php endif; ?>
		<div class="muted"><?php echo esc_html( $buyer['email'] ?? '' ); ?></div>
	</td>
	<td>
		<div class="label"><?php esc_html_e( 'Payment', 'esp-course-platform' ); ?></div>
		<div><?php echo esc_html( $s['order']['payment_method'] ?? 'PayPal' ); ?></div>
		<?php if ( ! $credit ) : ?><div class="muted"><?php esc_html_e( 'Paid on', 'esp-course-platform' ); ?>: <?php echo $d( $s['order']['paid_at'] ?? null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div><?php endif; ?>
		<div class="muted"><?php esc_html_e( 'Currency', 'esp-course-platform' ); ?>: <?php echo esc_html( $cur ); ?></div>
		<?php if ( ! $credit && ! empty( $s['inclusive'] ) ) : ?><div class="muted"><?php esc_html_e( 'Prices include tax', 'esp-course-platform' ); ?></div><?php endif; ?>
	</td>
</tr></table>

<?php if ( ! $credit ) : ?>
<table class="lines">
	<thead><tr>
		<th><?php esc_html_e( 'Description', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Qty', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Unit price', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Discount', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Taxable', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Tax', 'esp-course-platform' ); ?></th>
		<th class="num"><?php esc_html_e( 'Amount', 'esp-course-platform' ); ?></th>
	</tr></thead>
	<tbody>
	<?php foreach ( (array) $s['lines'] as $l ) : ?>
		<tr>
			<td><strong><?php echo esc_html( $l['description'] ); ?></strong><br>
				<span class="muted"><?php echo esc_html( sprintf( /* translators: %s: duration. */ __( 'Access: %s', 'esp-course-platform' ), Dates::label( (int) $l['duration'][0], (string) $l['duration'][1] ) ) ); ?></span><br>
				<span class="muted"><?php echo $d( $l['access_start'] ); ?> – <?php echo $d( $l['access_end'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			</td>
			<td class="num"><?php echo (int) $l['quantity']; ?></td>
			<td class="num"><?php echo $m( $l['unit_price_minor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
			<td class="num"><?php echo $m( $l['discount_minor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
			<td class="num"><?php echo $m( $l['taxable_minor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
			<td class="num"><?php echo $m( $l['tax_minor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
			<td class="num"><?php echo $m( $l['total_minor'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>
<table class="totals">
	<tr><td><?php esc_html_e( 'Subtotal (taxable)', 'esp-course-platform' ); ?></td><td class="num"><?php echo $m( $s['totals']['subtotal_minor'] ); // phpcs:ignore ?></td></tr>
	<?php if ( (int) $s['totals']['discount_minor'] ) : ?><tr><td><?php esc_html_e( 'Discount', 'esp-course-platform' ); ?></td><td class="num">−<?php echo $m( $s['totals']['discount_minor'] ); // phpcs:ignore ?></td></tr><?php endif; ?>
	<?php foreach ( (array) $s['taxes'] as $t ) : ?>
		<tr><td><?php echo esc_html( $t['label'] . ' ' . Tax::rate_label( (int) $t['rate_ppm'] ) . ( $t['jurisdiction'] ? ' (' . $t['jurisdiction'] . ')' : '' ) ); ?></td><td class="num"><?php echo $m( $t['tax_minor'] ); // phpcs:ignore ?></td></tr>
	<?php endforeach; ?>
	<?php if ( ! $s['taxes'] ) : ?><tr><td><?php esc_html_e( 'Tax', 'esp-course-platform' ); ?></td><td class="num"><?php echo $m( 0 ); // phpcs:ignore ?></td></tr><?php endif; ?>
	<tr class="grand"><td><?php esc_html_e( 'Total', 'esp-course-platform' ); ?></td><td class="num"><?php echo $m( $s['totals']['total_minor'] ); // phpcs:ignore ?></td></tr>
	<tr><td><?php esc_html_e( 'Amount paid', 'esp-course-platform' ); ?></td><td class="num"><?php echo $m( $s['totals']['paid_minor'] ); // phpcs:ignore ?></td></tr>
	<tr><td><?php esc_html_e( 'Balance due', 'esp-course-platform' ); ?></td><td class="num"><?php echo $m( $s['totals']['balance_minor'] ); // phpcs:ignore ?></td></tr>
</table>
<?php else : ?>
<table class="lines">
	<thead><tr><th><?php esc_html_e( 'Description', 'esp-course-platform' ); ?></th><th class="num"><?php esc_html_e( 'Amount', 'esp-course-platform' ); ?></th></tr></thead>
	<tbody><tr>
		<td><?php echo esc_html( implode( ', ', array_column( (array) $s['lines'], 'description' ) ) ); ?><br>
			<span class="muted"><?php echo esc_html( $s['refund']['full'] ? __( 'Full refund', 'esp-course-platform' ) : __( 'Partial refund', 'esp-course-platform' ) ); ?><?php echo $s['refund']['reason'] ? ' — ' . esc_html( $s['refund']['reason'] ) : ''; ?></span></td>
		<td class="num">−<?php echo $m( $s['totals']['total_minor'] ); // phpcs:ignore ?></td>
	</tr></tbody>
</table>
<table class="totals">
	<tr><td><?php esc_html_e( 'Net credited', 'esp-course-platform' ); ?></td><td class="num">−<?php echo $m( $s['totals']['net_minor'] ); // phpcs:ignore ?></td></tr>
	<tr><td><?php esc_html_e( 'Tax credited', 'esp-course-platform' ); ?></td><td class="num">−<?php echo $m( $s['totals']['tax_minor'] ); // phpcs:ignore ?></td></tr>
	<tr class="grand"><td><?php esc_html_e( 'Total credited', 'esp-course-platform' ); ?></td><td class="num">−<?php echo $m( $s['totals']['total_minor'] ); // phpcs:ignore ?></td></tr>
</table>
<?php endif; ?>

<?php if ( ! empty( $s['notes'] ) || ! empty( $seller['terms'] ) ) : ?>
<div class="notes">
	<?php foreach ( (array) ( $s['notes'] ?? array() ) as $n ) : ?><div><?php echo esc_html( $n ); ?></div><?php endforeach; ?>
	<?php if ( ! empty( $seller['terms'] ) ) : ?><div style="margin-top:8px"><?php echo nl2br( esc_html( $seller['terms'] ) ); ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if ( ! empty( $seller['footer'] ) ) : ?><div class="footer"><?php echo esc_html( $seller['footer'] ); ?></div><?php endif; ?>
</body></html>
		<?php
		return (string) ob_get_clean();
	}
}
