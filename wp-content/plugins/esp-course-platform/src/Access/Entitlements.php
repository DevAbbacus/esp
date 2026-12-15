<?php
/**
 * Customer entitlements: who may watch which package until when.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Access;

use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * One row per purchase or complimentary grant. A renewal while access is active
 * creates a new row starting at the current expiry, so refunds affect only the
 * purchase they belong to. Access is checked live against UTC "now".
 */
final class Entitlements {

	private static function lock_name( int $user_id, int $package_id ): string {
		return 'ent:' . $user_id . ':' . $package_id;
	}

	/**
	 * Latest expiry among active rows for user+package that is still in the future.
	 */
	public static function current_expiry( int $user_id, int $package_id ): ?string {
		global $wpdb;
		$package_id = Packages::canonical( $package_id ); // A Polylang translation shares the English package's access.
		$t = Schema::table( 'entitlements' );
		$v = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(expires_at) FROM {$t} WHERE user_id = %d AND package_id = %d AND status = 'active' AND expires_at > %s", $user_id, $package_id, Db::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $v ?: null;
	}

	/**
	 * Grant access for a paid order item. Idempotent (unique order_item_id) and
	 * serialised per user+package so concurrent renewals never lose an extension.
	 *
	 * @param array<string,mixed> $order Order row.
	 * @param array<string,mixed> $item  Order item row.
	 * @return array<string,mixed> Entitlement row.
	 */
	public static function grant_for_item( array $order, array $item, string $paid_at ): array {
		global $wpdb;
		$t = Schema::table( 'entitlements' );
		return Lock::with(
			self::lock_name( (int) $order['user_id'], (int) $item['package_id'] ),
			static function () use ( $wpdb, $t, $order, $item, $paid_at ) {
				$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE order_item_id = %d", $item['id'] ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $existing ) {
					return $existing;
				}
				$current = self::current_expiry( (int) $order['user_id'], (int) $item['package_id'] );
				$start   = ( $current && $current > $paid_at ) ? $current : $paid_at;
				$expires = Dates::add( $start, (int) $item['duration_value'], (string) $item['duration_unit'] );
				$id      = Db::insert(
					'entitlements',
					array(
						'user_id'        => (int) $order['user_id'],
						'package_id'     => (int) $item['package_id'],
						'order_id'       => (int) $order['id'],
						'order_item_id'  => (int) $item['id'],
						'source'         => 'paid',
						'status'         => 'active',
						'starts_at'      => $start,
						'expires_at'     => $expires,
						'duration_value' => (int) $item['duration_value'],
						'duration_unit'  => (string) $item['duration_unit'],
						'created_at'     => Db::now(),
						'updated_at'     => Db::now(),
					)
				);
				Audit::log( 'entitlement_granted', 'entitlement', $id, array( 'order' => (int) $order['id'], 'renewal' => (bool) $current ), 0 );
				return Db::row( 'entitlements', $id );
			}
		);
	}

	/**
	 * Complimentary access (no order, no payment record).
	 */
	public static function grant_complimentary( int $user_id, int $package_id, int $value, string $unit, string $reason, int $actor ): int {
		$package_id = Packages::canonical( $package_id );
		return Lock::with(
			self::lock_name( $user_id, $package_id ),
			static function () use ( $user_id, $package_id, $value, $unit, $reason, $actor ) {
				$current = self::current_expiry( $user_id, $package_id );
				$start   = $current ?: Db::now();
				$id      = Db::insert(
					'entitlements',
					array(
						'user_id'        => $user_id,
						'package_id'     => $package_id,
						'source'         => 'complimentary',
						'status'         => 'active',
						'starts_at'      => $start,
						'expires_at'     => Dates::add( $start, $value, $unit ),
						'duration_value' => $value,
						'duration_unit'  => $unit,
						'granted_by'     => $actor,
						'reason'         => substr( $reason, 0, 255 ),
						'created_at'     => Db::now(),
						'updated_at'     => Db::now(),
					)
				);
				Audit::log( 'entitlement_complimentary', 'entitlement', $id, array( 'user' => $user_id, 'package' => $package_id, 'duration' => $value . ' ' . $unit, 'reason' => $reason ), $actor );
				return $id;
			}
		);
	}

	/** Extend an entitlement's expiry (admin). */
	public static function extend( int $id, int $value, string $unit, string $reason, int $actor ): void {
		$e = Db::row( 'entitlements', $id );
		if ( ! $e ) {
			throw new \InvalidArgumentException( 'Unknown entitlement.' );
		}
		Lock::with(
			self::lock_name( (int) $e['user_id'], (int) $e['package_id'] ),
			static function () use ( $id, $value, $unit, $reason, $actor ) {
				$e    = Db::row( 'entitlements', $id );
				$base = $e['expires_at'] > Db::now() ? $e['expires_at'] : Db::now();
				$new  = Dates::add( $base, $value, $unit );
				Db::update( 'entitlements', array( 'expires_at' => $new, 'updated_at' => Db::now() ), array( 'id' => $id ) );
				Audit::log( 'entitlement_extended', 'entitlement', $id, array( 'from' => $e['expires_at'], 'to' => $new, 'reason' => $reason ), $actor );
			}
		);
	}

	/** Revoke (admin) or mark refunded (payments). */
	public static function revoke( int $id, string $reason, int $actor, string $status = 'revoked' ): void {
		$e = Db::row( 'entitlements', $id );
		if ( ! $e || 'active' !== $e['status'] ) {
			return;
		}
		Db::update( 'entitlements', array( 'status' => $status, 'reason' => substr( $reason, 0, 255 ), 'updated_at' => Db::now() ), array( 'id' => $id ) );
		// Open players re-check access on their next heartbeat/refresh (≤ heartbeat interval).
		Audit::log( 'entitlement_' . $status, 'entitlement', $id, array( 'reason' => $reason ), $actor );
	}

	/** Restore a revoked entitlement (admin). Refunded ones need a new purchase or grant. */
	public static function restore( int $id, string $reason, int $actor ): void {
		$e = Db::row( 'entitlements', $id );
		if ( ! $e || 'revoked' !== $e['status'] ) {
			throw new \InvalidArgumentException( __( 'Only revoked access can be restored.', 'esp-course-platform' ) );
		}
		Db::update( 'entitlements', array( 'status' => 'active', 'reason' => substr( $reason, 0, 255 ), 'updated_at' => Db::now() ), array( 'id' => $id ) );
		Audit::log( 'entitlement_restored', 'entitlement', $id, array( 'reason' => $reason ), $actor );
	}

	/** Revoke all entitlements created by an order (full refund / reversal). */
	public static function revoke_for_order( int $order_id, string $reason, string $status = 'refunded' ): int {
		global $wpdb;
		$t   = Schema::table( 'entitlements' );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE order_id = %d AND status = 'active'", $order_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $ids as $id ) {
			self::revoke( (int) $id, $reason, 0, $status );
		}
		return count( $ids );
	}

	/**
	 * The entitlement that currently grants access to a video, if any.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function for_video( int $user_id, int $video_id ): ?array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' );
		if ( $user_id > 0 && user_can( $user_id, 'manage_options' ) ) {
			return array(
				'id'         => 0,
				'user_id'    => $user_id,
				'package_id' => 0,
				'source'     => 'admin',
				'status'     => 'active',
				'starts_at'  => '2000-01-01 00:00:00',
				'expires_at' => '2099-12-31 23:59:59',
			);
		}
		global $wpdb;
		$e  = Schema::table( 'entitlements' );
		$pv = Schema::table( 'package_videos' );
		$now = Db::now();
		$row = $wpdb->get_row( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"SELECT e.* FROM {$e} e INNER JOIN {$pv} pv ON pv.package_id = e.package_id WHERE e.user_id = %d AND pv.video_id = %d AND e.status = 'active' AND e.starts_at <= %s AND e.expires_at > %s ORDER BY e.expires_at DESC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id,
				$video_id,
				$now,
				$now
			),
			ARRAY_A
		);
		return $row ?: null;
	}

	/**
	 * Latest time this user can watch this video given all stacked active rows.
	 */
	public static function access_until( int $user_id, int $video_id ): ?string {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' );
		if ( $user_id > 0 && user_can( $user_id, 'manage_options' ) ) {
			return '2099-12-31 23:59:59';
		}
		global $wpdb;
		$e  = Schema::table( 'entitlements' );
		$pv = Schema::table( 'package_videos' );
		$v  = $wpdb->get_var( $wpdb->prepare( "SELECT MAX(e.expires_at) FROM {$e} e INNER JOIN {$pv} pv ON pv.package_id = e.package_id WHERE e.user_id = %d AND pv.video_id = %d AND e.status = 'active' AND e.expires_at > %s", $user_id, $video_id, Db::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $v ?: null;
	}

	/**
	 * Per-package summary for a user's dashboard.
	 *
	 * @return array<int,array<string,mixed>> package_id => summary
	 */
	public static function summary( int $user_id ): array {
		global $wpdb;
		$t    = Schema::table( 'entitlements' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d ORDER BY starts_at ASC", $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$now  = Db::now();
		$out  = array();
		foreach ( $rows as $r ) {
			$pid = (int) $r['package_id'];
			if ( ! isset( $out[ $pid ] ) ) {
				$out[ $pid ] = array( 'package_id' => $pid, 'active' => false, 'starts_at' => null, 'expires_at' => null, 'last_expired' => null, 'rows' => array() );
			}
			$out[ $pid ]['rows'][] = $r;
			if ( 'active' !== $r['status'] ) {
				continue;
			}
			if ( $r['starts_at'] <= $now && $r['expires_at'] > $now ) {
				$out[ $pid ]['active'] = true;
			}
			if ( $r['expires_at'] > $now ) {
				$out[ $pid ]['expires_at'] = max( (string) $out[ $pid ]['expires_at'], $r['expires_at'] );
				$out[ $pid ]['starts_at']  = $out[ $pid ]['starts_at'] ? min( $out[ $pid ]['starts_at'], $r['starts_at'] ) : $r['starts_at'];
			} else {
				$out[ $pid ]['last_expired'] = max( (string) $out[ $pid ]['last_expired'], $r['expires_at'] );
			}
		}
		if ( $user_id > 0 && user_can( $user_id, 'manage_options' ) ) {
			$pkg_ids = Packages::ids( 'publish' );
			foreach ( $pkg_ids as $pid ) {
				$pid = (int) $pid;
				if ( ! isset( $out[ $pid ] ) ) {
					$out[ $pid ] = array( 'package_id' => $pid, 'active' => true, 'starts_at' => '2000-01-01 00:00:00', 'expires_at' => '2099-12-31 23:59:59', 'last_expired' => null, 'rows' => array() );
				} else {
					$out[ $pid ]['active']     = true;
					$out[ $pid ]['expires_at'] = '2099-12-31 23:59:59';
				}
			}
		}
		return $out;
	}

	public static function active_count_for_package( int $package_id ): int {
		global $wpdb;
		$package_id = Packages::canonical( $package_id );
		$t = Schema::table( 'entitlements' );
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$t} WHERE package_id = %d AND status = 'active' AND expires_at > %s", $package_id, Db::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/** End a user's open playback sessions (after revocation). */
	public static function end_sessions_for_user( int $user_id, string $reason ): void {
		global $wpdb;
		$t = Schema::table( 'playback_sessions' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'ended', ended_at = %s, end_reason = %s WHERE user_id = %d AND status = 'active'", Db::now(), $reason, $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
