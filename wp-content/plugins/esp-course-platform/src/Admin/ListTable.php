<?php
/**
 * Generic, config-driven WP_List_Table over a plugin table.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Support\Schema;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Config keys:
 *   table    string   plugin table name (without prefix)
 *   columns  array    key => label
 *   render   callable (array $row, string $col): string (escaped HTML)
 *   search   string[] searchable columns (LIKE)
 *   filters  array    request key => [column, options[value=>label]]
 *   where    array    extra [sql, args...] fragments
 *   sortable string[] sortable columns
 *   default_order string
 *   bulk     array    action => label (handled by caller)
 */
final class ListTable extends \WP_List_Table {

	/** @var array<string,mixed> */
	private array $cfg;

	/**
	 * @param array<string,mixed> $cfg Config.
	 */
	public function __construct( array $cfg ) {
		$this->cfg = $cfg + array( 'search' => array(), 'filters' => array(), 'where' => array(), 'sortable' => array( 'id' ), 'default_order' => 'id DESC', 'bulk' => array(), 'per_page' => 25 );
		parent::__construct( array( 'singular' => 'item', 'plural' => 'items', 'ajax' => false ) );
	}

	public function get_columns() {
		$cols = $this->cfg['columns'];
		if ( $this->cfg['bulk'] ) {
			$cols = array( 'cb' => '<input type="checkbox">' ) + $cols;
		}
		return $cols;
	}

	protected function get_sortable_columns() {
		$out = array();
		foreach ( $this->cfg['sortable'] as $c ) {
			$out[ $c ] = array( $c, false );
		}
		return $out;
	}

	protected function get_bulk_actions() {
		return $this->cfg['bulk'];
	}

	protected function column_cb( $item ) {
		return '<input type="checkbox" name="ids[]" value="' . (int) $item['id'] . '">';
	}

	protected function column_default( $item, $col ) {
		return call_user_func( $this->cfg['render'], $item, $col );
	}

	/**
	 * WHERE clause and args from search + filters + fixed conditions.
	 *
	 * @return array{0:string,1:array<int,mixed>}
	 */
	public function where(): array {
		global $wpdb;
		$parts = array( '1=1' );
		$args  = array();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only list filters.
		$s = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		if ( '' !== $s && $this->cfg['search'] ) {
			$like = '%' . $wpdb->esc_like( $s ) . '%';
			$or   = array();
			foreach ( $this->cfg['search'] as $col ) {
				$or[]   = $col . ' LIKE %s';
				$args[] = $like;
			}
			$parts[] = '(' . implode( ' OR ', $or ) . ')';
		}
		foreach ( $this->cfg['filters'] as $key => $f ) {
			$v = isset( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
			if ( '' !== $v && isset( $f[1][ $v ] ) ) {
				$parts[] = $f[0] . ' = %s';
				$args[]  = $v;
			}
		}
		$from = isset( $_REQUEST['from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['from'] ) ) : '';
		$to   = isset( $_REQUEST['to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to'] ) ) : '';
		// phpcs:enable
		if ( ! empty( $this->cfg['date_col'] ) ) {
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
				$parts[] = $this->cfg['date_col'] . ' >= %s';
				$args[]  = $from . ' 00:00:00';
			}
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
				$parts[] = $this->cfg['date_col'] . ' <= %s';
				$args[]  = $to . ' 23:59:59';
			}
		}
		foreach ( $this->cfg['where'] as $w ) {
			$parts[] = array_shift( $w );
			$args    = array_merge( $args, $w );
		}
		return array( implode( ' AND ', $parts ), $args );
	}

	public function prepare_items() {
		global $wpdb;
		$t                    = Schema::table( $this->cfg['table'] );
		$per                  = (int) $this->cfg['per_page'];
		$page                 = $this->get_pagenum();
		list( $where, $args ) = $this->where();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( wp_unslash( $_REQUEST['orderby'] ) ) : '';
		$order   = isset( $_REQUEST['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_REQUEST['order'] ) ) ) ? 'ASC' : 'DESC';
		// phpcs:enable
		$sort  = in_array( $orderby, $this->cfg['sortable'], true ) ? $orderby . ' ' . $order : $this->cfg['default_order'];
		$count = $args ? $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE {$where}", $args ) : "SELECT COUNT(*) FROM {$t} WHERE {$where}"; // phpcs:ignore WordPress.DB.PreparedSQL
		$total = (int) $wpdb->get_var( $count ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$sql   = "SELECT * FROM {$t} WHERE {$where} ORDER BY {$sort} LIMIT %d OFFSET %d";
		$this->items = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( $per, ( $page - 1 ) * $per ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->set_pagination_args( array( 'total_items' => $total, 'per_page' => $per ) );
	}

	/**
	 * All rows matching current filters (CSV export).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function all_rows( int $max = 50000 ): array {
		global $wpdb;
		$t                    = Schema::table( $this->cfg['table'] );
		list( $where, $args ) = $this->where();
		$sql                  = "SELECT * FROM {$t} WHERE {$where} ORDER BY {$this->cfg['default_order']} LIMIT %d";
		return $wpdb->get_results( $wpdb->prepare( $sql, array_merge( $args, array( $max ) ) ), ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		echo '<div class="alignleft actions">';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		foreach ( $this->cfg['filters'] as $key => $f ) {
			$cur = isset( $_REQUEST[ $key ] ) ? sanitize_text_field( wp_unslash( $_REQUEST[ $key ] ) ) : '';
			echo '<label class="screen-reader-text" for="espcp-f-' . esc_attr( $key ) . '">' . esc_html( $f[2] ?? $key ) . '</label>';
			echo '<select name="' . esc_attr( $key ) . '" id="espcp-f-' . esc_attr( $key ) . '"><option value="">' . esc_html( $f[2] ?? __( 'All', 'esp-course-platform' ) ) . '</option>';
			foreach ( $f[1] as $v => $label ) {
				echo '<option value="' . esc_attr( $v ) . '"' . selected( $cur, (string) $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		}
		if ( ! empty( $this->cfg['date_col'] ) ) {
			$from = isset( $_REQUEST['from'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['from'] ) ) : '';
			$to   = isset( $_REQUEST['to'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['to'] ) ) : '';
			echo '<label class="screen-reader-text" for="espcp-from">' . esc_html__( 'From', 'esp-course-platform' ) . '</label><input type="date" id="espcp-from" name="from" value="' . esc_attr( $from ) . '">';
			echo '<label class="screen-reader-text" for="espcp-to">' . esc_html__( 'To', 'esp-course-platform' ) . '</label><input type="date" id="espcp-to" name="to" value="' . esc_attr( $to ) . '">';
		}
		// phpcs:enable
		submit_button( __( 'Filter', 'esp-course-platform' ), '', 'filter_action', false );
		if ( ! empty( $this->cfg['export'] ) ) {
			echo ' <button type="submit" class="button" name="espcp_export" value="1">' . esc_html__( 'Export CSV', 'esp-course-platform' ) . '</button>';
		}
		echo '</div>';
	}
}
