/* Lekhana Blogger Pro – co-authors box in the editor, author profiles and bulk author assignment. */
( function () {
	'use strict';
	var cfg = window.lkbpEd || {};
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
		return s;
	};
	var sprintf = ( window.wp && wp.i18n ) ? wp.i18n.sprintf : function ( s ) {
		return s;
	};
	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } };
		if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( cfg.rest + path, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( b ) {
				if ( ! r.ok ) {
					throw new Error( b && b.message ? b.message : 'HTTP ' + r.status );
				}
				return b;
			} );
		} );
	}
	function toast( t, bad ) {
		if ( window.lekhana && window.lekhana.toast ) {
			window.lekhana.toast( t, bad );
		} else if ( bad ) {
			window.alert( t ); // eslint-disable-line no-alert
		}
	}

	// ---- Co-authors box (classic and block editor) ----------------------------------------------
	function coauthorBox( box ) {
		if ( box.getAttribute( 'data-ready' ) ) {
			return;
		}
		box.setAttribute( 'data-ready', '1' );
		var users = JSON.parse( box.getAttribute( 'data-users' ) || '[]' );
		var hidden = box.querySelector( 'input[type=hidden]' );
		var chips = box.querySelector( '.lkbp-user-chips' );
		var input = box.querySelector( 'input[type=search]' );
		var list = box.querySelector( '.lkbp-user-results' );
		var t = null;
		function draw() {
			hidden.value = users.map( function ( u ) {
				return u.id;
			} ).join( ',' );
			chips.innerHTML = users.map( function ( u ) {
				return '<span class="lkbp-chip"><img src="' + esc( u.avatar ) + '" alt="" width="18" height="18" style="border-radius:50%" /> ' + esc( u.name ) +
					' <button type="button" data-id="' + u.id + '" aria-label="' + esc( sprintf( __( 'Remove %s', 'lekhana-blogger-pro' ), u.name ) ) + '">&times;</button></span>';
			} ).join( '' );
			// Let the block editor know the meta box changed, so "Save" saves it.
			if ( window.wp && wp.data && wp.data.dispatch( 'core/editor' ) ) {
				try {
					wp.data.dispatch( 'core/editor' ).editPost( { meta: { _lkbp_coauthors: users.map( function ( u ) {
						return u.id;
					} ) } } );
				} catch ( e ) { /* Classic editor. */ }
			}
		}
		function search() {
			api( 'authors/users?search=' + encodeURIComponent( input.value.trim() ) ).then( function ( res ) {
				var have = users.map( function ( u ) {
					return u.id;
				} );
				list.innerHTML = res.users.filter( function ( u ) {
					return have.indexOf( u.id ) === -1;
				} ).map( function ( u ) {
					return '<li tabindex="0" data-id="' + u.id + '"><img src="' + esc( u.avatar ) + '" alt="" /> ' + esc( u.name ) + '</li>';
				} ).join( '' );
				list._users = res.users;
			} ).catch( function () {} );
		}
		function add( li ) {
			var id = +li.getAttribute( 'data-id' );
			( list._users || [] ).forEach( function ( u ) {
				if ( u.id === id ) {
					users.push( u );
				}
			} );
			list.innerHTML = '';
			input.value = '';
			draw();
		}
		input.addEventListener( 'input', function () {
			clearTimeout( t );
			t = setTimeout( search, 200 );
		} );
		input.addEventListener( 'focus', search );
		input.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' ) {
				e.preventDefault();
				var first = list.querySelector( 'li[data-id]' );
				if ( first ) {
					add( first );
				}
			}
		} );
		list.addEventListener( 'click', function ( e ) {
			var li = e.target.closest( 'li[data-id]' );
			if ( li ) {
				add( li );
			}
		} );
		list.addEventListener( 'keydown', function ( e ) {
			var li = e.target.closest( 'li[data-id]' );
			if ( li && e.key === 'Enter' ) {
				e.preventDefault();
				add( li );
			}
		} );
		chips.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button[data-id]' );
			if ( b ) {
				users = users.filter( function ( u ) {
					return u.id !== +b.getAttribute( 'data-id' );
				} );
				draw();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! box.contains( e.target ) ) {
				list.innerHTML = '';
			}
		} );
		hidden.value = users.map( function ( u ) {
			return u.id;
		} ).join( ',' );
		chips.innerHTML = '';
		users.forEach( function () {} );
		// Initial draw without touching the editor state.
		chips.innerHTML = users.map( function ( u ) {
			return '<span class="lkbp-chip"><img src="' + esc( u.avatar ) + '" alt="" width="18" height="18" style="border-radius:50%" /> ' + esc( u.name ) +
				' <button type="button" data-id="' + u.id + '" aria-label="' + esc( sprintf( __( 'Remove %s', 'lekhana-blogger-pro' ), u.name ) ) + '">&times;</button></span>';
		} ).join( '' );
	}
	function bootBoxes() {
		document.querySelectorAll( '#lkbp-coauthors .lkbp-user-pick' ).forEach( coauthorBox );
	}
	bootBoxes();
	var tries = 0;
	var iv = setInterval( function () {
		bootBoxes();
		if ( ++tries > 20 ) {
			clearInterval( iv );
		}
	}, 500 );

	// ---- Author profile modal (Authors screen) --------------------------------------------------
	var pm = document.getElementById( 'lkbp-profile-modal' );
	if ( pm && window.lekhana ) {
		var form = pm.querySelector( 'form' );
		var userId = 0;
		var social = pm.querySelector( '.lkbp-pf-social' );
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.lkbp-edit-profile' );
			if ( ! b ) {
				return;
			}
			userId = +b.getAttribute( 'data-user' );
			api( 'authors/profile/' + userId ).then( function ( res ) {
				var p = res.profile;
				pm.querySelector( 'h2' ).textContent = p.name;
				form.elements.job.value = p.job;
				form.elements.bio.value = p.bio;
				form.elements.photo.value = p.photo || '';
				pm.querySelector( '.lkbp-pf-photo' ).src = p.photoUrl || p.avatar;
				pm._avatar = p.avatar;
				social.innerHTML = Object.keys( cfg.networks ).map( function ( k ) {
					return '<p style="margin:0"><label class="lekhana-label" for="lkbp-pf-' + k + '">' + esc( cfg.networks[ k ] ) + '</label><br /><input type="url" class="widefat" id="lkbp-pf-' + k + '" data-net="' + k + '" value="' + esc( p.social[ k ] || '' ) + '" placeholder="https://" /></p>';
				} ).join( '' );
				window.lekhana.modal( 'lkbp-profile-modal' );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} );
		} );
		pm.querySelector( '.lkbp-pf-pick' ).addEventListener( 'click', function () {
			var frame = wp.media( { title: __( 'Author photo', 'lekhana-blogger-pro' ), library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				form.elements.photo.value = a.id;
				pm.querySelector( '.lkbp-pf-photo' ).src = ( a.sizes && a.sizes.thumbnail ) ? a.sizes.thumbnail.url : a.url;
			} );
			frame.open();
		} );
		pm.querySelector( '.lkbp-pf-clear' ).addEventListener( 'click', function () {
			form.elements.photo.value = '';
			pm.querySelector( '.lkbp-pf-photo' ).src = pm._avatar || '';
		} );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var s = {};
			social.querySelectorAll( 'input[data-net]' ).forEach( function ( i ) {
				s[ i.getAttribute( 'data-net' ) ] = i.value.trim();
			} );
			api( 'authors/profile/' + userId, {
				job: form.elements.job.value,
				bio: form.elements.bio.value,
				photo: form.elements.photo.value,
				social: s,
			} ).then( function ( res ) {
				window.lekhana.modal( 'lkbp-profile-modal', false );
				var row = document.querySelector( 'tr[data-user="' + userId + '"]' );
				if ( row ) {
					var job = row.querySelector( '.lkbp-job' );
					if ( job && res.profile.job ) {
						job.textContent = res.profile.job;
					}
					var img = row.querySelector( 'img' );
					if ( img && res.profile.photoUrl ) {
						img.src = res.profile.photoUrl;
						img.removeAttribute( 'srcset' );
					}
				}
				toast( __( 'Profile saved.', 'lekhana-blogger-pro' ) );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} );
		} );
	}

	// ---- Assign authors in bulk -----------------------------------------------------------------
	var as = document.querySelector( '.lkbp-assign' );
	if ( as ) {
		var state = { page: 1, pages: 1, total: 0, filters: {}, selected: {} };
		var rows = as.querySelector( '.lkbp-as-rows' );
		var applyBtn = as.querySelector( '.lkbp-as-apply' );
		var allMatching = as.querySelector( '.lkbp-as-all-matching' );
		var qs = function ( o ) {
			return Object.keys( o ).filter( function ( k ) {
				return o[ k ] !== '' && o[ k ] != null;
			} ).map( function ( k ) {
				return encodeURIComponent( k ) + '=' + encodeURIComponent( o[ k ] );
			} ).join( '&' );
		};
		var refreshApply = function () {
			var n = Object.keys( state.selected ).length;
			applyBtn.disabled = ! n && ! allMatching.checked;
			applyBtn.textContent = allMatching.checked ? sprintf( 1 === state.total ? __( 'Apply to %d post', 'lekhana-blogger-pro' ) : __( 'Apply to %d posts', 'lekhana-blogger-pro' ), state.total ) :
				n ? sprintf( __( 'Apply to %d selected', 'lekhana-blogger-pro' ), n ) : __( 'Apply to selected', 'lekhana-blogger-pro' );
		};
		var load = function () {
			var f = Object.assign( { page: state.page }, state.filters );
			rows.innerHTML = '<tr><td colspan="5"><span class="lekhana-spinner"></span></td></tr>';
			api( 'authors/posts?' + qs( f ) ).then( function ( res ) {
				state.pages = res.pages || 1;
				state.total = res.total;
				as.querySelector( '.lkbp-as-total' ).textContent = res.total;
				as.querySelector( '.lkbp-as-page' ).textContent = sprintf( __( 'Page %1$d of %2$d', 'lekhana-blogger-pro' ), state.page, Math.max( 1, state.pages ) );
				rows.innerHTML = res.posts.map( function ( p ) {
					return '<tr><td><input type="checkbox" value="' + p.id + '"' + ( state.selected[ p.id ] ? ' checked' : '' ) + ( p.canEdit ? '' : ' disabled' ) + ' aria-label="' + esc( p.title ) + '" /></td>' +
						'<td>' + esc( p.title ) + '</td><td>' + esc( p.author ) + '</td><td>' + ( p.coauthors.length ? esc( p.coauthors.join( ', ' ) ) : '<span class="lekhana-muted">–</span>' ) + '</td>' +
						'<td><span class="lekhana-badge" style="background:' + esc( p.color ) + '22;color:' + esc( p.color ) + '">' + esc( p.status ) + '</span></td></tr>';
				} ).join( '' ) || '<tr><td colspan="5" class="lekhana-empty">' + esc( __( 'No posts match.', 'lekhana-blogger-pro' ) ) + '</td></tr>';
				as.querySelector( '.lkbp-as-check-all' ).checked = false;
				refreshApply();
			} ).catch( function ( err ) {
				toast( err.message, true );
			} );
		};
		rows.addEventListener( 'change', function ( e ) {
			if ( e.target.type === 'checkbox' ) {
				if ( e.target.checked ) {
					state.selected[ e.target.value ] = 1;
				} else {
					delete state.selected[ e.target.value ];
				}
				refreshApply();
			}
		} );
		as.querySelector( '.lkbp-as-check-all' ).addEventListener( 'change', function () {
			var on = this.checked;
			rows.querySelectorAll( 'input[type=checkbox]:not(:disabled)' ).forEach( function ( c ) {
				c.checked = on;
				if ( on ) {
					state.selected[ c.value ] = 1;
				} else {
					delete state.selected[ c.value ];
				}
			} );
			refreshApply();
		} );
		allMatching.addEventListener( 'change', refreshApply );
		var timer = null;
		as.querySelectorAll( '[data-filter], [data-f]' ).forEach( function ( el ) {
			el.addEventListener( el.type === 'search' ? 'input' : 'change', function () {
				state.filters[ el.getAttribute( 'data-filter' ) || el.getAttribute( 'data-f' ) ] = el.value;
				state.page = 1;
				clearTimeout( timer );
				timer = setTimeout( load, el.type === 'search' ? 300 : 0 );
			} );
		} );
		as.querySelector( '.lkbp-as-pager' ).addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-page]' );
			if ( ! b ) {
				return;
			}
			state.page = Math.min( state.pages, Math.max( 1, state.page + ( b.getAttribute( 'data-page' ) === 'next' ? 1 : -1 ) ) );
			load();
		} );
		applyBtn.addEventListener( 'click', function () {
			var action = as.querySelector( '#lkbp-as-action' ).value;
			var user = as.querySelector( '#lkbp-as-user' ).value;
			var getIds = allMatching.checked ? api( 'authors/posts?' + qs( Object.assign( { ids_only: 1 }, state.filters ) ) ).then( function ( r ) {
				return r.ids;
			} ) : Promise.resolve( Object.keys( state.selected ).map( Number ) );
			getIds.then( function ( ids ) {
				if ( ! ids.length || ! window.confirm( sprintf( __( 'Change the authors of %d posts?', 'lekhana-blogger-pro' ), ids.length ) ) ) { // eslint-disable-line no-alert
					return;
				}
				var bar = as.querySelector( '.lkbp-as-progress' );
				var txt = as.querySelector( '.lkbp-as-progress-text' );
				bar.hidden = false;
				applyBtn.disabled = true;
				var done = 0, changed = 0, size = 25;
				var next = function () {
					if ( done >= ids.length ) {
						txt.textContent = sprintf( __( 'Done. %d posts changed.', 'lekhana-blogger-pro' ), changed );
						toast( sprintf( __( 'Done. %d posts changed.', 'lekhana-blogger-pro' ), changed ) );
						state.selected = {};
						allMatching.checked = false;
						load();
						return;
					}
					var batch = ids.slice( done, done + size );
					api( 'authors/assign', { ids: batch, action: action, user: user } ).then( function ( r ) {
						done += batch.length;
						changed += r.changed;
						bar.querySelector( 'span' ).style.width = Math.round( 100 * done / ids.length ) + '%';
						txt.textContent = sprintf( __( '%1$d of %2$d posts…', 'lekhana-blogger-pro' ), done, ids.length );
						next();
					} ).catch( function ( err ) {
						toast( err.message, true );
						txt.textContent = err.message;
						refreshApply();
					} );
				};
				next();
			} );
		} );
		load();
	}
	// Posts manager: "Add a co-author" / "Remove a co-author" bulk actions ask for a person first.
	document.addEventListener( 'lekhana:bulk', function ( e ) {
		var d = e.detail || {};
		if ( 'lkbp_coauthor_add' !== d.action && 'lkbp_coauthor_remove' !== d.action ) {
			return;
		}
		var box = document.getElementById( 'lkbp-bulk-coauthor' );
		if ( ! box || ! window.lekhana || ! window.lekhana.modal ) {
			return;
		}
		e.preventDefault();
		var form = box.querySelector( 'form' );
		box.querySelector( '.lkbp-bc-title' ).textContent = d.label;
		box.querySelector( '.lkbp-bc-count' ).textContent = sprintf( 1 === d.count ? __( '%d post selected', 'lekhana-blogger-pro' ) : __( '%d posts selected', 'lekhana-blogger-pro' ), d.count );
		form.onsubmit = function ( ev ) {
			ev.preventDefault();
			var user = parseInt( form.user.value, 10 );
			if ( ! user ) {
				form.user.focus();
				return;
			}
			window.lekhana.modal( 'lkbp-bulk-coauthor', false );
			d.run( { user: user } );
		};
		window.lekhana.modal( 'lkbp-bulk-coauthor' );
		form.user.focus();
	} );
}() );
