/* Matam Discussion Pro – comment area. Plain JS, no dependencies. */
( function () {
	'use strict';
	var D = window.mtdpData || {};
	var T = D.i18n || {};
	var reactions = D.reactions || {};

	function $( sel, el ) {
		return ( el || document ).querySelector( sel );
	}
	function $$( sel, el ) {
		return Array.prototype.slice.call( ( el || document ).querySelectorAll( sel ) );
	}
	function fmt( s ) {
		var a = arguments, i = 1;
		return String( s ).replace( /%(\d\$)?s/g, function () {
			return a[ i++ ];
		} );
	}
	function api( path, data, method ) {
		var opts = { method: method || ( data ? 'POST' : 'GET' ), credentials: 'same-origin', headers: {} };
		if ( D.nonce ) {
			opts.headers[ 'X-WP-Nonce' ] = D.nonce;
		}
		var url = D.rest + path;
		if ( data && opts.method === 'GET' ) {
			url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + new URLSearchParams( data ).toString();
		} else if ( data ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( data );
		}
		return fetch( url, opts ).then( function ( r ) {
			return r.json().catch( function () {
				return {};
			} ).then( function ( b ) {
				if ( ! r.ok ) {
					var e = new Error( b && b.message ? b.message : T.error );
					e.status = r.status;
					throw e;
				}
				return b;
			} );
		} );
	}

	/* ---------- Relative times ---------- */
	var rtf = window.Intl && Intl.RelativeTimeFormat ? new Intl.RelativeTimeFormat( D.lang || undefined, { numeric: 'auto' } ) : null;
	function relTimes( root ) {
		if ( ! rtf ) {
			return;
		}
		$$( '.mtdp-c__time time', root ).forEach( function ( t ) {
			var d = ( Date.parse( t.getAttribute( 'datetime' ) ) - Date.now() ) / 1000;
			var a = Math.abs( d ), v, u;
			if ( a < 45 ) {
				v = 0; u = 'second';
			} else if ( a < 3600 ) {
				v = Math.round( d / 60 ); u = 'minute';
			} else if ( a < 86400 ) {
				v = Math.round( d / 3600 ); u = 'hour';
			} else if ( a < 2592000 ) {
				v = Math.round( d / 86400 ); u = 'day';
			} else if ( a < 31536000 ) {
				v = Math.round( d / 2592000 ); u = 'month';
			} else {
				v = Math.round( d / 31536000 ); u = 'year';
			}
			t.textContent = rtf.format( v, u );
		} );
	}

	/* ---------- Small dialog (prompt) ---------- */
	function ask( title, label, type ) {
		return new Promise( function ( resolve ) {
			var dlg = document.createElement( 'dialog' );
			dlg.className = 'mtdp-dialog mtdp-ask';
			var sec = $( '.mtdp-section' );
			if ( sec ) {
				dlg.setAttribute( 'style', sec.getAttribute( 'style' ) || '' );
				dlg.className += ' ' + sec.className.split( ' ' ).filter( function ( c ) {
					return /^mtdp-(t|f)-/.test( c );
				} ).join( ' ' );
			}
			dlg.innerHTML = '<form method="dialog" class="mtdp-dialog__box"><h3 class="mtdp-dialog__title"></h3><label class="mtdp-dialog__label" for="mtdp-ask-in"></label><input id="mtdp-ask-in" required /><div class="mtdp-dialog__foot"><button value="cancel" class="mtdp-btn mtdp-btn--ghost" formnovalidate></button><button value="ok" class="mtdp-btn mtdp-btn--primary">OK</button></div></form>';
			$( '.mtdp-dialog__title', dlg ).textContent = title;
			$( 'label', dlg ).textContent = label;
			$( 'input', dlg ).type = type || 'text';
			$( 'button[value=cancel]', dlg ).textContent = T.cancel;
			document.body.appendChild( dlg );
			dlg.addEventListener( 'close', function () {
				var v = 'ok' === dlg.returnValue ? $( 'input', dlg ).value.trim() : '';
				dlg.remove();
				resolve( v );
			} );
			dlg.showModal();
		} );
	}

	/* ---------- One comment section ---------- */
	function Section( el ) {
		var self = this;
		this.el = el;
		this.conf = JSON.parse( el.getAttribute( 'data-mtdp' ) || '{}' );
		this.list = $( '.mtdp-list', el );
		this.live = $( '.mtdp-live', el );
		this.respond = $( '#respond', el );
		this.form = this.respond ? $( 'form', this.respond ) : null;
		this.state = { me: {}, votes: {}, blocked: [], follows: { article: false, roots: [] }, editable: {}, reported: [] };
		this.shownBlocked = {};
		this.own = {};
		if ( this.respond ) {
			this.home = document.createComment( 'mtdp-respond' );
			this.respond.parentNode.insertBefore( this.home, this.respond );
		}
		relTimes( el );
		this.bind();
		this.loadState();
		if ( this.conf.preview ) {
			window.addEventListener( 'message', function ( e ) {
				if ( e.origin === window.location.origin && e.data && 'mtdp-design' === e.data.type ) {
					el.className = e.data.class + ' mtdp-section';
					el.setAttribute( 'style', e.data.style );
				}
			} );
		}
		this.sticky();
		this.lazy();
		this.hashFocus();
		setInterval( function () {
			relTimes( self.el );
		}, 60000 );
	}

	Section.prototype.say = function ( text ) {
		var live = this.live;
		live.textContent = '';
		setTimeout( function () {
			live.textContent = text;
		}, 50 );
		this.toast( text );
	};

	Section.prototype.toast = function ( text, bad ) {
		var t = $( '.mtdp-toast', this.el );
		if ( ! t ) {
			t = document.createElement( 'div' );
			t.className = 'mtdp-toast';
			t.setAttribute( 'aria-hidden', 'true' );
			this.el.appendChild( t );
		}
		t.textContent = text;
		t.classList.toggle( 'is-bad', !! bad );
		t.classList.add( 'is-on' );
		clearTimeout( this.toastTimer );
		this.toastTimer = setTimeout( function () {
			t.classList.remove( 'is-on' );
		}, 3200 );
	};

	Section.prototype.fail = function ( e ) {
		this.toast( e && e.message ? e.message : T.error, true );
		this.live.textContent = e && e.message ? e.message : T.error;
	};

	Section.prototype.ids = function () {
		return $$( '.mtdp-c', this.el ).map( function ( li ) {
			return li.getAttribute( 'data-id' );
		} );
	};

	Section.prototype.loadState = function () {
		var self = this;
		if ( this.conf.preview ) {
			return;
		}
		api( 'state', { post: this.conf.post, ids: this.ids().slice( 0, 200 ).join( ',' ) }, 'GET' ).then( function ( s ) {
			self.state = s;
			self.applyState( self.el );
		} ).catch( function () {} );
	};

	Section.prototype.applyState = function ( root ) {
		var s = this.state, self = this;
		var me = s.me || {};
		$$( '.mtdp-c', root ).forEach( function ( li ) {
			var id = li.getAttribute( 'data-id' );
			var v = s.votes && s.votes[ id ] ? s.votes[ id ] : { v: 0, r: [] };
			var up = $( ':scope > .mtdp-c__body .mtdp-vote__up', li ), down = $( ':scope > .mtdp-c__body .mtdp-vote__down', li );
			if ( up ) {
				up.setAttribute( 'aria-pressed', v.v > 0 ? 'true' : 'false' );
			}
			if ( down ) {
				down.setAttribute( 'aria-pressed', v.v < 0 ? 'true' : 'false' );
			}
			$$( ':scope > .mtdp-c__body .mtdp-react', li ).forEach( function ( b ) {
				var on = v.r.indexOf( b.getAttribute( 'data-reaction' ) ) > -1;
				b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			var mine = ( me.key && li.getAttribute( 'data-key' ) === me.key ) || self.own[ id ] || ( s.editable && s.editable[ id ] );
			li.classList.toggle( 'is-mine', !! mine );
			if ( mine ) {
				$$( ':scope > .mtdp-c__body .mtdp-vote button, :scope > .mtdp-c__body .mtdp-react, :scope > .mtdp-c__body .mtdp-picker__btn', li ).forEach( function ( b ) {
					b.disabled = true;
				} );
			}
		} );
		var fa = $( '.mtdp-follow-article', this.el );
		if ( fa && s.follows ) {
			fa.setAttribute( 'aria-pressed', s.follows.article ? 'true' : 'false' );
			$( '.mtdp-follow-article__label', fa ).textContent = s.follows.article ? T.following : T.follow;
		}
		this.applyBlocks( root );
	};

	Section.prototype.rootOf = function ( li ) {
		var r = li;
		while ( r.parentNode && r.parentNode.closest && r.parentNode.closest( '.mtdp-c' ) ) {
			r = r.parentNode.closest( '.mtdp-c' );
		}
		return r.getAttribute( 'data-id' );
	};

	Section.prototype.applyBlocks = function ( root ) {
		var self = this, blocked = this.state.blocked || [];
		$$( '.mtdp-c', root || this.el ).forEach( function ( li ) {
			var key = li.getAttribute( 'data-key' );
			var on = blocked.indexOf( key ) > -1 && ! self.shownBlocked[ li.getAttribute( 'data-id' ) ];
			var body = $( ':scope > .mtdp-c__body', li );
			var ph = $( ':scope > .mtdp-blocked', li );
			body.hidden = on;
			li.classList.toggle( 'is-blocked', on );
			if ( on && ! ph ) {
				ph = document.createElement( 'div' );
				ph.className = 'mtdp-blocked';
				ph.innerHTML = '<span></span> <button type="button" class="mtdp-linkbtn" data-blocked="show"></button> · <button type="button" class="mtdp-linkbtn" data-blocked="unblock"></button>';
				$( 'span', ph ).textContent = T.hiddenOne;
				$( '[data-blocked=show]', ph ).textContent = T.show;
				$( '[data-blocked=unblock]', ph ).textContent = T.unblock;
				li.insertBefore( ph, body );
			} else if ( ! on && ph ) {
				ph.remove();
			}
		} );
	};

	/* ---------- Events ---------- */
	Section.prototype.bind = function () {
		var self = this, el = this.el;
		el.addEventListener( 'click', function ( e ) {
			var t = e.target.closest( 'button, a' );
			if ( ! t || ! el.contains( t ) ) {
				if ( ! e.target.closest( '.mtdp-menu__list, .mtdp-pop, .mtdp-picker__pop' ) ) {
					self.closeMenus();
				}
				return;
			}
			var li = t.closest( '.mtdp-c' );
			if ( t.matches( '.mtdp-vote button' ) ) {
				self.vote( li, t );
			} else if ( t.matches( '.mtdp-react' ) ) {
				self.react( li, t.getAttribute( 'data-reaction' ) );
			} else if ( t.matches( '.mtdp-picker__btn' ) ) {
				self.picker( li, t );
			} else if ( t.matches( '.mtdp-picker__pop button' ) ) {
				self.react( li, t.getAttribute( 'data-reaction' ) );
				self.closeMenus();
			} else if ( t.matches( '.mtdp-reply' ) ) {
				e.preventDefault();
				self.reply( li, '1' === t.getAttribute( 'data-mention' ), t.getAttribute( 'data-reply' ) );
			} else if ( t.matches( '.mtdp-quote' ) ) {
				self.quote( li );
			} else if ( t.matches( '.mtdp-menu__btn' ) ) {
				self.toggleMenu( t );
			} else if ( t.matches( '.mtdp-menu__list [role=menuitem]' ) ) {
				var mb = $( ':scope > .mtdp-c__body .mtdp-menu__btn', li );
				self.closeMenus();
				if ( mb && 'report' !== t.getAttribute( 'data-do' ) && 'edit' !== t.getAttribute( 'data-do' ) ) {
					mb.focus();
				}
				self.action( li, t.getAttribute( 'data-do' ), t );
			} else if ( t.matches( '[data-blocked]' ) ) {
				if ( 'show' === t.getAttribute( 'data-blocked' ) ) {
					self.shownBlocked[ li.getAttribute( 'data-id' ) ] = true;
					self.applyBlocks();
				} else {
					self.block( li, false );
				}
			} else if ( t.matches( '.mtdp-sort__opt' ) ) {
				e.preventDefault();
				self.reload( { sort: t.getAttribute( 'data-sort' ), page: 1 } );
			} else if ( t.matches( '.mtdp-chip' ) ) {
				e.preventDefault();
				self.reload( { topic: t.getAttribute( 'data-topic' ), featured: parseInt( t.getAttribute( 'data-featured' ), 10 ), page: 1 } );
			} else if ( t.matches( '.mtdp-more' ) ) {
				e.preventDefault();
				self.more();
			} else if ( t.matches( '.mtdp-pages__link' ) ) {
				e.preventDefault();
				self.reload( { page: parseInt( t.getAttribute( 'data-page' ), 10 ) }, true );
			} else if ( t.matches( '.mtdp-follow-article' ) ) {
				self.follow( 0, 'true' !== t.getAttribute( 'aria-pressed' ) );
			} else if ( t.matches( '#cancel-comment-reply-link' ) ) {
				e.preventDefault();
				self.cancelReply();
			} else if ( t.matches( '.mtdp-stickybar__btn' ) ) {
				self.focusForm();
			} else if ( t.matches( '[data-mtdp-profile]' ) && self.conf.profiles && ! e.metaKey && ! e.ctrlKey && ! e.shiftKey ) {
				e.preventDefault();
				self.profile( t );
			} else if ( t.matches( '.mtdp-pop__close' ) ) {
				self.closePop();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! el.contains( e.target ) && ! e.target.closest( '.mtdp-pop' ) ) {
				self.closeMenus();
				self.closePop();
			}
		} );
		el.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				var open = $( '.mtdp-menu__btn[aria-expanded=true], .mtdp-picker__btn[aria-expanded=true]', el );
				self.closeMenus();
				self.closePop();
				if ( open ) {
					open.focus();
				}
			}
			var item = e.target.closest( '[role=menuitem]' );
			if ( item && ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) ) {
				e.preventDefault();
				var items = $$( '[role=menuitem]:not([disabled])', item.parentNode );
				var i = items.indexOf( item ) + ( 'ArrowDown' === e.key ? 1 : -1 );
				items[ ( i + items.length ) % items.length ].focus();
			}
		} );
		if ( this.form ) {
			this.form.addEventListener( 'submit', function ( e ) {
				self.submit( e );
			} );
			if ( this.conf.mentions ) {
				this.mentions();
			}
		}
		if ( this.conf.quotes ) {
			this.selectionQuote();
		}
		var dlg = $( '.mtdp-report-dialog', el );
		if ( dlg ) {
			dlg.addEventListener( 'close', function () {
				if ( 'send' === dlg.returnValue && self.reporting ) {
					var r = $( 'input[name=reason]:checked', dlg );
					self.report( self.reporting, r ? r.value : 'other', $( 'textarea', dlg ).value );
				}
				self.reporting = null;
			} );
		}
	};

	Section.prototype.closeMenus = function () {
		$$( '.mtdp-menu__btn[aria-expanded=true], .mtdp-picker__btn[aria-expanded=true]', this.el ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', 'false' );
		} );
		$$( '.mtdp-menu__list', this.el ).forEach( function ( m ) {
			m.parentNode.removeChild( m );
		} );
		$$( '.mtdp-picker__pop', this.el ).forEach( function ( m ) {
			m.remove();
		} );
	};

	function icon( name ) {
		return '<svg class="mtdp-i" width="16" height="16" aria-hidden="true" focusable="false" fill="currentColor"><use href="#mtdp-i-' + name + '"></use></svg>';
	}

	/* Menu entries are built on demand so the page HTML stays small and cacheable. */
	Section.prototype.menuItems = function ( li ) {
		var s = this.state, me = s.me || {}, c = this.conf, id = li.getAttribute( 'data-id' );
		var key = li.getAttribute( 'data-key' ) || '';
		var mine = ( !! me.key && key === me.key ) || !! this.own[ id ] || !! ( s.editable && s.editable[ id ] );
		var items = [ [ 'copy', 'link', T.copy ] ];
		if ( s.editable && s.editable[ id ] ) {
			items.push( [ 'edit', 'edit', T.edit ] );
		}
		if ( c.follow && c.open ) {
			var r = parseInt( this.rootOf( li ), 10 );
			var fr = ( s.follows && s.follows.roots ) || [];
			items.push( [ 'follow', 'bell', fr.indexOf( r ) > -1 ? T.unfollow : T.followThis ] );
		}
		if ( me.moderator ) {
			if ( '0' === li.getAttribute( 'data-parent' ) ) {
				items.push( [ 'pin', 'pin', li.getAttribute( 'data-pinned' ) ? T.unpin : T.pinTop ] );
			}
			items.push( [ 'feature', 'star', li.classList.contains( 'is-featured' ) ? T.unfeature : T.feature ] );
		}
		if ( c.reports && ! mine ) {
			var done = !! s.reported && s.reported.indexOf( parseInt( id, 10 ) ) > -1;
			items.push( [ 'report', 'flag', done ? T.reportedOne : T.report, done, 'danger' ] );
		}
		if ( c.blocking && ! mine && /^(u:\d+|e:[a-f0-9]+)$/.test( key ) ) {
			items.push( [ 'block', 'block', fmt( T.hideFrom, li.getAttribute( 'data-name' ) ), false, 'danger' ] );
		}
		return items;
	};

	Section.prototype.toggleMenu = function ( btn ) {
		var open = 'true' === btn.getAttribute( 'aria-expanded' );
		this.closeMenus();
		if ( open ) {
			return;
		}
		var li = btn.closest( '.mtdp-c' );
		var list = document.createElement( 'span' );
		list.className = 'mtdp-menu__list';
		list.id = 'mtdp-m-' + li.getAttribute( 'data-id' );
		list.setAttribute( 'role', 'menu' );
		list.setAttribute( 'aria-label', btn.getAttribute( 'aria-label' ) );
		this.menuItems( li ).forEach( function ( it ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.setAttribute( 'role', 'menuitem' );
			b.setAttribute( 'data-do', it[ 0 ] );
			b.disabled = !! it[ 3 ];
			if ( it[ 4 ] ) {
				b.className = 'is-' + it[ 4 ];
			}
			b.innerHTML = icon( it[ 1 ] ) + '<span></span>';
			b.lastChild.textContent = it[ 2 ];
			list.appendChild( b );
		} );
		btn.parentNode.appendChild( list );
		btn.setAttribute( 'aria-controls', list.id );
		btn.setAttribute( 'aria-expanded', 'true' );
		var r = btn.getBoundingClientRect();
		list.classList.toggle( 'is-up', window.innerHeight - r.bottom < 280 );
		var first = $( '[role=menuitem]:not([disabled])', list );
		if ( first ) {
			first.focus();
		}
	};

	/* ---------- Votes & reactions ---------- */
	Section.prototype.needVote = function () {
		if ( this.state.me && false === this.state.me.can_vote ) {
			this.toast( T.loginVote, true );
			return false;
		}
		return true;
	};

	Section.prototype.vote = function ( li, btn ) {
		if ( ! this.needVote() ) {
			return;
		}
		var self = this, id = li.getAttribute( 'data-id' );
		var v = parseInt( btn.getAttribute( 'data-vote' ), 10 );
		var cur = this.state.votes[ id ] || { v: 0, r: [] };
		var next = cur.v === v ? 0 : v;
		var n = $( '.mtdp-vote__n', btn.parentNode );
		var before = parseInt( n.textContent.replace( /[^\d-]/g, '' ), 10 ) || 0;
		n.textContent = before - cur.v + next;
		cur.v = next;
		this.state.votes[ id ] = cur;
		this.applyState( li.parentNode );
		api( 'vote', { comment: id, value: next } ).then( function ( r ) {
			n.textContent = r.score;
		} ).catch( function ( e ) {
			n.textContent = before;
			cur.v = cur.v === next ? 0 : cur.v;
			self.fail( e );
			self.loadState();
		} );
	};

	Section.prototype.react = function ( li, key ) {
		if ( ! this.needVote() || ! reactions[ key ] ) {
			return;
		}
		var self = this, id = li.getAttribute( 'data-id' );
		var cur = this.state.votes[ id ] || { v: 0, r: [] };
		var on = cur.r.indexOf( key ) === -1;
		cur.r = on ? cur.r.concat( key ) : cur.r.filter( function ( k ) {
			return k !== key;
		} );
		this.state.votes[ id ] = cur;
		var b = this.reactBtn( li, key );
		var n = $( '.mtdp-react__n', b );
		var count = ( parseInt( n.textContent, 10 ) || 0 ) + ( on ? 1 : -1 );
		this.setReact( b, count );
		this.applyState( li.parentNode );
		api( 'react', { comment: id, reaction: key, on: on ? 1 : 0 } ).then( function ( r ) {
			self.setReact( b, r.reactions && r.reactions[ key ] ? r.reactions[ key ] : 0 );
		} ).catch( function ( e ) {
			self.fail( e );
			self.loadState();
		} );
	};

	/* Reaction chips with no count are not printed, so create one when needed. */
	Section.prototype.reactBtn = function ( li, key ) {
		var b = $( ':scope > .mtdp-c__body .mtdp-react[data-reaction="' + key + '"]', li );
		if ( b ) {
			return b;
		}
		var wrap = $( ':scope > .mtdp-c__body .mtdp-reacts', li );
		var keys = Object.keys( reactions ), before = $( '.mtdp-picker', wrap );
		$$( '.mtdp-react', wrap ).reverse().forEach( function ( x ) {
			if ( keys.indexOf( x.getAttribute( 'data-reaction' ) ) > keys.indexOf( key ) ) {
				before = x;
			}
		} );
		b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'mtdp-react';
		b.setAttribute( 'data-reaction', key );
		b.setAttribute( 'aria-pressed', 'false' );
		b.title = reactions[ key ][ 1 ];
		b.innerHTML = '<span class="mtdp-react__e" aria-hidden="true"></span><span class="mtdp-react__n" aria-hidden="true"></span>';
		b.firstChild.textContent = reactions[ key ][ 0 ];
		wrap.insertBefore( b, before );
		return b;
	};

	Section.prototype.setReact = function ( b, count ) {
		count = Math.max( 0, count );
		if ( ! count && document.activeElement !== b && b.parentNode ) {
			b.parentNode.removeChild( b );
			return;
		}
		$( '.mtdp-react__n', b ).textContent = count ? count : '';
		b.classList.toggle( 'is-zero', ! count );
		b.setAttribute( 'aria-label', reactions[ b.getAttribute( 'data-reaction' ) ][ 1 ] + ', ' + count );
	};

	Section.prototype.picker = function ( li, btn ) {
		var open = 'true' === btn.getAttribute( 'aria-expanded' );
		this.closeMenus();
		if ( open || btn.disabled ) {
			return;
		}
		var pop = document.createElement( 'span' );
		pop.className = 'mtdp-picker__pop';
		pop.setAttribute( 'role', 'menu' );
		var mine = ( this.state.votes[ li.getAttribute( 'data-id' ) ] || { r: [] } ).r;
		Object.keys( reactions ).forEach( function ( k ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.setAttribute( 'role', 'menuitem' );
			b.setAttribute( 'data-reaction', k );
			b.setAttribute( 'aria-label', reactions[ k ][ 1 ] );
			b.title = reactions[ k ][ 1 ];
			b.textContent = reactions[ k ][ 0 ];
			if ( mine.indexOf( k ) > -1 ) {
				b.className = 'is-on';
			}
			pop.appendChild( b );
		} );
		pop.addEventListener( 'keydown', function ( e ) {
			var items = $$( 'button', pop ), i = items.indexOf( document.activeElement );
			if ( 'ArrowRight' === e.key || 'ArrowDown' === e.key ) {
				e.preventDefault();
				items[ ( i + 1 ) % items.length ].focus();
			} else if ( 'ArrowLeft' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				items[ ( i - 1 + items.length ) % items.length ].focus();
			}
		} );
		btn.parentNode.appendChild( pop );
		btn.setAttribute( 'aria-expanded', 'true' );
		$( 'button', pop ).focus();
		// The picker closes with the other menus; its own menuitem buttons are handled above.
		pop.addEventListener( 'click', function ( e ) {
			e.stopPropagation();
			var b = e.target.closest( 'button' );
			if ( b ) {
				this.react( li, b.getAttribute( 'data-reaction' ) );
				this.closeMenus();
				btn.focus();
			}
		}.bind( this ) );
	};

	/* ---------- Reply, quote, form ---------- */
	Section.prototype.reply = function ( li, mention, parentId ) {
		if ( ! this.respond ) {
			return;
		}
		var target = li;
		var body = $( ':scope > .mtdp-c__body', target );
		body.parentNode.insertBefore( this.respond, body.nextSibling );
		this.respond.classList.add( 'is-reply' );
		$( '#comment_parent', this.respond ).value = parentId || li.getAttribute( 'data-id' );
		var title = $( '#reply-title', this.respond );
		if ( ! this.titleText ) {
			this.titleText = title.firstChild ? title.firstChild.textContent : '';
		}
		if ( title.firstChild && 3 === title.firstChild.nodeType ) {
			title.firstChild.textContent = fmt( T.replyingTo, li.getAttribute( 'data-name' ) ) + ' ';
		}
		var cancel = $( '#cancel-comment-reply-link', this.respond );
		if ( cancel ) {
			cancel.style.display = '';
		}
		var ta = $( '#comment', this.respond );
		if ( mention && ta.value.indexOf( '@' + li.getAttribute( 'data-name' ) ) === -1 ) {
			ta.value = '@' + li.getAttribute( 'data-name' ) + ' ' + ta.value;
		}
		ta.focus();
		ta.setSelectionRange( ta.value.length, ta.value.length );
	};

	Section.prototype.cancelReply = function () {
		if ( ! this.respond || ! this.home ) {
			return;
		}
		this.home.parentNode.insertBefore( this.respond, this.home.nextSibling );
		this.respond.classList.remove( 'is-reply' );
		$( '#comment_parent', this.respond ).value = '0';
		var title = $( '#reply-title', this.respond );
		if ( this.titleText && title.firstChild && 3 === title.firstChild.nodeType ) {
			title.firstChild.textContent = this.titleText;
		}
		var cancel = $( '#cancel-comment-reply-link', this.respond );
		if ( cancel ) {
			cancel.style.display = 'none';
		}
	};

	Section.prototype.focusForm = function () {
		if ( ! this.respond ) {
			return;
		}
		this.respond.scrollIntoView( { behavior: 'smooth', block: 'center' } );
		$( '#comment', this.respond ).focus( { preventScroll: true } );
	};

	Section.prototype.quote = function ( li, text ) {
		if ( ! text ) {
			var sel = window.getSelection();
			var body = $( ':scope > .mtdp-c__body .mtdp-c__text', li );
			text = sel && ! sel.isCollapsed && body.contains( sel.anchorNode ) ? sel.toString() : body.innerText;
		}
		text = text.trim().replace( /\n{3,}/g, '\n\n' );
		if ( text.length > 600 ) {
			text = text.slice( 0, 600 ) + '…';
		}
		var depth = parseInt( li.getAttribute( 'data-depth' ), 10 );
		var replyBtn = $( ':scope > .mtdp-c__body .mtdp-reply', li );
		this.reply( li, false, replyBtn ? replyBtn.getAttribute( 'data-reply' ) : li.getAttribute( 'data-id' ) );
		var ta = $( '#comment', this.respond );
		var q = '<blockquote>' + text.replace( /</g, '&lt;' ) + '</blockquote>\n';
		if ( depth >= this.conf.depth && ta.value.indexOf( '@' + li.getAttribute( 'data-name' ) ) === -1 ) {
			q = '@' + li.getAttribute( 'data-name' ) + ' ' + q;
		}
		ta.value = q + ta.value;
		ta.focus();
		ta.setSelectionRange( ta.value.length, ta.value.length );
		var b = $( '.mtdp-selquote' );
		if ( b ) {
			b.hidden = true;
		}
	};

	Section.prototype.selectionQuote = function () {
		var self = this;
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'mtdp-selquote';
		btn.hidden = true;
		btn.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" fill="currentColor"><path d="M7 17h3l2-4V7H6v6h3zm8 0h3l2-4V7h-6v6h3z"/></svg> ';
		btn.appendChild( document.createTextNode( T.quote ) );
		this.el.appendChild( btn );
		var current = null, text = '';
		document.addEventListener( 'selectionchange', function () {
			var sel = window.getSelection();
			if ( ! sel || sel.isCollapsed || ! sel.rangeCount ) {
				if ( document.activeElement !== btn ) {
					btn.hidden = true;
				}
				return;
			}
			var node = sel.anchorNode && ( 1 === sel.anchorNode.nodeType ? sel.anchorNode : sel.anchorNode.parentNode );
			var box = node && node.closest ? node.closest( '.mtdp-c__text' ) : null;
			if ( ! box || ! self.el.contains( box ) || ! self.respond ) {
				btn.hidden = true;
				return;
			}
			current = box.closest( '.mtdp-c' );
			text = sel.toString();
			var r = sel.getRangeAt( 0 ).getBoundingClientRect();
			var host = self.el.getBoundingClientRect();
			btn.style.left = Math.max( 0, r.left - host.left + r.width / 2 - 40 ) + 'px';
			btn.style.top = ( r.top - host.top - 40 ) + 'px';
			btn.hidden = false;
		} );
		btn.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		btn.addEventListener( 'click', function () {
			if ( current ) {
				self.quote( current, text );
			}
			btn.hidden = true;
		} );
	};

	Section.prototype.submit = function ( e ) {
		if ( ! window.fetch || ! window.FormData ) {
			return;
		}
		e.preventDefault();
		var self = this, form = this.form;
		var ta = $( '#comment', form );
		if ( ! ta.value.trim() ) {
			this.toast( T.empty, true );
			ta.focus();
			return;
		}
		var btn = $( '[type=submit]', form );
		var label = btn.value;
		btn.disabled = true;
		btn.value = T.posting;
		form.setAttribute( 'aria-busy', 'true' );
		var fd = new FormData( form );
		fd.append( 'mtdp_ajax', '1' );
		fetch( form.getAttribute( 'action' ), { method: 'POST', body: fd, credentials: 'same-origin' } ).then( function ( r ) {
			return r.text().then( function ( txt ) {
				var j = null;
				try {
					j = JSON.parse( txt );
				} catch ( x ) {
					var m = txt.match( /<p>([\s\S]*?)<\/p>/ );
					throw new Error( m ? m[ 1 ].replace( /<[^>]+>/g, '' ) : T.error );
				}
				if ( ! j.ok ) {
					throw new Error( j.message || T.error );
				}
				return j;
			} );
		} ).then( function ( j ) {
			ta.value = '';
			var topic = $( '#mtdp-topic', form );
			if ( topic ) {
				topic.value = '';
			}
			self.cancelReply();
			if ( j.html ) {
				self.insert( j );
			}
			if ( j.editable ) {
				self.state.editable[ j.id ] = j.editable;
			}
			self.applyState( self.el );
			self.say( 'approved' === j.status ? T.posted : ( j.message || T.held ) );
			if ( j.count ) {
				var h = $( '.mtdp-title', self.el );
				if ( h && /\d/.test( h.textContent ) ) {
					h.textContent = h.textContent.replace( /[\d.,\s]+/, ' ' + j.count + ' ' ).trim();
				}
			}
		} ).catch( function ( err ) {
			self.fail( err );
		} ).then( function () {
			btn.disabled = false;
			btn.value = label;
			form.removeAttribute( 'aria-busy' );
		} );
	};

	Section.prototype.insert = function ( j ) {
		var tmp = document.createElement( 'ol' );
		tmp.innerHTML = j.html.trim();
		var li = tmp.firstElementChild;
		var parent = j.parent ? document.getElementById( 'comment-' + j.parent ) : null;
		var empty = $( '.mtdp-empty', this.list );
		if ( empty ) {
			empty.remove();
		}
		if ( parent ) {
			var kids = $( ':scope > .mtdp-children', parent );
			if ( kids ) {
				kids.appendChild( li );
			} else {
				parent.parentNode.insertBefore( li, parent.nextSibling );
			}
		} else if ( 'oldest' === this.conf.sort && 'bottom' === ( this.el.className.match( /mtdp-form-(\w+)/ ) || [] )[ 1 ] ) {
			this.list.appendChild( li );
		} else {
			var firstNormal = $( ':scope > .mtdp-c:not(.is-pinned):not(.is-linked)', this.list );
			this.list.insertBefore( li, firstNormal );
		}
		relTimes( li );
		li.classList.add( 'is-new' );
		li.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		var name = $( '.mtdp-c__name', li );
		if ( name ) {
			name.setAttribute( 'tabindex', '-1' );
		}
		this.conf.shown.push( j.id );
		this.own[ j.id ] = true;
	};

	/* ---------- Loading ---------- */
	Section.prototype.reload = function ( change, scroll ) {
		var self = this;
		Object.keys( change ).forEach( function ( k ) {
			self.conf[ k ] = change[ k ];
		} );
		this.list.setAttribute( 'aria-busy', 'true' );
		this.cancelReply();
		return api( 'thread', { post: this.conf.post, sort: this.conf.sort, page: this.conf.page, topic: this.conf.topic || '', featured: this.conf.featured ? 1 : 0 }, 'GET' ).then( function ( r ) {
			self.list.innerHTML = r.html;
			self.conf.pages = r.pages;
			self.list.removeAttribute( 'aria-busy' );
			$$( '.mtdp-sort__opt', self.el ).forEach( function ( a ) {
				a.setAttribute( 'aria-pressed', a.getAttribute( 'data-sort' ) === self.conf.sort ? 'true' : 'false' );
			} );
			$$( '.mtdp-chip', self.el ).forEach( function ( a ) {
				var on = ( a.getAttribute( 'data-topic' ) || '' ) === ( self.conf.topic || '' ) && parseInt( a.getAttribute( 'data-featured' ), 10 ) === ( self.conf.featured ? 1 : 0 );
				a.setAttribute( 'aria-current', on ? 'true' : 'false' );
			} );
			self.renderMore( r );
			relTimes( self.list );
			self.applyState( self.list );
			if ( scroll ) {
				self.el.scrollIntoView( { behavior: 'smooth' } );
			}
			self.say( T.comments );
		} ).catch( function ( e ) {
			self.list.removeAttribute( 'aria-busy' );
			self.fail( e );
		} );
	};

	Section.prototype.renderMore = function ( r ) {
		var wrap = $( '.mtdp-more-wrap', this.el );
		if ( ! wrap ) {
			wrap = document.createElement( 'div' );
			wrap.className = 'mtdp-more-wrap';
			this.list.parentNode.insertBefore( wrap, this.list.nextSibling );
		}
		if ( 'numbers' === this.conf.pagination ) {
			wrap.innerHTML = r.nav || '';
			return;
		}
		if ( r.more ) {
			wrap.innerHTML = '<a class="mtdp-btn mtdp-more' + ( 'lazy' === this.conf.pagination ? ' mtdp-more--lazy' : '' ) + '" href="#comments"></a>';
			$( 'a', wrap ).textContent = T.more;
			this.lazy();
		} else {
			wrap.innerHTML = '';
		}
	};

	Section.prototype.more = function () {
		var self = this;
		if ( this.loading ) {
			return;
		}
		this.loading = true;
		var btn = $( '.mtdp-more', this.el );
		if ( btn ) {
			btn.classList.add( 'is-loading' );
			btn.setAttribute( 'aria-busy', 'true' );
		}
		var page = this.conf.page + 1;
		api( 'thread', { post: this.conf.post, sort: this.conf.sort, page: page, topic: this.conf.topic || '', featured: this.conf.featured ? 1 : 0 }, 'GET' ).then( function ( r ) {
			self.conf.page = page;
			var tmp = document.createElement( 'ol' );
			tmp.innerHTML = r.html;
			var first = null;
			$$( ':scope > li', tmp ).forEach( function ( li ) {
				if ( li.classList.contains( 'mtdp-empty' ) || ( li.id && document.getElementById( li.id ) ) ) {
					return;
				}
				self.list.appendChild( li );
				first = first || li;
			} );
			relTimes( self.list );
			self.applyState( self.list );
			self.renderMore( r );
			self.loading = false;
			if ( first && btn && document.activeElement === btn ) {
				var n = $( '.mtdp-c__name', first );
				if ( n ) {
					n.focus();
				}
			}
			self.say( T.comments );
			self.loadState();
		} ).catch( function ( e ) {
			self.loading = false;
			self.fail( e );
		} );
	};

	Section.prototype.lazy = function () {
		var self = this;
		var b = $( '.mtdp-more--lazy', this.el );
		if ( ! b || ! window.IntersectionObserver ) {
			return;
		}
		var io = new IntersectionObserver( function ( entries ) {
			if ( entries[ 0 ].isIntersecting ) {
				io.disconnect();
				self.more();
			}
		}, { rootMargin: '400px' } );
		io.observe( b );
	};

	/* ---------- Menu actions ---------- */
	Section.prototype.action = function ( li, what, item ) {
		var self = this, id = li.getAttribute( 'data-id' );
		if ( 'copy' === what ) {
			var a = $( ':scope > .mtdp-c__body .mtdp-c__time', li );
			var url = a ? a.href : window.location.href.split( '#' )[ 0 ] + '#comment-' + id;
			var done = function () {
				self.say( T.copied );
			};
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( url ).then( done, function () {
					window.prompt( T.copied, url );
				} );
			} else {
				var ta = document.createElement( 'textarea' );
				ta.value = url;
				ta.setAttribute( 'readonly', '' );
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild( ta );
				ta.select();
				try {
					document.execCommand( 'copy' );
					done();
				} catch ( x ) {
					window.prompt( '', url );
				}
				ta.remove();
			}
		} else if ( 'edit' === what ) {
			this.edit( li );
		} else if ( 'follow' === what ) {
			var root = parseInt( this.rootOf( li ), 10 );
			var on = ! ( this.state.follows.roots || [] ).length || this.state.follows.roots.indexOf( root ) === -1;
			this.follow( root, on );
		} else if ( 'pin' === what || 'feature' === what ) {
			var flag = 'pin' === what ? !! li.getAttribute( 'data-pinned' ) : li.classList.contains( 'is-featured' );
			var act = ( flag ? 'un' : '' ) + what;
			api( 'moderate', { id: id, action: act } ).then( function () {
				if ( 'feature' === what ) {
					li.classList.toggle( 'is-featured', ! flag );
					self.say( flag ? T.unfeature : T.feature );
					return;
				}
				self.reload( { page: 1 } );
			} ).catch( function ( e ) {
				self.fail( e );
			} );
		} else if ( 'report' === what ) {
			var dlg = $( '.mtdp-report-dialog', this.el );
			if ( dlg ) {
				this.reporting = li;
				$( 'textarea', dlg ).value = '';
				dlg.showModal();
			}
		} else if ( 'block' === what ) {
			this.block( li, true );
		}
	};

	Section.prototype.report = function ( li, reason, note ) {
		var self = this;
		api( 'report', { id: li.getAttribute( 'data-id' ), reason: reason, note: note } ).then( function ( r ) {
			self.state.reported.push( parseInt( li.getAttribute( 'data-id' ), 10 ) );
			self.say( T.reported );
			if ( r.held ) {
				li.classList.add( 'is-held' );
			}
		} ).catch( function ( e ) {
			self.fail( e );
		} );
	};

	Section.prototype.block = function ( li, on ) {
		var self = this, key = li.getAttribute( 'data-key' ), name = li.getAttribute( 'data-name' );
		api( 'block', { key: key, on: on ? 1 : 0 } ).then( function () {
			var b = self.state.blocked || [];
			self.state.blocked = on ? b.concat( key ) : b.filter( function ( k ) {
				return k !== key;
			} );
			self.shownBlocked = {};
			self.applyBlocks();
			self.say( fmt( on ? T.blocked : T.unblocked, name ) );
		} ).catch( function ( e ) {
			self.fail( e );
		} );
	};

	Section.prototype.follow = function ( root, on ) {
		var self = this;
		var go = function ( email ) {
			return api( 'follow', { post: self.conf.post, root: root, on: on ? 1 : 0, email: email || '' } ).then( function ( r ) {
				var f = self.state.follows;
				if ( r.on && ! r.confirmed ) {
					self.say( T.checkMail );
					return;
				}
				if ( 0 === root ) {
					f.article = !! r.on;
				} else {
					f.roots = ( f.roots || [] ).filter( function ( x ) {
						return x !== root;
					} );
					if ( r.on ) {
						f.roots.push( root );
					}
				}
				self.applyState( self.el );
				self.say( r.on ? T.following : T.unfollow );
			} );
		};
		var me = this.state.me || {};
		if ( on && ! me.logged_in && ! me.email ) {
			ask( T.followThis, T.emailAsk, 'email' ).then( function ( email ) {
				if ( email ) {
					go( email ).catch( function ( e ) {
						self.fail( e );
					} );
				}
			} );
			return;
		}
		go( '' ).catch( function ( e ) {
			self.fail( e );
		} );
	};

	Section.prototype.edit = function ( li ) {
		var self = this, id = li.getAttribute( 'data-id' );
		var info = this.state.editable && this.state.editable[ id ];
		if ( ! info ) {
			return;
		}
		var box = $( ':scope > .mtdp-c__body .mtdp-c__text', li );
		if ( box.hidden ) {
			return;
		}
		var wrap = document.createElement( 'div' );
		wrap.className = 'mtdp-editbox';
		var left = Math.max( 1, Math.round( ( info.until * 1000 - Date.now() ) / 60000 ) );
		wrap.innerHTML = '<label class="screen-reader-text" for="mtdp-edit-' + id + '"></label><textarea id="mtdp-edit-' + id + '" rows="4"></textarea><div class="mtdp-editbox__bar"><span class="mtdp-editbox__left"></span><button type="button" class="mtdp-btn mtdp-btn--ghost" data-e="cancel"></button><button type="button" class="mtdp-btn mtdp-btn--primary" data-e="save"></button></div>';
		$( 'label', wrap ).textContent = T.edit;
		$( 'textarea', wrap ).value = info.raw;
		$( '.mtdp-editbox__left', wrap ).textContent = fmt( T.editLeft, left );
		$( '[data-e=cancel]', wrap ).textContent = T.cancel;
		$( '[data-e=save]', wrap ).textContent = T.save;
		box.hidden = true;
		box.parentNode.insertBefore( wrap, box.nextSibling );
		var ta = $( 'textarea', wrap );
		ta.focus();
		var close = function () {
			wrap.remove();
			box.hidden = false;
			var m = $( ':scope > .mtdp-c__body .mtdp-menu__btn', li );
			if ( m ) {
				m.focus();
			}
		};
		wrap.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
			}
		} );
		$( '[data-e=cancel]', wrap ).addEventListener( 'click', close );
		$( '[data-e=save]', wrap ).addEventListener( 'click', function () {
			var b = this;
			b.disabled = true;
			b.textContent = T.saving;
			api( 'edit', { id: id, content: ta.value } ).then( function ( r ) {
				box.innerHTML = r.html;
				info.raw = r.raw;
				if ( ! $( ':scope > .mtdp-c__body .mtdp-c__edited', li ) ) {
					var s = document.createElement( 'span' );
					s.className = 'mtdp-c__edited';
					s.textContent = T.editedTag;
					var time = $( ':scope > .mtdp-c__body .mtdp-c__time', li );
					time.parentNode.insertBefore( s, time.nextSibling );
				}
				close();
				self.say( T.edited );
			} ).catch( function ( e ) {
				b.disabled = false;
				b.textContent = T.save;
				self.fail( e );
			} );
		} );
	};

	/* ---------- Profiles ---------- */
	Section.prototype.closePop = function () {
		var p = $( '.mtdp-pop' );
		if ( p ) {
			var from = this.popFrom;
			p.remove();
			if ( from && document.body.contains( from ) ) {
				from.focus();
			}
		}
	};

	Section.prototype.profile = function ( link ) {
		var self = this, key = link.getAttribute( 'data-mtdp-profile' );
		this.closePop();
		this.popFrom = link;
		var pop = document.createElement( 'div' );
		pop.className = 'mtdp-pop';
		pop.setAttribute( 'role', 'dialog' );
		pop.setAttribute( 'aria-label', T.profile );
		pop.innerHTML = '<div class="mtdp-pop__load">' + T.loading + '</div>';
		this.el.appendChild( pop );
		var r = link.getBoundingClientRect(), host = this.el.getBoundingClientRect();
		var left = Math.min( r.left - host.left, host.width - 300 );
		pop.style.left = Math.max( 0, left ) + 'px';
		pop.style.top = ( r.bottom - host.top + 8 ) + 'px';
		api( 'profile', { key: key }, 'GET' ).then( function ( p ) {
			var badges = ( p.badges || [] ).map( function ( b ) {
				return '<span class="mtdp-badge" title="' + esc( b.desc ) + '"><span aria-hidden="true">' + esc( b.icon ) + '</span> ' + esc( b.label ) + '</span>';
			} ).join( ' ' );
			pop.innerHTML = '<button type="button" class="mtdp-pop__close" aria-label="' + esc( T.close ) + '">×</button>' +
				'<div class="mtdp-pop__head"><img src="' + esc( p.avatar ) + '" alt="" width="56" height="56" /><div><strong class="mtdp-pop__name">' + esc( p.name ) + '</strong>' +
				( p.level ? '<span class="mtdp-lvl mtdp-lvl-' + p.level.index + '">' + esc( p.level.label ) + '</span>' : '' ) +
				( p.since ? '<span class="mtdp-pop__since">' + esc( T.joined ) + ': ' + esc( p.since ) + '</span>' : '' ) + '</div></div>' +
				( p.bio ? '<p class="mtdp-pop__bio">' + esc( p.bio ) + '</p>' : '' ) +
				'<dl class="mtdp-pop__stats"><div><dt>' + esc( T.points ) + '</dt><dd>' + p.points + '</dd></div><div><dt>' + esc( T.comments ) + '</dt><dd>' + p.comments + '</dd></div></dl>' +
				( badges ? '<p class="mtdp-pop__badges">' + badges + '</p>' : '' ) +
				'<p class="mtdp-pop__links"><a href="' + esc( p.profile ) + '">' + esc( T.profile ) + '</a>' + ( p.url ? ' · <a href="' + esc( p.url ) + '" rel="nofollow ugc external">' + esc( T.website ) + '</a>' : '' ) + '</p>';
			$( '.mtdp-pop__close', pop ).focus();
		} ).catch( function ( e ) {
			pop.innerHTML = '<p>' + esc( e.message ) + '</p>';
		} );
		pop.addEventListener( 'focusout', function ( e ) {
			if ( e.relatedTarget && ! pop.contains( e.relatedTarget ) ) {
				self.closePop();
			}
		} );
	};

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	/* ---------- Mentions ---------- */
	Section.prototype.mentions = function () {
		var self = this;
		var ta = $( '#comment', this.form );
		var box = $( '#mtdp-mention-list', this.form );
		if ( ! ta || ! box ) {
			return;
		}
		var people = null, items = [], active = -1, token = null;
		var close = function () {
			box.hidden = true;
			ta.setAttribute( 'aria-expanded', 'false' );
			ta.removeAttribute( 'aria-activedescendant' );
			items = [];
			active = -1;
		};
		var mark = function () {
			$$( 'li', box ).forEach( function ( li, i ) {
				li.setAttribute( 'aria-selected', i === active ? 'true' : 'false' );
			} );
			if ( active > -1 ) {
				ta.setAttribute( 'aria-activedescendant', 'mtdp-mention-' + active );
			}
		};
		var pick = function ( i ) {
			var p = items[ i ];
			if ( ! p || ! token ) {
				return;
			}
			var before = ta.value.slice( 0, token.start ) + '@' + p.name + ' ';
			ta.value = before + ta.value.slice( ta.selectionStart );
			ta.setSelectionRange( before.length, before.length );
			close();
			ta.focus();
		};
		var show = function ( q ) {
			var ql = q.toLowerCase();
			items = ( people || [] ).filter( function ( p ) {
				return ! ql || p.name.toLowerCase().indexOf( ql ) > -1;
			} ).sort( function ( a, b ) {
				return ( a.name.toLowerCase().indexOf( ql ) === 0 ? 0 : 1 ) - ( b.name.toLowerCase().indexOf( ql ) === 0 ? 0 : 1 );
			} ).slice( 0, 6 );
			box.innerHTML = '';
			if ( ! items.length ) {
				var li0 = document.createElement( 'li' );
				li0.className = 'mtdp-mentions__none';
				li0.textContent = T.noPeople;
				box.appendChild( li0 );
			}
			items.forEach( function ( p, i ) {
				var li = document.createElement( 'li' );
				li.id = 'mtdp-mention-' + i;
				li.setAttribute( 'role', 'option' );
				li.innerHTML = '<img src="' + esc( p.avatar ) + '" alt="" width="24" height="24" /><span></span>';
				$( 'span', li ).textContent = p.name;
				li.addEventListener( 'mousedown', function ( e ) {
					e.preventDefault();
					pick( i );
				} );
				box.appendChild( li );
			} );
			active = items.length ? 0 : -1;
			mark();
			box.hidden = false;
			ta.setAttribute( 'aria-expanded', 'true' );
		};
		ta.addEventListener( 'input', function () {
			var upto = ta.value.slice( 0, ta.selectionStart );
			var m = upto.match( /(^|\s)@([^\s@<>]{0,30})$/ );
			if ( ! m ) {
				close();
				token = null;
				return;
			}
			token = { start: upto.length - m[ 2 ].length - 1 };
			if ( people ) {
				show( m[ 2 ] );
				return;
			}
			api( 'participants', { post: self.conf.post }, 'GET' ).then( function ( list ) {
				people = list;
				if ( token ) {
					show( m[ 2 ] );
				}
			} ).catch( function () {
				people = [];
			} );
		} );
		ta.addEventListener( 'keydown', function ( e ) {
			if ( box.hidden || ! items.length ) {
				return;
			}
			if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
				e.preventDefault();
				active = ( active + ( 'ArrowDown' === e.key ? 1 : -1 ) + items.length ) % items.length;
				mark();
			} else if ( 'Enter' === e.key || 'Tab' === e.key ) {
				e.preventDefault();
				pick( active );
			} else if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
			}
		} );
		ta.addEventListener( 'blur', function () {
			setTimeout( close, 150 );
		} );
	};

	/* ---------- Sticky bar, linked comment ---------- */
	Section.prototype.sticky = function () {
		var bar = $( '.mtdp-stickybar', this.el );
		if ( ! bar || ! this.respond || ! window.IntersectionObserver ) {
			return;
		}
		var inSection = false, formVisible = false;
		var upd = function () {
			bar.hidden = ! inSection || formVisible;
		};
		new IntersectionObserver( function ( en ) {
			inSection = en[ 0 ].isIntersecting;
			upd();
		} ).observe( this.list );
		new IntersectionObserver( function ( en ) {
			formVisible = en[ 0 ].isIntersecting;
			upd();
		} ).observe( this.respond );
	};

	Section.prototype.hashFocus = function () {
		var m = window.location.hash.match( /^#comment-(\d+)$/ );
		if ( ! m ) {
			return;
		}
		var li = document.getElementById( 'comment-' + m[ 1 ] );
		if ( li && this.el.contains( li ) ) {
			li.classList.add( 'is-target' );
			setTimeout( function () {
				li.scrollIntoView( { block: 'center' } );
			}, 60 );
		}
	};

	function start() {
		$$( '.mtdp-section[data-mtdp]' ).forEach( function ( el ) {
			if ( ! el.mtdp ) {
				el.mtdp = new Section( el );
			}
		} );
		// Profile links outside a comment section (leaderboards): plain links work without JS.
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
