<?php
/**
 * Downloadable bibliography, built from the "Scientific evidence" blocks.
 *
 * Any link to /?esp_bibliography=1 downloads a plain-text list of every study
 * in the esp/evidence blocks of the Evidence page (or of the front page if no
 * Evidence page exists), so the file is always in step with the site.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL of the bibliography download.
 */
function esp_bibliography_url() {
	return add_query_arg( 'esp_bibliography', '1', home_url( '/' ) );
}

/**
 * Collect references from the esp/evidence blocks of a post.
 *
 * @param int $post_id Post ID.
 * @return array List of array( 'section', 'ref', 'text', 'url' ).
 */
function esp_bibliography_entries( $post_id ) {
	$out    = array();
	$blocks = parse_blocks( (string) get_post_field( 'post_content', $post_id ) );
	$walk   = function ( $list ) use ( &$walk, &$out ) {
		foreach ( $list as $b ) {
			if ( ! empty( $b['innerBlocks'] ) ) {
				$walk( $b['innerBlocks'] );
			}
			if ( 'esp/evidence' !== $b['blockName'] ) {
				continue;
			}
			$data = isset( $b['attrs']['data'] ) ? (array) $b['attrs']['data'] : array();
			$f    = esp_unflatten(
				esp_block_schema( 'esp/evidence' ),
				function ( $n ) use ( $data ) {
					return isset( $data[ $n ] ) ? $data[ $n ] : null;
				}
			);
			$table = (array) $f['table'];
			foreach ( (array) ( isset( $table['rows'] ) ? $table['rows'] : array() ) as $r ) {
				if ( empty( $r['author'] ) ) {
					continue;
				}
				$out[] = array(
					'section' => wp_strip_all_tags( (string) $table['title'] ),
					'ref'     => trim( $r['author'] . ', ' . $r['journal'], ', ' ),
					'text'    => trim( implode( ' — ', array_filter( array( trim( (string) $r['design'] ), trim( (string) $r['result'] ) ) ) ) ),
					'url'     => (string) $r['url'],
				);
			}
			foreach ( (array) $f['topics'] as $t ) {
				foreach ( (array) ( isset( $t['entries'] ) ? $t['entries'] : array() ) as $e ) {
					if ( empty( $e['title'] ) ) {
						continue;
					}
					$out[] = array(
						'section' => wp_strip_all_tags( (string) $t['title'] ),
						'ref'     => $e['title'],
						'text'    => (string) $e['text'],
						'url'     => '',
					);
				}
			}
		}
	};
	$walk( $blocks );
	return $out;
}

/**
 * Serve the file.
 */
function esp_bibliography_serve() {
	if ( empty( $_GET['esp_bibliography'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$source = esp_find_page( 'evidence' );
	$items  = $source ? esp_bibliography_entries( $source ) : array();
	if ( ! $items ) {
		$items = esp_bibliography_entries( (int) get_option( 'page_on_front' ) );
	}

	$clean = function ( $s ) {
		return trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( (string) $s ), ENT_QUOTES, 'UTF-8' ) ) );
	};
	$name  = get_bloginfo( 'name' );
	$lines = array( $name . ' — ' . __( 'Bibliography', 'esp' ), str_repeat( '=', 60 ), sprintf( /* translators: %s: date */ __( 'Generated on %s from %s', 'esp' ), wp_date( get_option( 'date_format' ) ), $source ? get_permalink( $source ) : home_url( '/' ) ), '' );
	$last  = null;
	$n     = 0;
	foreach ( $items as $it ) {
		if ( $it['section'] !== $last ) {
			$last    = $it['section'];
			$lines[] = '';
			$lines[] = $clean( $last );
			$lines[] = str_repeat( '-', 40 );
		}
		++$n;
		$lines[] = $n . '. ' . $clean( $it['ref'] );
		if ( '' !== $clean( $it['text'] ) ) {
			$lines[] = '   ' . $clean( $it['text'] );
		}
		if ( $it['url'] ) {
			$lines[] = '   ' . esc_url_raw( $it['url'] );
		}
	}
	if ( ! $n ) {
		$lines[] = __( 'No references have been published yet.', 'esp' );
	}

	nocache_headers();
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( sanitize_title( $name ) . '-bibliography.txt' ) . '"' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
add_action( 'template_redirect', 'esp_bibliography_serve', 1 );
