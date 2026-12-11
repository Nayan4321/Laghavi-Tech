/* Laghavi Addons – Image Accordion (click mode; hover mode works with CSS alone) */
LGAE.ready( 'image-accordion', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-image-accordion' );
	if ( ! root || 'click' !== root.getAttribute( 'data-trigger' ) ) {
		return;
	}
	var items = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgae-image-accordion__item' ) );
	function open( it ) {
		items.forEach( function ( o ) {
			o.classList.toggle( 'is-active', o === it );
		} );
		root.classList.add( 'has-active' );
	}
	items.forEach( function ( it ) {
		it.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) && it.classList.contains( 'is-active' ) ) {
				return;
			}
			if ( ! it.classList.contains( 'is-active' ) ) {
				e.preventDefault();
				open( it );
			}
		} );
		it.addEventListener( 'keydown', function ( e ) {
			if ( e.target === it && ( 'Enter' === e.key || ' ' === e.key ) ) {
				e.preventDefault();
				open( it );
			}
		} );
	} );
} );
