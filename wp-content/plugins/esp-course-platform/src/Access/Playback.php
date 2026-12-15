<?php
/**
 * Playback authorisation, sessions, heartbeat and progress.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Access;

use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Lock;
use ESP\CoursePlatform\Support\RateLimit;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Token;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress decides; the web server delivers bytes after validating the token.
 */
final class Playback {

	/**
	 * Why access is refused (null = allowed).
	 *
	 * @return array{code:string,status:int,entitlement:array<string,mixed>|null,asset:array<string,mixed>|null}
	 */
	public static function authorise( int $user_id, int $video_id ): array {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Progress and access are kept on the English video.
		$deny = static fn( string $code, int $status ) => array( 'code' => $code, 'status' => $status, 'entitlement' => null, 'asset' => null );
		if ( ! $user_id ) {
			return $deny( 'login_required', 401 );
		}
		$user = get_userdata( $user_id );
		if ( ! $user || ! empty( get_user_meta( $user_id, 'espcp_suspended', true ) ) ) {
			return $deny( 'account_inactive', 403 );
		}
		$video = get_post( $video_id );
		if ( ! $video || 'cp_video' !== $video->post_type ) {
			return $deny( 'not_found', 404 );
		}
		$preview = user_can( $user_id, 'cp_manage_courses' );
		if ( 'publish' !== $video->post_status && ! $preview ) {
			return $deny( 'not_found', 404 );
		}
		$asset = Assets::current( $video_id );
		if ( ! $asset ) {
			return $deny( 'not_ready', 409 );
		}
		if ( $preview ) {
			return array( 'code' => 'ok', 'status' => 200, 'entitlement' => array( 'id' => 0, 'expires_at' => Db::now( DAY_IN_SECONDS ) ), 'asset' => $asset );
		}
		$ent = Entitlements::for_video( $user_id, $video_id );
		if ( ! $ent ) {
			return $deny( Assets::package_ids( $video_id ) ? 'purchase_required' : 'not_available', 403 );
		}
		return array( 'code' => 'ok', 'status' => 200, 'entitlement' => $ent, 'asset' => $asset );
	}

	/**
	 * Start a playback session and issue the first token.
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function start( int $user_id, int $video_id ) {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Progress and access are kept on the English video.
		$limit = max( 5, (int) Settings::get( 'stream.rate_playback_per_min', 20 ) );
		if ( ! RateLimit::hit( 'play:' . $user_id, $limit, 60 ) ) {
			return new \WP_Error( 'rate_limited', __( 'Too many requests. Please wait a moment.', 'esp-course-platform' ), array( 'status' => 429 ) );
		}
		$auth = self::authorise( $user_id, $video_id );
		if ( 'ok' !== $auth['code'] ) {
			return self::error( $auth['code'], $auth['status'] );
		}
		$max    = max( 1, (int) Settings::get( 'stream.max_sessions', 2 ) );
		$policy = (string) Settings::get( 'stream.session_policy', 'replace_oldest' );
		$stale  = max( 60, (int) Settings::get( 'stream.stale_after_s', 120 ) );
		$t      = Schema::table( 'playback_sessions' );

		$session = Lock::with(
			'play:' . $user_id,
			static function () use ( $t, $user_id, $video_id, $auth, $max, $policy, $stale ) {
				global $wpdb;
				// Stale sessions no longer count.
				$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'ended', ended_at = %s, end_reason = 'stale' WHERE user_id = %d AND status = 'active' AND last_seen_at < %s", Db::now(), $user_id, Db::now( -$stale ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$active = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$t} WHERE user_id = %d AND status = 'active' ORDER BY last_seen_at ASC", $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( count( $active ) >= $max ) {
					if ( 'deny_new' === $policy ) {
						return null;
					}
					foreach ( array_slice( $active, 0, count( $active ) - $max + 1 ) as $old ) {
						$wpdb->update( $t, array( 'status' => 'ended', 'ended_at' => Db::now(), 'end_reason' => 'replaced' ), array( 'id' => $old['id'] ) );
					}
				}
				$uuid = Db::uuid();
				Db::insert(
					'playback_sessions',
					array(
						'uuid'           => $uuid,
						'user_id'        => $user_id,
						'video_id'       => $video_id,
						'asset_uuid'     => $auth['asset']['uuid'],
						'entitlement_id' => (int) $auth['entitlement']['id'],
						'status'         => 'active',
						'ip_hash'        => RateLimit::client(),
						'ua_hash'        => substr( hash( 'sha256', isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' ), 0, 16 ),
						'started_at'     => Db::now(),
						'last_seen_at'   => Db::now(),
					)
				);
				return $uuid;
			}
		);
		if ( null === $session ) {
			return self::error( 'too_many_sessions', 409 );
		}
		$grant = self::issue( $user_id, $session, $auth );
		$asset = $auth['asset'];
		$base  = Token::media_base_url() . '/' . $asset['uuid'];
		$caps  = array();
		foreach ( Assets::captions( $video_id ) as $c ) {
			if ( is_file( \ESP\CoursePlatform\Support\Storage::path( 'hls/' . $asset['uuid'] . '/captions/' . $c['lang'] . '.vtt' ) ) ) {
				$caps[] = array( 'lang' => $c['lang'], 'label' => $c['label'], 'src' => $base . '/captions/' . $c['lang'] . '.vtt' );
			}
		}
		return array_merge(
			$grant,
			array(
				'session'     => $session,
				'manifest'    => \ESP\CoursePlatform\Media\BasicHosting::is_direct( $asset ) ? $base . '/original.' . \ESP\CoursePlatform\Media\BasicHosting::ext( $asset ) : $base . '/master.m3u8',
				'type'        => \ESP\CoursePlatform\Media\BasicHosting::is_direct( $asset ) ? 'file' : 'hls',
				'captions'    => $caps,
				'heartbeat'   => max( 30, min( 60, (int) Settings::get( 'stream.heartbeat_s', 45 ) ) ),
				'resume'      => self::position( $user_id, $video_id ),
				'duration'    => (int) round( (int) $asset['duration_ms'] / 1000 ),
				'watermark'   => Settings::get( 'stream.watermark' ) ? self::watermark( $user_id ) : '',
				'access_until' => Entitlements::access_until( $user_id, $video_id ),
			)
		);
	}

	/**
	 * Refresh: re-check everything, issue a new token for the same session.
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function refresh( int $user_id, string $session_uuid ) {
		$s = self::session( $user_id, $session_uuid );
		if ( is_wp_error( $s ) ) {
			return $s;
		}
		$auth = self::authorise( $user_id, (int) $s['video_id'] );
		if ( 'ok' !== $auth['code'] ) {
			self::end( $user_id, $session_uuid, 'access_' . $auth['code'] );
			return self::error( $auth['code'], $auth['status'] );
		}
		if ( $auth['asset']['uuid'] !== $s['asset_uuid'] ) {
			self::end( $user_id, $session_uuid, 'asset_replaced' );
			return self::error( 'asset_replaced', 409 );
		}
		global $wpdb;
		$t = Schema::table( 'playback_sessions' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET refreshes = refreshes + 1, last_seen_at = %s WHERE id = %d", Db::now(), $s['id'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return self::issue( $user_id, $session_uuid, $auth );
	}

	/**
	 * Heartbeat: keep the session alive, save position, re-check access live.
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function heartbeat( int $user_id, string $session_uuid, int $position, int $duration ) {
		$s = self::session( $user_id, $session_uuid );
		if ( is_wp_error( $s ) ) {
			return $s;
		}
		$auth = self::authorise( $user_id, (int) $s['video_id'] );
		if ( 'ok' !== $auth['code'] ) {
			self::end( $user_id, $session_uuid, 'access_' . $auth['code'] );
			return self::error( $auth['code'], $auth['status'] );
		}
		global $wpdb;
		$t = Schema::table( 'playback_sessions' );
		$wpdb->update( $t, array( 'last_seen_at' => Db::now() ), array( 'id' => $s['id'] ) );
		self::save_progress( $user_id, (int) $s['video_id'], $position, $duration );
		\ESP\CoursePlatform\Media\BasicHosting::learn_duration( $auth['asset'], $duration );
		return array( 'ok' => true );
	}

	public static function end( int $user_id, string $session_uuid, string $reason = 'ended' ): void {
		global $wpdb;
		$t = Schema::table( 'playback_sessions' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$t} SET status = 'ended', ended_at = %s, end_reason = %s WHERE uuid = %s AND user_id = %d AND status = 'active'", Db::now(), substr( $reason, 0, 40 ), $session_uuid, $user_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Issue a token (TTL never beyond entitlement expiry) and set the scoped cookie.
	 *
	 * @param array<string,mixed> $auth Authorisation result.
	 * @return array{expires_in:int,refresh_in:int}
	 */
	private static function issue( int $user_id, string $session_uuid, array $auth ): array {
		$ttl     = max( 60, min( 3600, (int) Settings::get( 'stream.token_ttl', 300 ) ) );
		$ent_end = (int) strtotime( $auth['entitlement']['expires_at'] . ' UTC' );
		$exp     = min( time() + $ttl, $ent_end );
		$asset   = (string) $auth['asset']['uuid'];
		$token   = Token::issue( array( 'a' => $asset, 's' => $session_uuid, 'u' => $user_id, 'e' => $exp ) );
		Token::set_cookie( $asset, $token, $exp + 30 );
		$in = max( 1, $exp - time() );
		return array( 'expires_in' => $in, 'refresh_in' => max( 10, (int) floor( $in * 0.75 ) ) );
	}

	/**
	 * @return array<string,mixed>|\WP_Error
	 */
	private static function session( int $user_id, string $uuid ) {
		global $wpdb;
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $uuid ) ) {
			return self::error( 'session_invalid', 400 );
		}
		$t = Schema::table( 'playback_sessions' );
		$s = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE uuid = %s AND user_id = %d", $uuid, $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $s ) {
			return self::error( 'session_invalid', 404 );
		}
		if ( 'active' !== $s['status'] ) {
			return self::error( 'replaced' === $s['end_reason'] ? 'session_replaced' : 'session_ended', 409 );
		}
		return $s;
	}

	public static function save_progress( int $user_id, int $video_id, int $position, int $duration ): void {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Progress and access are kept on the English video.
		global $wpdb;
		$t        = Schema::table( 'watch_progress' );
		$position = max( 0, $position );
		$duration = max( 0, $duration ?: Assets::duration( $video_id ) );
		$done     = $duration > 0 && $position >= $duration * 0.92 ? 1 : 0;
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, completed FROM {$t} WHERE user_id = %d AND video_id = %d", $user_id, $video_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $existing ) {
			$wpdb->update( $t, array( 'position_s' => $position, 'duration_s' => $duration, 'completed' => max( $done, (int) $existing['completed'] ), 'updated_at' => Db::now() ), array( 'id' => $existing['id'] ) );
		} else {
			$suppress = $wpdb->suppress_errors( true );
			$wpdb->insert( $t, array( 'user_id' => $user_id, 'video_id' => $video_id, 'position_s' => $position, 'duration_s' => $duration, 'completed' => $done, 'updated_at' => Db::now() ) );
			$wpdb->suppress_errors( $suppress );
		}
	}

	/** Resume position (0 when completed or near the end). */
	public static function position( int $user_id, int $video_id ): int {
		$video_id = \ESP\CoursePlatform\Support\I18n::main_post( $video_id, 'cp_video' ); // Progress and access are kept on the English video.
		global $wpdb;
		$t   = Schema::table( 'watch_progress' );
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT position_s, duration_s FROM {$t} WHERE user_id = %d AND video_id = %d", $user_id, $video_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( ! $row ) {
			return 0;
		}
		return ( (int) $row['duration_s'] && (int) $row['position_s'] >= (int) $row['duration_s'] - 10 ) ? 0 : (int) $row['position_s'];
	}

	/**
	 * @return array<int,array<string,mixed>> video_id => row
	 */
	public static function progress_map( int $user_id ): array {
		global $wpdb;
		$t   = Schema::table( 'watch_progress' );
		$out = array();
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE user_id = %d ORDER BY updated_at DESC", $user_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ (int) $r['video_id'] ] = $r;
		}
		return $out;
	}

	/** Watermark text: customer number + masked email (deterrent only). */
	public static function watermark( int $user_id ): string {
		$u = get_userdata( $user_id );
		if ( ! $u ) {
			return '';
		}
		$email = (string) $u->user_email;
		$at    = strpos( $email, '@' );
		$mask  = false !== $at ? substr( $email, 0, min( 3, $at ) ) . '•••' . substr( $email, $at ) : '';
		return '#' . $user_id . ' · ' . $mask;
	}

	private static function error( string $code, int $status ): \WP_Error {
		$messages = array(
			'login_required'    => __( 'Please log in to watch this video.', 'esp-course-platform' ),
			'account_inactive'  => __( 'Your account cannot play videos. Please contact us.', 'esp-course-platform' ),
			'not_found'         => __( 'Video not found.', 'esp-course-platform' ),
			'not_ready'         => __( 'This video is still being prepared.', 'esp-course-platform' ),
			'purchase_required' => __( 'Your access to this video has ended or has not started. Buy or renew a package to watch it.', 'esp-course-platform' ),
			'not_available'     => __( 'This video is not available.', 'esp-course-platform' ),
			'too_many_sessions' => __( 'This account is already playing videos on other devices. Stop one of them and try again.', 'esp-course-platform' ),
			'session_replaced'  => __( 'Playback started on another device, so it was stopped here.', 'esp-course-platform' ),
			'session_ended'     => __( 'This playback session has ended. Press play to start again.', 'esp-course-platform' ),
			'session_invalid'   => __( 'Playback session not found.', 'esp-course-platform' ),
			'asset_replaced'    => __( 'This video was updated. Reload the page to continue.', 'esp-course-platform' ),
		);
		return new \WP_Error( $code, $messages[ $code ] ?? $code, array( 'status' => $status ) );
	}
}
