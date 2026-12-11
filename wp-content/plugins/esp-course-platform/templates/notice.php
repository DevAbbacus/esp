<?php
/**
 * Generic notice box.
 *
 * @package ESP\CoursePlatform
 * @var array $vars
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="espcp espcp-notice" role="status">
	<h2 class="espcp-h3"><?php echo esc_html( $vars['title'] ); ?></h2>
	<?php if ( ! empty( $vars['text'] ) ) : ?><p><?php echo esc_html( $vars['text'] ); ?></p><?php endif; ?>
	<?php if ( ! empty( $vars['link'] ) ) : ?><p><a class="esp-btn esp-btn--primary espcp-btn" href="<?php echo esc_url( $vars['link'] ); ?>"><?php echo esc_html( $vars['link_label'] ); ?></a></p><?php endif; ?>
</div>
