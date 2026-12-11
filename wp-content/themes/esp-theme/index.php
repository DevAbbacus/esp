<?php
/**
 * Fallback template (blog index, archives, search).
 *
 * @package ESP
 */

get_header();
?>
<header class="esp-page-head">
	<div class="esp-container">
		<h1 class="esp-h2">
			<?php
			if ( is_search() ) {
				/* translators: %s: search query. */
				printf( esc_html__( 'Search results for “%s”', 'esp' ), esc_html( get_search_query() ) );
			} elseif ( is_archive() ) {
				the_archive_title();
			} elseif ( is_singular() ) {
				single_post_title();
			} else {
				esc_html_e( 'News', 'esp' );
			}
			?>
		</h1>
	</div>
</header>
<div class="esp-container esp-prose">
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'esp-entry' ); ?>>
				<?php if ( is_singular() ) : ?>
					<?php the_content(); ?>
				<?php else : ?>
					<h2 class="esp-entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<p class="esp-entry__meta"><?php echo esc_html( get_the_date() ); ?></p>
					<?php the_excerpt(); ?>
				<?php endif; ?>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nothing found.', 'esp' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
