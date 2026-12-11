/* ESP Course Platform — accessible dashboard tabs. */
( function () {
	'use strict';
	var tabs = Array.prototype.slice.call( document.querySelectorAll( '.espcp-tabs [role="tab"]' ) );
	if ( ! tabs.length ) { return; }
	function select( tab, focus ) {
		tabs.forEach( function ( t ) {
			var on = t === tab;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
			var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
			if ( panel ) { panel.hidden = ! on; }
		} );
		if ( focus ) { tab.focus(); }
		if ( history.replaceState ) { history.replaceState( null, '', '#' + tab.dataset.tab ); }
	}
	tabs.forEach( function ( t, i ) {
		t.addEventListener( 'click', function () { select( t ); } );
		t.addEventListener( 'keydown', function ( e ) {
			var n = null;
			if ( e.key === 'ArrowRight' ) { n = tabs[ ( i + 1 ) % tabs.length ]; }
			if ( e.key === 'ArrowLeft' ) { n = tabs[ ( i - 1 + tabs.length ) % tabs.length ]; }
			if ( e.key === 'Home' ) { n = tabs[ 0 ]; }
			if ( e.key === 'End' ) { n = tabs[ tabs.length - 1 ]; }
			if ( n ) { e.preventDefault(); select( n, true ); }
		} );
	} );
	var hash = ( location.hash || '' ).replace( '#', '' );
	var initial = tabs.filter( function ( t ) { return t.dataset.tab === hash; } )[ 0 ];
	if ( initial ) { select( initial ); }
	// Header account menu links (#orders, #profile…) on the same page.
	window.addEventListener( 'hashchange', function () {
		var h = ( location.hash || '' ).replace( '#', '' );
		var t = tabs.filter( function ( x ) { return x.dataset.tab === h; } )[ 0 ];
		if ( t ) { select( t ); t.scrollIntoView( { block: 'nearest' } ); }
	} );
}() );
