<?php
/**
 * Automatic site setup on theme activation.
 *
 * On activation the theme:
 *  1. installs + activates Secure Custom Fields (when the server allows it),
 *  2. imports every design image into the Media Library,
 *  3. creates all pages with their sections and default content,
 *  4. seeds the global ESP Settings (top bar, header, footer…),
 *  5. creates the menus and assigns them to their locations,
 *  6. sets the static front page and pretty permalinks.
 *
 * Every step is idempotent: re-activating never duplicates pages, media or menus.
 * Appearance → ESP Setup lets an admin re-run it or reset pages to the design defaults.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

define( 'ESP_SETUP_VERSION', '2' );

add_action( 'after_switch_theme', 'esp_on_activate' );

/**
 * Activation entry point.
 */
function esp_on_activate() {
	esp_maybe_install_scf();
	esp_run_setup( false );
}

/**
 * Also run once if the theme files are updated / deployed without re-activation.
 */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'esp_setup_version' ) !== ESP_SETUP_VERSION && current_user_can( 'manage_options' ) ) {
			esp_run_setup( false );
		}
	}
);

/* -------------------------------------------------------------------------
 * 1. Secure Custom Fields
 * ---------------------------------------------------------------------- */

/**
 * Install and activate SCF from WordPress.org when no SCF/ACF is active.
 */
function esp_maybe_install_scf() {
	if ( esp_has_scf() || class_exists( 'ACF' ) ) {
		return true;
	}
	if ( ! current_user_can( 'install_plugins' ) && ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$candidates = array(
		'secure-custom-fields/secure-custom-fields.php',
		'advanced-custom-fields/acf.php',
		'advanced-custom-fields-pro/acf.php',
	);
	foreach ( $candidates as $plugin ) {
		if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
			$result = activate_plugin( $plugin );
			return ! is_wp_error( $result );
		}
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	if ( 'direct' !== get_filesystem_method() ) {
		update_option( 'esp_scf_notice', 'filesystem' );
		return false;
	}

	$api = plugins_api(
		'plugin_information',
		array(
			'slug'   => 'secure-custom-fields',
			'fields' => array( 'sections' => false ),
		)
	);
	if ( is_wp_error( $api ) ) {
		update_option( 'esp_scf_notice', 'download' );
		return false;
	}
	$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
	$result   = $upgrader->install( $api->download_link );
	if ( ! $result || is_wp_error( $result ) ) {
		update_option( 'esp_scf_notice', 'install' );
		return false;
	}
	$activated = activate_plugin( 'secure-custom-fields/secure-custom-fields.php' );
	if ( is_wp_error( $activated ) ) {
		update_option( 'esp_scf_notice', 'activate' );
		return false;
	}
	delete_option( 'esp_scf_notice' );
	return true;
}

add_action(
	'admin_notices',
	function () {
		if ( esp_has_scf() || ! current_user_can( 'install_plugins' ) ) {
			return;
		}
		$url = wp_nonce_url( admin_url( 'themes.php?page=esp-setup&esp_action=install_scf' ), 'esp_setup' );
		echo '<div class="notice notice-warning"><p><strong>ESP theme:</strong> ';
		esc_html_e( 'The site works without it, but to edit the page sections and global settings please install the free Secure Custom Fields plugin.', 'esp' );
		echo ' <a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Install Secure Custom Fields', 'esp' ) . '</a></p></div>';
	}
);

/* -------------------------------------------------------------------------
 * 2–6. Content setup
 * ---------------------------------------------------------------------- */

/**
 * Page definitions: key => args. Content comes from inc/content/{key}.php.
 */
function esp_pages_definition() {
	return include ESP_DIR . '/inc/content/pages.php';
}

/**
 * Run (or re-run) the setup.
 *
 * @param bool $reset Overwrite the content of existing ESP pages with the design defaults.
 */
function esp_run_setup( $reset = false ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
	esp_import_media();
	$from = (string) get_option( 'esp_setup_version' );
	$ids  = esp_setup_pages( $reset );
	esp_setup_options( $reset );
	esp_setup_courses( $reset );
	if ( function_exists( 'esp_setup_galleries' ) ) {
		esp_setup_galleries( $reset );
	}
	if ( '' !== $from && version_compare( $from, '2', '<' ) && ! $reset ) {
		esp_upgrade_2();
	}
	esp_setup_menus( $ids );
	if ( function_exists( 'esp_cf7_setup' ) ) {
		esp_cf7_setup();
	}

	if ( isset( $ids['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
	}
	if ( isset( $ids['privacy'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['privacy'] );
	}
	if ( ! get_option( 'esp_setup_version' ) ) {
		update_option( 'blogname', 'European School of Prolotherapy' );
		update_option( 'blogdescription', 'Training in prolotherapy and Perineural Injection Treatment (PIT)' );
	}
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	flush_rewrite_rules( false );
	update_option( 'esp_setup_version', ESP_SETUP_VERSION );
	update_option( 'esp_setup_last_run', time() );
}

/**
 * Import every image in assets/img into the Media Library (once).
 *
 * @return array filename => attachment ID.
 */
function esp_import_media() {
	$map = (array) get_option( 'esp_media_map', array() );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	if ( ! defined( 'ESP_IMPORTING' ) ) {
		define( 'ESP_IMPORTING', true );
	}

	foreach ( (array) glob( ESP_DIR . '/assets/img/*.{jpg,jpeg,png,webp,gif,svg}', GLOB_BRACE ) as $file ) {
		$name = basename( $file );
		if ( ! empty( $map[ $name ] ) && get_post( $map[ $name ] ) ) {
			continue;
		}
		// Reuse an attachment imported earlier (e.g. option was deleted).
		$existing = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'meta_key'       => '_esp_asset', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $name, // phpcs:ignore WordPress.DB.SlowDBQuery
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $existing ) {
			$map[ $name ] = (int) $existing[0];
			continue;
		}
		$upload = wp_upload_bits( 'esp-' . $name, null, (string) file_get_contents( $file ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! empty( $upload['error'] ) ) {
			continue;
		}
		$type = wp_check_filetype( $upload['file'] );
		$mime = $type['type'] ? $type['type'] : ( '.svg' === substr( $name, -4 ) ? 'image/svg+xml' : 'image/jpeg' );
		$id   = wp_insert_attachment(
			array(
				'post_mime_type' => $mime,
				'post_title'     => ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $name, PATHINFO_FILENAME ) ) ),
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		if ( 'image/svg+xml' !== $mime ) {
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
		}
		update_post_meta( $id, '_esp_asset', $name );
		update_post_meta( $id, '_wp_attachment_image_alt', esp_default_alt( $name ) );
		$map[ $name ] = (int) $id;
	}
	update_option( 'esp_media_map', $map, false );
	return $map;
}

/**
 * Human alt text for imported design images.
 */
function esp_default_alt( $file ) {
	$alts = include ESP_DIR . '/inc/content/alts.php';
	if ( isset( $alts[ $file ] ) ) {
		return $alts[ $file ];
	}
	return ucfirst( str_replace( array( '-', '_' ), ' ', pathinfo( $file, PATHINFO_FILENAME ) ) );
}

/**
 * Resolver for "img:file.jpg" references → attachment ID.
 */
function esp_media_resolver( $value ) {
	static $map = null;
	if ( null === $map ) {
		$map = (array) get_option( 'esp_media_map', array() );
	}
	if ( is_string( $value ) && 0 === strpos( $value, 'img:' ) ) {
		$file = substr( $value, 4 );
		return isset( $map[ $file ] ) ? (int) $map[ $file ] : $value;
	}
	return $value;
}

/**
 * Build the block markup for a page from its content file.
 */
function esp_page_content( $key ) {
	$file = ESP_DIR . '/inc/content/' . $key . '.php';
	if ( ! file_exists( $file ) ) {
		return '';
	}
	$blocks = include $file;
	if ( is_string( $blocks ) ) {
		return $blocks; // Plain HTML / core blocks.
	}
	$out = array();
	foreach ( (array) $blocks as $b ) {
		if ( empty( $b ) ) {
			continue;
		}
		$out[] = esp_serialize_block( $b[0], $b[1], 'esp_media_resolver' );
	}
	return implode( "\n\n", $out );
}

/**
 * Reuse a block definition from another content file (e.g. a homepage section
 * that also appears on an inner page), optionally overriding some values.
 *
 * @param string $file      Content file key (e.g. 'home').
 * @param string $name      Block name (e.g. 'esp/conditions').
 * @param int    $nth       Which occurrence (0-based).
 * @param array  $overrides Values to replace.
 */
function esp_content_block( $file, $name, $nth = 0, $overrides = array() ) {
	static $cache = array();
	if ( ! isset( $cache[ $file ] ) ) {
		$path           = ESP_DIR . '/inc/content/' . $file . '.php';
		$cache[ $file ] = file_exists( $path ) ? (array) include $path : array();
	}
	$i = 0;
	foreach ( $cache[ $file ] as $b ) {
		if ( is_array( $b ) && $b[0] === $name ) {
			if ( $i === $nth ) {
				return array( $name, array_replace( $b[1], $overrides ) );
			}
			++$i;
		}
	}
	return null;
}

/**
 * Find an ESP page by key.
 */
function esp_find_page( $key ) {
	$found = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future' ),
			'meta_key'       => '_esp_page', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $found ? (int) $found[0] : 0;
}

/**
 * Create (or reset) all pages.
 *
 * @return array key => page ID.
 */
function esp_setup_pages( $reset = false ) {
	$ids = array();
	foreach ( esp_pages_definition() as $key => $p ) {
		$parent = ( ! empty( $p['parent'] ) && isset( $ids[ $p['parent'] ] ) ) ? $ids[ $p['parent'] ] : 0;
		$id     = esp_find_page( $key );

		if ( ! $id ) {
			// Adopt an existing page with the same slug instead of duplicating it.
			$same = get_page_by_path( ( $parent ? get_post_field( 'post_name', $parent ) . '/' : '' ) . $p['slug'], OBJECT, 'page' );
			if ( $same && 'trash' !== $same->post_status ) {
				$id = (int) $same->ID;
				update_post_meta( $id, '_esp_page', $key );
				$reset_this = true;
			}
		}

		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $p['title'],
					'post_name'    => $p['slug'],
					'post_parent'  => $parent,
					'menu_order'   => isset( $p['order'] ) ? (int) $p['order'] : 0,
					'post_content' => wp_slash( esp_page_content( $key ) ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_esp_page', $key );
		} elseif ( $reset || ! empty( $reset_this ) ) {
			wp_update_post(
				array(
					'ID'           => $id,
					'post_title'   => $p['title'],
					'post_parent'  => $parent,
					'post_status'  => 'publish',
					'post_content' => wp_slash( esp_page_content( $key ) ),
				)
			);
		}
		unset( $reset_this );
		$ids[ $key ] = (int) $id;
	}
	update_option( 'esp_page_ids', $ids, false );
	return $ids;
}

/**
 * Seed global settings in SCF storage format.
 */
function esp_setup_options( $reset = false ) {
	if ( get_option( 'esp_options_seeded' ) && ! $reset ) {
		return;
	}
	$defaults = include ESP_DIR . '/inc/content/options.php';
	$flat     = esp_flatten( esp_options_schema(), $defaults, 'options', 'esp_media_resolver' );
	foreach ( $flat as $name => $value ) {
		// SCF stores values as "options_{name}" and field references as "_options_{name}".
		$option = ( '_' === $name[0] ) ? '_options_' . substr( $name, 1 ) : 'options_' . $name;
		update_option( $option, $value, false );
	}
	update_option( 'esp_options_seeded', 1 );
}

/**
 * Create menus and assign locations.
 */
function esp_setup_menus( $ids ) {
	$menus     = include ESP_DIR . '/inc/content/menus.php';
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );

	foreach ( $menus as $location => $menu ) {
		$obj = wp_get_nav_menu_object( $menu['name'] );
		if ( $obj ) {
			$menu_id = (int) $obj->term_id;
		} else {
			$menu_id = wp_create_nav_menu( $menu['name'] );
			if ( is_wp_error( $menu_id ) ) {
				continue;
			}
			foreach ( $menu['items'] as $pos => $item ) {
				esp_add_menu_item( $menu_id, $item, $ids, $pos + 1, 0 );
			}
		}
		if ( empty( $locations[ $location ] ) || ! wp_get_nav_menu_object( $locations[ $location ] ) ) {
			$locations[ $location ] = $menu_id;
		}
	}
	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Add one menu item (page by key or custom link), with optional children.
 */
function esp_add_menu_item( $menu_id, $item, $ids, $pos, $parent ) {
	$args = array(
		'menu-item-title'     => $item['title'],
		'menu-item-status'    => 'publish',
		'menu-item-position'  => $pos,
		'menu-item-parent-id' => $parent,
	);
	if ( ! empty( $item['page'] ) && isset( $ids[ $item['page'] ] ) ) {
		$args['menu-item-object-id'] = $ids[ $item['page'] ];
		$args['menu-item-object']    = 'page';
		$args['menu-item-type']      = 'post_type';
	} else {
		$args['menu-item-url']  = esp_url( isset( $item['url'] ) ? $item['url'] : '#' );
		$args['menu-item-type'] = 'custom';
	}
	$item_id = wp_update_nav_menu_item( $menu_id, 0, $args );
	if ( ! is_wp_error( $item_id ) && ! empty( $item['children'] ) ) {
		foreach ( $item['children'] as $i => $child ) {
			esp_add_menu_item( $menu_id, $child, $ids, $i + 1, $item_id );
		}
	}
}

/* -------------------------------------------------------------------------
 * Admin screen: Appearance → ESP Setup
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_theme_page( __( 'ESP Setup', 'esp' ), __( 'ESP Setup', 'esp' ), 'manage_options', 'esp-setup', 'esp_setup_screen' );
	}
);

add_action(
	'admin_init',
	function () {
		if ( empty( $_GET['page'] ) || 'esp-setup' !== $_GET['page'] || empty( $_GET['esp_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		check_admin_referer( 'esp_setup' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'esp' ) );
		}
		$action = sanitize_key( $_GET['esp_action'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$done   = 'ok';
		if ( 'install_scf' === $action ) {
			$done = esp_maybe_install_scf() ? 'scf' : 'scf_failed';
		} elseif ( 'run' === $action ) {
			esp_run_setup( false );
		} elseif ( 'reset' === $action ) {
			esp_run_setup( true );
			$done = 'reset';
		}
		wp_safe_redirect( admin_url( 'themes.php?page=esp-setup&esp_done=' . $done ) );
		exit;
	}
);

/**
 * Render the setup screen.
 */
function esp_setup_screen() {
	$ids  = (array) get_option( 'esp_page_ids', array() );
	$done = isset( $_GET['esp_done'] ) ? sanitize_key( $_GET['esp_done'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$msgs = array(
		'ok'         => __( 'Setup completed. Missing pages, media, menus and settings were created.', 'esp' ),
		'reset'      => __( 'All ESP pages and settings were reset to the design defaults.', 'esp' ),
		'scf'        => __( 'Secure Custom Fields is installed and active.', 'esp' ),
		'scf_failed' => __( 'Secure Custom Fields could not be installed automatically. Please install it from Plugins → Add New.', 'esp' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'ESP Setup', 'esp' ); ?></h1>
		<?php if ( isset( $msgs[ $done ] ) ) : ?>
			<div class="notice notice-<?php echo 'scf_failed' === $done ? 'error' : 'success'; ?>"><p><?php echo esc_html( $msgs[ $done ] ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'The theme created the whole website on activation. Use these tools to recreate anything that was deleted, or to restore the original design content.', 'esp' ); ?></p>
		<table class="widefat striped" style="max-width:760px">
			<thead><tr><th><?php esc_html_e( 'Page', 'esp' ); ?></th><th><?php esc_html_e( 'Status', 'esp' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( esp_pages_definition() as $key => $p ) : ?>
				<?php $pid = isset( $ids[ $key ] ) ? (int) $ids[ $key ] : 0; ?>
				<tr>
					<td><?php echo esc_html( $p['title'] ); ?></td>
					<td>
						<?php if ( $pid && get_post( $pid ) ) : ?>
							<a href="<?php echo esc_url( get_permalink( $pid ) ); ?>"><?php esc_html_e( 'View', 'esp' ); ?></a> ·
							<a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><?php esc_html_e( 'Edit', 'esp' ); ?></a>
						<?php else : ?>
							<?php esc_html_e( 'Missing', 'esp' ); ?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			SCF: <strong><?php echo esp_has_scf() ? esc_html__( 'active', 'esp' ) : esc_html__( 'not active', 'esp' ); ?></strong>
			<?php if ( ! esp_has_scf() ) : ?>
				— <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'themes.php?page=esp-setup&esp_action=install_scf' ), 'esp_setup' ) ); ?>"><?php esc_html_e( 'Install Secure Custom Fields', 'esp' ); ?></a>
			<?php endif; ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'themes.php?page=esp-setup&esp_action=run' ), 'esp_setup' ) ); ?>"><?php esc_html_e( 'Create missing content', 'esp' ); ?></a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'themes.php?page=esp-setup&esp_action=reset' ), 'esp_setup' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'This overwrites the content of every ESP page and the ESP Settings with the original design content. Continue?', 'esp' ) ); ?>');"><?php esc_html_e( 'Reset pages to design defaults', 'esp' ); ?></a>
		</p>
	</div>
	<?php
}

/**
 * Upgrade to setup version 2 (QA round 1) on sites installed earlier.
 * Only content that still matches the version 1 defaults is changed.
 */
function esp_upgrade_2() {
	// The December 2026 Master Class is not listed in the course calendars.
	$mc = get_posts(
		array(
			'post_type'      => 'esp_course',
			'post_status'    => 'any',
			'meta_key'       => '_esp_key', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => 'masterclass-abano-2026-12', // phpcs:ignore WordPress.DB.SlowDBQuery
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $mc && '' === (string) get_post_meta( $mc[0], 'hide_list', true ) ) {
		foreach ( esp_flatten( esp_course_schema(), array( 'hide_list' => 1 ), 'course', 'esp_media_resolver' ) as $k => $v ) {
			update_post_meta( $mc[0], $k, $v );
		}
	}

	// Master Class page: "Other upcoming courses" lists the three courses of the design.
	$page = esp_find_page( 'course-master' );
	$old  = esp_content_block( 'course-basic', 'esp/course-list', 0, array( 'categories' => array( 'prolotherapy', 'pit' ) ) );
	$new  = null;
	foreach ( (array) include ESP_DIR . '/inc/content/course-master.php' as $b ) {
		if ( is_array( $b ) && 'esp/course-list' === $b[0] ) {
			$new = $b;
		}
	}
	if ( ! $page || ! $old || ! $new ) {
		return;
	}
	$old_data = parse_blocks( esp_serialize_block( $old[0], $old[1], 'esp_media_resolver' ) );
	$old_data = isset( $old_data[0]['attrs']['data'] ) ? $old_data[0]['attrs']['data'] : null;
	$blocks   = parse_blocks( get_post_field( 'post_content', $page ) );
	$changed  = false;
	foreach ( $blocks as $i => $b ) {
		if ( 'esp/course-list' === $b['blockName'] && isset( $b['attrs']['data'] ) && $old_data == $b['attrs']['data'] ) { // phpcs:ignore Universal.Operators.StrictComparisons
			$fresh = parse_blocks( esp_serialize_block( $new[0], $new[1], 'esp_media_resolver' ) );
			if ( ! empty( $fresh[0]['blockName'] ) ) {
				$fresh[0]['attrs'] = array_merge( $fresh[0]['attrs'], array_diff_key( $b['attrs'], array( 'data' => 1 ) ) );
				$blocks[ $i ]      = $fresh[0];
				$changed           = true;
			}
		}
	}
	if ( $changed ) {
		wp_update_post(
			array(
				'ID'           => $page,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			)
		);
	}
}
