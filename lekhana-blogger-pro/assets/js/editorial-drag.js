/*
 * Lekhana Blogger Pro – small drag and drop helper for the calendar, the board and sortable lists.
 * Pointer events, so it works with a mouse, a pen and touch (press and hold for a moment on touch,
 * so swiping still scrolls the page). No dependencies.
 *
 * var d = window.lkbpDrag( {
 *   root:     Element that holds the draggable items (events are delegated),
 *   items:    'selector' of draggable items,
 *   handle:   optional 'selector' inside an item that starts the drag,
 *   zones:    'selector' of drop zones (anywhere in the document),
 *   list:     function( zone ) -> Element the items are inserted into (default: the zone),
 *   sortable: true to show a placeholder at the drop position,
 *   canDrag:  function( item ) -> bool,
 *   canDrop:  function( item, zone ) -> bool,
 *   onStart:  function( item ),
 *   onDrop:   function( { item, zone, before, from, fromNext } ) – before = the item to insert before (or null),
 *   onEnd:    function( item, dropped )
 * } );
 * d.destroy();
 */
( function () {
	'use strict';

	var HOLD_MS = 220;      // Touch: press and hold before dragging.
	var MOVE_PX = 5;        // Mouse: move this far before dragging.
	var EDGE = 56;          // Auto-scroll when the pointer is this close to an edge.

	function scrollParents( el ) {
		var out = [];
		while ( el && el !== document.body && el !== document.documentElement ) {
			var s = getComputedStyle( el );
			if ( /(auto|scroll)/.test( s.overflowY + s.overflowX ) && ( el.scrollHeight > el.clientHeight + 1 || el.scrollWidth > el.clientWidth + 1 ) ) {
				out.push( el );
			}
			el = el.parentElement;
		}
		return out;
	}

	window.lkbpDrag = function ( o ) {
		var state = null;
		var suppressClick = false;

		function noTouchScroll( e ) {
			if ( state && state.active ) {
				e.preventDefault();
			}
		}

		function down( e ) {
			if ( state || ( e.pointerType === 'mouse' && e.button !== 0 ) ) {
				return;
			}
			var item = e.target.closest( o.items );
			if ( ! item || ! o.root.contains( item ) ) {
				return;
			}
			if ( o.handle && ! e.target.closest( o.handle ) ) {
				return;
			}
			if ( e.target.closest( 'input, select, textarea, button:not([data-drag]), a[data-nodrag], [data-nodrag]' ) ) {
				return;
			}
			if ( o.canDrag && ! o.canDrag( item ) ) {
				return;
			}
			state = {
				item: item,
				id: e.pointerId,
				type: e.pointerType,
				x0: e.clientX,
				y0: e.clientY,
				x: e.clientX,
				y: e.clientY,
				active: false,
				timer: null,
			};
			if ( e.pointerType !== 'mouse' ) {
				state.timer = setTimeout( function () {
					if ( state && ! state.active ) {
						start();
					}
				}, HOLD_MS );
			}
			document.addEventListener( 'pointermove', move, true );
			document.addEventListener( 'pointerup', up, true );
			document.addEventListener( 'pointercancel', cancel, true );
		}

		function start() {
			var item = state.item;
			var r = item.getBoundingClientRect();
			state.active = true;
			state.dx = state.x - r.left;
			state.dy = state.y - r.top;
			state.from = item.parentNode;
			state.fromNext = item.nextSibling;
			state.zone = null;
			state.before = null;
			var g = item.cloneNode( true );
			g.removeAttribute( 'id' );
			g.classList.add( 'lkbp-drag-ghost' );
			g.style.width = r.width + 'px';
			g.style.height = r.height + 'px';
			g.style.position = 'fixed';
			g.style.left = '0';
			g.style.top = '0';
			g.style.margin = '0';
			g.style.zIndex = '100002';
			g.style.pointerEvents = 'none';
			g.style.transform = 'translate(' + r.left + 'px,' + r.top + 'px)';
			document.body.appendChild( g );
			state.ghost = g;
			if ( o.sortable ) {
				var ph = document.createElement( item.tagName === 'LI' ? 'li' : 'div' );
				ph.className = 'lkbp-drop-ph';
				ph.style.height = r.height + 'px';
				state.ph = ph;
				item.parentNode.insertBefore( ph, item );
				item.classList.add( 'is-drag-hidden' );
			}
			item.classList.add( 'is-drag-source' );
			document.documentElement.classList.add( 'lkbp-is-dragging' );
			if ( navigator.vibrate && state.type === 'touch' ) {
				try {
					navigator.vibrate( 15 );
				} catch ( err ) { /* Not allowed: fine. */ }
			}
			if ( o.onStart ) {
				o.onStart( item );
			}
			state.raf = requestAnimationFrame( frame );
		}

		function move( e ) {
			if ( ! state || e.pointerId !== state.id ) {
				return;
			}
			state.x = e.clientX;
			state.y = e.clientY;
			if ( ! state.active ) {
				var dist = Math.abs( state.x - state.x0 ) + Math.abs( state.y - state.y0 );
				if ( state.type === 'mouse' ) {
					if ( dist > MOVE_PX ) {
						start();
					}
				} else if ( dist > 10 ) {
					// Finger moved before the hold: it's a scroll, not a drag.
					reset();
				}
				return;
			}
			e.preventDefault();
		}

		function frame() {
			if ( ! state || ! state.active ) {
				return;
			}
			state.ghost.style.transform = 'translate(' + ( state.x - state.dx ) + 'px,' + ( state.y - state.dy ) + 'px) rotate(1.5deg)';
			autoScroll();
			hitTest();
			state.raf = requestAnimationFrame( frame );
		}

		function autoScroll() {
			var x = state.x, y = state.y;
			var under = document.elementFromPoint( x, y );
			var list = under ? scrollParents( under ) : [];
			if ( o.scrollers ) {
				o.scrollers().forEach( function ( s ) {
					if ( s && list.indexOf( s ) === -1 ) {
						list.push( s );
					}
				} );
			}
			list.forEach( function ( s ) {
				var r = s.getBoundingClientRect();
				if ( x < r.left - 40 || x > r.right + 40 || y < r.top - 40 || y > r.bottom + 40 ) {
					return;
				}
				if ( s.scrollHeight > s.clientHeight ) {
					if ( y < r.top + EDGE ) {
						s.scrollTop -= speed( r.top + EDGE - y );
					} else if ( y > r.bottom - EDGE ) {
						s.scrollTop += speed( y - ( r.bottom - EDGE ) );
					}
				}
				if ( s.scrollWidth > s.clientWidth ) {
					if ( x < r.left + EDGE ) {
						s.scrollLeft -= speed( r.left + EDGE - x );
					} else if ( x > r.right - EDGE ) {
						s.scrollLeft += speed( x - ( r.right - EDGE ) );
					}
				}
			} );
			if ( y < EDGE ) {
				window.scrollBy( 0, -speed( EDGE - y ) );
			} else if ( y > window.innerHeight - EDGE ) {
				window.scrollBy( 0, speed( y - ( window.innerHeight - EDGE ) ) );
			}
		}

		function speed( d ) {
			// Gentler on touch screens, where columns are narrow and fingers are slow to react.
			var max = state && state.type === 'touch' ? 14 : 28;
			return Math.min( max, Math.max( 2, Math.round( d / ( state && state.type === 'touch' ? 4 : 3 ) ) ) );
		}

		function hitTest() {
			var under = document.elementFromPoint( state.x, state.y );
			var zone = under ? under.closest( o.zones ) : null;
			if ( zone && o.canDrop && ! o.canDrop( state.item, zone ) ) {
				zone = null;
			}
			if ( zone !== state.zone ) {
				if ( state.zone ) {
					state.zone.classList.remove( 'is-drop-over' );
				}
				if ( zone ) {
					zone.classList.add( 'is-drop-over' );
				}
				state.zone = zone;
			}
			if ( ! o.sortable ) {
				return;
			}
			if ( ! zone ) {
				// Keep the placeholder where it was, so letting go outside puts the item back.
				return;
			}
			var list = o.list ? o.list( zone ) : zone;
			if ( ! list ) {
				return;
			}
			var kids = Array.prototype.filter.call( list.children, function ( c ) {
				return c !== state.item && c !== state.ph && c.matches( o.items );
			} );
			var before = null;
			for ( var i = 0; i < kids.length; i++ ) {
				var r = kids[ i ].getBoundingClientRect();
				var horizontal = o.axis === 'x';
				if ( horizontal ? state.x < r.left + r.width / 2 : state.y < r.top + r.height / 2 ) {
					before = kids[ i ];
					break;
				}
			}
			if ( state.ph.parentNode !== list || state.before !== before ) {
				if ( before ) {
					list.insertBefore( state.ph, before );
				} else {
					var tail = o.tail ? list.querySelector( o.tail ) : null;
					list.insertBefore( state.ph, tail );
				}
				state.before = before;
			}
		}

		function up( e ) {
			if ( ! state || e.pointerId !== state.id ) {
				return;
			}
			if ( ! state.active ) {
				reset();
				return;
			}
			e.preventDefault();
			hitTest();
			var s = state;
			var dropped = false;
			if ( s.zone ) {
				var before = null;
				if ( o.sortable && s.ph && s.ph.parentNode ) {
					before = s.ph.nextSibling;
					while ( before && ( before === s.item || ! before.matches || ! before.matches( o.items ) ) ) {
						before = before.nextSibling;
					}
				}
				dropped = true;
				finish();
				suppressClick = true;
				setTimeout( function () {
					suppressClick = false;
				}, 0 );
				o.onDrop( {
					item: s.item,
					zone: s.zone,
					before: before,
					from: s.from,
					fromNext: s.fromNext,
				} );
			} else {
				finish();
				suppressClick = true;
				setTimeout( function () {
					suppressClick = false;
				}, 0 );
			}
			if ( o.onEnd ) {
				o.onEnd( s.item, dropped );
			}
			state = null;
		}

		function cancel( e ) {
			if ( state && ( ! e || e.pointerId === state.id || e.type === 'keydown' ) ) {
				var s = state;
				var was = s.active;
				finish();
				state = null;
				if ( was && o.onEnd ) {
					o.onEnd( s.item, false );
				}
			}
		}

		function finish() {
			if ( ! state ) {
				return;
			}
			cancelAnimationFrame( state.raf );
			if ( state.ghost ) {
				state.ghost.remove();
			}
			if ( state.ph ) {
				state.ph.remove();
			}
			if ( state.zone ) {
				state.zone.classList.remove( 'is-drop-over' );
			}
			state.item.classList.remove( 'is-drag-source', 'is-drag-hidden' );
			document.documentElement.classList.remove( 'lkbp-is-dragging' );
			reset( true );
		}

		function reset( keep ) {
			if ( state && state.timer ) {
				clearTimeout( state.timer );
			}
			document.removeEventListener( 'pointermove', move, true );
			document.removeEventListener( 'pointerup', up, true );
			document.removeEventListener( 'pointercancel', cancel, true );
			if ( ! keep ) {
				state = null;
			}
		}

		function key( e ) {
			if ( e.key === 'Escape' && state && state.active ) {
				e.preventDefault();
				cancel( e );
			}
		}

		function click( e ) {
			if ( suppressClick ) {
				e.preventDefault();
				e.stopPropagation();
				suppressClick = false;
			}
		}

		function context( e ) {
			// Long press on touch opens the context menu otherwise.
			if ( state && state.type !== 'mouse' ) {
				e.preventDefault();
			}
		}

		o.root.addEventListener( 'pointerdown', down );
		o.root.addEventListener( 'click', click, true );
		o.root.addEventListener( 'contextmenu', context );
		o.root.addEventListener( 'dragstart', function ( e ) {
			if ( e.target.closest && e.target.closest( o.items ) ) {
				e.preventDefault();
			}
		} );
		document.addEventListener( 'touchmove', noTouchScroll, { passive: false } );
		document.addEventListener( 'keydown', key );

		return {
			destroy: function () {
				cancel();
				o.root.removeEventListener( 'pointerdown', down );
				o.root.removeEventListener( 'click', click, true );
				o.root.removeEventListener( 'contextmenu', context );
				document.removeEventListener( 'touchmove', noTouchScroll );
				document.removeEventListener( 'keydown', key );
			},
			isDragging: function () {
				return !! ( state && state.active );
			},
		};
	};
}() );
