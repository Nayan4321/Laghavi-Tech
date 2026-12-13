/* Transara: start delayed scripts when the visitor interacts (or after the optional timeout). */
( function () {
	var events = [ 'mousemove', 'mousedown', 'keydown', 'touchstart', 'touchmove', 'wheel', 'scroll' ];
	var started = false;
	var timeout = window.transaraDelay && parseInt( window.transaraDelay.timeout, 10 ) > 0 ? parseInt( window.transaraDelay.timeout, 10 ) * 1000 : 0;
	var docAdd = document.addEventListener;
	var winAdd = window.addEventListener;
	var docWrite = document.write;
	var docWriteln = document.writeln;
	// Listeners the delayed scripts add for events that have already happened: [ target, listener ].
	var missed = [];
	var pending = 0;
	var sequenceDone = false;
	var current = null;
	var oldOnload;
	var jqLoad = 0;

	function jqLoadHandlers() {
		var data = window.jQuery && window.jQuery._data ? window.jQuery._data( window, 'events' ) : null;
		return data && data.load ? data.load : [];
	}

	// While the delayed scripts run, DOMContentLoaded (and load, once the page has loaded) listeners they
	// add are kept aside and called once they have all run; scripts that were not delayed are not affected.
	function catcher( target, original ) {
		return function ( type, listener ) {
			if ( listener && ( 'DOMContentLoaded' === type || ( 'load' === type && target === window && 'complete' === document.readyState ) ) ) {
				missed.push( [ target, type, listener ] );
				return;
			}
			return original.apply( this, arguments );
		};
	}

	// document.write() after the page has loaded would replace the whole page: insert the markup after the
	// script that writes it instead.
	function write() {
		var html = [].join.call( arguments, '' );
		var at = document.currentScript || current;
		var parent = at && at.parentNode ? at.parentNode : document.body;
		var range = document.createRange();
		range.selectNodeContents( parent );
		var frag = range.createContextualFragment( html );
		if ( at && at.parentNode ) {
			at.parentNode.insertBefore( frag, at.nextSibling );
		} else {
			document.body.appendChild( frag );
		}
	}

	function setUp() {
		document.addEventListener = catcher( document, docAdd );
		window.addEventListener = catcher( window, winAdd );
		document.write = write;
		document.writeln = function () {
			write( [].join.call( arguments, '' ) + '\n' );
		};
		oldOnload = window.onload;
		jqLoad = jqLoadHandlers().length;
	}

	function finish() {
		if ( ! sequenceDone || pending > 0 ) {
			return;
		}
		document.addEventListener = docAdd;
		window.addEventListener = winAdd;
		document.write = docWrite;
		document.writeln = docWriteln;
		var complete = 'complete' === document.readyState;
		missed.forEach( function ( m ) {
			var ev = new Event( m[ 1 ] );
			try {
				if ( 'function' === typeof m[ 2 ] ) {
					m[ 2 ].call( m[ 0 ], ev );
				} else if ( m[ 2 ] && 'function' === typeof m[ 2 ].handleEvent ) {
					m[ 2 ].handleEvent( ev );
				}
			} catch ( e ) {
				setTimeout( function () {
					throw e;
				} );
			}
		} );
		missed = [];
		if ( complete && 'function' === typeof window.onload && window.onload !== oldOnload ) {
			window.onload.call( window, new Event( 'load' ) );
		}
		// jQuery( window ).on( 'load' ) handlers added by the delayed scripts, when jQuery was already
		// listening for load before they ran (so no new listener reached the browser).
		if ( complete && jqLoad > 0 ) {
			jqLoadHandlers().slice( jqLoad ).forEach( function ( h ) {
				h.handler.call( window, window.jQuery.Event( 'load' ) );
			} );
		}
	}

	function run( list, i ) {
		if ( i >= list.length ) {
			sequenceDone = true;
			finish();
			return;
		}
		var old = list[ i ];
		var s = document.createElement( 'script' );
		var next = function () {
			run( list, i + 1 );
		};
		for ( var a = 0; a < old.attributes.length; a++ ) {
			var at = old.attributes[ a ];
			if ( 'type' === at.name || 'data-transara-src' === at.name || 'data-transara-type' === at.name ) {
				continue;
			}
			s.setAttribute( at.name, at.value );
		}
		if ( old.getAttribute( 'data-transara-type' ) ) {
			s.type = old.getAttribute( 'data-transara-type' );
		}
		current = s;
		var src = old.getAttribute( 'data-transara-src' );
		if ( src ) {
			s.src = src;
			// Keep the order of scripts unless a script is async.
			if ( ! s.hasAttribute( 'async' ) ) {
				s.async = false;
				s.onload = next;
				s.onerror = next;
				old.parentNode.replaceChild( s, old );
				return;
			}
			pending++;
			s.onload = s.onerror = function () {
				pending--;
				finish();
			};
			old.parentNode.replaceChild( s, old );
			next();
			return;
		}
		s.text = old.text;
		old.parentNode.replaceChild( s, old );
		next();
	}

	function go() {
		setUp();
		run( [].slice.call( document.querySelectorAll( 'script[type="transara/delay"]' ) ), 0 );
	}

	function start() {
		if ( started ) {
			return;
		}
		started = true;
		events.forEach( function ( e ) {
			window.removeEventListener( e, start, { passive: true } );
		} );
		// Scripts printed after this one are only in the page once it has been read.
		if ( 'loading' === document.readyState ) {
			docAdd.call( document, 'DOMContentLoaded', go );
		} else {
			go();
		}
	}

	events.forEach( function ( e ) {
		window.addEventListener( e, start, { passive: true } );
	} );
	if ( timeout ) {
		setTimeout( start, timeout );
	}
} )();
