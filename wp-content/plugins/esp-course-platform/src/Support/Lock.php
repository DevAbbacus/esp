<?php
/**
 * Portable advisory locks (unique primary key insert). Works on MySQL and SQLite.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Serialises critical sections such as renewals, fulfilment and invoice numbering.
 */
final class Lock {

	/** @var array<string,string> name => owner token held by this request */
	private static array $held = array();

	/**
	 * Acquire a lock, waiting up to $wait seconds.
	 */
	public static function acquire( string $name, int $ttl = 60, float $wait = 15.0 ): bool {
		global $wpdb;
		$t     = Schema::table( 'locks' );
		$owner = Db::uuid();
		$until = microtime( true ) + $wait;
		do {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE name = %s AND expires_at < %d", $name, time() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$suppress = $wpdb->suppress_errors( true );
			$ok       = $wpdb->query( $wpdb->prepare( "INSERT INTO {$t} (name, owner, expires_at) VALUES (%s, %s, %d)", $name, $owner, time() + $ttl ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->suppress_errors( $suppress );
			if ( 1 === (int) $ok ) {
				self::$held[ $name ] = $owner;
				return true;
			}
			usleep( wp_rand( 40000, 120000 ) );
		} while ( microtime( true ) < $until );
		return false;
	}

	public static function release( string $name ): void {
		global $wpdb;
		if ( ! isset( self::$held[ $name ] ) ) {
			return;
		}
		$t = Schema::table( 'locks' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE name = %s AND owner = %s", $name, self::$held[ $name ] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		unset( self::$held[ $name ] );
	}

	/**
	 * Run $fn while holding the lock.
	 *
	 * @template T
	 * @param callable():T $fn Work.
	 * @return T
	 * @throws \RuntimeException When the lock cannot be acquired.
	 */
	public static function with( string $name, callable $fn, int $ttl = 60, float $wait = 15.0 ) {
		if ( isset( self::$held[ $name ] ) ) {
			return $fn(); // Re-entrant within one request.
		}
		if ( ! self::acquire( $name, $ttl, $wait ) ) {
			throw new \RuntimeException( 'Busy: could not acquire lock ' . $name );
		}
		try {
			return $fn();
		} finally {
			self::release( $name );
		}
	}

	/**
	 * Atomic counter (used for invoice/credit note numbers). Caller decides formatting.
	 */
	public static function next_sequence( string $name ): int {
		global $wpdb;
		$t = Schema::table( 'sequences' );
		return self::with(
			'seq:' . $name,
			static function () use ( $wpdb, $t, $name ) {
				$current = $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$t} WHERE name = %s", $name ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( null === $current ) {
					$wpdb->insert( $t, array( 'name' => $name, 'value' => 1 ) );
					return 1;
				}
				$next = (int) $current + 1;
				$wpdb->update( $t, array( 'value' => $next ), array( 'name' => $name ) );
				return $next;
			}
		);
	}
}
