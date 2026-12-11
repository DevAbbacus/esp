<?php
/**
 * Admin screens: dashboard, upload, customers, access, orders, payments,
 * invoices, refunds, playback sessions, audit logs.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Billing\Tax;
use ESP\CoursePlatform\Media\Uploads;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Screen renderers. Every handler checks its own capability.
 */
final class Screens {

	private static function head( string $title, string $action = '' ): void {
		echo '<div class="wrap espcp-wrap"><h1 class="wp-heading-inline">' . esc_html( $title ) . '</h1>' . $action . '<hr class="wp-header-end">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		Actions::notices();
	}

	private static function list_screen( string $page, string $title, string $intro = '', string $after = '' ): void {
		$cfg   = self::config( $page );
		$table = new ListTable( $cfg );
		$table->prepare_items();
		self::head( $title );
		if ( $intro ) {
			echo '<p class="description">' . wp_kses_post( $intro ) . '</p>';
		}
		echo '<form method="get"><input type="hidden" name="page" value="' . esc_attr( $page ) . '">';
		foreach ( array( 'user_id', 'order_id' ) as $keep ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET[ $keep ] ) ) {
				echo '<input type="hidden" name="' . esc_attr( $keep ) . '" value="' . (int) $_GET[ $keep ] . '">'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
		if ( ! empty( $cfg['search'] ) ) {
			$table->search_box( __( 'Search', 'esp-course-platform' ), 'espcp-search' );
		}
		$table->display();
		echo '</form>' . $after . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * List configuration per page (also used for CSV export).
	 *
	 * @return array<string,mixed>
	 */
	public static function config( string $page ): array {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$user_id  = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		// phpcs:enable
		$statuses = array_combine( Orders::STATUSES, array_map( array( Orders::class, 'status_label' ), Orders::STATUSES ) );
		switch ( $page ) {
			case 'espcp-orders':
				return array(
					'table'    => 'orders',
					'columns'  => array( 'number' => __( 'Order', 'esp-course-platform' ), 'user_id' => __( 'Customer', 'esp-course-platform' ), 'items' => __( 'Package', 'esp-course-platform' ), 'total_minor' => __( 'Total', 'esp-course-platform' ), 'tax_minor' => __( 'Tax', 'esp-course-platform' ), 'status' => __( 'Status', 'esp-course-platform' ), 'created_at' => __( 'Created', 'esp-course-platform' ), 'paid_at' => __( 'Paid', 'esp-course-platform' ) ),
					'search'   => array( 'number', 'paypal_order_id', 'billing' ),
					'filters'  => array( 'status' => array( 'status', $statuses, __( 'All statuses', 'esp-course-platform' ) ) ),
					'where'    => array_values( array_filter( array( $user_id ? array( 'user_id = %d', $user_id ) : null ) ) ),
					'sortable' => array( 'number', 'total_minor', 'created_at', 'paid_at', 'status' ),
					'date_col' => 'created_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						switch ( $c ) {
							case 'number':
								$url = add_query_arg( array( 'page' => 'espcp-orders', 'view' => (int) $r['id'] ), admin_url( 'admin.php' ) );
								return $plain ? $r['number'] : '<strong><a href="' . esc_url( $url ) . '">' . esc_html( $r['number'] ) . '</a></strong>' . ( $r['flags'] ? '<br><span class="espcp-flag">' . esc_html( $r['flags'] ) . '</span>' : '' );
							case 'user_id':
								return Menu::user( (int) $r['user_id'], $plain );
							case 'items':
								return esc_html( implode( ', ', array_column( Orders::items( (int) $r['id'] ), 'title' ) ) );
							case 'total_minor':
							case 'tax_minor':
								return Menu::money( (int) $r[ $c ], $r['currency'] );
							case 'status':
								return $plain ? $r['status'] : Menu::order_status( $r['status'] );
							default:
								return Menu::date( $r[ $c ] );
						}
					},
				);
			case 'espcp-payments':
				return array(
					'table'    => 'payments',
					'columns'  => array( 'capture_id' => __( 'PayPal capture', 'esp-course-platform' ), 'order_id' => __( 'Order', 'esp-course-platform' ), 'amount_minor' => __( 'Amount', 'esp-course-platform' ), 'status' => __( 'Status', 'esp-course-platform' ), 'payee_merchant_id' => __( 'Merchant', 'esp-course-platform' ), 'created_at' => __( 'Date', 'esp-course-platform' ) ),
					'search'   => array( 'capture_id' ),
					'filters'  => array( 'status' => array( 'status', array( 'completed' => 'Completed', 'partially_refunded' => 'Partially refunded', 'refunded' => 'Refunded' ), __( 'All statuses', 'esp-course-platform' ) ) ),
					'sortable' => array( 'created_at', 'amount_minor' ),
					'date_col' => 'created_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						if ( 'order_id' === $c ) {
							$o = Orders::get( (int) $r['order_id'] );
							return $o ? ( $plain ? $o['number'] : '<a href="' . esc_url( add_query_arg( array( 'page' => 'espcp-orders', 'view' => (int) $o['id'] ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $o['number'] ) . '</a>' ) : '—';
						}
						if ( 'amount_minor' === $c ) {
							return Menu::money( (int) $r['amount_minor'], $r['currency'] );
						}
						if ( 'status' === $c ) {
							return $plain ? $r['status'] : Menu::pill( $r['status'] );
						}
						if ( 'created_at' === $c ) {
							return Menu::date( $r['created_at'] );
						}
						return esc_html( (string) $r[ $c ] );
					},
				);
			case 'espcp-invoices':
				$credit = isset( $_GET['type'] ) && 'credit' === $_GET['type']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return array(
					'table'    => $credit ? 'credit_notes' : 'invoices',
					'columns'  => array( 'number' => __( 'Number', 'esp-course-platform' ), 'user_id' => __( 'Customer', 'esp-course-platform' ), 'order_id' => __( 'Order', 'esp-course-platform' ), 'total_minor' => __( 'Total', 'esp-course-platform' ), 'tax_minor' => __( 'Tax', 'esp-course-platform' ), 'pdf_status' => __( 'PDF', 'esp-course-platform' ), 'issued_at' => __( 'Issued', 'esp-course-platform' ) ),
					'search'   => array( 'number' ),
					'where'    => array_values( array_filter( array( $user_id ? array( 'user_id = %d', $user_id ) : null ) ) ),
					'sortable' => array( 'number', 'issued_at', 'total_minor' ),
					'date_col' => 'issued_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) use ( $credit ) {
						switch ( $c ) {
							case 'number':
								if ( $plain ) {
									return $r['number'];
								}
								$dl = wp_nonce_url( admin_url( 'admin-post.php?action=espcp_download&type=' . ( $credit ? 'credit' : 'invoice' ) . '&id=' . (int) $r['id'] ), 'espcp_download' );
								$rg = wp_nonce_url( admin_url( 'admin-post.php?action=espcp_regen_pdf&type=' . ( $credit ? 'credit' : 'invoice' ) . '&id=' . (int) $r['id'] ), 'espcp_regen_pdf' );
								$actions = '<a href="' . esc_url( $dl ) . '">' . esc_html__( 'Download', 'esp-course-platform' ) . '</a> | <a href="' . esc_url( $rg ) . '">' . esc_html__( 'Regenerate PDF', 'esp-course-platform' ) . '</a>';
								if ( ! $credit ) {
									$rs       = wp_nonce_url( admin_url( 'admin-post.php?action=espcp_resend_invoice&id=' . (int) $r['id'] ), 'espcp_resend_invoice' );
									$actions .= ' | <a href="' . esc_url( $rs ) . '">' . esc_html__( 'Resend email', 'esp-course-platform' ) . '</a>';
								}
								return '<strong>' . esc_html( $r['number'] ) . '</strong><div class="row-actions visible">' . $actions . '</div>';
							case 'user_id':
								return Menu::user( (int) $r['user_id'], $plain );
							case 'order_id':
								$o = Orders::get( (int) $r['order_id'] );
								return $o ? esc_html( $o['number'] ) : '—';
							case 'total_minor':
							case 'tax_minor':
								return Menu::money( (int) $r[ $c ], $r['currency'] );
							case 'pdf_status':
								return $plain ? $r['pdf_status'] : Menu::pill( $r['pdf_status'] );
							default:
								return Menu::date( $r[ $c ] );
						}
					},
				);
			case 'espcp-refunds':
				return array(
					'table'    => 'refunds',
					'columns'  => array( 'provider_refund_id' => __( 'Reference', 'esp-course-platform' ), 'order_id' => __( 'Order', 'esp-course-platform' ), 'kind' => __( 'Type', 'esp-course-platform' ), 'amount_minor' => __( 'Amount', 'esp-course-platform' ), 'is_full' => __( 'Full', 'esp-course-platform' ), 'reason' => __( 'Reason', 'esp-course-platform' ), 'initiated_by' => __( 'By', 'esp-course-platform' ), 'created_at' => __( 'Date', 'esp-course-platform' ) ),
					'search'   => array( 'provider_refund_id', 'reason' ),
					'sortable' => array( 'created_at', 'amount_minor' ),
					'date_col' => 'created_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						switch ( $c ) {
							case 'order_id':
								$o = Orders::get( (int) $r['order_id'] );
								return $o ? esc_html( $o['number'] ) : '—';
							case 'amount_minor':
								return Menu::money( (int) $r['amount_minor'], $r['currency'] );
							case 'is_full':
								return $r['is_full'] ? esc_html__( 'Yes', 'esp-course-platform' ) : esc_html__( 'Partial', 'esp-course-platform' );
							case 'initiated_by':
								return $r['initiated_by'] ? Menu::user( (int) $r['initiated_by'], true ) : esc_html__( 'PayPal', 'esp-course-platform' );
							case 'created_at':
								return Menu::date( $r['created_at'] );
							default:
								return esc_html( (string) $r[ $c ] );
						}
					},
				);
			case 'espcp-access':
				$pkgs = array();
				foreach ( get_posts( array( 'post_type' => 'cp_package', 'post_status' => 'any', 'numberposts' => 200 ) ) as $p ) {
					$pkgs[ (string) $p->ID ] = $p->post_title;
				}
				return array(
					'table'    => 'entitlements',
					'columns'  => array( 'user_id' => __( 'Customer', 'esp-course-platform' ), 'package_id' => __( 'Package', 'esp-course-platform' ), 'source' => __( 'Source', 'esp-course-platform' ), 'state' => __( 'Status', 'esp-course-platform' ), 'starts_at' => __( 'Starts', 'esp-course-platform' ), 'expires_at' => __( 'Expires', 'esp-course-platform' ), 'reason' => __( 'Note', 'esp-course-platform' ), 'actions' => __( 'Actions', 'esp-course-platform' ) ),
					'filters'  => array(
						'status'     => array( 'status', array( 'active' => 'Active', 'revoked' => 'Revoked', 'refunded' => 'Refunded' ), __( 'All statuses', 'esp-course-platform' ) ),
						'package_id' => array( 'package_id', $pkgs, __( 'All packages', 'esp-course-platform' ) ),
						'source'     => array( 'source', array( 'paid' => 'Paid', 'complimentary' => 'Complimentary' ), __( 'All sources', 'esp-course-platform' ) ),
					),
					'where'    => array_values( array_filter( array( $user_id ? array( 'user_id = %d', $user_id ) : null, $order_id ? array( 'order_id = %d', $order_id ) : null ) ) ),
					'sortable' => array( 'expires_at', 'starts_at' ),
					'default_order' => 'id DESC',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						$now = Db::now();
						switch ( $c ) {
							case 'user_id':
								return Menu::user( (int) $r['user_id'], $plain );
							case 'package_id':
								return Menu::package( (int) $r['package_id'] );
							case 'state':
								if ( 'active' !== $r['status'] ) {
									return $plain ? $r['status'] : Menu::pill( $r['status'] );
								}
								$st = $r['starts_at'] > $now ? 'scheduled' : ( $r['expires_at'] <= $now ? 'expired' : 'active' );
								return $plain ? $st : Menu::pill( $st );
							case 'starts_at':
							case 'expires_at':
								return Menu::date( $r[ $c ] );
							case 'actions':
								return $plain ? '' : Actions::entitlement_buttons( $r );
							default:
								return esc_html( (string) $r[ $c ] );
						}
					},
				);
			case 'espcp-sessions':
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$suspicious = ! empty( $_GET['suspicious'] );
				return array(
					'table'    => 'playback_sessions',
					'columns'  => array( 'user_id' => __( 'Customer', 'esp-course-platform' ), 'video_id' => __( 'Video', 'esp-course-platform' ), 'status' => __( 'Status', 'esp-course-platform' ), 'started_at' => __( 'Started', 'esp-course-platform' ), 'last_seen_at' => __( 'Last heartbeat', 'esp-course-platform' ), 'refreshes' => __( 'Refreshes', 'esp-course-platform' ), 'end_reason' => __( 'End reason', 'esp-course-platform' ), 'ip_hash' => __( 'Network (hashed)', 'esp-course-platform' ) ),
					'filters'  => array( 'status' => array( 'status', array( 'active' => 'Active', 'ended' => 'Ended' ), __( 'All', 'esp-course-platform' ) ) ),
					'where'    => array_values(
						array_filter(
							array(
								$user_id ? array( 'user_id = %d', $user_id ) : null,
								$suspicious ? array( 'user_id IN (SELECT user_id FROM ' . Schema::table( 'playback_sessions' ) . ' WHERE started_at > %s GROUP BY user_id HAVING COUNT(DISTINCT ip_hash) >= 3)', Db::now( -DAY_IN_SECONDS ) ) : null,
							)
						)
					),
					'sortable' => array( 'started_at', 'last_seen_at', 'refreshes' ),
					'date_col' => 'started_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						switch ( $c ) {
							case 'user_id':
								return Menu::user( (int) $r['user_id'], $plain );
							case 'video_id':
								return esc_html( get_the_title( (int) $r['video_id'] ) ?: '#' . $r['video_id'] );
							case 'status':
								return $plain ? $r['status'] : Menu::pill( $r['status'] );
							case 'started_at':
							case 'last_seen_at':
								return Menu::date( $r[ $c ] );
							default:
								return esc_html( (string) $r[ $c ] );
						}
					},
				);
			case 'espcp-audit':
				return array(
					'table'    => 'audit_logs',
					'columns'  => array( 'created_at' => __( 'Time', 'esp-course-platform' ), 'actor_id' => __( 'Actor', 'esp-course-platform' ), 'action' => __( 'Action', 'esp-course-platform' ), 'object' => __( 'Object', 'esp-course-platform' ), 'details' => __( 'Details', 'esp-course-platform' ) ),
					'search'   => array( 'action', 'details' ),
					'sortable' => array( 'created_at' ),
					'date_col' => 'created_at',
					'export'   => true,
					'render'   => static function ( $r, $c, $plain = false ) {
						switch ( $c ) {
							case 'created_at':
								return Menu::date( $r['created_at'] );
							case 'actor_id':
								return $r['actor_id'] ? Menu::user( (int) $r['actor_id'], true ) : esc_html__( 'System', 'esp-course-platform' );
							case 'object':
								return esc_html( $r['object_type'] . ( $r['object_id'] ? ' #' . $r['object_id'] : '' ) );
							case 'details':
								return '<code class="espcp-code">' . esc_html( (string) $r['details'] ) . '</code>';
							default:
								return esc_html( (string) $r[ $c ] );
						}
					},
				);
		}
		return array();
	}

	public static function dashboard(): void {
		global $wpdb;
		$o   = Schema::table( 'orders' );
		$e   = Schema::table( 'entitlements' );
		$now = Db::now();
		$m30 = Db::now( -30 * DAY_IN_SECONDS );
		self::head( __( 'Course Platform', 'esp-course-platform' ) );
		$stats = array(
			__( 'Active customers', 'esp-course-platform' )   => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT user_id) FROM {$e} WHERE status = 'active' AND starts_at <= %s AND expires_at > %s", $now, $now ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			__( 'Paid orders (30 days)', 'esp-course-platform' ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$o} WHERE paid_at >= %s", $m30 ) ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			__( 'Videos', 'esp-course-platform' )             => (int) wp_count_posts( 'cp_video' )->publish,
			__( 'Packages', 'esp-course-platform' )           => (int) wp_count_posts( 'cp_package' )->publish,
			__( 'Payments needing attention', 'esp-course-platform' ) => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$o} WHERE status IN ('payment_pending','capture_uncertain') OR flags <> ''" ), // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
		$revenue = $wpdb->get_results( $wpdb->prepare( "SELECT currency, SUM(total_minor - refunded_minor) AS net FROM {$o} WHERE paid_at >= %s GROUP BY currency", $m30 ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		echo '<div class="espcp-cards">';
		foreach ( $stats as $label => $n ) {
			echo '<div class="espcp-stat"><span class="espcp-stat__n">' . esc_html( number_format_i18n( $n ) ) . '</span><span class="espcp-stat__l">' . esc_html( $label ) . '</span></div>';
		}
		foreach ( $revenue as $r ) {
			echo '<div class="espcp-stat"><span class="espcp-stat__n">' . Menu::money( (int) $r['net'], $r['currency'] ) . '</span><span class="espcp-stat__l">' . esc_html__( 'Net revenue (30 days)', 'esp-course-platform' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</div>';
		$problems = Status::problems();
		if ( $problems ) {
			echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Setup needs attention before going live:', 'esp-course-platform' ) . '</strong></p><ul class="ul-disc">';
			foreach ( $problems as $p ) {
				echo '<li>' . esc_html( $p ) . '</li>';
			}
			echo '</ul><p><a href="' . esc_url( admin_url( 'admin.php?page=espcp-status' ) ) . '">' . esc_html__( 'Open System Status', 'esp-course-platform' ) . '</a></p></div>';
		}
		echo '<h2>' . esc_html__( 'Expiring in the next 7 days', 'esp-course-platform' ) . '</h2>';
		$soon = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$e} WHERE status = 'active' AND expires_at > %s AND expires_at <= %s ORDER BY expires_at ASC LIMIT 20", $now, Db::now( 7 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $soon ) {
			echo '<p>' . esc_html__( 'Nothing expires this week.', 'esp-course-platform' ) . '</p>';
		} else {
			echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Customer', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Package', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Expires', 'esp-course-platform' ) . '</th></tr></thead><tbody>';
			foreach ( $soon as $s ) {
				echo '<tr><td>' . Menu::user( (int) $s['user_id'] ) . '</td><td>' . Menu::package( (int) $s['package_id'] ) . '</td><td>' . Menu::date( $s['expires_at'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}

	public static function upload(): void {
		if ( ! current_user_can( 'cp_manage_courses' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		self::head( __( 'Upload videos', 'esp-course-platform' ) );
		$max = (int) \ESP\CoursePlatform\Support\Settings::get( 'storage.max_upload_mb' );
		?>
		<p class="description">
			<?php
			/* translators: 1: types, 2: size. */
			echo esc_html( sprintf( \ESP\CoursePlatform\Media\BasicHosting::enabled() ? __( 'Allowed: %1$s. Maximum %2$s per file. Basic hosting: files upload in resumable chunks into private storage and are ready to watch straight away as the original file. Use MP4 (H.264) and set a Featured Image as the thumbnail.', 'esp-course-platform' ) : __( 'Allowed: %1$s. Maximum %2$s per file. Files are uploaded in resumable chunks straight into private storage, then converted to encrypted adaptive HLS by the background worker.', 'esp-course-platform' ), implode( ', ', \ESP\CoursePlatform\Media\Assets::allowed_extensions() ), size_format( $max * MB_IN_BYTES ) ) );
			?>
		</p>
		<div class="espcp-drop" id="espcp-drop" data-chunk="<?php echo (int) Uploads::CHUNK; ?>">
			<p><strong><?php esc_html_e( 'Drop video files here', 'esp-course-platform' ); ?></strong></p>
			<p><label class="button button-primary" for="espcp-files"><?php esc_html_e( 'Choose files', 'esp-course-platform' ); ?></label>
				<input type="file" id="espcp-files" accept="<?php echo esc_attr( '.' . implode( ',.', \ESP\CoursePlatform\Media\Assets::allowed_extensions() ) ); ?>" multiple class="screen-reader-text"></p>
		</div>
		<ul class="espcp-uploads" id="espcp-uploads" aria-live="polite"></ul>
		</div>
		<?php
	}

	public static function customers(): void {
		if ( ! current_user_can( 'cp_manage_customers' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		global $wpdb;
		$e   = Schema::table( 'entitlements' );
		$o   = Schema::table( 'orders' );
		$s   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ids = $wpdb->get_col( "SELECT user_id FROM {$e} UNION SELECT user_id FROM {$o} WHERE status NOT IN ('pending','cancelled')" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$q   = new \WP_User_Query(
			array(
				'include'  => $ids ?: array( 0 ),
				'search'   => $s ? '*' . $s . '*' : '',
				'number'   => 50,
				'paged'    => max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				'orderby'  => 'registered',
				'order'    => 'DESC',
			)
		);
		$also = new \WP_User_Query( array( 'role' => 'cp_customer', 'fields' => 'ID', 'number' => -1, 'exclude' => $ids ?: array( 0 ) ) );
		self::head( __( 'Customers', 'esp-course-platform' ) );
		echo '<form method="get"><input type="hidden" name="page" value="espcp-customers"><p class="search-box"><label class="screen-reader-text" for="espcp-cs">' . esc_html__( 'Search customers', 'esp-course-platform' ) . '</label><input type="search" id="espcp-cs" name="s" value="' . esc_attr( $s ) . '"> <button class="button">' . esc_html__( 'Search', 'esp-course-platform' ) . '</button></p></form>';
		echo '<p class="description">' . esc_html( sprintf( /* translators: %d: count. */ __( 'Customers with orders or access. %d registered customers have not purchased yet.', 'esp-course-platform' ), count( $also->get_results() ) ) ) . '</p>';
		echo '<table class="widefat striped espcp-table"><thead><tr><th>' . esc_html__( 'Customer', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Active packages', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Paid orders', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Registered', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Links', 'esp-course-platform' ) . '</th></tr></thead><tbody>';
		foreach ( $q->get_results() as $u ) {
			$active = 0;
			foreach ( Entitlements::summary( (int) $u->ID ) as $sum ) {
				$active += $sum['active'] ? 1 : 0;
			}
			$paid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$o} WHERE user_id = %d AND paid_at IS NOT NULL", $u->ID ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			echo '<tr><td>' . Menu::user( (int) $u->ID ) . '</td><td>' . (int) $active . '</td><td>' . (int) $paid . '</td><td>' . esc_html( mysql2date( get_option( 'date_format' ), $u->user_registered ) ) . '</td><td>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. '<a href="' . esc_url( admin_url( 'admin.php?page=espcp-access&user_id=' . $u->ID ) ) . '">' . esc_html__( 'Access', 'esp-course-platform' ) . '</a>';
			if ( current_user_can( 'cp_view_finance' ) ) {
				echo ' | <a href="' . esc_url( admin_url( 'admin.php?page=espcp-orders&user_id=' . $u->ID ) ) . '">' . esc_html__( 'Orders', 'esp-course-platform' ) . '</a>';
			}
			echo ' | <a href="' . esc_url( admin_url( 'admin.php?page=espcp-sessions&user_id=' . $u->ID ) ) . '">' . esc_html__( 'Sessions', 'esp-course-platform' ) . '</a></td></tr>';
		}
		if ( ! $q->get_results() ) {
			echo '<tr><td colspan="5">' . esc_html__( 'No customers yet.', 'esp-course-platform' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$pages = (int) ceil( $q->get_total() / 50 );
		if ( $pages > 1 ) {
			echo '<p>' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'total' => $pages, 'current' => max( 1, absint( $_GET['paged'] ?? 1 ) ) ) ) . '</p>'; // phpcs:ignore
		}
		echo '</div>';
	}

	public static function access(): void {
		if ( ! current_user_can( 'cp_manage_customers' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		ob_start();
		Actions::grant_form();
		$form = (string) ob_get_clean();
		self::list_screen( 'espcp-access', __( 'Customer access', 'esp-course-platform' ), __( 'Each purchase or complimentary grant is one row. A renewal while access is active starts when the current period ends. All changes are written to the audit log.', 'esp-course-platform' ), $form );
	}

	public static function orders(): void {
		if ( ! current_user_can( 'cp_view_finance' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		$view = isset( $_GET['view'] ) ? absint( $_GET['view'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $view ) {
			self::order_detail( $view );
			return;
		}
		self::list_screen( 'espcp-orders', __( 'Orders', 'esp-course-platform' ) );
	}

	private static function order_detail( int $id ): void {
		global $wpdb;
		$o = Orders::get( $id );
		if ( ! $o ) {
			wp_die( esc_html__( 'Order not found.', 'esp-course-platform' ) );
		}
		$b        = Orders::billing( $o );
		$items    = Orders::items( $id );
		$taxes    = Orders::taxes( $id );
		$payments = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'payments' ) . ' WHERE order_id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$refunds  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'refunds' ) . ' WHERE order_id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$invoice  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . Schema::table( 'invoices' ) . ' WHERE order_id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$events   = $wpdb->get_results( $wpdb->prepare( 'SELECT event_type, status, note, received_at FROM ' . Schema::table( 'payment_events' ) . ' WHERE order_id = %d ORDER BY id ASC', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$snap     = json_decode( (string) $o['tax_snapshot'], true ) ?: array();
		self::head( sprintf( /* translators: %s: number. */ __( 'Order %s', 'esp-course-platform' ), $o['number'] ), ' <a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=espcp-orders' ) ) . '">' . esc_html__( 'All orders', 'esp-course-platform' ) . '</a>' );
		echo '<div class="espcp-cols"><div class="espcp-col">';
		echo '<table class="widefat striped"><tbody>';
		$rows = array(
			__( 'Status', 'esp-course-platform' )         => Menu::order_status( $o['status'] ) . ( $o['flags'] ? ' <span class="espcp-flag">' . esc_html( $o['flags'] ) . '</span>' : '' ),
			__( 'Customer', 'esp-course-platform' )       => Menu::user( (int) $o['user_id'] ),
			__( 'Created', 'esp-course-platform' )        => Menu::date( $o['created_at'] ),
			__( 'Paid', 'esp-course-platform' )           => Menu::date( $o['paid_at'] ),
			__( 'PayPal order', 'esp-course-platform' )   => esc_html( (string) $o['paypal_order_id'] ) . ' (' . esc_html( $o['paypal_env'] ) . ')',
			__( 'Prices', 'esp-course-platform' )         => $o['prices_include_tax'] ? esc_html__( 'Tax inclusive', 'esp-course-platform' ) : esc_html__( 'Tax exclusive', 'esp-course-platform' ),
			__( 'Subtotal', 'esp-course-platform' )       => Menu::money( (int) $o['subtotal_minor'], $o['currency'] ),
			__( 'Tax', 'esp-course-platform' )            => Menu::money( (int) $o['tax_minor'], $o['currency'] ),
			__( 'Total', 'esp-course-platform' )          => '<strong>' . Menu::money( (int) $o['total_minor'], $o['currency'] ) . '</strong>',
			__( 'Refunded', 'esp-course-platform' )       => Menu::money( (int) $o['refunded_minor'], $o['currency'] ),
		);
		foreach ( $rows as $k => $v ) {
			echo '<tr><th scope="row">' . esc_html( $k ) . '</th><td>' . $v . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Items', 'esp-course-platform' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Package', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Access', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Unit price', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Taxable', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Tax', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Total', 'esp-course-platform' ) . '</th></tr></thead><tbody>';
		foreach ( $items as $it ) {
			echo '<tr><td>' . esc_html( $it['title'] ) . '</td><td>' . esc_html( Dates::label( (int) $it['duration_value'], $it['duration_unit'] ) ) . '</td><td>' . Menu::money( (int) $it['unit_price_minor'], $o['currency'] ) . '</td><td>' . Menu::money( (int) $it['taxable_minor'], $o['currency'] ) . '</td><td>' . Menu::money( (int) $it['tax_minor'], $o['currency'] ) . '</td><td>' . Menu::money( (int) $it['total_minor'], $o['currency'] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'Tax breakdown (snapshot)', 'esp-course-platform' ) . '</h2>';
		if ( ! $taxes ) {
			echo '<p>' . esc_html__( 'No tax applied.', 'esp-course-platform' ) . '</p>';
		}
		foreach ( $taxes as $t ) {
			echo '<p>' . esc_html( $t['label'] . ' ' . Tax::rate_label( (int) $t['rate_ppm'] ) . ' ' . $t['jurisdiction'] ) . ': ' . Menu::money( (int) $t['tax_minor'], $o['currency'] ) . ' ' . esc_html__( 'on', 'esp-course-platform' ) . ' ' . Menu::money( (int) $t['taxable_minor'], $o['currency'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		foreach ( (array) ( $snap['notes'] ?? array() ) as $n ) {
			echo '<p class="description">' . esc_html( $n ) . '</p>';
		}

		echo '<h2>' . esc_html__( 'Payments', 'esp-course-platform' ) . '</h2>';
		foreach ( $payments as $p ) {
			echo '<p>' . esc_html( $p['capture_id'] . ' · ' . $p['status'] ) . ' · ' . Menu::money( (int) $p['amount_minor'], $p['currency'] ) . ' · ' . Menu::date( $p['created_at'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! $payments ) {
			echo '<p>' . esc_html__( 'No captured payment.', 'esp-course-platform' ) . '</p>';
		}
		echo '<h2>' . esc_html__( 'Webhook events', 'esp-course-platform' ) . '</h2>';
		foreach ( $events as $ev ) {
			echo '<p><code>' . esc_html( $ev['event_type'] ) . '</code> ' . esc_html( $ev['status'] . ' ' . $ev['note'] ) . ' · ' . Menu::date( $ev['received_at'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( ! $events ) {
			echo '<p>' . esc_html__( 'None received.', 'esp-course-platform' ) . '</p>';
		}
		echo '</div><div class="espcp-col espcp-col--side">';

		echo '<div class="postbox"><div class="inside"><h3>' . esc_html__( 'Billing', 'esp-course-platform' ) . '</h3><p>';
		foreach ( array( 'name', 'company', 'email', 'address1', 'address2', 'postcode', 'city', 'region', 'country', 'tax_id' ) as $f ) {
			if ( ! empty( $b[ $f ] ) ) {
				echo esc_html( $b[ $f ] ) . '<br>';
			}
		}
		echo '</p></div></div>';

		echo '<div class="postbox"><div class="inside"><h3>' . esc_html__( 'Invoice', 'esp-course-platform' ) . '</h3>';
		if ( $invoice ) {
			echo '<p><strong>' . esc_html( $invoice['number'] ) . '</strong> · ' . Menu::pill( $invoice['pdf_status'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_download&type=invoice&id=' . (int) $invoice['id'] ), 'espcp_download' ) ) . '">' . esc_html__( 'Download PDF', 'esp-course-platform' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_resend_invoice&id=' . (int) $invoice['id'] ), 'espcp_resend_invoice' ) ) . '">' . esc_html__( 'Resend email', 'esp-course-platform' ) . '</a></p>';
		} else {
			echo '<p>' . esc_html__( 'Issued automatically after a verified payment.', 'esp-course-platform' ) . '</p>';
		}
		echo '</div></div>';

		echo '<div class="postbox"><div class="inside"><h3>' . esc_html__( 'Access', 'esp-course-platform' ) . '</h3>';
		echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=espcp-access&order_id=' . $id ) ) . '">' . esc_html__( 'View entitlements from this order', 'esp-course-platform' ) . '</a></p></div></div>';

		if ( current_user_can( 'cp_manage_finance' ) && in_array( $o['status'], array( 'paid', 'partially_refunded' ), true ) ) {
			$remaining = (int) $o['total_minor'] - (int) $o['refunded_minor'];
			echo '<div class="postbox"><div class="inside"><h3>' . esc_html__( 'Refund through PayPal', 'esp-course-platform' ) . '</h3>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="espcp-confirm" data-confirm="' . esc_attr__( 'Send this refund to PayPal now? This cannot be undone.', 'esp-course-platform' ) . '">';
			wp_nonce_field( 'espcp_refund' );
			echo '<input type="hidden" name="action" value="espcp_refund"><input type="hidden" name="order_id" value="' . (int) $id . '">';
			echo '<p><label for="espcp-ramount">' . esc_html__( 'Amount', 'esp-course-platform' ) . ' (' . esc_html( $o['currency'] ) . ')</label><br><input id="espcp-ramount" name="amount" type="text" inputmode="decimal" placeholder="' . esc_attr( \ESP\CoursePlatform\Support\Money::to_decimal( $remaining, $o['currency'] ) ) . '" class="regular-text"><br><span class="description">' . esc_html__( 'Leave empty for a full refund of the remaining amount.', 'esp-course-platform' ) . '</span></p>';
			echo '<p><label for="espcp-rreason">' . esc_html__( 'Reason', 'esp-course-platform' ) . '</label><br><input id="espcp-rreason" name="reason" type="text" class="regular-text" required></p>';
			echo '<p class="description">' . esc_html( 'revoke' === \ESP\CoursePlatform\Support\Settings::get( 'paypal.partial_refund_policy' ) ? __( 'Policy: any refund revokes this order’s access.', 'esp-course-platform' ) : __( 'Policy: a full refund revokes this order’s access; a partial refund keeps it.', 'esp-course-platform' ) ) . '</p>';
			submit_button( __( 'Refund', 'esp-course-platform' ), 'delete', 'submit', false );
			echo '</form></div></div>';
		}
		if ( $refunds ) {
			echo '<div class="postbox"><div class="inside"><h3>' . esc_html__( 'Refunds', 'esp-course-platform' ) . '</h3>';
			foreach ( $refunds as $r ) {
				echo '<p>' . esc_html( $r['provider_refund_id'] . ' · ' . $r['kind'] ) . ' · ' . Menu::money( (int) $r['amount_minor'], $r['currency'] ) . '<br><span class="description">' . esc_html( $r['reason'] ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</div></div>';
		}
		if ( current_user_can( 'cp_manage_finance' ) && in_array( $o['status'], array( 'awaiting_payment', 'payment_pending', 'capture_uncertain' ), true ) ) {
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_reconcile&order_id=' . $id ), 'espcp_reconcile' ) ) . '">' . esc_html__( 'Check payment with PayPal now', 'esp-course-platform' ) . '</a></p>';
		}
		echo '</div></div></div>';
	}

	public static function payments(): void {
		self::guard( 'cp_view_finance' );
		self::list_screen( 'espcp-payments', __( 'Payments', 'esp-course-platform' ), __( 'Only captures verified with PayPal are recorded here.', 'esp-course-platform' ) );
	}

	public static function invoices(): void {
		self::guard( 'cp_view_finance' );
		$credit = isset( $_GET['type'] ) && 'credit' === $_GET['type']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$links  = '<ul class="subsubsub"><li><a href="' . esc_url( admin_url( 'admin.php?page=espcp-invoices' ) ) . '"' . ( $credit ? '' : ' class="current"' ) . '>' . esc_html__( 'Invoices', 'esp-course-platform' ) . '</a> |</li><li><a href="' . esc_url( admin_url( 'admin.php?page=espcp-invoices&type=credit' ) ) . '"' . ( $credit ? ' class="current"' : '' ) . '>' . esc_html__( 'Credit notes', 'esp-course-platform' ) . '</a></li></ul><br class="clear">';
		self::list_screen( 'espcp-invoices', $credit ? __( 'Credit notes', 'esp-course-platform' ) : __( 'Invoices', 'esp-course-platform' ), $links . esc_html__( 'Finalised documents are never edited. Regenerating a PDF rebuilds it from the stored snapshot with the same number.', 'esp-course-platform' ) );
	}

	public static function refunds(): void {
		self::guard( 'cp_view_finance' );
		self::list_screen( 'espcp-refunds', __( 'Refunds and reversals', 'esp-course-platform' ), __( 'Issue refunds from an order’s page. PayPal-initiated refunds and reversals arrive by webhook.', 'esp-course-platform' ) );
	}

	public static function sessions(): void {
		self::guard( 'cp_manage_customers' );
		$link = '<a href="' . esc_url( add_query_arg( array( 'page' => 'espcp-sessions', 'suspicious' => 1 ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Show accounts used from 3+ networks in 24 hours', 'esp-course-platform' ) . '</a>';
		self::list_screen( 'espcp-sessions', __( 'Playback sessions', 'esp-course-platform' ), $link );
	}

	public static function audit(): void {
		self::guard( 'cp_manage_settings' );
		self::list_screen( 'espcp-audit', __( 'Audit logs', 'esp-course-platform' ), __( 'Sensitive actions. Secrets and tokens are never recorded.', 'esp-course-platform' ) );
	}

	private static function guard( string $cap ): void {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
	}
}
