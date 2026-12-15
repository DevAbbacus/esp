/* ESP Course Platform — checkout (PayPal JS SDK). The server creates and captures
 * the PayPal order and calculates every amount; this script only relays approval. */
( function () {
	'use strict';
	var cfg = window.espcpCheckout;
	if ( ! cfg ) { return; }
	var form = document.getElementById( 'espcp-billing' );
	var msg = document.getElementById( 'espcp-msg' );
	var totals = document.getElementById( 'espcp-totals' );
	var taxlines = document.getElementById( 'espcp-taxlines' );
	var orderId = null;
	var shown = false;

	function api( path, body ) {
		return fetch( cfg.rest + path, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce, 'X-ESPCP-Lang': cfg.lang || '' },
			body: JSON.stringify( body || {} )
		} ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( d ) {
				if ( ! r.ok ) { var e = new Error( d.message || cfg.i18n.error ); e.code = d.code; e.status = r.status; throw e; }
				return d;
			} );
		} );
	}

	function show( text, ok ) {
		if ( ! msg ) { return; }
		msg.hidden = ! text;
		msg.textContent = text || '';
		msg.className = 'espcp-msg' + ( ok ? ' espcp-msg--ok' : '' );
	}

	function billing() {
		var out = {};
		Array.prototype.forEach.call( form.elements, function ( el ) {
			var m = el.name && el.name.match( /^billing\[(\w+)\]$/ );
			if ( m ) { out[ m[ 1 ] ] = el.value; }
		} );
		return out;
	}

	var quoteTimer;
	function quote() {
		clearTimeout( quoteTimer );
		quoteTimer = setTimeout( function () {
			var b = billing();
			api( 'checkout/quote', { package_id: cfg.packageId, billing: { country: b.country, region: b.region, tax_id: b.tax_id } } ).then( function ( q ) {
				[ 'subtotal', 'tax', 'total' ].forEach( function ( k ) {
					var dd = totals.querySelector( '[data-k="' + k + '"]' );
					if ( dd ) { dd.textContent = q[ k ]; }
				} );
				taxlines.innerHTML = '';
				( q.components || [] ).forEach( function ( c ) {
					var li = document.createElement( 'li' ); li.textContent = c.label + ': ' + c.amount; taxlines.appendChild( li );
				} );
				( q.notes || [] ).forEach( function ( n ) {
					var li = document.createElement( 'li' ); li.textContent = n; taxlines.appendChild( li );
				} );
			} ).catch( function () {} );
		}, 300 );
	}
	[ 'country', 'region', 'tax_id' ].forEach( function ( k ) {
		var el = document.getElementById( 'espcp-b-' + k );
		if ( el ) { el.addEventListener( 'change', quote ); el.addEventListener( 'input', quote ); }
	} );

	function valid() {
		var ok = form.checkValidity();
		Array.prototype.forEach.call( form.querySelectorAll( '[required]' ), function ( el ) {
			el.setAttribute( 'aria-invalid', el.checkValidity() ? 'false' : 'true' );
		} );
		if ( ! ok ) {
			show( cfg.i18n.fill );
			var bad = form.querySelector( ':invalid' );
			if ( bad ) { bad.focus(); }
		}
		return ok;
	}

	if ( ! window.paypal || ! document.getElementById( 'espcp-paypal' ) ) { return; }

	window.paypal.Buttons( {
		style: { layout: 'vertical', shape: 'rect', label: 'pay' },
		onClick: function ( data, actions ) {
			shown = false;
			show( '' );
			return valid() ? actions.resolve() : actions.reject();
		},
		createOrder: function () {
			return api( 'checkout', { package_id: cfg.packageId, billing: billing() } ).then( function ( r ) {
				orderId = r.order_id;
				return r.paypal_order_id;
			} ).catch( function ( e ) { shown = true; show( e.message || cfg.i18n.error ); throw e; } );
		},
		onApprove: function ( data, actions ) {
			show( cfg.i18n.working, true );
			return api( 'checkout/capture', { order_id: orderId } ).then( function ( r ) {
				window.location.href = r.redirect;
			} ).catch( function ( e ) {
				if ( e.code === 'instrument_declined' ) { show( cfg.i18n.declined ); return actions.restart(); }
				show( e.message );
			} );
		},
		onCancel: function () {
			if ( orderId ) { api( 'checkout/cancel', { order_id: orderId } ).catch( function () {} ); }
			show( cfg.i18n.cancel );
		},
		onError: function () { if ( ! shown ) { show( cfg.i18n.error ); } shown = false; }
	} ).render( '#espcp-paypal' );
}() );
