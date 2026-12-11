<?php
/**
 * Video library services: job handlers, thumbnails, captions, deletion safety.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Jobs;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Glue between the queue, the transcoder and WordPress.
 */
final class Library {

	public static function init(): void {
		Jobs::register( 'transcode', array( self::class, 'handle_transcode' ) );
		Jobs::register( 'asset_cleanup', static fn( array $job ) => Assets::purge( (int) $job['object_id'] ) );
		add_action( 'espcp_job_failed', array( self::class, 'on_job_failed' ), 10, 3 );
		add_action( 'before_delete_post', array( self::class, 'before_delete' ), 10, 2 );
		add_action( 'wp_trash_post', array( self::class, 'on_trash' ) );
	}

	/**
	 * @param array<string,mixed> $job Job row.
	 * @throws \RuntimeException On failure (the queue retries).
	 */
	public static function handle_transcode( array $job ): void {
		$asset = Assets::get( (int) $job['object_id'] );
		if ( ! $asset || in_array( $asset['status'], array( 'ready', 'deleted', 'superseded' ), true ) ) {
			return;
		}
		Assets::mark_status( (int) $asset['id'], 'processing' );
		$meta = Transcoder::process( $asset );
		Assets::mark_ready( (int) $asset['id'], $meta );
		$thumbs = json_decode( (string) $meta['thumbnails'], true ) ?: array();
		if ( $thumbs && ! has_post_thumbnail( (int) $asset['video_id'] ) ) {
			self::use_thumbnail( (int) $asset['video_id'], (int) floor( count( $thumbs ) / 2 ) );
		}
		Audit::log( 'video_ready', 'video', (int) $asset['video_id'], array( 'asset' => (int) $asset['id'] ), 0 );
	}

	/**
	 * @param array<string,mixed> $job Job.
	 */
	public static function on_job_failed( array $job, \Throwable $e, bool $final ): void {
		if ( 'transcode' !== $job['type'] ) {
			return;
		}
		Assets::mark_status( (int) $job['object_id'], $final ? 'failed' : 'queued', substr( $e->getMessage(), 0, 2000 ) );
	}

	/**
	 * Copy a private thumbnail candidate into the Media Library and set it as featured image.
	 */
	public static function use_thumbnail( int $video_id, int $index ): int {
		$asset = Assets::latest( $video_id );
		if ( ! $asset || 'ready' !== $asset['status'] ) {
			throw new \RuntimeException( 'Video is not ready.' );
		}
		$thumbs = json_decode( (string) $asset['thumbnails'], true ) ?: array();
		if ( ! isset( $thumbs[ $index ] ) ) {
			throw new \RuntimeException( 'Unknown thumbnail.' );
		}
		$file = Storage::path( 'thumbs/' . $asset['uuid'] . '/' . basename( (string) $thumbs[ $index ] ) );
		$bits = wp_upload_bits( 'video-' . $video_id . '-thumb-' . ( $index + 1 ) . '.jpg', null, (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! empty( $bits['error'] ) ) {
			throw new \RuntimeException( (string) $bits['error'] );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => get_the_title( $video_id ),
				'post_status'    => 'inherit',
			),
			$bits['file'],
			$video_id
		);
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $bits['file'] ) );
		update_post_meta( $att, '_cp_thumb_source', $video_id );
		set_post_thumbnail( $video_id, $att );
		return (int) $att;
	}

	/**
	 * Store a WebVTT caption file privately.
	 */
	public static function add_caption( int $video_id, string $tmp_file, string $lang, string $label ): void {
		$lang = strtolower( (string) preg_replace( '/[^a-zA-Z0-9-]/', '', $lang ) );
		if ( ! preg_match( '/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', $lang ) ) {
			throw new \InvalidArgumentException( __( 'Use a language code such as en or it.', 'esp-course-platform' ) );
		}
		$head = (string) file_get_contents( $tmp_file, false, null, 0, 16 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! str_starts_with( ltrim( $head, "\xEF\xBB\xBF" ), 'WEBVTT' ) || filesize( $tmp_file ) > 2 * MB_IN_BYTES ) {
			throw new \InvalidArgumentException( __( 'Captions must be a WebVTT (.vtt) file under 2 MB.', 'esp-course-platform' ) );
		}
		$dir = Storage::path( 'captions/' . $video_id );
		wp_mkdir_p( $dir );
		copy( $tmp_file, $dir . '/' . $lang . '.vtt' );
		$caps = array_filter( Assets::captions( $video_id ), static fn( $c ) => $c['lang'] !== $lang );
		$caps[] = array( 'lang' => $lang, 'label' => sanitize_text_field( $label ?: strtoupper( $lang ) ) );
		update_post_meta( $video_id, '_cp_captions', array_values( $caps ) );
		$current = Assets::current( $video_id );
		if ( $current ) {
			Assets::sync_captions( $video_id, (string) $current['uuid'] );
		}
		Audit::log( 'caption_added', 'video', $video_id, array( 'lang' => $lang ) );
	}

	public static function remove_caption( int $video_id, string $lang ): void {
		$lang = strtolower( (string) preg_replace( '/[^a-zA-Z0-9-]/', '', $lang ) );
		$caps = array_filter( Assets::captions( $video_id ), static fn( $c ) => $c['lang'] !== $lang );
		update_post_meta( $video_id, '_cp_captions', array_values( $caps ) );
		Storage::delete_tree( 'captions/' . $video_id . '/' . $lang . '.vtt' );
		$current = Assets::current( $video_id );
		if ( $current ) {
			Storage::delete_tree( 'hls/' . $current['uuid'] . '/captions/' . $lang . '.vtt' );
		}
		Audit::log( 'caption_removed', 'video', $video_id, array( 'lang' => $lang ) );
	}

	public static function on_trash( int $post_id ): void {
		if ( 'cp_video' === get_post_type( $post_id ) ) {
			Audit::log( 'video_trashed', 'video', $post_id, array( 'packages' => Assets::package_ids( $post_id ) ) );
		}
	}

	/**
	 * Permanent delete: remove mappings and private files. Orders/entitlements are untouched.
	 */
	public static function before_delete( int $post_id, $post ): void {
		global $wpdb;
		if ( $post && 'cp_package' === $post->post_type ) {
			$wpdb->delete( Schema::table( 'package_videos' ), array( 'package_id' => $post_id ) );
			return;
		}
		if ( ! $post || 'cp_video' !== $post->post_type ) {
			return;
		}
		$wpdb->delete( Schema::table( 'package_videos' ), array( 'video_id' => $post_id ) );
		$t   = Schema::table( 'video_assets' );
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE video_id = %d", $post_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $ids as $id ) {
			$wpdb->update( $t, array( 'is_current' => 0 ), array( 'id' => $id ) );
			Assets::purge( (int) $id );
		}
		Storage::delete_tree( 'captions/' . $post_id );
		Audit::log( 'video_deleted', 'video', $post_id, array( 'assets' => count( $ids ) ) );
	}
}
