/* Lekhana Blog Manager – article health: editor box, Dashboard, Health list and broken links. No dependencies. */
( function () {
	'use strict';
	var cfg = window.lekhanaHealth || {};
	var t = cfg.i18n || {};

	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } };
		if ( data && opts.method !== 'GET' ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( cfg.rest + path, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( body ) {
				if ( ! r.ok ) {
					throw new Error( body && body.message ? body.message : 'HTTP ' + r.status );
				}
				return body;
			} );
		} );
	}

	var toastEl = null, toastTimer = null;
	function toast( text, bad ) {
		if ( window.lekhana && window.lekhana.toast ) {
			return window.lekhana.toast( text, bad );
		}
		if ( ! toastEl ) {
			toastEl = document.createElement( 'div' );
			toastEl.className = 'lekhana-htoast';
			toastEl.setAttribute( 'role', 'status' );
			document.body.appendChild( toastEl );
		}
		toastEl.textContent = text;
		toastEl.classList.toggle( 'is-bad', !! bad );
		toastEl.classList.add( 'is-on' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			toastEl.classList.remove( 'is-on' );
		}, 3200 );
	}

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s ).replace( /%(\d+\$)?[sd]/g, function ( m, pos ) {
			var v = pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
			return v === undefined ? '' : v;
		} );
	}

	function busy( btn, on ) {
		if ( ! btn ) {
			return;
		}
		btn.disabled = !! on;
		btn.classList.toggle( 'is-busy', !! on );
	}

	// Put fresh data about a post into every place that shows it.
	function applyPost( p ) {
		document.querySelectorAll( '[data-lekhana-hbox="' + p.id + '"]' ).forEach( function ( box ) {
			box.innerHTML = p.html;
		} );
		document.querySelectorAll( 'tr[data-id="' + p.id + '"]' ).forEach( function ( row ) {
			var s = row.querySelector( '.lekhana-htable__score' );
			if ( s && p.ring ) {
				s.innerHTML = p.ring;
			}
			var b = row.querySelector( '.lekhana-htable__issues' );
			if ( b && p.badges ) {
				b.innerHTML = p.badges;
			}
			var d = row.querySelector( '.lekhana-checked-date' );
			if ( d && p.date !== undefined ) {
				d.textContent = p.date || d.textContent;
			}
			row.classList.add( 'is-updated' );
		} );
	}

	function factCheck( ids, undo, btn ) {
		busy( btn, true );
		return api( 'health/fact-check', { ids: ids, undo: undo ? 1 : 0 } ).then( function ( res ) {
			( res.posts || [] ).forEach( applyPost );
			if ( btn && btn.closest( '.lekhana-plist' ) ) {
				btn.textContent = '✓';
			}
			toast( undo ? t.unchecked : t.checked );
		} ).catch( function ( e ) {
			toast( e.message || t.error, true );
		} ).then( function () {
			busy( btn, false );
		} );
	}

	function refresh( id, btn ) {
		busy( btn, true );
		return api( 'health/post/' + id + '?fresh=1' ).then( applyPost ).catch( function ( e ) {
			toast( e.message || t.error, true );
		} ).then( function () {
			busy( btn, false );
		} );
	}

	function selectedIds() {
		return Array.prototype.map.call( document.querySelectorAll( '.lekhana-htable tbody input[type=checkbox]:checked' ), function ( c ) {
			return parseInt( c.value, 10 );
		} );
	}

	// Recalculate every score, 25 posts per request.
	function recalcAll( btn ) {
		var wrap = document.querySelector( '.lekhana-recalc-progress' );
		var bar = wrap && wrap.querySelector( '.lekhana-bar span' );
		var txt = wrap && wrap.querySelector( '.lekhana-recalc-text' );
		if ( wrap ) {
			wrap.hidden = false;
		}
		if ( txt ) {
			txt.textContent = t.recalc;
		}
		busy( btn, true );
		function step( offset ) {
			return api( 'health/recalc', { offset: offset } ).then( function ( r ) {
				var pct = r.total ? Math.round( 100 * r.done / r.total ) : 100;
				if ( bar ) {
					bar.style.width = pct + '%';
				}
				if ( txt ) {
					txt.textContent = fmt( t.progress, r.done, r.total );
				}
				if ( r.next !== null && r.next !== undefined ) {
					return step( r.next );
				}
				toast( t.recalcd );
				setTimeout( function () {
					window.location.reload();
				}, 700 );
			} );
		}
		step( 0 ).catch( function ( e ) {
			busy( btn, false );
			toast( e.message || t.error, true );
		} );
	}

	// Check a few links now (up to 6 rounds of 5 links), then show the result.
	function checkLinks( btn ) {
		var note = document.querySelector( '.lekhana-linkcheck-text' );
		var total = 0, rounds = 0;
		busy( btn, true );
		if ( note ) {
			note.textContent = t.checking;
		}
		function round() {
			rounds++;
			return api( 'links/check', {} ).then( function ( r ) {
				total += r.checked || 0;
				var c = r.counts || {};
				[ 'links', 'broken', 'waiting' ].forEach( function ( k ) {
					var el = document.querySelector( '[data-lc="' + k + '"]' );
					if ( el && c[ k ] !== undefined ) {
						el.textContent = Number( c[ k ] ).toLocaleString();
					}
				} );
				if ( note ) {
					note.textContent = fmt( t.checkedN, total );
				}
				if ( rounds < 6 && ( r.checked > 0 || r.indexed > 0 ) && c.waiting > 0 ) {
					return round();
				}
				toast( total ? fmt( t.checkedN, total ) : t.noneDue );
				if ( total ) {
					setTimeout( function () {
						window.location.reload();
					}, 900 );
				}
			} );
		}
		round().catch( function ( e ) {
			toast( e.message || t.error, true );
		} ).then( function () {
			busy( btn, false );
		} );
	}

	var current = null; // Link row being fixed.
	function linkAction( btn ) {
		var row = btn.closest( 'tr[data-link]' );
		var id = parseInt( row.getAttribute( 'data-link' ), 10 );
		var act = btn.getAttribute( 'data-lekhana-lact' );
		current = row;
		if ( 'recheck' === act ) {
			busy( btn, true );
			api( 'links/check', { id: id } ).then( function ( r ) {
				var b = row.querySelector( '.lekhana-lstatus' );
				if ( b ) {
					b.textContent = r.label;
					b.className = 'lekhana-badge lekhana-lstatus ' + ( r.broken ? 'lekhana-badge--bad' : ( r.status > 0 && r.status < 400 ? 'lekhana-badge--ok' : 'lekhana-badge--warn' ) );
				}
				toast( r.label, r.broken );
			} ).catch( function ( e ) {
				toast( e.message || t.error, true );
			} ).then( function () {
				busy( btn, false );
			} );
		} else if ( 'replace' === act ) {
			var m = document.getElementById( 'lekhana-replace-url' );
			m.querySelector( '.lekhana-replace-old' ).textContent = row.getAttribute( 'data-url' );
			var inp = m.querySelector( '#lekhana-replace-new' );
			inp.value = row.getAttribute( 'data-url' );
			m.classList.add( 'is-open' );
			inp.focus();
			inp.select();
		} else if ( 'unlink' === act ) {
			var u = document.getElementById( 'lekhana-unlink' );
			u.querySelector( '.lekhana-unlink-url' ).textContent = row.getAttribute( 'data-url' );
			u.classList.add( 'is-open' );
		}
	}

	function closeModals() {
		document.querySelectorAll( '.lekhana-modal.is-open' ).forEach( function ( m ) {
			m.classList.remove( 'is-open' );
		} );
	}

	function removeRows( url ) {
		document.querySelectorAll( 'tr[data-link]' ).forEach( function ( r ) {
			if ( r.getAttribute( 'data-url' ) === url ) {
				r.classList.add( 'is-gone' );
				setTimeout( function () {
					r.remove();
				}, 300 );
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var b;
		if ( ( b = e.target.closest( '[data-lekhana-factcheck]' ) ) ) {
			e.preventDefault();
			factCheck( [ parseInt( b.getAttribute( 'data-lekhana-factcheck' ), 10 ) ], !! b.getAttribute( 'data-undo' ), b );
		} else if ( ( b = e.target.closest( '[data-lekhana-hrefresh]' ) ) ) {
			e.preventDefault();
			refresh( parseInt( b.getAttribute( 'data-lekhana-hrefresh' ), 10 ), b );
		} else if ( ( b = e.target.closest( '[data-lekhana-details]' ) ) ) {
			var row = b.closest( 'tr' ), next = row && row.nextElementSibling;
			if ( next && next.classList.contains( 'lekhana-htable__details' ) ) {
				next.hidden = ! next.hidden;
				b.setAttribute( 'aria-expanded', next.hidden ? 'false' : 'true' );
			}
		} else if ( ( b = e.target.closest( '[data-lekhana-bulk]' ) ) ) {
			var ids = selectedIds();
			if ( ! ids.length ) {
				toast( t.pickPosts, true );
				return;
			}
			if ( 'factcheck' === b.getAttribute( 'data-lekhana-bulk' ) ) {
				factCheck( ids, false, b );
			} else {
				busy( b, true );
				ids.reduce( function ( p, id ) {
					return p.then( function () {
						return refresh( id );
					} );
				}, Promise.resolve() ).then( function () {
					busy( b, false );
					toast( t.recalcd );
				} );
			}
		} else if ( ( b = e.target.closest( '[data-lekhana-recalc]' ) ) ) {
			recalcAll( b );
		} else if ( ( b = e.target.closest( '[data-lekhana-linkcheck]' ) ) ) {
			checkLinks( b );
		} else if ( ( b = e.target.closest( '[data-lekhana-lact]' ) ) ) {
			linkAction( b );
		} else if ( ( b = e.target.closest( '[data-lekhana-replace-go]' ) ) ) {
			var nu = document.getElementById( 'lekhana-replace-new' ).value.trim();
			if ( ! nu || ! current ) {
				toast( t.newUrl, true );
				return;
			}
			busy( b, true );
			var oldUrl = current.getAttribute( 'data-url' );
			api( 'links/replace', { id: parseInt( current.getAttribute( 'data-link' ), 10 ), 'new': nu } ).then( function ( r ) {
				toast( r.message );
				closeModals();
				removeRows( oldUrl );
			} ).catch( function ( err ) {
				toast( err.message || t.error, true );
			} ).then( function () {
				busy( b, false );
			} );
		} else if ( ( b = e.target.closest( '[data-lekhana-unlink-go]' ) ) ) {
			if ( ! current ) {
				return;
			}
			var all = 'all' === b.getAttribute( 'data-lekhana-unlink-go' );
			var url = current.getAttribute( 'data-url' );
			var row2 = current;
			busy( b, true );
			api( 'links/unlink', { id: parseInt( current.getAttribute( 'data-link' ), 10 ), all: all ? 1 : 0 } ).then( function ( r ) {
				toast( r.message );
				closeModals();
				if ( all ) {
					removeRows( url );
				} else {
					row2.classList.add( 'is-gone' );
					setTimeout( function () {
						row2.remove();
					}, 300 );
				}
			} ).catch( function ( err ) {
				toast( err.message || t.error, true );
			} ).then( function () {
				busy( b, false );
			} );
		} else if ( e.target.closest( '[data-lekhana-close]' ) || ( e.target.classList && e.target.classList.contains( 'lekhana-modal' ) ) ) {
			if ( ! window.lekhana || ! window.lekhana.modal ) {
				closeModals();
			}
		}
	} );

	document.addEventListener( 'change', function ( e ) {
		if ( e.target.matches && e.target.matches( '[data-lekhana-all]' ) ) {
			var on = e.target.checked;
			document.querySelectorAll( '.lekhana-htable tbody input[type=checkbox]' ).forEach( function ( c ) {
				c.checked = on;
			} );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Enter' === e.key && e.target.id === 'lekhana-replace-new' ) {
			e.preventDefault();
			var go = document.querySelector( '[data-lekhana-replace-go]' );
			if ( go ) {
				go.click();
			}
		}
	} );

	// Block editor: refresh the box a moment after each save.
	if ( window.wp && window.wp.data && window.wp.data.select && document.querySelector( '[data-lekhana-hbox]' ) ) {
		var wasSaving = false;
		window.wp.data.subscribe( function () {
			var ed = window.wp.data.select( 'core/editor' );
			if ( ! ed || ! ed.isSavingPost ) {
				return;
			}
			var saving = ed.isSavingPost() && ! ed.isAutosavingPost();
			if ( wasSaving && ! saving ) {
				var box = document.querySelector( '[data-lekhana-hbox]' );
				if ( box ) {
					setTimeout( function () {
						refresh( parseInt( box.getAttribute( 'data-lekhana-hbox' ), 10 ) );
					}, 1200 );
				}
			}
			wasSaving = saving;
		} );
	}
}() );
