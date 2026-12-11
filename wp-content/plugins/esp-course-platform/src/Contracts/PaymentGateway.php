<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Payment provider (PayPal Orders v2 now).
 */
interface PaymentGateway {
	public function create_order( array $payload, string $idempotency_key ): array;
	public function capture_order( string $provider_order_id, string $idempotency_key ): array;
	public function get_order( string $provider_order_id ): array;
	public function refund_capture( string $capture_id, array $payload, string $idempotency_key ): array;
	public function verify_webhook( array $headers, string $raw_body ): bool;
}
