<?php
/**
 * UTC calendar arithmetic for access periods.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Access durations: days are exact 24h periods; months/years are calendar periods
 * with end-of-month clamping (31 Jan + 1 month = 28/29 Feb).
 */
final class Dates {

	public const UNITS = array( 'days', 'months', 'years' );

	/**
	 * Add a duration to a UTC MySQL datetime string.
	 *
	 * @throws \InvalidArgumentException On bad input.
	 */
	public static function add( string $utc, int $value, string $unit ): string {
		if ( $value < 1 || ! in_array( $unit, self::UNITS, true ) ) {
			throw new \InvalidArgumentException( 'Invalid duration.' );
		}
		$dt = new \DateTimeImmutable( $utc, new \DateTimeZone( 'UTC' ) );
		if ( 'days' === $unit ) {
			return $dt->modify( '+' . $value . ' days' )->format( 'Y-m-d H:i:s' );
		}
		$months = 'years' === $unit ? $value * 12 : $value;
		$y      = (int) $dt->format( 'Y' );
		$m      = (int) $dt->format( 'n' ) + $months;
		$y     += intdiv( $m - 1, 12 );
		$m      = ( ( $m - 1 ) % 12 ) + 1;
		$last   = (int) ( new \DateTimeImmutable( sprintf( '%04d-%02d-01', $y, $m ), new \DateTimeZone( 'UTC' ) ) )->format( 't' );
		$d      = min( (int) $dt->format( 'j' ), $last );
		return sprintf( '%04d-%02d-%02d %s', $y, $m, $d, $dt->format( 'H:i:s' ) );
	}

	/** Human label, e.g. "6 months". */
	public static function label( int $value, string $unit ): string {
		switch ( $unit ) {
			case 'days':
				/* translators: %d: number of days. */
				return sprintf( _n( '%d day', '%d days', $value, 'esp-course-platform' ), $value );
			case 'years':
				/* translators: %d: number of years. */
				return sprintf( _n( '%d year', '%d years', $value, 'esp-course-platform' ), $value );
			default:
				/* translators: %d: number of months. */
				return sprintf( _n( '%d month', '%d months', $value, 'esp-course-platform' ), $value );
		}
	}

	/** Format a UTC datetime in the site timezone. */
	public static function display( ?string $utc, string $format = '' ): string {
		if ( ! $utc ) {
			return '—';
		}
		$ts = strtotime( $utc . ' UTC' );
		return wp_date( $format ?: get_option( 'date_format' ), $ts );
	}

	/** Seconds between now and a UTC datetime (negative when past). */
	public static function seconds_until( string $utc ): int {
		return (int) strtotime( $utc . ' UTC' ) - time();
	}
}
