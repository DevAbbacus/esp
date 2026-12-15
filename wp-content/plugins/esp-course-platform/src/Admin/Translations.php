<?php
/**
 * "Translations" box on packages and videos, language fields on video
 * categories/tags, and a Languages column. Shown only when Polylang has
 * more than one language; new Polylang languages appear automatically.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Admin;

use ESP\CoursePlatform\Support\I18n;

defined( 'ABSPATH' ) || exit;

/**
 * Admin editing of per-language text.
 */
final class Translations {

	public static function init(): void {
		foreach ( I18n::POST_TYPES as $type ) {
			add_action( 'add_meta_boxes_' . $type, array( self::class, 'box' ) );
			add_action( 'save_post_' . $type, array( self::class, 'save' ), 10, 2 );
			add_filter( 'manage_' . $type . '_posts_columns', array( self::class, 'columns' ), 20 );
			add_action( 'manage_' . $type . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
		}
		foreach ( I18n::TAXONOMIES as $tax ) {
			add_action( $tax . '_add_form_fields', array( self::class, 'term_add_fields' ) );
			add_action( $tax . '_edit_form_fields', array( self::class, 'term_edit_fields' ) );
			add_action( 'created_' . $tax, array( self::class, 'term_save' ) );
			add_action( 'edited_' . $tax, array( self::class, 'term_save' ) );
		}
	}

	private static function id( string $lang ): string {
		return 'espcp_i18n_' . preg_replace( '/[^a-z0-9_]/', '_', strtolower( $lang ) );
	}

	private static function default_name(): string {
		$l = I18n::languages();
		return $l[ I18n::default_lang() ]['name'] ?? I18n::default_lang();
	}

	public static function box( \WP_Post $post ): void {
		if ( ! I18n::multilingual() ) {
			return;
		}
		add_meta_box( 'espcp-translations', __( 'Translations', 'esp-course-platform' ), array( self::class, 'render' ), $post->post_type, 'normal', 'high' );
	}

	public static function render( \WP_Post $post ): void {
		$texts = I18n::post_texts( $post->ID );
		wp_nonce_field( 'espcp_i18n_' . $post->ID, 'espcp_i18n_nonce' );
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: %s: default language name. */
				__( 'The title and text above are the %s version. Fill in each language below; anything left empty shows the default language. Price, videos and access are shared by all languages.', 'esp-course-platform' ),
				self::default_name()
			)
		) . '</p>';
		$first = true;
		foreach ( I18n::other_languages() as $lang => $info ) {
			$row = $texts[ $lang ] ?? array();
			$id  = self::id( $lang );
			$set = '' !== trim( (string) ( $row['title'] ?? '' ) );
			echo '<details class="espcp-i18n"' . ( $first ? ' open' : '' ) . '><summary><strong>' . esc_html( $info['name'] ) . '</strong> <code>' . esc_html( $lang ) . '</code> '
				. ( $set ? '<span class="espcp-pill espcp-pill--ok">' . esc_html__( 'Translated', 'esp-course-platform' ) . '</span>' : '<span class="espcp-pill">' . esc_html__( 'Not translated', 'esp-course-platform' ) . '</span>' )
				. '</summary>';
			echo '<p><label for="' . esc_attr( $id ) . '_title">' . esc_html__( 'Title', 'esp-course-platform' ) . '</label><br>'
				. '<input type="text" class="widefat" id="' . esc_attr( $id ) . '_title" name="espcp_i18n[' . esc_attr( $lang ) . '][title]" value="' . esc_attr( (string) ( $row['title'] ?? '' ) ) . '" placeholder="' . esc_attr( $post->post_title ) . '" lang="' . esc_attr( $lang ) . '"></p>';
			echo '<p><label for="' . esc_attr( $id ) . '_excerpt">' . esc_html__( 'Short description (cards and lists)', 'esp-course-platform' ) . '</label><br>'
				. '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '_excerpt" name="espcp_i18n[' . esc_attr( $lang ) . '][excerpt]" lang="' . esc_attr( $lang ) . '">' . esc_textarea( (string) ( $row['excerpt'] ?? '' ) ) . '</textarea></p>';
			echo '<p><label for="' . esc_attr( $id ) . '_content">' . esc_html__( 'Description', 'esp-course-platform' ) . '</label></p>';
			wp_editor(
				(string) ( $row['content'] ?? '' ),
				$id . '_content',
				array(
					'textarea_name' => 'espcp_i18n[' . $lang . '][content]',
					'textarea_rows' => 8,
					'media_buttons' => false,
				)
			);
			echo '</details>';
			$first = false;
		}
	}

	public static function save( int $post_id, \WP_Post $post ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! isset( $_POST['espcp_i18n_nonce'], $_POST['espcp_i18n'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['espcp_i18n_nonce'] ) ), 'espcp_i18n_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in = wp_unslash( (array) $_POST['espcp_i18n'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in I18n::save_post_texts().
		I18n::save_post_texts( $post_id, $in );
	}

	/** @param array<string,string> $cols */
	public static function columns( array $cols ): array {
		if ( I18n::multilingual() ) {
			$cols['espcp_langs'] = __( 'Languages', 'esp-course-platform' );
		}
		return $cols;
	}

	public static function column( string $col, int $post_id ): void {
		if ( 'espcp_langs' !== $col ) {
			return;
		}
		$done = I18n::translated_langs( $post_id );
		$out  = array( '<strong>' . esc_html( strtoupper( I18n::default_lang() ) ) . '</strong>' );
		foreach ( array_keys( I18n::other_languages() ) as $lang ) {
			$out[] = in_array( $lang, $done, true )
				? '<span title="' . esc_attr__( 'Translated', 'esp-course-platform' ) . '">' . esc_html( strtoupper( $lang ) ) . ' ✓</span>'
				: '<span style="opacity:.45" title="' . esc_attr__( 'Not translated', 'esp-course-platform' ) . '">' . esc_html( strtoupper( $lang ) ) . ' –</span>';
		}
		echo implode( ' · ', $out ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/* Categories and tags ------------------------------------------------ */

	public static function term_add_fields(): void {
		if ( ! I18n::multilingual() ) {
			return;
		}
		wp_nonce_field( 'espcp_i18n_term', 'espcp_i18n_term_nonce' );
		foreach ( I18n::other_languages() as $lang => $info ) {
			$id = self::id( $lang );
			echo '<div class="form-field"><label for="' . esc_attr( $id ) . '_name">' . esc_html( sprintf( /* translators: %s: language. */ __( 'Name (%s)', 'esp-course-platform' ), $info['name'] ) ) . '</label>'
				. '<input type="text" id="' . esc_attr( $id ) . '_name" name="espcp_i18n[' . esc_attr( $lang ) . '][name]" lang="' . esc_attr( $lang ) . '"></div>';
			echo '<div class="form-field"><label for="' . esc_attr( $id ) . '_desc">' . esc_html( sprintf( /* translators: %s: language. */ __( 'Description (%s)', 'esp-course-platform' ), $info['name'] ) ) . '</label>'
				. '<textarea id="' . esc_attr( $id ) . '_desc" rows="3" name="espcp_i18n[' . esc_attr( $lang ) . '][description]" lang="' . esc_attr( $lang ) . '"></textarea></div>';
		}
	}

	/** @param \WP_Term $term */
	public static function term_edit_fields( $term ): void {
		if ( ! I18n::multilingual() ) {
			return;
		}
		$texts = I18n::term_texts( (int) $term->term_id );
		wp_nonce_field( 'espcp_i18n_term', 'espcp_i18n_term_nonce' );
		foreach ( I18n::other_languages() as $lang => $info ) {
			$id  = self::id( $lang );
			$row = $texts[ $lang ] ?? array();
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $id ) . '_name">' . esc_html( sprintf( /* translators: %s: language. */ __( 'Name (%s)', 'esp-course-platform' ), $info['name'] ) ) . '</label></th>'
				. '<td><input type="text" id="' . esc_attr( $id ) . '_name" name="espcp_i18n[' . esc_attr( $lang ) . '][name]" value="' . esc_attr( (string) ( $row['name'] ?? '' ) ) . '" placeholder="' . esc_attr( $term->name ) . '" lang="' . esc_attr( $lang ) . '"></td></tr>';
			echo '<tr class="form-field"><th scope="row"><label for="' . esc_attr( $id ) . '_desc">' . esc_html( sprintf( /* translators: %s: language. */ __( 'Description (%s)', 'esp-course-platform' ), $info['name'] ) ) . '</label></th>'
				. '<td><textarea id="' . esc_attr( $id ) . '_desc" rows="3" name="espcp_i18n[' . esc_attr( $lang ) . '][description]" lang="' . esc_attr( $lang ) . '">' . esc_textarea( (string) ( $row['description'] ?? '' ) ) . '</textarea>'
				. '<p class="description">' . esc_html__( 'Leave empty to show the default language.', 'esp-course-platform' ) . '</p></td></tr>';
		}
	}

	public static function term_save( int $term_id ): void {
		if ( ! isset( $_POST['espcp_i18n_term_nonce'], $_POST['espcp_i18n'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['espcp_i18n_term_nonce'] ) ), 'espcp_i18n_term' ) || ! current_user_can( 'cp_manage_courses' ) ) {
			return;
		}
		I18n::save_term_texts( $term_id, wp_unslash( (array) $_POST['espcp_i18n'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in save_term_texts().
	}
}
