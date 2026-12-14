<?php
/**
 * Gallery listing page (/gallery/): every album (courses, missions, master classes) with filters + pagination.
 *
 * @package ESP
 */

get_header();

$esp_cats   = esp_gallery_categories();
$esp_plural = esp_gallery_category_plurals();
$esp_counts = esp_gallery_counts();

// Active category: ?gcat=slug on /gallery/, or the term itself on /gallery-category/{slug}/.
$esp_active = isset( $_GET['gcat'] ) ? sanitize_title( wp_unslash( $_GET['gcat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
if ( is_tax( 'esp_gallery_cat' ) ) {
	$term       = get_queried_object();
	$esp_active = $term && ! is_wp_error( $term ) ? $term->slug : $esp_active;
}
if ( ! isset( $esp_counts[ $esp_active ] ) ) {
	$esp_active = '';
}
$esp_key = $esp_active ? $esp_active : 'all';
?>
<article class="esp-page esp-gal-archive">
	<header class="esp-page-head">
		<div class="esp-container">
			<nav class="esp-gal-single__crumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'esp' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'esp' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php esc_html_e( 'Gallery', 'esp' ); ?></span>
			</nav>
			<h1 class="esp-h2"><?php esc_html_e( 'Event albums', 'esp' ); ?></h1>
			<p class="esp-gal-archive__lead">
				<?php
				/* translators: %d: number of albums */
				echo esc_html( sprintf( _n( '%d album from our courses, missions and master classes.', '%d albums from our courses, missions and master classes.', (int) $esp_counts['all'], 'esp' ), (int) $esp_counts['all'] ) );
				?>
			</p>
			<div class="esp-gal__filters esp-gal-archive__filters" role="group" aria-label="<?php esc_attr_e( 'Filter albums', 'esp' ); ?>">
				<a class="esp-filter<?php echo 'all' === $esp_key ? ' is-active' : ''; ?>" href="<?php echo esc_url( esp_gallery_archive_url() ); ?>"<?php echo 'all' === $esp_key ? ' aria-current="true"' : ''; ?>>
					<?php esc_html_e( 'All', 'esp' ); ?> <span class="esp-gal-archive__n"><?php echo (int) $esp_counts['all']; ?></span>
				</a>
				<?php foreach ( $esp_cats as $slug => $label ) : ?>
					<?php $on = $slug === $esp_key; ?>
					<a class="esp-filter<?php echo $on ? ' is-active' : ''; ?>" href="<?php echo esc_url( esp_gallery_archive_url( $slug ) ); ?>"<?php echo $on ? ' aria-current="true"' : ''; ?>>
						<?php echo esc_html( isset( $esp_plural[ $slug ] ) ? $esp_plural[ $slug ] : $label ); ?> <span class="esp-gal-archive__n"><?php echo (int) $esp_counts[ $slug ]; ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</header>

	<section class="esp-gal-archive__body">
		<div class="esp-container">
			<?php if ( have_posts() ) : ?>
				<div class="esp-gal__albums esp-gal-archive__grid">
					<?php
					while ( have_posts() ) {
						the_post();
						echo esp_render_gallery_card( esp_gallery_data( get_the_ID() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					}
					?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 1,
						'prev_text'          => '←',
						'next_text'          => '→',
						'screen_reader_text' => __( 'Albums navigation', 'esp' ),
					)
				);
				?>
			<?php else : ?>
				<p class="esp-gal__empty"><?php esc_html_e( 'No albums in this category yet.', 'esp' ); ?></p>
			<?php endif; ?>

			<div class="esp-gal-single__back">
				<a class="esp-btn esp-btn--outline esp-btn--sm" href="<?php echo esc_url( home_url( '/#gallery' ) ); ?>">
					<span>← <?php esc_html_e( 'Back to Gallery', 'esp' ); ?></span>
				</a>
			</div>
		</div>
	</section>
</article>
<?php
get_footer();
