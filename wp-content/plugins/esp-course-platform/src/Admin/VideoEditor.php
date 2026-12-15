<?php
/**
 * Video edit screen: processing status, replace source, thumbnails, captions, packages, preview.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Support\Audit;

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes and list columns for cp_video.
 */
final class VideoEditor {

	public static function init(): void {
		add_action( 'add_meta_boxes_cp_video', array( self::class, 'boxes' ) );
		add_action( 'save_post_cp_video', array( self::class, 'save' ), 10, 2 );
		add_filter( 'manage_cp_video_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_cp_video_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( self::class, 'row_actions' ), 10, 2 );
	}

	public static function boxes( \WP_Post $post ): void {
		$main = \ESP\CoursePlatform\Support\I18n::main_post( $post->ID, 'cp_video' );
		if ( $main !== $post->ID ) {
			// Polylang translation: only the text is edited here; the file, thumbnails, captions and packages are the English video's.
			add_meta_box( 'espcp-video-shared', __( 'Video file', 'esp-course-platform' ), array( self::class, 'shared_box' ), 'cp_video', 'side', 'high' );
			add_meta_box( 'espcp-video-details', __( 'Details', 'esp-course-platform' ), array( self::class, 'details_box' ), 'cp_video', 'side', 'default' );
			return;
		}
		add_meta_box( 'espcp-video-media', __( 'Video file and processing', 'esp-course-platform' ), array( self::class, 'media_box' ), 'cp_video', 'normal', 'high' );
		add_meta_box( 'espcp-video-thumbs', __( 'Thumbnail', 'esp-course-platform' ), array( self::class, 'thumbs_box' ), 'cp_video', 'normal', 'default' );
		add_meta_box( 'espcp-video-captions', __( 'Captions (WebVTT)', 'esp-course-platform' ), array( self::class, 'captions_box' ), 'cp_video', 'normal', 'default' );
		add_meta_box( 'espcp-video-details', __( 'Details', 'esp-course-platform' ), array( self::class, 'details_box' ), 'cp_video', 'side', 'default' );
		add_meta_box( 'espcp-video-packages', __( 'In packages', 'esp-course-platform' ), array( self::class, 'packages_box' ), 'cp_video', 'side', 'default' );
	}

	public static function shared_box( \WP_Post $post ): void {
		$main  = \ESP\CoursePlatform\Support\I18n::main_post( $post->ID, 'cp_video' );
		$asset = Assets::current( $main );
		echo '<p>' . esc_html__( 'This is a translation: it plays the same video file as the main video. Only the title, text and image change here.', 'esp-course-platform' ) . '</p>';
		echo '<p>' . Menu::pill( $asset ? 'ready' : ( Assets::latest( $main )['status'] ?? 'none' ) ) . ( Assets::duration( $main ) ? ' ' . esc_html( Shortcodes::duration( Assets::duration( $main ) ) ) : '' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><a class="button" href="' . esc_url( (string) get_edit_post_link( $main ) ) . '">' . esc_html__( 'Edit the video file on the main video', 'esp-course-platform' ) . '</a></p>';
	}

	public static function media_box( \WP_Post $post ): void {
		$asset   = Assets::latest( $post->ID );
		$current = Assets::current( $post->ID );
		$status  = $asset['status'] ?? 'none';
		echo '<div class="espcp-media" data-video="' . (int) $post->ID . '" data-status="' . esc_attr( $status ) . '">';
		echo '<p><strong>' . esc_html__( 'Status:', 'esp-course-platform' ) . '</strong> <span class="espcp-media__status">' . Menu::pill( $status ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $current ) {
			$r = json_decode( (string) $current['renditions'], true ) ?: array();
			echo ' · ' . esc_html( Shortcodes::duration( (int) round( (int) $current['duration_ms'] / 1000 ) ) );
			echo ' · ' . esc_html( implode( ', ', array_map( static fn( $x ) => $x['name'] ?? '', $r ) ) );
		}
		echo '</p>';
		if ( \ESP\CoursePlatform\Media\BasicHosting::is_direct( $current ) ) {
			echo '<p class="description">' . esc_html__( 'Basic hosting: this video plays the original uploaded file (no FFmpeg conversion). If the duration shows 0:00 it fills in after the first playback.', 'esp-course-platform' ) . '</p>';
		}
		if ( $current && $asset && $asset['id'] !== $current['id'] ) {
			echo '<p class="description">' . esc_html__( 'A replacement is being processed. Customers keep watching the current version until it is ready.', 'esp-course-platform' ) . '</p>';
		}
		if ( 'failed' === $status ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( (string) $asset['error'] ) . '</p><p><button type="button" class="button espcp-retry">' . esc_html__( 'Retry processing', 'esp-course-platform' ) . '</button></p></div>';
		}
		if ( in_array( $status, array( 'queued', 'processing' ), true ) ) {
			echo '<p class="description">' . esc_html__( 'Processing runs in the background worker. This page updates automatically.', 'esp-course-platform' ) . '</p>';
		}
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save a draft first, then upload the video file. Or use “Upload Videos” to create videos from files.', 'esp-course-platform' ) . '</p>';
		} else {
			echo '<p><label class="button" for="espcp-replace">' . esc_html( $asset ? __( 'Replace video file', 'esp-course-platform' ) : __( 'Upload video file', 'esp-course-platform' ) ) . '</label> <input type="file" id="espcp-replace" class="screen-reader-text espcp-replace" accept="' . esc_attr( '.' . implode( ',.', Assets::allowed_extensions() ) ) . '"></p>';
			echo '<ul class="espcp-uploads" aria-live="polite"></ul>';
		}
		if ( $current ) {
			echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( \ESP\CoursePlatform\Frontend\Pages::watch_url( $post->ID ) ) . '">' . esc_html__( 'Preview player', 'esp-course-platform' ) . '</a> <span class="description">' . esc_html__( 'Admins can preview without buying.', 'esp-course-platform' ) . '</span></p>';
		}
		echo '</div>';
	}

	public static function thumbs_box( \WP_Post $post ): void {
		$asset  = Assets::current( $post->ID ) ?: Assets::latest( $post->ID );
		$thumbs = $asset ? ( json_decode( (string) $asset['thumbnails'], true ) ?: array() ) : array();
		if ( ! $thumbs ) {
			echo '<p class="description">' . esc_html( \ESP\CoursePlatform\Media\BasicHosting::enabled() ? __( 'Basic hosting does not generate frames (no FFmpeg). Set a Featured Image as the thumbnail.', 'esp-course-platform' ) : __( 'Thumbnail choices appear after processing. You can also set a custom Featured Image.', 'esp-course-platform' ) ) . '</p>';
			return;
		}
		echo '<p class="description">' . esc_html__( 'Choose a generated frame as the featured image, or set your own Featured Image.', 'esp-course-platform' ) . '</p><div class="espcp-thumbs" data-video="' . (int) $post->ID . '">';
		foreach ( array_keys( $thumbs ) as $i ) {
			$src = add_query_arg( '_wpnonce', wp_create_nonce( 'wp_rest' ), rest_url( 'course-platform/v1/admin/videos/' . $post->ID . '/thumbs/' . $i ) );
			echo '<button type="button" class="espcp-thumb" data-index="' . (int) $i . '"><img src="' . esc_url( $src ) . '" alt="' . esc_attr( sprintf( /* translators: %d: number. */ __( 'Frame %d', 'esp-course-platform' ), $i + 1 ) ) . '" loading="lazy"></button>';
		}
		echo '</div>';
	}

	public static function captions_box( \WP_Post $post ): void {
		echo '<div class="espcp-captions" data-video="' . (int) $post->ID . '"><ul class="espcp-captions__list">';
		foreach ( Assets::captions( $post->ID ) as $lang => $c ) {
			echo '<li>' . esc_html( ( $c['label'] ?? $lang ) . ' (' . $lang . ')' ) . ' <button type="button" class="button-link button-link-delete espcp-caption-del" data-lang="' . esc_attr( $lang ) . '">' . esc_html__( 'Remove', 'esp-course-platform' ) . '</button></li>';
		}
		echo '</ul>';
		if ( 'auto-draft' !== $post->post_status ) {
			echo '<p class="espcp-inline-fields"><label>' . esc_html__( 'Language code', 'esp-course-platform' ) . ' <input type="text" class="small-text espcp-cap-lang" placeholder="en" maxlength="12"></label> <label>' . esc_html__( 'Label', 'esp-course-platform' ) . ' <input type="text" class="espcp-cap-label" placeholder="English"></label> <input type="file" class="espcp-cap-file" accept=".vtt,text/vtt" aria-label="' . esc_attr__( 'Caption file', 'esp-course-platform' ) . '"> <button type="button" class="button espcp-cap-add">' . esc_html__( 'Add captions', 'esp-course-platform' ) . '</button></p>';
		}
		echo '</div>';
	}

	public static function details_box( \WP_Post $post ): void {
		wp_nonce_field( 'espcp_video_' . $post->ID, 'espcp_video_nonce' );
		echo '<p><label for="espcp-instructor">' . esc_html__( 'Instructor', 'esp-course-platform' ) . '</label><input type="text" id="espcp-instructor" name="espcp_instructor" class="widefat" value="' . esc_attr( (string) get_post_meta( $post->ID, '_cp_instructor', true ) ) . '"></p>';
		echo '<p class="description">' . esc_html__( 'Use the Excerpt for the short description shown in playlists.', 'esp-course-platform' ) . '</p>';
	}

	public static function packages_box( \WP_Post $post ): void {
		$ids = Assets::package_ids( $post->ID );
		if ( ! $ids ) {
			echo '<p>' . esc_html__( 'Not in any package yet. Add it from a package’s edit screen.', 'esp-course-platform' ) . '</p>';
			return;
		}
		echo '<ul>';
		foreach ( $ids as $id ) {
			echo '<li><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></li>';
		}
		echo '</ul>';
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['espcp_video_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['espcp_video_nonce'] ) ), 'espcp_video_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$ins = isset( $_POST['espcp_instructor'] ) ? sanitize_text_field( wp_unslash( $_POST['espcp_instructor'] ) ) : '';
		update_post_meta( $post_id, '_cp_instructor', $ins );
		if ( 'publish' === $post->post_status && ! Assets::current( $post_id ) ) {
			// Published before processing finished: allowed, but customers see "being prepared".
			Audit::log( 'video_published_unready', 'video', $post_id );
		}
	}

	/** @param array<string,string> $cols */
	public static function columns( array $cols ): array {
		$new = array();
		foreach ( $cols as $k => $v ) {
			if ( 'title' === $k ) {
				$new['espcp_thumb'] = '<span class="screen-reader-text">' . esc_html__( 'Thumbnail', 'esp-course-platform' ) . '</span>';
			}
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['espcp_status']   = __( 'Processing', 'esp-course-platform' );
				$new['espcp_duration'] = __( 'Duration', 'esp-course-platform' );
				$new['espcp_packages'] = __( 'Packages', 'esp-course-platform' );
			}
		}
		return $new;
	}

	public static function column( string $col, int $post_id ): void {
		switch ( $col ) {
			case 'espcp_thumb':
				echo get_the_post_thumbnail( $post_id, array( 80, 45 ) ) ?: '<span class="espcp-nothumb"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'espcp_status':
				$a = Assets::latest( $post_id );
				echo Menu::pill( $a['status'] ?? 'none' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'espcp_duration':
				$d = Assets::duration( $post_id );
				echo $d ? esc_html( Shortcodes::duration( $d ) ) : '—';
				break;
			case 'espcp_packages':
				echo esc_html( (string) count( Assets::package_ids( $post_id ) ) );
				break;
		}
	}

	/** Warn before trashing a video that is used in packages. */
	public static function row_actions( array $actions, \WP_Post $post ): array {
		if ( 'cp_video' === $post->post_type && isset( $actions['trash'] ) && Assets::package_ids( $post->ID ) ) {
			$actions['trash'] = str_replace( '<a ', '<a data-espcp-warn="delete" ', $actions['trash'] );
		}
		return $actions;
	}
}
