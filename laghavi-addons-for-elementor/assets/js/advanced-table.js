/* CSV Table: search, sort by column and pages, all in the browser. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	function fmt( s, a ) {
		var i = 0;
		return String( s ).replace( /%(\d)\$s|%s/g, function ( m, n ) {
			return n ? a[ n - 1 ] : a[ i++ ];
		} );
	}

	/* Numbers like "1,200.50", "€49" or "12%" sort as numbers. */
	function num( v ) {
		var t = v.replace( /[\s ]/g, '' ).replace( /^[^\d\-+.,]+|[^\d.,]+$/g, '' );
		if ( ! /^[-+]?[\d.,]+$/.test( t ) ) {
			return NaN;
		}
		if ( /,\d{1,2}$/.test( t ) && t.indexOf( '.' ) < t.lastIndexOf( ',' ) ) {
			t = t.replace( /\./g, '' ).replace( ',', '.' );
		} else {
			t = t.replace( /,/g, '' );
		}
		return parseFloat( t );
	}

	LGAE.ready( 'advanced-table', function ( el ) {
		var root = el.querySelector( '.lgae-advanced-table' );
		var body = root && root.querySelector( 'tbody' );
		if ( ! body ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var all = Array.prototype.slice.call( body.rows );
		all.forEach( function ( r, i ) {
			r._lgaeIndex = i;
			r._lgaeText = r.textContent.toLowerCase();
		} );
		var shown = all.slice();
		var page = 1;
		var search = root.querySelector( '.lgae-advanced-table__search' );
		var info = root.querySelector( '.lgae-advanced-table__info' );
		var nav = root.querySelector( '.lgae-advanced-table__pages' );
		var none = root.querySelector( '.lgae-advanced-table__none' );

		function button( text, p, label, current, disabled ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.textContent = text;
			b.setAttribute( 'data-page', p );
			if ( label ) {
				b.setAttribute( 'aria-label', label );
			}
			if ( current ) {
				b.setAttribute( 'aria-current', 'page' );
			}
			b.disabled = !! disabled;
			nav.appendChild( b );
		}

		function draw() {
			var per = cfg.perPage > 0 ? cfg.perPage : shown.length || 1;
			var pages = Math.max( 1, Math.ceil( shown.length / per ) );
			page = Math.min( Math.max( 1, page ), pages );
			var from = ( page - 1 ) * per;
			var to = Math.min( shown.length, from + per );
			all.forEach( function ( r ) {
				r.hidden = true;
				r.classList.remove( 'is-even', 'is-last' );
			} );
			shown.forEach( function ( r, i ) {
				body.appendChild( r );
				if ( i >= from && i < to ) {
					r.hidden = false;
					r.classList.toggle( 'is-even', ( i - from ) % 2 === 1 );
					r.classList.toggle( 'is-last', i === to - 1 );
				}
			} );
			if ( none ) {
				none.hidden = shown.length > 0;
			}
			if ( info ) {
				info.textContent = cfg.info && shown.length ? fmt( cfg.of, [ from + 1, to, shown.length ] ) : '';
			}
			if ( nav ) {
				nav.innerHTML = '';
				if ( pages > 1 ) {
					button( '‹', page - 1, cfg.prev, false, page === 1 );
					for ( var p = 1; p <= pages; p++ ) {
						if ( pages > 7 && p > 1 && p < pages && Math.abs( p - page ) > 1 ) {
							if ( 2 === p || pages - 1 === p ) {
								var gap = document.createElement( 'span' );
								gap.textContent = '…';
								gap.setAttribute( 'aria-hidden', 'true' );
								nav.appendChild( gap );
							}
							continue;
						}
						button( String( p ), p, fmt( cfg.page, [ p ] ), p === page, false );
					}
					button( '›', page + 1, cfg.next, false, page === pages );
				}
			}
		}

		var timer;
		if ( search ) {
			search.addEventListener( 'input', function () {
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					var q = search.value.trim().toLowerCase();
					shown = all.filter( function ( r ) {
						return ! q || r._lgaeText.indexOf( q ) !== -1;
					} );
					if ( sortState.col !== null ) {
						sortRows();
					}
					page = 1;
					draw();
				}, 120 );
			} );
		}

		var sortState = { col: null, dir: 1 };
		function sortRows() {
			var c = sortState.col;
			var d = sortState.dir;
			shown.sort( function ( a, b ) {
				var x = a.cells[ c ] ? a.cells[ c ].textContent.trim() : '';
				var y = b.cells[ c ] ? b.cells[ c ].textContent.trim() : '';
				var nx = num( x );
				var ny = num( y );
				var r;
				if ( ! isNaN( nx ) && ! isNaN( ny ) ) {
					r = nx - ny;
				} else {
					r = x.localeCompare( y, undefined, { numeric: true, sensitivity: 'base' } );
				}
				return r * d || a._lgaeIndex - b._lgaeIndex;
			} );
		}

		root.addEventListener( 'click', function ( e ) {
			var s = e.target.closest( '.lgae-advanced-table__sort' );
			if ( s ) {
				var col = parseInt( s.getAttribute( 'data-col' ), 10 );
				sortState.dir = sortState.col === col ? -sortState.dir : 1;
				sortState.col = col;
				root.querySelectorAll( 'thead th[aria-sort]' ).forEach( function ( th ) {
					th.setAttribute( 'aria-sort', 'none' );
				} );
				s.parentNode.setAttribute( 'aria-sort', sortState.dir > 0 ? 'ascending' : 'descending' );
				sortRows();
				page = 1;
				draw();
				return;
			}
			var b = e.target.closest( '.lgae-advanced-table__pages button' );
			if ( b && ! b.disabled ) {
				page = parseInt( b.getAttribute( 'data-page' ), 10 ) || 1;
				draw();
				var cur = nav.querySelector( '[aria-current]' );
				if ( cur ) {
					cur.focus();
				}
			}
		} );

		draw();
	} );
} )();
