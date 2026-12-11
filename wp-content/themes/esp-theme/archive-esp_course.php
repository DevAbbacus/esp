<?php
/**
 * Course archive template (/courses/).
 *
 * @package ESP
 */

get_header();

$esp_archive_content = get_option( 'esp_courses_archive_content', '' );
?>
<article class="esp-page esp-course-archive">
	<?php if ( $esp_archive_content ) : ?>
		<?php echo apply_filters( 'the_content', $esp_archive_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php else : ?>
		<header class="esp-page-head">
			<div class="esp-container">
				<h1 class="esp-h2"><?php post_type_archive_title(); ?></h1>
			</div>
		</header>
		<?php
		echo do_blocks( '<!-- wp:esp/course-list {"name":"esp/course-list","data":{"title":"Upcoming courses","filters":1,"limit":0},"mode":"preview"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		?>
	<?php endif; ?>
</article>
<?php
get_footer();
