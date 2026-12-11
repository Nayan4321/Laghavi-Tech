/* Laghavi Addons – admin: bulk on/off, search, template filter. */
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
		var cat = e.target.closest( '[data-lgae-cat]' );
		if ( cat ) {
			var v = cat.getAttribute( 'data-lgae-cat' );
			document.querySelectorAll( '[data-lgae-cat]' ).forEach( function ( b ) {
				b.classList.toggle( 'is-active', b === cat );
			} );
			document.querySelectorAll( '.lgae-tpl' ).forEach( function ( t ) {
				t.hidden = !! v && t.getAttribute( 'data-cat' ) !== v;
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
