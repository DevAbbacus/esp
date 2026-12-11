<?php
/**
 * Demo content seeder: categories, videos (generated with FFmpeg), packages and
 * optional demo customers. Everything it creates is marked with `_cp_seed` so it
 * can be removed again with --reset. Never run on a live site with real customers.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Cli;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Media\Transcoder;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;
use WP_CLI;

defined( 'ABSPATH' ) || exit;

/**
 * Seed data definitions and runner.
 */
final class Seeder {

	public const META = '_cp_seed';

	/** Category slug => name. */
	private const CATEGORIES = array(
		'fundamentals'   => 'Fundamentals',
		'anatomy'        => 'Anatomy',
		'spine'          => 'Spine techniques',
		'peripheral'     => 'Peripheral joints',
		'ultrasound'     => 'Ultrasound guidance',
		'clinical-cases' => 'Clinical cases',
	);

	/**
	 * Videos: key => [title, category, seconds, source pattern, height, tone Hz, excerpt, instructor].
	 */
	private const VIDEOS = array(
		'intro'          => array( 'Introduction to Prolotherapy', 'fundamentals', 30, 'gradients', 1080, 440, 'History, mechanism of action and the evidence base.', 'Dr. A. Cavallino' ),
		'patient-select' => array( 'Patient Selection and Contraindications', 'fundamentals', 24, 'smptehdbars', 720, 494, 'Who benefits, who does not, and red flags to screen for.', 'Dr. A. Cavallino' ),
		'solutions'      => array( 'Solutions, Needles and Preparation', 'fundamentals', 22, 'testsrc2', 720, 523, 'Dextrose concentrations, needle choice and sterile set-up.', 'Dr. M. Rossi' ),
		'safety'         => array( 'Safety, Consent and Aftercare', 'fundamentals', 20, 'gradients', 720, 587, 'Informed consent, complications and post-procedure advice.', 'Dr. M. Rossi' ),
		'anatomy-spine'  => array( 'Functional Anatomy of the Spine', 'anatomy', 28, 'mandelbrot', 720, 659, 'Ligaments, facets and the sacroiliac joint.', 'Dr. L. Bianchi' ),
		'anatomy-limbs'  => array( 'Functional Anatomy of the Limbs', 'anatomy', 26, 'mandelbrot', 720, 698, 'Shoulder, elbow, knee and ankle landmarks.', 'Dr. L. Bianchi' ),
		'lumbar'         => array( 'Lumbar and Sacroiliac Injections', 'spine', 30, 'testsrc2', 1080, 784, 'Step-by-step lumbar and SI joint technique.', 'Dr. A. Cavallino' ),
		'cervical'       => array( 'Cervical and Thoracic Injections', 'spine', 26, 'smptehdbars', 720, 880, 'Safe approaches to the neck and upper back.', 'Dr. A. Cavallino' ),
		'knee'           => array( 'Knee: Ligaments and Joint', 'peripheral', 24, 'gradients', 720, 330, 'MCL, LCL, pes anserine and intra-articular injection.', 'Dr. M. Rossi' ),
		'shoulder'       => array( 'Shoulder and Rotator Cuff', 'peripheral', 24, 'testsrc2', 720, 370, 'Rotator cuff insertions and AC joint.', 'Dr. M. Rossi' ),
		'elbow-ankle'    => array( 'Elbow, Wrist and Ankle', 'peripheral', 22, 'smptehdbars', 480, 392, 'Tennis elbow, wrist ligaments and ankle sprain.', 'Dr. L. Bianchi' ),
		'us-basics'      => array( 'Ultrasound Basics for Injectors', 'ultrasound', 26, 'mandelbrot', 1080, 415, 'Probe handling, knobology and image optimisation.', 'Dr. S. Verdi' ),
		'us-guided'      => array( 'Ultrasound-Guided Needle Placement', 'ultrasound', 28, 'gradients', 1080, 466, 'In-plane and out-of-plane needle guidance.', 'Dr. S. Verdi' ),
		'case-back'      => array( 'Case Study: Chronic Low Back Pain', 'clinical-cases', 22, 'testsrc2', 720, 554, 'Assessment, treatment plan and 6-month follow-up.', 'Dr. A. Cavallino' ),
		'case-knee'      => array( 'Case Study: Knee Osteoarthritis', 'clinical-cases', 22, 'smptehdbars', 720, 622, 'Combining intra-articular and ligament injections.', 'Dr. M. Rossi' ),
	);

	/**
	 * Packages: key => [title, price minor, sale minor|null, value, unit, visibility, order, excerpt, video keys].
	 * Several videos appear in more than one package (many-to-many).
	 */
	private const PACKAGES = array(
		'fundamentals' => array( 'Prolotherapy Fundamentals', 14900, null, 6, 'months', 'public', 1, 'Start here: principles, patient selection, solutions and safety.', array( 'intro', 'patient-select', 'solutions', 'safety', 'anatomy-spine' ) ),
		'spine'        => array( 'Spine Injection Techniques', 24900, null, 1, 'years', 'public', 2, 'Lumbar, sacroiliac, cervical and thoracic techniques with anatomy review.', array( 'anatomy-spine', 'lumbar', 'cervical', 'case-back', 'safety' ) ),
		'peripheral'   => array( 'Peripheral Joints Masterclass', 19900, null, 6, 'months', 'public', 3, 'Knee, shoulder, elbow, wrist and ankle.', array( 'anatomy-limbs', 'knee', 'shoulder', 'elbow-ankle', 'case-knee' ) ),
		'ultrasound'   => array( 'Ultrasound-Guided Prolotherapy', 29900, 24900, 1, 'years', 'public', 4, 'Image-guided injections for precision and safety. Launch price.', array( 'us-basics', 'us-guided', 'knee', 'shoulder' ) ),
		'complete'     => array( 'Complete Prolotherapy Course', 54900, null, 1, 'years', 'public', 5, 'Every video in the library, including all future additions to this package.', array( 'intro', 'patient-select', 'solutions', 'safety', 'anatomy-spine', 'anatomy-limbs', 'lumbar', 'cervical', 'knee', 'shoulder', 'elbow-ankle', 'us-basics', 'us-guided', 'case-back', 'case-knee' ) ),
		'cases'        => array( 'Clinical Cases Monthly', 2900, null, 1, 'months', 'public', 6, 'Short-term access to real-world case discussions.', array( 'case-back', 'case-knee' ) ),
		'workshop'     => array( 'Workshop Attendee Access', 3900, null, 3, 'months', 'hidden', 7, 'Follow-up videos for live workshop participants (direct link only).', array( 'intro', 'knee', 'case-knee' ) ),
	);

	/** Demo customers: login => [name, package keys]. */
	private const CUSTOMERS = array(
		'demo-student-1' => array( 'Demo Student One', array( 'fundamentals' ) ),
		'demo-student-2' => array( 'Demo Student Two', array( 'spine', 'peripheral' ) ),
		'demo-student-3' => array( 'Demo Student Three', array( 'complete' ) ),
	);

	/**
	 * @param array{media:bool,transcode:bool,customers:bool} $opt Options.
	 */
	public static function run( array $opt ): void {
		Storage::ensure();
		$cats   = self::categories();
		$videos = array();
		$n      = 0;
		foreach ( self::VIDEOS as $key => $v ) {
			$videos[ $key ] = self::video( $key, $v, $cats, $opt['media'] );
			WP_CLI::log( sprintf( '  video %2d/%d  #%d  %s', ++$n, count( self::VIDEOS ), $videos[ $key ], $v[0] ) );
		}
		$packages = array();
		foreach ( self::PACKAGES as $key => $p ) {
			$packages[ $key ] = self::package( $key, $p, $videos );
			WP_CLI::log( sprintf( '  package #%d  %s (%d videos)', $packages[ $key ], $p[0], count( $p[8] ) ) );
		}
		if ( $opt['customers'] ) {
			foreach ( self::CUSTOMERS as $login => $c ) {
				$uid = self::customer( $login, $c, $packages );
				WP_CLI::log( sprintf( '  customer #%d  %s → %s', $uid, $login, implode( ', ', $c[1] ) ) );
			}
		}
		if ( $opt['media'] && $opt['transcode'] ) {
			self::transcode();
		}
	}

	/** @return array<string,int> slug => term id */
	private static function categories(): array {
		$out = array();
		foreach ( self::CATEGORIES as $slug => $name ) {
			$term = term_exists( $slug, 'cp_video_category' );
			if ( ! $term ) {
				$term = wp_insert_term( $name, 'cp_video_category', array( 'slug' => $slug ) );
				if ( is_wp_error( $term ) ) {
					WP_CLI::error( $term->get_error_message() );
				}
				add_term_meta( (int) $term['term_id'], self::META, 1, true );
			}
			$out[ $slug ] = (int) $term['term_id'];
		}
		return $out;
	}

	private static function find( string $type, string $key ): int {
		$ids = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * @param array<int,mixed>   $v    Definition.
	 * @param array<string,int>  $cats Categories.
	 */
	private static function video( string $key, array $v, array $cats, bool $media ): int {
		$id = self::find( 'cp_video', $key );
		if ( ! $id ) {
			$id = (int) wp_insert_post(
				array(
					'post_type'    => 'cp_video',
					'post_status'  => 'publish',
					'post_title'   => $v[0],
					'post_excerpt' => $v[6],
					'post_content' => $v[6] . "\n\nDemo content generated by the ESP Course Platform seeder.",
					'post_author'  => get_current_user_id() ?: 1,
				),
				true
			);
			if ( ! $id ) {
				WP_CLI::error( 'Could not create video ' . $key );
			}
			update_post_meta( $id, self::META, $key );
			update_post_meta( $id, '_cp_instructor', $v[7] );
			wp_set_object_terms( $id, array( $cats[ $v[1] ] ), 'cp_video_category' );
			wp_set_object_terms( $id, array( 'demo', $v[1] ), 'cp_video_tag' );
		}
		if ( $media && ! Assets::latest( $id ) ) {
			$file = self::render( $v );
			Assets::create_from_upload( $id, $file, sanitize_title( $v[0] ) . '.mp4' );
		}
		return $id;
	}

	/**
	 * Generate a short MP4 with FFmpeg: a moving pattern, the lesson title and a tone.
	 *
	 * @param array<int,mixed> $v Definition.
	 */
	private static function render( array $v ): string {
		$h    = (int) $v[4];
		$w    = (int) round( $h * 16 / 9 / 2 ) * 2;
		$dur  = (int) $v[2];
		$tmp  = Storage::path( 'tmp/work/seed-' . wp_generate_password( 8, false ) );
		$src  = array(
			'gradients'   => "gradients=s={$w}x{$h}:speed=0.02:d={$dur}:r=30",
			'smptehdbars' => "smptehdbars=s={$w}x{$h}:d={$dur}:r=30",
			'testsrc2'    => "testsrc2=s={$w}x{$h}:d={$dur}:r=30",
			'mandelbrot'  => "mandelbrot=s={$w}x{$h}:r=30,trim=duration={$dur}",
		)[ $v[3] ] ?? "testsrc2=s={$w}x{$h}:d={$dur}:r=30";
		$font = '';
		foreach ( array( '/System/Library/Fonts/Supplemental/Arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf', '/usr/share/fonts/dejavu/DejaVuSans.ttf', '/usr/share/fonts/TTF/DejaVuSans.ttf' ) as $f ) {
			if ( is_readable( $f ) ) {
				$font = $f;
				break;
			}
		}
		$vf = 'format=yuv420p';
		if ( $font ) {
			file_put_contents( $tmp . '.txt', $v[0] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$size = (int) round( $h / 16 );
			$vf   = "drawbox=x=0:y=ih*0.72:w=iw:h=ih*0.2:color=black@0.6:t=fill,drawtext=fontfile={$font}:textfile={$tmp}.txt:fontcolor=white:fontsize={$size}:x=(w-text_w)/2:y=h*0.76,"
				. "drawtext=fontfile={$font}:text='%{pts\\:hms}':fontcolor=white@0.85:fontsize=" . (int) round( $size * 0.6 ) . ':x=(w-text_w)/2:y=h*0.86,format=yuv420p';
		}
		$args = array( Transcoder::ffmpeg(), '-hide_banner', '-loglevel', 'error', '-y', '-f', 'lavfi', '-i', $src, '-f', 'lavfi', '-i', 'sine=frequency=' . (int) $v[5] . ':duration=' . $dur, '-vf', $vf, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-c:a', 'aac', '-b:a', '96k', '-shortest', '-movflags', '+faststart', $tmp . '.mp4' );
		$r    = Transcoder::run( $args, 300 );
		if ( is_file( $tmp . '.txt' ) ) {
			wp_delete_file( $tmp . '.txt' );
		}
		if ( 0 !== $r['code'] || ! is_file( $tmp . '.mp4' ) ) {
			WP_CLI::error( 'FFmpeg failed: ' . trim( (string) ( $r['err'] ?? $r['out'] ?? '' ) ) );
		}
		return $tmp . '.mp4';
	}

	/**
	 * @param array<int,mixed>  $p      Definition.
	 * @param array<string,int> $videos Video ids.
	 */
	private static function package( string $key, array $p, array $videos ): int {
		$id = self::find( 'cp_package', $key );
		if ( ! $id ) {
			$list = implode( '', array_map( static fn( $k ) => '<li>' . esc_html( self::VIDEOS[ $k ][0] ) . '</li>', $p[8] ) );
			$id   = (int) wp_insert_post(
				array(
					'post_type'    => 'cp_package',
					'post_status'  => 'publish',
					'post_title'   => $p[0],
					'post_excerpt' => $p[7],
					'post_content' => '<p>' . esc_html( $p[7] ) . '</p><h3>What you will learn</h3><ul>' . $list . '</ul><p><em>Demo package created by the seeder.</em></p>',
					'menu_order'   => (int) $p[6],
				),
				true
			);
			if ( ! $id ) {
				WP_CLI::error( 'Could not create package ' . $key );
			}
			update_post_meta( $id, self::META, $key );
		}
		update_post_meta( $id, '_cp_price_minor', (int) $p[1] );
		null === $p[2] ? delete_post_meta( $id, '_cp_sale_price_minor' ) : update_post_meta( $id, '_cp_sale_price_minor', (int) $p[2] );
		update_post_meta( $id, '_cp_currency', (string) Settings::get( 'general.currency', 'EUR' ) );
		update_post_meta( $id, '_cp_tax_class', 'standard' );
		update_post_meta( $id, '_cp_duration_value', (int) $p[3] );
		update_post_meta( $id, '_cp_duration_unit', (string) $p[4] );
		update_post_meta( $id, '_cp_visibility', (string) $p[5] );
		Packages::set_videos( $id, array_map( static fn( $k ) => $videos[ $k ], $p[8] ) );
		// Use the first video's thumbnail as the package image once it exists.
		if ( ! has_post_thumbnail( $id ) ) {
			$thumb = get_post_thumbnail_id( $videos[ $p[8][0] ] );
			if ( $thumb ) {
				set_post_thumbnail( $id, $thumb );
			}
		}
		return $id;
	}

	/**
	 * @param array<int,mixed>  $c        Definition.
	 * @param array<string,int> $packages Package ids.
	 */
	private static function customer( string $login, array $c, array $packages ): int {
		$user = get_user_by( 'login', $login );
		if ( ! $user ) {
			$uid = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_pass'    => wp_generate_password( 24 ),
					'user_email'   => $login . '@example.invalid',
					'display_name' => $c[0],
					'first_name'   => $c[0],
					'role'         => 'cp_customer',
				)
			);
			if ( is_wp_error( $uid ) ) {
				WP_CLI::error( $uid->get_error_message() );
			}
			update_user_meta( $uid, self::META, 1 );
		} else {
			$uid = (int) $user->ID;
		}
		foreach ( $c[1] as $key ) {
			$pkg = Packages::get( $packages[ $key ] );
			if ( $pkg && ! Entitlements::current_expiry( $uid, $pkg['id'] ) ) {
				Entitlements::grant_complimentary( $uid, $pkg['id'], $pkg['duration_value'], $pkg['duration_unit'], 'Demo seed data', get_current_user_id() ?: 1 );
			}
		}
		return (int) $uid;
	}

	/** Process queued transcodes for seeded videos now (CLI). */
	private static function transcode(): void {
		WP_CLI::log( 'Transcoding seeded videos (FFmpeg)…' );
		while ( $job = \ESP\CoursePlatform\Support\Jobs::claim( array( 'transcode' ), 'seeder:' . getmypid(), 3600 ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			$t0 = microtime( true );
			$ok = \ESP\CoursePlatform\Support\Jobs::run( $job );
			$a  = Assets::get( (int) $job['object_id'] );
			WP_CLI::log( sprintf( '  %s  %s (%.1fs)', $ok ? 'ready ' : 'FAILED', get_the_title( (int) ( $a['video_id'] ?? 0 ) ), microtime( true ) - $t0 ) );
		}
		// Packages created before thumbnails existed: attach them now.
		foreach ( self::PACKAGES as $key => $p ) {
			$id = self::find( 'cp_package', $key );
			$v  = self::find( 'cp_video', $p[8][0] );
			if ( $id && $v && ! has_post_thumbnail( $id ) && get_post_thumbnail_id( $v ) ) {
				set_post_thumbnail( $id, get_post_thumbnail_id( $v ) );
			}
		}
		\ESP\CoursePlatform\Support\Jobs::run_light( 50, 60 );
	}

	/** Remove everything the seeder created. */
	public static function reset(): void {
		global $wpdb;
		$n = array( 'videos' => 0, 'packages' => 0, 'customers' => 0, 'categories' => 0 );
		foreach ( array( 'cp_package' => 'packages', 'cp_video' => 'videos' ) as $type => $label ) {
			$ids = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => self::META ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			foreach ( $ids as $id ) {
				$thumb = (int) get_post_thumbnail_id( $id );
				if ( 'cp_package' === $type ) {
					$wpdb->delete( Schema::table( 'package_videos' ), array( 'package_id' => $id ) );
					$wpdb->delete( Schema::table( 'entitlements' ), array( 'package_id' => $id, 'source' => 'complimentary' ) );
				} elseif ( $thumb && get_post_meta( $thumb, '_cp_thumb_source', true ) ) {
					wp_delete_attachment( $thumb, true );
				}
				wp_delete_post( $id, true );
				++$n[ $label ];
			}
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( get_users( array( 'meta_key' => self::META, 'fields' => 'ID' ) ) as $uid ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			foreach ( array( 'entitlements', 'playback_sessions', 'watch_progress' ) as $t ) {
				$wpdb->delete( Schema::table( $t ), array( 'user_id' => (int) $uid ) );
			}
			wp_delete_user( (int) $uid );
			++$n['customers'];
		}
		foreach ( get_terms( array( 'taxonomy' => 'cp_video_category', 'hide_empty' => false, 'meta_key' => self::META ) ) as $term ) { // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			wp_delete_term( $term->term_id, 'cp_video_category' );
			++$n['categories'];
		}
		WP_CLI::success( sprintf( 'Removed %d videos, %d packages, %d demo customers, %d categories.', $n['videos'], $n['packages'], $n['customers'], $n['categories'] ) );
	}
}
