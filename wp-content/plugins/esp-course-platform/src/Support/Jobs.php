<?php
/**
 * Background job queue (cp_jobs). Heavy jobs (FFmpeg) run only in the CLI worker;
 * light jobs (PDF, email) can also run from WP-Cron.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Queue with leases, retries and exponential backoff.
 */
final class Jobs {

	/** Job types that must never run inside a web request. */
	public const HEAVY = array( 'transcode' );

	/** @var array<string,callable(array<string,mixed>):void> */
	private static array $handlers = array();

	/**
	 * @param callable(array<string,mixed>):void $handler Receives the job row; throws on failure.
	 */
	public static function register( string $type, callable $handler ): void {
		self::$handlers[ $type ] = $handler;
	}

	/** @return string[] Registered job types. */
	public static function types(): array {
		return array_keys( self::$handlers );
	}

	/**
	 * Queue a job unless an identical queued/running one exists.
	 *
	 * @param array<string,mixed> $payload Data.
	 */
	public static function push( string $type, int $object_id = 0, array $payload = array(), int $delay = 0, int $max_attempts = 3 ): int {
		global $wpdb;
		$t        = Schema::table( 'jobs' );
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE type = %s AND object_id = %d AND status IN ('queued','running') LIMIT 1", $type, $object_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $existing ) {
			return (int) $existing;
		}
		return Db::insert(
			'jobs',
			array(
				'type'         => $type,
				'object_id'    => $object_id,
				'payload'      => $payload ? wp_json_encode( $payload ) : null,
				'status'       => 'queued',
				'max_attempts' => $max_attempts,
				'run_after'    => Db::now( $delay ),
				'created_at'   => Db::now(),
				'updated_at'   => Db::now(),
			)
		);
	}

	/**
	 * Claim the next due job of the given types (lease-based, safe across workers).
	 *
	 * @param string[] $types Allowed types.
	 * @return array<string,mixed>|null
	 */
	public static function claim( array $types, string $worker, int $lease = 900 ): ?array {
		global $wpdb;
		$t = Schema::table( 'jobs' );
		return Lock::with(
			'jobs-claim',
			static function () use ( $wpdb, $t, $types, $worker, $lease ) {
				// Recover jobs whose worker died (lease expired).
				$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'queued', locked_until = NULL WHERE status = 'running' AND locked_until < %s", Db::now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$in  = implode( ',', array_fill( 0, count( $types ), '%s' ) );
				$sql = "SELECT * FROM {$t} WHERE status = 'queued' AND run_after <= %s AND type IN ({$in}) ORDER BY run_after ASC, id ASC LIMIT 1"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$job = $wpdb->get_row( $wpdb->prepare( $sql, array_merge( array( Db::now() ), $types ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				if ( ! $job ) {
					return null;
				}
				Db::update(
					'jobs',
					array(
						'status'       => 'running',
						'attempts'     => (int) $job['attempts'] + 1,
						'locked_until' => Db::now( $lease ),
						'worker'       => substr( $worker, 0, 64 ),
						'updated_at'   => Db::now(),
					),
					array( 'id' => $job['id'] )
				);
				$job['attempts'] = (int) $job['attempts'] + 1;
				return $job;
			},
			30,
			10.0
		);
	}

	/**
	 * Execute a claimed job and record the outcome.
	 *
	 * @param array<string,mixed> $job Row.
	 */
	public static function run( array $job ): bool {
		$handler = self::$handlers[ $job['type'] ] ?? null;
		try {
			if ( ! $handler ) {
				throw new \RuntimeException( 'No handler for job type ' . $job['type'] );
			}
			$job['payload'] = $job['payload'] ? json_decode( (string) $job['payload'], true ) : array();
			$handler( $job );
			Db::update( 'jobs', array( 'status' => 'done', 'locked_until' => null, 'last_error' => null, 'updated_at' => Db::now() ), array( 'id' => $job['id'] ) );
			return true;
		} catch ( \Throwable $e ) {
			$final = (int) $job['attempts'] >= (int) $job['max_attempts'];
			Db::update(
				'jobs',
				array(
					'status'       => $final ? 'failed' : 'queued',
					'locked_until' => null,
					'run_after'    => Db::now( $final ? 0 : 60 * ( 2 ** (int) $job['attempts'] ) ),
					'last_error'   => substr( $e->getMessage(), 0, 2000 ),
					'updated_at'   => Db::now(),
				),
				array( 'id' => $job['id'] )
			);
			do_action( 'espcp_job_failed', $job, $e, $final );
			return false;
		}
	}

	/**
	 * Run due light jobs (called from WP-Cron).
	 */
	public static function run_light( int $max = 10, int $budget_s = 20 ): int {
		$light = array_diff( array_keys( self::$handlers ), self::HEAVY );
		if ( ! $light ) {
			return 0;
		}
		$start = time();
		$done  = 0;
		while ( $done < $max && ( time() - $start ) < $budget_s ) {
			$job = self::claim( array_values( $light ), 'wp-cron', 120 );
			if ( ! $job ) {
				break;
			}
			self::run( $job );
			++$done;
		}
		return $done;
	}

	/** Re-queue a failed job (admin retry). */
	public static function retry( int $id ): void {
		Db::update( 'jobs', array( 'status' => 'queued', 'attempts' => 0, 'run_after' => Db::now(), 'last_error' => null, 'updated_at' => Db::now() ), array( 'id' => $id ) );
	}
}
