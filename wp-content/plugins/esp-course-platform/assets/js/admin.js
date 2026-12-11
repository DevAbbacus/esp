/* ESP Course Platform — admin UI: chunked uploads, video mapping, thumbnails, captions, confirmations. */
(function ($) {
	'use strict';
	var cfg = window.espcpAdmin || {};
	var t = cfg.i18n || {};

	function api(path, opts) {
		opts = opts || {};
		opts.headers = Object.assign({ 'X-WP-Nonce': cfg.nonce }, opts.headers || {});
		opts.credentials = 'same-origin';
		return fetch(cfg.rest + path, opts).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (data) {
				if (!r.ok) { throw new Error((data && data.message) || ('HTTP ' + r.status)); }
				return data;
			});
		});
	}

	function sleep(ms) { return new Promise(function (res) { setTimeout(res, ms); }); }

	/* ------------------------------------------------------------------ Uploads */

	/* Read the duration in the browser (Basic hosting has no ffprobe). Resolves 0 on failure. */
	function probeDuration(file) {
		return new Promise(function (res) {
			try {
				var v = document.createElement('video');
				var url = URL.createObjectURL(file);
				var done = function (d) { URL.revokeObjectURL(url); res(isFinite(d) && d > 0 ? Math.round(d) : 0); };
				var timer = setTimeout(function () { done(0); }, 10000);
				v.preload = 'metadata';
				v.onloadedmetadata = function () { clearTimeout(timer); done(v.duration); };
				v.onerror = function () { clearTimeout(timer); done(0); };
				v.src = url;
			} catch (e) { res(0); }
		});
	}

	function uploadFile(file, list, videoId) {
		var li = document.createElement('li');
		var name = document.createElement('strong');
		name.textContent = file.name;
		var bar = document.createElement('progress');
		bar.max = 100; bar.value = 0;
		var msg = document.createElement('span');
		msg.textContent = t.uploading || 'Uploading…';
		li.appendChild(name); li.appendChild(bar); li.appendChild(msg);
		list.appendChild(li);

		var id, chunk, offset = 0, failures = 0, duration = 0;
		var probing = cfg.basicHosting ? probeDuration(file).then(function (d) { duration = d; }) : Promise.resolve();
		return api('admin/uploads', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ filename: file.name, size: file.size })
		}).then(function (s) {
			id = s.id; chunk = s.chunk_size;
			return next();
		}).then(function () {
			return probing;
		}).then(function () {
			return api('admin/uploads/' + id + '/complete', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify({ video_id: videoId || 0, duration: duration })
			});
		}).then(function (done) {
			bar.value = 100;
			msg.textContent = (done.status === 'ready' ? (t.ready || 'Uploaded. Ready to watch.') : (t.processing || 'Processing queued.')) + ' ';
			if (done.edit_url) {
				var a = document.createElement('a');
				a.href = done.edit_url; a.textContent = '→';
				msg.appendChild(a);
			}
			return done;
		}).catch(function (e) {
			li.classList.add('is-error');
			msg.textContent = (t.failed || 'Upload failed:') + ' ' + e.message;
			throw e;
		});

		function next() {
			if (offset >= file.size) { return Promise.resolve(); }
			var blob = file.slice(offset, Math.min(offset + chunk, file.size));
			return api('admin/uploads/' + id + '?offset=' + offset, {
				method: 'PUT',
				headers: { 'Content-Type': 'application/octet-stream' },
				body: blob
			}).then(function (r) {
				offset = r.received; failures = 0;
				bar.value = Math.floor(offset / file.size * 100);
				msg.textContent = (t.uploading || 'Uploading…') + ' ' + bar.value + '%';
				return next();
			}).catch(function (e) {
				if (++failures > 5) { throw e; }
				msg.textContent = t.resume || 'Retrying…';
				// Resume from what the server actually has.
				return sleep(1000 * failures).then(function () {
					return api('admin/uploads/' + id);
				}).then(function (st) { offset = st.received; return next(); });
			});
		}
	}

	function initDrop() {
		var drop = document.getElementById('espcp-drop');
		if (!drop) { return; }
		var input = document.getElementById('espcp-files');
		var list = document.getElementById('espcp-uploads');
		function run(files) {
			var chain = Promise.resolve();
			Array.prototype.forEach.call(files, function (f) {
				chain = chain.then(function () { return uploadFile(f, list).catch(function () {}); });
			});
		}
		input.addEventListener('change', function () { run(input.files); input.value = ''; });
		['dragenter', 'dragover'].forEach(function (ev) {
			drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); });
		});
		['dragleave', 'drop'].forEach(function (ev) {
			drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('is-over'); });
		});
		drop.addEventListener('drop', function (e) { run(e.dataTransfer.files); });
	}

	/* ------------------------------------------------------------------ Video edit screen */

	function initVideo() {
		var box = document.querySelector('.espcp-media');
		if (!box) { return; }
		var vid = box.getAttribute('data-video');
		var replace = box.querySelector('.espcp-replace');
		if (replace) {
			replace.addEventListener('change', function () {
				if (!replace.files.length) { return; }
				uploadFile(replace.files[0], box.querySelector('.espcp-uploads'), vid).then(function () {
					setTimeout(function () { window.location.reload(); }, 800);
				}).catch(function () {});
			});
		}
		var retry = box.querySelector('.espcp-retry');
		if (retry) {
			retry.addEventListener('click', function () {
				retry.disabled = true;
				api('admin/videos/' + vid + '/retry', { method: 'POST' }).then(function () { window.location.reload(); })
					.catch(function (e) { retry.disabled = false; window.alert(e.message); });
			});
		}
		var st = box.getAttribute('data-status');
		if (st === 'queued' || st === 'processing') {
			var poll = setInterval(function () {
				api('admin/videos/' + vid + '/status').then(function (s) {
					if (s.status !== st) { clearInterval(poll); window.location.reload(); }
				}).catch(function () {});
			}, 10000);
		}

		document.querySelectorAll('.espcp-thumb').forEach(function (b) {
			b.addEventListener('click', function () {
				b.disabled = true;
				api('admin/videos/' + vid + '/thumbnail', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify({ index: parseInt(b.getAttribute('data-index'), 10) })
				}).then(function (r) {
					document.querySelectorAll('.espcp-thumb').forEach(function (x) { x.classList.remove('is-selected'); });
					b.classList.add('is-selected');
					// Refresh the core Featured Image box if present.
					var img = document.querySelector('#postimagediv img');
					if (img && r.url) { img.src = r.url; img.removeAttribute('srcset'); }
					else if (r.url) { window.location.reload(); }
				}).catch(function (e) { window.alert(e.message); }).then(function () { b.disabled = false; });
			});
		});

		var caps = document.querySelector('.espcp-captions');
		if (caps) {
			caps.addEventListener('click', function (e) {
				var del = e.target.closest('.espcp-caption-del');
				if (del) {
					if (!window.confirm(t.confirm || 'Are you sure?')) { return; }
					api('admin/videos/' + vid + '/captions/' + encodeURIComponent(del.getAttribute('data-lang')), { method: 'DELETE' })
						.then(function () { del.closest('li').remove(); }).catch(function (err) { window.alert(err.message); });
				}
				if (e.target.closest('.espcp-cap-add')) {
					var f = caps.querySelector('.espcp-cap-file');
					if (!f.files.length) { return; }
					var fd = new FormData();
					fd.append('file', f.files[0]);
					fd.append('lang', caps.querySelector('.espcp-cap-lang').value || 'en');
					fd.append('label', caps.querySelector('.espcp-cap-label').value || '');
					api('admin/videos/' + vid + '/captions', { method: 'POST', body: fd })
						.then(function () { window.location.reload(); }).catch(function (err) { window.alert(err.message); });
				}
			});
		}
	}

	/* ------------------------------------------------------------------ Package mapping */

	function fmt(s) {
		s = parseInt(s, 10) || 0;
		var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
		return (h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(sec).padStart(2, '0');
	}

	function initMap() {
		var map = document.querySelector('.espcp-map');
		if (!map) { return; }
		var list = map.querySelector('.espcp-map__list');
		var results = map.querySelector('.espcp-map__results');
		var search = map.querySelector('.espcp-map__search');
		var active = parseInt(map.getAttribute('data-active'), 10) || 0;
		var dirty = false;

		$(list).sortable({ handle: '.espcp-map__handle', placeholder: 'espcp-map__placeholder', update: function () { dirty = true; } });

		function has(id) { return !!list.querySelector('[data-id="' + id + '"]'); }

		list.addEventListener('click', function (e) {
			var b = e.target.closest('.espcp-map__remove');
			if (b) { b.closest('li').remove(); dirty = true; }
		});

		var timer;
		search.addEventListener('input', function () {
			clearTimeout(timer);
			timer = setTimeout(function () {
				var q = search.value.trim();
				results.innerHTML = '';
				if (q.length < 1) { return; }
				api('admin/videos/search?q=' + encodeURIComponent(q)).then(function (rows) {
					results.innerHTML = '';
					if (!rows.length) {
						var li = document.createElement('li');
						li.textContent = t.noResults || 'No videos found.';
						results.appendChild(li);
						return;
					}
					rows.forEach(function (v) {
						var li = document.createElement('li');
						var b = document.createElement('button');
						b.type = 'button';
						b.disabled = has(v.id);
						if (v.thumbnail) { var img = document.createElement('img'); img.src = v.thumbnail; img.alt = ''; b.appendChild(img); }
						var span = document.createElement('span');
						span.textContent = v.title + ' · ' + v.asset + (v.status !== 'publish' ? ' · ' + v.status : '') + (v.duration ? ' · ' + fmt(v.duration) : '');
						b.appendChild(span);
						b.addEventListener('click', function () { add(v); b.disabled = true; });
						li.appendChild(b);
						results.appendChild(li);
					});
				}).catch(function () {});
			}, 250);
		});

		function add(v) {
			if (has(v.id)) { return; }
			var li = document.createElement('li');
			li.className = 'espcp-map__item';
			li.setAttribute('data-id', v.id);
			li.innerHTML = '<span class="espcp-map__handle dashicons dashicons-menu" aria-hidden="true"></span>' +
				'<input type="hidden" name="espcp_videos[]">' +
				'<span class="espcp-map__title"></span> <span class="espcp-pill"></span> <span class="espcp-map__dur"></span>' +
				' <button type="button" class="button-link button-link-delete espcp-map__remove"></button>';
			li.querySelector('input').value = v.id;
			li.querySelector('.espcp-map__title').textContent = v.title;
			li.querySelector('.espcp-pill').textContent = v.asset;
			li.querySelector('.espcp-map__dur').textContent = v.duration ? fmt(v.duration) : '';
			li.querySelector('.espcp-map__remove').textContent = t.remove || 'Remove';
			list.appendChild(li);
			var empty = map.querySelector('.espcp-map__empty');
			if (empty) { empty.remove(); }
			dirty = true;
		}

		var form = document.getElementById('post');
		if (form) {
			form.addEventListener('submit', function (e) {
				if (dirty && active > 0 && !window.confirm(t.pkgWarn || 'Continue?')) {
					e.preventDefault();
					// Re-enable WordPress's publish button spinner state.
					$('#publish, #save-post').removeClass('disabled');
					$('.spinner').removeClass('is-active');
				}
			});
		}
	}

	/* ------------------------------------------------------------------ Confirmations */

	function initConfirm() {
		document.addEventListener('submit', function (e) {
			var f = e.target;
			if (f.classList.contains('espcp-reason')) {
				var reason = window.prompt(f.getAttribute('data-confirm') || t.reason || 'Reason:');
				if (!reason || !reason.trim()) { e.preventDefault(); return; }
				f.querySelector('input[name="reason"]').value = reason.trim();
			} else if (f.classList.contains('espcp-confirm')) {
				if (!window.confirm(f.getAttribute('data-confirm') || t.confirm)) { e.preventDefault(); }
			}
		}, true);
		document.addEventListener('click', function (e) {
			var a = e.target.closest('.espcp-confirm-link, a[data-espcp-warn]');
			if (!a) { return; }
			var text = a.getAttribute('data-espcp-warn') === 'delete' ? t.deleteWarn : t.confirm;
			if (!window.confirm(text || 'Are you sure?')) { e.preventDefault(); }
		});
	}

	$(function () { initDrop(); initVideo(); initMap(); initConfirm(); });
})(jQuery);
