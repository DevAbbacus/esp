<?php
/**
 * Shortcodes: [cp_packages] [cp_package] [cp_checkout] [cp_checkout_result]
 *             [cp_dashboard] [cp_player] [cp_account]
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Frontend;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Access\Playback;
use ESP\CoursePlatform\Billing\Invoices;
use ESP\CoursePlatform\Billing\Orders;
use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Payments\PayPalClient;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Each shortcode prepares data and renders an overridable template.
 */
final class Shortcodes {

	public static function init(): void {
		add_shortcode( 'cp_packages', array( self::class, 'packages' ) );
		add_shortcode( 'cp_package', array( self::class, 'package' ) );
		add_shortcode( 'cp_checkout', array( self::class, 'checkout' ) );
		add_shortcode( 'cp_checkout_result', array( self::class, 'result' ) );
		add_shortcode( 'cp_dashboard', array( self::class, 'dashboard' ) );
		add_shortcode( 'cp_player', array( self::class, 'player' ) );
		add_shortcode( 'cp_account', array( self::class, 'account' ) );
	}

	private static function style(): void {
		wp_enqueue_style( 'espcp-front' );
	}

	/**
	 * Package catalogue with search, topic/length filters, sorting and pagination.
	 * Uses plain GET parameters (cp_q, cp_topic, cp_length, cp_sort, cp_page) so it works without JavaScript.
	 *
	 * @param array<string,string>|string $atts per_page.
	 */
	public static function packages( $atts = array() ): string {
		self::style();
		$detail = self::requested_package();
		if ( $detail ) {
			// Package details on the (translated) packages page: /it/video-packages/?package=slug.
			return '<div class="espcp-pkgpage"><p class="espcp-eyebrow"><a href="' . esc_url( remove_query_arg( 'package' ) ) . '">' . esc_html__( 'Video packages', 'esp-course-platform' ) . '</a></p>'
				. '<h2 class="esp-h2 espcp-pkgpage__title">' . esc_html( get_the_title( $detail ) ) . '</h2>'
				. self::package( array( 'id' => $detail ) ) . '</div>';
		}
		wp_enqueue_script( 'espcp-packages' );
		$atts = shortcode_atts( array( 'per_page' => 6 ), (array) $atts );
		$per  = max( 1, min( 48, (int) $atts['per_page'] ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$f = array(
			'q'      => isset( $_GET['cp_q'] ) ? sanitize_text_field( wp_unslash( $_GET['cp_q'] ) ) : '',
			'topic'  => isset( $_GET['cp_topic'] ) ? sanitize_title( wp_unslash( $_GET['cp_topic'] ) ) : '',
			'length' => isset( $_GET['cp_length'] ) ? sanitize_key( $_GET['cp_length'] ) : '',
			'sort'   => isset( $_GET['cp_sort'] ) ? sanitize_key( $_GET['cp_sort'] ) : '',
		);
		$page = isset( $_GET['cp_page'] ) ? max( 1, absint( $_GET['cp_page'] ) ) : 1;
		// phpcs:enable

		$all   = Packages::listed();
		$items = array();
		$used  = array(); // Topics that actually appear in listed packages.
		foreach ( $all as $p ) {
			$videos = Packages::videos( (int) $p['id'], true );
			$terms  = array();
			foreach ( $videos as $v ) {
				foreach ( (array) get_the_terms( (int) $v['id'], 'cp_video_category' ) as $t ) {
					if ( $t instanceof \WP_Term ) {
						$terms[ $t->slug ] = $t->name;
					}
				}
			}
			$used += $terms;
			$days    = (int) $p['duration_value'] * array( 'days' => 1, 'months' => 30, 'years' => 365 )[ $p['duration_unit'] ];
			$items[] = array(
				'p'      => $p,
				'videos' => $videos,
				'topics' => $terms,
				'days'   => $days,
			);
		}
		asort( $used );
		$lengths = array(
			'short' => __( 'Up to 3 months', 'esp-course-platform' ),
			'half'  => __( '4–6 months', 'esp-course-platform' ),
			'long'  => __( '1 year or more', 'esp-course-platform' ),
		);
		$sorts   = array(
			''           => __( 'Recommended', 'esp-course-platform' ),
			'price_asc'  => __( 'Price: low to high', 'esp-course-platform' ),
			'price_desc' => __( 'Price: high to low', 'esp-course-platform' ),
			'videos'     => __( 'Most videos', 'esp-course-platform' ),
			'title'      => __( 'Name (A–Z)', 'esp-course-platform' ),
		);
		$f['topic']  = isset( $used[ $f['topic'] ] ) ? $f['topic'] : '';
		$f['length'] = isset( $lengths[ $f['length'] ] ) ? $f['length'] : '';
		$f['sort']   = isset( $sorts[ $f['sort'] ] ) ? $f['sort'] : '';

		$items = array_values(
			array_filter(
				$items,
				static function ( $i ) use ( $f ) {
					if ( '' !== $f['q'] ) {
						$hay = $i['p']['title'] . ' ' . $i['p']['excerpt'] . ' ' . implode( ' ', array_column( $i['videos'], 'title' ) ) . ' ' . implode( ' ', $i['topics'] );
						if ( false === mb_stripos( $hay, $f['q'] ) ) {
							return false;
						}
					}
					if ( '' !== $f['topic'] && ! isset( $i['topics'][ $f['topic'] ] ) ) {
						return false;
					}
					if ( 'short' === $f['length'] && $i['days'] > 92 ) {
						return false;
					}
					if ( 'half' === $f['length'] && ( $i['days'] <= 92 || $i['days'] > 183 ) ) {
						return false;
					}
					if ( 'long' === $f['length'] && $i['days'] < 360 ) {
						return false;
					}
					return true;
				}
			)
		);
		$cmp = array(
			'price_asc'  => static fn( $a, $b ) => $a['p']['charge_minor'] <=> $b['p']['charge_minor'],
			'price_desc' => static fn( $a, $b ) => $b['p']['charge_minor'] <=> $a['p']['charge_minor'],
			'videos'     => static fn( $a, $b ) => count( $b['videos'] ) <=> count( $a['videos'] ),
			'title'      => static fn( $a, $b ) => strcasecmp( $a['p']['title'], $b['p']['title'] ),
		);
		if ( isset( $cmp[ $f['sort'] ] ) ) {
			usort( $items, $cmp[ $f['sort'] ] );
		}
		$total = count( $items );
		$pages = max( 1, (int) ceil( $total / $per ) );
		$page  = min( $page, $pages );

		return Templates::render(
			'packages.php',
			array(
				'items'    => array_slice( $items, ( $page - 1 ) * $per, $per ),
				'total'    => $total,
				'all'      => count( $all ),
				'page'     => $page,
				'pages'    => $pages,
				'per_page' => $per,
				'filters'  => $f,
				'topics'   => $used,
				'lengths'  => $lengths,
				'sorts'    => $sorts,
				'base'     => remove_query_arg( array( 'cp_q', 'cp_topic', 'cp_length', 'cp_sort', 'cp_page' ) ),
			)
		);
	}

	/** Published package named by ?package= (slug or id), else 0. */
	public static function requested_package(): int {
		$raw = isset( $_GET['package'] ) ? sanitize_title( wp_unslash( $_GET['package'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $raw ) {
			return 0;
		}
		$post = ctype_digit( $raw ) ? get_post( (int) $raw ) : get_page_by_path( $raw, OBJECT, 'cp_package' );
		return ( $post && 'cp_package' === $post->post_type && 'publish' === $post->post_status ) ? (int) $post->ID : 0;
	}

	/**
	 * @param array<string,string>|string $atts Attributes.
	 */
	public static function package( $atts = array() ): string {
		self::style();
		$atts = shortcode_atts( array( 'id' => 0 ), (array) $atts );
		$id   = (int) $atts['id'] ?: ( is_singular( 'cp_package' ) ? get_queried_object_id() : 0 );
		$pkg  = $id ? Packages::get( $id ) : null;
		if ( ! $pkg || 'publish' !== $pkg['status'] ) {
			return '';
		}
		$uid     = get_current_user_id();
		$summary = $uid ? ( Entitlements::summary( $uid )[ $id ] ?? null ) : null;
		return Templates::render(
			'package.php',
			array(
				'package' => $pkg,
				'videos'  => Packages::videos( $id, true ),
				'access'  => $summary,
			)
		);
	}

	/** Login/registration panel that returns to $redirect. */
	public static function account( $atts = array(), string $redirect = '', string $intro = '' ): string {
		self::style();
		if ( is_user_logged_in() ) {
			return '';
		}
		wp_enqueue_script( 'espcp-account' );
		return Templates::render(
			'account.php',
			array(
				'redirect'     => $redirect ?: ( is_singular() ? (string) get_permalink() : Pages::url( 'dashboard' ) ),
				'intro'        => $intro,
				'errors'       => Account::$errors,
				'can_register' => (bool) Settings::get( 'general.allow_registration' ),
				'lost_url'     => wp_lostpassword_url( Pages::url( 'dashboard' ) ),
			)
		);
	}

	public static function checkout(): string {
		self::style();
		$package_id = isset( $_GET['package'] ) ? absint( $_GET['package'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pkg        = $package_id ? Packages::get( $package_id ) : null;
		if ( ! $pkg || ! Packages::is_purchasable( $pkg ) ) {
			return Templates::render( 'notice.php', array( 'title' => __( 'Choose a package', 'esp-course-platform' ), 'text' => __( 'This package is not available. Please pick one from the list.', 'esp-course-platform' ), 'link' => Pages::url( 'packages' ), 'link_label' => __( 'See packages', 'esp-course-platform' ) ) );
		}
		if ( ! is_user_logged_in() ) {
			// The selected package is preserved through login/registration via redirect_to.
			return self::account( array(), Pages::checkout_url( $package_id ), __( 'Log in or create an account to buy this package.', 'esp-course-platform' ) );
		}
		$uid        = get_current_user_id();
		$paypal_ok  = Pages::enqueue_paypal( $pkg['currency'] );
		wp_enqueue_script( 'espcp-checkout' );
		wp_localize_script(
			'espcp-checkout',
			'espcpCheckout',
			array(
				'rest'      => esc_url_raw( rest_url( 'course-platform/v1/' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'packageId' => $package_id,
				'i18n'      => array(
					'error'    => __( 'Something went wrong. Please try again.', 'esp-course-platform' ),
					'declined' => __( 'Your payment method was declined. Please choose another one.', 'esp-course-platform' ),
					'cancel'   => __( 'Payment cancelled. You have not been charged.', 'esp-course-platform' ),
					'working'  => __( 'Confirming your payment…', 'esp-course-platform' ),
					'fill'     => __( 'Please complete the required billing fields first.', 'esp-course-platform' ),
				),
			)
		);
		$current = Entitlements::current_expiry( $uid, $package_id );
		return Templates::render(
			'checkout.php',
			array(
				'package'   => $pkg,
				'billing'   => Account::billing( $uid ),
				'quote'     => Orders::quote( $pkg, Account::billing( $uid ) ),
				'videos'    => Packages::videos( $package_id, true ),
				'paypal_ok' => $paypal_ok,
				'sandbox'   => 'sandbox' === PayPalClient::environment(),
				'renewal'   => $current,
				'countries' => Countries::all(),
			)
		);
	}

	public static function result(): string {
		self::style();
		if ( ! is_user_logged_in() ) {
			return self::account( array(), (string) get_permalink() );
		}
		$order = isset( $_GET['order'] ) ? Orders::get( absint( $_GET['order'] ) ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $order || (int) $order['user_id'] !== get_current_user_id() ) {
			return Templates::render( 'notice.php', array( 'title' => __( 'Order not found', 'esp-course-platform' ), 'text' => '', 'link' => Pages::url( 'dashboard' ), 'link_label' => __( 'Go to my courses', 'esp-course-platform' ) ) );
		}
		return Templates::render(
			'checkout-result.php',
			array(
				'order' => $order,
				'items' => Orders::items( (int) $order['id'] ),
			)
		);
	}

	public static function dashboard(): string {
		self::style();
		if ( ! is_user_logged_in() ) {
			return self::account( array(), Pages::url( 'dashboard' ), __( 'Log in to watch your videos.', 'esp-course-platform' ) );
		}
		$uid      = get_current_user_id();
		$summary  = Entitlements::summary( $uid );
		$progress = Playback::progress_map( $uid );
		$packages = array();
		foreach ( $summary as $pid => $s ) {
			$pkg = Packages::get( (int) $pid );
			if ( ! $pkg ) {
				continue;
			}
			$packages[] = array(
				'package' => $pkg,
				'summary' => $s,
				'videos'  => Packages::videos( (int) $pid, true ),
			);
		}
		usort( $packages, static fn( $a, $b ) => (int) $b['summary']['active'] <=> (int) $a['summary']['active'] );
		$continue = array();
		foreach ( $progress as $vid => $p ) {
			if ( ! $p['completed'] && (int) $p['position_s'] > 5 && Entitlements::for_video( $uid, (int) $vid ) && 'publish' === get_post_status( (int) $vid ) ) {
				$continue[] = array( 'id' => (int) $vid, 'title' => get_the_title( (int) $vid ), 'thumbnail' => get_the_post_thumbnail_url( (int) $vid, 'medium_large' ) ?: '', 'position' => (int) $p['position_s'], 'duration' => (int) $p['duration_s'] );
			}
			if ( count( $continue ) >= 4 ) {
				break;
			}
		}
		wp_enqueue_script( 'espcp-dashboard' );
		return Templates::render(
			'dashboard.php',
			array(
				'user'      => wp_get_current_user(),
				'packages'  => $packages,
				'progress'  => $progress,
				'continue'  => $continue,
				'orders'    => Orders::for_user( $uid ),
				'documents' => Invoices::for_user( $uid ),
				'billing'   => Account::billing( $uid ),
				'notice'    => Account::$notice,
				'countries' => Countries::all(),
			)
		);
	}

	public static function player(): string {
		self::style();
		$video_id = isset( $_GET['video'] ) ? absint( $_GET['video'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! is_user_logged_in() ) {
			return self::account( array(), Pages::watch_url( $video_id ), __( 'Log in to watch this video.', 'esp-course-platform' ) );
		}
		$uid   = get_current_user_id();
		$video = $video_id ? get_post( $video_id ) : null;
		if ( ! $video || 'cp_video' !== $video->post_type || ( 'publish' !== $video->post_status && ! current_user_can( 'cp_manage_courses' ) ) ) {
			return Templates::render( 'notice.php', array( 'title' => __( 'Video not found', 'esp-course-platform' ), 'text' => '', 'link' => Pages::url( 'dashboard' ), 'link_label' => __( 'Go to my courses', 'esp-course-platform' ) ) );
		}
		$auth = Playback::authorise( $uid, $video_id );
		// Playlist: videos of the package that grants access (or the first mapped package).
		$pkg_id   = $auth['entitlement'] && ! empty( $auth['entitlement']['package_id'] ) ? (int) $auth['entitlement']['package_id'] : ( Assets::package_ids( $video_id )[0] ?? 0 );
		$playlist = $pkg_id ? Packages::videos( $pkg_id, true ) : array();
		$offers   = array();
		if ( 'ok' !== $auth['code'] ) {
			foreach ( Assets::package_ids( $video_id ) as $pid ) {
				$p = Packages::get( $pid );
				if ( $p && Packages::is_purchasable( $p ) && 'hidden' !== $p['visibility'] ) {
					$offers[] = $p;
				}
			}
		} else {
			wp_enqueue_script( 'espcp-player' );
			wp_localize_script(
				'espcp-player',
				'espcpPlayer',
				array(
					'rest'    => esc_url_raw( rest_url( 'course-platform/v1/' ) ),
					'nonce'   => wp_create_nonce( 'wp_rest' ),
					'lang'    => \ESP\CoursePlatform\Support\I18n::lang(),
					'videoId' => $video_id,
					'next'    => self::next_url( $playlist, $video_id ),
					'i18n'    => array(
						'loading' => __( 'Loading video…', 'esp-course-platform' ),
						'error'   => __( 'Playback stopped. Please reload the page.', 'esp-course-platform' ),
						'auto'    => __( 'Auto', 'esp-course-platform' ),
						'quality' => __( 'Quality', 'esp-course-platform' ),
						'speed'   => __( 'Speed', 'esp-course-platform' ),
						'resume'  => __( 'Resuming where you left off', 'esp-course-platform' ),
					),
				)
			);
		}
		return Templates::render(
			'player.php',
			array(
				'video'    => $video,
				'auth'     => $auth,
				'playlist' => $playlist,
				'progress' => Playback::progress_map( $uid ),
				'offers'   => $offers,
				'until'    => Entitlements::access_until( $uid, $video_id ),
				'package'  => $pkg_id ? Packages::get( $pkg_id ) : null,
			)
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $playlist Videos.
	 */
	private static function next_url( array $playlist, int $current ): string {
		$ids = array_column( $playlist, 'id' );
		$i   = array_search( $current, $ids, true );
		return ( false !== $i && isset( $ids[ $i + 1 ] ) ) ? Pages::watch_url( (int) $ids[ $i + 1 ] ) : '';
	}

	/** "1:05:09" / "12:30". */
	public static function duration( int $s ): string {
		if ( $s <= 0 ) {
			return '';
		}
		$h = intdiv( $s, 3600 );
		$m = intdiv( $s % 3600, 60 );
		$r = $s % 60;
		return $h ? sprintf( '%d:%02d:%02d', $h, $m, $r ) : sprintf( '%d:%02d', $m, $r );
	}

	/** "3 h 20 min" for totals. */
	public static function total( int $s ): string {
		$h = intdiv( $s, 3600 );
		$m = (int) round( ( $s % 3600 ) / 60 );
		/* translators: 1: hours, 2: minutes. */
		return $h ? sprintf( __( '%1$d h %2$d min', 'esp-course-platform' ), $h, $m ) : sprintf( /* translators: %d: minutes. */ __( '%d min', 'esp-course-platform' ), max( 1, $m ) );
	}
}
