<?php
/**
 * Single gallery detail page (esp_gallery).
 *
 * @package ESP
 */

get_header();
while ( have_posts() ) :
	the_post();
	$g      = esp_gallery_data( get_the_ID() );
	$photos = $g['photos'];
	$uid    = 'single-gal-' . $g['id'];
	?>
	<article <?php post_class( 'esp-page esp-gal-single' ); ?>>
		<header class="esp-page-head esp-gal-single__head">
			<div class="esp-container">
				<nav class="esp-gal-single__crumb" aria-label="<?php esc_attr_e( 'Breadcrumb', 'esp' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'esp' ); ?></a>
					<span aria-hidden="true">/</span>
					<span><?php echo esc_html( $g['cat_label'] ); ?></span>
				</nav>

				<div class="esp-gal-single__badges">
					<span class="esp-album__tag is-<?php echo esc_attr( $g['category'] ); ?>"><?php echo esc_html( $g['cat_label'] ); ?></span>
					<?php if ( $g['event_date'] ) : ?>
						<span class="esp-gal-single__date"><?php esp_t( $g['event_date'] ); ?></span>
					<?php endif; ?>
					<?php if ( $g['location'] ) : ?>
						<span class="esp-gal-single__loc"><?php echo esp_icon( 'pin-ink' ); // phpcs:ignore ?><?php esp_t( $g['location'] ); ?></span>
					<?php endif; ?>
					<?php if ( $g['count'] ) : ?>
						<span class="esp-gal-single__count">
							<?php echo esp_icon( 'camera' ); // phpcs:ignore ?>
							<?php
							/* translators: %d: number of photos */
							echo esc_html( sprintf( _n( '%d photo', '%d photos', (int) $g['count'], 'esp' ), (int) $g['count'] ) );
							?>
						</span>
					<?php endif; ?>
				</div>

				<h1 class="esp-h2 esp-gal-single__title"><?php the_title(); ?></h1>
			</div>
		</header>

		<div class="esp-container esp-gal-single__body">
			<?php if ( trim( get_the_content() ) ) : ?>
				<div class="esp-prose esp-gal-single__intro">
					<?php the_content(); ?>
				</div>
			<?php endif; ?>

			<?php if ( $photos ) : ?>
				<div class="esp-gal-single__grid">
					<?php foreach ( $photos as $img ) : ?>
						<?php
						$img_id  = is_array( $img ) && ! empty( $img['ID'] ) ? (int) $img['ID'] : (int) $img;
						$full    = esp_img_url( $img_id, 'large' );
						$caption = wp_get_attachment_caption( $img_id );
						if ( ! $full ) {
							continue;
						}
						?>
						<a class="esp-gal__photo esp-gal-single__item" href="<?php echo esc_url( $full ); ?>" data-lightbox="<?php echo esc_attr( $uid ); ?>" data-caption="<?php echo esc_attr( wp_strip_all_tags( (string) $caption ) ); ?>">
							<?php echo esp_img( $img_id, array( 'alt' => wp_strip_all_tags( (string) ( $caption ? $caption : $g['title'] ) ) ), 'medium_large' ); // phpcs:ignore ?>
							<?php if ( $caption ) : ?>
								<span class="esp-gal__caption"><?php echo esc_html( $caption ); ?></span>
							<?php endif; ?>
							<span class="esp-gal__zoom" aria-hidden="true"></span>
						</a>
					<?php endforeach; ?>
				</div>
			<?php elseif ( $g['cover'] ) : ?>
				<div class="esp-gal-single__grid">
					<a class="esp-gal__photo esp-gal-single__item" href="<?php echo esc_url( esp_img_url( $g['cover'], 'large' ) ); ?>" data-lightbox="<?php echo esc_attr( $uid ); ?>" data-caption="<?php echo esc_attr( wp_strip_all_tags( $g['title'] ) ); ?>">
						<?php echo esp_img( $g['cover'], array( 'alt' => wp_strip_all_tags( $g['title'] ) ), 'large' ); // phpcs:ignore ?>
						<span class="esp-gal__zoom" aria-hidden="true"></span>
					</a>
				</div>
			<?php else : ?>
				<p class="esp-gal__empty"><?php esc_html_e( 'Photos for this album will be added soon.', 'esp' ); ?></p>
			<?php endif; ?>

			<div class="esp-gal-single__back">
				<a class="esp-btn esp-btn--outline esp-btn--sm" href="<?php echo esc_url( home_url( '/#gallery' ) ); ?>">
					<span>← <?php esc_html_e( 'Back to Gallery', 'esp' ); ?></span>
				</a>
			</div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
