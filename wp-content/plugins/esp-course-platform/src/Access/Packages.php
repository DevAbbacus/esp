<?php
/**
 * Package data (cp_package meta) and the package ↔ video mapping.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Access;

use ESP\CoursePlatform\Media\Assets;
use ESP\CoursePlatform\Support\Audit;
use ESP\CoursePlatform\Support\Dates;
use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\I18n;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Packages are sold for a fixed duration (one-time purchase, no auto-renewal).
 */
final class Packages {

	/**
	 * Normalised package data.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get( int $id ): ?array {
		$p = get_post( $id );
		if ( ! $p || 'cp_package' !== $p->post_type ) {
			return null;
		}
		$currency = (string) ( get_post_meta( $id, '_cp_currency', true ) ?: Settings::get( 'general.currency' ) );
		$price    = (int) get_post_meta( $id, '_cp_price_minor', true );
		$sale     = get_post_meta( $id, '_cp_sale_price_minor', true );
		$sale     = '' === $sale ? null : (int) $sale;
		return array(
			'id'             => $id,
			'title'          => get_the_title( $p ),
			'slug'           => $p->post_name,
			'status'         => $p->post_status,
			'visibility'     => (string) ( get_post_meta( $id, '_cp_visibility', true ) ?: 'public' ),
			'price_minor'    => $price,
			'sale_minor'     => ( null !== $sale && $sale < $price ) ? $sale : null,
			'charge_minor'   => ( null !== $sale && $sale < $price ) ? $sale : $price,
			'currency'       => strtoupper( $currency ),
			'tax_class'      => (string) ( get_post_meta( $id, '_cp_tax_class', true ) ?: 'standard' ),
			'duration_value' => max( 1, (int) ( get_post_meta( $id, '_cp_duration_value', true ) ?: 6 ) ),
			'duration_unit'  => in_array( get_post_meta( $id, '_cp_duration_unit', true ), Dates::UNITS, true ) ? (string) get_post_meta( $id, '_cp_duration_unit', true ) : 'months',
			'order'          => (int) $p->menu_order,
			'url'            => \ESP\CoursePlatform\Frontend\Pages::package_url( $p ),
			'excerpt'        => self::excerpt( $p ),
		);
	}

	/** Short description in the current language (falls back to the trimmed description). */
	public static function excerpt( \WP_Post $p ): string {
		$ex = I18n::excerpt( $p->ID );
		return '' !== trim( $ex ) ? $ex : wp_trim_words( wp_strip_all_tags( I18n::content( $p->ID ) ), 30 );
	}

	/** Purchasable = published, public or hidden-but-linked, price > 0 and valid currency. */
	public static function is_purchasable( array $pkg ): bool {
		return 'publish' === $pkg['status'] && 'closed' !== $pkg['visibility'] && $pkg['charge_minor'] > 0 && \ESP\CoursePlatform\Support\Money::is_supported( $pkg['currency'] );
	}

	/**
	 * Published public packages in display order.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function listed(): array {
		$ids = get_posts(
			array(
				'post_type'      => 'cp_package',
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array( 'key' => '_cp_visibility', 'compare' => 'NOT EXISTS' ),
					array( 'key' => '_cp_visibility', 'value' => array( 'hidden', 'closed' ), 'compare' => 'NOT IN' ),
				),
			)
		);
		return array_values( array_filter( array_map( array( self::class, 'get' ), $ids ) ) );
	}

	/**
	 * Videos mapped to a package, ordered.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function videos( int $package_id, bool $only_published = false ): array {
		global $wpdb;
		$t    = Schema::table( 'package_videos' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT video_id, position FROM {$t} WHERE package_id = %d ORDER BY position ASC, id ASC", $package_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( $rows as $r ) {
			$v = get_post( (int) $r['video_id'] );
			if ( ! $v || ( $only_published && 'publish' !== $v->post_status ) ) {
				continue;
			}
			$out[] = array(
				'id'        => (int) $v->ID,
				'title'     => get_the_title( $v ),
				'status'    => $v->post_status,
				'duration'  => Assets::duration( (int) $v->ID ),
				'thumbnail' => get_the_post_thumbnail_url( $v, 'medium_large' ) ?: '',
				'ready'     => null !== Assets::current( (int) $v->ID ),
				'position'  => (int) $r['position'],
			);
		}
		return $out;
	}

	/**
	 * Replace the mapping with an ordered list of video ids (unique pairs, videos untouched).
	 *
	 * @param int[] $video_ids Ordered ids.
	 */
	public static function set_videos( int $package_id, array $video_ids ): void {
		global $wpdb;
		$t         = Schema::table( 'package_videos' );
		$video_ids = array_values( array_unique( array_filter( array_map( 'intval', $video_ids ), static fn( $id ) => 'cp_video' === get_post_type( $id ) ) ) );
		$before    = array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT video_id FROM {$t} WHERE package_id = %d", $package_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		Db::transaction(
			static function () use ( $wpdb, $t, $package_id, $video_ids, $before ) {
				foreach ( array_diff( $before, $video_ids ) as $vid ) {
					$wpdb->delete( $t, array( 'package_id' => $package_id, 'video_id' => $vid ) );
				}
				foreach ( $video_ids as $pos => $vid ) {
					if ( in_array( $vid, $before, true ) ) {
						$wpdb->update( $t, array( 'position' => $pos ), array( 'package_id' => $package_id, 'video_id' => $vid ) );
					} else {
						Db::insert( 'package_videos', array( 'package_id' => $package_id, 'video_id' => $vid, 'position' => $pos, 'created_at' => Db::now() ) );
					}
				}
			}
		);
		$added   = array_values( array_diff( $video_ids, $before ) );
		$removed = array_values( array_diff( $before, $video_ids ) );
		if ( $added || $removed ) {
			Audit::log( 'package_videos_changed', 'package', $package_id, array( 'added' => $added, 'removed' => $removed, 'active_customers' => Entitlements::active_count_for_package( $package_id ) ) );
		}
	}

	/** Total duration (seconds) of a package's published videos. */
	public static function total_duration( int $package_id ): int {
		return array_sum( array_column( self::videos( $package_id, true ), 'duration' ) );
	}
}
