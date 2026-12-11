<?php
/**
 * Resumable chunked uploads into private storage (admin only).
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Protocol (REST, course-platform/v1/admin/uploads):
 *   POST   /admin/uploads                 {filename,size}        → {id, chunk_size, received}
 *   GET    /admin/uploads/{id}                                   → {received}  (resume)
 *   PUT    /admin/uploads/{id}?offset=N   raw chunk body         → {received}
 *   POST   /admin/uploads/{id}/complete   {video_id?,title?}     → {video_id, asset_id, edit_url}
 */
final class Uploads {

	public const CHUNK = 4 * 1024 * 1024; // Fits default post_max_size (8M).

	/**
	 * @return array<string,mixed>
	 */
	public static function start( string $filename, int $size, int $user_id ): array {
		$filename = sanitize_file_name( $filename );
		$ext      = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		$max      = (int) Settings::get( 'storage.max_upload_mb', 4096 ) * MB_IN_BYTES;
		if ( ! in_array( $ext, Assets::allowed_extensions(), true ) ) {
			throw new \InvalidArgumentException( __( 'This file type is not allowed.', 'esp-course-platform' ) );
		}
		if ( $size <= 0 || $size > $max ) {
			throw new \InvalidArgumentException( __( 'The file is larger than the allowed upload size.', 'esp-course-platform' ) );
		}
		$id   = Db::uuid();
		$meta = array(
			'user'     => $user_id,
			'filename' => $filename,
			'size'     => $size,
			'created'  => time(),
		);
		set_transient( 'espcp_up_' . $id, $meta, DAY_IN_SECONDS );
		touch( self::file( $id ) );
		return array( 'id' => $id, 'chunk_size' => self::CHUNK, 'received' => 0 );
	}

	/**
	 * @return array<string,mixed>
	 */
	public static function meta( string $id, int $user_id ): array {
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $id ) ) {
			throw new \InvalidArgumentException( 'Bad upload id.' );
		}
		$meta = get_transient( 'espcp_up_' . $id );
		if ( ! is_array( $meta ) || (int) $meta['user'] !== $user_id ) {
			throw new \DomainException( __( 'Upload session not found or expired.', 'esp-course-platform' ) );
		}
		clearstatcache( true, self::file( $id ) );
		$meta['received'] = is_file( self::file( $id ) ) ? (int) filesize( self::file( $id ) ) : 0;
		return $meta;
	}

	public static function append( string $id, int $user_id, int $offset, string $chunk ): int {
		$meta = self::meta( $id, $user_id );
		if ( $offset !== $meta['received'] ) {
			return $meta['received']; // Client resumes from the server's offset.
		}
		if ( strlen( $chunk ) > self::CHUNK || $meta['received'] + strlen( $chunk ) > $meta['size'] ) {
			throw new \InvalidArgumentException( 'Chunk too large.' );
		}
		$fh = fopen( self::file( $id ), 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( ! $fh || ! flock( $fh, LOCK_EX ) ) {
			throw new \RuntimeException( 'Could not write upload.' );
		}
		fwrite( $fh, $chunk ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fflush( $fh );
		flock( $fh, LOCK_UN );
		fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		clearstatcache( true, self::file( $id ) );
		return (int) filesize( self::file( $id ) );
	}

	/**
	 * Validate and hand the file to the library. Creates a draft video when none is given.
	 *
	 * @return array<string,mixed>
	 */
	public static function complete( string $id, int $user_id, int $video_id = 0, string $title = '', int $duration_s = 0 ): array {
		$meta = self::meta( $id, $user_id );
		if ( $meta['received'] !== (int) $meta['size'] ) {
			throw new \InvalidArgumentException( __( 'Upload is incomplete.', 'esp-course-platform' ) );
		}
		$max   = (int) Settings::get( 'storage.max_upload_mb', 4096 ) * MB_IN_BYTES;
		$error = Assets::validate_source( self::file( $id ), $meta['filename'], $max );
		if ( $error ) {
			wp_delete_file( self::file( $id ) );
			delete_transient( 'espcp_up_' . $id );
			throw new \InvalidArgumentException( $error );
		}
		if ( $video_id ) {
			if ( 'cp_video' !== get_post_type( $video_id ) ) {
				throw new \InvalidArgumentException( 'Unknown video.' );
			}
		} else {
			$video_id = (int) wp_insert_post(
				array(
					'post_type'   => 'cp_video',
					'post_status' => 'draft',
					'post_title'  => $title ?: ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $meta['filename'], PATHINFO_FILENAME ) ) ),
					'post_author' => $user_id,
				),
				true
			);
			if ( ! $video_id ) {
				throw new \RuntimeException( 'Could not create the video.' );
			}
		}
		$asset_id = Assets::create_from_upload( $video_id, self::file( $id ), $meta['filename'], $duration_s );
		delete_transient( 'espcp_up_' . $id );
		return array(
			'video_id' => $video_id,
			'asset_id' => $asset_id,
			'status'   => (string) ( Assets::get( $asset_id )['status'] ?? 'queued' ),
			'edit_url' => get_edit_post_link( $video_id, 'raw' ),
		);
	}

	private static function file( string $id ): string {
		return Storage::path( 'tmp/uploads/' . $id . '.part' );
	}

	/** Remove abandoned partial uploads older than a day (cron). */
	public static function cleanup(): void {
		foreach ( (array) glob( Storage::path( 'tmp/uploads' ) . '/*.part' ) as $f ) {
			if ( filemtime( $f ) < time() - DAY_IN_SECONDS ) {
				wp_delete_file( $f );
			}
		}
	}
}
