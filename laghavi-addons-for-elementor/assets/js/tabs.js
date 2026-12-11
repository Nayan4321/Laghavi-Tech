/* Laghavi Addons – Tabs */
LGAE.ready( 'tabs', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-tabs' );
	if ( ! root ) {
		return;
	}
	var tabs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgae-tabs__list > .lgae-tabs__tab' ) );
	var accs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgae-tabs__panels > .lgae-tabs__acc' ) );
	var panels = Array.prototype.slice.call( root.querySelectorAll( ':scope > .lgae-tabs__panels > .lgae-tabs__panel' ) );
	var vertical = root.classList.contains( 'lgae-tabs--vertical' );

	function show( i, focus ) {
		tabs.forEach( function ( t, n ) {
			var on = n === i;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
			if ( accs[ n ] ) {
				accs[ n ].setAttribute( 'aria-expanded', on ? 'true' : 'false' );
			}
			if ( panels[ n ] ) {
				panels[ n ].hidden = ! on;
			}
		} );
		if ( focus && tabs[ i ] ) {
			tabs[ i ].focus();
		}
	}

	tabs.forEach( function ( t, i ) {
		t.addEventListener( 'click', function () {
			show( i );
		} );
		t.addEventListener( 'keydown', function ( e ) {
			var next = null;
			var last = tabs.length - 1;
			var fwd = vertical ? 'ArrowDown' : 'ArrowRight';
			var back = vertical ? 'ArrowUp' : 'ArrowLeft';
			if ( e.key === fwd ) {
				next = i === last ? 0 : i + 1;
			} else if ( e.key === back ) {
				next = i === 0 ? last : i - 1;
			} else if ( e.key === 'Home' ) {
				next = 0;
			} else if ( e.key === 'End' ) {
				next = last;
			}
			if ( null !== next ) {
				e.preventDefault();
				show( next, true );
			}
		} );
	} );

	/* Accordion view: a title opens its content, or closes it when it is already open. */
	accs.forEach( function ( a, i ) {
		a.addEventListener( 'click', function () {
			if ( 'true' === a.getAttribute( 'aria-expanded' ) ) {
				a.setAttribute( 'aria-expanded', 'false' );
				panels[ i ].hidden = true;
				return;
			}
			show( i );
			if ( a.getBoundingClientRect().top < 0 ) {
				a.scrollIntoView( { block: 'start', behavior: LGAE.calm() ? 'auto' : 'smooth' } );
			}
		} );
	} );

	/* Open a tab from the page address, e.g. #pricing. */
	function fromHash() {
		var h = decodeURIComponent( ( window.location.hash || '' ).slice( 1 ) );
		if ( ! h ) {
			return;
		}
		tabs.forEach( function ( t, i ) {
			if ( t.getAttribute( 'data-slug' ) === h ) {
				show( i );
				root.scrollIntoView( { block: 'start' } );
			}
		} );
	}
	if ( '1' === root.getAttribute( 'data-hash' ) ) {
		fromHash();
		window.addEventListener( 'hashchange', fromHash );
	}
} );
