/* Progress Tracker: reading progress of the page, the parent container or an element. */
LGAE.ready( 'progress-tracker', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgaep-progress-tracker' );
	if ( ! root ) {
		return;
	}
	var opts = LGAE.data( root, 'lgaep', {} );
	var bar = root.querySelector( '[role="progressbar"]' );
	var pcts = root.querySelectorAll( '.lgaep-progress-tracker__pct' );
	var top = root.querySelector( '.lgaep-progress-tracker__top' );
	var target = null;
	if ( 'parent' === opts.target ) {
		target = el.parentElement ? el.parentElement.closest( '.e-con, .elementor-column, .elementor-section, .elementor-widget-container, article' ) : null;
	} else if ( 'selector' === opts.target && opts.sel ) {
		try {
			target = document.querySelector( opts.sel );
		} catch ( e ) {
			target = null;
		}
	}
	var last = -1;
	var ticking = false;
	function measure() {
		ticking = false;
		var vh = window.innerHeight;
		var p;
		if ( target ) {
			var r = target.getBoundingClientRect();
			p = r.height > vh ? -r.top / ( r.height - vh ) : ( vh - r.top ) / Math.max( 1, r.height );
		} else {
			var max = document.documentElement.scrollHeight - vh;
			p = max > 0 ? ( window.scrollY || window.pageYOffset ) / max : 1;
		}
		p = Math.max( 0, Math.min( 1, p ) );
		var n = Math.round( p * 100 );
		root.style.setProperty( '--lgaep-pt-p', p.toFixed( 4 ) );
		if ( opts.hide ) {
			root.classList.toggle( 'is-waiting', p <= 0.005 );
		}
		if ( n !== last ) {
			last = n;
			if ( bar ) {
				bar.setAttribute( 'aria-valuenow', String( n ) );
			}
			pcts.forEach( function ( s ) {
				s.textContent = n + '%';
			} );
		}
	}
	function queue() {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( measure );
		}
	}
	window.addEventListener( 'scroll', queue, { passive: true } );
	window.addEventListener( 'resize', queue );
	if ( top ) {
		top.addEventListener( 'click', function () {
			var y = 0;
			if ( target ) {
				y = target.getBoundingClientRect().top + ( window.scrollY || window.pageYOffset ) - 20;
			}
			window.scrollTo( { top: Math.max( 0, y ), behavior: LGAE.calm() ? 'auto' : 'smooth' } );
			var f = document.querySelector( 'a[href], button, input, [tabindex]:not([tabindex="-1"])' );
			if ( f && ! target ) {
				f.focus( { preventScroll: true } );
			}
		} );
	}
	measure();
} );
