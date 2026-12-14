<?php
/**
 * Gallery albums: custom post type + taxonomy + SCF fields + helpers + AJAX load more.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default gallery categories (slug => label).
 */
function esp_gallery_categories() {
	return array(
		'course'      => __( 'Course', 'esp' ),
		'mission'     => __( 'Mission', 'esp' ),
		'masterclass' => __( 'Master Class', 'esp' ),
	);
}

/**
 * Plural labels for filter buttons.
 */
function esp_gallery_category_plurals() {
	return array(
		'course'      => __( 'Courses', 'esp' ),
		'mission'     => __( 'Missions', 'esp' ),
		'masterclass' => __( 'Master Class', 'esp' ),
	);
}

/**
 * Gallery fields schema.
 */
function esp_gallery_schema() {
	return array(
		'event_date'   => array(
			'type'         => 'text',
			'label'        => 'Event date',
			'width'        => 33,
			'instructions' => 'e.g. 31 Aug – 4 Sep 2026',
		),
		'location'     => array(
			'type'         => 'text',
			'label'        => 'Location (optional)',
			'width'        => 33,
			'instructions' => 'e.g. Sofia, Bulgaria',
		),
		'count'        => array(
			'type'         => 'number',
			'label'        => 'Photo count override (optional)',
			'width'        => 34,
			'instructions' => 'Leave empty to count automatically from the gallery photos below.',
		),
		'photos'       => array(
			'type'         => 'gallery',
			'label'        => 'Album photos',
			'instructions' => 'All photos shown on this gallery detail page (click to open in lightbox).',
		),
		'external_url' => array(
			'type'         => 'url',
			'label'        => 'External album URL (optional)',
			'instructions' => 'Leave empty to open this gallery detail page.',
		),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'esp_gallery',
			array(
				'labels'             => array(
					'name'          => __( 'Galleries', 'esp' ),
					'singular_name' => __( 'Gallery', 'esp' ),
					'add_new_item'  => __( 'Add gallery', 'esp' ),
					'edit_item'     => __( 'Edit gallery', 'esp' ),
					'menu_name'     => __( 'Gallery', 'esp' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'has_archive'        => 'gallery',
				'rewrite'            => array(
					'slug'       => 'gallery',
					'with_front' => false,
				),
				'menu_icon'          => 'dashicons-format-gallery',
				'menu_position'      => 22,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			)
		);

		register_taxonomy(
			'esp_gallery_cat',
			array( 'esp_gallery' ),
			array(
				'labels'            => array(
					'name'          => __( 'Gallery Categories', 'esp' ),
					'singular_name' => __( 'Gallery Category', 'esp' ),
					'menu_name'     => __( 'Categories', 'esp' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => 'gallery-category',
					'with_front' => false,
				),
			)
		);

		// Ensure default 3 categories exist.
		if ( ! get_option( 'esp_gallery_cats_seeded' ) ) {
			foreach ( esp_gallery_categories() as $slug => $name ) {
				if ( ! term_exists( $slug, 'esp_gallery_cat' ) ) {
					wp_insert_term( $name, 'esp_gallery_cat', array( 'slug' => $slug ) );
				}
			}
			update_option( 'esp_gallery_cats_seeded', 1 );
		}
	}
);

add_action(
	'acf/init',
	function () {
		acf_add_local_field_group(
			array(
				'key'      => 'group_esp_gallery',
				'title'    => __( 'Gallery details', 'esp' ),
				'fields'   => esp_schema_to_acf( esp_gallery_schema(), 'gallery' ),
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'esp_gallery',
						),
					),
				),
			)
		);
	}
);

/**
 * Admin list columns.
 */
add_filter(
	'manage_esp_gallery_posts_columns',
	function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['esp_gal_date']  = __( 'Event date', 'esp' );
				$new['esp_gal_count'] = __( 'Photos', 'esp' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_esp_gallery_posts_custom_column',
	function ( $col, $id ) {
		$g = esp_gallery_data( $id );
		if ( 'esp_gal_date' === $col ) {
			echo esc_html( $g['event_date'] );
		} elseif ( 'esp_gal_count' === $col ) {
			echo esc_html( $g['count'] ? $g['count'] : '—' );
		}
	},
	10,
	2
);

/**
 * Field values for a gallery post.
 */
function esp_gallery_data( $id ) {
	$schema = esp_gallery_schema();
	if ( esp_has_scf() ) {
		$data = array();
		foreach ( $schema as $name => $def ) {
			$data[ $name ] = get_field( $name, $id );
		}
	} else {
		$data = esp_unflatten(
			$schema,
			function ( $n ) use ( $id ) {
				$v = get_post_meta( $id, $n, true );
				return '' === $v ? null : $v;
			}
		);
	}

	$terms    = get_the_terms( $id, 'esp_gallery_cat' );
	$cat_slug = 'course';
	$cat_name = __( 'Course', 'esp' );
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		$cat_slug = $terms[0]->slug;
		$cat_name = $terms[0]->name;
	}

	$photos = array_values( array_filter( (array) ( isset( $data['photos'] ) ? $data['photos'] : array() ) ) );
	$count  = ! empty( $data['count'] ) ? (int) $data['count'] : count( $photos );
	$cover  = (int) get_post_thumbnail_id( $id );
	if ( ! $cover && ! empty( $photos ) ) {
		$first = $photos[0];
		$cover = is_array( $first ) && ! empty( $first['ID'] ) ? (int) $first['ID'] : (int) $first;
	}

	return array(
		'id'           => (int) $id,
		'title'        => get_the_title( $id ),
		'slug'         => get_post_field( 'post_name', $id ),
		'permalink'    => get_permalink( $id ),
		'cover'        => $cover,
		'category'     => $cat_slug,
		'cat_label'    => $cat_name,
		'event_date'   => isset( $data['event_date'] ) ? (string) $data['event_date'] : '',
		'location'     => isset( $data['location'] ) ? (string) $data['location'] : '',
		'photos'       => $photos,
		'count'        => $count,
		'external_url' => isset( $data['external_url'] ) ? (string) $data['external_url'] : '',
	);
}

/**
 * Query gallery posts with pagination and optional category filter.
 */
function esp_get_galleries( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'category' => 'all',
			'per_page' => 5,
			'paged'    => 1,
		)
	);

	$query_args = array(
		'post_type'      => 'esp_gallery',
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, (int) $args['per_page'] ),
		'paged'          => max( 1, (int) $args['paged'] ),
		'orderby'        => array(
			'menu_order' => 'ASC',
			'date'       => 'DESC',
		),
		'fields'         => 'ids',
	);

	if ( $args['category'] && 'all' !== $args['category'] ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'esp_gallery_cat',
				'field'    => 'slug',
				'terms'    => sanitize_title( $args['category'] ),
			),
		);
	}

	$q     = new WP_Query( $query_args );
	$items = array_map( 'esp_gallery_data', $q->posts );

	return array(
		'items'    => $items,
		'total'    => (int) $q->found_posts,
		'max_page' => (int) $q->max_num_pages,
		'paged'    => (int) $args['paged'],
		'has_more' => (int) $args['paged'] < (int) $q->max_num_pages,
	);
}

/**
 * Render a single gallery album card.
 */
function esp_render_gallery_card( $g ) {
	$cat   = esc_attr( $g['category'] );
	$href  = $g['external_url'] ? $g['external_url'] : $g['permalink'];
	$attrs = ' href="' . esc_url( $href ) . '"';
	if ( $g['external_url'] ) {
		$attrs .= ' target="_blank" rel="noopener"';
	}
	ob_start();
	?>
	<article class="esp-album esp-reveal is-in" data-cat="<?php echo $cat; // phpcs:ignore ?>">
		<a class="esp-album__link"<?php echo $attrs; // phpcs:ignore ?>>
			<span class="esp-album__cover">
				<?php
				if ( $g['cover'] ) {
					echo esp_img( $g['cover'], array( 'alt' => wp_strip_all_tags( $g['title'] ) ), 'medium_large' ); // phpcs:ignore
				}
				?>
			</span>
			<span class="esp-album__tag is-<?php echo $cat; // phpcs:ignore ?>"><?php echo esc_html( $g['cat_label'] ); ?></span>
			<span class="esp-album__body">
				<?php if ( $g['event_date'] ) : ?>
					<span class="esp-album__date"><?php esp_t( $g['event_date'] ); ?></span>
				<?php endif; ?>
				<strong class="esp-album__title"><?php esp_t( $g['title'] ); ?></strong>
				<span class="esp-album__meta">
					<?php echo esp_icon( 'camera' ); // phpcs:ignore ?>
					<span>
						<?php
						if ( ! empty( $g['count'] ) ) {
							/* translators: %d: number of photos */
							echo esc_html( sprintf( _n( '%d photo', '%d photos', (int) $g['count'], 'esp' ), (int) $g['count'] ) ) . '&nbsp;&nbsp;·&nbsp;&nbsp;';
						}
						esc_html_e( 'Open album', 'esp' );
						?>
						<span class="esp-album__arrow" aria-hidden="true">→</span>
					</span>
				</span>
				<?php if ( $g['external_url'] ) : ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'esp' ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	</article>
	<?php
	return ob_get_clean();
}

/**
 * Render a single gallery mosaic tile (links to /gallery/{slug}/, no lightbox popup).
 */
function esp_render_gallery_mosaic_item( $g, $is_big = false ) {
	$href  = $g['external_url'] ? $g['external_url'] : $g['permalink'];
	$attrs = ' href="' . esc_url( $href ) . '"';
	if ( $g['external_url'] ) {
		$attrs .= ' target="_blank" rel="noopener"';
	}
	$size = $is_big ? 'large' : 'medium_large';
	ob_start();
	?>
	<a class="esp-gal__photo<?php echo $is_big ? ' is-big' : ''; ?>"<?php echo $attrs; // phpcs:ignore ?> data-cat="<?php echo esc_attr( $g['category'] ); ?>">
		<?php
		if ( $g['cover'] ) {
			echo esp_img( $g['cover'], array( 'alt' => wp_strip_all_tags( $g['title'] ) ), $size ); // phpcs:ignore
		}
		?>
		<span class="esp-gal__caption"><?php esp_t( $g['title'] ); ?></span>
	</a>
	<?php
	return ob_get_clean();
}

/**
 * AJAX handler for gallery category filter + load more (5 per batch).
 */
function esp_ajax_load_galleries() {
	$cat      = isset( $_POST['category'] ) ? sanitize_title( wp_unslash( $_POST['category'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification
	$paged    = isset( $_POST['paged'] ) ? max( 1, (int) $_POST['paged'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
	$per_page = isset( $_POST['per_page'] ) ? max( 1, min( 24, (int) $_POST['per_page'] ) ) : 5; // phpcs:ignore WordPress.Security.NonceVerification

	$res  = esp_get_galleries(
		array(
			'category' => $cat ? $cat : 'all',
			'per_page' => $per_page,
			'paged'    => $paged,
		)
	);
	$html = '';
	foreach ( $res['items'] as $idx => $g ) {
		$html .= esp_render_gallery_mosaic_item( $g, 0 === $idx && 5 === $per_page );
	}

	wp_send_json_success(
		array(
			'html'     => $html,
			'has_more' => $res['has_more'],
			'total'    => $res['total'],
			'paged'    => $res['paged'],
		)
	);
}
add_action( 'wp_ajax_esp_load_galleries', 'esp_ajax_load_galleries' );
add_action( 'wp_ajax_nopriv_esp_load_galleries', 'esp_ajax_load_galleries' );

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_singular( 'esp_gallery' ) || is_post_type_archive( 'esp_gallery' ) || is_tax( 'esp_gallery_cat' ) ) {
			wp_enqueue_style(
				'esp-block-gallery-single',
				ESP_URI . '/blocks/gallery/style.css',
				array( 'esp-main' ),
				esp_asset_ver( 'blocks/gallery/style.css' )
			);
		}
	},
	25
);

/**
 * Gallery listing page (/gallery/): 12 per page, same order as the home block,
 * optional ?gcat=course|mission|masterclass filter.
 */
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() || ! $q->is_main_query() ) {
			return;
		}
		if ( ! $q->is_post_type_archive( 'esp_gallery' ) && ! $q->is_tax( 'esp_gallery_cat' ) ) {
			return;
		}
		$q->set( 'posts_per_page', 12 );
		$q->set(
			'orderby',
			array(
				'menu_order' => 'ASC',
				'date'       => 'DESC',
			)
		);
		$gcat = isset( $_GET['gcat'] ) ? sanitize_title( wp_unslash( $_GET['gcat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $gcat && $q->is_post_type_archive( 'esp_gallery' ) ) {
			$q->set(
				'tax_query', // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					array(
						'taxonomy' => 'esp_gallery_cat',
						'field'    => 'slug',
						'terms'    => $gcat,
					),
				)
			);
		}
	}
);

/**
 * URL of the gallery listing page, optionally filtered by category slug.
 */
function esp_gallery_archive_url( $cat = '' ) {
	$url = get_post_type_archive_link( 'esp_gallery' );
	if ( ! $url ) {
		$url = home_url( '/gallery/' );
	}
	return $cat && 'all' !== $cat ? add_query_arg( 'gcat', sanitize_title( $cat ), $url ) : $url;
}

/**
 * Published gallery counts per category slug, plus 'all'.
 */
function esp_gallery_counts() {
	$counts = array( 'all' => (int) wp_count_posts( 'esp_gallery' )->publish );
	foreach ( array_keys( esp_gallery_categories() ) as $slug ) {
		$r              = esp_get_galleries(
			array(
				'category' => $slug,
				'per_page' => 1,
			)
		);
		$counts[ $slug ] = (int) $r['total'];
	}
	return $counts;
}

// A published gallery without a category is shown as "Course"; store it so filters/counts include it.
add_action(
	'save_post_esp_gallery',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}
		$terms = wp_get_object_terms( $post_id, 'esp_gallery_cat', array( 'fields' => 'ids' ) );
		if ( empty( $terms ) && ! is_wp_error( $terms ) && term_exists( 'course', 'esp_gallery_cat' ) ) {
			wp_set_object_terms( $post_id, 'course', 'esp_gallery_cat' );
		}
	},
	20,
	2
);

// One-time rewrite flush so /gallery/ starts working after has_archive was enabled.
add_action(
	'init',
	function () {
		if ( get_option( 'esp_gallery_archive_flushed' ) !== '1' ) {
			flush_rewrite_rules( false );
			update_option( 'esp_gallery_archive_flushed', '1' );
		}
	},
	99
);

/**
 * Seed default gallery categories & albums (idempotent).
 */
function esp_setup_galleries( $reset = false ) {
	foreach ( esp_gallery_categories() as $slug => $name ) {
		if ( ! term_exists( $slug, 'esp_gallery_cat' ) ) {
			wp_insert_term( $name, 'esp_gallery_cat', array( 'slug' => $slug ) );
		}
	}
	update_option( 'esp_gallery_cats_seeded', 1 );

	$existing = get_posts(
		array(
			'post_type'      => 'esp_gallery',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	if ( $existing && ! $reset ) {
		return;
	}

	$defaults = array(
		array( 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'cat' => 'course', 'date' => '14–15 November 2026', 'count' => 47, 'cover' => 'album-ferrara-nov-2026.jpg' ),
		array( 'title' => 'Basic neuroprolotherapy (PIT) course · Ferrara, Italy', 'cat' => 'course', 'date' => '17–18 October 2026', 'count' => 49, 'cover' => 'album-ferrara-pit-oct-2026.jpg' ),
		array( 'title' => 'ESP mission · Sofia, Bulgaria', 'cat' => 'mission', 'date' => '31 Aug – 4 Sep 2026', 'count' => 175, 'cover' => 'mission-sofia-2026.jpg' ),
		array( 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'cat' => 'course', 'date' => '20–21 June 2026', 'count' => 90, 'cover' => 'album-ferrara-jun-2026.jpg' ),
		array( 'title' => 'Basic prolotherapy course · Proback Clinic, London', 'cat' => 'course', 'date' => '28–29 March 2026', 'count' => 78, 'cover' => 'album-london-mar-2026.jpg' ),
		array( 'title' => 'Practical prolotherapy training · Pescara, Italy', 'cat' => 'course', 'date' => '21–22 February 2026', 'count' => 10, 'cover' => 'album-pescara-feb-2026.jpg' ),
		array( 'title' => 'Basic neuroprolotherapy (PIT) course · Ferrara, Italy', 'cat' => 'course', 'date' => '31 Jan – 1 Feb 2026', 'count' => 29, 'cover' => 'album-ferrara-pit-jan-2026.jpg' ),
		array( 'title' => 'Basic prolotherapy course · Ferrara, Italy', 'cat' => 'course', 'date' => '8–9 November 2025', 'count' => 29, 'cover' => 'album-ferrara-nov-2025.jpg' ),
	);
	$media    = (array) get_option( 'esp_media_map', array() );

	foreach ( $defaults as $i => $d ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'esp_gallery',
				'post_status' => 'publish',
				'post_title'  => $d['title'],
				'menu_order'  => $i,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		if ( ! empty( $media[ $d['cover'] ] ) ) {
			set_post_thumbnail( $id, (int) $media[ $d['cover'] ] );
		}
		wp_set_object_terms( $id, array( $d['cat'] ), 'esp_gallery_cat' );
		update_post_meta( $id, 'event_date', $d['date'] );
		update_post_meta( $id, '_event_date', 'field_esp_gallery__event_date' );
		update_post_meta( $id, 'count', (int) $d['count'] );
		update_post_meta( $id, '_count', 'field_esp_gallery__count' );
	}
}
