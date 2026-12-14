/**
 * ESP theme interactions.
 * Vanilla JS, no dependencies. Each module initialises on elements found in the page,
 * so sections can be added, removed or reordered freely in the editor.
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;
	root.classList.add('esp-js');

	var $ = function (sel, ctx) { return (ctx || doc).querySelector(sel); };
	var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); };
	var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ------------------------------------------------------------------
	 * Sticky header shadow
	 * ---------------------------------------------------------------- */
	function initHeader() {
		var header = $('#esp-header');
		if (!header) { return; }
		var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 60); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
	}

	/* ------------------------------------------------------------------
	 * Mobile drawer navigation
	 * ---------------------------------------------------------------- */
	function initDrawer() {
		var drawer = $('#esp-drawer');
		var burger = $('.esp-burger');
		if (!drawer || !burger) { return; }
		var lastFocus = null;

		function open() {
			lastFocus = doc.activeElement;
			drawer.classList.add('is-open');
			drawer.setAttribute('aria-hidden', 'false');
			burger.setAttribute('aria-expanded', 'true');
			doc.body.classList.add('esp-nav-open');
			var first = $('a, button', drawer.querySelector('.esp-drawer__panel'));
			if (first) { setTimeout(function () { first.focus(); }, 50); }
		}
		function close() {
			drawer.classList.remove('is-open');
			drawer.setAttribute('aria-hidden', 'true');
			burger.setAttribute('aria-expanded', 'false');
			doc.body.classList.remove('esp-nav-open');
			if (lastFocus) { lastFocus.focus(); }
		}
		burger.addEventListener('click', function () {
			if (drawer.classList.contains('is-open')) { close(); } else { open(); }
		});
		$$('[data-esp-close]', drawer).forEach(function (el) { el.addEventListener('click', close); });
		doc.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && drawer.classList.contains('is-open')) { close(); }
			if (e.key === 'Tab' && drawer.classList.contains('is-open')) {
				var f = $$('a[href], button:not([disabled])', drawer).filter(function (n) { return n.offsetParent !== null; });
				if (!f.length) { return; }
				if (e.shiftKey && doc.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
				else if (!e.shiftKey && doc.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
			}
		});
		// Close after following an in-page link.
		$$('a', drawer).forEach(function (a) {
			a.addEventListener('click', function () {
				if (a.getAttribute('href') && a.getAttribute('href').charAt(0) === '#') { close(); }
			});
		});
		// Sub-menu toggles inside the drawer.
		$$('.menu-item-has-children', drawer).forEach(function (li) {
			var btn = doc.createElement('button');
			btn.type = 'button';
			btn.className = 'esp-sub-toggle';
			btn.setAttribute('aria-expanded', 'false');
			btn.setAttribute('aria-label', 'Show sub-menu');
			li.insertBefore(btn, li.querySelector('.sub-menu'));
			btn.addEventListener('click', function () {
				var openNow = li.classList.toggle('is-open');
				btn.setAttribute('aria-expanded', openNow ? 'true' : 'false');
			});
		});
		window.addEventListener('resize', function () {
			if (window.innerWidth > 1279 && drawer.classList.contains('is-open')) { close(); }
		});
	}

	/* ------------------------------------------------------------------
	 * Desktop dropdowns: keyboard + touch support
	 * ---------------------------------------------------------------- */
	function initDropdowns() {
		$$('.esp-header .menu-item-has-children').forEach(function (li) {
			var link = li.querySelector('a');
			link.setAttribute('aria-haspopup', 'true');
			link.setAttribute('aria-expanded', 'false');
			li.addEventListener('mouseenter', function () { link.setAttribute('aria-expanded', 'true'); });
			li.addEventListener('mouseleave', function () { li.classList.remove('is-open'); link.setAttribute('aria-expanded', 'false'); });
			link.addEventListener('click', function (e) {
				// First tap on touch devices opens the dropdown, second follows the link.
				if (window.matchMedia('(hover: none)').matches && !li.classList.contains('is-open')) {
					e.preventDefault();
					li.classList.add('is-open');
					link.setAttribute('aria-expanded', 'true');
				}
			});
			li.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') { li.classList.remove('is-open'); link.setAttribute('aria-expanded', 'false'); link.focus(); }
			});
		});
		doc.addEventListener('click', function (e) {
			$$('.esp-header .menu-item-has-children.is-open').forEach(function (li) {
				if (!li.contains(e.target)) { li.classList.remove('is-open'); }
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Reveal on scroll + number count-up
	 * ---------------------------------------------------------------- */
	function initReveal() {
		var items = $$('.esp-reveal');
		if (!('IntersectionObserver' in window) || reduced) {
			items.forEach(function (el) { el.classList.add('is-visible'); });
			return;
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
		items.forEach(function (el) { io.observe(el); });
	}

	function initCounters() {
		var nums = $$('[data-count]');
		if (!nums.length || reduced || !('IntersectionObserver' in window)) { return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) { return; }
				io.unobserve(en.target);
				var el = en.target;
				var target = parseInt(String(el.getAttribute('data-count')).replace(/[^0-9]/g, ''), 10);
				if (!target || target > 100000) { return; }
				var suffix = String(el.getAttribute('data-count')).replace(/[0-9.,\s]/g, '');
				var start = target > 1900 && target < 2100 ? target - 40 : 0; // years count from close by.
				var t0 = null;
				var dur = 1400;
				var step = function (ts) {
					if (!t0) { t0 = ts; }
					var p = Math.min(1, (ts - t0) / dur);
					var eased = 1 - Math.pow(1 - p, 3);
					el.textContent = Math.round(start + (target - start) * eased) + suffix;
					if (p < 1) { requestAnimationFrame(step); }
				};
				requestAnimationFrame(step);
			});
		}, { threshold: 0.4 });
		nums.forEach(function (n) { io.observe(n); });
	}

	/* ------------------------------------------------------------------
	 * Cookie notice
	 * ---------------------------------------------------------------- */
	function initCookies() {
		var box = $('#esp-cookie');
		if (!box) { return; }
		var KEY = 'esp_cookie_consent';
		var get = function () { try { return JSON.parse(localStorage.getItem(KEY)); } catch (e) { return null; } };
		var set = function (v) {
			try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {}
			doc.cookie = KEY + '=' + (v.analytics ? 'all' : 'necessary') + ';path=/;max-age=' + (60 * 60 * 24 * 180) + ';SameSite=Lax';
			root.classList.toggle('esp-consent-all', !!v.analytics);
			doc.dispatchEvent(new CustomEvent('esp:consent', { detail: v }));
		};
		var chk = $('[data-cookie-analytics]', box);
		var show = function () {
			var cur = get();
			if (chk) { chk.checked = !!(cur && cur.analytics); }
			box.hidden = false;
		};
		var hide = function () { box.hidden = true; };
		var current = get();
		if (!current) { show(); } else { root.classList.toggle('esp-consent-all', !!current.analytics); }

		box.addEventListener('click', function (e) {
			var b = e.target.closest('[data-cookie]');
			if (!b) { return; }
			var mode = b.getAttribute('data-cookie');
			set({ analytics: mode === 'all' ? true : (mode === 'save' ? !!(chk && chk.checked) : false), t: Date.now() });
			hide();
		});
		doc.addEventListener('click', function (e) {
			var a = e.target.closest('a[href$="#cookie-settings"]');
			if (a) { e.preventDefault(); show(); }
		});
	}

	/* ------------------------------------------------------------------
	 * Category filters (course calendar, galleries...)
	 * Buttons [data-filter] filter items [data-cat] in the same section.
	 * ---------------------------------------------------------------- */
	function initFilters() {
		$$('.esp-section').forEach(function (section) {
			var buttons = $$('[data-filter]', section);
			if (!buttons.length) { return; }
			var items = $$('[data-cat]', section);
			var groups = $$('[data-filter-group]', section);
			if (!groups.length) { groups = [section]; }
			buttons.forEach(function (btn) {
				btn.addEventListener('click', function () {
					var f = btn.getAttribute('data-filter');
					buttons.forEach(function (b) {
						var on = b === btn;
						b.classList.toggle('is-active', on);
						b.setAttribute('aria-pressed', on ? 'true' : 'false');
					});
					section.setAttribute('data-active-filter', f);
					items.forEach(function (it) {
						var cats = (it.getAttribute('data-cat') || '').split(' ');
						var show = f === 'all' || cats.indexOf(f) !== -1;
						it.classList.toggle('is-hidden', !show);
						if (show && !reduced && it.animate) {
							it.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'ease-out' });
						}
					});
					groups.forEach(function (g) {
						var empty = $('[data-esp-filter-empty]', g);
						if (!empty) { return; }
						var shown = $$('[data-cat]', g).filter(function (it) { return !it.classList.contains('is-hidden'); }).length;
						empty.hidden = shown !== 0;
					});
				});
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Sliders: [data-esp-slider] > [data-slider-track] > [data-slide]
	 * Native scroll-snap plus arrows, dots and keyboard. Controls appear
	 * only when the track overflows, so a desktop grid can become a
	 * swipeable carousel on mobile without extra markup.
	 * ---------------------------------------------------------------- */
	function initSliders() {
		$$('[data-esp-slider]').forEach(function (slider) {
			var track = $('[data-slider-track]', slider);
			if (!track) { return; }
			var slides = $$('[data-slide]', track);
			if (!slides.length) { return; }
			var nav = $('[data-slider-nav]', slider);
			var prev = $('[data-slider-prev]', slider);
			var next = $('[data-slider-next]', slider);
			var dotsWrap = $('[data-slider-dots]', slider);
			var dots = [];
			var label = slider.getAttribute('data-slider-label') || 'Slide';
			track.setAttribute('tabindex', '0');

			function offset(i) { return slides[i].offsetLeft - slides[0].offsetLeft; }
			function current() {
				var x = track.scrollLeft, best = 0, dist = Infinity;
				slides.forEach(function (s, i) {
					var d = Math.abs(offset(i) - x);
					if (d < dist) { dist = d; best = i; }
				});
				return best;
			}
			function go(i) {
				i = Math.max(0, Math.min(slides.length - 1, i));
				track.scrollTo({ left: offset(i), behavior: reduced ? 'auto' : 'smooth' });
			}
			if (dotsWrap) {
				slides.forEach(function (s, i) {
					var d = doc.createElement('button');
					d.type = 'button';
					d.className = 'esp-slider__dot';
					d.setAttribute('aria-label', label + ' ' + (i + 1) + ' / ' + slides.length);
					d.addEventListener('click', function () { go(i); });
					dotsWrap.appendChild(d);
					dots.push(d);
				});
			}
			function update() {
				var overflow = track.scrollWidth > track.clientWidth + 4;
				if (nav) { nav.hidden = !overflow; }
				slider.classList.toggle('is-scrollable', overflow);
				if (!overflow) { return; }
				var c = current();
				var max = track.scrollWidth - track.clientWidth - 4;
				dots.forEach(function (d, i) {
					d.classList.toggle('is-active', i === c);
					if (i === c) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
				});
				if (prev) { prev.disabled = track.scrollLeft <= 4; }
				if (next) { next.disabled = track.scrollLeft >= max; }
			}
			if (prev) { prev.addEventListener('click', function () { go(current() - 1); }); }
			if (next) { next.addEventListener('click', function () { go(current() + 1); }); }
			track.addEventListener('keydown', function (e) {
				if (!slider.classList.contains('is-scrollable')) { return; }
				if (e.key === 'ArrowRight') { e.preventDefault(); go(current() + 1); }
				if (e.key === 'ArrowLeft') { e.preventDefault(); go(current() - 1); }
			});
			var raf;
			track.addEventListener('scroll', function () {
				cancelAnimationFrame(raf);
				raf = requestAnimationFrame(update);
			}, { passive: true });
			if (window.ResizeObserver) {
				new ResizeObserver(update).observe(track);
			} else {
				window.addEventListener('resize', update);
			}
			update();
		});
	}

	/* ------------------------------------------------------------------
	 * Modal viewer shared by the image lightbox and the video player.
	 * Built once on demand; Esc closes, Tab is trapped, focus returns
	 * to the element that opened it.
	 * ---------------------------------------------------------------- */
	var Viewer = (function () {
		var el, stage, caption, counter, prevBtn, nextBtn, closeBtn, items = [], index = 0, opener = null, renderFn = null;
		var i18n = (window.ESP && window.ESP.i18n) || {};

		function build() {
			if (el) { return; }
			el = doc.createElement('div');
			el.className = 'esp-viewer';
			el.setAttribute('role', 'dialog');
			el.setAttribute('aria-modal', 'true');
			el.setAttribute('aria-label', i18n.viewer || 'Media viewer');
			el.hidden = true;
			el.innerHTML =
				'<div class="esp-viewer__backdrop" data-viewer-close></div>' +
				'<div class="esp-viewer__dialog">' +
					'<button type="button" class="esp-viewer__close" data-viewer-close aria-label="' + (i18n.close || 'Close') + '"><span aria-hidden="true">&times;</span></button>' +
					'<div class="esp-viewer__stage"></div>' +
					'<div class="esp-viewer__bar">' +
						'<p class="esp-viewer__caption"></p>' +
						'<span class="esp-viewer__count" aria-live="polite"></span>' +
					'</div>' +
					'<button type="button" class="esp-viewer__nav esp-viewer__nav--prev" aria-label="' + (i18n.prev || 'Previous') + '"><span aria-hidden="true">&#8249;</span></button>' +
					'<button type="button" class="esp-viewer__nav esp-viewer__nav--next" aria-label="' + (i18n.next || 'Next') + '"><span aria-hidden="true">&#8250;</span></button>' +
				'</div>';
			doc.body.appendChild(el);
			stage = $('.esp-viewer__stage', el);
			caption = $('.esp-viewer__caption', el);
			counter = $('.esp-viewer__count', el);
			prevBtn = $('.esp-viewer__nav--prev', el);
			nextBtn = $('.esp-viewer__nav--next', el);
			closeBtn = $('.esp-viewer__close', el);
			$$('[data-viewer-close]', el).forEach(function (b) { b.addEventListener('click', close); });
			prevBtn.addEventListener('click', function () { show(index - 1); });
			nextBtn.addEventListener('click', function () { show(index + 1); });
			el.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') { e.preventDefault(); close(); }
				if (e.key === 'ArrowLeft' && items.length > 1) { show(index - 1); }
				if (e.key === 'ArrowRight' && items.length > 1) { show(index + 1); }
				if (e.key === 'Tab') {
					var f = $$('button, [href], iframe, video, [tabindex]:not([tabindex="-1"])', el).filter(function (n) { return n.offsetParent !== null; });
					if (!f.length) { return; }
					if (e.shiftKey && doc.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
					else if (!e.shiftKey && doc.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
				}
			});
			// Basic swipe.
			var x0 = null;
			stage.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
			stage.addEventListener('touchend', function (e) {
				if (x0 === null || items.length < 2) { return; }
				var dx = e.changedTouches[0].clientX - x0;
				if (Math.abs(dx) > 50) { show(index + (dx < 0 ? 1 : -1)); }
				x0 = null;
			});
		}
		function show(i) {
			index = (i + items.length) % items.length;
			var it = items[index];
			stage.innerHTML = '';
			renderFn(it, stage);
			caption.textContent = it.caption || '';
			counter.textContent = items.length > 1 ? (index + 1) + ' / ' + items.length : '';
			prevBtn.hidden = nextBtn.hidden = items.length < 2;
		}
		function open(list, start, render, mode) {
			build();
			items = list; renderFn = render; opener = doc.activeElement;
			el.setAttribute('data-mode', mode || 'image');
			el.hidden = false;
			doc.body.classList.add('esp-viewer-open');
			show(start || 0);
			requestAnimationFrame(function () { el.classList.add('is-open'); closeBtn.focus(); });
		}
		function close() {
			if (!el || el.hidden) { return; }
			el.classList.remove('is-open');
			stage.innerHTML = ''; // stops any playing video
			el.hidden = true;
			doc.body.classList.remove('esp-viewer-open');
			if (opener && opener.focus) { opener.focus(); }
		}
		return { open: open, close: close };
	})();

	/* ------------------------------------------------------------------
	 * Image lightbox: a[data-lightbox="group"] with href to the large image
	 * and optional data-caption. Items hidden by a filter are skipped.
	 * ---------------------------------------------------------------- */
	function initLightbox() {
		doc.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[data-lightbox]');
			if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
			e.preventDefault();
			var group = a.getAttribute('data-lightbox');
			var links = $$('a[data-lightbox="' + group + '"]').filter(function (n) { return !n.closest('.is-hidden'); });
			var list = links.map(function (n) {
				var img = $('img', n);
				return { src: n.getAttribute('href'), caption: n.getAttribute('data-caption') || '', alt: img ? img.getAttribute('alt') : '' };
			});
			Viewer.open(list, Math.max(0, links.indexOf(a)), function (it, stage) {
				var img = doc.createElement('img');
				img.src = it.src;
				img.alt = it.alt || it.caption || '';
				img.className = 'esp-viewer__img';
				stage.appendChild(img);
			}, 'image');
		});
	}

	/* ------------------------------------------------------------------
	 * Video player: a[data-video="group"] with href to a YouTube, Vimeo or
	 * video file URL. Without JS the link simply opens the video page.
	 * YouTube uses the privacy-enhanced domain; unless the visitor accepted
	 * embedded content in the cookie settings, a consent step comes first.
	 * ---------------------------------------------------------------- */
	function videoEmbed(url) {
		var m;
		if ((m = url.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{11})/))) {
			return { type: 'iframe', provider: 'YouTube', src: 'https://www.youtube-nocookie.com/embed/' + m[1] + '?autoplay=1&rel=0&modestbranding=1' };
		}
		if ((m = url.match(/vimeo\.com\/(?:video\/)?(\d+)/))) {
			return { type: 'iframe', provider: 'Vimeo', src: 'https://player.vimeo.com/video/' + m[1] + '?autoplay=1&dnt=1' };
		}
		if (/\.(mp4|webm|ogg|mov)(\?|$)/i.test(url)) {
			return { type: 'file', src: url };
		}
		return null;
	}
	function initVideos() {
		var i18n = (window.ESP && window.ESP.i18n) || {};
		doc.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[data-video]');
			if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey) { return; }
			if (!videoEmbed(a.getAttribute('href') || '')) { return; } // unknown URL: follow the link
			e.preventDefault();
			var group = a.getAttribute('data-video');
			var links = $$('a[data-video="' + group + '"]').filter(function (n) {
				return !n.closest('.is-hidden') && videoEmbed(n.getAttribute('href') || '');
			});
			var list = links.map(function (n) { return { url: n.getAttribute('href'), caption: n.getAttribute('data-caption') || '' }; });
			Viewer.open(list, Math.max(0, links.indexOf(a)), function (it, stage) {
				var v = videoEmbed(it.url);
				function play() {
					stage.innerHTML = '';
					if (v.type === 'file') {
						var vid = doc.createElement('video');
						vid.src = v.src; vid.controls = true; vid.autoplay = true; vid.playsInline = true;
						stage.appendChild(vid);
					} else {
						var f = doc.createElement('iframe');
						f.src = v.src;
						f.title = it.caption || v.provider;
						f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
						f.allowFullscreen = true;
						stage.appendChild(f);
					}
				}
				if (v.type === 'file' || root.classList.contains('esp-consent-all')) { play(); return; }
				var box = doc.createElement('div');
				box.className = 'esp-viewer__consent';
				var p = doc.createElement('p');
				p.textContent = (i18n.videoConsent || 'This video is hosted on %s, which may set its own cookies when it plays.').replace(/%s/g, v.provider);
				var btn = doc.createElement('button');
				btn.type = 'button';
				btn.className = 'esp-btn esp-btn--primary esp-btn--sm';
				btn.textContent = i18n.playVideo || 'Play video';
				btn.addEventListener('click', play);
				var ext = doc.createElement('a');
				ext.className = 'esp-btn esp-btn--outline-light esp-btn--sm';
				ext.href = it.url; ext.target = '_blank'; ext.rel = 'noopener';
				ext.textContent = (i18n.watchOn || 'Watch on %s').replace('%s', v.provider);
				box.appendChild(p); box.appendChild(btn); box.appendChild(ext);
				stage.appendChild(box);
				setTimeout(function () { btn.focus(); }, 30);
			}, 'video');
		});
	}

	/* ------------------------------------------------------------------
	 * Accordions: [data-accordion] > [data-acc-item] > [data-acc-trigger]
	 * (button with aria-controls). [data-accordion-single] keeps one open.
	 * Opening is animated in CSS; deep links (#question-id) open the item.
	 * ---------------------------------------------------------------- */
	function initAccordions() {
    $$('[data-accordion]').forEach(function (acc) {
        var items = $$('[data-acc-item]', acc);
 
        function set(item, open) {
            var btn = $('[data-acc-trigger]', item);
 
            item.classList.toggle('is-open', open);
 
            if (btn) {
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
        }
 
        items.forEach(function (item) {
            var btn = $('[data-acc-trigger]', item);
 
            if (!btn) return;
 
            btn.addEventListener('click', function () {
                var open = !item.classList.contains('is-open');
 
                // Close all other accordion items
                if (open) {
                    items.forEach(function (other) {
                        if (other !== item) {
                            set(other, false);
                        }
                    });
                }
 
                set(item, open);
            });
 
            btn.addEventListener('keydown', function (e) {
                var i = items.indexOf(item);
                var to = null;
 
                if (e.key === 'ArrowDown') to = items[(i + 1) % items.length];
                if (e.key === 'ArrowUp') to = items[(i - 1 + items.length) % items.length];
                if (e.key === 'Home') to = items[0];
                if (e.key === 'End') to = items[items.length - 1];
 
                if (to) {
                    e.preventDefault();
                    $('[data-acc-trigger]', to).focus();
                }
            });
        });
 
        if (location.hash) {
            var target = $(location.hash.replace(/[^\w#-]/g, ''), acc);
            var it = target && target.closest('[data-acc-item]');
 
            if (it) {
                items.forEach(function (other) {
                    if (other !== it) set(other, false);
                });
 
                set(it, true);
            }
        }
    });
}

	/* ------------------------------------------------------------------
	 * Forms: form[data-esp-form]. Client-side validation with inline,
	 * accessible messages, then AJAX submission to admin-ajax.php. The
	 * form still works without JS (regular POST to admin-post.php).
	 * ---------------------------------------------------------------- */
	function initForms() {
		var cfg = window.ESP || {};
		var t = cfg.i18n || {};
		$$('form[data-esp-form]').forEach(function (form) {
			var card = form.parentNode;
			var success = $('[data-form-success]', card);
			var alertBox = $('[data-form-alert]', form);
			var submit = $('[type="submit"]', form);
			var label = submit ? $('[data-label]', submit) : null;
			var labelText = label ? label.textContent : '';
			var tried = false;
			var fields = $$('input:not([type="hidden"]):not([name="esp_website"]), select, textarea', form);

			function errorEl(field) {
				var wrap = field.closest('.esp-form__field');
				var el = wrap && $('.esp-form__error', wrap);
				if (!el && wrap) {
					el = doc.createElement('p');
					el.className = 'esp-form__error';
					el.id = field.id + '-error';
					wrap.appendChild(el);
				}
				return el;
			}
			function setError(field, msg) {
				var el = errorEl(field);
				if (msg) {
					field.setAttribute('aria-invalid', 'true');
					if (el) { el.textContent = msg; el.hidden = false; field.setAttribute('aria-describedby', el.id); }
				} else {
					field.removeAttribute('aria-invalid');
					if (el) { el.textContent = ''; el.hidden = true; }
					field.removeAttribute('aria-describedby');
				}
			}
			function check(field) {
				var v = (field.value || '').trim();
				var msg = '';
				if (field.type === 'checkbox') {
					if (field.required && !field.checked) { msg = t.consent || 'Required'; }
				} else if (field.required && !v) {
					msg = t.required || 'Required';
				} else if (field.type === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) {
					msg = t.email || 'Invalid email';
				}
				setError(field, msg);
				return !msg;
			}
			function syncPlaceholder(sel) { sel.classList.toggle('is-placeholder', !sel.value); }

			fields.forEach(function (field) {
				var ev = (field.tagName === 'SELECT' || field.type === 'checkbox') ? 'change' : 'input';
				field.addEventListener(ev, function () {
					if (field.tagName === 'SELECT') { syncPlaceholder(field); }
					if (tried || field.getAttribute('aria-invalid')) { check(field); }
				});
				field.addEventListener('blur', function () { if (tried) { check(field); } });
				if (field.tagName === 'SELECT') { syncPlaceholder(field); }
			});

			function busy(on) {
				if (!submit) { return; }
				submit.disabled = on;
				submit.classList.toggle('is-loading', on);
				if (label) { label.textContent = on ? (t.sending || 'Sending…') : labelText; }
			}
			function showAlert(msg) {
				if (!alertBox) { return; }
				alertBox.textContent = msg || '';
				alertBox.hidden = !msg;
			}

			form.addEventListener('submit', function (e) {
				e.preventDefault();
				tried = true;
				showAlert('');
				var firstBad = null;
				fields.forEach(function (f) { if (!check(f) && !firstBad) { firstBad = f; } });
				if (firstBad) { firstBad.focus(); return; }
				if (!cfg.ajax || !window.fetch || !window.FormData) { form.submit(); return; }

				busy(true);
				var data = new FormData(form);
				fetch(cfg.ajax, { method: 'POST', body: data, credentials: 'same-origin' })
					.then(function (r) { return r.json().catch(function () { return { success: false }; }); })
					.then(function (res) {
						busy(false);
						if (res && res.success) {
							form.hidden = true;
							form.reset();
							if (success) {
								success.hidden = false;
								card.focus();
								card.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
							}
							doc.dispatchEvent(new CustomEvent('esp:applied'));
							return;
						}
						var d = (res && res.data) || {};
						var errs = d.errors || {};
						var focusEl = null;
						Object.keys(errs).forEach(function (name) {
							var f = form.elements[name];
							if (f && f.nodeType === 1) { setError(f, errs[name]); if (!focusEl) { focusEl = f; } }
						});
						showAlert(d.message || t.error || 'Error');
						if (focusEl) { focusEl.focus(); } else if (submit) { submit.focus(); }
					})
					.catch(function () {
						busy(false);
						showAlert(t.error || 'Error');
					});
			});
		});
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ---------------------------------------------------------------- */
	/* ---------- Add to calendar (.ics download, Google Calendar link as fallback) ---------- */
	function initCalendar() {
		function esc(v) { return String(v || '').replace(/\\/g, '\\\\').replace(/\n/g, '\\n').replace(/([,;])/g, '\\$1'); }
		doc.addEventListener('click', function (e) {
			var a = e.target.closest ? e.target.closest('[data-ics]') : null;
			if (!a || e.metaKey || e.ctrlKey || e.shiftKey || !window.Blob || !window.URL) { return; }
			e.preventDefault();
			var d = a.dataset, now = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d+/, '');
			var lines = [
				'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ESP//Course//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
				'BEGIN:VEVENT',
				'UID:' + d.icsStart + '-' + (d.icsUrl || '').replace(/[^a-z0-9]/gi, '') + '@esp',
				'DTSTAMP:' + now,
				'DTSTART:' + d.icsStart,
				'DTEND:' + d.icsEnd,
				'SUMMARY:' + esc(d.icsTitle),
				'LOCATION:' + esc(d.icsLocation),
				'URL:' + (d.icsUrl || ''),
				'DESCRIPTION:' + esc(d.icsUrl),
				'END:VEVENT', 'END:VCALENDAR'
			];
			var blob = new Blob([lines.join('\r\n') + '\r\n'], { type: 'text/calendar;charset=utf-8' });
			var url = URL.createObjectURL(blob), dl = doc.createElement('a');
			dl.href = url;
			dl.download = (d.icsTitle || 'event').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.ics';
			doc.body.appendChild(dl); dl.click(); dl.remove();
			setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
		});
	}

	/* "#print-{id}" links print one section (the browser's "Save as PDF" turns it into a PDF). */
	function initPrintLinks() {
		document.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[href*="#print-"]');
			if (!a || a.pathname.replace(/\/$/, '') !== location.pathname.replace(/\/$/, '')) return;
			var target = document.getElementById(a.hash.slice(7));
			if (!target || typeof window.print !== 'function') return;
			e.preventDefault();
			target.querySelectorAll('.esp-reveal').forEach(function (el) { el.classList.add('is-visible'); });
			target.setAttribute('data-print-target', '');
			document.documentElement.classList.add('esp-printing');
			var done = function () {
				document.documentElement.classList.remove('esp-printing');
				target.removeAttribute('data-print-target');
				window.removeEventListener('afterprint', done);
			};
			window.addEventListener('afterprint', done);
			window.print();
			setTimeout(done, 1000);
		});
	}

	/* Client-side checks for normally submitted forms (log in / create account). */
	function initValidate() {
		var t = (window.ESP || {}).i18n || {};
		$$('form[data-esp-validate]').forEach(function (form) {
			var tried = false;
			var fields = $$('input:not([type="hidden"]):not([name="website"])', form);
			function check(field) {
				var v = (field.value || '').trim();
				var msg = '';
				var min = parseInt(field.getAttribute('minlength') || '0', 10);
				if (field.required && !v) { msg = t.required || 'This field is required.'; }
				else if (field.type === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) { msg = t.email || 'Please enter a valid email address.'; }
				else if (min && v.length < min) { msg = (t.minlength || 'Please use at least %d characters.').replace('%d', min); }
				var wrap = field.closest('.esp-form__field');
				var el = wrap && $('.esp-form__error', wrap);
				if (!el && wrap && msg) {
					el = doc.createElement('p');
					el.className = 'esp-form__error';
					el.id = field.id + '-error';
					wrap.appendChild(el);
				}
				if (msg) {
					field.setAttribute('aria-invalid', 'true');
					if (el) { field.setAttribute('aria-describedby', el.id); el.textContent = msg; el.hidden = false; }
				} else {
					field.removeAttribute('aria-invalid');
					field.removeAttribute('aria-describedby');
					if (el) { el.textContent = ''; el.hidden = true; }
				}
				return !msg;
			}
			fields.forEach(function (f) {
				f.addEventListener('input', function () { if (tried) { check(f); } });
			});
			form.addEventListener('submit', function (e) {
				tried = true;
				var bad = null;
				fields.forEach(function (f) { if (!check(f) && !bad) { bad = f; } });
				if (bad) { e.preventDefault(); bad.focus(); return; }
				var btn = $('[type="submit"]', form);
				if (btn) { btn.disabled = true; btn.classList.add('is-loading'); }
			});
		});
	}

	/* Contact Form 7 application form: swap to the success panel once sent. */
	function initCf7() {
		doc.addEventListener('wpcf7mailsent', function (e) {
			var wrap = e.target.closest && e.target.closest('[data-esp-cf7]');
			if (!wrap) { return; }
			var card = wrap.parentNode;
			var success = $('[data-form-success]', card);
			if (!success) { return; }
			wrap.hidden = true;
			success.hidden = false;
			card.scrollIntoView({ behavior: 'smooth', block: 'start' });
			card.focus({ preventScroll: true });
		});
	}

	var modules = [initHeader, initDrawer, initDropdowns, initReveal, initCounters, initCookies, initFilters, initSliders, initLightbox, initVideos, initAccordions, initForms, initCalendar, initPrintLinks, initValidate, initCf7];
	window.ESPModules = window.ESPModules || [];
	function boot() {
		modules.concat(window.ESPModules).forEach(function (fn) {
			try { fn(); } catch (err) { if (window.console) { console.error('[ESP]', err); } }
		});
	}
	if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	window.ESPUtil = { $: $, $$: $$, reduced: reduced, viewer: Viewer };
})();




// *** Form select dropdown 
document.querySelectorAll('.esp-apply__card select').forEach(select => {

    if (select.dataset.customized) return;

    select.dataset.customized = 'true';
 
    const wrapper = document.createElement('div');

    wrapper.className = 'custom-select-wrapper';
 
    const dropdown = document.createElement('div');

    dropdown.className = 'custom-select';
 
    const selected = document.createElement('div');

    selected.className = 'custom-select-selected';

    selected.textContent = select.options[select.selectedIndex]?.text || 'Select';
 
    const list = document.createElement('ul');

    list.className = 'custom-select-options';
 
    [...select.options].forEach((option, i) => {

        const li = document.createElement('li');

        li.textContent = option.text;

        if (option.selected) li.classList.add('active');
 
        li.onclick = () => {

            if (option.disabled) return;

            select.selectedIndex = i;

            select.dispatchEvent(new Event('change', { bubbles: true }));

            selected.textContent = option.text;

            list.querySelectorAll('li').forEach(el => el.classList.remove('active'));

            li.classList.add('active');

            dropdown.classList.remove('open');

        };
 
        list.appendChild(li);

    });
 
    selected.onclick = () => dropdown.classList.toggle('open');

    document.addEventListener('click', e => {

        if (!wrapper.contains(e.target)) dropdown.classList.remove('open');

    });
 
    dropdown.append(selected, list);

    wrapper.appendChild(dropdown);

    select.after(wrapper);

    select.style.display = 'none';

});

 