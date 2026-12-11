<?php
/**
 * Database schema and versioned migrations.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Creates and upgrades the plugin tables. Records are never dropped here.
 */
final class Schema {

	public const VERSION = 1;
	public const OPTION  = 'espcp_db_version';

	/** Table names without the WordPress prefix. */
	public const TABLES = array(
		'video_assets', 'package_videos', 'orders', 'order_items', 'payments', 'payment_events',
		'entitlements', 'playback_sessions', 'watch_progress', 'invoices', 'invoice_items',
		'tax_rules', 'order_taxes', 'refunds', 'credit_notes', 'jobs', 'email_logs', 'audit_logs',
		'locks', 'sequences',
	);

	/**
	 * Fully prefixed table name.
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'cp_' . $name;
	}

	/**
	 * Runs pending migrations. Safe to call on every request (cheap option check).
	 */
	public static function maybe_upgrade(): void {
		$current = (int) get_option( self::OPTION, 0 );
		if ( $current >= self::VERSION ) {
			return;
		}
		self::install();
		update_option( self::OPTION, self::VERSION, true );
	}

	/**
	 * CREATE/ALTER tables with dbDelta.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$t = static fn( $n ) => self::table( $n );

		$sql = array();

		$sql[] = "CREATE TABLE {$t('video_assets')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  video_id bigint(20) unsigned NOT NULL,
  uuid char(32) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'uploaded',
  source_name varchar(64) NOT NULL DEFAULT '',
  source_size bigint(20) unsigned NOT NULL DEFAULT 0,
  source_mime varchar(64) NOT NULL DEFAULT '',
  original_filename varchar(255) NOT NULL DEFAULT '',
  duration_ms bigint(20) unsigned NOT NULL DEFAULT 0,
  width int(10) unsigned NOT NULL DEFAULT 0,
  height int(10) unsigned NOT NULL DEFAULT 0,
  renditions text NULL,
  thumbnails text NULL,
  error text NULL,
  is_current tinyint(1) NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  ready_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  KEY video_id (video_id),
  KEY status (status)
) $c;";

		$sql[] = "CREATE TABLE {$t('package_videos')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  package_id bigint(20) unsigned NOT NULL,
  video_id bigint(20) unsigned NOT NULL,
  position int(10) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY package_video (package_id,video_id),
  KEY video_id (video_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('orders')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  number varchar(40) NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  currency char(3) NOT NULL,
  subtotal_minor bigint(20) NOT NULL DEFAULT 0,
  discount_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  total_minor bigint(20) NOT NULL DEFAULT 0,
  refunded_minor bigint(20) NOT NULL DEFAULT 0,
  prices_include_tax tinyint(1) NOT NULL DEFAULT 0,
  billing longtext NULL,
  tax_snapshot longtext NULL,
  paypal_order_id varchar(64) NULL,
  paypal_env varchar(10) NOT NULL DEFAULT 'sandbox',
  flags varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  paid_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY number (number),
  UNIQUE KEY paypal_order_id (paypal_order_id),
  KEY user_status (user_id,status),
  KEY status_created (status,created_at)
) $c;";

		$sql[] = "CREATE TABLE {$t('order_items')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  package_id bigint(20) unsigned NOT NULL,
  title varchar(255) NOT NULL,
  quantity int(10) unsigned NOT NULL DEFAULT 1,
  unit_price_minor bigint(20) NOT NULL DEFAULT 0,
  discount_minor bigint(20) NOT NULL DEFAULT 0,
  taxable_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  total_minor bigint(20) NOT NULL DEFAULT 0,
  tax_class varchar(40) NOT NULL DEFAULT 'standard',
  duration_value int(10) unsigned NOT NULL,
  duration_unit varchar(10) NOT NULL,
  PRIMARY KEY  (id),
  KEY order_id (order_id),
  KEY package_id (package_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('payments')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  provider varchar(20) NOT NULL DEFAULT 'paypal',
  capture_id varchar(64) NOT NULL,
  status varchar(20) NOT NULL,
  amount_minor bigint(20) NOT NULL,
  currency char(3) NOT NULL,
  payee_merchant_id varchar(64) NOT NULL DEFAULT '',
  payer_id varchar(64) NOT NULL DEFAULT '',
  raw_status varchar(40) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY capture_id (capture_id),
  KEY order_id (order_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('payment_events')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id varchar(80) NOT NULL,
  event_type varchar(80) NOT NULL,
  resource_id varchar(80) NOT NULL DEFAULT '',
  order_id bigint(20) unsigned NULL,
  verified tinyint(1) NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'received',
  attempts int(10) unsigned NOT NULL DEFAULT 0,
  payload longtext NULL,
  note varchar(255) NOT NULL DEFAULT '',
  received_at datetime NOT NULL,
  processed_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY event_id (event_id),
  KEY resource_id (resource_id),
  KEY status (status)
) $c;";

		$sql[] = "CREATE TABLE {$t('entitlements')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  package_id bigint(20) unsigned NOT NULL,
  order_id bigint(20) unsigned NULL,
  order_item_id bigint(20) unsigned NULL,
  source varchar(20) NOT NULL DEFAULT 'paid',
  status varchar(20) NOT NULL DEFAULT 'active',
  starts_at datetime NOT NULL,
  expires_at datetime NOT NULL,
  duration_value int(10) unsigned NOT NULL DEFAULT 0,
  duration_unit varchar(10) NOT NULL DEFAULT '',
  granted_by bigint(20) unsigned NULL,
  reason varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY order_item_id (order_item_id),
  KEY user_package (user_id,package_id,status,expires_at),
  KEY expires_at (expires_at)
) $c;";

		$sql[] = "CREATE TABLE {$t('playback_sessions')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  uuid char(32) NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  video_id bigint(20) unsigned NOT NULL,
  asset_uuid char(32) NOT NULL,
  entitlement_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  ip_hash char(16) NOT NULL DEFAULT '',
  ua_hash char(16) NOT NULL DEFAULT '',
  refreshes int(10) unsigned NOT NULL DEFAULT 0,
  started_at datetime NOT NULL,
  last_seen_at datetime NOT NULL,
  ended_at datetime NULL,
  end_reason varchar(40) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  UNIQUE KEY uuid (uuid),
  KEY user_status (user_id,status,last_seen_at),
  KEY video_id (video_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('watch_progress')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  video_id bigint(20) unsigned NOT NULL,
  position_s int(10) unsigned NOT NULL DEFAULT 0,
  duration_s int(10) unsigned NOT NULL DEFAULT 0,
  completed tinyint(1) NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_video (user_id,video_id),
  KEY updated_at (updated_at)
) $c;";

		$sql[] = "CREATE TABLE {$t('invoices')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  number varchar(40) NOT NULL,
  order_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'final',
  currency char(3) NOT NULL,
  total_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  snapshot longtext NOT NULL,
  pdf_path varchar(255) NOT NULL DEFAULT '',
  pdf_status varchar(20) NOT NULL DEFAULT 'pending',
  emailed_at datetime NULL,
  issued_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY number (number),
  UNIQUE KEY order_id (order_id),
  KEY user_id (user_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('invoice_items')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  invoice_id bigint(20) unsigned NOT NULL,
  description varchar(255) NOT NULL,
  quantity int(10) unsigned NOT NULL DEFAULT 1,
  unit_price_minor bigint(20) NOT NULL DEFAULT 0,
  discount_minor bigint(20) NOT NULL DEFAULT 0,
  taxable_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  total_minor bigint(20) NOT NULL DEFAULT 0,
  access_start datetime NULL,
  access_end datetime NULL,
  PRIMARY KEY  (id),
  KEY invoice_id (invoice_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('tax_rules')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  label varchar(80) NOT NULL,
  tax_class varchar(40) NOT NULL DEFAULT 'standard',
  country char(2) NOT NULL DEFAULT '*',
  region varchar(40) NOT NULL DEFAULT '*',
  rate_ppm int(10) unsigned NOT NULL DEFAULT 0,
  priority int(10) unsigned NOT NULL DEFAULT 1,
  exempt_with_tax_id tinyint(1) NOT NULL DEFAULT 0,
  exempt_note varchar(255) NOT NULL DEFAULT '',
  effective_from date NULL,
  effective_to date NULL,
  active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY lookup (tax_class,country,active)
) $c;";

		$sql[] = "CREATE TABLE {$t('order_taxes')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  rule_id bigint(20) unsigned NULL,
  label varchar(80) NOT NULL,
  jurisdiction varchar(80) NOT NULL DEFAULT '',
  rate_ppm int(10) unsigned NOT NULL DEFAULT 0,
  taxable_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY order_id (order_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('refunds')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  payment_id bigint(20) unsigned NULL,
  provider_refund_id varchar(64) NOT NULL,
  kind varchar(20) NOT NULL DEFAULT 'refund',
  amount_minor bigint(20) NOT NULL,
  currency char(3) NOT NULL,
  is_full tinyint(1) NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'completed',
  reason varchar(255) NOT NULL DEFAULT '',
  initiated_by bigint(20) unsigned NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY provider_refund_id (provider_refund_id),
  KEY order_id (order_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('credit_notes')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  number varchar(40) NOT NULL,
  refund_id bigint(20) unsigned NOT NULL,
  invoice_id bigint(20) unsigned NOT NULL,
  order_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  currency char(3) NOT NULL,
  total_minor bigint(20) NOT NULL DEFAULT 0,
  tax_minor bigint(20) NOT NULL DEFAULT 0,
  snapshot longtext NOT NULL,
  pdf_path varchar(255) NOT NULL DEFAULT '',
  pdf_status varchar(20) NOT NULL DEFAULT 'pending',
  issued_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY number (number),
  UNIQUE KEY refund_id (refund_id),
  KEY user_id (user_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('jobs')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  type varchar(40) NOT NULL,
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  payload longtext NULL,
  status varchar(20) NOT NULL DEFAULT 'queued',
  attempts int(10) unsigned NOT NULL DEFAULT 0,
  max_attempts int(10) unsigned NOT NULL DEFAULT 3,
  run_after datetime NOT NULL,
  locked_until datetime NULL,
  worker varchar(64) NOT NULL DEFAULT '',
  last_error text NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY claim (status,run_after),
  KEY type_object (type,object_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('email_logs')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  dedupe_key varchar(120) NOT NULL,
  type varchar(40) NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  recipient_hash char(16) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'queued',
  attempts int(10) unsigned NOT NULL DEFAULT 0,
  error varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  sent_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY dedupe_key (dedupe_key),
  KEY user_id (user_id)
) $c;";

		$sql[] = "CREATE TABLE {$t('audit_logs')} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(60) NOT NULL,
  object_type varchar(30) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  details text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object (object_type,object_id),
  KEY action (action),
  KEY created_at (created_at)
) $c;";

		$sql[] = "CREATE TABLE {$t('locks')} (
  name varchar(120) NOT NULL,
  owner char(32) NOT NULL,
  expires_at bigint(20) unsigned NOT NULL,
  PRIMARY KEY  (name)
) $c;";

		$sql[] = "CREATE TABLE {$t('sequences')} (
  name varchar(60) NOT NULL,
  value bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (name)
) $c;";

		foreach ( $sql as $q ) {
			dbDelta( $q );
		}
	}
}
