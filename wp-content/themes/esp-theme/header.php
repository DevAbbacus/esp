<?php
/**
 * Site header: top bar + main header + mobile drawer.
 *
 * @package ESP
 */

$esp_logo  = esp_opt( 'logo' );
$esp_email = esp_opt( 'email' );
$esp_langs = esp_languages();
$esp_chip  = esp_link( esp_opt( 'header_chip' ) );
if ( function_exists( 'esp_get_next_course' ) ) {
	$esp_next = esp_get_next_course();
	if ( $esp_next ) {
		$esp_city = esp_course_short_location( $esp_next['location'] );
		$esp_when = trim( $esp_next['day'] . ' ' . $esp_next['month'] );
		$esp_chip = array(
			'title'  => sprintf(
				/* translators: 1: course date, 2: city */
				__( 'Next: %1$s%2$s', 'esp' ),
				$esp_when,
				$esp_city ? ' · ' . $esp_city : ''
			),
			'url'    => esp_course_page_url( $esp_next ),
			'target' => '',
		);
	}
}
$esp_cta   = esp_opt( 'header_cta' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'esp' ); ?></a>

<div class="esp-topbar">
	<div class="esp-container esp-topbar__inner">
		<p class="esp-topbar__loc"><?php echo esp_icon( 'pin' ); // phpcs:ignore ?><span><?php esp_t( esp_opt( 'topbar_text' ) ); ?></span></p>
		<div class="esp-topbar__right">
			<?php if ( $esp_email ) : ?>
				<a class="esp-topbar__mail" href="mailto:<?php echo esc_attr( antispambot( $esp_email ) ); ?>"><?php echo esp_icon( 'mail' ); // phpcs:ignore ?><?php echo esc_html( antispambot( $esp_email ) ); ?></a>
			<?php endif; ?>
			<?php if ( $esp_langs ) : ?>
				<nav class="esp-lang" aria-label="<?php esc_attr_e( 'Language', 'esp' ); ?>">
					<?php foreach ( $esp_langs as $i => $l ) : ?>
						<?php if ( $i > 0 ) : ?><span class="esp-lang__sep" aria-hidden="true">/ </span><?php endif; ?>
						<?php if ( ! empty( $l['current'] ) ) : ?>
							<span class="is-current" aria-current="true"><?php echo esc_html( $l['label'] ); ?></span>
						<?php else : ?>
							<a href="<?php echo esc_url( $l['url'] ); ?>" hreflang="<?php echo esc_attr( $l['code'] ); ?>" lang="<?php echo esc_attr( $l['code'] ); ?>"><?php echo esc_html( $l['label'] ); ?></a>
						<?php endif; ?>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</div>
</div>

<header class="esp-header" id="esp-header">
	<div class="esp-header__inner">
		<a class="esp-header__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			<?php echo esp_img( $esp_logo ? $esp_logo : 'img:logo.svg', array( 'alt' => get_bloginfo( 'name' ), 'loading' => 'eager' ) ); // phpcs:ignore ?>
		</a>
		<nav class="esp-nav" aria-label="<?php esc_attr_e( 'Primary', 'esp' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'esp-nav__list',
					'fallback_cb'    => false,
					'depth'          => 2,
				)
			);
			?>
		</nav>
		<div class="esp-header__actions">
			<?php if ( $esp_chip ) : ?>
				<a class="esp-chip esp-header__chip"<?php echo esp_link_attrs( $esp_chip ); // phpcs:ignore ?>><?php echo esp_icon( 'calendar-blue' ); // phpcs:ignore ?><?php echo esc_html( $esp_chip['title'] ); ?></a>
			<?php endif; ?>
			<?php
			if ( function_exists( 'esp_header_account_html' ) ) {
				echo esp_header_account_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
			<?php echo esp_button( $esp_cta, array( 'icon_after' => 'arrow-white', 'class' => 'esp-header__cta' ) ); // phpcs:ignore ?>
		</div>
		<button class="esp-burger" type="button" aria-controls="esp-drawer" aria-expanded="false" aria-label="<?php esc_attr_e( 'Open menu', 'esp' ); ?>">
			<span></span><span></span><span></span>
		</button>
	</div>
</header>

<div class="esp-drawer" id="esp-drawer" aria-hidden="true">
	<div class="esp-drawer__backdrop" data-esp-close></div>
	<div class="esp-drawer__panel" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'esp' ); ?>">
		<div class="esp-drawer__head">
			<a class="esp-drawer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
				<?php echo esp_img( $esp_logo ? $esp_logo : 'img:logo.svg', array( 'alt' => get_bloginfo( 'name' ) ) ); // phpcs:ignore ?>
			</a>
			<button class="esp-drawer__close" type="button" data-esp-close aria-label="<?php esc_attr_e( 'Close menu', 'esp' ); ?>">&times;</button>
		</div>
		<nav class="esp-nav esp-nav--mobile" aria-label="<?php esc_attr_e( 'Mobile', 'esp' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'esp-nav__list',
					'fallback_cb'    => false,
					'depth'          => 2,
				)
			);
			?>
		</nav>
		<?php if ( $esp_chip ) : ?>
			<a class="esp-chip esp-header__chip-m"<?php echo esp_link_attrs( $esp_chip ); // phpcs:ignore ?>><?php echo esp_icon( 'calendar-blue' ); // phpcs:ignore ?><?php echo esc_html( $esp_chip['title'] ); ?></a>
		<?php endif; ?>
		<?php echo esp_button( $esp_cta, array( 'icon_after' => 'arrow-white' ) ); // phpcs:ignore ?>
	</div>
</div>

<main id="main" class="esp-main">
