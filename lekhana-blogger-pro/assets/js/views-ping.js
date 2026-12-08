/* Lekhana Blogger Pro – counts one view per article per browser per day. No cookies. */
( function () {
	'use strict';
	var c = window.lkbpViews;
	if ( ! c || ! c.id ) {
		return;
	}
	var key = 'lkbp_v_' + c.id, today = new Date().toISOString().slice( 0, 10 );
	try {
		if ( window.localStorage.getItem( key ) === today ) {
			return;
		}
	} catch ( e ) {}
	var sent = false;
	var send = function () {
		if ( sent ) {
			return;
		}
		sent = true;
		try {
			window.localStorage.setItem( key, today );
		} catch ( e ) {}
		var body = new URLSearchParams( { id: String( c.id ) } );
		if ( navigator.sendBeacon && navigator.sendBeacon( c.url, body ) ) {
			return;
		}
		fetch( c.url, { method: 'POST', body: body, credentials: 'omit', keepalive: true } ).catch( function () {} );
	};
	// Count only real readers: wait until the page has been visible for a moment.
	var timer = null;
	var arm = function () {
		if ( 'visible' === document.visibilityState && ! timer && ! sent ) {
			timer = setTimeout( send, 1500 );
		} else if ( 'visible' !== document.visibilityState && timer ) {
			clearTimeout( timer );
			timer = null;
		}
	};
	document.addEventListener( 'visibilitychange', arm );
	arm();
}() );
