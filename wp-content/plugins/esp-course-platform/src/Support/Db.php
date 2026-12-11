<?php
/**
 * Small database helpers: UTC time, transactions.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Transaction wrapper (InnoDB on MySQL; emulated by the SQLite integration locally).
 */
final class Db {

	private static int $depth = 0;

	/** Current UTC time as MySQL DATETIME. */
	public static function now( int $offset_seconds = 0 ): string {
		return gmdate( 'Y-m-d H:i:s', time() + $offset_seconds );
	}

	/**
	 * Run a callback inside one transaction. Nested calls join the outer one.
	 *
	 * @template T
	 * @param callable():T $fn Work.
	 * @return T
	 * @throws \Throwable Re-thrown after rollback.
	 */
	public static function transaction( callable $fn ) {
		global $wpdb;
		if ( self::$depth > 0 ) {
			return $fn();
		}
		$wpdb->query( 'START TRANSACTION' );
		self::$depth = 1;
		try {
			$result = $fn();
			$wpdb->query( 'COMMIT' );
			return $result;
		} catch ( \Throwable $e ) {
			$wpdb->query( 'ROLLBACK' );
			throw $e;
		} finally {
			self::$depth = 0;
		}
	}

	/**
	 * Insert and return the id, throwing on failure.
	 *
	 * @param array<string,mixed> $data Row.
	 * @throws \RuntimeException On database error.
	 */
	public static function insert( string $table, array $data ): int {
		global $wpdb;
		$ok = $wpdb->insert( Schema::table( $table ), $data );
		if ( false === $ok ) {
			throw new \RuntimeException( 'Database insert failed for ' . $table . ': ' . $wpdb->last_error );
		}
		return (int) $wpdb->insert_id;
	}

	/**
	 * @param array<string,mixed> $data  Changes.
	 * @param array<string,mixed> $where Conditions.
	 * @throws \RuntimeException On database error.
	 */
	public static function update( string $table, array $data, array $where ): int {
		global $wpdb;
		$ok = $wpdb->update( Schema::table( $table ), $data, $where );
		if ( false === $ok ) {
			throw new \RuntimeException( 'Database update failed for ' . $table . ': ' . $wpdb->last_error );
		}
		return (int) $ok;
	}

	/**
	 * Fetch one row by id as an associative array.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function row( string $table, int $id ): ?array {
		global $wpdb;
		$t   = Schema::table( $table );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ?: null;
	}

	/** Random 32-char hex identifier. */
	public static function uuid(): string {
		return bin2hex( random_bytes( 16 ) );
	}
}
