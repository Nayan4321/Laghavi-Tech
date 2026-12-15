/**
 * Sabdah shared admin script: form switcher and small helpers used on every Sabdah screen.
 */
( function () {
	'use strict';
	document.addEventListener( 'change', function ( e ) {
		var s = e.target;
		if ( s && s.matches && s.matches( '[data-sabdah-switcher]' ) && s.value ) {
			window.location.href = s.value;
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '[data-sabdah-confirm]' ) : null;
		if ( b && ! window.confirm( b.getAttribute( 'data-sabdah-confirm' ) ) ) {
			e.preventDefault();
		}
	} );
} )();
