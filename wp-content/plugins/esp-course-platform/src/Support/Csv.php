<?php
/**
 * CSV export with spreadsheet formula-injection protection.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Streams CSV downloads.
 */
final class Csv {

	/** Neutralise values that spreadsheets would execute as formulas. */
	public static function cell( $value ): string {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) && ! is_numeric( $value ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * @param string[]                $header Column names.
	 * @param iterable<array<mixed>> $rows   Rows.
	 */
	public static function download( string $filename, array $header, iterable $rows ): void {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, array_map( array( self::class, 'cell' ), $header ), ',', '"', '\\' );
		foreach ( $rows as $row ) {
			fputcsv( $out, array_map( array( self::class, 'cell' ), array_values( $row ) ), ',', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
