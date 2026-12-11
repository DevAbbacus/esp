<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Where processed media and private files live (local disk now; object storage in Phase 2).
 */
interface StorageAdapter {
	public function path( string $relative ): string;
	public function exists( string $relative ): bool;
	public function delete_tree( string $relative ): void;
	public function size( string $relative ): int;
}
