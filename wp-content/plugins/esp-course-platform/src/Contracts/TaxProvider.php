<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Tax calculation (local rules now; a tax service in Phase 2).
 */
interface TaxProvider {
	/** @return array<string,mixed> net_minor, tax_minor, gross_minor, lines, notes */
	public function calculate( int $price_minor, string $currency, string $tax_class, array $billing ): array;
}
