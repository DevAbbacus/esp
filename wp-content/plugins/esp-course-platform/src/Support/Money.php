<?php
/**
 * Integer minor-unit money helpers.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * All amounts are integers in the currency's minor unit (cents). No floats in totals.
 */
final class Money {

	/** Currencies PayPal accepts, with their decimal places. */
	public const CURRENCIES = array(
		'AUD' => 2, 'BRL' => 2, 'CAD' => 2, 'CNY' => 2, 'CZK' => 2, 'DKK' => 2, 'EUR' => 2, 'HKD' => 2,
		'HUF' => 0, 'ILS' => 2, 'JPY' => 0, 'MYR' => 2, 'MXN' => 2, 'TWD' => 0, 'NZD' => 2, 'NOK' => 2,
		'PHP' => 2, 'PLN' => 2, 'GBP' => 2, 'SGD' => 2, 'SEK' => 2, 'CHF' => 2, 'THB' => 2, 'USD' => 2,
	);

	public static function decimals( string $currency ): int {
		return self::CURRENCIES[ strtoupper( $currency ) ] ?? 2;
	}

	public static function is_supported( string $currency ): bool {
		return isset( self::CURRENCIES[ strtoupper( $currency ) ] );
	}

	/**
	 * Parse a user-entered decimal string ("1234.50" or "1234,50") into minor units.
	 * Strict: no thousands separators (so "12.345" is never read as 12345),
	 * no signs, no exponents. Returns null when the input is not valid.
	 */
	public static function parse( string $input, string $currency ): ?int {
		$s = str_replace( array( ' ', "\u{00A0}" ), '', trim( $input ) );
		if ( '' === $s ) {
			return null;
		}
		// One optional decimal separator ("." or ","), nothing else.
		if ( preg_match( '/^(\d+)(?:([.,])(\d+))?$/', $s, $m ) !== 1 ) {
			return null;
		}
		$int  = $m[1];
		$frac = $m[3] ?? '';
		$d    = self::decimals( $currency );
		if ( strlen( $frac ) > $d ) {
			return null;
		}
		$frac = str_pad( $frac, $d, '0' );
		$val  = ltrim( $int . $frac, '0' );
		if ( strlen( $val ) > 15 ) {
			return null;
		}
		return (int) ( '' === $val ? '0' : $val );
	}

	/** Minor units → plain decimal string ("12.50") as PayPal expects. */
	public static function to_decimal( int $minor, string $currency ): string {
		$d   = self::decimals( $currency );
		$neg = $minor < 0;
		$abs = (string) abs( $minor );
		if ( 0 === $d ) {
			return ( $neg ? '-' : '' ) . $abs;
		}
		$abs = str_pad( $abs, $d + 1, '0', STR_PAD_LEFT );
		return ( $neg ? '-' : '' ) . substr( $abs, 0, -$d ) . '.' . substr( $abs, -$d );
	}

	/** Display string, e.g. "€ 1,234.50". */
	public static function format( int $minor, string $currency ): string {
		$currency = strtoupper( $currency );
		$d        = self::decimals( $currency );
		$value    = self::to_decimal( $minor, $currency );
		$parts    = explode( '.', ltrim( $value, '-' ) );
		$int      = number_format_i18n( (float) $parts[0] );
		$out      = $int . ( $d ? self::decimal_point() . $parts[1] : '' );
		$symbols  = array( 'EUR' => '€', 'USD' => '$', 'GBP' => '£', 'JPY' => '¥', 'CHF' => 'CHF ', 'AUD' => 'A$', 'CAD' => 'C$' );
		$symbol   = $symbols[ $currency ] ?? $currency . ' ';
		return ( $minor < 0 ? '−' : '' ) . $symbol . $out;
	}

	private static function decimal_point(): string {
		global $wp_locale;
		return $wp_locale->number_format['decimal_point'] ?? '.';
	}

	/**
	 * Integer division with rounding. $num/$den, both non-negative.
	 */
	public static function div_round( int $num, int $den, string $mode = 'half_up' ): int {
		if ( $den <= 0 ) {
			throw new \InvalidArgumentException( 'Denominator must be positive.' );
		}
		$neg = $num < 0;
		$num = abs( $num );
		$q   = intdiv( $num, $den );
		$r   = $num % $den;
		$twice = 2 * $r;
		if ( 'down' === $mode ) {
			// Truncate.
		} elseif ( 'half_even' === $mode ) {
			if ( $twice > $den || ( $twice === $den && 1 === $q % 2 ) ) {
				++$q;
			}
		} elseif ( $twice >= $den ) {
			++$q; // half_up.
		}
		return $neg ? -$q : $q;
	}
}
