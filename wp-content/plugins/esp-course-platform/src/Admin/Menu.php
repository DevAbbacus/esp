<?php
/**
 * Course Platform admin menu and screens.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Support\Csv;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;

defined( 'ABSPATH' ) || exit;

/**
 * Menu structure (capability per item keeps course and finance roles separate).
 */
final class Menu {

	public const SLUG = 'espcp';

	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'admin_init', array( self::class, 'maybe_export' ) );
		add_filter( 'parent_file', array( self::class, 'parent_file' ) );
		add_filter( 'submenu_file', array( self::class, 'submenu_file' ), 10, 2 );
		Actions::init();
	}

	public static function register(): void {
		$any = current_user_can( 'cp_manage_courses' ) ? 'cp_manage_courses' : ( current_user_can( 'cp_view_finance' ) ? 'cp_view_finance' : 'cp_manage_settings' );
		add_menu_page( __( 'Course Platform', 'esp-course-platform' ), __( 'Course Platform', 'esp-course-platform' ), $any, self::SLUG, array( Screens::class, 'dashboard' ), 'dashicons-video-alt3', 26 );

		$items = array(
			array( self::SLUG, __( 'Dashboard', 'esp-course-platform' ), $any, array( Screens::class, 'dashboard' ) ),
			array( 'edit.php?post_type=cp_video', __( 'Video Library', 'esp-course-platform' ), 'cp_manage_courses', null ),
			array( 'espcp-upload', __( 'Upload Videos', 'esp-course-platform' ), 'cp_manage_courses', array( Screens::class, 'upload' ) ),
			array( 'edit-tags.php?taxonomy=cp_video_category&post_type=cp_video', __( 'Categories', 'esp-course-platform' ), 'cp_manage_courses', null ),
			array( 'edit.php?post_type=cp_package', __( 'Packages', 'esp-course-platform' ), 'cp_manage_courses', null ),
			array( 'espcp-customers', __( 'Customers', 'esp-course-platform' ), 'cp_manage_customers', array( Screens::class, 'customers' ) ),
			array( 'espcp-access', __( 'Customer Access', 'esp-course-platform' ), 'cp_manage_customers', array( Screens::class, 'access' ) ),
			array( 'espcp-orders', __( 'Orders', 'esp-course-platform' ), 'cp_view_finance', array( Screens::class, 'orders' ) ),
			array( 'espcp-payments', __( 'Payments', 'esp-course-platform' ), 'cp_view_finance', array( Screens::class, 'payments' ) ),
			array( 'espcp-invoices', __( 'Invoices', 'esp-course-platform' ), 'cp_view_finance', array( Screens::class, 'invoices' ) ),
			array( 'espcp-refunds', __( 'Refunds', 'esp-course-platform' ), 'cp_view_finance', array( Screens::class, 'refunds' ) ),
			array( 'espcp-sessions', __( 'Playback Sessions', 'esp-course-platform' ), 'cp_manage_customers', array( Screens::class, 'sessions' ) ),
			array( 'espcp-reports', __( 'Reports', 'esp-course-platform' ), 'cp_view_finance', array( Reports::class, 'render' ) ),
			array( 'espcp-tax', __( 'Tax Settings', 'esp-course-platform' ), 'cp_manage_finance', array( SettingsPage::class, 'tax' ) ),
			array( 'espcp-invoice-settings', __( 'Invoice Settings', 'esp-course-platform' ), 'cp_manage_finance', array( SettingsPage::class, 'invoice' ) ),
			array( 'espcp-paypal', __( 'PayPal Settings', 'esp-course-platform' ), 'cp_manage_finance', array( SettingsPage::class, 'paypal' ) ),
			array( 'espcp-streaming', __( 'Streaming & Security', 'esp-course-platform' ), 'cp_manage_settings', array( SettingsPage::class, 'streaming' ) ),
			array( 'espcp-email', __( 'Email Settings', 'esp-course-platform' ), 'cp_manage_settings', array( SettingsPage::class, 'email' ) ),
			array( 'espcp-general', __( 'General Settings', 'esp-course-platform' ), 'cp_manage_settings', array( SettingsPage::class, 'general' ) ),
			array( 'espcp-audit', __( 'Audit Logs', 'esp-course-platform' ), 'cp_manage_settings', array( Screens::class, 'audit' ) ),
			array( 'espcp-status', __( 'System Status', 'esp-course-platform' ), 'cp_manage_settings', array( Status::class, 'render' ) ),
		);
		foreach ( $items as $i ) {
			add_submenu_page( self::SLUG, $i[1], $i[1], $i[2], $i[0], $i[3] ?? '' );
		}
	}

	/** Keep our CPT/taxonomy screens highlighted under the Course Platform menu. */
	public static function parent_file( $file ) {
		$screen = get_current_screen();
		if ( $screen && ( in_array( $screen->post_type, array( 'cp_video', 'cp_package' ), true ) || in_array( $screen->taxonomy, array( 'cp_video_category', 'cp_video_tag' ), true ) ) ) {
			return self::SLUG;
		}
		return $file;
	}

	public static function submenu_file( $submenu_file, $parent ) {
		$screen = get_current_screen();
		if ( ! $screen ) {
			return $submenu_file;
		}
		if ( 'cp_video_category' === $screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=cp_video_category&post_type=cp_video';
		}
		if ( 'cp_video' === $screen->post_type && ! $screen->taxonomy ) {
			return 'edit.php?post_type=cp_video';
		}
		if ( 'cp_package' === $screen->post_type ) {
			return 'edit.php?post_type=cp_package';
		}
		return $submenu_file;
	}

	public static function assets( string $hook ): void {
		$screen = get_current_screen();
		$ours   = str_contains( $hook, 'espcp' ) || ( $screen && in_array( $screen->post_type, array( 'cp_video', 'cp_package' ), true ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'espcp-admin', ESPCP_URL . 'assets/css/admin.css', array(), ESPCP_VERSION );
		wp_enqueue_script( 'espcp-admin', ESPCP_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), ESPCP_VERSION, true );
		wp_localize_script(
			'espcp-admin',
			'espcpAdmin',
			array(
				'rest'  => esc_url_raw( rest_url( 'course-platform/v1/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'basicHosting' => \ESP\CoursePlatform\Media\BasicHosting::enabled(),
				'i18n'  => array(
					'ready'       => __( 'Uploaded. Ready to watch (Basic hosting: original file).', 'esp-course-platform' ),
					'confirm'     => __( 'Are you sure?', 'esp-course-platform' ),
					'reason'      => __( 'Reason (stored in the audit log):', 'esp-course-platform' ),
					'uploading'   => __( 'Uploading…', 'esp-course-platform' ),
					'processing'  => __( 'Uploaded. Processing has been queued.', 'esp-course-platform' ),
					'failed'      => __( 'Upload failed:', 'esp-course-platform' ),
					'resume'      => __( 'Connection lost, retrying…', 'esp-course-platform' ),
					'noResults'   => __( 'No videos found.', 'esp-course-platform' ),
					'remove'      => __( 'Remove', 'esp-course-platform' ),
					'pkgWarn'     => __( 'Customers with active access will see this change. Continue?', 'esp-course-platform' ),
					'deleteWarn'  => __( 'This video is assigned to packages. Deleting it removes it from those packages for all customers. Continue?', 'esp-course-platform' ),
				),
			)
		);
	}

	/** CSV export for list screens (formula-safe). */
	public static function maybe_export(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only export; capability checked.
		if ( empty( $_GET['espcp_export'] ) || empty( $_GET['page'] ) ) {
			return;
		}
		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		// phpcs:enable
		$map = array(
			'espcp-orders'   => 'cp_view_finance',
			'espcp-payments' => 'cp_view_finance',
			'espcp-invoices' => 'cp_view_finance',
			'espcp-refunds'  => 'cp_view_finance',
			'espcp-access'   => 'cp_manage_customers',
			'espcp-sessions' => 'cp_manage_customers',
			'espcp-audit'    => 'cp_manage_settings',
		);
		if ( ! isset( $map[ $page ] ) || ! current_user_can( $map[ $page ] ) ) {
			return;
		}
		$cfg   = Screens::config( $page );
		$table = new ListTable( $cfg );
		$rows  = $table->all_rows();
		$cols  = $cfg['columns'];
		$out   = array();
		foreach ( $rows as $r ) {
			$line = array();
			foreach ( array_keys( $cols ) as $c ) {
				$line[] = wp_strip_all_tags( html_entity_decode( (string) call_user_func( $cfg['render'], $r, $c, true ), ENT_QUOTES ) );
			}
			$out[] = $line;
		}
		\ESP\CoursePlatform\Support\Audit::log( 'csv_export', 'report', 0, array( 'page' => $page, 'rows' => count( $out ) ) );
		Csv::download( $page . '-' . gmdate( 'Ymd-His' ) . '.csv', array_values( $cols ), $out );
	}

	/** Linked user label. */
	public static function user( int $id, bool $plain = false ): string {
		$u = get_userdata( $id );
		if ( ! $u ) {
			return $id ? '#' . $id : '—';
		}
		$label = $u->display_name . ' <' . $u->user_email . '>';
		if ( $plain ) {
			return $label;
		}
		$url = add_query_arg( array( 'page' => 'espcp-access', 'user_id' => $id ), admin_url( 'admin.php' ) );
		return '<a href="' . esc_url( $url ) . '">' . esc_html( $u->display_name ) . '</a><br><span class="description">' . esc_html( $u->user_email ) . '</span>';
	}

	public static function money( int $minor, string $cur ): string {
		return esc_html( Money::format( $minor, $cur ) );
	}

	public static function date( ?string $utc ): string {
		return esc_html( $utc ? Dates::display( $utc, get_option( 'date_format' ) . ' H:i' ) : '—' );
	}

	public static function package( int $id ): string {
		$p = Packages::get( $id );
		return $p ? esc_html( $p['title'] ) : '#' . $id;
	}

	/** Status pill. */
	public static function pill( string $status, string $label = '' ): string {
		return '<span class="espcp-pill espcp-pill--' . esc_attr( $status ) . '">' . esc_html( $label ?: ucwords( str_replace( '_', ' ', $status ) ) ) . '</span>';
	}

	public static function order_status( string $s ): string {
		return self::pill( $s, Orders::status_label( $s ) );
	}
}
