<?php
/**
 * Uninstall. Destructive only when "Delete all data on uninstall" is enabled in
 * Course Platform → Settings → General. Otherwise every record and file is kept.
 *
 * @package ESP\CoursePlatform
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$espcp_settings = get_option( 'espcp_settings', array() );
if ( empty( $espcp_settings['general.delete_data_on_uninstall'] ) ) {
	return;
}

global $wpdb;
$espcp_tables = array( 'video_assets', 'package_videos', 'orders', 'order_items', 'payments', 'payment_events', 'entitlements', 'playback_sessions', 'watch_progress', 'invoices', 'invoice_items', 'tax_rules', 'order_taxes', 'refunds', 'credit_notes', 'jobs', 'email_logs', 'audit_logs', 'locks', 'sequences' );
foreach ( $espcp_tables as $espcp_t ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'cp_' . $espcp_t ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.DirectDatabaseQuery.SchemaChange
}
foreach ( get_posts( array( 'post_type' => array( 'cp_video', 'cp_package' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $espcp_id ) {
	wp_delete_post( $espcp_id, true );
}
delete_option( 'espcp_settings' );
delete_option( 'espcp_db_version' );
delete_option( 'espcp_pages' );
remove_role( 'cp_course_manager' );
remove_role( 'cp_finance_manager' );
// Private media/invoice files are NOT deleted automatically: remove the private
// directory by hand after taking a backup (see docs/SETUP.md).
