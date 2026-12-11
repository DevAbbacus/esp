<?php
/**
 * Course dates: custom post type + SCF fields + helpers.
 *
 * Every course date shown in the calendars (home page, Courses and dates page,
 * application form) comes from here, so one edit updates the whole site.
 *
 * @package ESP
 */

defined( 'ABSPATH' ) || exit;

/**
 * Course category and status choices.
 */
function esp_course_categories() {
	return array(
		'prolotherapy' => __( 'Prolotherapy', 'esp' ),
		'pit'          => __( 'PIT', 'esp' ),
		'advanced'     => __( 'Advanced', 'esp' ),
		'mission'      => __( 'Mission', 'esp' ),
	);
}

function esp_course_statuses() {
	return array(
		'open' => __( 'Registration open', 'esp' ),
		'pre'  => __( 'Pre-registration', 'esp' ),
		'full' => __( 'Fully booked', 'esp' ),
		'past' => __( 'Completed', 'esp' ),
	);
}

/**
 * Course fields schema.
 */
function esp_course_schema() {
	return array(
		'start_date' => array( 'type' => 'text', 'label' => 'Start date (YYYY-MM-DD)', 'width' => 25, 'instructions' => 'Used to order the calendar. Use the first day of the month when the exact date is not confirmed.' ),
		'end_date'   => array( 'type' => 'text', 'label' => 'End date (YYYY-MM-DD)', 'width' => 25, 'instructions' => 'Optional. Course stays active through this date, then auto-switches to the next course. Defaults to Start date.' ),
		'day'        => array( 'type' => 'text', 'label' => 'Days label', 'width' => 25, 'instructions' => 'e.g. 6–7 or TBC' ),
		'month'      => array( 'type' => 'text', 'label' => 'Month label', 'width' => 25, 'instructions' => 'e.g. FEB 2027' ),
		'featured'   => array( 'type' => 'true_false', 'label' => 'Highlight (next course)', 'width' => 25 ),
		'category'   => array( 'type' => 'select', 'choices' => esp_course_categories(), 'width' => 50 ),
		'status'     => array( 'type' => 'select', 'choices' => esp_course_statuses(), 'width' => 50 ),
		'location'   => array( 'type' => 'text', 'width' => 50 ),
		'language'   => array( 'type' => 'text', 'width' => 50 ),
		'page'       => array( 'type' => 'link', 'label' => 'Course page (optional)', 'width' => 50 ),
		'cta'        => array( 'type' => 'text', 'label' => 'Button label (optional)', 'width' => 50, 'instructions' => 'Defaults to “Apply” or “Pre-register” depending on the status.' ),
		'hide_list'  => array( 'type' => 'true_false', 'label' => 'Hide from course calendars', 'width' => 50, 'instructions' => 'The course stays in the application form and on its own page, but is not listed in the calendars.' ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'esp_course',
			array(
				'labels'       => array(
					'name'          => __( 'Course dates', 'esp' ),
					'singular_name' => __( 'Course date', 'esp' ),
					'add_new_item'  => __( 'Add course date', 'esp' ),
					'edit_item'     => __( 'Edit course date', 'esp' ),
					'menu_name'     => __( 'Course dates', 'esp' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_rest'       => true,
				'has_archive'        => 'courses',
				'rewrite'            => array(
					'slug'       => 'courses',
					'with_front' => false,
				),
				'menu_icon'          => 'dashicons-calendar-alt',
				'menu_position'      => 21,
				'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			)
		);
	}
);

add_action(
	'acf/init',
	function () {
		acf_add_local_field_group(
			array(
				'key'      => 'group_esp_course',
				'title'    => __( 'Course details', 'esp' ),
				'fields'   => esp_schema_to_acf( esp_course_schema(), 'course' ),
				'location' => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'esp_course',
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
	'manage_esp_course_posts_columns',
	function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['esp_when']   = __( 'When', 'esp' );
				$new['esp_cat']    = __( 'Category', 'esp' );
				$new['esp_status'] = __( 'Status', 'esp' );
			}
		}
		unset( $new['date'] );
		return $new;
	}
);
add_action(
	'manage_esp_course_posts_custom_column',
	function ( $col, $id ) {
		$c = esp_course_data( $id );
		if ( 'esp_when' === $col ) {
			echo esc_html( trim( $c['day'] . ' ' . $c['month'] ) );
		} elseif ( 'esp_cat' === $col ) {
			$cats = esp_course_categories();
			echo esc_html( isset( $cats[ $c['category'] ] ) ? $cats[ $c['category'] ] : '' );
		} elseif ( 'esp_status' === $col ) {
			$st = esp_course_statuses();
			echo esc_html( isset( $st[ $c['status'] ] ) ? $st[ $c['status'] ] : '' );
		}
	},
	10,
	2
);

/**
 * Field values for a course (works with or without SCF).
 */
function esp_course_data( $id ) {
	$schema = esp_course_schema();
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
	$data['id']    = $id;
	$data['title'] = get_the_title( $id );
	$data['slug']  = get_post_field( 'post_name', $id );
	return $data;
}

/**
 * Query courses ordered by date.
 *
 * @param array $args category (string), limit (int), include_past (bool).
 */
function esp_get_courses( $args = array() ) {
	$args  = wp_parse_args(
		$args,
		array(
			'category'     => '',
			'limit'        => -1,
			'include_past' => false,
			'include_hidden' => false,
			'slugs'        => array(),
		)
	);
	$query = array(
		'post_type'      => 'esp_course',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $args['limit'] ? (int) $args['limit'] : -1,
		'meta_key'       => 'start_date', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => array(
			'meta_value' => 'ASC',
			'menu_order' => 'ASC',
		),
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	$meta  = array();
	if ( $args['category'] ) {
		$meta[] = is_array( $args['category'] )
			? array(
				'key'     => 'category',
				'value'   => array_values( $args['category'] ),
				'compare' => 'IN',
			)
			: array(
				'key'   => 'category',
				'value' => $args['category'],
			);
	}
	if ( ! $args['include_past'] ) {
		$meta[] = array(
			'key'     => 'status',
			'value'   => 'past',
			'compare' => '!=',
		);
	}
	if ( ! $args['include_hidden'] && ! $args['slugs'] ) {
		$meta[] = array(
			'relation' => 'OR',
			array(
				'key'     => 'hide_list',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => 'hide_list',
				'value'   => '1',
				'compare' => '!=',
			),
		);
	}
	if ( $args['slugs'] ) {
		$query['post_name__in'] = array_values( array_map( 'sanitize_title', (array) $args['slugs'] ) );
	}
	if ( $meta ) {
		$query['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$items = array_map( 'esp_course_data', get_posts( $query ) );
	if ( ! $args['include_past'] && ! $args['slugs'] ) {
		$today = current_time( 'Y-m-d' );
		$items = array_values(
			array_filter(
				$items,
				function ( $c ) use ( $today ) {
					$end = esp_course_end_date( $c );
					return '' === $end || $end >= $today;
				}
			)
		);
		if ( (int) $args['limit'] > 0 ) {
			$items = array_slice( $items, 0, (int) $args['limit'] );
		}
	}
	return $items;
}

/**
 * Effective end date (YYYY-MM-DD) for a course; falls back to start_date.
 */
function esp_course_end_date( $course ) {
	$end = ! empty( $course['end_date'] ) ? trim( (string) $course['end_date'] ) : '';
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
		return $end;
	}
	$start = ! empty( $course['start_date'] ) ? trim( (string) $course['start_date'] ) : '';
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ? $start : '';
}

/**
 * Return the current or next upcoming course (end_date >= today).
 */
function esp_get_next_course() {
	static $cached = false;
	if ( false !== $cached ) {
		return $cached;
	}
	$courses = esp_get_courses( array( 'limit' => 1 ) );
	$cached  = ! empty( $courses ) ? $courses[0] : null;
	return $cached;
}

/**
 * Extract a short city/place name from a full course location string.
 */
function esp_course_short_location( $location ) {
	$parts = array_values( array_filter( array_map( 'trim', explode( ',', (string) $location ) ) ) );
	if ( count( $parts ) >= 3 ) {
		return $parts[1];
	}
	return ! empty( $parts[0] ) ? $parts[0] : '';
}

/**
 * Course detail URL (manual page override if set, otherwise the esp_course permalink).
 */
function esp_course_page_url( $course ) {
	if ( ! empty( $course['page'] ) ) {
		$l = esp_link( $course['page'] );
		if ( $l && ! empty( $l['url'] ) ) {
			return $l['url'];
		}
	}
	return ! empty( $course['id'] ) ? (string) get_permalink( $course['id'] ) : home_url( '/courses/' );
}

/**
 * Build Add to Calendar URLs (Google, iCalendar .ics, Outlook 365, Outlook Live) for a course.
 */
function esp_course_calendar_links( $course ) {
	$start = ! empty( $course['start_date'] ) ? trim( (string) $course['start_date'] ) : '';
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ) {
		return array();
	}
	$end = esp_course_end_date( $course );
	if ( ! $end ) {
		$end = $start;
	}
	$title    = wp_strip_all_tags( (string) $course['title'] );
	$location = wp_strip_all_tags( (string) $course['location'] );
	$url      = esp_course_page_url( $course );
	$details  = trim( $title . "\n" . sprintf( __( 'View full event details here: %s', 'esp' ), $url ) );
	$tz       = wp_timezone_string();
	if ( ! $tz || 0 === strpos( $tz, '+' ) || 0 === strpos( $tz, '-' ) ) {
		$tz = 'Europe/Rome';
	}

	$g_dates = str_replace( '-', '', $start ) . 'T000000/' . str_replace( '-', '', $end ) . 'T235959';

	return array(
		'google'       => array(
			'label'  => __( 'Google Calendar', 'esp' ),
			'url'    => add_query_arg(
				array(
					'dates'    => $g_dates,
					'text'     => $title,
					'details'  => $details,
					'location' => $location,
					'trp'      => 'false',
					'ctz'      => $tz,
					'sprop'    => 'website:' . home_url( '/' ),
				),
				'https://calendar.google.com/calendar/u/0/r/eventedit'
			),
			'target' => '_blank',
		),
		'ical'         => array(
			'label'  => __( 'iCalendar', 'esp' ),
			'url'    => add_query_arg( 'esp_ics', (int) $course['id'], home_url( '/' ) ),
			'target' => '',
		),
		'outlook365'   => array(
			'label'  => __( 'Outlook 365', 'esp' ),
			'url'    => add_query_arg(
				array(
					'path'     => '/calendar/action/compose',
					'rru'      => 'addevent',
					'subject'  => $title,
					'startdt'  => $start . 'T00:00:00',
					'enddt'    => $end . 'T23:59:59',
					'allday'   => 'true',
					'body'     => $details,
					'location' => $location,
				),
				'https://outlook.office.com/calendar/0/deeplink/compose'
			),
			'target' => '_blank',
		),
		'outlook_live' => array(
			'label'  => __( 'Outlook Live', 'esp' ),
			'url'    => add_query_arg(
				array(
					'path'     => '/calendar/action/compose',
					'rru'      => 'addevent',
					'subject'  => $title,
					'startdt'  => $start . 'T00:00:00',
					'enddt'    => $end . 'T23:59:59',
					'allday'   => 'true',
					'body'     => $details,
					'location' => $location,
				),
				'https://outlook.live.com/calendar/0/deeplink/compose'
			),
			'target' => '_blank',
		),
	);
}

/**
 * Serve .ics file download when ?esp_ics={course_id} is requested.
 */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['esp_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = (int) $_GET['esp_ics']; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || 'esp_course' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return;
		}
		$c     = esp_course_data( $id );
		$start = ! empty( $c['start_date'] ) ? trim( (string) $c['start_date'] ) : '';
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ) {
			return;
		}
		$end      = esp_course_end_date( $c );
		$end_next = gmdate( 'Ymd', strtotime( $end . ' +1 day' ) );
		$dtstart  = str_replace( '-', '', $start );
		$esc      = function ( $s ) {
			return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), wp_strip_all_tags( (string) $s ) );
		};
		$url      = esp_course_page_url( $c );
		$filename = sanitize_file_name( $c['slug'] ? $c['slug'] : 'course-' . $id ) . '.ics';

		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		echo "BEGIN:VCALENDAR\r\n";
		echo "VERSION:2.0\r\n";
		echo "PRODID:-//European School of Prolotherapy//ESP Courses//EN\r\n";
		echo "CALSCALE:GREGORIAN\r\n";
		echo "BEGIN:VEVENT\r\n";
		echo 'UID:esp-course-' . (int) $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ) . "\r\n";
		echo 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ) . "\r\n";
		echo 'DTSTART;VALUE=DATE:' . $dtstart . "\r\n";
		echo 'DTEND;VALUE=DATE:' . $end_next . "\r\n";
		echo 'SUMMARY:' . $esc( $c['title'] ) . "\r\n";
		echo 'DESCRIPTION:' . $esc( $c['title'] . "\n" . $url ) . "\r\n";
		if ( ! empty( $c['location'] ) ) {
			echo 'LOCATION:' . $esc( $c['location'] ) . "\r\n";
		}
		echo 'URL:' . esc_url_raw( $url ) . "\r\n";
		echo "END:VEVENT\r\n";
		echo "END:VCALENDAR\r\n";
		exit;
	}
);

/**
 * Render the "Add to calendar" dropdown for a course.
 */
function esp_render_add_to_calendar( $course_id = 0, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'label'     => __( 'Add to calendar', 'esp' ),
			'btn_class' => 'esp-btn esp-btn--outline esp-btn--sm',
			'icon'      => 'calendar-blue-18',
			'block'     => false,
			'links'     => array(),
		)
	);
	$links = $args['links'];
	if ( ! $links ) {
		$course_id = $course_id ? (int) $course_id : (int) get_the_ID();
		if ( ! $course_id || 'esp_course' !== get_post_type( $course_id ) ) {
			return '';
		}
		$links = esp_course_calendar_links( esp_course_data( $course_id ) );
	}
	if ( ! $links ) {
		return '';
	}
	$wrap_class = 'esp-atc' . ( ! empty( $args['block'] ) ? ' esp-atc--block' : '' );
	ob_start();
	?>
	<div class="<?php echo esc_attr( $wrap_class ); ?>" data-esp-atc>
		<button type="button" class="<?php echo esc_attr( $args['btn_class'] ); ?> esp-atc__btn" aria-expanded="false" aria-haspopup="true">
			<?php echo esp_icon( $args['icon'] ); // phpcs:ignore ?>
			<span><?php echo esc_html( $args['label'] ); ?></span>
			<span class="esp-atc__caret" aria-hidden="true">▾</span>
		</button>
		<ul class="esp-atc__menu" role="menu" hidden>
			<?php foreach ( $links as $item ) : ?>
				<li role="none">
					<a role="menuitem" class="esp-atc__link" href="<?php echo esc_url( $item['url'] ); ?>"<?php echo $item['target'] ? ' target="_blank" rel="noopener"' : ''; ?>>
						<?php echo esc_html( $item['label'] ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
	<style>
		.esp-atc-bar { padding: 24px 0 40px; }
		.esp-atc { position: relative; display: inline-block; }
		.esp-atc--block { display: block; width: 100%; }
		.esp-atc--block .esp-atc__btn { width: 100%; justify-content: center; }
		.esp-atc--block .esp-atc__menu { width: 100%; }
		.esp-atc__btn { display: inline-flex; align-items: center; gap: 8px; }
		.esp-atc__caret { font-size: 12px; transition: transform .2s ease; }
		.esp-atc.is-open .esp-atc__caret { transform: rotate(180deg); }
		.esp-atc__menu { position: absolute; left: 0; top: calc(100% + 6px); min-width: 210px; margin: 0; padding: 6px 0; list-style: none; background: #fff; border: 1px solid #dde4ef; border-radius: 12px; box-shadow: 0 14px 30px rgba(10, 31, 77, .16); z-index: 40; text-align: left; }
		.esp-atc__link { display: block; padding: 10px 16px; font-size: 14px; font-weight: 500; color: var(--esp-ink, #0a1f4d); text-decoration: none; }
		.esp-atc__link:hover, .esp-atc__link:focus-visible { background: var(--esp-tint, #f4f7fb); color: var(--esp-navy, #113275); }
	</style>
	<script>
	(function () {
		if (window.__espAtcInit) return;
		window.__espAtcInit = true;
		document.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-esp-atc] .esp-atc__btn');
			document.querySelectorAll('[data-esp-atc]').forEach(function (wrap) {
				var menu = wrap.querySelector('.esp-atc__menu');
				var b = wrap.querySelector('.esp-atc__btn');
				if (btn && wrap.contains(btn)) {
					var open = !wrap.classList.contains('is-open');
					wrap.classList.toggle('is-open', open);
					if (menu) menu.hidden = !open;
					if (b) b.setAttribute('aria-expanded', open ? 'true' : 'false');
				} else {
					wrap.classList.remove('is-open');
					if (menu) menu.hidden = true;
					if (b) b.setAttribute('aria-expanded', 'false');
				}
			});
		});
	})();
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'esp_add_to_calendar', function () { return esp_render_add_to_calendar(); } );

/**
 * Course choices for block fields: slug => "title · when".
 */
function esp_course_choices() {
	static $out = null;
	if ( null !== $out ) {
		return $out;
	}
	$out = array();
	$ids = get_posts(
		array(
			'post_type'      => 'esp_course',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => 'start_date', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		$when = trim( get_post_meta( $id, 'day', true ) . ' ' . get_post_meta( $id, 'month', true ) );
		$out[ get_post_field( 'post_name', $id ) ] = get_the_title( $id ) . ( $when ? ' · ' . $when : '' );
	}
	return $out;
}

/**
 * Apply URL for a course (pre-selects it in the application form).
 */
function esp_course_apply_url( $course ) {
	$ids   = (array) get_option( 'esp_page_ids', array() );
	$apply = ! empty( $ids['apply'] ) ? get_permalink( $ids['apply'] ) : home_url( '/apply/' );
	return add_query_arg( 'course', $course['slug'], $apply ) . '#apply-form';
}

/**
 * Seed course dates (idempotent by _esp_key).
 */
function esp_setup_courses( $reset = false ) {
	$courses = include ESP_DIR . '/inc/content/courses-data.php';
	foreach ( $courses as $i => $c ) {
		$found = get_posts(
			array(
				'post_type'      => 'esp_course',
				'post_status'    => 'any',
				'meta_key'       => '_esp_key', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $c['key'], // phpcs:ignore WordPress.DB.SlowDBQuery
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		if ( $found && ! $reset ) {
			continue;
		}
		$postarr = array(
			'post_type'   => 'esp_course',
			'post_status' => 'publish',
			'post_title'  => $c['title'],
			'post_name'   => ! empty( $c['slug'] ) ? $c['slug'] : $c['key'],
			'menu_order'  => $i,
		);
		if ( ! empty( $c['content_key'] ) && function_exists( 'esp_serialize_blocks' ) ) {
			$file = ESP_DIR . '/inc/content/' . $c['content_key'] . '.php';
			if ( file_exists( $file ) ) {
				$postarr['post_content'] = esp_serialize_blocks( include $file );
			}
		}
		if ( $found ) {
			$postarr['ID'] = $found[0];
			$id            = wp_update_post( $postarr );
		} else {
			$id = wp_insert_post( $postarr );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		update_post_meta( $id, '_esp_key', $c['key'] );
		$values = $c;
		unset( $values['key'], $values['slug'], $values['content_key'], $values['title'] );
		foreach ( esp_flatten( esp_course_schema(), $values, 'course', 'esp_media_resolver' ) as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
	}

	// Seed /courses/ archive content if missing or resetting.
	if ( ( $reset || ! get_option( 'esp_courses_archive_content' ) ) && function_exists( 'esp_serialize_blocks' ) ) {
		$archive_file = ESP_DIR . '/inc/content/courses.php';
		if ( file_exists( $archive_file ) ) {
			update_option( 'esp_courses_archive_content', esp_serialize_blocks( include $archive_file ) );
		}
	}
}
