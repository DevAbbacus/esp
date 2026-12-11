<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Transactional email transport (wp_mail now; an email API in Phase 2).
 */
interface Mailer {
	public function send( string $to, string $subject, string $html, array $attachments = array() ): bool;
}
