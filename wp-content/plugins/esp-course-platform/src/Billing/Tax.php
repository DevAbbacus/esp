<?php
/**
 * Configurable tax engine. No rate or country is ever assumed.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Billing;

use ESP\CoursePlatform\Support\Db;
use ESP\CoursePlatform\Support\Money;
use ESP\CoursePlatform\Support\Schema;
use ESP\CoursePlatform\Support\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Rules: tax class + country (ISO-2 or *) + region (or *) + rate (parts per million)
 * + priority + effective dates. For each priority level the most specific matching
 * rule applies; several priorities give several components (not compounded).
 *
 * Exclusive prices: tax_i = round(base × rate_i).
 * Inclusive prices: base = round(gross / (1 + Σrate)); tax = gross − base, split
 * across components with the remainder on the last one.
 */
final class Tax {

	public const PPM = 1000000;

	/**
	 * Matching rules for a sale.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function rules_for( string $tax_class, string $country, string $region, ?string $date = null ): array {
		global $wpdb;
		$t       = Schema::table( 'tax_rules' );
		$date    = $date ?? gmdate( 'Y-m-d' );
		$country = strtoupper( $country );
		$region  = strtoupper( $region );
		$rows    = $wpdb->get_results( // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->prepare(
				"SELECT * FROM {$t} WHERE active = 1 AND tax_class = %s AND (country = %s OR country = '*') AND (region = %s OR region = '*') AND (effective_from IS NULL OR effective_from <= %s) AND (effective_to IS NULL OR effective_to >= %s) ORDER BY priority ASC, id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$tax_class,
				$country,
				$region,
				$date,
				$date
			),
			ARRAY_A
		);
		$best = array();
		foreach ( $rows as $r ) {
			$score = ( '*' !== $r['country'] ? 2 : 0 ) + ( '*' !== $r['region'] ? 1 : 0 );
			$p     = (int) $r['priority'];
			if ( ! isset( $best[ $p ] ) || $score > $best[ $p ]['_score'] ) {
				$r['_score'] = $score;
				$best[ $p ]  = $r;
			}
		}
		ksort( $best );
		return array_values( $best );
	}

	/**
	 * Calculate tax for one line (quantity 1).
	 *
	 * @param array<string,string> $billing country, region, tax_id.
	 * @return array{taxable_minor:int,tax_minor:int,total_minor:int,inclusive:bool,components:array<int,array<string,mixed>>,notes:string[]}
	 */
	public static function calculate( int $price_minor, string $currency, string $tax_class, array $billing, ?bool $inclusive = null, ?string $rounding = null ): array {
		$inclusive = $inclusive ?? (bool) Settings::get( 'tax.prices_include_tax' );
		$rounding  = $rounding ?? (string) Settings::get( 'tax.rounding', 'half_up' );
		$rules     = Settings::get( 'tax.enabled' ) ? self::rules_for( $tax_class, (string) ( $billing['country'] ?? '' ), (string) ( $billing['region'] ?? '' ) ) : array();
		return self::compute( $price_minor, $rules, $billing, $inclusive, $rounding );
	}

	/**
	 * Pure calculation (unit-tested).
	 *
	 * @param array<int,array<string,mixed>> $rules   Ordered rules.
	 * @param array<string,string>           $billing Billing.
	 * @return array{taxable_minor:int,tax_minor:int,total_minor:int,inclusive:bool,components:array<int,array<string,mixed>>,notes:string[]}
	 */
	public static function compute( int $price_minor, array $rules, array $billing, bool $inclusive, string $rounding ): array {
		$has_tax_id = '' !== trim( (string) ( $billing['tax_id'] ?? '' ) );
		$notes      = array();
		$applied    = array();
		$all_ppm    = 0;
		foreach ( $rules as $r ) {
			$all_ppm += (int) $r['rate_ppm'];
			if ( $has_tax_id && ! empty( $r['exempt_with_tax_id'] ) ) {
				if ( '' !== (string) $r['exempt_note'] ) {
					$notes[] = (string) $r['exempt_note'];
				}
				continue;
			}
			$applied[] = $r;
		}

		// Net base: exclusive → the price; inclusive → price without ALL configured taxes.
		$base = $inclusive && $all_ppm > 0 ? Money::div_round( $price_minor * self::PPM, self::PPM + $all_ppm, $rounding ) : $price_minor;

		$components = array();
		$tax_total  = 0;
		foreach ( $applied as $r ) {
			$tax          = Money::div_round( $base * (int) $r['rate_ppm'], self::PPM, $rounding );
			$components[] = array(
				'rule_id'       => (int) ( $r['id'] ?? 0 ),
				'label'         => (string) $r['label'],
				'jurisdiction'  => trim( ( '*' === ( $r['country'] ?? '*' ) ? '' : $r['country'] ) . ( '*' === ( $r['region'] ?? '*' ) ? '' : '-' . $r['region'] ), '-' ),
				'rate_ppm'      => (int) $r['rate_ppm'],
				'taxable_minor' => $base,
				'tax_minor'     => $tax,
			);
			$tax_total += $tax;
		}

		// Inclusive with no exemption: the customer pays exactly the shown price.
		if ( $inclusive && $components && count( $applied ) === count( $rules ) ) {
			$target = $price_minor - $base;
			$diff   = $target - $tax_total;
			if ( 0 !== $diff ) {
				$components[ count( $components ) - 1 ]['tax_minor'] += $diff;
				$tax_total = $target;
			}
		}

		return array(
			'taxable_minor' => $base,
			'tax_minor'     => $tax_total,
			'total_minor'   => $base + $tax_total,
			'inclusive'     => $inclusive,
			'components'    => $components,
			'notes'         => array_values( array_unique( $notes ) ),
		);
	}

	/** "22%" from ppm. */
	public static function rate_label( int $ppm ): string {
		$pct = rtrim( rtrim( number_format( $ppm / 10000, 4, '.', '' ), '0' ), '.' );
		return $pct . '%';
	}

	/** Parse "22", "22.5", "8.875" (percent) into ppm. */
	public static function parse_rate( string $input ): ?int {
		$s = trim( str_replace( array( '%', ',' ), array( '', '.' ), $input ) );
		if ( ! preg_match( '/^\d{1,3}(\.\d{1,4})?$/', $s ) ) {
			return null;
		}
		list( $i, $f ) = array_pad( explode( '.', $s ), 2, '' );
		$ppm = (int) $i * 10000 + (int) str_pad( $f, 4, '0' );
		return $ppm <= 1000000 ? $ppm : null;
	}

	/**
	 * @param array<string,mixed> $data Rule fields (already validated).
	 */
	public static function save_rule( array $data, int $id = 0 ): int {
		$data['updated_at'] = Db::now();
		if ( $id ) {
			Db::update( 'tax_rules', $data, array( 'id' => $id ) );
			return $id;
		}
		$data['created_at'] = Db::now();
		return Db::insert( 'tax_rules', $data );
	}

	/** @return array<int,array<string,mixed>> */
	public static function all_rules(): array {
		global $wpdb;
		$t = Schema::table( 'tax_rules' );
		return $wpdb->get_results( "SELECT * FROM {$t} ORDER BY tax_class ASC, country ASC, priority ASC, id ASC", ARRAY_A ) ?: array(); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}
}
