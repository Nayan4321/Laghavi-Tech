/* Laghavi Addons Pro – slides: starts the shared carousel engine. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	window.LGAE.ready( 'slides', function ( el ) {
		if ( window.LGAEP && window.LGAEP.carousels ) {
			window.LGAEP.carousels( el );
		}
	} );
} )();
