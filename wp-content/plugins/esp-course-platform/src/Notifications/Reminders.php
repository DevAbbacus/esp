<?php
/**
 * Daily expiry reminders and expiry notices.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Notifications;

use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Only the last row of a user+package chain triggers reminders (a stacked renewal
 * means access does not actually end). Dedupe keys stop repeats.
 */
final class Reminders {

	public static function run(): void {
		global $wpdb;
		$t    = Schema::table( 'entitlements' );
		$days = array_filter( array_map( 'intval', explode( ',', (string) Settings::get( 'email.reminder_days', '7,1' ) ) ) );
		foreach ( $days as $d ) {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} e WHERE status = 'active' AND expires_at > %s AND expires_at <= %s AND NOT EXISTS (SELECT 1 FROM {$t} n WHERE n.user_id = e.user_id AND n.package_id = e.package_id AND n.status = 'active' AND n.expires_at > e.expires_at)", Db::now(), Db::now( $d * DAY_IN_SECONDS ) ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			foreach ( $rows as $r ) {
				// Only the narrowest matching window sends (7-day mail is not re-sent as 1-day).
				$left = \ESP\CoursePlatform\Support\Dates::seconds_until( $r['expires_at'] );
				if ( $left > ( $d - 1 ) * DAY_IN_SECONDS || 1 === $d ) {
					Emails::queue_expiry( 'reminder', $r, $d );
				}
			}
		}
		$expired = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} e WHERE status = 'active' AND expires_at <= %s AND expires_at > %s AND NOT EXISTS (SELECT 1 FROM {$t} n WHERE n.user_id = e.user_id AND n.package_id = e.package_id AND n.status = 'active' AND n.expires_at > %s)", Db::now(), Db::now( -2 * DAY_IN_SECONDS ), Db::now() ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $expired as $r ) {
			Emails::queue_expiry( 'expired', $r );
		}
	}
}
