<?php
/**
 * Plugin bootstrap and service wiring.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform;

use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Roles;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Entry point.
 */
final class Plugin {

	public const CRON_FREQUENT = 'espcp_cron_frequent'; // Every 5 min: light jobs, reconcile.
	public const CRON_DAILY    = 'espcp_cron_daily';    // Reminders, clean-up.

	public static function boot(): void {
		load_plugin_textdomain( 'esp-course-platform', false, dirname( plugin_basename( ESPCP_FILE ) ) . '/languages' );
		Schema::maybe_upgrade();
		Media\DevDelivery::maybe_serve(); // Dev-only; no-op unless explicitly enabled.

		add_action( 'init', array( Media\ContentTypes::class, 'register' ) );
		Support\I18n::init();
		Media\Library::init();
		Billing\Invoices::init();
		Notifications\Emails::init();
		Api\Rest::init();
		Frontend\Pages::init();
		Frontend\Shortcodes::init();
		Frontend\Account::init();

		if ( is_admin() ) {
			Admin\Menu::init();
			Admin\VideoEditor::init();
			Admin\PackageEditor::init();
			Admin\Translations::init();
		}

		add_filter( 'cron_schedules', array( self::class, 'schedules' ) );
		add_action( self::CRON_FREQUENT, array( self::class, 'cron_frequent' ) );
		add_action( self::CRON_DAILY, array( self::class, 'cron_daily' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'course-platform', Cli\Command::class );
		}
	}

	/**
	 * @param array<string,array<string,mixed>> $s Schedules.
	 * @return array<string,array<string,mixed>>
	 */
	public static function schedules( array $s ): array {
		$s['espcp_5min'] = array( 'interval' => 300, 'display' => 'Every 5 minutes' );
		return $s;
	}

	public static function cron_frequent(): void {
		Jobs::run_light( 10, 25 );
		Payments\Reconciler::run( 15 );
	}

	public static function cron_daily(): void {
		Notifications\Reminders::run();
		Media\Uploads::cleanup();
		global $wpdb;
		// Retention: ended playback sessions older than 90 days; finished jobs older than 30 days.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::table( 'playback_sessions' ) . " WHERE status = 'ended' AND last_seen_at < %s", Support\Db::now( -90 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::table( 'jobs' ) . " WHERE status = 'done' AND updated_at < %s", Support\Db::now( -30 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . Schema::table( 'locks' ) . ' WHERE expires_at < %d', time() - HOUR_IN_SECONDS ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	public static function activate(): void {
		Schema::install();
		update_option( Schema::OPTION, Schema::VERSION, true );
		Roles::install();
		Storage::ensure();
		Media\ContentTypes::register();
		Frontend\Pages::install();
		Media\ApacheDelivery::sync(); // Restores the Apache rule after reactivation (no-op for NGINX).
		flush_rewrite_rules();
		add_filter( 'cron_schedules', array( self::class, 'schedules' ) );
		if ( ! wp_next_scheduled( self::CRON_FREQUENT ) ) {
			wp_schedule_event( time() + 60, 'espcp_5min', self::CRON_FREQUENT );
		}
		if ( ! wp_next_scheduled( self::CRON_DAILY ) ) {
			wp_schedule_event( strtotime( 'tomorrow 06:00 UTC' ), 'daily', self::CRON_DAILY );
		}
	}

	/** Deactivation keeps all data; only scheduled events stop. */
	public static function deactivate(): void {
		Media\ApacheDelivery::remove();
		wp_clear_scheduled_hook( self::CRON_FREQUENT );
		wp_clear_scheduled_hook( self::CRON_DAILY );
		flush_rewrite_rules();
	}
}
