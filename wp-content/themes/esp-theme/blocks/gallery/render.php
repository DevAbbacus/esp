<?php
/**
 * Gallery section: filterable esp_gallery mosaic with Load More (5 per load).
 *
 * @package ESP
 * @var array $block
 */

$f        = esp_block_fields( $block );
$per_page = ! empty( $f['per_page'] ) ? max( 1, (int) $f['per_page'] ) : 5;
$fixed    = ! empty( $f['category'] ) ? sanitize_title( $f['category'] ) : '';
$init_cat = $fixed ? $fixed : 'all';
$res      = function_exists( 'esp_get_galleries' )
	? esp_get_galleries(
		array(
			'category' => $init_cat,
			'per_page' => $per_page,
			'paged'    => 1,
		)
	)
	: array(
		'items'    => array(),
		'has_more' => false,
		'total'    => 0,
	);
$items    = $res['items'];
$albums_limit = isset( $f['albums_limit'] ) && '' !== $f['albums_limit'] ? max( 0, (int) $f['albums_limit'] ) : 8;
$albums_res   = function_exists( 'esp_get_galleries' )
	? esp_get_galleries(
		array(
			'category' => $init_cat,
			'per_page' => $albums_limit ? $albums_limit : 100,
			'paged'    => 1,
		)
	)
	: array( 'items' => array() );
$albums       = $albums_res['items'];
// "{count}" in the albums note is replaced with the live number of published galleries.
$albums_note  = ! empty( $f['albums_note'] ) ? str_replace( '{count}', (string) (int) ( isset( $albums_res['total'] ) ? $albums_res['total'] : count( $albums ) ), $f['albums_note'] ) : '';
$plural   = function_exists( 'esp_gallery_category_plurals' )
	? esp_gallery_category_plurals()
	: array(
		'course'      => __( 'Courses', 'esp' ),
		'mission'     => __( 'Missions', 'esp' ),
		'masterclass' => __( 'Master Class', 'esp' ),
	);
?>
<section<?php echo esp_section_attrs( $block, 'esp-gal', $f ); // phpcs:ignore ?> data-esp-gallery-block data-per-page="<?php echo esc_attr( $per_page ); ?>" data-category="<?php echo esc_attr( $init_cat ); ?>">
	<div class="esp-container">
		<?php echo esp_eyebrow( $f['eyebrow'] ); // phpcs:ignore ?>
		<div class="esp-gal__head">
			<?php if ( $f['title'] ) : ?>
				<h2 class="esp-h2 esp-gal__title"><?php esp_t( $f['title'] ); ?></h2>
			<?php endif; ?>
			<?php if ( $f['filters'] && ! $fixed ) : ?>
				<div class="esp-gal__filters" role="toolbar" aria-label="<?php esc_attr_e( 'Filter galleries', 'esp' ); ?>">
					<button type="button" class="esp-filter is-active" data-gal-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'esp' ); ?></button>
					<?php foreach ( $plural as $k => $label ) : ?>
						<button type="button" class="esp-filter" data-gal-filter="<?php echo esc_attr( $k ); ?>" aria-pressed="false"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( $f['text'] ) : ?>
			<p class="esp-gal__text"><?php esp_t( $f['text'] ); ?></p>
		<?php endif; ?>

		<div class="esp-gal__mosaic" data-gal-list>
			<?php
			if ( $items ) {
				foreach ( $items as $idx => $g ) {
					echo esp_render_gallery_mosaic_item( $g, 0 === $idx && 5 === $per_page ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
			}
			?>
		</div>
		<p class="esp-gal__empty" data-gal-empty<?php echo $items ? ' hidden' : ''; ?>><?php esc_html_e( 'No galleries in this category yet.', 'esp' ); ?></p>

		<div class="esp-gal__more" data-gal-more-wrap<?php echo $res['has_more'] ? '' : ' hidden'; ?>>
			<button type="button" class="esp-btn esp-btn--outline esp-btn--sm" data-gal-load-more data-paged="1">
				<span><?php esc_html_e( 'Load more', 'esp' ); ?></span>
			</button>
		</div>

		<?php if ( $albums ) : ?>
			<div class="esp-gal__albums-head">
				<?php if ( $f['albums_title'] ) : ?>
					<h3 class="esp-gal__albums-title"><?php esp_t( $f['albums_title'] ); ?></h3>
				<?php endif; ?>
				<?php if ( $albums_note ) : ?>
					<p class="esp-gal__albums-note"><?php esp_t( $albums_note ); ?></p>
				<?php endif; ?>
			</div>
			<div class="esp-gal__albums" data-gal-albums>
				<?php
				foreach ( $albums as $g ) {
					echo esp_render_gallery_card( $g ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
				<p class="esp-gal__empty" data-gal-albums-empty hidden><?php esc_html_e( 'No albums in this category yet.', 'esp' ); ?></p>
			</div>
			<?php
			$btn_tpl    = ! empty( $f['albums_button'] ) ? $f['albums_button'] : __( 'View all {count} event albums', 'esp' );
			$btn_counts = function_exists( 'esp_gallery_counts' ) ? esp_gallery_counts() : array( 'all' => count( $albums ) );
			$btn_key    = isset( $btn_counts[ $init_cat ] ) ? $init_cat : 'all';
			?>
			<div class="esp-gal__albums-more" data-gal-albums-more>
				<a class="esp-btn esp-btn--outline esp-btn--sm" data-gal-view-all
					href="<?php echo esc_url( function_exists( 'esp_gallery_archive_url' ) ? esp_gallery_archive_url( $init_cat ) : home_url( '/gallery/' ) ); ?>"
					data-tpl="<?php echo esc_attr( $btn_tpl ); ?>"
					data-counts="<?php echo esc_attr( wp_json_encode( $btn_counts ) ); ?>"
					data-base="<?php echo esc_url( function_exists( 'esp_gallery_archive_url' ) ? esp_gallery_archive_url() : home_url( '/gallery/' ) ); ?>">
					<span data-gal-view-all-label><?php echo esc_html( str_replace( '{count}', (string) (int) $btn_counts[ $btn_key ], $btn_tpl ) ); ?></span>
					<?php echo esp_icon( 'arrow-navy' ); // phpcs:ignore ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
<script>
(function () {
	if (window.__espGalleryInit) return;
	window.__espGalleryInit = true;
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-esp-gallery-block]').forEach(function (sec) {
			var list = sec.querySelector('[data-gal-list]');
			var albumsEl = sec.querySelector('[data-gal-albums]');
			var albumsEmpty = sec.querySelector('[data-gal-albums-empty]');
			var emptyEl = sec.querySelector('[data-gal-empty]');
			var moreWrap = sec.querySelector('[data-gal-more-wrap]');
			var moreBtn = sec.querySelector('[data-gal-load-more]');
			var perPage = parseInt(sec.getAttribute('data-per-page') || '5', 10);
			var currentCat = sec.getAttribute('data-category') || 'all';
			var currentPage = 1;
			var loading = false;

			function fetchGalleries(cat, page, append) {
				if (loading || !window.ESP || !ESP.ajax) return;
				loading = true;
				if (moreBtn) moreBtn.disabled = true;
				var fd = new FormData();
				fd.append('action', 'esp_load_galleries');
				fd.append('category', cat);
				fd.append('paged', String(page));
				fd.append('per_page', String(perPage));

				fetch(ESP.ajax, { method: 'POST', body: fd })
					.then(function (r) { return r.json(); })
					.then(function (res) {
						if (!res || !res.success || !res.data) return;
						if (append) {
							list.insertAdjacentHTML('beforeend', res.data.html);
						} else {
							list.innerHTML = res.data.html;
						}
						currentPage = res.data.paged || page;
						if (emptyEl) emptyEl.hidden = (res.data.total || 0) > 0;
						if (moreWrap) moreWrap.hidden = !res.data.has_more;
					})
					.finally(function () {
						loading = false;
						if (moreBtn) moreBtn.disabled = false;
					});
			}

			function filterAlbums(cat) {
				if (!albumsEl) return;
				var shown = 0;
				albumsEl.querySelectorAll('.esp-album').forEach(function (el) {
					var match = cat === 'all' || el.getAttribute('data-cat') === cat;
					el.classList.toggle('is-hidden', !match);
					if (match) shown++;
				});
				if (albumsEmpty) albumsEmpty.hidden = shown > 0;
				updateViewAll(cat);
			}

			function updateViewAll(cat) {
				var a = sec.querySelector('[data-gal-view-all]');
				if (!a) return;
				var counts = {};
				try { counts = JSON.parse(a.getAttribute('data-counts') || '{}'); } catch (e) {}
				var n = counts[cat] != null ? counts[cat] : (counts.all || 0);
				var label = a.querySelector('[data-gal-view-all-label]');
				if (label) label.textContent = (a.getAttribute('data-tpl') || '').replace('{count}', n);
				var base = a.getAttribute('data-base') || '';
				a.href = cat === 'all' ? base : base + (base.indexOf('?') > -1 ? '&' : '?') + 'gcat=' + encodeURIComponent(cat);
			}

			sec.querySelectorAll('[data-gal-filter]').forEach(function (btn) {
				btn.addEventListener('click', function () {
					var cat = btn.getAttribute('data-gal-filter') || 'all';
					if (cat === currentCat && currentPage === 1) return;
					currentCat = cat;
					currentPage = 1;
					sec.querySelectorAll('[data-gal-filter]').forEach(function (b) {
						var active = b === btn;
						b.classList.toggle('is-active', active);
						b.setAttribute('aria-pressed', active ? 'true' : 'false');
					});
					filterAlbums(cat);
					fetchGalleries(cat, 1, false);
				});
			});

			if (moreBtn) {
				moreBtn.addEventListener('click', function () {
					fetchGalleries(currentCat, currentPage + 1, true);
				});
			}
		});
	});
})();
</script>
