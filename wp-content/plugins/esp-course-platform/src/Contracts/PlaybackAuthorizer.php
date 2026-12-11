<?php
/**
 * Phase 2 extension point. Not wired to a paid provider in Phase 1.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Issues short-lived playback credentials (signed cookie for NGINX now; CDN signed URLs or DRM licences in Phase 2).
 */
interface PlaybackAuthorizer {
	public function issue( array $claims ): string;
	public function verify( string $token, ?int $now = null ): ?array;
	public function media_base_url(): string;
}
