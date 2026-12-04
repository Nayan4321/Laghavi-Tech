/**
 * Transara Pro: country picker on the Firewall screen (search, count, own-country warning).
 */
( function () {
	'use strict';
	var grid = document.getElementById( 'trp-geo-grid' );
	if ( ! grid ) {
		return;
	}
	var search = document.getElementById( 'trp-geo-search' );
	var count = document.getElementById( 'trp-geo-count' );
	var none = document.getElementById( 'trp-geo-none' );
	var warn = document.getElementById( 'trp-geo-warn' );
	var mode = document.getElementById( 'trp-geo-mode' );
	var mine = grid.getAttribute( 'data-mine' ) || '';
	var boxes = grid.querySelectorAll( 'input[type=checkbox]' );

	function update() {
		var ticked = 0;
		var mineTicked = false;
		boxes.forEach( function ( box ) {
			if ( box.checked ) {
				ticked++;
				if ( box.value === mine ) {
					mineTicked = true;
				}
			}
		} );
		count.textContent = ticked ? ticked + ' ✓' : '';
		var blocked = ticked > 0 && mine !== '' && ( 'allow' === mode.value ? ! mineTicked : mineTicked );
		warn.hidden = ! blocked;
	}

	search.addEventListener( 'input', function () {
		var q = search.value.trim().toLowerCase();
		grid.querySelectorAll( 'label' ).forEach( function ( label ) {
			label.hidden = q !== '' && label.getAttribute( 'data-name' ).indexOf( q ) === -1;
		} );
	} );
	search.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
		}
	} );
	none.addEventListener( 'click', function () {
		boxes.forEach( function ( box ) {
			box.checked = false;
		} );
		update();
	} );
	grid.addEventListener( 'change', update );
	mode.addEventListener( 'change', update );
	update();
}() );
