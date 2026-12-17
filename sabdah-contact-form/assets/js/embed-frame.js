/**
 * Sabdah embed page: tells the parent window how tall the form is, opens links and
 * redirects outside the iframe. Sends only the height (and a redirect address to a
 * parent that asked for it by origin), never form data.
 */
( function () {
	'use strict';
	var body = document.body;
	if ( ! body ) {
		return;
	}
	var id = parseInt( body.getAttribute( 'data-sabdah-embed' ), 10 ) || 0;
	var framed = true;
	try {
		framed = window.self !== window.top;
	} catch ( e ) {
		framed = true;
	}

	// Origin of the page that loaded us with embed-loader.js (it adds &sabdah_parent=).
	var parentOrigin = '';
	try {
		var p = new window.URLSearchParams( window.location.search ).get( 'sabdah_parent' ) || '';
		if ( /^https?:\/\/[^\/?#\s]+$/i.test( p ) ) {
			parentOrigin = p;
		}
	} catch ( e ) {
		parentOrigin = '';
	}

	var main = document.getElementById( 'sabdah-embed-main' ) || body;
	var last = 0;
	var queued = false;

	function height() {
		var r = main.getBoundingClientRect();
		return Math.ceil( Math.max( r.height, main.scrollHeight ) );
	}

	function send() {
		queued = false;
		if ( ! framed ) {
			return;
		}
		var h = height();
		if ( ! h || h === last ) {
			return;
		}
		last = h;
		window.parent.postMessage( { sabdah: 'height', id: id, height: h }, parentOrigin || '*' );
	}

	function schedule() {
		if ( queued ) {
			return;
		}
		queued = true;
		( window.requestAnimationFrame || window.setTimeout )( send );
	}

	if ( framed ) {
		schedule();
		window.addEventListener( 'load', schedule );
		window.addEventListener( 'resize', schedule );
		if ( window.ResizeObserver ) {
			new window.ResizeObserver( schedule ).observe( main );
		} else if ( window.MutationObserver ) {
			new window.MutationObserver( schedule ).observe( main, { childList: true, subtree: true, attributes: true } );
		}
		[ 'sabdah:page', 'sabdah:confirmation', 'transitionend', 'animationend' ].forEach( function ( ev ) {
			document.addEventListener( ev, schedule, true );
		} );
		// Images and fonts that load later.
		document.addEventListener( 'load', schedule, true );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( schedule );
		}
		// A message from the parent ("how tall are you?") after it was hidden or moved.
		window.addEventListener( 'message', function ( e ) {
			if ( e.source === window.parent && e.data && e.data.sabdah === 'ping' ) {
				last = 0;
				schedule();
			}
		} );
	}

	function leave( url ) {
		try {
			window.top.location.href = url;
		} catch ( e ) {
			window.location.href = url;
		}
	}

	// Confirmation redirect: go to the page in the whole window, not inside the iframe.
	document.addEventListener( 'sabdah:redirect', function ( e ) {
		if ( ! framed || ! e.detail || ! e.detail.url ) {
			return;
		}
		var url;
		try {
			url = new window.URL( e.detail.url, window.location.href ).href;
		} catch ( err ) {
			return;
		}
		e.preventDefault();
		if ( parentOrigin ) {
			window.parent.postMessage( { sabdah: 'redirect', id: id, url: url }, parentOrigin );
			return;
		}
		leave( url );
	} );

	// Links in labels and messages (for example the privacy page) open in the whole window.
	document.addEventListener( 'click', function ( e ) {
		if ( ! framed ) {
			return;
		}
		var a = e.target && e.target.closest ? e.target.closest( 'a[href]' ) : null;
		if ( ! a || a.target || a.hasAttribute( 'download' ) ) {
			return;
		}
		var href = a.getAttribute( 'href' ) || '';
		if ( '' === href || '#' === href.charAt( 0 ) || /^(javascript|mailto|tel):/i.test( href ) ) {
			return;
		}
		a.target = '_top';
	} );
}() );
