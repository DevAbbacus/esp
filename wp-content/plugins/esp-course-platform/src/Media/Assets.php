<?php
/**
 * Video asset records (cp_video_assets) and their private files.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * A video (post) may have several assets over time (replacements); exactly one is current.
 */
final class Assets {

	/** Allowed source container MIME types (finfo). */
	public const MIMES = array(
		'mp4'  => array( 'video/mp4', 'application/mp4' ),
		'm4v'  => array( 'video/mp4', 'video/x-m4v' ),
		'mov'  => array( 'video/quicktime' ),
		'webm' => array( 'video/webm' ),
		'mkv'  => array( 'video/x-matroska', 'video/webm', 'application/octet-stream' ),
	);

	/**
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		return Db::row( 'video_assets', $id );
	}

	/**
	 * Current ready asset of a video, if any.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function by_uuid( string $uuid ): ?array {
		global $wpdb;
		$t = Schema::table( 'video_assets' );
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE uuid = %s", $uuid ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $r ?: null;
	}

	public static function current( int $video_id ): ?array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Translations share the English video's file.
		global $wpdb;
		$t = Schema::table( 'video_assets' );
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE video_id = %d AND is_current = 1 AND status = 'ready' ORDER BY id DESC LIMIT 1", $video_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $r ?: null;
	}

	/**
	 * Newest asset regardless of status (for admin status display).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function latest( int $video_id ): ?array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Translations share the English video's file.
		global $wpdb;
		$t = Schema::table( 'video_assets' );
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE video_id = %d AND status <> 'deleted' ORDER BY id DESC LIMIT 1", $video_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $r ?: null;
	}

	/**
	 * Validate an uploaded source file: extension, finfo MIME and size.
	 *
	 * @return string|null Error message or null when valid.
	 */
	public static function validate_source( string $path, string $original_name, int $max_bytes ): ?string {
		$ext = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
		if ( ! isset( self::MIMES[ $ext ] ) || ! in_array( $ext, self::allowed_extensions(), true ) ) {
			return __( 'This file type is not allowed.', 'esp-course-platform' );
		}
		$basic = BasicHosting::validate_ext( $ext );
		if ( $basic ) {
			return $basic;
		}
		if ( ! is_file( $path ) ) {
			return __( 'Upload not found.', 'esp-course-platform' );
		}
		$size = filesize( $path );
		if ( $size <= 0 || $size > $max_bytes ) {
			return __( 'The file is empty or larger than the allowed size.', 'esp-course-platform' );
		}
		$mime = self::sniff( $path );
		if ( ! in_array( $mime, self::MIMES[ $ext ], true ) ) {
			/* translators: %s: detected MIME type. */
			return sprintf( __( 'The file content does not look like a supported video (%s).', 'esp-course-platform' ), $mime );
		}
		return null;
	}

	public static function sniff( string $path ): string {
		if ( function_exists( 'finfo_open' ) ) {
			$fi   = finfo_open( FILEINFO_MIME_TYPE );
			$mime = (string) finfo_file( $fi, $path );
			finfo_close( $fi );
			return $mime;
		}
		return 'application/octet-stream';
	}

	/** @return string[] */
	public static function allowed_extensions(): array {
		$list = array_map( 'trim', explode( ',', strtolower( (string) \ESP\CoursePlatform\Support\Settings::get( 'storage.allowed_types' ) ) ) );
		$list = array_values( array_intersect( $list, array_keys( self::MIMES ) ) );
		// Basic hosting plays the original file: only browser-playable formats.
		return BasicHosting::enabled() ? array_values( array_intersect( $list, array_keys( BasicHosting::PLAYABLE ) ) ) : $list;
	}

	/**
	 * Move a validated upload into private sources/ under a generated name and queue processing.
	 */
	public static function create_from_upload( int $video_id, string $tmp_path, string $original_name, int $duration_s = 0 ): int {
		$uuid = Db::uuid();
		$ext  = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
		$name = $uuid . '.' . $ext;
		$dest = Storage::path( 'sources/' . $name );
		if ( ! @rename( $tmp_path, $dest ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			throw new \RuntimeException( 'Could not move the upload into private storage.' );
		}
		@chmod( $dest, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$id = Db::insert(
			'video_assets',
			array(
				'video_id'          => $video_id,
				'uuid'              => $uuid,
				'status'            => 'queued',
				'source_name'       => $name,
				'source_size'       => (int) filesize( $dest ),
				'source_mime'       => self::sniff( $dest ),
				'original_filename' => sanitize_file_name( $original_name ),
				'is_current'        => 0,
				'created_at'        => Db::now(),
				'updated_at'        => Db::now(),
			)
		);
		if ( BasicHosting::enabled() ) {
			BasicHosting::make_ready( $id, $duration_s ); // No FFmpeg: the original file plays as uploaded.
		} else {
			Jobs::push( 'transcode', $id, array(), 0, 3 );
		}
		Audit::log( 'video_source_uploaded', 'video', $video_id, array( 'asset' => $id, 'size' => (int) filesize( $dest ) ) );
		return $id;
	}

	/**
	 * Mark an asset ready and make it the current one (atomic switch).
	 *
	 * @param array<string,mixed> $data Metadata.
	 */
	public static function mark_ready( int $asset_id, array $data ): void {
		global $wpdb;
		$asset = self::get( $asset_id );
		if ( ! $asset ) {
			return;
		}
		$t = Schema::table( 'video_assets' );
		Db::transaction(
			static function () use ( $wpdb, $t, $asset, $asset_id, $data ) {
				$old = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE video_id = %d AND is_current = 1 AND id <> %d", $asset['video_id'], $asset_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET is_current = 0, status = 'superseded', updated_at = %s WHERE video_id = %d AND is_current = 1 AND id <> %d", Db::now(), $asset['video_id'], $asset_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				Db::update(
					'video_assets',
					array_merge(
						$data,
						array(
							'status'     => 'ready',
							'is_current' => 1,
							'error'      => null,
							'ready_at'   => Db::now(),
							'updated_at' => Db::now(),
						)
					),
					array( 'id' => $asset_id )
				);
				foreach ( $old as $old_id ) {
					// Keep superseded files for a day so in-flight playback finishes.
					Jobs::push( 'asset_cleanup', (int) $old_id, array(), DAY_IN_SECONDS, 3 );
				}
			}
		);
		update_post_meta( (int) $asset['video_id'], '_cp_duration_s', (int) round( ( (int) $data['duration_ms'] ) / 1000 ) );
	}

	public static function mark_status( int $asset_id, string $status, ?string $error = null ): void {
		Db::update( 'video_assets', array( 'status' => $status, 'error' => $error, 'updated_at' => Db::now() ), array( 'id' => $asset_id ) );
	}

	/**
	 * Delete an asset's files (source, HLS, key, thumbs) and mark the row deleted.
	 */
	public static function purge( int $asset_id ): void {
		$a = self::get( $asset_id );
		if ( ! $a || ! empty( $a['is_current'] ) ) {
			return;
		}
		Storage::delete_tree( 'hls/' . $a['uuid'] );
		Storage::delete_tree( 'thumbs/' . $a['uuid'] );
		Storage::delete_tree( 'keys/' . $a['uuid'] . '.key' );
		if ( $a['source_name'] ) {
			Storage::delete_tree( 'sources/' . $a['source_name'] );
		}
		self::mark_status( $asset_id, 'deleted' );
	}

	/**
	 * Package ids a video is assigned to.
	 *
	 * @return int[]
	 */
	public static function package_ids( int $video_id ): array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Translations share the English video's file.
		global $wpdb;
		$t = Schema::table( 'package_videos' );
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT package_id FROM {$t} WHERE video_id = %d", $video_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/** Duration in seconds stored on the video. */
	public static function duration( int $video_id ): int {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Translations share the English video's file.
		return (int) get_post_meta( $video_id, '_cp_duration_s', true );
	}

	/**
	 * Captions registered for a video.
	 *
	 * @return array<int,array{lang:string,label:string}>
	 */
	public static function captions( int $video_id ): array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Translations share the English video's file.
		$c = get_post_meta( $video_id, '_cp_captions', true );
		return is_array( $c ) ? array_values( $c ) : array();
	}

	/**
	 * Copy canonical captions (captions/<video>/) into an asset's HLS directory.
	 */
	public static function sync_captions( int $video_id, string $asset_uuid ): void {
		$src = Storage::path( 'captions/' . $video_id );
		$dst = Storage::path( 'hls/' . $asset_uuid . '/captions' );
		if ( ! is_dir( $src ) || ( ! is_dir( Storage::path( 'hls/' . $asset_uuid ) ) && ! BasicHosting::is_direct( self::by_uuid( $asset_uuid ) ) ) ) {
			return;
		}
		wp_mkdir_p( $dst );
		foreach ( (array) glob( $src . '/*.vtt' ) as $file ) {
			copy( $file, $dst . '/' . basename( $file ) );
		}
	}
}
