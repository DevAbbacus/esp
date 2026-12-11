<?php
/**
 * FFmpeg/ffprobe processing. Runs ONLY in the CLI worker (never in a web request).
 *
 * Commands are executed with proc_open() and an argument array (no shell), so no
 * user-provided value is ever interpolated into a shell string.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Probes a source, builds an adaptive AES-128 HLS ladder and thumbnail candidates,
 * then publishes the output atomically.
 */
final class Transcoder {

	/** Rendition ladder: height => [video kbps, audio kbps]. */
	public const LADDER = array(
		1080 => array( 5000, 128 ),
		720  => array( 2800, 128 ),
		480  => array( 1400, 96 ),
		360  => array( 800, 96 ),
	);

	public static function ffmpeg(): string {
		return self::binary( 'media.ffmpeg_path', 'ffmpeg' );
	}

	public static function ffprobe(): string {
		return self::binary( 'media.ffprobe_path', 'ffprobe' );
	}

	private static function binary( string $setting, string $name ): string {
		$set = (string) Settings::get( $setting );
		if ( '' !== $set ) {
			return $set;
		}
		foreach ( array( '/usr/bin/', '/usr/local/bin/', '/opt/homebrew/bin/' ) as $dir ) {
			if ( is_executable( $dir . $name ) ) {
				return $dir . $name;
			}
		}
		return $name;
	}

	/**
	 * Run a command (argument array) with a timeout.
	 *
	 * @param string[] $args Command and arguments.
	 * @return array{code:int,out:string,err:string,timed_out:bool}
	 */
	public static function run( array $args, int $timeout ): array {
		$args = array_map( 'strval', $args );
		$nice = is_executable( '/usr/bin/nice' ) ? array( '/usr/bin/nice', '-n', '10' ) : array();
		$proc = proc_open( array_merge( $nice, $args ), array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes ); // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found
		if ( ! is_resource( $proc ) ) {
			return array( 'code' => -1, 'out' => '', 'err' => 'Could not start process', 'timed_out' => false );
		}
		stream_set_blocking( $pipes[1], false );
		stream_set_blocking( $pipes[2], false );
		$out   = '';
		$err   = '';
		$start = time();
		$timed = false;
		while ( true ) {
			$read   = array( $pipes[1], $pipes[2] );
			$write  = null;
			$except = null;
			@stream_select( $read, $write, $except, 1 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$out .= (string) stream_get_contents( $pipes[1] );
			$err .= (string) stream_get_contents( $pipes[2] );
			if ( strlen( $err ) > 65536 ) {
				$err = substr( $err, -16384 ); // Keep the tail only.
			}
			$status = proc_get_status( $proc );
			if ( ! $status['running'] ) {
				$code = (int) $status['exitcode'];
				break;
			}
			if ( time() - $start > $timeout ) {
				$timed = true;
				proc_terminate( $proc, 9 );
				$code = -9;
				break;
			}
		}
		$out .= (string) stream_get_contents( $pipes[1] );
		$err .= (string) stream_get_contents( $pipes[2] );
		fclose( $pipes[1] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $pipes[2] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		$close = proc_close( $proc );
		if ( isset( $code ) && -1 === $code ) {
			$code = $close;
		}
		return array( 'code' => (int) ( $code ?? $close ), 'out' => $out, 'err' => $err, 'timed_out' => $timed );
	}

	/**
	 * ffprobe the source.
	 *
	 * @return array{duration_ms:int,width:int,height:int,has_audio:bool}
	 * @throws \RuntimeException When the file is not a usable video.
	 */
	public static function probe( string $file ): array {
		$r = self::run( array( self::ffprobe(), '-v', 'error', '-print_format', 'json', '-show_format', '-show_streams', $file ), 120 );
		if ( 0 !== $r['code'] ) {
			throw new \RuntimeException( 'ffprobe failed: ' . trim( substr( $r['err'], -500 ) ) );
		}
		$json = json_decode( $r['out'], true );
		if ( ! is_array( $json ) ) {
			throw new \RuntimeException( 'ffprobe returned invalid JSON.' );
		}
		$video = null;
		$audio = false;
		foreach ( (array) ( $json['streams'] ?? array() ) as $s ) {
			if ( 'video' === ( $s['codec_type'] ?? '' ) && null === $video && empty( $s['disposition']['attached_pic'] ) ) {
				$video = $s;
			}
			if ( 'audio' === ( $s['codec_type'] ?? '' ) ) {
				$audio = true;
			}
		}
		if ( ! $video ) {
			throw new \RuntimeException( 'No video stream found.' );
		}
		$duration = (float) ( $json['format']['duration'] ?? $video['duration'] ?? 0 );
		if ( $duration <= 0 ) {
			throw new \RuntimeException( 'Could not read the video duration.' );
		}
		$w   = (int) ( $video['width'] ?? 0 );
		$h   = (int) ( $video['height'] ?? 0 );
		$rot = (int) ( $video['tags']['rotate'] ?? 0 );
		foreach ( (array) ( $video['side_data_list'] ?? array() ) as $sd ) {
			if ( isset( $sd['rotation'] ) ) {
				$rot = (int) $sd['rotation'];
			}
		}
		if ( 90 === abs( $rot ) || 270 === abs( $rot ) ) {
			list( $w, $h ) = array( $h, $w );
		}
		if ( $w < 16 || $h < 16 ) {
			throw new \RuntimeException( 'Invalid video dimensions.' );
		}
		return array( 'duration_ms' => (int) round( $duration * 1000 ), 'width' => $w, 'height' => $h, 'has_audio' => $audio );
	}

	/**
	 * Renditions appropriate to the source: never upscale; always at least one.
	 *
	 * @return array<int,array{name:string,height:int,vkbps:int,akbps:int}>
	 */
	public static function ladder( int $source_height ): array {
		$out = array();
		foreach ( self::LADDER as $h => $rates ) {
			if ( $h <= $source_height ) {
				$out[] = array( 'name' => $h . 'p', 'height' => $h, 'vkbps' => $rates[0], 'akbps' => $rates[1] );
			}
		}
		if ( ! $out ) {
			$h     = max( 144, $source_height - ( $source_height % 2 ) );
			$out[] = array( 'name' => $h . 'p', 'height' => $h, 'vkbps' => 600, 'akbps' => 96 );
		}
		return $out;
	}

	/**
	 * Build the ffmpeg argument list for HLS output.
	 *
	 * @param array<int,array{name:string,height:int,vkbps:int,akbps:int}> $ladder Renditions.
	 * @return string[]
	 */
	public static function hls_args( string $src, string $out_dir, string $key_info, array $ladder, bool $audio ): array {
		$n       = count( $ladder );
		$seg     = max( 2, min( 10, (int) Settings::get( 'media.segment_s', 6 ) ) );
		$threads = max( 1, min( 16, (int) Settings::get( 'media.threads', 2 ) ) );
		$split   = '[0:v]split=' . $n . implode( '', array_map( static fn( $i ) => '[s' . $i . ']', range( 0, $n - 1 ) ) );
		$filters = array( $split );
		foreach ( $ladder as $i => $r ) {
			$filters[] = '[s' . $i . ']scale=-2:' . $r['height'] . ':flags=bicubic,format=yuv420p[o' . $i . ']';
		}
		$args = array( self::ffmpeg(), '-hide_banner', '-nostdin', '-loglevel', 'error', '-y', '-threads', (string) $threads, '-i', $src, '-filter_complex', implode( ';', $filters ) );
		$map  = array();
		foreach ( $ladder as $i => $r ) {
			$args = array_merge(
				$args,
				array(
					'-map', '[o' . $i . ']',
					'-c:v:' . $i, 'libx264',
					'-profile:v:' . $i, 'main',
					'-preset', 'veryfast',
					'-b:v:' . $i, $r['vkbps'] . 'k',
					'-maxrate:v:' . $i, (int) ( $r['vkbps'] * 1.07 ) . 'k',
					'-bufsize:v:' . $i, ( $r['vkbps'] * 2 ) . 'k',
				)
			);
			if ( $audio ) {
				$args = array_merge( $args, array( '-map', '0:a:0', '-c:a:' . $i, 'aac', '-b:a:' . $i, $r['akbps'] . 'k', '-ac:a:' . $i, '2' ) );
				$map[] = 'v:' . $i . ',a:' . $i . ',name:' . $r['name'];
			} else {
				$map[] = 'v:' . $i . ',name:' . $r['name'];
			}
		}
		return array_merge(
			$args,
			array(
				'-force_key_frames', 'expr:gte(t,n_forced*' . $seg . ')',
				'-sc_threshold', '0',
				'-f', 'hls',
				'-hls_time', (string) $seg,
				'-hls_playlist_type', 'vod',
				'-hls_flags', 'independent_segments',
				'-hls_key_info_file', $key_info,
				'-hls_segment_filename', $out_dir . '/%v/seg_%05d.ts',
				'-master_pl_name', 'master.m3u8',
				'-var_stream_map', implode( ' ', $map ),
				$out_dir . '/%v/index.m3u8',
			)
		);
	}

	/**
	 * Full processing of one asset. Throws on failure; cleans partial output.
	 *
	 * @param array<string,mixed> $asset Asset row.
	 * @return array<string,mixed> Metadata for Assets::mark_ready().
	 * @throws \RuntimeException On failure.
	 */
	public static function process( array $asset ): array {
		$uuid    = (string) $asset['uuid'];
		$src     = Storage::path( 'sources/' . $asset['source_name'] );
		$timeout = max( 60, (int) Settings::get( 'media.timeout_s', 7200 ) );
		if ( ! is_file( $src ) ) {
			throw new \RuntimeException( 'Source file is missing.' );
		}
		$meta = self::probe( $src );
		$work = Storage::path( 'tmp/work/' . $uuid . '-' . getmypid() );
		Storage::delete_tree( 'tmp/work/' . basename( $work ) );
		Storage::ensure(); // Recreate keys/, hls/, … if someone deleted them.
		wp_mkdir_p( $work . '/out' );
		wp_mkdir_p( $work . '/thumbs' );

		try {
			// AES-128 key + random IV. The key file lives in keys/, outside the HLS directory.
			$key_file = Storage::path( 'keys/' . $uuid . '.key' );
			file_put_contents( $key_file, random_bytes( 16 ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@chmod( $key_file, Storage::shared_read() ? 0640 : 0600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$key_info = $work . '/key.info';
			// Line 1: URI written into playlists (relative to each variant playlist → /cp-media/<uuid>/enc.key).
			file_put_contents( $key_info, "../enc.key\n" . $key_file . "\n" . bin2hex( random_bytes( 16 ) ) . "\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

			$ladder = self::ladder( $meta['height'] );
			foreach ( $ladder as $r ) {
				wp_mkdir_p( $work . '/out/' . $r['name'] );
			}
			$res = self::run( self::hls_args( $src, $work . '/out', $key_info, $ladder, $meta['has_audio'] ), $timeout );
			if ( 0 !== $res['code'] ) {
				throw new \RuntimeException( ( $res['timed_out'] ? 'FFmpeg timed out. ' : 'FFmpeg failed. ' ) . trim( substr( $res['err'], -800 ) ) );
			}
			if ( ! is_file( $work . '/out/master.m3u8' ) ) {
				throw new \RuntimeException( 'FFmpeg produced no master playlist.' );
			}
			// The key info file contains the key path; never publish it.
			wp_delete_file( $key_info );

			$thumbs = self::thumbnails( $src, $work . '/thumbs', $meta['duration_ms'], $timeout );

			// Atomic publish: rename complete directories into place.
			Storage::delete_tree( 'hls/' . $uuid );
			Storage::delete_tree( 'thumbs/' . $uuid );
			if ( ! rename( $work . '/out', Storage::path( 'hls/' . $uuid ) ) ) {
				throw new \RuntimeException( 'Could not publish HLS output.' );
			}
			rename( $work . '/thumbs', Storage::path( 'thumbs/' . $uuid ) );
		} catch ( \Throwable $e ) {
			Storage::delete_tree( 'tmp/work/' . basename( $work ) );
			throw $e instanceof \RuntimeException ? $e : new \RuntimeException( $e->getMessage() );
		}
		Storage::delete_tree( 'tmp/work/' . basename( $work ) );
		Assets::sync_captions( (int) $asset['video_id'], $uuid );

		return array(
			'duration_ms' => $meta['duration_ms'],
			'width'       => $meta['width'],
			'height'      => $meta['height'],
			'renditions'  => wp_json_encode( array_column( $ladder, 'name' ) ),
			'thumbnails'  => wp_json_encode( $thumbs ),
		);
	}

	/**
	 * Extract thumbnail candidates at evenly spaced points.
	 *
	 * @return string[] File names.
	 */
	public static function thumbnails( string $src, string $dir, int $duration_ms, int $timeout ): array {
		$count = max( 1, min( 10, (int) Settings::get( 'media.thumb_count', 5 ) ) );
		$names = array();
		for ( $i = 1; $i <= $count; $i++ ) {
			$t    = ( $duration_ms / 1000 ) * ( $i / ( $count + 1 ) );
			$name = 'thumb-' . $i . '.jpg';
			$r    = self::run( array( self::ffmpeg(), '-hide_banner', '-nostdin', '-loglevel', 'error', '-y', '-ss', sprintf( '%.3f', $t ), '-i', $src, '-frames:v', '1', '-vf', 'scale=1280:-2', '-q:v', '3', $dir . '/' . $name ), min( 300, $timeout ) );
			if ( 0 === $r['code'] && is_file( $dir . '/' . $name ) ) {
				$names[] = $name;
			}
		}
		return $names;
	}
}
