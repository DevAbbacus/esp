<?php
/**
 * Package detail page. Override: your-theme/course-platform/single-package.php
 *
 * @package ESP\CoursePlatform
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'esp-page espcp-single' ); ?>>
		<header class="esp-page-head espcp-hero">
			<div class="esp-container">
				<p class="espcp-eyebrow"><a href="<?php echo esc_url( \ESP\CoursePlatform\Frontend\Pages::url( 'packages' ) ); ?>"><?php esc_html_e( 'Video packages', 'esp-course-platform' ); ?></a></p>
				<h1 class="esp-h2"><?php the_title(); ?></h1>
			</div>
		</header>
		<div class="esp-container">
			<?php echo do_shortcode( '[cp_package]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
