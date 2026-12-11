/* Taxonomy Filter: tells a Loop Grid on the page to show only one term, without a reload. */
LGAE.ready( 'taxonomy-filter', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-taxonomy-filter' );
	if ( ! root ) {
		return;
	}
	var tax = root.getAttribute( 'data-tax' );
	var target = root.getAttribute( 'data-target' ) || '';

	function apply( term ) {
		var grid = window.LGAEP && window.LGAEP.findLoopGrid ? window.LGAEP.findLoopGrid( target ) : null;
		if ( grid && typeof grid.lgaepFilter === 'function' ) {
			grid.lgaepFilter( tax, term );
		}
	}

	var select = root.querySelector( '.lgaep-taxonomy-filter__select' );
	if ( select ) {
		select.addEventListener( 'change', function () {
			apply( parseInt( select.value, 10 ) || 0 );
		} );
		if ( '0' !== select.value && select.options.length && select.options[ 0 ].value !== '0' ) {
			window.addEventListener( 'load', function () {
				apply( parseInt( select.value, 10 ) || 0 );
			} );
		}
		return;
	}
	var buttons = root.querySelectorAll( '.lgaep-taxonomy-filter__btn' );
	root.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.lgaep-taxonomy-filter__btn' );
		if ( ! b || 'true' === b.getAttribute( 'aria-pressed' ) ) {
			return;
		}
		buttons.forEach( function ( x ) {
			x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
		} );
		apply( parseInt( b.getAttribute( 'data-term' ), 10 ) || 0 );
	} );
	/* Without an "All" button the first term is chosen from the start. */
	if ( buttons.length && '0' !== buttons[ 0 ].getAttribute( 'data-term' ) ) {
		window.addEventListener( 'load', function () {
			apply( parseInt( buttons[ 0 ].getAttribute( 'data-term' ), 10 ) || 0 );
		} );
	}
} );
