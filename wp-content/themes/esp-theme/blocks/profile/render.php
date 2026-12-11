<?php
/**
 * Profile (faculty) section.
 *
 * @package ESP
 * @var array $block
 */

$f     = esp_block_fields( $block );
$creds = array_filter( (array) $f['credentials'] );
$btns  = array_filter( (array) $f['buttons'] );
?>
<section<?php echo esp_section_attrs( $block, 'esp-prof', $f ); // phpcs:ignore ?>>
	<div class="esp-container esp-prof__grid">
		<div class="esp-prof__photo esp-reveal">
			<?php echo esp_img( $f['image'], array( 'alt' => wp_strip_all_tags( (string) $f['name'] ) ) ); // phpcs:ignore ?>
		</div>
		<div class="esp-prof__body">
			<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
			<?php if ( $f['name'] ) : ?>
				<h2 class="esp-h2 esp-prof__name"><?php esp_t( $f['name'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['role'] ) : ?>
				<p class="esp-prof__role"><?php esp_t( $f['role'] ); ?></p>
			<?php endif; ?>
			<?php if ( $f['lead'] ) : ?>
				<p class="esp-prof__lead"><?php esp_t( $f['lead'] ); ?></p>
			<?php endif; ?>
			<?php echo esp_paras( $f['text'], 'esp-prof__text' ); // phpcs:ignore ?>
			<?php if ( $creds ) : ?>
				<ul class="esp-prof__creds">
					<?php foreach ( $creds as $c ) : ?>
						<li class="esp-prof__cred">
							<span class="esp-prof__cred-icon"><?php echo esp_icon( $c['icon'] ); // phpcs:ignore ?></span>
							<span>
								<strong class="esp-prof__cred-title"><?php esp_t( $c['title'] ); ?></strong>
								<span class="esp-prof__cred-text"><?php esp_t( $c['text'] ); ?></span>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( $btns ) : ?>
				<div class="esp-prof__btns">
					<?php foreach ( $btns as $b ) : ?>
						<?php
						$after = ( isset( $b['position'] ) && 'after' === $b['position'] );
						echo esp_button( // phpcs:ignore
							$b['link'],
							array(
								'variant'     => 'outline',
								'icon_before' => $after ? '' : $b['icon'],
								'icon_after'  => $after ? $b['icon'] : '',
							)
						);
						?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
