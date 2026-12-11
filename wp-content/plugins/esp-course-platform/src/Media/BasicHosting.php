<?php
/**
 * "Basic hosting (no FFmpeg)": for servers without FFmpeg and without NGINX /
 * mod_xsendfile. Uploads are ready immediately and play as the original file,
 * which PHP sends after the same login, package and signed-cookie checks.
 *
 * Kept: accounts, entitlements, session limits, watermark, checkout, invoices.
 * Skipped: FFmpeg conversion, HLS encryption, quality levels, web-server delivery.
 *
 * Enable: Streaming & Security → Basic hosting, `wp course-platform basic-hosting on`,
 * or define( 'ESPCP_STREAM_BASIC_HOSTING', true ).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Helpers for original-file ("direct") assets.
 */
final class BasicHosting {

	/** Formats browsers play natively. MOV/MKV need FFmpeg. */
	public const PLAYABLE = array(
		'mp4'  => 'video/mp4',
		'm4v'  => 'video/mp4',
		'webm' => 'video/webm',
	);

	public static function enabled(): bool {
		return (bool) Settings::get( 'stream.basic_hosting' );
	}

	/** Renditions value stored on assets that play the original file. */
	public static function marker(): string {
		return (string) wp_json_encode( array( array( 'name' => 'Original file', 'direct' => true ) ) );
	}

	/**
	 * @param array<string,mixed>|null $asset Asset row.
	 */
	public static function is_direct( ?array $asset ): bool {
		if ( ! $asset ) {
			return false;
		}
		$r = json_decode( (string) ( $asset['renditions'] ?? '' ), true );
		return is_array( $r ) && ! empty( $r[0]['direct'] );
	}

	/** Extension of a direct asset's source file. */
	public static function ext( array $asset ): string {
		return strtolower( pathinfo( (string) $asset['source_name'], PATHINFO_EXTENSION ) );
	}

	/** Upload rule: only browser-playable formats in Basic hosting. */
	public static function validate_ext( string $ext ): ?string {
		if ( self::enabled() && ! isset( self::PLAYABLE[ $ext ] ) ) {
			return __( 'Basic hosting plays the original file, so upload MP4 (H.264) or WebM. MOV and MKV need FFmpeg: convert the file first (e.g. export as MP4).', 'esp-course-platform' );
		}
		return null;
	}

	/**
	 * Make a freshly uploaded asset playable straight away.
	 */
	public static function make_ready( int $asset_id, int $duration_s = 0 ): void {
		Assets::mark_ready(
			$asset_id,
			array(
				'duration_ms' => max( 0, $duration_s ) * 1000,
				'renditions'  => self::marker(),
				'thumbnails'  => '[]',
			)
		);
	}

	/**
	 * Duration learned from the player (Basic hosting has no ffprobe).
	 *
	 * @param array<string,mixed> $asset Asset row.
	 */
	public static function learn_duration( array $asset, int $duration_s ): void {
		if ( $duration_s <= 0 || $duration_s > 24 * HOUR_IN_SECONDS || ! self::is_direct( $asset ) || (int) $asset['duration_ms'] > 0 ) {
			return;
		}
		Db::update( 'video_assets', array( 'duration_ms' => $duration_s * 1000, 'updated_at' => Db::now() ), array( 'id' => (int) $asset['id'] ) );
		update_post_meta( (int) $asset['video_id'], '_cp_duration_s', $duration_s );
	}

	/**
	 * Queue FFmpeg conversion for every video still playing its original file
	 * (after the server gets FFmpeg). Customers keep the original until each is ready.
	 *
	 * @return int Number queued.
	 */
	public static function queue_conversion(): int {
		global $wpdb;
		$t      = Schema::table( 'video_assets' );
		$rows   = $wpdb->get_results( "SELECT * FROM {$t} WHERE is_current = 1 AND status = 'ready'", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$queued = 0;
		foreach ( (array) $rows as $a ) {
			if ( ! self::is_direct( $a ) ) {
				continue;
			}
			$pending = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE video_id = %d AND status IN ('queued','processing')", $a['video_id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $pending ) {
				continue;
			}
			$src = Storage::path( 'sources/' . $a['source_name'] );
			if ( ! is_file( $src ) ) {
				continue;
			}
			$uuid = Db::uuid();
			$name = $uuid . '.' . self::ext( $a );
			$dest = Storage::path( 'sources/' . $name );
			// Hard link when possible (no extra disk); the old asset is purged a day after the switch.
			if ( ! @link( $src, $dest ) && ! copy( $src, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				continue;
			}
			$id = Db::insert(
				'video_assets',
				array(
					'video_id'          => (int) $a['video_id'],
					'uuid'              => $uuid,
					'status'            => 'queued',
					'source_name'       => $name,
					'source_size'       => (int) $a['source_size'],
					'source_mime'       => (string) $a['source_mime'],
					'original_filename' => (string) $a['original_filename'],
					'is_current'        => 0,
					'created_at'        => Db::now(),
					'updated_at'        => Db::now(),
				)
			);
			Jobs::push( 'transcode', $id, array(), 0, 3 );
			++$queued;
		}
		return $queued;
	}
}
