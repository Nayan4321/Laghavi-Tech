/* Laghavi Addons – admin: bulk on/off and search. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var all = e.target.closest( '[data-lgae-all]' );
		if ( all ) {
			var on = '1' === all.getAttribute( 'data-lgae-all' );
			document.querySelectorAll( '.lgae-item:not([hidden]) input[name="lgae_widgets[]"]' ).forEach( function ( c ) {
				c.checked = on;
			} );
		}
	} );
	var f = document.querySelector( '.lgae-filter' );
	if ( f ) {
		f.addEventListener( 'input', function () {
			var q = f.value.trim().toLowerCase();
			document.querySelectorAll( '.lgae-item' ).forEach( function ( i ) {
				i.hidden = !! q && -1 === ( i.getAttribute( 'data-name' ) || '' ).indexOf( q );
			} );
		} );
	}
} )();
