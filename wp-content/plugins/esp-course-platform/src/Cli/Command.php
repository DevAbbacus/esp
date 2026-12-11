<?php
/**
 * WP-CLI: wp course-platform <worker|run-jobs|reconcile|status|reminders>
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Cli;

use ESP\CoursePlatform\Admin\Status;
use ESP\CoursePlatform\Payments\Reconciler;
use ESP\CoursePlatform\Support\Jobs;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Background worker and operations commands.
 */
final class Command {

	/**
	 * Process the job queue (video transcoding and light jobs). Run from cron or systemd.
	 *
	 * ## OPTIONS
	 *
	 * [--once]
	 * : Process at most one heavy job, drain due light jobs, then exit (for cron every minute).
	 *
	 * [--max-runtime=<seconds>]
	 * : Exit after this many seconds (default 3300). A supervisor restarts the worker.
	 *
	 * [--sleep=<seconds>]
	 * : Idle wait between polls (default 5).
	 *
	 * ## EXAMPLES
	 *
	 *     wp course-platform worker --once
	 *
	 * @param array<int,string>    $args  Positional.
	 * @param array<string,string> $assoc Flags.
	 */
	public function worker( array $args, array $assoc ): void {
		$once    = isset( $assoc['once'] );
		$max     = (int) ( $assoc['max-runtime'] ?? 3300 );
		$sleep   = max( 1, (int) ( $assoc['sleep'] ?? 5 ) );
		$name    = gethostname() . ':' . getmypid();
		$started = time();
		$types   = array_values( array_unique( array_merge( Jobs::HEAVY, Jobs::types() ) ) );
		update_option( 'espcp_worker_info', Status::probe(), false );
		// Only one heavy worker per site by default: transcoding is CPU bound.
		if ( ! \ESP\CoursePlatform\Support\Lock::acquire( 'worker-heavy', $once ? 3600 : $max + 120, 0.0 ) ) {
			WP_CLI::log( 'Another worker holds the heavy lock; processing light jobs only.' );
			$types = array_values( array_diff( $types, Jobs::HEAVY ) );
		}
		try {
			do {
				update_option( 'espcp_worker_seen', time(), false );
				$job = Jobs::claim( $types, $name, 6 * HOUR_IN_SECONDS );
				if ( $job ) {
					$t0 = microtime( true );
					WP_CLI::log( sprintf( '[%s] job #%d %s (object %d, attempt %d)', gmdate( 'H:i:s' ), $job['id'], $job['type'], $job['object_id'], $job['attempts'] ) );
					$ok = Jobs::run( $job );
					WP_CLI::log( sprintf( '  → %s in %.1fs', $ok ? 'done' : 'FAILED', microtime( true ) - $t0 ) );
					if ( $once && in_array( $job['type'], Jobs::HEAVY, true ) ) {
						$n = Jobs::run_light( 50, 60 );
						WP_CLI::log( sprintf( '%d light jobs processed.', $n ) );
						break;
					}
					continue;
				}
				if ( $once ) {
					break;
				}
				sleep( $sleep );
			} while ( time() - $started < $max );
		} finally {
			\ESP\CoursePlatform\Support\Lock::release( 'worker-heavy' );
			update_option( 'espcp_worker_seen', time(), false );
		}
	}

	/**
	 * Run due light jobs (PDFs, emails) now.
	 *
	 * @subcommand run-jobs
	 */
	public function run_jobs(): void {
		$n = Jobs::run_light( 100, 120 );
		WP_CLI::success( sprintf( '%d light jobs processed.', $n ) );
	}

	/**
	 * Re-check unfinished PayPal orders with PayPal.
	 */
	public function reconcile(): void {
		$r = Reconciler::run( 100 );
		WP_CLI::success( wp_json_encode( $r ) );
	}

	/**
	 * Send expiry reminders now.
	 */
	public function reminders(): void {
		\ESP\CoursePlatform\Notifications\Reminders::run();
		Jobs::run_light( 100, 120 );
		WP_CLI::success( 'Reminders queued and sent.' );
	}

	/**
	 * Create demo categories, videos, packages and (optionally) demo customers.
	 *
	 * Videos are generated locally with FFmpeg and processed like real uploads.
	 * Everything is marked so `--reset` removes it. Do not run on a live site.
	 *
	 * ## OPTIONS
	 *
	 * [--skip-media]
	 * : Create posts and package mapping only (no FFmpeg).
	 *
	 * [--skip-transcode]
	 * : Queue the videos but leave processing to the worker.
	 *
	 * [--customers]
	 * : Also create demo customers with complimentary access.
	 *
	 * [--reset]
	 * : Remove all seeded content instead.
	 *
	 * [--yes]
	 * : Skip the confirmation.
	 *
	 * ## EXAMPLES
	 *
	 *     wp course-platform seed --customers
	 *     wp course-platform seed --reset --yes
	 *
	 * @param array<int,string>    $args  Positional.
	 * @param array<string,string> $assoc Flags.
	 */
	public function seed( array $args, array $assoc ): void {
		if ( isset( $assoc['reset'] ) ) {
			WP_CLI::confirm( 'Delete all seeded videos, packages, demo customers and their access?', $assoc );
			Seeder::reset();
			return;
		}
		if ( 'live' === \ESP\CoursePlatform\Payments\PayPalClient::environment() ) {
			WP_CLI::confirm( 'PayPal is in LIVE mode. Seed demo packages on this site anyway?', $assoc );
		}
		$media = ! isset( $assoc['skip-media'] );
		Seeder::run(
			array(
				'media'     => $media,
				'transcode' => $media && ! isset( $assoc['skip-transcode'] ),
				'customers' => isset( $assoc['customers'] ),
			)
		);
		WP_CLI::success( 'Demo content ready.' );
	}

	/**
	 * Turn development PHP media delivery on or off (local sites without NGINX).
	 *
	 * ## OPTIONS
	 *
	 * <state>
	 * : on|off
	 * ---
	 * options:
	 *   - on
	 *   - off
	 * ---
	 *
	 * @subcommand dev-media
	 * @param array<int,string> $args Positional.
	 */
	public function dev_media( array $args ): void {
		$on = 'on' === $args[0];
		if ( $on && 'live' === \ESP\CoursePlatform\Payments\PayPalClient::environment() ) {
			WP_CLI::error( 'Refusing: PayPal is live. Set Streaming & Security → Media delivery method instead (NGINX, Apache mod_xsendfile or PHP).' );
		}
		\ESP\CoursePlatform\Support\Settings::update( array( 'stream.dev_php_delivery' => $on ? 1 : 0 ) );
		\ESP\CoursePlatform\Support\Audit::log( 'dev_media_delivery', 'settings', 0, array( 'on' => $on ) );
		WP_CLI::success( $on ? 'Development PHP media delivery ON (blocks production). Media URL: ' . \ESP\CoursePlatform\Support\Token::media_base_url() : 'Development PHP media delivery OFF.' );
	}

	/**
	 * Basic hosting (no FFmpeg): play original MP4 files through PHP.
	 *
	 * ## OPTIONS
	 *
	 * <state>
	 * : on or off.
	 * ---
	 * options:
	 *   - on
	 *   - off
	 * ---
	 *
	 * @subcommand basic-hosting
	 * @param array<int,string> $args Positional.
	 */
	public function basic_hosting( array $args ): void {
		$on = 'on' === $args[0];
		\ESP\CoursePlatform\Support\Settings::update( array( 'stream.basic_hosting' => $on ? 1 : 0 ) );
		\ESP\CoursePlatform\Media\ApacheDelivery::sync();
		\ESP\CoursePlatform\Support\Audit::log( 'basic_hosting', 'settings', 0, array( 'on' => $on ) );
		WP_CLI::success( $on ? 'Basic hosting ON: new uploads play as the original file (MP4/WebM), no FFmpeg needed.' : 'Basic hosting OFF: new uploads are converted by FFmpeg. Convert existing originals with: wp course-platform convert-originals' );
	}

	/**
	 * Queue FFmpeg conversion for videos that still play their original file (uploaded in Basic hosting).
	 * Customers keep watching the original until each conversion is ready.
	 *
	 * @subcommand convert-originals
	 */
	public function convert_originals(): void {
		if ( \ESP\CoursePlatform\Media\BasicHosting::enabled() ) {
			WP_CLI::error( 'Turn Basic hosting off first (wp course-platform basic-hosting off), after FFmpeg and a Media delivery method are set up.' );
		}
		$n = \ESP\CoursePlatform\Media\BasicHosting::queue_conversion();
		WP_CLI::success( sprintf( '%d video(s) queued. The worker (wp course-platform worker) converts them.', $n ) );
	}

	/**
	 * Print the readiness checks. Exit code 1 when a production blocker fails.
	 */
	public function status(): void {
		$fail = false;
		foreach ( Status::checks() as $c ) {
			$mark = true === $c[1] ? 'OK  ' : ( false === $c[1] ? ( $c[3] ? 'FAIL' : 'WARN' ) : '??  ' );
			$fail = $fail || ( false === $c[1] && $c[3] );
			WP_CLI::log( sprintf( '%s  %-38s %s', $mark, $c[0], $c[2] ) );
		}
		if ( $fail ) {
			WP_CLI::halt( 1 );
		}
	}
}
