/**
 * Transara Pro: real visitor speed (Core Web Vitals from real visits).
 *
 * Measures how fast pages are for real visitors and sends the numbers once, when the visitor leaves
 * or hides the page. No cookies, no IDs, no personal data: only the page path (without the query
 * string), phone or computer, the connection type and the timings.
 */
( function () {
	'use strict';

	var cfg = window.trpRum;
	if ( ! cfg || ! cfg.url || ! window.PerformanceObserver || ! navigator.sendBeacon || navigator.webdriver ) {
		return;
	}
	if ( Math.random() * 100 >= ( cfg.sample > 0 ? cfg.sample : 100 ) ) {
		return;
	}

	var m = {};
	var sent = false;
	var hiddenAtStart = 'hidden' === document.visibilityState;
	var types = PerformanceObserver.supportedEntryTypes || [];

	function observe( type, cb, opts ) {
		if ( types.indexOf( type ) < 0 ) {
			return;
		}
		try {
			var o = opts || {};
			o.type = type;
			o.buffered = true;
			new PerformanceObserver( function ( list ) {
				list.getEntries().forEach( cb );
			} ).observe( o );
		} catch ( e ) {}
	}

	// First and largest paint (not meaningful when the page was opened in a background tab).
	observe( 'paint', function ( e ) {
		if ( 'first-contentful-paint' === e.name && ! hiddenAtStart ) {
			m.fcp = e.startTime;
		}
	} );
	observe( 'largest-contentful-paint', function ( e ) {
		if ( ! hiddenAtStart ) {
			m.lcp = e.startTime;
		}
	} );

	// Layout shift: the worst "session window" (shifts less than 1 s apart, at most 5 s long).
	var cls = 0, win = 0, first = 0, last = 0;
	observe( 'layout-shift', function ( e ) {
		if ( e.hadRecentInput ) {
			return;
		}
		if ( win && e.startTime - last < 1000 && e.startTime - first < 5000 ) {
			win += e.value;
		} else {
			win = e.value;
			first = e.startTime;
		}
		last = e.startTime;
		if ( win > cls ) {
			cls = win;
		}
	} );

	// Interaction to Next Paint (close approximation): the slowest interaction, ignoring one
	// outlier for every 50 interactions.
	var inter = {};
	var count = 0;
	function onEvent( e ) {
		var id = e.interactionId;
		if ( ! id ) {
			return;
		}
		if ( ! ( id in inter ) ) {
			inter[ id ] = 0;
			count++;
		}
		if ( e.duration > inter[ id ] ) {
			inter[ id ] = e.duration;
		}
	}
	observe( 'event', onEvent, { durationThreshold: 16 } );
	observe( 'first-input', onEvent );

	function inp() {
		var d = Object.keys( inter ).map( function ( k ) {
			return inter[ k ];
		} ).sort( function ( a, b ) {
			return b - a;
		} );
		return d.length ? d[ Math.min( d.length - 1, Math.floor( count / 50 ) ) ] : null;
	}

	function device() {
		var w = screen.width || window.innerWidth;
		var coarse = window.matchMedia && window.matchMedia( '(pointer:coarse)' ).matches;
		return w < 768 || ( coarse && Math.min( screen.width, screen.height ) < 768 ) ? 'mobile' : 'desktop';
	}

	function ms( v, act ) {
		return 'number' === typeof v && v >= 0 ? Math.round( Math.max( 0, v - ( act || 0 ) ) ) : null;
	}

	function send() {
		if ( sent ) {
			return;
		}
		sent = true;
		var nav = performance.getEntriesByType ? performance.getEntriesByType( 'navigation' )[ 0 ] : null;
		var act = nav && nav.activationStart ? nav.activationStart : 0;
		var data = {
			p: location.pathname.slice( 0, 190 ),
			d: device(),
			c: navigator.connection && navigator.connection.effectiveType ? String( navigator.connection.effectiveType ).slice( 0, 8 ) : '',
			lcp: ms( m.lcp, act ),
			fcp: ms( m.fcp, act ),
			cls: types.indexOf( 'layout-shift' ) >= 0 ? Math.round( cls * 10000 ) / 10000 : null,
			inp: ms( inp() ),
			ttfb: nav ? ms( nav.responseStart, act ) : null,
			load: nav && nav.loadEventEnd > 0 ? ms( nav.loadEventEnd, act ) : null
		};
		if ( null === data.lcp && null === data.fcp && null === data.ttfb && null === data.inp && null === data.cls ) {
			return;
		}
		try {
			navigator.sendBeacon( cfg.url, new Blob( [ JSON.stringify( data ) ], { type: 'text/plain' } ) );
		} catch ( e ) {}
	}

	document.addEventListener( 'visibilitychange', function () {
		if ( 'hidden' === document.visibilityState ) {
			send();
		}
	} );
	window.addEventListener( 'pagehide', send );
}() );
