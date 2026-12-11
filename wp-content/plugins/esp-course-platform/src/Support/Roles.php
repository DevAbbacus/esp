<?php
/**
 * Roles and capabilities. Course and finance permissions are separate.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * cp_manage_courses   videos, categories, packages
 * cp_manage_customers customers and access grants/revocations
 * cp_view_finance     orders, payments, invoices, reports
 * cp_manage_finance   refunds, financial settings (tax, invoice, PayPal)
 * cp_manage_settings  streaming, email, general settings, audit logs
 */
final class Roles {

	public const CAPS = array( 'cp_manage_courses', 'cp_manage_customers', 'cp_view_finance', 'cp_manage_finance', 'cp_manage_settings' );

	public static function install(): void {
		add_role( 'cp_customer', __( 'Course Customer', 'esp-course-platform' ), array( 'read' => true ) );
		add_role(
			'cp_course_manager',
			__( 'Course Manager', 'esp-course-platform' ),
			array( 'read' => true, 'upload_files' => true, 'cp_manage_courses' => true, 'cp_manage_customers' => true )
		);
		add_role(
			'cp_finance_manager',
			__( 'Finance Manager', 'esp-course-platform' ),
			array( 'read' => true, 'cp_view_finance' => true, 'cp_manage_finance' => true )
		);
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::CAPS as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	/** Remove roles/caps (uninstall only). Users keep their accounts. */
	public static function uninstall(): void {
		foreach ( array( 'cp_course_manager', 'cp_finance_manager' ) as $role ) {
			remove_role( $role );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( self::CAPS as $cap ) {
				$admin->remove_cap( $cap );
			}
		}
	}
}
