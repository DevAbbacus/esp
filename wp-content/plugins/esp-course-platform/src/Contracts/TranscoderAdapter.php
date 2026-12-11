<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Converts a source upload into encrypted HLS (local FFmpeg now; a managed video service in Phase 2).
 */
interface TranscoderAdapter {
	/** @return array<string,mixed> duration_ms, width, height, renditions, thumbnails */
	public function process( array $asset ): array;
}
