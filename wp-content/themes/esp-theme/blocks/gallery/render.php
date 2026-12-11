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
	</div>
</section>
<script>
(function () {
	if (window.__espGalleryInit) return;
	window.__espGalleryInit = true;
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-esp-gallery-block]').forEach(function (sec) {
			var list = sec.querySelector('[data-gal-list]');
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
