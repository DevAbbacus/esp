/* ESP Course Platform — protected HLS player.
 * Playback is authorised by WordPress (/playback); the browser then receives an
 * HttpOnly cookie scoped to this video's media path. The web server validates it on
 * every manifest/segment/key request. Tokens never appear in URLs or in JS.
 */
( function () {
	'use strict';
	var cfg = window.espcpPlayer;
	if ( ! cfg ) { return; }

	var video = document.getElementById( 'espcp-video' );
	var wrap = document.getElementById( 'espcp-player' );
	var startBtn = document.getElementById( 'espcp-start' );
	var msg = document.getElementById( 'espcp-player-msg' );
	var qualitySel = document.getElementById( 'espcp-quality' );
	var speedSel = document.getElementById( 'espcp-speed' );
	var wm = wrap ? wrap.querySelector( '.espcp-player__wm' ) : null;
	if ( ! video || ! startBtn ) { return; }

	var state = { session: null, hls: null, hbTimer: null, refreshTimer: null, wmTimer: null, stopped: false, duration: 0, refreshing: false };

	function api( path, body, beacon ) {
		var url = cfg.rest + path;
		if ( beacon && navigator.sendBeacon ) {
			var fd = new FormData();
			Object.keys( body || {} ).forEach( function ( k ) { fd.append( k, body[ k ] ); } );
			return navigator.sendBeacon( url + ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + '_wpnonce=' + encodeURIComponent( cfg.nonce ), fd );
		}
		return fetch( url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce, 'X-ESPCP-Lang': cfg.lang || '' },
			body: JSON.stringify( body || {} )
		} ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( data ) {
				if ( ! r.ok ) { var e = new Error( data.message || 'Request failed' ); e.status = r.status; e.code = data.code; throw e; }
				return data;
			} );
		} );
	}

	function say( text, isError ) {
		msg.textContent = text || '';
		wrap.classList.toggle( 'has-error', !! isError );
	}

	function stop( text ) {
		state.stopped = true;
		clearInterval( state.hbTimer );
		clearTimeout( state.refreshTimer );
		clearInterval( state.wmTimer );
		if ( state.hls ) { state.hls.destroy(); state.hls = null; }
		video.pause();
		video.removeAttribute( 'src' );
		video.load();
		wrap.dataset.state = 'stopped';
		say( text || cfg.i18n.error, true );
	}

	function position() { return Math.floor( video.currentTime || 0 ); }

	function scheduleRefresh( seconds ) {
		clearTimeout( state.refreshTimer );
		state.refreshTimer = setTimeout( refresh, Math.max( 10, seconds ) * 1000 );
	}

	function refresh() {
		if ( state.stopped || state.refreshing ) { return Promise.resolve(); }
		state.refreshing = true;
		return api( 'playback/refresh', { session: state.session } ).then( function ( r ) {
			state.refreshing = false;
			scheduleRefresh( r.refresh_in );
		} ).catch( function ( e ) {
			state.refreshing = false;
			stop( e.message );
		} );
	}

	function heartbeat() {
		if ( state.stopped || ! state.session ) { return; }
		api( 'playback/heartbeat', { session: state.session, position: position(), duration: Math.floor( video.duration || state.duration ) } ).catch( function ( e ) {
			if ( e.status && e.status !== 429 && e.status < 500 ) { stop( e.message ); }
		} );
	}

	function moveWatermark() {
		if ( ! wm ) { return; }
		wm.style.top = ( 8 + Math.random() * 74 ) + '%';
		wm.style.left = ( 4 + Math.random() * 62 ) + '%';
	}

	function sameOrigin( url ) {
		try { return new URL( url, location.href ).origin === location.origin; } catch ( e ) { return true; }
	}

	function addCaptions( list, cross ) {
		( list || [] ).forEach( function ( c, i ) {
			var t = document.createElement( 'track' );
			t.kind = 'subtitles';
			t.label = c.label;
			t.srclang = c.lang;
			t.src = c.src;
			if ( i === 0 && list.length === 1 ) { t.default = false; }
			video.appendChild( t );
		} );
		if ( cross && list && list.length ) { video.crossOrigin = 'use-credentials'; }
	}

	function setupQuality( levels ) {
		if ( ! qualitySel || ! levels || levels.length < 2 ) { return; }
		levels.forEach( function ( l, i ) {
			var o = document.createElement( 'option' );
			o.value = String( i );
			o.textContent = ( l.height ? l.height + 'p' : Math.round( l.bitrate / 1000 ) + ' kbps' );
			qualitySel.appendChild( o );
		} );
		qualitySel.disabled = false;
		qualitySel.addEventListener( 'change', function () {
			if ( state.hls ) { state.hls.currentLevel = parseInt( qualitySel.value, 10 ); }
		} );
	}

	function start() {
		startBtn.disabled = true;
		wrap.dataset.state = 'loading';
		say( cfg.i18n.loading );
		api( 'playback', { video_id: cfg.videoId } ).then( function ( r ) {
			state.session = r.session;
			state.duration = r.duration || 0;
			var cross = ! sameOrigin( r.manifest );
			if ( wm && r.watermark ) {
				wm.textContent = r.watermark;
				moveWatermark();
				state.wmTimer = setInterval( moveWatermark, 20000 );
			}
			addCaptions( r.captions, cross );

			var resumed = false;
			video.addEventListener( 'loadedmetadata', function () {
				if ( ! resumed && r.resume > 5 && ( ! video.duration || r.resume < video.duration - 10 ) ) {
					resumed = true;
					video.currentTime = r.resume;
					say( cfg.i18n.resume );
					setTimeout( function () { if ( ! state.stopped ) { say( '' ); } }, 2500 );
				} else if ( ! resumed ) {
					say( '' );
				}
			} );

			if ( r.type === 'file' ) {
				// Basic hosting: the original MP4/WebM, sent by PHP after the same cookie check.
				// A media error may be an expired cookie: refresh once and resume where it stopped.
				var fileRetried = false;
				video.addEventListener( 'error', function () {
					if ( state.stopped ) { return; }
					if ( fileRetried ) { stop(); return; }
					fileRetried = true;
					var at = video.currentTime || 0;
					refresh().then( function () {
						if ( state.stopped ) { return; }
						video.src = r.manifest;
						video.addEventListener( 'loadedmetadata', function once() {
							video.removeEventListener( 'loadedmetadata', once );
							if ( at > 0 ) { video.currentTime = at; }
							video.play().catch( function () {} );
						} );
					} );
				} );
				video.addEventListener( 'playing', function () { fileRetried = false; } );
				if ( qualitySel ) { qualitySel.hidden = true; }
				video.src = r.manifest;
				video.play().catch( function () {} );
			} else if ( window.Hls && window.Hls.isSupported() ) {
				var hls = new window.Hls( {
					enableWorker: true,
					xhrSetup: function ( xhr ) { xhr.withCredentials = cross; }
				} );
				state.hls = hls;
				var retried = false;
				hls.on( window.Hls.Events.MANIFEST_PARSED, function ( ev, data ) {
					setupQuality( data.levels );
					video.play().catch( function () {} );
				} );
				hls.on( window.Hls.Events.ERROR, function ( ev, data ) {
					if ( ! data.fatal ) { return; }
					var code = data.response && data.response.code;
					if ( data.type === window.Hls.ErrorTypes.NETWORK_ERROR && ( code === 401 || code === 403 ) && ! retried ) {
						retried = true; // Cookie may have expired: refresh once, then resume loading.
						refresh().then( function () { if ( ! state.stopped ) { hls.startLoad(); } } );
						return;
					}
					if ( data.type === window.Hls.ErrorTypes.MEDIA_ERROR ) { hls.recoverMediaError(); return; }
					stop();
				} );
				hls.on( window.Hls.Events.FRAG_LOADED, function () { retried = false; } );
				hls.loadSource( r.manifest );
				hls.attachMedia( video );
			} else if ( video.canPlayType( 'application/vnd.apple.mpegurl' ) ) {
				// Safari / iOS native HLS sends the scoped cookie with every request.
				video.src = r.manifest;
				video.play().catch( function () {} );
			} else {
				stop( 'HLS is not supported in this browser.' );
				return;
			}
			wrap.dataset.state = 'playing';
			startBtn.hidden = true;
			state.hbTimer = setInterval( heartbeat, ( r.heartbeat || 45 ) * 1000 );
			scheduleRefresh( r.refresh_in );
		} ).catch( function ( e ) {
			startBtn.disabled = false;
			wrap.dataset.state = 'idle';
			say( e.message, true );
		} );
	}

	startBtn.addEventListener( 'click', start );
	if ( speedSel ) {
		speedSel.addEventListener( 'change', function () { video.playbackRate = parseFloat( speedSel.value ) || 1; } );
	}
	video.addEventListener( 'pause', heartbeat );
	video.addEventListener( 'ended', function () {
		heartbeat();
		if ( cfg.next ) {
			var a = document.createElement( 'a' );
			a.href = cfg.next;
			a.className = 'esp-btn esp-btn--primary espcp-btn espcp-player__next';
			a.textContent = '▶';
			a.setAttribute( 'aria-label', 'Next video' );
			wrap.appendChild( a );
		}
	} );
	video.addEventListener( 'contextmenu', function ( e ) { e.preventDefault(); } );
	window.addEventListener( 'pagehide', function () {
		if ( state.session && ! state.stopped ) {
			api( 'playback/end', { session: state.session, position: position(), duration: Math.floor( video.duration || state.duration ) }, true );
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.target && /INPUT|SELECT|TEXTAREA/.test( e.target.tagName ) ) { return; }
		if ( wrap.dataset.state !== 'playing' ) { return; }
		if ( e.key === 'k' ) { video.paused ? video.play() : video.pause(); }
		if ( e.key === 'j' ) { video.currentTime = Math.max( 0, video.currentTime - 10 ); }
		if ( e.key === 'l' ) { video.currentTime = video.currentTime + 10; }
		if ( e.key === 'f' && video.requestFullscreen ) { wrap.requestFullscreen ? wrap.requestFullscreen() : video.requestFullscreen(); }
	} );
}() );
