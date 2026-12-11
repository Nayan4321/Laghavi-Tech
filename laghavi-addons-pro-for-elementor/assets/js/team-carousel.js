/* Laghavi Addons Pro – team-carousel: starts the shared carousel engine. */
( function () {
	'use strict';
	if ( ! window.LGAE || ! window.LGAE.ready ) {
		return;
	}
	window.LGAE.ready( 'team-carousel', function ( el ) {
		if ( window.LGAEP && window.LGAEP.carousels ) {
			window.LGAEP.carousels( el );
		}
	} );
} )();
