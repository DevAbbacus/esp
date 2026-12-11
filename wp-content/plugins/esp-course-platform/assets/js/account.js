/* Login / register card: switch between the two forms and show/hide passwords. Without JS both forms show. */
( function () {
	'use strict';
	var box = document.querySelector( '.espcp-auth' );
	if ( ! box ) { return; }
	box.classList.add( 'is-js' );
	var sw = box.querySelector( '.espcp-auth__switch' );
	var tabs = sw ? Array.prototype.slice.call( sw.querySelectorAll( '[role="tab"]' ) ) : [];
	function set( mode, focus ) {
		box.setAttribute( 'data-mode', mode );
		tabs.forEach( function ( t ) {
			var on = t.dataset.mode === mode;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );
		Array.prototype.forEach.call( box.querySelectorAll( 'form[data-mode]' ), function ( f ) {
			f.hidden = f.dataset.mode !== mode;
		} );
		if ( focus ) {
			var first = box.querySelector( 'form[data-mode="' + mode + '"] input:not([type="hidden"])' );
			if ( first ) { first.focus(); }
		}
	}
	if ( sw ) {
		sw.hidden = false;
		tabs.forEach( function ( t, i ) {
			t.addEventListener( 'click', function () { set( t.dataset.mode ); } );
			t.addEventListener( 'keydown', function ( e ) {
				if ( e.key === 'ArrowRight' || e.key === 'ArrowLeft' ) {
					e.preventDefault();
					var n = tabs[ ( i + ( e.key === 'ArrowRight' ? 1 : -1 ) + tabs.length ) % tabs.length ];
					set( n.dataset.mode ); n.focus();
				}
			} );
		} );
		Array.prototype.forEach.call( box.querySelectorAll( 'a[data-mode]' ), function ( a ) {
			a.addEventListener( 'click', function ( e ) { e.preventDefault(); set( a.dataset.mode, true ); } );
		} );
		set( box.getAttribute( 'data-mode' ) || 'login' );
	}
	Array.prototype.forEach.call( box.querySelectorAll( '.espcp-reveal' ), function ( b ) {
		var input = b.parentNode.querySelector( 'input' );
		b.hidden = false;
		b.addEventListener( 'click', function () {
			var show = 'password' === input.type;
			input.type = show ? 'text' : 'password';
			b.setAttribute( 'aria-label', show ? b.dataset.labelHide : b.dataset.labelShow );
			b.classList.toggle( 'is-on', show );
		} );
	} );
}() );
