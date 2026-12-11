<?php
/**
 * System status / hosting readiness gate.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Media\Transcoder;
use ESP\CoursePlatform\Payments\PayPalClient;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;
use ESP\CoursePlatform\Support\Storage;
use ESP\CoursePlatform\Support\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Each check: [label, ok(bool|null), detail]. null = unknown / needs manual check.
 */
final class Status {

	/** @return array<int,array{0:string,1:bool|null,2:string,3:bool}> label, ok, detail, blocks production */
	public static function checks(): array {
		global $wpdb;
		$c = array();
		$c[] = array( 'PHP ≥ 8.1', version_compare( PHP_VERSION, '8.1', '>=' ), PHP_VERSION, true );
		$c[] = array( 'HTTPS', is_ssl() || str_starts_with( home_url(), 'https://' ), home_url(), true );
		$db  = $wpdb->db_server_info();
		$c[] = array( 'Database', ! str_contains( $db, 'sqlite' ), $db . ( str_contains( $db, 'sqlite' ) ? ' — local SQLite; use MySQL/MariaDB (InnoDB) in production' : '' ), true );
		$c[] = array( 'Schema version', (int) get_option( Schema::OPTION ) === Schema::VERSION, (string) get_option( Schema::OPTION ), true );
		$root    = Storage::root();
		$allowed = Storage::basedir_allows();
		$c[] = array( 'Private storage allowed by open_basedir', $allowed, $allowed ? $root : $root . ' is outside open_basedir (' . ini_get( 'open_basedir' ) . '). Add it to open_basedir or choose a directory inside it that the web server does not serve.', true );
		$c[] = array( 'Private storage writable', $allowed && is_dir( $root ) && is_writable( $root ), $root, true );
		if ( Storage::is_outside_webroot() || ! $allowed ) {
			$c[] = array( 'Private storage outside web root', Storage::is_outside_webroot(), $root, true );
		} else {
			// Inside uploads/wp-content: allowed only when the web server refuses every file there.
			$probe = Storage::web_probe();
			$c[]   = array(
				'Private storage blocked from the web (live check)',
				null === $probe['exposed'] ? null : ! $probe['exposed'],
				null === $probe['exposed']
					? $root . ' is inside the website and the site could not call itself (' . $probe['detail'] . '). Open ' . Storage::public_url() . '/.htaccess in a private window: it must NOT load (403).'
					: ( $probe['exposed']
						? 'EXPOSED: ' . $root . ' can be downloaded (' . $probe['detail'] . '). The web server ignores its .htaccess (NGINX, or AllowOverride None). Move it outside the website folder.'
						: $root . ' is inside the website but refused to browsers (' . $probe['detail'] . ').' ),
				true
			);
		}
		try {
			if ( ! $allowed ) {
				throw new \RuntimeException( 'Not reachable from this PHP.' );
			}
			Storage::secret();
			$c[] = array( 'Media signing secret', true, 'secret/media.key', true );
		} catch ( \Throwable $e ) {
			$c[] = array( 'Media signing secret', false, $e->getMessage(), true );
		}
		// FFmpeg runs only in the CLI worker. The web request never executes binaries:
		// the worker records what it found on its host (see Cli\Command::worker).
		$info = (array) get_option( 'espcp_worker_info', array() );
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$info = self::probe();
		}
		$basic = \ESP\CoursePlatform\Media\BasicHosting::enabled();
		if ( $basic ) {
			$c[] = array( 'Basic hosting (no FFmpeg)', null, 'ON: videos play as the original file, sent by PHP after the login/package/cookie checks. No conversion, encryption or quality levels. Untick in Streaming & Security once FFmpeg and NGINX/mod_xsendfile are available.', false );
			$c[] = array( 'FFmpeg / ffprobe', null, 'skipped (Basic hosting)', false );
			$last = (int) get_option( 'espcp_worker_seen', 0 );
			$c[]  = array( 'Video worker heartbeat', null, 'not needed (Basic hosting)' . ( $last ? '; last seen ' . human_time_diff( $last ) . ' ago' : '' ), false );
		} else {
			$c[] = array( 'FFmpeg (worker host)', ! empty( $info['ffmpeg'] ), $info['ffmpeg'] ?? 'Unknown until the worker runs once (`wp course-platform worker --once`).', true );
			$c[] = array( 'ffprobe (worker host)', ! empty( $info['ffprobe'] ), $info['ffprobe'] ?? '', true );
			$last = (int) get_option( 'espcp_worker_seen', 0 );
			$c[] = array( 'Video worker heartbeat', $last > time() - 15 * MINUTE_IN_SECONDS, $last ? human_time_diff( $last ) . ' ago' : 'never — run `wp course-platform worker` from cron/systemd', true );
		}
		$cron = wp_next_scheduled( \ESP\CoursePlatform\Plugin::CRON_FREQUENT );
		$c[] = array( 'Scheduled tasks', (bool) $cron, $cron ? 'next ' . human_time_diff( $cron ) : 'not scheduled', true );
		$c[] = array( 'Dompdf', class_exists( '\Dompdf\Dompdf' ), class_exists( '\Dompdf\Dompdf' ) ? 'installed' : 'missing vendor', true );
		$c[] = array( 'PayPal credentials', PayPalClient::configured(), PayPalClient::environment(), true );
		$c[] = array( 'PayPal webhook ID', '' !== (string) Settings::get( 'paypal.webhook_id' ), '', true );
		$c[] = array( 'PayPal merchant ID check', '' !== (string) Settings::get( 'paypal.merchant_id' ), __( 'Recommended: verifies payments reached your account.', 'esp-course-platform' ), false );
		$c[] = array( 'Live payments', 'live' === PayPalClient::environment() ? true : null, 'live' === PayPalClient::environment() ? 'LIVE' : 'Sandbox (switch only after approval)', false );
		$rules = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . Schema::table( 'tax_rules' ) . ' WHERE active = 1' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$c[] = array( 'Tax rules configured', $rules > 0 || ! Settings::get( 'tax.enabled' ), $rules . ' active', true );
		$c[] = array( 'Invoice seller details', '' !== (string) Settings::get( 'invoice.legal_name' ) && '' !== (string) Settings::get( 'invoice.address' ), (string) Settings::get( 'invoice.legal_name' ), true );
		$smtp = has_action( 'phpmailer_init' ) || class_exists( '\WPMailSMTP\Core' ) || defined( 'FLUENTMAIL' ) || function_exists( 'fluentSmtpInit' );
		$c[] = array( 'SMTP configured', $smtp ? true : null, $smtp ? 'mailer hook detected' : 'No SMTP plugin detected; wp_mail uses PHP mail(). Send a test email.', true );
		$c[] = array( 'Development PHP media delivery off', ! \ESP\CoursePlatform\Media\DevDelivery::dev_flag(), \ESP\CoursePlatform\Media\DevDelivery::dev_flag() ? 'ON: PHP is streaming media. Turn off and choose a Media delivery method (NGINX, Apache mod_xsendfile or PHP) or Basic hosting.' : 'off', true );
		if ( $basic ) {
			$c[] = array( 'Protected media delivery', null, 'PHP (Basic hosting). Media URL ' . Token::media_base_url() . ' — without a cookie a video URL must return 401.', false );
		} elseif ( \ESP\CoursePlatform\Media\DevDelivery::php_method() ) {
			$probe = \ESP\CoursePlatform\Media\ApacheDelivery::probe();
			$c[]   = array( 'Protected media delivery', null, 'PHP (shared hosting, .htaccess only). No web-server config needed; fine for a small audience. Media URL ' . Token::media_base_url() . '.', false );
			$c[]   = array( 'Protected media delivery (live check)', 401 === $probe['code'] ? true : ( 0 === $probe['code'] ? null : false ), Token::media_base_url() . '/… → ' . ( 401 === $probe['code'] ? 'media requests are checked (401 without a cookie, as expected)' : ( 0 === $probe['code'] ? 'the site could not call itself (' . $probe['detail'] . '); test a video URL in a private window: it must not play' : 'HTTP ' . $probe['code'] . ': expected 401. Check that the WordPress rules are in .htaccess (Settings → Permalinks → Save).' ) ), true );
		} elseif ( \ESP\CoursePlatform\Media\ApacheDelivery::enabled() ) {
			$ad  = \ESP\CoursePlatform\Media\ApacheDelivery::class;
			$c[] = array( 'Apache: .htaccess media rule', $ad::has_block(), $ad::has_block() ? 'present (above the WordPress rules)' : 'missing — save Streaming & Security again, or add it by hand (setup guide, Part F)', true );
			$c[] = array( 'Apache: gateway config file', is_readable( $ad::config_file() ), $ad::config_file(), false );
			$mods = function_exists( 'apache_get_modules' ) ? apache_get_modules() : null;
			if ( is_array( $mods ) ) {
				$c[] = array( 'Apache: mod_xsendfile loaded', in_array( 'mod_xsendfile', $mods, true ), in_array( 'mod_xsendfile', $mods, true ) ? 'yes' : 'not loaded — install it (e.g. apt install libapache2-mod-xsendfile)', true );
			}
			$probe = $ad::probe();
			$c[]   = array( 'Protected media delivery (live check)', $probe['ok'], Token::media_base_url() . '/… → ' . $probe['detail'] . '. Also run a real playback test (setup guide, Part F).', true );
		} else {
			$soft = strtolower( (string) ( $_SERVER['SERVER_SOFTWARE'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			if ( str_contains( $soft, 'apache' ) && ! str_contains( $soft, 'nginx' ) && ! defined( 'WP_CLI' ) ) {
				// Behind ea-nginx/another proxy Apache still reports itself, so this is a prompt, not a blocker.
				$c[] = array( 'Web server matches delivery method', null, 'This site reports Apache, but the media delivery method is NGINX. If there is no NGINX in front of Apache, switch Streaming & Security → Media delivery method to "Apache 2 with mod_xsendfile" (Part F) or, when the server config cannot be changed, "PHP (shared hosting, .htaccess only)" (Part H).', false );
			}
			$c[] = array( 'Protected media delivery (web server)', null, sprintf( 'NGINX auth_request. Media URL %s. Verify with the bypass tests in docs/SECURITY_TESTS.md (expect 401/403 without a cookie).', Token::media_base_url() ), true );
		}
		return $c;
	}

	/** Probe FFmpeg on this host (CLI only). @return array<string,string|null> */
	public static function probe(): array {
		return array(
			'ffmpeg'  => self::version( Transcoder::ffmpeg() ),
			'ffprobe' => self::version( Transcoder::ffprobe() ),
			'host'    => (string) gethostname(),
			'at'      => gmdate( 'c' ),
		);
	}

	private static function version( string $bin ): ?string {
		if ( ! function_exists( 'proc_open' ) ) {
			return null;
		}
		$r = Transcoder::run( array( $bin, '-version' ), 10 );
		return 0 === $r['code'] ? strtok( $r['out'], "\n" ) : null;
	}

	/** Short list of blocking problems for the dashboard. @return string[] */
	public static function problems(): array {
		$out = array();
		foreach ( self::checks() as $c ) {
			if ( false === $c[1] && $c[3] ) {
				$out[] = $c[0] . ( $c[2] ? ': ' . $c[2] : '' );
			}
		}
		return $out;
	}

	public static function render(): void {
		if ( ! current_user_can( 'cp_manage_settings' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		global $wpdb;
		echo '<div class="wrap espcp-wrap"><h1>' . esc_html__( 'System status', 'esp-course-platform' ) . '</h1>';
		Actions::notices();
		echo '<p class="description">' . esc_html__( 'Production stays blocked until every required check passes. Unknown (?) items need a manual check on the server.', 'esp-course-platform' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Check', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Result', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Detail', 'esp-course-platform' ) . '</th></tr></thead><tbody>';
		foreach ( self::checks() as $c ) {
			$icon = true === $c[1] ? '<span class="espcp-ok">✓ OK</span>' : ( false === $c[1] ? '<span class="espcp-bad">✗ ' . ( $c[3] ? esc_html__( 'Blocks production', 'esp-course-platform' ) : esc_html__( 'Recommended', 'esp-course-platform' ) ) . '</span>' : '<span class="espcp-unknown">? ' . esc_html__( 'Check manually', 'esp-course-platform' ) . '</span>' );
			echo '<tr><td>' . esc_html( $c[0] ) . '</td><td>' . $icon . '</td><td>' . esc_html( $c[2] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table>';
		echo '<h2>' . esc_html__( 'Storage use', 'esp-course-platform' ) . '</h2><p>';
		foreach ( array( 'sources', 'hls', 'invoices' ) as $d ) {
			echo esc_html( $d . ': ' . size_format( Storage::size( $d ) ) ) . '<br>';
		}
		$free = Storage::basedir_allows() ? @disk_free_space( Storage::root() ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		echo esc_html( 'Free disk: ' . ( $free ? size_format( $free ) : 'unknown' ) ) . '</p>';

		echo '<h2>' . esc_html__( 'Background jobs', 'esp-course-platform' ) . '</h2>';
		$t    = Schema::table( 'jobs' );
		$jobs = $wpdb->get_results( "SELECT * FROM {$t} WHERE status <> 'done' ORDER BY id DESC LIMIT 30", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_run_jobs' ), 'espcp_run_jobs' ) ) . '">' . esc_html__( 'Run light jobs now (PDF, email)', 'esp-course-platform' ) . '</a></p>';
		echo '<table class="widefat striped"><thead><tr><th>ID</th><th>' . esc_html__( 'Type', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Object', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Status', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Attempts', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Run after', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Last error', 'esp-course-platform' ) . '</th><th></th></tr></thead><tbody>';
		if ( ! $jobs ) {
			echo '<tr><td colspan="8">' . esc_html__( 'Queue is empty.', 'esp-course-platform' ) . '</td></tr>';
		}
		foreach ( $jobs as $j ) {
			$retry = 'failed' === $j['status'] ? '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_retry_job&id=' . (int) $j['id'] ), 'espcp_retry_job' ) ) . '">' . esc_html__( 'Retry', 'esp-course-platform' ) . '</a>' : '';
			echo '<tr><td>' . (int) $j['id'] . '</td><td>' . esc_html( $j['type'] ) . '</td><td>' . (int) $j['object_id'] . '</td><td>' . Menu::pill( $j['status'] ) . '</td><td>' . (int) $j['attempts'] . '/' . (int) $j['max_attempts'] . '</td><td>' . Menu::date( $j['run_after'] ) . '</td><td><code class="espcp-code">' . esc_html( (string) $j['last_error'] ) . '</code></td><td>' . $retry . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</tbody></table></div>';
	}
}
