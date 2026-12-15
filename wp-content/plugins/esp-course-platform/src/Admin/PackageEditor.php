<?php
/**
 * Package edit screen: pricing, access period, visibility, video mapping.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Access\Entitlements;
use ESP\CoursePlatform\Access\Packages;
use ESP\CoursePlatform\Frontend\Shortcodes;
use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes and list columns for cp_package.
 */
final class PackageEditor {

	public static function init(): void {
		add_action( 'add_meta_boxes_cp_package', array( self::class, 'boxes' ) );
		add_action( 'save_post_cp_package', array( self::class, 'save' ), 10, 2 );
		add_filter( 'manage_cp_package_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_cp_package_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
	}

	public static function boxes( \WP_Post $post ): void {
		if ( ! Packages::is_canonical( $post->ID ) ) {
			// Polylang translation: price, videos and access are shared with the English package.
			add_meta_box( 'espcp-pkg-shared', __( 'Price, videos and access', 'esp-course-platform' ), array( self::class, 'shared_box' ), 'cp_package', 'side', 'high' );
			return;
		}
		add_meta_box( 'espcp-pkg-videos', __( 'Videos in this package', 'esp-course-platform' ), array( self::class, 'videos_box' ), 'cp_package', 'normal', 'high' );
		add_meta_box( 'espcp-pkg-pricing', __( 'Price and access', 'esp-course-platform' ), array( self::class, 'pricing_box' ), 'cp_package', 'side', 'high' );
	}

	public static function shared_box( \WP_Post $post ): void {
		$main = Packages::canonical( $post->ID );
		$p    = Packages::get( $main );
		echo '<p>' . esc_html__( 'This is a translation. Price, access period, visibility and the video list are shared with the main package, so customers get the same access in every language.', 'esp-course-platform' ) . '</p>';
		if ( $p ) {
			echo '<p><strong>' . esc_html( Money::format( (int) $p['charge_minor'], $p['currency'] ) ) . '</strong> · ' . esc_html( Dates::label( (int) $p['duration_value'], $p['duration_unit'] ) ) . ' · ' . (int) count( Packages::videos( $main ) ) . ' ' . esc_html__( 'videos', 'esp-course-platform' ) . '</p>';
		}
		echo '<p><a class="button" href="' . esc_url( (string) get_edit_post_link( $main ) ) . '">' . esc_html__( 'Edit price and videos on the main package', 'esp-course-platform' ) . '</a></p>';
	}

	public static function pricing_box( \WP_Post $post ): void {
		$p   = Packages::get( $post->ID );
		$cur = $p['currency'] ?? Settings::get( 'general.currency' );
		wp_nonce_field( 'espcp_pkg_' . $post->ID, 'espcp_pkg_nonce' );
		$sale = '' === (string) get_post_meta( $post->ID, '_cp_sale_price_minor', true ) ? '' : Money::to_decimal( (int) get_post_meta( $post->ID, '_cp_sale_price_minor', true ), $cur );
		?>
		<p><label for="espcp-price"><?php esc_html_e( 'Price', 'esp-course-platform' ); ?></label><br>
			<input type="text" inputmode="decimal" id="espcp-price" name="espcp_price" value="<?php echo esc_attr( $p && $p['price_minor'] ? Money::to_decimal( (int) get_post_meta( $post->ID, '_cp_price_minor', true ), $cur ) : '' ); ?>" class="widefat" required></p>
		<p><label for="espcp-sale"><?php esc_html_e( 'Sale price (optional)', 'esp-course-platform' ); ?></label><br>
			<input type="text" inputmode="decimal" id="espcp-sale" name="espcp_sale" value="<?php echo esc_attr( $sale ); ?>" class="widefat"></p>
		<p><label for="espcp-currency"><?php esc_html_e( 'Currency', 'esp-course-platform' ); ?></label><br>
			<select id="espcp-currency" name="espcp_currency" class="widefat"><?php foreach ( array_keys( Money::CURRENCIES ) as $c ) : ?><option<?php selected( $cur, $c ); ?>><?php echo esc_html( $c ); ?></option><?php endforeach; ?></select></p>
		<p><label for="espcp-taxclass"><?php esc_html_e( 'Tax class', 'esp-course-platform' ); ?></label><br>
			<select id="espcp-taxclass" name="espcp_tax_class" class="widefat"><?php foreach ( Settings::tax_classes() as $c ) : ?><option<?php selected( $p['tax_class'] ?? 'standard', $c ); ?>><?php echo esc_html( $c ); ?></option><?php endforeach; ?></select></p>
		<p><label for="espcp-dur"><?php esc_html_e( 'Access period', 'esp-course-platform' ); ?></label><br>
			<input type="number" min="1" max="120" id="espcp-dur" name="espcp_duration_value" value="<?php echo (int) ( $p['duration_value'] ?? 6 ); ?>" style="width:70px">
			<select name="espcp_duration_unit" aria-label="<?php esc_attr_e( 'Unit', 'esp-course-platform' ); ?>"><?php foreach ( Dates::UNITS as $u ) : ?><option value="<?php echo esc_attr( $u ); ?>"<?php selected( $p['duration_unit'] ?? 'months', $u ); ?>><?php echo esc_html( $u ); ?></option><?php endforeach; ?></select></p>
		<p class="description"><?php esc_html_e( 'Counted in calendar months/years from payment (UTC). Renewals stack on top of active access.', 'esp-course-platform' ); ?></p>
		<p><label for="espcp-vis"><?php esc_html_e( 'Visibility', 'esp-course-platform' ); ?></label><br>
			<select id="espcp-vis" name="espcp_visibility" class="widefat">
				<option value="public"<?php selected( $p['visibility'] ?? 'public', 'public' ); ?>><?php esc_html_e( 'Listed and for sale', 'esp-course-platform' ); ?></option>
				<option value="hidden"<?php selected( $p['visibility'] ?? 'public', 'hidden' ); ?>><?php esc_html_e( 'Hidden (direct link only)', 'esp-course-platform' ); ?></option>
				<option value="closed"<?php selected( $p['visibility'] ?? 'public', 'closed' ); ?>><?php esc_html_e( 'Not for sale (existing buyers keep access)', 'esp-course-platform' ); ?></option>
			</select></p>
		<?php
		$active = Entitlements::active_count_for_package( $post->ID );
		if ( $active ) {
			/* translators: %d: count. */
			echo '<p class="espcp-warn" data-active="' . (int) $active . '">' . esc_html( sprintf( _n( '%d customer has active access. Price changes apply to new orders only.', '%d customers have active access. Price changes apply to new orders only.', $active, 'esp-course-platform' ), $active ) ) . '</p>';
		}
	}

	public static function videos_box( \WP_Post $post ): void {
		$videos = Packages::videos( $post->ID );
		$active = Entitlements::active_count_for_package( $post->ID );
		echo '<div class="espcp-map" data-active="' . (int) $active . '">';
		echo '<p class="description">' . esc_html__( 'Drag to reorder. A video can be in any number of packages. Customers who bought this package see the current list.', 'esp-course-platform' ) . '</p>';
		echo '<ol class="espcp-map__list">';
		foreach ( $videos as $v ) {
			self::video_row( (int) $v['id'] );
		}
		echo '</ol>';
		if ( ! $videos ) {
			echo '<p class="espcp-map__empty">' . esc_html__( 'No videos yet.', 'esp-course-platform' ) . '</p>';
		}
		echo '<input type="hidden" name="espcp_videos_present" value="1">';
		echo '<p><label for="espcp-map-search">' . esc_html__( 'Add videos', 'esp-course-platform' ) . '</label><br><input type="search" id="espcp-map-search" class="widefat espcp-map__search" placeholder="' . esc_attr__( 'Search the video library…', 'esp-course-platform' ) . '" autocomplete="off"></p>';
		echo '<ul class="espcp-map__results" role="listbox" aria-label="' . esc_attr__( 'Search results', 'esp-course-platform' ) . '"></ul>';
		echo '<p class="espcp-map__total">' . esc_html__( 'Total running time:', 'esp-course-platform' ) . ' <strong>' . esc_html( Shortcodes::total( Packages::total_duration( $post->ID ) ) ) . '</strong></p>';
		echo '</div>';
	}

	private static function video_row( int $id ): void {
		$a = Assets::latest( $id );
		echo '<li class="espcp-map__item" data-id="' . (int) $id . '"><span class="espcp-map__handle dashicons dashicons-menu" aria-hidden="true"></span>'
			. '<input type="hidden" name="espcp_videos[]" value="' . (int) $id . '">'
			. '<span class="espcp-map__title">' . esc_html( get_the_title( $id ) ) . '</span> '
			. Menu::pill( $a['status'] ?? 'none' ) . ' ' . ( 'publish' !== get_post_status( $id ) ? Menu::pill( (string) get_post_status( $id ) ) : '' )
			. ' <span class="espcp-map__dur">' . esc_html( Assets::duration( $id ) ? Shortcodes::duration( Assets::duration( $id ) ) : '' ) . '</span>'
			. ' <button type="button" class="button-link button-link-delete espcp-map__remove">' . esc_html__( 'Remove', 'esp-course-platform' ) . '</button></li>';
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['espcp_pkg_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['espcp_pkg_nonce'] ) ), 'espcp_pkg_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in  = static fn( $k ) => isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		$cur = Money::is_supported( $in( 'espcp_currency' ) ) ? $in( 'espcp_currency' ) : (string) Settings::get( 'general.currency' );
		$old = Packages::get( $post_id );
		$price = Money::parse( $in( 'espcp_price' ), $cur );
		$sale  = '' === $in( 'espcp_sale' ) ? null : Money::parse( $in( 'espcp_sale' ), $cur );
		$errors = array();
		if ( null === $price || $price <= 0 ) {
			$errors[] = __( 'Enter a valid price above zero.', 'esp-course-platform' );
		} else {
			update_post_meta( $post_id, '_cp_price_minor', $price );
		}
		if ( null !== $sale && ( $sale <= 0 || ( null !== $price && $sale >= $price ) ) ) {
			$errors[] = __( 'The sale price must be above zero and below the price.', 'esp-course-platform' );
		} elseif ( null === $sale ) {
			delete_post_meta( $post_id, '_cp_sale_price_minor' );
		} else {
			update_post_meta( $post_id, '_cp_sale_price_minor', $sale );
		}
		update_post_meta( $post_id, '_cp_currency', $cur );
		update_post_meta( $post_id, '_cp_tax_class', in_array( $in( 'espcp_tax_class' ), Settings::tax_classes(), true ) ? $in( 'espcp_tax_class' ) : 'standard' );
		update_post_meta( $post_id, '_cp_duration_value', max( 1, min( 120, absint( $in( 'espcp_duration_value' ) ) ) ) );
		update_post_meta( $post_id, '_cp_duration_unit', in_array( $in( 'espcp_duration_unit' ), Dates::UNITS, true ) ? $in( 'espcp_duration_unit' ) : 'months' );
		update_post_meta( $post_id, '_cp_visibility', in_array( $in( 'espcp_visibility' ), array( 'public', 'hidden', 'closed' ), true ) ? $in( 'espcp_visibility' ) : 'public' );

		if ( ! empty( $_POST['espcp_videos_present'] ) ) {
			$ids = isset( $_POST['espcp_videos'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['espcp_videos'] ) ) : array();
			$ids = array_values( array_unique( array_filter( $ids, static fn( $v ) => 'cp_video' === get_post_type( $v ) ) ) );
			Packages::set_videos( $post_id, $ids );
		}
		$new = Packages::get( $post_id );
		if ( $old ) {
			$diff = array();
			foreach ( array( 'price_minor', 'sale_minor', 'currency', 'duration_value', 'duration_unit', 'visibility', 'tax_class' ) as $k ) {
				if ( ( $old[ $k ] ?? null ) !== ( $new[ $k ] ?? null ) ) {
					$diff[ $k ] = array( $old[ $k ] ?? null, $new[ $k ] ?? null );
				}
			}
			if ( $diff ) {
				Audit::log( 'package_updated', 'package', $post_id, $diff );
			}
		}
		if ( $errors ) {
			set_transient( 'espcp_pkg_err_' . get_current_user_id(), $errors, 60 );
		}
	}

	public static function notices(): void {
		$e = get_transient( 'espcp_pkg_err_' . get_current_user_id() );
		if ( $e ) {
			delete_transient( 'espcp_pkg_err_' . get_current_user_id() );
			foreach ( (array) $e as $msg ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $msg ) . '</p></div>';
			}
		}
	}

	/** @param array<string,string> $cols */
	public static function columns( array $cols ): array {
		$date = $cols['date'] ?? null;
		unset( $cols['date'] );
		$cols['espcp_price']    = __( 'Price', 'esp-course-platform' );
		$cols['espcp_period']   = __( 'Access', 'esp-course-platform' );
		$cols['espcp_videos']   = __( 'Videos', 'esp-course-platform' );
		$cols['espcp_active']   = __( 'Active customers', 'esp-course-platform' );
		$cols['espcp_vis']      = __( 'Visibility', 'esp-course-platform' );
		if ( $date ) {
			$cols['date'] = $date;
		}
		return $cols;
	}

	public static function column( string $col, int $post_id ): void {
		$p = Packages::get( $post_id );
		if ( ! $p ) {
			return;
		}
		switch ( $col ) {
			case 'espcp_price':
				echo $p['price_minor'] ? esc_html( Money::format( (int) $p['price_minor'], $p['currency'] ) ) : '—';
				break;
			case 'espcp_period':
				echo esc_html( Dates::label( (int) $p['duration_value'], $p['duration_unit'] ) );
				break;
			case 'espcp_videos':
				echo (int) count( Packages::videos( $post_id ) );
				break;
			case 'espcp_active':
				echo (int) Entitlements::active_count_for_package( $post_id );
				break;
			case 'espcp_vis':
				echo esc_html( $p['visibility'] );
				break;
		}
	}
}
