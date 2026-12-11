<?php
/**
 * Audit log for sensitive actions. Never stores secrets or tokens.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Append-only audit trail.
 */
final class Audit {

	/**
	 * @param array<string,mixed> $details Context (scrubbed).
	 */
	public static function log( string $action, string $object_type = '', int $object_id = 0, array $details = array(), ?int $actor = null ): void {
		global $wpdb;
		$wpdb->insert(
			Schema::table( 'audit_logs' ),
			array(
				'actor_id'    => $actor ?? get_current_user_id(),
				'action'      => substr( sanitize_key( $action ), 0, 60 ),
				'object_type' => substr( sanitize_key( $object_type ), 0, 30 ),
				'object_id'   => $object_id,
				'details'     => $details ? wp_json_encode( self::scrub( $details ) ) : null,
				'created_at'  => Db::now(),
			)
		);
	}

	/**
	 * @param array<string,mixed> $data Data.
	 * @return array<string,mixed>
	 */
	public static function scrub( array $data ): array {
		foreach ( $data as $k => $v ) {
			if ( is_string( $k ) && preg_match( '/secret|token|password|authorization|cookie|key$/i', $k ) ) {
				$data[ $k ] = '[redacted]';
			} elseif ( is_array( $v ) ) {
				$data[ $k ] = self::scrub( $v );
			}
		}
		return $data;
	}
}
