/* Package catalogue: apply filters as soon as a select changes (the form still works without JS). */
( function () {
	var form = document.querySelector( '.espcp-filters' );
	if ( ! form ) { return; }
	Array.prototype.forEach.call( form.querySelectorAll( 'select' ), function ( el ) {
		el.addEventListener( 'change', function () {
			var page = form.querySelector( '[name="cp_page"]' );
			if ( page ) { page.remove(); }
			form.submit();
		} );
	} );
	// Drop empty parameters so URLs stay short and shareable.
	form.addEventListener( 'submit', function () {
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( el.name && '' === el.value ) { el.disabled = true; }
		} );
	} );
}() );
