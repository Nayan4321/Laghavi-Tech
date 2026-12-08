/* Lekhana Blogger Pro – editorial notes widget (editor box and board cards). window.lkbpNotes.mount( el, postId, onCount ). */
( function () {
	'use strict';
	var cfg = window.lkbpNotesCfg || {};
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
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
	function say( text, bad ) {
		if ( window.lekhana && window.lekhana.toast ) {
			window.lekhana.toast( text, bad );
		} else if ( bad ) {
			window.alert( text ); // eslint-disable-line no-alert
		}
	}

	// @mention autocomplete on a textarea.
	function mentions( ta ) {
		var list = document.createElement( 'ul' );
		list.className = 'lkbp-mention-list';
		list.hidden = true;
		list.setAttribute( 'role', 'listbox' );
		document.body.appendChild( list );
		var users = [], active = 0, start = -1, timer = null;
		function close() {
			list.hidden = true;
			start = -1;
		}
		function pick( u ) {
			var v = ta.value, pos = ta.selectionStart;
			ta.value = v.slice( 0, start ) + '@' + u.login + ' ' + v.slice( pos );
			var p = start + u.login.length + 2;
			ta.setSelectionRange( p, p );
			close();
			ta.focus();
		}
		function draw() {
			if ( ! users.length ) {
				close();
				return;
			}
			list.innerHTML = users.map( function ( u, i ) {
				return '<li role="option" data-i="' + i + '" class="' + ( i === active ? 'is-active' : '' ) + '"><img src="' + esc( u.avatar ) + '" alt="" /> <span><b>' + esc( u.name ) + '</b> <small>@' + esc( u.login ) + '</small></span></li>';
			} ).join( '' );
			var r = ta.getBoundingClientRect();
			list.style.left = ( r.left + window.scrollX ) + 'px';
			list.style.top = ( r.bottom + window.scrollY + 2 ) + 'px';
			list.hidden = false;
		}
		ta.addEventListener( 'input', function () {
			var before = ta.value.slice( 0, ta.selectionStart );
			var mm = /(^|[^\w@])@([\w.-]{0,30})$/.exec( before );
			if ( ! mm ) {
				close();
				return;
			}
			start = before.length - mm[ 2 ].length - 1;
			clearTimeout( timer );
			timer = setTimeout( function () {
				api( 'notes/users?search=' + encodeURIComponent( mm[ 2 ] ) ).then( function ( res ) {
					users = res.users || [];
					active = 0;
					draw();
				} ).catch( close );
			}, 150 );
		} );
		ta.addEventListener( 'keydown', function ( e ) {
			if ( list.hidden ) {
				return;
			}
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				active = ( active + ( e.key === 'ArrowDown' ? 1 : users.length - 1 ) ) % users.length;
				draw();
			} else if ( e.key === 'Enter' || e.key === 'Tab' ) {
				e.preventDefault();
				pick( users[ active ] );
			} else if ( e.key === 'Escape' ) {
				e.stopPropagation();
				close();
			}
		} );
		ta.addEventListener( 'blur', function () {
			setTimeout( close, 150 );
		} );
		list.addEventListener( 'mousedown', function ( e ) {
			var li = e.target.closest( 'li' );
			if ( li ) {
				e.preventDefault();
				pick( users[ +li.getAttribute( 'data-i' ) ] );
			}
		} );
	}

	function mount( el, postId, onCount ) {
		el.setAttribute( 'data-post', postId );
		el.innerHTML = '<div class="lkbp-notes-list"><span class="lkbp-spinner"></span></div>' +
			'<div class="lkbp-note-form"><label class="screen-reader-text" for="lkbp-note-' + postId + '">' + esc( __( 'New note', 'lekhana-blogger-pro' ) ) + '</label>' +
			'<textarea id="lkbp-note-' + postId + '" rows="3" placeholder="' + esc( __( 'Write a note… (@name to mention)', 'lekhana-blogger-pro' ) ) + '"></textarea>' +
			'<p style="margin:6px 0 0;display:flex;gap:8px;align-items:center"><button type="button" class="button lkbp-note-add">' + esc( __( 'Add note', 'lekhana-blogger-pro' ) ) + '</button>' +
			'<label style="font-size:12px"><input type="checkbox" class="lkbp-show-resolved" /> ' + esc( __( 'Show resolved', 'lekhana-blogger-pro' ) ) + '</label></p></div>';
		var listEl = el.querySelector( '.lkbp-notes-list' );
		var form = el.querySelector( '.lkbp-note-form' );
		var ta = form.querySelector( 'textarea' );
		var showResolved = form.querySelector( '.lkbp-show-resolved' );
		var notes = [];
		mentions( ta );

		function draw( res ) {
			notes = res.notes || [];
			if ( onCount ) {
				onCount( res.open || 0 );
			}
			var shown = notes.filter( function ( n ) {
				return showResolved.checked || ! n.resolved;
			} );
			var hidden = notes.length - shown.length;
			listEl.innerHTML = shown.map( function ( n ) {
				return '<div class="lkbp-note' + ( n.resolved ? ' is-resolved' : '' ) + '" data-id="' + esc( n.id ) + '">' +
					'<div class="lkbp-note__head"><img src="' + esc( n.avatar ) + '" alt="" /><b>' + esc( n.name ) + '</b><span title="' + esc( n.time ) + '">' + esc( n.ago ) + '</span></div>' +
					'<div class="lkbp-note__text">' + n.html + '</div>' +
					'<div class="lkbp-note__actions"><button type="button" data-act="resolve">' + esc( n.resolved ? __( 'Reopen', 'lekhana-blogger-pro' ) : __( 'Resolve', 'lekhana-blogger-pro' ) ) + '</button>' +
					( n.canDelete ? '<button type="button" data-act="delete" class="is-danger">' + esc( __( 'Delete', 'lekhana-blogger-pro' ) ) + '</button>' : '' ) +
					( n.resolved && n.resolvedBy ? '<span class="description">' + esc( __( 'Resolved by', 'lekhana-blogger-pro' ) + ' ' + n.resolvedBy ) + '</span>' : '' ) +
					'</div></div>';
			} ).join( '' ) || '<p class="description">' + esc( __( 'No open notes.', 'lekhana-blogger-pro' ) ) + '</p>';
			if ( hidden && ! showResolved.checked ) {
				listEl.insertAdjacentHTML( 'beforeend', '<p class="description">' + esc( hidden + ' ' + __( 'resolved', 'lekhana-blogger-pro' ) ) + '</p>' );
			}
		}
		function load() {
			api( 'notes/' + postId ).then( draw ).catch( function ( err ) {
				listEl.innerHTML = '<p class="description">' + esc( err.message ) + '</p>';
			} );
		}
		function submit() {
			var text = ta.value.trim();
			if ( ! text ) {
				ta.focus();
				return;
			}
			var btn = form.querySelector( '.lkbp-note-add' );
			btn.disabled = true;
			api( 'notes/' + postId, { text: text } ).then( function ( res ) {
				ta.value = '';
				draw( res );
				say( __( 'Note added.', 'lekhana-blogger-pro' ) );
			} ).catch( function ( err ) {
				say( err.message, true );
			} ).then( function () {
				btn.disabled = false;
			} );
		}
		form.querySelector( '.lkbp-note-add' ).addEventListener( 'click', submit );
		// The classic editor wraps the box in the post form: Ctrl+Enter adds the note instead of saving the post.
		ta.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && ( e.ctrlKey || e.metaKey ) ) {
				e.preventDefault();
				submit();
			}
		} );
		showResolved.addEventListener( 'change', function () {
			draw( { notes: notes, open: notes.filter( function ( n ) {
				return ! n.resolved;
			} ).length } );
		} );
		listEl.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-act]' );
			if ( ! b ) {
				return;
			}
			var id = b.closest( '.lkbp-note' ).getAttribute( 'data-id' );
			var n = notes.filter( function ( x ) {
				return x.id === id;
			} )[ 0 ];
			if ( b.getAttribute( 'data-act' ) === 'delete' ) {
				if ( ! window.confirm( __( 'Delete this note?', 'lekhana-blogger-pro' ) ) ) { // eslint-disable-line no-alert
					return;
				}
				api( 'notes/' + postId + '/' + id, null, 'DELETE' ).then( draw ).catch( function ( err ) {
					say( err.message, true );
				} );
			} else {
				api( 'notes/' + postId + '/' + id, { resolved: ! n.resolved } ).then( draw ).catch( function ( err ) {
					say( err.message, true );
				} );
			}
		} );
		load();
	}

	window.lkbpNotes = { mount: mount };

	// Editor boxes.
	function boot() {
		document.querySelectorAll( '#lkbp-notes .lkbp-notes-mount[data-post]' ).forEach( function ( el ) {
			if ( ! el.getAttribute( 'data-mounted' ) ) {
				el.setAttribute( 'data-mounted', '1' );
				mount( el, +el.getAttribute( 'data-post' ) );
			}
		} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
	// The block editor adds meta boxes a little later.
	var tries = 0;
	var iv = setInterval( function () {
		boot();
		if ( ++tries > 20 ) {
			clearInterval( iv );
		}
	}, 500 );
}() );
