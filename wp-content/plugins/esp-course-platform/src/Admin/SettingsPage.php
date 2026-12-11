<?php
/**
 * Settings screens: Tax, Invoice, PayPal, Streaming & Security, Email, General.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Billing\Tax;
use ESP\CoursePlatform\Payments\PayPalClient;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Declarative fields, saved through one nonce-protected handler.
 */
final class SettingsPage {

	/** Streaming fields that Basic hosting (no FFmpeg) doesn't use. */
	private const BASIC_HIDDEN = array(
		'stream.delivery',
		'stream.media_base_url',
		'stream.dev_php_delivery',
		'media.ffmpeg_path',
		'media.ffprobe_path',
		'media.threads',
		'media.timeout_s',
		'media.segment_s',
		'media.thumb_count',
	);

	/**
	 * @return array<string,array{0:string,1:string,2:array<int|string,mixed>,3:string}>
	 */
	public static function fields( string $group ): array {
		$cur  = array_combine( array_keys( Money::CURRENCIES ), array_keys( Money::CURRENCIES ) );
		$sets = array(
			'tax'       => array(
				'tax.enabled'                 => array( __( 'Calculate tax', 'esp-course-platform' ), 'checkbox', array(), '' ),
				'tax.prices_include_tax'      => array( __( 'Package prices include tax', 'esp-course-platform' ), 'checkbox', array(), __( 'When on, the package price is the gross price and tax is extracted from it.', 'esp-course-platform' ) ),
				'tax.seller_country'          => array( __( 'Seller country (ISO-2)', 'esp-course-platform' ), 'text', array(), __( 'Recorded on every order for audit. Not used to guess rates.', 'esp-course-platform' ) ),
				'tax.jurisdiction_label'      => array( __( 'Tax registration / scheme', 'esp-course-platform' ), 'text', array(), __( 'For example “IT VAT” or “EU OSS”. Printed in order snapshots.', 'esp-course-platform' ) ),
				'tax.rounding'                => array( __( 'Rounding', 'esp-course-platform' ), 'select', array( 'half_up' => 'Half up (per tax component)', 'half_even' => 'Half even (banker’s)', 'down' => 'Down' ), '' ),
				'tax.require_billing_address' => array( __( 'Require full billing address', 'esp-course-platform' ), 'checkbox', array(), '' ),
				'tax.classes'                 => array( __( 'Tax classes (one per line)', 'esp-course-platform' ), 'textarea', array(), '' ),
			),
			'invoice'   => array(
				'invoice.legal_name'      => array( __( 'Legal name', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.trading_name'    => array( __( 'Trading name', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.logo_id'         => array( __( 'Logo (Media Library ID, PNG/JPG)', 'esp-course-platform' ), 'number', array(), '' ),
				'invoice.address'         => array( __( 'Address', 'esp-course-platform' ), 'textarea', array(), '' ),
				'invoice.email'           => array( __( 'Contact email', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.phone'           => array( __( 'Phone', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.tax_id'          => array( __( 'Tax / VAT ID', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.registration_id' => array( __( 'Company registration number', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.prefix'          => array( __( 'Invoice number prefix', 'esp-course-platform' ), 'text', array(), __( '{Y} = year, {m} = month. A new prefix starts a new sequence.', 'esp-course-platform' ) ),
				'invoice.padding'         => array( __( 'Number padding (digits)', 'esp-course-platform' ), 'number', array(), '' ),
				'invoice.credit_prefix'   => array( __( 'Credit note prefix', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.date_format'     => array( __( 'Date format (PHP)', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.terms'           => array( __( 'Terms / notes', 'esp-course-platform' ), 'textarea', array(), '' ),
				'invoice.footer'          => array( __( 'Footer', 'esp-course-platform' ), 'text', array(), '' ),
				'invoice.attach_pdf'      => array( __( 'Attach PDF to invoice email', 'esp-course-platform' ), 'checkbox', array(), '' ),
			),
			'paypal'    => array(
				'paypal.environment'           => array( __( 'Environment', 'esp-course-platform' ), 'select', array( 'sandbox' => 'Sandbox (testing)', 'live' => 'Live' ), __( 'Live is used only when “Live payments approved” is also ticked.', 'esp-course-platform' ) ),
				'paypal.live_approved'         => array( __( 'Live payments approved', 'esp-course-platform' ), 'checkbox', array(), __( 'Tick only after sandbox tests pass and the business has approved going live.', 'esp-course-platform' ) ),
				'paypal.client_id'             => array( __( 'Client ID', 'esp-course-platform' ), 'text', array(), '' ),
				'paypal.client_secret'         => array( __( 'Client secret', 'esp-course-platform' ), 'secret', array(), __( 'Stored encrypted; never shown again. Prefer the ESPCP_PAYPAL_CLIENT_SECRET constant in wp-config.php.', 'esp-course-platform' ) ),
				'paypal.webhook_id'            => array( __( 'Webhook ID', 'esp-course-platform' ), 'text', array(), '' ),
				'paypal.merchant_id'           => array( __( 'Merchant (payer) ID', 'esp-course-platform' ), 'text', array(), __( 'Used to verify that payments went to your account.', 'esp-course-platform' ) ),
				'paypal.brand_name'            => array( __( 'Brand name on PayPal', 'esp-course-platform' ), 'text', array(), '' ),
				'paypal.partial_refund_policy' => array( __( 'Partial refunds', 'esp-course-platform' ), 'select', array( 'keep_access' => 'Keep access', 'revoke' => 'Revoke access' ), '' ),
				'paypal.dispute_policy'        => array( __( 'When a dispute opens', 'esp-course-platform' ), 'select', array( 'flag' => 'Flag the order only', 'suspend' => 'Suspend access' ), '' ),
			),
			'streaming' => array(
				'stream.basic_hosting'         => array( __( 'Basic hosting (no FFmpeg)', 'esp-course-platform' ), 'checkbox', array(), __( 'For servers without FFmpeg and without NGINX / mod_xsendfile. Uploads are ready immediately and play as the original file (upload MP4 H.264 or WebM). Login, package access, session limits and the watermark still apply. Skipped: conversion, encryption, quality levels. PHP sends the video, so this suits small audiences. When FFmpeg is available, untick and run: wp course-platform convert-originals', 'esp-course-platform' ) ),
				'stream.delivery'              => array( __( 'Media delivery method', 'esp-course-platform' ), 'select', array( 'nginx' => 'NGINX auth_request', 'xsendfile' => 'Apache 2 with mod_xsendfile', 'php' => 'PHP (shared hosting, .htaccess only)' ), __( 'How protected video files are sent after the plugin checks the access cookie. NGINX / Apache mod_xsendfile need web-server config (setup guide, Parts E and F). PHP needs no server config: WordPress\'s own .htaccess routes /cp-media to PHP, which checks the cookie and sends the encrypted segments (setup guide, Part H). Fine for a small audience; use NGINX or mod_xsendfile for heavy traffic.', 'esp-course-platform' ) ),
				'stream.media_base_url'        => array( __( 'Media base URL', 'esp-course-platform' ), 'text', array(), __( 'Where the web server serves protected HLS, e.g. https://example.com/cp-media. Leave empty for /cp-media on this site.', 'esp-course-platform' ) ),
				'stream.token_ttl'             => array( __( 'Token lifetime (seconds)', 'esp-course-platform' ), 'number', array(), __( '60–3600. Default 300. Never longer than the customer’s access.', 'esp-course-platform' ) ),
				'stream.heartbeat_s'           => array( __( 'Heartbeat (seconds)', 'esp-course-platform' ), 'number', array(), '30–60' ),
				'stream.max_sessions'          => array( __( 'Concurrent streams per account', 'esp-course-platform' ), 'number', array(), '' ),
				'stream.session_policy'        => array( __( 'When the limit is reached', 'esp-course-platform' ), 'select', array( 'replace_oldest' => 'Stop the oldest stream', 'deny_new' => 'Refuse the new stream' ), '' ),
				'stream.stale_after_s'         => array( __( 'Session is stale after (seconds)', 'esp-course-platform' ), 'number', array(), '' ),
				'stream.rate_playback_per_min' => array( __( 'Playback starts per minute (rate limit)', 'esp-course-platform' ), 'number', array(), '' ),
				'stream.dev_php_delivery'      => array( __( 'Development: serve media through PHP', 'esp-course-platform' ), 'checkbox', array(), __( 'Only for local sites without NGINX (e.g. WordPress Studio). Same token checks, but PHP streams the files. Never enable in production: it blocks the go-live check.', 'esp-course-platform' ) ),
				'stream.watermark'             => array( __( 'Moving customer watermark', 'esp-course-platform' ), 'checkbox', array(), __( 'Deterrent overlay only; it cannot prevent screen recording.', 'esp-course-platform' ) ),
				'media.ffmpeg_path'            => array( __( 'FFmpeg path', 'esp-course-platform' ), 'text', array(), __( 'Empty = auto-detect.', 'esp-course-platform' ) ),
				'media.ffprobe_path'           => array( __( 'ffprobe path', 'esp-course-platform' ), 'text', array(), '' ),
				'media.threads'                => array( __( 'FFmpeg threads', 'esp-course-platform' ), 'number', array(), '' ),
				'media.timeout_s'              => array( __( 'Processing timeout (seconds)', 'esp-course-platform' ), 'number', array(), '' ),
				'media.segment_s'              => array( __( 'HLS segment length (seconds)', 'esp-course-platform' ), 'number', array(), '' ),
				'media.thumb_count'            => array( __( 'Thumbnail choices', 'esp-course-platform' ), 'number', array(), '' ),
				'storage.max_upload_mb'        => array( __( 'Maximum upload (MB)', 'esp-course-platform' ), 'number', array(), '' ),
				'storage.allowed_types'        => array( __( 'Allowed video types', 'esp-course-platform' ), 'text', array(), 'mp4, mov, m4v, webm, mkv' ),
			),
			'email'     => array(
				'email.from_name'     => array( __( 'From name', 'esp-course-platform' ), 'text', array(), '' ),
				'email.from_address'  => array( __( 'From address', 'esp-course-platform' ), 'text', array(), __( 'Must be allowed by your SMTP provider.', 'esp-course-platform' ) ),
				'email.send_purchase' => array( __( 'Purchase confirmation', 'esp-course-platform' ), 'checkbox', array(), '' ),
				'email.send_expiry'   => array( __( 'Expiry reminders and notices', 'esp-course-platform' ), 'checkbox', array(), '' ),
				'email.reminder_days' => array( __( 'Remind this many days before expiry', 'esp-course-platform' ), 'text', array(), __( 'Comma-separated, e.g. 7,1', 'esp-course-platform' ) ),
				'email.send_refund'   => array( __( 'Refund notification', 'esp-course-platform' ), 'checkbox', array(), '' ),
			),
			'general'   => array(
				'general.currency'                 => array( __( 'Default currency', 'esp-course-platform' ), 'select', $cur, '' ),
				'general.allow_registration'       => array( __( 'Allow customer registration', 'esp-course-platform' ), 'checkbox', array(), '' ),
				'general.content_policy'           => array( __( 'Package content policy', 'esp-course-platform' ), 'select', array( 'current' => 'Buyers see the current video list (default)' ), __( 'Agreed with the client: changes to a package apply to existing buyers. Admins are warned before saving.', 'esp-course-platform' ) ),
				'storage.private_dir'              => array( __( 'Private storage directory', 'esp-course-platform' ), 'text', array(), __( 'Full server path. Best outside the web root. Inside it (e.g. …/wp-content/uploads/esp-cp-private) works on Apache/LiteSpeed only: the plugin writes a deny-all .htaccess there and System Status checks that browsers get 403. Move existing files yourself when changing this. The ESPCP_PRIVATE_DIR constant overrides it.', 'esp-course-platform' ) ),
				'general.delete_data_on_uninstall' => array( __( 'Delete all data on uninstall', 'esp-course-platform' ), 'checkbox', array(), __( 'Destructive: drops orders, invoices and access records when the plugin is deleted.', 'esp-course-platform' ) ),
			),
		);
		return $sets[ $group ] ?? array();
	}

	/** Capability per group (finance settings are separate from course settings). */
	private static function cap( string $group ): string {
		return in_array( $group, array( 'tax', 'invoice', 'paypal' ), true ) ? 'cp_manage_finance' : 'cp_manage_settings';
	}

	private static function save( string $group ): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['espcp_group'] ) || $group !== $_POST['espcp_group'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}
		if ( ! current_user_can( self::cap( $group ) ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		check_admin_referer( 'espcp_settings_' . $group );
		$values = array();
		$errors = array();
		foreach ( self::fields( $group ) as $key => $f ) {
			if ( Settings::is_constant( $key ) ) {
				continue;
			}
			$name = str_replace( '.', '__', $key );
			$raw  = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			switch ( $f[1] ) {
				case 'checkbox':
					$values[ $key ] = $raw ? 1 : 0;
					break;
				case 'number':
					$values[ $key ] = absint( $raw );
					break;
				case 'textarea':
					$values[ $key ] = sanitize_textarea_field( (string) $raw );
					break;
				case 'select':
					$values[ $key ] = array_key_exists( (string) $raw, $f[2] ) ? (string) $raw : Settings::defaults()[ $key ];
					break;
				default:
					$values[ $key ] = sanitize_text_field( (string) $raw );
			}
		}
		foreach ( array( 'paypal.client_id' => __( 'Client ID', 'esp-course-platform' ), 'paypal.client_secret' => __( 'Client secret', 'esp-course-platform' ) ) as $k => $label ) {
			if ( isset( $values[ $k ] ) && '' !== $values[ $k ] ) {
				$values[ $k ] = trim( (string) $values[ $k ] );
				if ( ! preg_match( '/^[A-Za-z0-9_-]{20,}$/', $values[ $k ] ) ) {
					/* translators: %s: field name. */
					$errors[] = sprintf( __( '%s not saved: paste only the value from the PayPal app (no labels, spaces or other text).', 'esp-course-platform' ), $label );
					unset( $values[ $k ] );
				}
			}
		}
		if ( isset( $values['stream.media_base_url'] ) && '' !== $values['stream.media_base_url'] ) {
			$values['stream.media_base_url'] = esc_url_raw( $values['stream.media_base_url'] );
		}
		if ( isset( $values['tax.seller_country'] ) ) {
			$values['tax.seller_country'] = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', $values['tax.seller_country'] ), 0, 2 ) );
		}
		if ( isset( $values['stream.token_ttl'] ) ) {
			$values['stream.token_ttl'] = max( 60, min( 3600, $values['stream.token_ttl'] ) );
		}
		if ( isset( $values['stream.heartbeat_s'] ) ) {
			$values['stream.heartbeat_s'] = max( 30, min( 60, $values['stream.heartbeat_s'] ) );
		}
		if ( isset( $values['stream.max_sessions'] ) ) {
			$values['stream.max_sessions'] = max( 1, min( 10, $values['stream.max_sessions'] ) );
		}
		if ( isset( $values['storage.private_dir'] ) && '' !== $values['storage.private_dir'] && ! str_starts_with( $values['storage.private_dir'], '/' ) ) {
			$errors[] = __( 'The private directory must be an absolute path.', 'esp-course-platform' );
			unset( $values['storage.private_dir'] );
		}
		if ( isset( $values['paypal.environment'] ) && 'live' === $values['paypal.environment'] && empty( $values['paypal.live_approved'] ) ) {
			$errors[] = __( 'Live is selected but not approved, so PayPal stays in sandbox.', 'esp-course-platform' );
		}
		$changed = array();
		foreach ( $values as $k => $v ) {
			if ( in_array( $k, Settings::SECRETS, true ) ) {
				if ( '' !== $v ) {
					$changed[ $k ] = '[updated]';
				}
				continue;
			}
			if ( (string) Settings::get( $k ) !== (string) $v ) {
				$changed[ $k ] = $v;
			}
		}
		$old_root = \ESP\CoursePlatform\Support\Storage::root();
		Settings::update( $values );
		if ( array_key_exists( 'storage.private_dir', $changed ) ) {
			Settings::flush();
			$storage = \ESP\CoursePlatform\Support\Storage::class;
			$ok      = $storage::ensure();
			$probe   = $ok ? $storage::web_probe( true ) : array( 'exposed' => null );
			$msg     = $ok ? sprintf( /* translators: %s: path */ __( 'Private storage is now %s.', 'esp-course-platform' ), $storage::root() ) : __( 'The private storage folder could not be created or is not writable.', 'esp-course-platform' );
			if ( true === $probe['exposed'] ) {
				$msg .= ' ' . __( 'WARNING: browsers can download files from it (the web server ignores .htaccess). Choose a folder outside the website.', 'esp-course-platform' );
			}
			if ( $old_root !== $storage::root() && ( glob( $old_root . '/hls/*' ) || glob( $old_root . '/sources/*' ) || glob( $old_root . '/invoices/*' ) ) ) {
				/* translators: 1: old path, 2: new path */
				$msg .= ' ' . sprintf( __( 'Existing videos, keys and invoices are still in %1$s: move its contents into %2$s (keep the new .htaccess).', 'esp-course-platform' ), $old_root, $storage::root() );
			}
			echo '<div class="notice notice-' . ( $ok && true !== $probe['exposed'] ? 'info' : 'error' ) . '"><p>' . esc_html( $msg ) . '</p></div>';
		}
		if ( 'streaming' === $group ) {
			$sync = \ESP\CoursePlatform\Media\ApacheDelivery::sync();
			if ( '' !== $sync['message'] ) {
				if ( $sync['ok'] ) {
					echo '<div class="notice notice-info"><p>' . esc_html( $sync['message'] ) . '</p></div>';
				} else {
					echo '<div class="notice notice-error"><p style="white-space:pre-wrap">' . esc_html( $sync['message'] ) . '</p></div>';
				}
			}
		}
		if ( 'paypal' === $group ) {
			delete_transient( 'espcp_pp_tok_sandbox_' . substr( md5( (string) Settings::get( 'paypal.client_id' ) ), 0, 8 ) );
			delete_transient( 'espcp_pp_tok_live_' . substr( md5( (string) Settings::get( 'paypal.client_id' ) ), 0, 8 ) );
		}
		if ( $changed ) {
			Audit::log( 'settings_saved', 'settings', 0, array( 'group' => $group, 'changed' => $changed ) );
		}
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'esp-course-platform' ) . '</p></div>';
		foreach ( $errors as $e ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $e ) . '</p></div>';
		}
	}

	private static function form( string $group, string $title, string $intro = '' ): void {
		if ( ! current_user_can( self::cap( $group ) ) ) {
			wp_die( esc_html__( 'Not allowed.', 'esp-course-platform' ) );
		}
		echo '<div class="wrap espcp-wrap"><h1>' . esc_html( $title ) . '</h1>';
		Actions::notices();
		self::save( $group );
		Settings::flush();
		if ( $intro ) {
			echo '<div class="espcp-intro">' . wp_kses_post( $intro ) . '</div>';
		}
		echo '<form method="post"><input type="hidden" name="espcp_group" value="' . esc_attr( $group ) . '">';
		wp_nonce_field( 'espcp_settings_' . $group );
		echo '<table class="form-table" role="presentation"><tbody>';
		$basic_on = \ESP\CoursePlatform\Media\BasicHosting::enabled();
		foreach ( self::fields( $group ) as $key => $f ) {
			$name  = str_replace( '.', '__', $key );
			$id    = 'espcp-' . $name;
			$val   = in_array( $key, Settings::SECRETS, true ) ? '' : Settings::get( $key );
			$const = Settings::is_constant( $key );
			// Fields Basic hosting doesn't use stay in the form (values kept) but are hidden.
			$row = in_array( $key, self::BASIC_HIDDEN, true ) ? ' class="espcp-basic-hide"' . ( $basic_on ? ' hidden' : '' ) : '';
			echo '<tr' . $row . '><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $f[0] ) . '</label></th><td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$dis = $const ? ' disabled' : '';
			switch ( $f[1] ) {
				case 'checkbox':
					echo '<input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $val, true, false ) . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				case 'textarea':
					echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" class="large-text"' . $dis . '>' . esc_textarea( (string) $val ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				case 'select':
					echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					foreach ( $f[2] as $v => $l ) {
						echo '<option value="' . esc_attr( (string) $v ) . '"' . selected( (string) $val, (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
					}
					echo '</select>';
					break;
				case 'secret':
					$has = Settings::has_secret( $key );
					echo '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" autocomplete="new-password" class="regular-text" placeholder="' . esc_attr( $has ? __( 'Saved — leave empty to keep', 'esp-course-platform' ) : '' ) . '"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				case 'number':
					echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" class="small-text"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					break;
				default:
					echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $val ) . '" class="regular-text"' . $dis . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( $const ) {
				echo '<p class="description">' . esc_html__( 'Set in wp-config.php.', 'esp-course-platform' ) . '</p>';
			} elseif ( $f[3] ) {
				echo '<p class="description">' . esc_html( $f[3] ) . '</p>';
			}
			if ( 'storage.allowed_types' === $key ) {
				echo '<p class="description espcp-basic-show"' . ( $basic_on ? '' : ' hidden' ) . '>' . esc_html__( 'Basic hosting accepts only MP4, M4V and WebM from this list.', 'esp-course-platform' ) . '</p>';
			}
			echo '</td></tr>';
		}
		if ( 'streaming' === $group ) {
			echo '<tr class="espcp-basic-show"' . ( $basic_on ? '' : ' hidden' ) . '><th scope="row"></th><td><p class="description">' . esc_html__( 'Basic hosting is on: the FFmpeg, HLS and web-server delivery settings are hidden because they are not used. Untick to see them again (their values are kept).', 'esp-course-platform' ) . '</p></td></tr>';
		}
		echo '</tbody></table>';
		if ( 'streaming' === $group ) {
			// Show or hide the unused fields as soon as the box is ticked.
			echo "<style>.espcp-basic-hide[hidden],.espcp-basic-show[hidden]{display:none!important}</style><script>(function(){var b=document.getElementById('espcp-stream__basic_hosting');if(!b){return;}function t(){var on=b.checked;document.querySelectorAll('.espcp-basic-hide').forEach(function(r){r.hidden=on;});document.querySelectorAll('.espcp-basic-show').forEach(function(r){r.hidden=!on;});}b.addEventListener('change',t);t();})();</script>"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		submit_button();
		echo '</form>';
	}

	public static function tax(): void {
		self::form( 'tax', __( 'Tax settings', 'esp-course-platform' ), '<p>' . esc_html__( 'No rate or country is assumed. Add a rule for every place you must charge tax, and confirm the rules with your accountant before going live. Changes affect new orders only; paid orders keep their snapshot.', 'esp-course-platform' ) . '</p>' );
		self::tax_rules();
		echo '</div>';
	}

	private static function tax_rules(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit = isset( $_GET['edit_rule'] ) ? absint( $_GET['edit_rule'] ) : 0;
		$rule = $edit ? \ESP\CoursePlatform\Support\Db::row( 'tax_rules', $edit ) : null;
		echo '<h2>' . esc_html__( 'Tax rules', 'esp-course-platform' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'For each priority, the most specific matching rule applies (country + region, then country, then *). Different priorities add separate components (not compounded). With “exempt with tax ID”, the component is skipped when the buyer enters a tax ID; the ID is not validated online, so review such orders.', 'esp-course-platform' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Label', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Class', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Country', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Region', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Rate', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Priority', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Exempt w/ tax ID', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Effective', 'esp-course-platform' ) . '</th><th>' . esc_html__( 'Active', 'esp-course-platform' ) . '</th><th></th></tr></thead><tbody>';
		$rules = Tax::all_rules();
		if ( ! $rules ) {
			echo '<tr><td colspan="10">' . esc_html__( 'No tax rules yet: orders will have zero tax.', 'esp-course-platform' ) . '</td></tr>';
		}
		foreach ( $rules as $r ) {
			$del = wp_nonce_url( admin_url( 'admin-post.php?action=espcp_tax_rule_delete&id=' . (int) $r['id'] ), 'espcp_tax_rule_delete' );
			echo '<tr><td>' . esc_html( $r['label'] ) . '</td><td>' . esc_html( $r['tax_class'] ) . '</td><td>' . esc_html( $r['country'] ) . '</td><td>' . esc_html( $r['region'] ) . '</td><td>' . esc_html( Tax::rate_label( (int) $r['rate_ppm'] ) ) . '</td><td>' . (int) $r['priority'] . '</td><td>' . ( $r['exempt_with_tax_id'] ? esc_html__( 'Yes', 'esp-course-platform' ) : '—' ) . '</td><td>' . esc_html( ( $r['effective_from'] ?: '…' ) . ' → ' . ( $r['effective_to'] ?: '…' ) ) . '</td><td>' . ( $r['active'] ? '✓' : '—' ) . '</td><td><a href="' . esc_url( admin_url( 'admin.php?page=espcp-tax&edit_rule=' . (int) $r['id'] ) ) . '">' . esc_html__( 'Edit', 'esp-course-platform' ) . '</a>' . ( $r['active'] ? ' | <a href="' . esc_url( $del ) . '" class="espcp-confirm-link">' . esc_html__( 'Disable', 'esp-course-platform' ) . '</a>' : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		$v = static fn( $k, $d = '' ) => esc_attr( (string) ( $rule[ $k ] ?? $d ) );
		echo '<h3>' . esc_html( $rule ? __( 'Edit rule', 'esp-course-platform' ) : __( 'Add rule', 'esp-course-platform' ) ) . '</h3>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="espcp-grid-form">';
		wp_nonce_field( 'espcp_tax_rule' );
		echo '<input type="hidden" name="action" value="espcp_tax_rule"><input type="hidden" name="id" value="' . (int) ( $rule['id'] ?? 0 ) . '">';
		echo '<p><label for="tr-label">' . esc_html__( 'Label (e.g. VAT)', 'esp-course-platform' ) . '</label><input id="tr-label" name="label" required value="' . $v( 'label' ) . '"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="tr-class">' . esc_html__( 'Tax class', 'esp-course-platform' ) . '</label><select id="tr-class" name="tax_class">';
		foreach ( Settings::tax_classes() as $c ) {
			echo '<option' . selected( $rule['tax_class'] ?? 'standard', $c, false ) . '>' . esc_html( $c ) . '</option>';
		}
		echo '</select></p>';
		echo '<p><label for="tr-country">' . esc_html__( 'Country (ISO-2 or * for any)', 'esp-course-platform' ) . '</label><input id="tr-country" name="country" maxlength="2" value="' . $v( 'country', '*' ) . '"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="tr-region">' . esc_html__( 'Region (empty for any)', 'esp-course-platform' ) . '</label><input id="tr-region" name="region" value="' . esc_attr( '*' === ( $rule['region'] ?? '*' ) ? '' : $rule['region'] ) . '"></p>';
		echo '<p><label for="tr-rate">' . esc_html__( 'Rate %', 'esp-course-platform' ) . '</label><input id="tr-rate" name="rate" required inputmode="decimal" value="' . esc_attr( $rule ? rtrim( Tax::rate_label( (int) $rule['rate_ppm'] ), '%' ) : '' ) . '"></p>';
		echo '<p><label for="tr-prio">' . esc_html__( 'Priority', 'esp-course-platform' ) . '</label><input id="tr-prio" name="priority" type="number" min="1" max="9" value="' . $v( 'priority', '1' ) . '"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="tr-from">' . esc_html__( 'Effective from', 'esp-course-platform' ) . '</label><input id="tr-from" name="effective_from" type="date" value="' . $v( 'effective_from' ) . '"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label for="tr-to">' . esc_html__( 'Effective to', 'esp-course-platform' ) . '</label><input id="tr-to" name="effective_to" type="date" value="' . $v( 'effective_to' ) . '"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label><input type="checkbox" name="exempt_with_tax_id" value="1"' . checked( ! empty( $rule['exempt_with_tax_id'] ), true, false ) . '> ' . esc_html__( 'Exempt when the buyer gives a tax ID', 'esp-course-platform' ) . '</label></p>';
		echo '<p><label for="tr-note">' . esc_html__( 'Exemption note on invoice', 'esp-course-platform' ) . '</label><input id="tr-note" name="exempt_note" class="regular-text" value="' . $v( 'exempt_note' ) . '" placeholder="Reverse charge"></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p><label><input type="checkbox" name="active" value="1"' . checked( $rule ? (bool) $rule['active'] : true, true, false ) . '> ' . esc_html__( 'Active', 'esp-course-platform' ) . '</label></p>';
		echo '<p>';
		submit_button( $rule ? __( 'Update rule', 'esp-course-platform' ) : __( 'Add rule', 'esp-course-platform' ), 'primary', 'submit', false );
		echo '</p></form>';
	}

	public static function invoice(): void {
		self::form( 'invoice', __( 'Invoice settings', 'esp-course-platform' ), '<p>' . esc_html__( 'These details are frozen into each invoice when it is issued. Check jurisdiction-specific requirements (for example e-invoicing) with your accountant before going live.', 'esp-course-platform' ) . '</p>' );
		echo '</div>';
	}

	public static function paypal(): void {
		$webhook = rest_url( 'course-platform/v1/paypal/webhook' );
		$intro   = '<p>' . esc_html__( 'Create a REST app in the PayPal Developer Dashboard (sandbox first). Add a webhook pointing to the URL below with these events: CHECKOUT.ORDER.APPROVED, PAYMENT.CAPTURE.COMPLETED, PAYMENT.CAPTURE.PENDING, PAYMENT.CAPTURE.DENIED, PAYMENT.CAPTURE.DECLINED, PAYMENT.CAPTURE.REFUNDED, PAYMENT.CAPTURE.REVERSED, CUSTOMER.DISPUTE.CREATED, CUSTOMER.DISPUTE.RESOLVED.', 'esp-course-platform' ) . '</p>'
			. '<p><strong>' . esc_html__( 'Webhook URL:', 'esp-course-platform' ) . '</strong> <code>' . esc_html( $webhook ) . '</code></p>'
			. '<p>' . esc_html__( 'Active environment:', 'esp-course-platform' ) . ' <strong>' . esc_html( PayPalClient::environment() ) . '</strong></p>';
		self::form( 'paypal', __( 'PayPal settings', 'esp-course-platform' ), $intro );
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_paypal_test' ), 'espcp_paypal_test' ) ) . '">' . esc_html__( 'Test connection', 'esp-course-platform' ) . '</a></p>';
		echo '</div>';
	}

	public static function streaming(): void {
		self::form( 'streaming', __( 'Streaming & security', 'esp-course-platform' ), '<p>' . esc_html( \ESP\CoursePlatform\Media\BasicHosting::enabled() ? __( 'Basic hosting: videos play as the original file, sent only to logged-in customers with access through short-lived signed cookies. There is no encryption, so a customer with access could save the file.', 'esp-course-platform' ) : __( 'HLS with AES-128 and short-lived signed cookies makes casual copying hard. It is not DRM: a viewer with access can still record the screen.', 'esp-course-platform' ) ) . '</p>' );
		echo '</div>';
	}

	public static function email(): void {
		self::form( 'email', __( 'Email settings', 'esp-course-platform' ), '<p>' . esc_html__( 'Emails are sent with wp_mail(). Use an SMTP plugin or your host’s SMTP for reliable delivery.', 'esp-course-platform' ) . '</p>' );
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=espcp_email_test' ), 'espcp_email_test' ) ) . '">' . esc_html__( 'Send test email to me', 'esp-course-platform' ) . '</a></p>';
		echo '</div>';
	}

	public static function general(): void {
		self::form( 'general', __( 'General settings', 'esp-course-platform' ) );
		echo '</div>';
	}
}
