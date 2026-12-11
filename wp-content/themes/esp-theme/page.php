<?php
/**
 * Pages: every page is built from ESP section blocks.
 *
 * @package ESP
 */

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article <?php post_class( 'esp-page' ); ?>>
		<?php
		$esp_content = get_the_content();
		if ( ! has_blocks( $esp_content ) || ! preg_match( '/<!-- wp:esp\//', $esp_content ) ) :
			?>
			<header class="esp-page-head"><div class="esp-container"><h1 class="esp-h2"><?php the_title(); ?></h1></div></header>
			<div class="esp-container esp-prose"><?php the_content(); ?></div>
		<?php else : ?>
			<?php the_content(); ?>
		<?php endif; ?>
	</article>
	<?php
endwhile;
get_footer();
