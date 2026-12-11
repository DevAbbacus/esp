<?php
/**
 * Inner page hero.
 *
 * @package ESP
 * @var array $block
 */

$f       = esp_block_fields( $block );
$compact = ! empty( $f['compact'] );
$chips   = array_values( array_filter( (array) $f['chips'] ) );
$has_img = ! $compact && ! empty( $f['image'] );
$crumbs  = array();
if ( null === $f['breadcrumb'] || $f['breadcrumb'] ) {
	$post_id  = get_the_ID();
	$crumbs[] = array( __( 'Home', 'esp' ), home_url( '/' ) );
	if ( $post_id ) {
		foreach ( array_reverse( get_post_ancestors( $post_id ) ) as $anc ) {
			$crumbs[] = array( get_the_title( $anc ), get_permalink( $anc ) );
		}
		$crumbs[] = array( $f['crumb'] ? $f['crumb'] : get_the_title( $post_id ), '' );
	}
}
?>
<section<?php echo esp_section_attrs( $block, 'esp-phero ' . ( 'light' === $f['theme'] ? 'is-light' : 'esp-dark' ) . ( $compact ? ' is-compact' : '' ) . ( $has_img ? ' has-image' : '' ), $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-phero__grid">
		<div class="esp-phero__text">
			<?php if ( count( $crumbs ) > 1 ) : ?>
				<nav class="esp-phero__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'esp' ); ?>">
					<ol>
						<?php foreach ( $crumbs as $i => $c ) : ?>
							<li>
								<?php if ( $c[1] ) : ?>
									<a href="<?php echo esc_url( $c[1] ); ?>"><?php echo esc_html( $c[0] ); ?></a>
								<?php else : ?>
									<span aria-current="page"><?php echo esc_html( $c[0] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</nav>
			<?php endif; ?>
			<?php echo esp_eyebrow( $f['eyebrow'], 'light' === $f['theme'] ? '' : 'is-light' ); // phpcs:ignore ?>
			<?php $esp_tags = array_values( array_filter( (array) $f['tags'], function ( $t ) { return ! empty( $t['text'] ); } ) ); ?>
			<?php if ( $esp_tags ) : ?>
				<div class="esp-phero__tags">
					<?php foreach ( $esp_tags as $t ) : ?>
						<span class="esp-tag esp-tag--<?php echo esc_attr( $t['style'] ? $t['style'] : 'prolotherapy' ); ?>"><?php echo esc_html( $t['text'] ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php if ( $f['title'] ) : ?>
				<h1 class="esp-phero__title"><?php esp_t( $f['title'] ); ?></h1>
			<?php endif; ?>
			<?php if ( $f['text'] ) : ?>
				<p class="esp-phero__lead"><?php esp_t( $f['text'] ); ?></p>
			<?php endif; ?>
			<?php if ( $chips ) : ?>
				<ul class="esp-phero__chips">
					<?php foreach ( $chips as $c ) : ?>
						<li><?php echo esp_icon( $c['icon'] ); // phpcs:ignore ?><span><?php esp_t( $c['text'] ); ?></span></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $f['primary'] || $f['secondary'] ) : ?>
				<div class="esp-phero__btns">
					<?php echo esp_button( $f['primary'], array( 'variant' => 'primary', 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
					<?php echo esp_button( $f['secondary'], array( 'variant' => 'light' === $f['theme'] ? 'outline' : 'outline-light' ) ); // phpcs:ignore ?>
				</div>
			<?php endif; ?>
			<?php if ( $f['note'] ) : ?>
				<p class="esp-phero__note"><?php esp_t( $f['note'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $has_img ) : ?>
			<div class="esp-phero__photo">
				<?php echo esp_img( $f['image'], array( 'style' => 'object-position:' . ( $f['focus'] ? $f['focus'] : 'center' ), 'fetchpriority' => 'high', 'loading' => 'eager' ), 'large' ); // phpcs:ignore ?>
			</div>
		<?php endif; ?>
	</div>
</section>
