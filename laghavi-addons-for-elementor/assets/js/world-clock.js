/* Laghavi Addons – World Clock: keeps each clock up to date with the Intl API. */
( function () {
	'use strict';

	LGAE.ready( 'world-clock', function ( el ) {
		var root = el.querySelector( '.lgae-world-clock' );
		if ( ! root || ! window.Intl ) {
			return;
		}
		var o = LGAE.data( root, 'lgae', {} );
		var lang = document.documentElement.lang || undefined;
		var clocks = Array.prototype.map.call( root.querySelectorAll( '.lgae-world-clock__item' ), function ( it ) {
			var zone = it.getAttribute( 'data-zone' ) || undefined;
			var mk = function ( opts ) {
				try {
					return new Intl.DateTimeFormat( lang, Object.assign( { timeZone: zone }, opts ) );
				} catch ( e ) {
					return new Intl.DateTimeFormat( lang, opts );
				}
			};
			var timeOpts = { hour: 'numeric', minute: '2-digit', hour12: !! o.h12 };
			if ( o.seconds ) {
				timeOpts.second = '2-digit';
			}
			var dateOpts = 'long' === o.date ? { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' } : { weekday: 'short', day: 'numeric', month: 'short' };
			return {
				el: it,
				time: it.querySelector( '.lgae-world-clock__time time' ),
				date: it.querySelector( '.lgae-world-clock__date' ),
				offset: it.querySelector( '.lgae-world-clock__offset' ),
				dn: it.querySelector( '.lgae-world-clock__dn' ),
				h: it.querySelector( '.lgae-world-clock__hand--h' ),
				m: it.querySelector( '.lgae-world-clock__hand--m' ),
				s: it.querySelector( '.lgae-world-clock__hand--s' ),
				fTime: mk( timeOpts ),
				fDate: mk( dateOpts ),
				fParts: mk( { hour: 'numeric', minute: 'numeric', second: 'numeric', hourCycle: 'h23', timeZoneName: 'shortOffset' } ),
				lastS: -1,
			};
		} );

		function tick() {
			if ( ! root.isConnected ) {
				return;
			}
			var now = new Date();
			clocks.forEach( function ( c ) {
				var p = {};
				c.fParts.formatToParts( now ).forEach( function ( x ) {
					p[ x.type ] = x.value;
				} );
				var h = parseInt( p.hour, 10 ) % 24;
				var m = parseInt( p.minute, 10 );
				var s = parseInt( p.second, 10 );
				if ( c.h ) {
					c.h.style.transform = 'rotate(' + ( ( h % 12 ) * 30 + m * 0.5 ) + 'deg)';
					c.m.style.transform = 'rotate(' + ( m * 6 + s * 0.1 ) + 'deg)';
					if ( c.s ) {
						c.s.style.transform = 'rotate(' + s * 6 + 'deg)';
					}
				}
				if ( c.time ) {
					c.time.textContent = c.fTime.format( now );
				}
				if ( c.date ) {
					c.date.textContent = c.fDate.format( now );
				}
				if ( c.offset && p.timeZoneName ) {
					c.offset.textContent = p.timeZoneName.replace( 'GMT', 'UTC' );
				}
				if ( c.dn ) {
					c.dn.classList.toggle( 'is-day', h >= 6 && h < 18 );
				}
			} );
			var wait = o.seconds || root.querySelector( '.lgae-world-clock__hand--s' ) ? 1000 - ( now.getTime() % 1000 ) : 60000 - ( now.getTime() % 60000 );
			window.setTimeout( tick, wait + 5 );
		}
		tick();
	} );
} )();
