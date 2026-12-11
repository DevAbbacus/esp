<?php
/**
 * 404 page.
 *
 * @package ESP
 */

get_header();
?>
<section class="esp-404">
	<div class="esp-container">
		<p class="esp-eyebrow"><span class="esp-eyebrow__line" aria-hidden="true"></span><?php esc_html_e( 'Error 404', 'esp' ); ?></p>
		<h1 class="esp-h2"><?php esc_html_e( 'This page could not be found.', 'esp' ); ?></h1>
		<p class="esp-body"><?php esc_html_e( 'The link may be broken or the page may have moved.', 'esp' ); ?></p>
		<?php echo esp_button( array( 'title' => __( 'Back to the home page', 'esp' ), 'url' => home_url( '/' ) ), array( 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
	</div>
</section>
<?php
get_footer();
