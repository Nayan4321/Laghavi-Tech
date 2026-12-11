/* Laghavi Addons – Countdown */
LGAE.ready( 'countdown', function ( el ) {
	'use strict';
	var root = el.querySelector( '.lgae-countdown' );
	if ( ! root ) {
		return;
	}
	var o = LGAE.data( root, 'lgae-countdown', {} );
	var sizes = { days: 86400, hours: 3600, minutes: 60, seconds: 1 };
	var max = { days: 30, hours: 24, minutes: 60, seconds: 60 };
	var units = {};
	Array.prototype.forEach.call( root.querySelectorAll( '.lgae-countdown__unit' ), function ( u ) {
		units[ u.getAttribute( 'data-unit' ) ] = {
			num: u.querySelector( '.lgae-countdown__num' ),
			bar: u.querySelector( '.lgae-countdown__bar' ),
		};
	} );
	var end = o.end || 0;
	var key = 'lgae-countdown-' + o.id;

	if ( 'evergreen' === o.mode ) {
		var start = 0;
		try {
			start = parseInt( window.localStorage.getItem( key ) || '0', 10 );
		} catch ( e ) {
			start = 0;
		}
		if ( ! start || ( o.restart && Date.now() > start + o.length ) ) {
			start = Date.now();
			try {
				window.localStorage.setItem( key, String( start ) );
			} catch ( e ) {}
		}
		end = start + o.length;
	}

	var timer = null;
	function finish() {
		window.clearInterval( timer );
		if ( 'evergreen' === o.mode && o.restart ) {
			return;
		}
		if ( 'hide' === o.expire ) {
			root.hidden = true;
		} else if ( 'message' === o.expire ) {
			var msg = root.querySelector( '.lgae-countdown__message' );
			var list = root.querySelector( '.lgae-countdown__units' );
			if ( msg ) {
				msg.hidden = false;
				if ( list ) {
					list.hidden = true;
				}
			}
		} else if ( 'redirect' === o.expire && o.url ) {
			window.location.href = o.url;
		}
	}

	function tick() {
		var left = Math.max( 0, Math.floor( ( end - Date.now() ) / 1000 ) );
		if ( 'evergreen' === o.mode && o.restart && left <= 0 ) {
			var now = Date.now();
			try {
				window.localStorage.setItem( key, String( now ) );
			} catch ( e ) {}
			end = now + o.length;
			left = Math.floor( o.length / 1000 );
		}
		var rest = left;
		var top = true;
		[ 'days', 'hours', 'minutes', 'seconds' ].forEach( function ( k ) {
			if ( ! units[ k ] ) {
				return;
			}
			var v = Math.floor( rest / sizes[ k ] );
			rest = rest % sizes[ k ];
			if ( units[ k ].num ) {
				units[ k ].num.textContent = v < 10 ? '0' + v : String( v );
			}
			if ( units[ k ].bar ) {
				var m = top ? Math.max( v, max[ k ] ) : max[ k ];
				units[ k ].bar.style.setProperty( '--lgae-cd-off', String( 100 - Math.min( 100, ( v / m ) * 100 ) ) );
			}
			top = false;
		} );
		if ( left <= 0 ) {
			finish();
		}
	}
	tick();
	if ( end > Date.now() || ( 'evergreen' === o.mode && o.restart ) ) {
		timer = window.setInterval( tick, 1000 );
	}
} );
