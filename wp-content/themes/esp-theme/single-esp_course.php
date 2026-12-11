<?php
/**
 * Single course template (esp_course).
 *
 * @package ESP
 */

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'esp-page esp-course-single' ); ?>>
		<?php
		$esp_content = get_the_content();
		if ( ! has_blocks( $esp_content ) || ! preg_match( '/<!-- wp:esp\//', $esp_content ) ) :
			?>
			<header class="esp-page-head">
				<div class="esp-container">
					<h1 class="esp-h2"><?php the_title(); ?></h1>
				</div>
			</header>
			<div class="esp-container esp-prose"><?php the_content(); ?></div>
		<?php else : ?>
			<?php the_content(); ?>
		<?php endif; ?>
		<?php
		$has_cov_cal = false !== strpos( $esp_content, 'wp:esp/course-overview' );
		$esp_atc     = ( ! $has_cov_cal && function_exists( 'esp_render_add_to_calendar' ) ) ? esp_render_add_to_calendar( get_the_ID() ) : '';
		if ( $esp_atc ) :
			?>
			<div class="esp-container esp-atc-bar"><?php echo $esp_atc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
