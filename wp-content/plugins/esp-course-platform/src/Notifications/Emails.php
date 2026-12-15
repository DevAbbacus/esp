<?php
/**
 * Transactional emails via wp_mail (uses the site's SMTP plugin when present).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Notifications;

use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Frontend\Pages;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\I18n;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Every message has a dedupe key (unique in cp_email_logs) so retries never double-send.
 */
final class Emails {

	public static function init(): void {
		// Each email is written in the customer's language (the one they last used on the site).
		Jobs::register( 'email_purchase', static fn( array $j ) => I18n::for_user( (int) ( Orders::get( (int) $j['object_id'] )['user_id'] ?? 0 ), static fn() => self::purchase( (int) $j['object_id'] ) ) );
		Jobs::register( 'email_invoice', static fn( array $j ) => I18n::for_user( (int) ( Db::row( 'invoices', (int) $j['object_id'] )['user_id'] ?? 0 ), static fn() => self::invoice( (int) $j['object_id'] ) ) );
		Jobs::register( 'email_refund', static fn( array $j ) => I18n::for_user( (int) ( Db::row( 'credit_notes', (int) $j['object_id'] )['user_id'] ?? 0 ), static fn() => self::refund( (int) $j['object_id'] ) ) );
		Jobs::register( 'email_reminder', static fn( array $j ) => I18n::for_user( (int) ( Db::row( 'entitlements', (int) ( $j['payload']['entitlement'] ?? 0 ) )['user_id'] ?? 0 ), static fn() => self::send_queued( $j['payload'] ) ) );
		Jobs::register( 'email_expired', static fn( array $j ) => I18n::for_user( (int) ( Db::row( 'entitlements', (int) ( $j['payload']['entitlement'] ?? 0 ) )['user_id'] ?? 0 ), static fn() => self::send_queued( $j['payload'] ) ) );
	}

	/**
	 * Send once per dedupe key. Throws on failure so the job is retried.
	 *
	 * @param string[] $attachments Absolute paths.
	 */
	public static function send( string $key, string $type, int $user_id, string $to, string $subject, string $body_html, array $attachments = array() ): bool {
		global $wpdb;
		$t   = Schema::table( 'email_logs' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE dedupe_key = %s", $key ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $row && 'sent' === $row['status'] ) {
			return true;
		}
		if ( ! $row ) {
			$suppress = $wpdb->suppress_errors( true );
			$ok       = $wpdb->insert( $t, array( 'dedupe_key' => substr( $key, 0, 120 ), 'type' => $type, 'user_id' => $user_id, 'recipient_hash' => substr( hash( 'sha256', strtolower( $to ) ), 0, 16 ), 'status' => 'queued', 'created_at' => Db::now() ) );
			$wpdb->suppress_errors( $suppress );
			if ( ! $ok ) {
				return true; // Another process is sending it.
			}
		}
		$headers = array( 'Content-Type: text/html; charset=UTF-8' );
		$from    = (string) Settings::get( 'email.from_address' );
		if ( is_email( $from ) ) {
			$headers[] = 'From: ' . wp_specialchars_decode( (string) ( Settings::get( 'email.from_name' ) ?: get_bloginfo( 'name' ) ) ) . ' <' . $from . '>';
		}
		$sent = wp_mail( $to, $subject, self::wrap( $subject, $body_html ), $headers, $attachments );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = %s, attempts = attempts + 1, sent_at = %s, error = %s WHERE dedupe_key = %s", $sent ? 'sent' : 'failed', $sent ? Db::now() : null, $sent ? '' : 'wp_mail returned false', $key ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $sent ) {
			throw new \RuntimeException( 'Email delivery failed for ' . $type );
		}
		return true;
	}

	/** Branded HTML wrapper. */
	public static function wrap( string $title, string $inner ): string {
		$site = esc_html( get_bloginfo( 'name' ) );
		return '<!DOCTYPE html><html><body style="margin:0;background:#f3f6fb;font-family:Arial,Helvetica,sans-serif;color:#0f1b33">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 12px">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:10px;overflow:hidden">'
			. '<tr><td style="background:#113275;color:#fff;padding:20px 28px;font-size:18px;font-weight:bold">' . $site . '</td></tr>'
			. '<tr><td style="padding:28px;font-size:15px;line-height:1.6"><h1 style="font-size:20px;color:#113275;margin:0 0 14px">' . esc_html( $title ) . '</h1>' . $inner . '</td></tr>'
			. '<tr><td style="padding:16px 28px;background:#f3f6fb;font-size:12px;color:#4c5b6d">' . esc_html( I18n::setting_text( (string) Settings::get( 'invoice.footer' ) ) ?: $site ) . '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	private static function button( string $url, string $label ): string {
		return '<p style="margin:22px 0"><a href="' . esc_url( $url ) . '" style="background:#c10001;color:#fff;text-decoration:none;padding:12px 22px;border-radius:6px;font-weight:bold;display:inline-block">' . esc_html( $label ) . '</a></p>';
	}

	public static function purchase( int $order_id ): void {
		if ( ! Settings::get( 'email.send_purchase' ) ) {
			return;
		}
		$o = Orders::get( $order_id );
		$u = $o ? get_userdata( (int) $o['user_id'] ) : null;
		if ( ! $o || ! $u ) {
			return;
		}
		global $wpdb;
		$ents  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'entitlements' ) . ' WHERE order_id = %d', $order_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$lines = '';
		foreach ( Orders::items( $order_id ) as $it ) {
			$lines .= '<li><strong>' . esc_html( $it['title'] ) . '</strong> — ' . esc_html( Dates::label( (int) $it['duration_value'], $it['duration_unit'] ) ) . '</li>';
		}
		foreach ( (array) $ents as $e ) {
			/* translators: 1: start date, 2: end date. */
			$lines .= '<li>' . esc_html( sprintf( __( 'Access from %1$s until %2$s', 'esp-course-platform' ), Dates::display( $e['starts_at'] ), Dates::display( $e['expires_at'] ) ) ) . '</li>';
		}
		$body = '<p>' . esc_html( sprintf( /* translators: %s: name. */ __( 'Hi %s, thank you for your purchase.', 'esp-course-platform' ), $u->display_name ) ) . '</p>'
			. '<ul style="padding-left:18px">' . $lines . '</ul>'
			. '<p>' . esc_html( sprintf( /* translators: 1: order number, 2: total. */ __( 'Order %1$s · Total paid %2$s', 'esp-course-platform' ), $o['number'], Money::format( (int) $o['total_minor'], $o['currency'] ) ) ) . '</p>'
			. '<p>' . esc_html__( 'Your invoice will follow in a separate email and is always available in your account.', 'esp-course-platform' ) . '</p>'
			. self::button( Pages::url( 'dashboard' ), __( 'Start watching', 'esp-course-platform' ) );
		self::send( 'purchase:' . $order_id, 'purchase', (int) $u->ID, $u->user_email, __( 'Your purchase is confirmed', 'esp-course-platform' ), $body );
	}

	public static function invoice( int $invoice_id ): void {
		$inv = Db::row( 'invoices', $invoice_id );
		$u   = $inv ? get_userdata( (int) $inv['user_id'] ) : null;
		if ( ! $inv || ! $u ) {
			return;
		}
		$attach = array();
		if ( Settings::get( 'invoice.attach_pdf' ) ) {
			$file = Invoices::pdf_file( 'invoice', $invoice_id );
			if ( $file ) {
				// Attach a copy named after the invoice number (the stored name has a random suffix).
				$copy = \ESP\CoursePlatform\Support\Storage::path( 'tmp/' . sanitize_file_name( $inv['number'] ) . '.pdf' );
				copy( $file, $copy );
				$attach[] = $copy;
			}
		}
		$body = '<p>' . esc_html( sprintf( /* translators: %s: invoice number. */ __( 'Please find invoice %s attached.', 'esp-course-platform' ), $inv['number'] ) ) . '</p>'
			. '<p>' . esc_html( sprintf( /* translators: %s: amount. */ __( 'Amount: %s', 'esp-course-platform' ), Money::format( (int) $inv['total_minor'], $inv['currency'] ) ) ) . '</p>'
			. self::button( Pages::url( 'dashboard' ) . '#invoices', __( 'View invoices', 'esp-course-platform' ) );
		try {
			self::send( 'invoice:' . $invoice_id, 'invoice', (int) $u->ID, $u->user_email, sprintf( /* translators: %s: number. */ __( 'Invoice %s', 'esp-course-platform' ), $inv['number'] ), $body, $attach );
			Db::update( 'invoices', array( 'emailed_at' => Db::now() ), array( 'id' => $invoice_id ) );
		} finally {
			foreach ( $attach as $f ) {
				wp_delete_file( $f );
			}
		}
	}

	public static function refund( int $credit_id ): void {
		if ( ! Settings::get( 'email.send_refund' ) ) {
			return;
		}
		$cn = Db::row( 'credit_notes', $credit_id );
		$u  = $cn ? get_userdata( (int) $cn['user_id'] ) : null;
		if ( ! $cn || ! $u ) {
			return;
		}
		$body = '<p>' . esc_html( sprintf( /* translators: %s: amount. */ __( 'We have refunded %s to your original payment method. It can take a few days to appear.', 'esp-course-platform' ), Money::format( (int) $cn['total_minor'], $cn['currency'] ) ) ) . '</p>'
			. '<p>' . esc_html( sprintf( /* translators: %s: number. */ __( 'Credit note: %s', 'esp-course-platform' ), $cn['number'] ) ) . '</p>'
			. self::button( Pages::url( 'dashboard' ) . '#invoices', __( 'View documents', 'esp-course-platform' ) );
		self::send( 'refund:' . $credit_id, 'refund', (int) $u->ID, $u->user_email, __( 'Your refund', 'esp-course-platform' ), $body );
	}

	/**
	 * Queue an expiry reminder / expired notice.
	 *
	 * @param array<string,mixed> $ent Entitlement.
	 */
	public static function queue_expiry( string $kind, array $ent, int $days = 0 ): void {
		if ( ! Settings::get( 'email.send_expiry' ) ) {
			return;
		}
		Jobs::push( 'expired' === $kind ? 'email_expired' : 'email_reminder', (int) $ent['id'], array( 'kind' => $kind, 'entitlement' => (int) $ent['id'], 'days' => $days ) );
	}

	/**
	 * @param array<string,mixed> $p Payload.
	 */
	public static function send_queued( array $p ): void {
		$e = Db::row( 'entitlements', (int) ( $p['entitlement'] ?? 0 ) );
		$u = $e ? get_userdata( (int) $e['user_id'] ) : null;
		if ( ! $e || ! $u ) {
			return;
		}
		$pkg   = Packages::get( (int) $e['package_id'] );
		$title = $pkg ? $pkg['title'] : __( 'your package', 'esp-course-platform' );
		$renew = $pkg ? $pkg['url'] : Pages::url( 'packages' );
		if ( 'expired' === $p['kind'] ) {
			$subject = __( 'Your access has ended', 'esp-course-platform' );
			/* translators: %s: package. */
			$body = '<p>' . esc_html( sprintf( __( 'Your access to %s has ended. Renew to keep watching; your progress is saved.', 'esp-course-platform' ), $title ) ) . '</p>';
			$key  = 'expired:' . $e['id'];
		} else {
			$subject = __( 'Your access ends soon', 'esp-course-platform' );
			/* translators: 1: package, 2: date. */
			$body = '<p>' . esc_html( sprintf( __( 'Your access to %1$s ends on %2$s.', 'esp-course-platform' ), $title, Dates::display( $e['expires_at'] ) ) ) . '</p>'
				. '<p>' . esc_html__( 'If you renew before then, the new period starts when the current one ends.', 'esp-course-platform' ) . '</p>';
			$key  = 'remind:' . $e['id'] . ':' . (int) $p['days'];
		}
		$body .= self::button( $renew, __( 'Renew access', 'esp-course-platform' ) );
		self::send( $key, (string) $p['kind'], (int) $u->ID, $u->user_email, $subject, $body );
	}
}
