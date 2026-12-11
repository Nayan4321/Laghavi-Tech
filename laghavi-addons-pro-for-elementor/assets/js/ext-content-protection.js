/* Laghavi Addons Pro – Content Protection. Discourages copying; form fields keep working. No libraries. */
( function () {
	'use strict';
	var cfg = window.LGAEP_PROTECT || { block: [] };
	var on = {};
	( cfg.block || [] ).forEach( function ( b ) {
		on[ b ] = true;
	} );
	var note;
	var timer;
	function field( t ) {
		return !! ( t && t.closest && t.closest( 'input, textarea, select, [contenteditable="true"]' ) );
	}
	function tell() {
		if ( ! cfg.message ) {
			return;
		}
		if ( ! note ) {
			note = document.createElement( 'div' );
			note.className = 'lgaep-protect-note';
			note.setAttribute( 'role', 'status' );
			note.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( note );
		}
		note.textContent = cfg.message;
		note.classList.add( 'is-shown' );
		clearTimeout( timer );
		timer = setTimeout( function () {
			note.classList.remove( 'is-shown' );
		}, 2200 );
	}
	if ( on.rightclick ) {
		document.addEventListener( 'contextmenu', function ( e ) {
			if ( ! field( e.target ) ) {
				e.preventDefault();
				tell();
			}
		} );
	}
	if ( on.copy ) {
		[ 'copy', 'cut' ].forEach( function ( type ) {
			document.addEventListener( type, function ( e ) {
				if ( ! field( e.target ) ) {
					e.preventDefault();
					tell();
				}
			} );
		} );
	}
	if ( on.select ) {
		document.addEventListener( 'selectstart', function ( e ) {
			if ( ! field( e.target ) ) {
				e.preventDefault();
			}
		} );
	}
	if ( on.drag ) {
		document.addEventListener( 'dragstart', function ( e ) {
			if ( e.target && e.target.tagName === 'IMG' ) {
				e.preventDefault();
			}
		} );
	}
	if ( on.keys ) {
		document.addEventListener( 'keydown', function ( e ) {
			var k = ( e.key || '' ).toLowerCase();
			var mod = e.ctrlKey || e.metaKey;
			if ( ( mod && [ 's', 'u', 'p' ].indexOf( k ) !== -1 ) || ( mod && e.shiftKey && [ 'i', 'j', 'c' ].indexOf( k ) !== -1 ) || k === 'f12' ) {
				if ( ! field( e.target ) || k !== 'c' ) {
					e.preventDefault();
					tell();
				}
			}
		} );
	}
} )();
