/* Event Calendar: month and list views, previous / next month, "Today" and an event pop-up. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	function pad( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}
	function ymd( d ) {
		return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() );
	}
	function parse( s ) {
		var m = /^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?/.exec( s || '' );
		return m ? new Date( +m[ 1 ], +m[ 2 ] - 1, +m[ 3 ], +( m[ 4 ] || 0 ), +( m[ 5 ] || 0 ) ) : null;
	}
	function fmt( s, v ) {
		return String( s ).replace( '%s', v );
	}

	LGAE.ready( 'event-calendar', function ( el ) {
		var root = el.querySelector( '.lgae-event-calendar' );
		if ( ! root ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var t = cfg.i18n || {};
		var view = root.querySelector( '.lgae-event-calendar__view' );
		var title = root.querySelector( '.lgae-event-calendar__title' );
		var dialog = root.querySelector( '.lgae-event-calendar__dialog' );
		var events = ( cfg.events || [] ).map( function ( e ) {
			e.s = parse( e.start );
			e.e = parse( e.end ) || e.s;
			e.sd = e.start.slice( 0, 10 );
			e.ed = e.end.slice( 0, 10 );
			return e;
		} );
		var mm = /^(\d{4})-(\d{2})$/.exec( cfg.month || '' );
		var cur = mm ? new Date( +mm[ 1 ], +mm[ 2 ] - 1, 1 ) : new Date();
		cur.setDate( 1 );
		var mode = cfg.view;
		if ( cfg.phoneList && window.matchMedia && window.matchMedia( '(max-width: 600px)' ).matches ) {
			mode = 'list';
		}
		var locale = cfg.locale || undefined;
		var timeFmt;
		var dayFmt;
		try {
			timeFmt = new Intl.DateTimeFormat( locale, { hour: 'numeric', minute: '2-digit' } );
			dayFmt = new Intl.DateTimeFormat( locale, { weekday: 'long', day: 'numeric', month: 'long' } );
		} catch ( err ) {
			timeFmt = new Intl.DateTimeFormat( undefined, { hour: 'numeric', minute: '2-digit' } );
			dayFmt = new Intl.DateTimeFormat( undefined, { weekday: 'long', day: 'numeric', month: 'long' } );
		}

		function onDay( key ) {
			return events.filter( function ( e ) {
				return e.sd <= key && e.ed >= key;
			} );
		}
		function when( e ) {
			var same = e.sd === e.ed;
			if ( e.allDay ) {
				return same ? dayFmt.format( e.s ) + ' · ' + t.allDay : dayFmt.format( e.s ) + ' – ' + dayFmt.format( e.e );
			}
			if ( same ) {
				return dayFmt.format( e.s ) + ' · ' + timeFmt.format( e.s ) + ( e.end !== e.start ? ' – ' + timeFmt.format( e.e ) : '' );
			}
			return dayFmt.format( e.s ) + ' ' + timeFmt.format( e.s ) + ' – ' + dayFmt.format( e.e ) + ' ' + timeFmt.format( e.e );
		}
		function node( tag, cls, text ) {
			var n = document.createElement( tag );
			if ( cls ) {
				n.className = cls;
			}
			if ( null !== text && undefined !== text ) {
				n.textContent = text;
			}
			return n;
		}
		function eventButton( e, cls ) {
			var b = node( 'button', cls, null );
			b.type = 'button';
			b.style.setProperty( '--lgae-ev', e.color );
			b.setAttribute( 'data-event', e.id );
			if ( ! e.allDay && 'lgae-event-calendar__event' === cls ) {
				b.appendChild( node( 'span', 'lgae-event-calendar__time', timeFmt.format( e.s ) ) );
			}
			b.appendChild( node( 'span', 'lgae-event-calendar__name', e.title ) );
			return b;
		}

		/* Pop-up */
		var lastFocus = null;
		function openDialog( heading, bodyNodes ) {
			if ( ! dialog ) {
				return;
			}
			if ( ! dialog.contains( document.activeElement ) ) {
				lastFocus = document.activeElement;
			}
			dialog.querySelector( '.lgae-event-calendar__pop-title' ).textContent = heading;
			var body = dialog.querySelector( '.lgae-event-calendar__pop-body' );
			body.textContent = '';
			bodyNodes.forEach( function ( n ) {
				body.appendChild( n );
			} );
			if ( typeof dialog.showModal === 'function' ) {
				dialog.showModal();
			} else {
				dialog.setAttribute( 'open', '' );
			}
			dialog.querySelector( '.lgae-event-calendar__close' ).focus();
		}
		function closeDialog() {
			if ( typeof dialog.close === 'function' ) {
				dialog.close();
			} else {
				dialog.removeAttribute( 'open' );
			}
		}
		if ( dialog ) {
			dialog.addEventListener( 'close', function () {
				if ( lastFocus && lastFocus.focus ) {
					lastFocus.focus();
				}
			} );
			dialog.addEventListener( 'click', function ( e ) {
				if ( e.target === dialog || e.target.closest( '.lgae-event-calendar__close' ) ) {
					closeDialog();
				}
			} );
		}
		function details( e ) {
			var out = [];
			var meta = node( 'p', 'lgae-event-calendar__when', when( e ) );
			meta.style.setProperty( '--lgae-ev', e.color );
			out.push( meta );
			if ( e.place ) {
				out.push( node( 'p', 'lgae-event-calendar__place', e.place ) );
			}
			if ( e.text ) {
				out.push( node( 'p', 'lgae-event-calendar__text', e.text ) );
			}
			if ( e.url && /^(https?:|mailto:|tel:|\/|#)/i.test( e.url ) ) {
				var a = node( 'a', 'lgae-event-calendar__link', t.link || e.url );
				a.href = e.url;
				if ( e.ext ) {
					a.target = '_blank';
					a.rel = 'noopener';
				}
				out.push( a );
			}
			return out;
		}
		function showEvent( id ) {
			var e = events.filter( function ( x ) {
				return x.id === id;
			} )[ 0 ];
			if ( e ) {
				openDialog( e.title, details( e ) );
			}
		}
		function showDay( key ) {
			var list = node( 'div', 'lgae-event-calendar__day-list', null );
			onDay( key ).forEach( function ( e ) {
				list.appendChild( eventButton( e, 'lgae-event-calendar__event' ) );
			} );
			openDialog( fmt( t.eventsOn, dayFmt.format( parse( key ) ) ), [ list ] );
		}

		/* Views */
		function month() {
			var y = cur.getFullYear();
			var m = cur.getMonth();
			var first = new Date( y, m, 1 );
			var offset = ( first.getDay() - ( cfg.weekStart || 0 ) + 7 ) % 7;
			var start = new Date( y, m, 1 - offset );
			var table = node( 'table', 'lgae-event-calendar__grid', null );
			var thead = node( 'thead', '', null );
			var hr = node( 'tr', '', null );
			for ( var d = 0; d < 7; d++ ) {
				var th = node( 'th', '', cfg.days[ ( d + ( cfg.weekStart || 0 ) ) % 7 ] );
				th.scope = 'col';
				hr.appendChild( th );
			}
			thead.appendChild( hr );
			table.appendChild( thead );
			var tb = node( 'tbody', '', null );
			var day = new Date( start );
			var weeks = Math.ceil( ( offset + new Date( y, m + 1, 0 ).getDate() ) / 7 );
			for ( var w = 0; w < weeks; w++ ) {
				var tr = node( 'tr', '', null );
				for ( var k = 0; k < 7; k++ ) {
					var key = ymd( day );
					var td = node( 'td', '', null );
					if ( day.getMonth() !== m ) {
						td.className = 'is-other';
					}
					if ( key === cfg.today ) {
						td.classList.add( 'is-today' );
						td.setAttribute( 'aria-current', 'date' );
					}
					var num = node( 'span', 'lgae-event-calendar__num', String( day.getDate() ) );
					td.appendChild( num );
					var evs = onDay( key );
					var max = cfg.perDay || 3;
					evs.slice( 0, max ).forEach( function ( e ) {
						td.appendChild( eventButton( e, 'lgae-event-calendar__event' ) );
					} );
					if ( evs.length > max ) {
						var more = node( 'button', 'lgae-event-calendar__more', fmt( t.more, evs.length - max ) );
						more.type = 'button';
						more.setAttribute( 'data-day', key );
						td.appendChild( more );
					}
					tr.appendChild( td );
					day.setDate( day.getDate() + 1 );
				}
				tb.appendChild( tr );
			}
			table.appendChild( tb );
			return table;
		}

		function list() {
			var y = cur.getFullYear();
			var m = cur.getMonth();
			var from = ymd( new Date( y, m, 1 ) );
			var to = ymd( new Date( y, m + 1, 0 ) );
			var items = events.filter( function ( e ) {
				return e.sd <= to && e.ed >= from;
			} );
			if ( ! items.length ) {
				return node( 'p', 'lgae-event-calendar__none', t.none );
			}
			var ul = node( 'ul', 'lgae-event-calendar__list', null );
			items.forEach( function ( e ) {
				var li = node( 'li', 'lgae-event-calendar__row', null );
				li.style.setProperty( '--lgae-ev', e.color );
				var date = node( 'div', 'lgae-event-calendar__date', null );
				date.appendChild( node( 'span', 'lgae-event-calendar__date-d', String( e.s.getDate() ) ) );
				date.appendChild( node( 'span', 'lgae-event-calendar__date-m', cfg.months[ e.s.getMonth() ].slice( 0, 3 ) ) );
				li.appendChild( date );
				var body = node( 'div', 'lgae-event-calendar__row-body', null );
				var b = eventButton( e, 'lgae-event-calendar__item-title' );
				body.appendChild( b );
				body.appendChild( node( 'p', 'lgae-event-calendar__row-when', when( e ) + ( e.place ? ' · ' + e.place : '' ) ) );
				li.appendChild( body );
				ul.appendChild( li );
			} );
			return ul;
		}

		function draw() {
			title.textContent = cfg.months[ cur.getMonth() ] + ' ' + cur.getFullYear();
			view.textContent = '';
			view.appendChild( 'list' === mode ? list() : month() );
			root.classList.toggle( 'is-list', 'list' === mode );
			root.querySelectorAll( '[data-view]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', b.getAttribute( 'data-view' ) === mode ? 'true' : 'false' );
			} );
		}

		root.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( ! b || ! root.contains( b ) ) {
				return;
			}
			if ( b.hasAttribute( 'data-go' ) ) {
				var go = b.getAttribute( 'data-go' );
				if ( 'today' === go ) {
					var td = parse( cfg.today ) || new Date();
					cur = new Date( td.getFullYear(), td.getMonth(), 1 );
				} else {
					cur = new Date( cur.getFullYear(), cur.getMonth() + parseInt( go, 10 ), 1 );
				}
				draw();
			} else if ( b.hasAttribute( 'data-view' ) ) {
				mode = b.getAttribute( 'data-view' );
				draw();
			} else if ( b.hasAttribute( 'data-event' ) ) {
				if ( dialog && dialog.open ) {
					closeDialog();
				}
				showEvent( b.getAttribute( 'data-event' ) );
			} else if ( b.hasAttribute( 'data-day' ) ) {
				showDay( b.getAttribute( 'data-day' ) );
			}
		} );

		root.classList.add( 'is-ready' );
		draw();
	} );
} )();
