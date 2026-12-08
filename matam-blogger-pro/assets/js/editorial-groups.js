/* Matam Blogger Pro – Series and collections screen: create groups, add posts, drag to order. */
( function () {
	'use strict';
	var cfg = window.mtbpGroups;
	var wrap = document.querySelector( '.mtbp-groups-wrap' );
	if ( ! cfg || ! wrap || ! window.matam ) {
		return;
	}
	var __ = ( window.wp && wp.i18n ) ? wp.i18n.__ : function ( s ) {
		return s;
	};
	var sprintf = ( window.wp && wp.i18n ) ? wp.i18n.sprintf : function ( s ) {
		return s;
	};
	var m = window.matam;
	var groups = [], type = '', current = null, posts = [], dirty = false;
	var listEl = wrap.querySelector( '.mtbp-group-items' );
	var edit = wrap.querySelector( '.mtbp-group-edit' );
	var empty = wrap.querySelector( '.mtbp-group-empty' );
	var postsEl = wrap.querySelector( '.mtbp-ge-posts' );
	var search = wrap.querySelector( '#mtbp-ge-search' );
	var results = wrap.querySelector( '.mtbp-ge-results' );

	function api( path, data, method ) {
		return m.api( cfg.rest + path, data, method );
	}

	function loadGroups( select ) {
		return api( 'groups' ).then( function ( res ) {
			groups = res.groups || [];
			drawGroups();
			if ( select ) {
				openGroup( select );
			}
		} ).catch( function ( e ) {
			m.toast( e.message, true );
		} );
	}

	function drawGroups() {
		var shown = groups.filter( function ( g ) {
			return ! type || g.type === type;
		} );
		listEl.innerHTML = shown.map( function ( g ) {
			return '<li><button type="button" data-id="' + g.id + '" class="' + ( current && current.id === g.id ? 'is-active' : '' ) + '">' +
				'<span class="mtbp-group-name">' + m.esc( g.name ) + '</span><span class="matam-badge">' + m.esc( cfg.types[ g.type ] ) + '</span><span class="matam-muted">' + g.count + '</span></button></li>';
		} ).join( '' ) || '<li class="matam-muted" style="padding:8px">' + m.esc( __( 'No groups yet.', 'matam-blogger-pro' ) ) + '</li>';
	}

	function openGroup( id ) {
		if ( dirty && ! window.confirm( __( 'You have unsaved changes in this group. Leave without saving?', 'matam-blogger-pro' ) ) ) {
			return;
		}
		api( 'groups/' + id ).then( function ( res ) {
			current = res.group;
			posts = res.posts;
			dirty = false;
			empty.hidden = true;
			edit.hidden = false;
			edit.querySelector( '#mtbp-ge-name' ).value = current.name;
			edit.querySelector( '#mtbp-ge-type' ).value = current.type;
			edit.querySelector( '#mtbp-ge-desc' ).value = current.description || '';
			edit.querySelector( '.mtbp-ge-view' ).href = current.link;
			drawPosts();
			drawGroups();
		} ).catch( function ( e ) {
			m.toast( e.message, true );
		} );
	}

	function drawPosts() {
		var series = edit.querySelector( '#mtbp-ge-type' ).value === 'series';
		postsEl.innerHTML = posts.map( function ( p, i ) {
			return '<li class="mtbp-sort-item" data-id="' + p.id + '">' +
				'<span class="mtbp-grip" aria-hidden="true">⠿</span>' +
				( series ? '<span class="mtbp-sort-item__num">' + m.esc( sprintf( __( 'Part %d', 'matam-blogger-pro' ), i + 1 ) ) + '</span>' : '' ) +
				'<span class="mtbp-sort-item__title"><a href="' + m.esc( p.edit ) + '">' + m.esc( p.title ) + '</a> <span class="matam-badge" style="background:' + m.esc( p.color ) + '22;color:' + m.esc( p.color ) + '">' + m.esc( p.status ) + '</span></span>' +
				'<span class="matam-muted">' + m.esc( p.date ) + '</span>' +
				'<button type="button" class="button-link mtbp-ge-up" aria-label="' + m.esc( __( 'Move up', 'matam-blogger-pro' ) ) + '">↑</button>' +
				'<button type="button" class="button-link mtbp-ge-down" aria-label="' + m.esc( __( 'Move down', 'matam-blogger-pro' ) ) + '">↓</button>' +
				'<button type="button" class="button-link mtbp-ge-remove">' + m.esc( __( 'Remove', 'matam-blogger-pro' ) ) + '</button>' +
				'</li>';
		} ).join( '' ) || '<li class="matam-muted">' + m.esc( __( 'No posts yet. Search below to add some.', 'matam-blogger-pro' ) ) + '</li>';
		edit.querySelector( '.mtbp-ge-count' ).textContent = posts.length ? '(' + posts.length + ')' : '';
	}

	function syncFromDom() {
		var byId = {};
		posts.forEach( function ( p ) {
			byId[ p.id ] = p;
		} );
		posts = Array.prototype.map.call( postsEl.querySelectorAll( '.mtbp-sort-item' ), function ( li ) {
			return byId[ +li.getAttribute( 'data-id' ) ];
		} );
		dirty = true;
		drawPosts();
	}

	window.mtbpDrag( {
		root: postsEl,
		items: '.mtbp-sort-item',
		zones: '.mtbp-ge-posts',
		sortable: true,
		onDrop: function ( d ) {
			postsEl.insertBefore( d.item, d.before );
			syncFromDom();
		},
	} );

	postsEl.addEventListener( 'click', function ( e ) {
		var li = e.target.closest( '.mtbp-sort-item' );
		if ( ! li ) {
			return;
		}
		if ( e.target.closest( '.mtbp-ge-remove' ) ) {
			li.remove();
			syncFromDom();
		} else if ( e.target.closest( '.mtbp-ge-up' ) && li.previousElementSibling ) {
			postsEl.insertBefore( li, li.previousElementSibling );
			syncFromDom();
		} else if ( e.target.closest( '.mtbp-ge-down' ) && li.nextElementSibling ) {
			postsEl.insertBefore( li.nextElementSibling, li );
			syncFromDom();
		}
	} );
	edit.querySelector( '#mtbp-ge-type' ).addEventListener( 'change', function () {
		dirty = true;
		drawPosts();
	} );
	edit.querySelectorAll( '#mtbp-ge-name, #mtbp-ge-desc' ).forEach( function ( el ) {
		el.addEventListener( 'input', function () {
			dirty = true;
		} );
	} );

	// Adding posts.
	var t = null;
	function find() {
		api( 'groups/find-posts?search=' + encodeURIComponent( search.value.trim() ) ).then( function ( res ) {
			var have = posts.map( function ( p ) {
				return p.id;
			} );
			results.innerHTML = res.posts.filter( function ( p ) {
				return have.indexOf( p.id ) === -1;
			} ).map( function ( p ) {
				return '<li tabindex="0" role="option" data-id="' + p.id + '">+ ' + m.esc( p.title ) + ' <span class="matam-muted">' + m.esc( p.status ) + '</span></li>';
			} ).join( '' ) || '<li class="matam-muted">' + m.esc( __( 'No posts found.', 'matam-blogger-pro' ) ) + '</li>';
			results._posts = res.posts;
		} );
	}
	search.addEventListener( 'input', function () {
		clearTimeout( t );
		t = setTimeout( find, 250 );
	} );
	search.addEventListener( 'focus', find );
	function addFrom( li ) {
		var id = +li.getAttribute( 'data-id' );
		( results._posts || [] ).forEach( function ( p ) {
			if ( p.id === id ) {
				posts.push( p );
			}
		} );
		dirty = true;
		drawPosts();
		li.remove();
	}
	results.addEventListener( 'click', function ( e ) {
		var li = e.target.closest( 'li[data-id]' );
		if ( li ) {
			addFrom( li );
		}
	} );
	results.addEventListener( 'keydown', function ( e ) {
		var li = e.target.closest( 'li[data-id]' );
		if ( li && e.key === 'Enter' ) {
			addFrom( li );
		}
	} );

	edit.querySelector( '.mtbp-ge-save' ).addEventListener( 'click', function () {
		var btn = this;
		btn.disabled = true;
		api( 'groups/' + current.id, {
			name: edit.querySelector( '#mtbp-ge-name' ).value,
			type: edit.querySelector( '#mtbp-ge-type' ).value,
			description: edit.querySelector( '#mtbp-ge-desc' ).value,
			posts: posts.map( function ( p ) {
				return p.id;
			} ),
		} ).then( function ( res ) {
			dirty = false;
			current = res.group;
			posts = res.posts;
			drawPosts();
			m.toast( __( 'Group saved.', 'matam-blogger-pro' ) );
			return loadGroups();
		} ).catch( function ( e ) {
			m.toast( e.message, true );
		} ).then( function () {
			btn.disabled = false;
		} );
	} );
	edit.querySelector( '.mtbp-ge-delete' ).addEventListener( 'click', function () {
		if ( ! window.confirm( sprintf( __( 'Delete the group “%s”? Its posts stay.', 'matam-blogger-pro' ), current.name ) ) ) {
			return;
		}
		api( 'groups/' + current.id, null, 'DELETE' ).then( function () {
			current = null;
			dirty = false;
			edit.hidden = true;
			empty.hidden = false;
			m.toast( __( 'Group deleted.', 'matam-blogger-pro' ) );
			loadGroups();
		} ).catch( function ( e ) {
			m.toast( e.message, true );
		} );
	} );

	listEl.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button[data-id]' );
		if ( b ) {
			openGroup( +b.getAttribute( 'data-id' ) );
		}
	} );
	wrap.querySelectorAll( '.mtbp-group-tabs button' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			type = b.getAttribute( 'data-type' );
			wrap.querySelectorAll( '.mtbp-group-tabs button' ).forEach( function ( x ) {
				x.classList.toggle( 'is-active', x === b );
			} );
			drawGroups();
		} );
	} );
	wrap.querySelector( '.mtbp-group-new' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var name = wrap.querySelector( '#mtbp-g-name' );
		if ( ! name.value.trim() ) {
			name.focus();
			return;
		}
		api( 'groups', { name: name.value, type: wrap.querySelector( '#mtbp-g-type' ).value } ).then( function ( res ) {
			name.value = '';
			m.toast( sprintf( __( '“%s” created. Now add posts.', 'matam-blogger-pro' ), res.group.name ) );
			loadGroups( res.group.id );
		} ).catch( function ( err ) {
			m.toast( err.message, true );
		} );
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
	var start = /[?&]group=(\d+)/.exec( window.location.search );
	loadGroups( start ? +start[ 1 ] : 0 );
}() );
