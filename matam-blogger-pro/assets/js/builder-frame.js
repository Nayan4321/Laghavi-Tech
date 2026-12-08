/**
 * Matam Blogger Pro – layout builder canvas script. Runs inside the preview iframe (the real page of the site).
 * Draws selection and hover outlines, handles clicks, inline text editing, drag-to-move, column resizing
 * and drop targets, and talks to the editor in the parent window (window.parent.MTBPEditor).
 */
( function () {
	'use strict';

	var cfg = window.mtbpFrame || { i18n: {} };
	var t = function ( k ) {
		return cfg.i18n[ k ] || k;
	};
	var doc = document;
	var canvas = doc.getElementById( 'mtbb-canvas' );
	if ( ! canvas || ! window.parent || window.parent === window ) {
		return;
	}
	doc.documentElement.classList.add( 'mtbb-in-editor' );
	var editor = null;
	var selectedId = null;
	var hoverId = null;
	var layer, hoverBox, selBox, selBar, indicator, ghost;

	function svg( p, s ) {
		s = s || 14;
		return '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>';
	}
	var ICON = {
		move: '<path d="M12 3v18M3 12h18M12 3l-3 3M12 3l3 3M12 21l-3-3M12 21l3-3M3 12l3-3M3 12l3 3M21 12l-3-3M21 12l-3 3"/>',
		dup: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		del: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/>'
	};

	function root() {
		return canvas.querySelector( '.mtbb-template' );
	}
	function byId( id ) {
		return id ? canvas.querySelector( '[data-mtbb-id="' + String( id ).replace( /[^a-z0-9]/g, '' ) + '"]' ) : null;
	}
	function typeOf( n ) {
		return n ? n.getAttribute( 'data-mtbb-type' ) : '';
	}
	function container( n ) {
		if ( ! n ) {
			return null;
		}
		var type = typeOf( n );
		if ( 'section' === type ) {
			return n.querySelector( ':scope > .mtbb-container > .mtbb-row' );
		}
		if ( 'column' === type ) {
			return n.querySelector( ':scope > .mtbb-col-inner' );
		}
		return null;
	}
	function kids( box ) {
		return box ? Array.prototype.filter.call( box.children, function ( c ) {
			return c.hasAttribute( 'data-mtbb-id' );
		} ) : [];
	}
	function parentEl( n ) {
		var p = n.parentElement ? n.parentElement.closest( '[data-mtbb-id], .mtbb-template' ) : null;
		return p && p.hasAttribute( 'data-mtbb-id' ) ? p : null;
	}
	function isInner( n ) {
		return n && n.classList.contains( 'mtbb-section--inner' );
	}

	/* ------------------------------------------------------------------ */
	/* Overlays.                                                            */
	/* ------------------------------------------------------------------ */

	function buildLayer() {
		layer = doc.createElement( 'div' );
		layer.className = 'mtbb-layer';
		hoverBox = doc.createElement( 'div' );
		hoverBox.className = 'mtbb-ov mtbb-ov--hover';
		selBox = doc.createElement( 'div' );
		selBox.className = 'mtbb-ov mtbb-ov--sel';
		selBar = doc.createElement( 'div' );
		selBar.className = 'mtbb-ov-bar';
		indicator = doc.createElement( 'div' );
		indicator.className = 'mtbb-indicator';
		ghost = doc.createElement( 'div' );
		ghost.className = 'mtbb-frame-ghost';
		layer.appendChild( hoverBox );
		layer.appendChild( selBox );
		layer.appendChild( indicator );
		selBox.appendChild( selBar );
		doc.body.appendChild( layer );
		doc.body.appendChild( ghost );
		hoverBox.hidden = selBox.hidden = indicator.hidden = ghost.hidden = true;
	}

	function place( box, n ) {
		var r = n.getBoundingClientRect();
		box.style.top = ( r.top + window.scrollY ) + 'px';
		box.style.left = ( r.left + window.scrollX ) + 'px';
		box.style.width = r.width + 'px';
		box.style.height = r.height + 'px';
	}

	function labelOf( n ) {
		return editor ? editor.labelOf( n.getAttribute( 'data-mtbb-id' ) ) : typeOf( n );
	}

	function drawBar( n ) {
		var type = typeOf( n );
		var id = n.getAttribute( 'data-mtbb-id' );
		selBar.innerHTML = '';
		selBox.setAttribute( 'data-type', type );
		var btn = function ( cls, icon, title, fn ) {
			var b = doc.createElement( 'button' );
			b.type = 'button';
			b.className = 'mtbb-ov-btn ' + cls;
			b.title = title;
			b.setAttribute( 'aria-label', title );
			b.innerHTML = svg( icon );
			b.addEventListener( 'pointerdown', function ( e ) {
				e.stopPropagation();
			} );
			b.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				e.stopPropagation();
				fn( e );
			} );
			return b;
		};
		var mv = btn( 'mtbb-ov-move', ICON.move, t( 'move' ), function () {} );
		mv.addEventListener( 'pointerdown', function ( e ) {
			startMove( e, id, type );
		} );
		var name = doc.createElement( 'span' );
		name.className = 'mtbb-ov-name';
		name.textContent = labelOf( n );
		selBar.appendChild( mv );
		selBar.appendChild( name );
		if ( 'section' === type ) {
			selBar.appendChild( btn( '', ICON.plus, t( 'addCol' ), function () {
				editor.addColumn( id );
			} ) );
		}
		selBar.appendChild( btn( '', ICON.dup, t( 'duplicate' ), function () {
			editor.duplicate( id );
		} ) );
		selBar.appendChild( btn( 'mtbb-ov-del', ICON.del, t( 'remove' ), function () {
			editor.remove( id );
		} ) );
		// Column resize handle.
		var old = selBox.querySelector( '.mtbb-resize' );
		if ( old ) {
			old.remove();
		}
		if ( 'column' === type && n.nextElementSibling && n.nextElementSibling.hasAttribute( 'data-mtbb-id' ) && n.getBoundingClientRect().width < n.parentElement.getBoundingClientRect().width - 4 ) {
			var h = doc.createElement( 'span' );
			h.className = 'mtbb-resize';
			h.title = t( 'resize' );
			h.addEventListener( 'pointerdown', function ( e ) {
				startResize( e, n );
			} );
			selBox.appendChild( h );
		}
	}

	var raf = 0;
	function refresh() {
		cancelAnimationFrame( raf );
		raf = requestAnimationFrame( function () {
			if ( ! layer ) {
				return;
			}
			var s = byId( selectedId );
			if ( s ) {
				selBox.hidden = false;
				place( selBox, s );
				var top = s.getBoundingClientRect().top;
				selBox.classList.toggle( 'is-bar-inside', top < 28 );
			} else {
				selBox.hidden = true;
			}
			var h = byId( hoverId );
			if ( h && hoverId !== selectedId ) {
				hoverBox.hidden = false;
				hoverBox.setAttribute( 'data-type', typeOf( h ) );
				hoverBox.setAttribute( 'data-label', labelOf( h ) );
				place( hoverBox, h );
			} else {
				hoverBox.hidden = true;
			}
		} );
	}

	function select( id, scroll ) {
		selectedId = id || null;
		var n = byId( selectedId );
		if ( n ) {
			drawBar( n );
			if ( scroll ) {
				var r = n.getBoundingClientRect();
				if ( r.top < 0 || r.top > window.innerHeight - 40 ) {
					window.scrollTo( { top: window.scrollY + r.top - 80, behavior: 'smooth' } );
				}
			}
		}
		refresh();
	}

	function hover( id ) {
		hoverId = id || null;
		refresh();
	}

	/* ------------------------------------------------------------------ */
	/* Empty states.                                                        */
	/* ------------------------------------------------------------------ */

	function refreshEmpty() {
		var r = root();
		if ( ! r ) {
			return;
		}
		r.querySelectorAll( '.mtbb-col-inner' ).forEach( function ( inner ) {
			var has = kids( inner ).length > 0;
			var ph = inner.querySelector( ':scope > .mtbb-drop-empty' );
			if ( has && ph ) {
				ph.remove();
			} else if ( ! has && ! ph ) {
				ph = doc.createElement( 'div' );
				ph.className = 'mtbb-drop-empty';
				ph.innerHTML = '<button type="button" class="mtbb-drop-empty__btn" aria-label="' + t( 'drop' ) + '">' + svg( ICON.plus, 18 ) + '</button>';
				inner.appendChild( ph );
			}
		} );
		var end = r.querySelector( ':scope > .mtbb-add-section' );
		if ( ! end ) {
			end = doc.createElement( 'div' );
			end.className = 'mtbb-add-section';
			end.innerHTML = '<button type="button" class="mtbb-add-section__btn">' + svg( ICON.plus, 18 ) + '<span>' + t( 'add' ) + '</span></button><p class="mtbb-add-section__hint"></p>';
		}
		r.appendChild( end );
		var empty = 0 === kids( r ).length;
		r.classList.toggle( 'is-empty', empty );
		end.querySelector( '.mtbb-add-section__hint' ).textContent = empty ? t( 'empty' ) + ' — ' + t( 'emptyHelp' ) : t( 'drop' );
		refresh();
	}

	/* ------------------------------------------------------------------ */
	/* Content updates from the editor.                                     */
	/* ------------------------------------------------------------------ */

	function runFront( n ) {
		if ( window.MTBPFront && window.MTBPFront.init ) {
			try {
				window.MTBPFront.init( n || canvas );
			} catch ( e ) {}
		}
	}

	function toNode( html ) {
		var tpl = doc.createElement( 'template' );
		tpl.innerHTML = String( html ).trim();
		return tpl.content.firstElementChild;
	}

	var api = {
		setHTML: function ( html ) {
			var y = window.scrollY;
			canvas.innerHTML = html;
			refreshEmpty();
			runFront( canvas );
			window.scrollTo( 0, y );
			select( selectedId );
		},
		setCSS: function ( css ) {
			doc.getElementById( 'mtbb-live-css' ).textContent = css;
			refresh();
		},
		setExtraCSS: function ( css ) {
			doc.getElementById( 'mtbb-extra-css' ).textContent = css || '';
		},
		setGlobals: function ( css ) {
			var st = doc.getElementById( 'mtbb-globals-live' );
			if ( ! st ) {
				st = doc.createElement( 'style' );
				st.id = 'mtbb-globals-live';
				doc.head.appendChild( st );
			}
			st.textContent = css || '';
		},
		replace: function ( id, html ) {
			var old = byId( id );
			var n = toNode( html );
			if ( ! old || ! n ) {
				return false;
			}
			old.replaceWith( n );
			refreshEmpty();
			runFront( n );
			select( selectedId );
			return true;
		},
		insert: function ( parentId, index, html ) {
			var box = 'root' === parentId ? root() : container( byId( parentId ) );
			var n = toNode( html );
			if ( ! box || ! n ) {
				return false;
			}
			var list = kids( box );
			box.insertBefore( n, list[ index ] || ( 'root' === parentId ? box.querySelector( ':scope > .mtbb-add-section' ) : null ) );
			refreshEmpty();
			runFront( n );
			return true;
		},
		remove: function ( id ) {
			var n = byId( id );
			if ( n ) {
				n.remove();
			}
			if ( selectedId === id ) {
				selectedId = null;
			}
			refreshEmpty();
		},
		move: function ( id, parentId, index ) {
			var n = byId( id );
			var box = 'root' === parentId ? root() : container( byId( parentId ) );
			if ( ! n || ! box ) {
				return false;
			}
			var list = kids( box ).filter( function ( k ) {
				return k !== n;
			} );
			box.insertBefore( n, list[ index ] || ( 'root' === parentId ? box.querySelector( ':scope > .mtbb-add-section' ) : null ) );
			refreshEmpty();
			select( selectedId );
			return true;
		},
		setRootClass: function ( cls, on ) {
			var r = root();
			if ( r ) {
				r.classList.toggle( cls, on );
			}
		},
		select: select,
		hover: hover,
		refresh: refresh,
		hitTest: hitTest,
		showIndicator: showIndicator,
		hideIndicator: function () {
			indicator.hidden = true;
		},
		autoScroll: autoScroll,
		playAnim: function ( id ) {
			var n = byId( id );
			if ( n ) {
				n.classList.remove( 'mtbb-anim-play' );
				void n.offsetWidth;
				n.classList.add( 'mtbb-anim-play' );
			}
		},
		hasElement: function ( id ) {
			return !! byId( id );
		}
	};
	window.mtbpFrameApi = api;

	/* ------------------------------------------------------------------ */
	/* Drop targets.                                                        */
	/* ------------------------------------------------------------------ */

	function rectOf( n ) {
		return n.getBoundingClientRect();
	}

	// Where would a dragged item land at (x, y)? Returns { parent, index, line: {x,y,w,h}, orient } or null.
	function hitTest( x, y, drag ) {
		var r = root();
		if ( ! r ) {
			return null;
		}
		layer.style.display = 'none';
		ghost.style.display = 'none';
		var at = doc.elementFromPoint( x, y );
		layer.style.display = '';
		ghost.style.display = '';
		var dragged = drag.id ? byId( drag.id ) : null;
		var inDragged = function ( n ) {
			return dragged && n && ( n === dragged || dragged.contains( n ) );
		};
		var listTarget = function ( parentId, box, items, vertical ) {
			items = items.filter( function ( k ) {
				return k !== dragged;
			} );
			var index = items.length;
			for ( var i = 0; i < items.length; i++ ) {
				var ir = rectOf( items[ i ] );
				var mid = vertical ? ir.top + ir.height / 2 : ir.left + ir.width / 2;
				if ( ( vertical ? y : x ) < mid ) {
					index = i;
					break;
				}
			}
			var br = rectOf( box );
			var line;
			if ( vertical ) {
				var yy;
				if ( ! items.length ) {
					yy = br.top + br.height / 2;
				} else if ( index < items.length ) {
					yy = rectOf( items[ index ] ).top;
				} else {
					yy = rectOf( items[ items.length - 1 ] ).bottom;
				}
				line = { x: br.left, y: yy - 2, w: br.width, h: 4 };
			} else {
				var xx = index < items.length ? rectOf( items[ index ] ).left : rectOf( items[ items.length - 1 ] ).right;
				line = { x: xx - 2, y: br.top, w: 4, h: br.height };
			}
			return { parent: parentId, index: index, line: line, orient: vertical ? 'h' : 'v' };
		};
		var rootTarget = function () {
			return listTarget( 'root', r, kids( r ), true );
		};
		if ( 'section' === drag.type ) {
			return rootTarget();
		}
		if ( 'column' === drag.type ) {
			var sec = at ? at.closest( '[data-mtbb-type="section"]' ) : null;
			if ( ! sec || ! r.contains( sec ) ) {
				return null;
			}
			var row = container( sec );
			var cols = kids( row );
			if ( dragged && dragged.parentElement !== row && cols.length >= 6 ) {
				return null;
			}
			var stacked = cols.length > 1 && Math.abs( rectOf( cols[ 0 ] ).top - rectOf( cols[ 1 ] ).top ) > 4;
			return listTarget( sec.getAttribute( 'data-mtbb-id' ), row, cols, stacked );
		}
		// Widgets and inner sections.
		var n = at ? at.closest( '[data-mtbb-id]' ) : null;
		if ( n && ! r.contains( n ) ) {
			n = null;
		}
		while ( n && inDragged( n ) ) {
			n = parentEl( n );
		}
		if ( ! n ) {
			return rootTarget();
		}
		var type = typeOf( n );
		var colEl = null;
		if ( 'widget' === type || ( 'section' === type && isInner( n ) ) ) {
			colEl = parentEl( n );
		} else if ( 'column' === type ) {
			colEl = n;
		} else if ( 'section' === type ) {
			// Over the section's padding: the nearest column.
			var cs = kids( container( n ) );
			var best = null, dist = Infinity;
			cs.forEach( function ( c ) {
				var cr = rectOf( c );
				var d = Math.abs( x - ( cr.left + cr.width / 2 ) ) + Math.abs( y - ( cr.top + cr.height / 2 ) ) / 4;
				if ( d < dist ) {
					dist = d;
					best = c;
				}
			} );
			colEl = best;
			if ( ! colEl ) {
				return rootTarget();
			}
		}
		if ( ! colEl ) {
			return rootTarget();
		}
		// An inner section can't go inside another inner section: use the outer column.
		if ( 'inner' === drag.type ) {
			var innerSec = colEl.closest( '.mtbb-section--inner' );
			if ( innerSec ) {
				colEl = parentEl( innerSec );
			}
		}
		if ( inDragged( colEl ) ) {
			return null;
		}
		var box = container( colEl );
		return listTarget( colEl.getAttribute( 'data-mtbb-id' ), box, kids( box ), true );
	}

	function showIndicator( target ) {
		if ( ! target ) {
			indicator.hidden = true;
			return;
		}
		indicator.hidden = false;
		indicator.className = 'mtbb-indicator mtbb-indicator--' + target.orient + ( 'root' === target.parent ? ' is-root' : '' );
		indicator.style.top = ( target.line.y + window.scrollY ) + 'px';
		indicator.style.left = ( target.line.x + window.scrollX ) + 'px';
		indicator.style.width = target.line.w + 'px';
		indicator.style.height = target.line.h + 'px';
	}

	function autoScroll( y ) {
		var edge = 60;
		if ( y < edge ) {
			window.scrollBy( 0, -Math.ceil( ( edge - y ) / 3 ) );
		} else if ( y > window.innerHeight - edge ) {
			window.scrollBy( 0, Math.ceil( ( y - ( window.innerHeight - edge ) ) / 3 ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Moving elements inside the canvas.                                   */
	/* ------------------------------------------------------------------ */

	function startMove( e, id, type ) {
		if ( 0 !== e.button ) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var n = byId( id );
		if ( ! n ) {
			return;
		}
		var dragType = 'widget';
		if ( 'section' === type ) {
			dragType = isInner( n ) ? 'inner' : 'section';
		} else if ( 'column' === type ) {
			dragType = 'column';
		}
		var started = false;
		var sx = e.clientX, sy = e.clientY;
		var target = null;
		var scrollTimer = null;
		var lastY = sy;
		var onMove = function ( ev ) {
			if ( ! started ) {
				if ( Math.abs( ev.clientX - sx ) + Math.abs( ev.clientY - sy ) < 5 ) {
					return;
				}
				started = true;
				n.classList.add( 'mtbb-is-dragging' );
				doc.documentElement.classList.add( 'mtbb-dragging' );
				ghost.textContent = labelOf( n );
				ghost.hidden = false;
				selBox.hidden = true;
				hoverBox.hidden = true;
			}
			lastY = ev.clientY;
			ghost.style.transform = 'translate(' + ( ev.clientX + 12 ) + 'px,' + ( ev.clientY + 12 ) + 'px)';
			target = hitTest( ev.clientX, ev.clientY, { type: dragType, id: id } );
			showIndicator( target );
		};
		var stop = function () {
			doc.removeEventListener( 'pointermove', onMove );
			doc.removeEventListener( 'pointerup', onUp );
			doc.removeEventListener( 'keydown', onKey );
			clearInterval( scrollTimer );
			n.classList.remove( 'mtbb-is-dragging' );
			doc.documentElement.classList.remove( 'mtbb-dragging' );
			ghost.hidden = true;
			indicator.hidden = true;
		};
		var onUp = function () {
			stop();
			if ( started && target ) {
				editor.moveNode( id, target.parent, target.index );
			} else if ( ! started ) {
				editor.select( id );
			}
			refresh();
		};
		var onKey = function ( ev ) {
			if ( 'Escape' === ev.key ) {
				target = null;
				stop();
				refresh();
			}
		};
		scrollTimer = setInterval( function () {
			if ( started ) {
				autoScroll( lastY );
			}
		}, 30 );
		doc.addEventListener( 'pointermove', onMove );
		doc.addEventListener( 'pointerup', onUp );
		doc.addEventListener( 'keydown', onKey );
	}

	/* ------------------------------------------------------------------ */
	/* Column resizing.                                                     */
	/* ------------------------------------------------------------------ */

	function startResize( e, col ) {
		e.preventDefault();
		e.stopPropagation();
		var next = col.nextElementSibling;
		var row = col.parentElement;
		var rw = row.getBoundingClientRect().width;
		var a0 = col.getBoundingClientRect().width / rw * 100;
		var b0 = next.getBoundingClientRect().width / rw * 100;
		var sx = e.clientX;
		var last = null;
		doc.documentElement.classList.add( 'mtbb-resizing' );
		var move = function ( ev ) {
			var d = ( ev.clientX - sx ) / rw * 100;
			var a = Math.max( 5, Math.min( a0 + b0 - 5, a0 + d ) );
			var b = a0 + b0 - a;
			a = Math.round( a * 10 ) / 10;
			b = Math.round( b * 10 ) / 10;
			last = [ a, b ];
			editor.resizeColumns( col.getAttribute( 'data-mtbb-id' ), next.getAttribute( 'data-mtbb-id' ), a, b, true );
		};
		var up = function () {
			doc.removeEventListener( 'pointermove', move );
			doc.removeEventListener( 'pointerup', up );
			doc.documentElement.classList.remove( 'mtbb-resizing' );
			if ( last ) {
				editor.resizeColumns( col.getAttribute( 'data-mtbb-id' ), next.getAttribute( 'data-mtbb-id' ), last[ 0 ], last[ 1 ], false );
			}
		};
		doc.addEventListener( 'pointermove', move );
		doc.addEventListener( 'pointerup', up );
	}

	/* ------------------------------------------------------------------ */
	/* Inline text editing.                                                 */
	/* ------------------------------------------------------------------ */

	var inlineEl = null;
	function startInline( target ) {
		var n = target.closest( '[data-mtbb-id]' );
		if ( ! n ) {
			return;
		}
		var id = n.getAttribute( 'data-mtbb-id' );
		var mode = target.getAttribute( 'data-mtbb-inline' );
		inlineEl = target;
		target.setAttribute( 'contenteditable', 'true' );
		target.classList.add( 'mtbb-inline-on' );
		target.focus();
		var send = function () {
			editor.inlineEdit( id, 'html' === mode ? target.innerHTML : target.innerText.replace( /\n$/, '' ) );
		};
		var onInput = function () {
			send();
		};
		var onKey = function ( ev ) {
			if ( 'text' === mode && 'Enter' === ev.key && ! ev.shiftKey ) {
				ev.preventDefault();
				target.blur();
			}
			if ( 'Escape' === ev.key ) {
				target.blur();
			}
			ev.stopPropagation();
		};
		var onBlur = function () {
			target.removeAttribute( 'contenteditable' );
			target.classList.remove( 'mtbb-inline-on' );
			target.removeEventListener( 'input', onInput );
			target.removeEventListener( 'keydown', onKey );
			target.removeEventListener( 'blur', onBlur );
			inlineEl = null;
			editor.inlineDone( id );
		};
		target.addEventListener( 'input', onInput );
		target.addEventListener( 'keydown', onKey );
		target.addEventListener( 'blur', onBlur );
	}

	/* ------------------------------------------------------------------ */
	/* Events.                                                              */
	/* ------------------------------------------------------------------ */

	doc.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( '.mtbb-ov-bar' ) ) {
			return;
		}
		var a = e.target.closest( 'a, button, input[type=submit]' );
		if ( a && ! canvas.contains( a ) ) {
			e.preventDefault();
			return;
		}
		if ( ! canvas.contains( e.target ) ) {
			return;
		}
		if ( inlineEl && inlineEl.contains( e.target ) ) {
			return;
		}
		e.preventDefault();
		if ( e.target.closest( '.mtbb-add-section__btn' ) ) {
			editor.openStructure( 'root', kids( root() ).length );
			return;
		}
		var empty = e.target.closest( '.mtbb-drop-empty' );
		if ( empty ) {
			var col = empty.closest( '[data-mtbb-id]' );
			editor.focusWidgets( col.getAttribute( 'data-mtbb-id' ) );
			return;
		}
		var n = e.target.closest( '[data-mtbb-id]' );
		if ( n ) {
			editor.select( n.getAttribute( 'data-mtbb-id' ) );
		} else {
			editor.select( null );
		}
	}, true );

	doc.addEventListener( 'dblclick', function ( e ) {
		var target = e.target.closest( '[data-mtbb-inline]' );
		if ( target && canvas.contains( target ) && ! inlineEl ) {
			e.preventDefault();
			startInline( target );
		}
	} );

	doc.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
	}, true );

	doc.addEventListener( 'mousemove', function ( e ) {
		if ( doc.documentElement.classList.contains( 'mtbb-dragging' ) ) {
			return;
		}
		var n = canvas.contains( e.target ) ? e.target.closest( '[data-mtbb-id]' ) : null;
		var id = n ? n.getAttribute( 'data-mtbb-id' ) : null;
		if ( id !== hoverId ) {
			hover( id );
			if ( editor ) {
				editor.hoverFromFrame( id );
			}
		}
	} );
	doc.addEventListener( 'mouseleave', function () {
		hover( null );
	} );

	doc.addEventListener( 'contextmenu', function ( e ) {
		var n = canvas.contains( e.target ) ? e.target.closest( '[data-mtbb-id]' ) : null;
		if ( ! n || ! editor ) {
			return;
		}
		e.preventDefault();
		editor.select( n.getAttribute( 'data-mtbb-id' ) );
		editor.contextMenu( n.getAttribute( 'data-mtbb-id' ), e.clientX, e.clientY );
	} );

	doc.addEventListener( 'keydown', function ( e ) {
		if ( inlineEl || ! editor ) {
			return;
		}
		var tag = e.target && e.target.tagName;
		if ( 'INPUT' === tag || 'TEXTAREA' === tag || 'SELECT' === tag ) {
			return;
		}
		editor.handleKey( e );
	} );

	window.addEventListener( 'scroll', refresh, { passive: true } );
	window.addEventListener( 'resize', refresh );
	if ( window.ResizeObserver ) {
		new ResizeObserver( refresh ).observe( canvas );
	}
	doc.addEventListener( 'load', refresh, true );

	function boot() {
		buildLayer();
		editor = window.parent.MTBPEditor;
		if ( editor && editor.frameReady ) {
			editor.frameReady( api, window );
		}
	}
	if ( 'loading' === doc.readyState ) {
		doc.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
