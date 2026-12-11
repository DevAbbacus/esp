<?php
/**
 * Custom post types and taxonomies.
 *
 * @package ESP\CoursePlatform
 */

namespace ESP\CoursePlatform\Media;

defined( 'ABSPATH' ) || exit;

/**
 * cp_video: private library item (never public, never in REST).
 * cp_package: public sales page (no REST; prices come from our own API).
 */
final class ContentTypes {

	public static function register(): void {
		register_post_type(
			'cp_video',
			array(
				'labels'              => array(
					'name'          => __( 'Videos', 'esp-course-platform' ),
					'singular_name' => __( 'Video', 'esp-course-platform' ),
					'add_new_item'  => __( 'Add video', 'esp-course-platform' ),
					'edit_item'     => __( 'Edit video', 'esp-course-platform' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'show_in_nav_menus'   => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'author' ),
				'capability_type'     => array( 'cp_video', 'cp_videos' ),
				'map_meta_cap'        => true,
				'capabilities'        => self::caps( 'cp_manage_courses', 'cp_video' ),
			)
		);

		register_post_type(
			'cp_package',
			array(
				'labels'             => array(
					'name'          => __( 'Packages', 'esp-course-platform' ),
					'singular_name' => __( 'Package', 'esp-course-platform' ),
					'add_new_item'  => __( 'Add package', 'esp-course-platform' ),
					'edit_item'     => __( 'Edit package', 'esp-course-platform' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => false,
				'show_in_rest'       => false,
				'has_archive'        => false,
				'rewrite'            => array( 'slug' => 'package', 'with_front' => false ),
				'supports'           => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'capability_type'    => array( 'cp_package', 'cp_packages' ),
				'map_meta_cap'       => true,
				'capabilities'       => self::caps( 'cp_manage_courses', 'cp_package' ),
			)
		);

		register_post_status(
			'cp_archived',
			array(
				'label'                     => _x( 'Archived', 'video status', 'esp-course-platform' ),
				'public'                    => false,
				'internal'                  => false,
				'protected'                 => true,
				'show_in_admin_all_list'    => false,
				'show_in_admin_status_list' => true,
				/* translators: %s: count. */
				'label_count'               => _n_noop( 'Archived <span class="count">(%s)</span>', 'Archived <span class="count">(%s)</span>', 'esp-course-platform' ),
			)
		);

		$tax_caps = array(
			'manage_terms' => 'cp_manage_courses',
			'edit_terms'   => 'cp_manage_courses',
			'delete_terms' => 'cp_manage_courses',
			'assign_terms' => 'cp_manage_courses',
		);
		register_taxonomy(
			'cp_video_category',
			'cp_video',
			array(
				'labels'            => array(
					'name'          => __( 'Video categories', 'esp-course-platform' ),
					'singular_name' => __( 'Video category', 'esp-course-platform' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_rest'      => false,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'rewrite'           => false,
				'capabilities'      => $tax_caps,
			)
		);
		register_taxonomy(
			'cp_video_tag',
			'cp_video',
			array(
				'labels'            => array(
					'name'          => __( 'Video tags', 'esp-course-platform' ),
					'singular_name' => __( 'Video tag', 'esp-course-platform' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_menu'      => false,
				'show_in_rest'      => false,
				'hierarchical'      => false,
				'show_admin_column' => true,
				'rewrite'           => false,
				'capabilities'      => $tax_caps,
			)
		);
	}

	/**
	 * Map every post capability for a CPT to one plugin capability.
	 *
	 * @return array<string,string>
	 */
	private static function caps( string $cap, string $type = 'cp_video' ): array {
		// Meta caps need their own names: WordPress treats any string used as a
		// post type's edit_post/read_post/delete_post as a per-post meta capability,
		// which would make the primitive cap fail when checked without a post ID.
		$keys = array( 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' );
		$out  = array_fill_keys( $keys, $cap );
		$out['edit_post']   = 'edit_' . $type;
		$out['read_post']   = 'read_' . $type;
		$out['delete_post'] = 'delete_' . $type;
		$out['read']        = 'read';
		return $out;
	}
}
