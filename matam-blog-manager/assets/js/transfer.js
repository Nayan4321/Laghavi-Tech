/* Matam Blog Manager – Move posts: export, import with replacements, find & replace. Needs admin.js (window.matam). */
( function () {
	'use strict';
	var cfg = window.matamTransfer || {};
	var t = cfg.i18n || {};
	var m = window.matam;
	var esc = m.esc;

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s ).replace( /%(\d+\$)?[sd]/g, function ( x, pos ) {
			var v = pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
			return v === undefined ? '' : v;
		} );
	}
	function num( n ) {
		return Number( n || 0 ).toLocaleString();
	}
	function $( sel, root ) {
		return ( root || document ).querySelector( sel );
	}
	function $$( sel, root ) {
		return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) );
	}
	function progress( panel, done, total, text ) {
		var p = $( '.matam-progress', panel );
		p.hidden = false;
		$( '.matam-bar span', p ).style.width = ( total ? Math.round( 100 * done / total ) : 100 ) + '%';
		$( '.matam-progress__text', p ).textContent = text || fmt( t.progress, num( done ), num( total ) );
	}
	function checked( box ) {
		return $$( 'input:checked', box ).map( function ( i ) {
			return i.value;
		} );
	}
	function filtersOf( panel ) {
		var cat = $( '.matam-f-cat', panel );
		return {
			types: checked( $( '[data-f="types"]', panel ) ),
			statuses: checked( $( '[data-f="statuses"]', panel ) ),
			cat: cat ? cat.value : 0,
			from: $( '.matam-f-from', panel ).value,
			to: $( '.matam-f-to', panel ).value
		};
	}
	function debounce( fn, ms ) {
		var h;
		return function () {
			clearTimeout( h );
			h = setTimeout( fn, ms );
		};
	}

	/* ---------------------------------------------------------------- Export */
	var ex = document.getElementById( 'matam-export' );
	if ( ex ) {
		var picked = {};
		var mode = function () {
			var r = $( 'input[name="matam-exmode"]:checked', ex );
			return r ? r.value : 'filter';
		};
		var exFilters = function () {
			var f = filtersOf( ex );
			f.mode = mode();
			f.ids = Object.keys( picked );
			return f;
		};
		var countEl = $( '.matam-excount', ex );
		var recount = debounce( function () {
			if ( 'pick' === mode() ) {
				var n = Object.keys( picked ).length;
				countEl.textContent = n ? fmt( t.willExport, num( n ) ) : t.pickOne;
				return;
			}
			countEl.textContent = t.counting;
			m.api( 'transfer/count', { filters: exFilters() } ).then( function ( r ) {
				countEl.textContent = r.total ? fmt( t.willExport, num( r.total ) ) : t.nothing;
			} ).catch( function ( e ) {
				countEl.textContent = e.message;
			} );
		}, 300 );
		ex.addEventListener( 'change', function ( e ) {
			if ( 'matam-exmode' === e.target.name ) {
				$( '.matam-exfilters', ex ).hidden = 'pick' === mode();
				$( '.matam-expick', ex ).hidden = 'pick' !== mode();
			}
			recount();
		} );
		var drawPicked = function () {
			var ul = $( '.matam-pick-chosen', ex );
			ul.innerHTML = Object.keys( picked ).map( function ( id ) {
				return '<li><span>' + esc( picked[ id ] ) + '</span><button type="button" class="button-link" data-unpick="' + esc( id ) + '">' + esc( t.remove ) + '</button></li>';
			} ).join( '' );
			$( '.matam-pick-n', ex ).textContent = Object.keys( picked ).length;
			recount();
		};
		var search = debounce( function () {
			var q = $( '.matam-pick-q', ex ).value;
			m.api( 'transfer/search?q=' + encodeURIComponent( q ) ).then( function ( r ) {
				var ul = $( '.matam-pick-results', ex );
				ul.innerHTML = r.posts.length ? r.posts.map( function ( p ) {
					return '<li><span>' + esc( p.title ) + ' <small class="matam-muted">' + esc( p.type + ' · ' + p.status + ' · ' + p.date ) + '</small></span><button type="button" class="button button-small" data-pick="' + p.id + '" data-title="' + esc( p.title ) + '">' + esc( t.add ) + '</button></li>';
				} ).join( '' ) : '<li class="matam-muted">' + esc( t.noResults ) + '</li>';
			} );
		}, 300 );
		$( '.matam-pick-q', ex ).addEventListener( 'input', search );
		ex.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-pick]' );
			if ( b ) {
				picked[ b.getAttribute( 'data-pick' ) ] = b.getAttribute( 'data-title' );
				drawPicked();
			}
			b = e.target.closest( '[data-unpick]' );
			if ( b ) {
				delete picked[ b.getAttribute( 'data-unpick' ) ];
				drawPicked();
			}
		} );
		search();
		recount();

		$( '.matam-ex-go', ex ).addEventListener( 'click', function () {
			var btn = this;
			var filters = exFilters();
			if ( 'pick' === filters.mode && ! filters.ids.length ) {
				m.toast( t.pickOne, true );
				return;
			}
			var options = { meta: $( '.matam-ex-meta', ex ).checked, layout: $( '.matam-ex-layout', ex ).checked, comments: $( '.matam-ex-comments', ex ).checked };
			var file = null;
			btn.disabled = true;
			var step = function ( offset ) {
				return m.api( 'transfer/export', { filters: filters, options: options, offset: offset } ).then( function ( r ) {
					if ( r.header ) {
						file = r.header;
						file.posts = [];
					}
					file.posts = file.posts.concat( r.posts );
					progress( ex, r.done, r.total );
					if ( r.next !== null && r.next !== undefined ) {
						return step( r.next );
					}
				} );
			};
			step( 0 ).then( function () {
				if ( ! file.posts.length ) {
					m.toast( t.nothing, true );
					return;
				}
				var blob = new Blob( [ JSON.stringify( file ) ], { type: 'application/json' } );
				var a = document.createElement( 'a' );
				a.href = URL.createObjectURL( blob );
				a.download = 'matam-posts-' + ( cfg.site || 'site' ) + '-' + new Date().toISOString().slice( 0, 10 ) + '.json';
				document.body.appendChild( a );
				a.click();
				setTimeout( function () {
					URL.revokeObjectURL( a.href );
					a.remove();
				}, 1000 );
				progress( ex, 1, 1, fmt( t.exported, num( file.posts.length ) ) );
				m.toast( fmt( t.exported, num( file.posts.length ) ) );
			} ).catch( function ( e ) {
				m.toast( e.message || t.error, true );
			} ).then( function () {
				btn.disabled = false;
			} );
		} );
	}

	/* ---------------------------------------------------------------- Import */
	var im = document.getElementById( 'matam-import' );
	if ( im ) {
		var data = null;
		var authors = {};
		var userOptions = $( '.matam-user-tpl', im ).innerHTML;

		var addPair = function ( from, to ) {
			var row = document.createElement( 'div' );
			row.className = 'matam-rep';
			row.innerHTML = '<input type="text" class="matam-rep-from" placeholder="' + esc( t.find ) + '" aria-label="' + esc( t.find ) + '" value="' + esc( from || '' ) + '" />' +
				'<span class="matam-rep-arrow" aria-hidden="true">→</span>' +
				'<input type="text" class="matam-rep-to" placeholder="' + esc( t.replaceWith ) + '" aria-label="' + esc( t.replaceWith ) + '" value="' + esc( to || '' ) + '" />' +
				'<button type="button" class="button-link matam-rep-del" aria-label="' + esc( t.remove ) + '">×</button>';
			$( '.matam-reps', im ).appendChild( row );
		};
		$( '.matam-rep-add', im ).addEventListener( 'click', function () {
			addPair();
		} );
		im.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '.matam-rep-del' ) ) {
				e.target.closest( '.matam-rep' ).remove();
			}
		} );

		var selectedPosts = function () {
			return $$( '.matam-im-table tbody input:checked', im ).map( function ( c ) {
				return data.posts[ parseInt( c.value, 10 ) ];
			} );
		};
		var updateCount = function () {
			if ( ! data ) {
				return;
			}
			var n = selectedPosts().length;
			$( '.matam-im-go', im ).textContent = fmt( t.importBtn, num( n ) );
			$( '.matam-im-go', im ).disabled = ! n;
			$( '.matam-im-selected', im ).textContent = num( n ) + ' / ' + num( data.posts.length );
		};
		im.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'matam-im-all' ) ) {
				$$( '.matam-im-table tbody input', im ).forEach( function ( c ) {
					c.checked = e.target.checked;
				} );
			}
			updateCount();
		} );

		var load = function ( file ) {
			var reader = new FileReader();
			reader.onload = function () {
				try {
					data = JSON.parse( reader.result );
				} catch ( err ) {
					data = null;
				}
				if ( ! data || data.format !== cfg.format || ! Array.isArray( data.posts ) ) {
					$( '.matam-im-summary', im ).textContent = t.badFile;
					$( '.matam-im-steps', im ).hidden = true;
					m.toast( t.badFile, true );
					return;
				}
				show();
			};
			reader.onerror = function () {
				m.toast( t.readError, true );
			};
			reader.readAsText( file );
		};
		$( '.matam-im-file', im ).addEventListener( 'change', function () {
			if ( this.files && this.files[ 0 ] ) {
				load( this.files[ 0 ] );
			}
		} );
		var zone = $( '.matam-dropzone', im );
		[ 'dragenter', 'dragover' ].forEach( function ( ev ) {
			zone.addEventListener( ev, function ( e ) {
				e.preventDefault();
				zone.classList.add( 'is-over' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( ev ) {
			zone.addEventListener( ev, function () {
				zone.classList.remove( 'is-over' );
			} );
		} );
		zone.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
			if ( e.dataTransfer.files[ 0 ] ) {
				load( e.dataTransfer.files[ 0 ] );
			}
		} );

		var show = function () {
			var imgs = 0, comments = 0;
			authors = {};
			data.posts.forEach( function ( p ) {
				imgs += ( p.images || [] ).length + ( p.featured ? 1 : 0 );
				comments += ( p.comments || [] ).length;
				var a = p.author || {};
				var key = a.login || a.email || '';
				if ( ! authors[ key ] ) {
					authors[ key ] = { login: a.login || '', email: a.email || '', name: a.name || a.login || '', posts: 0 };
				}
				authors[ key ].posts++;
			} );
			var site = data.site || {};
			$( '.matam-im-summary', im ).innerHTML = '<strong>' + esc( site.name || '' ) + '</strong> <span class="matam-muted">' + esc( site.url || '' ) + '</span><br>' +
				esc( num( data.posts.length ) + ' · ' + fmt( t.images, num( imgs ) ) + ( comments ? ' · ' + num( comments ) + ' ' + t.comments : '' ) );
			$( '.matam-im-commentsrow', im ).hidden = ! comments;

			// Suggest replacing the old domain with this one.
			$( '.matam-reps', im ).innerHTML = '';
			var oldHost = '';
			try {
				oldHost = new URL( site.url ).host;
			} catch ( err ) {
				oldHost = '';
			}
			if ( oldHost && oldHost !== cfg.host ) {
				addPair( oldHost, cfg.host );
			} else {
				addPair();
			}

			// Ask the site which posts are here already and which authors match.
			var posts = data.posts.map( function ( p ) {
				return { slug: p.slug, type: p.type };
			} );
			var alist = Object.keys( authors ).map( function ( k ) {
				return { login: authors[ k ].login, email: authors[ k ].email };
			} );
			m.api( 'transfer/check', { posts: posts, authors: alist } ).then( function ( r ) {
				var tb = $( '.matam-im-table tbody', im );
				tb.innerHTML = data.posts.map( function ( p, i ) {
					var c = r.posts[ i ] || {};
					var here = c.exists ? '<a class="matam-badge matam-badge--warn" href="' + esc( c.edit ) + '" target="_blank" rel="noopener">' + esc( t.already ) + '</a>' : '<span class="matam-badge matam-badge--ok">' + esc( t.new ) + '</span>';
					if ( ! c.type_exists ) {
						here = '<span class="matam-badge matam-badge--bad">' + esc( p.type ) + ' ?</span>';
					}
					var nImg = ( p.images || [] ).length + ( p.featured ? 1 : 0 );
					return '<tr><td><input type="checkbox" value="' + i + '" checked' + ( c.type_exists ? '' : ' disabled' ) + ' /></td>' +
						'<td><strong>' + esc( p.title || '—' ) + '</strong><div class="matam-muted">/' + esc( p.slug ) + '</div></td>' +
						'<td>' + esc( p.type ) + '</td><td>' + esc( p.status ) + '</td><td>' + esc( ( p.date || '' ).slice( 0, 10 ) ) + '</td>' +
						'<td>' + esc( ( p.author && ( p.author.name || p.author.login ) ) || '—' ) + '</td><td>' + nImg + '</td><td>' + here + '</td></tr>';
				} ).join( '' );
				var ab = $( '.matam-im-authors tbody', im );
				ab.innerHTML = Object.keys( authors ).map( function ( k, i ) {
					var a = authors[ k ];
					var match = r.authors[ i ] || {};
					return '<tr><td><strong>' + esc( a.name ) + '</strong><div class="matam-muted">' + esc( a.login + ( a.email ? ' · ' + a.email : '' ) ) + '</div></td><td>' + a.posts + '</td>' +
						'<td><select data-login="' + esc( a.login ) + '" data-match="' + ( match.user || 0 ) + '">' + userOptions + '</select> ' +
						( match.user ? '<span class="matam-badge matam-badge--ok">' + esc( t.matched ) + '</span>' : '' ) + '</td></tr>';
				} ).join( '' );
				$$( 'select[data-login]', ab ).forEach( function ( s ) {
					s.value = String( parseInt( s.getAttribute( 'data-match' ), 10 ) || cfg.me );
				} );
				$( '.matam-im-steps', im ).hidden = false;
				$( '.matam-im-report', im ).hidden = true;
				updateCount();
			} ).catch( function ( e ) {
				m.toast( e.message || t.error, true );
			} );
		};

		$( '.matam-im-go', im ).addEventListener( 'click', function () {
			var btn = this;
			var list = selectedPosts();
			if ( ! list.length ) {
				return;
			}
			var amap = {};
			$$( 'select[data-login]', im ).forEach( function ( s ) {
				amap[ s.getAttribute( 'data-login' ) ] = parseInt( s.value, 10 );
			} );
			var options = {
				replacements: $$( '.matam-rep', im ).map( function ( r ) {
					return [ $( '.matam-rep-from', r ).value, $( '.matam-rep-to', r ).value ];
				} ).filter( function ( p ) {
					return p[ 0 ] !== '';
				} ),
				'case': $( '.matam-im-case', im ).checked,
				authors: amap,
				duplicates: $( 'input[name="matam-dup"]:checked', im ).value,
				images: $( '.matam-im-images', im ).checked,
				dates: $( 'input[name="matam-dates"]:checked', im ).value,
				status: $( '.matam-im-status', im ).value,
				comments: $( '.matam-im-comments', im ).checked
			};
			var size = options.images ? 2 : 8;
			var tally = { created: 0, updated: 0, skipped: 0, failed: 0 };
			var report = $( '.matam-im-report tbody', im );
			report.innerHTML = '';
			$( '.matam-im-report', im ).hidden = false;
			btn.disabled = true;
			var labels = { created: [ t.created, 'ok' ], updated: [ t.updated, 'brand' ], skipped: [ t.skipped, '' ], failed: [ t.failed, 'bad' ] };
			var addRow = function ( r ) {
				tally[ r.action ] = ( tally[ r.action ] || 0 ) + 1;
				var l = labels[ r.action ] || [ r.action, '' ];
				var img = r.images ? ( r.images.downloaded + r.images.reused ) + ( r.images.failed ? ' / ' + r.images.failed + ' ✕' : '' ) : '';
				var links = r.id ? ' <span class="matam-rowacts"><a href="' + esc( r.edit ) + '" target="_blank" rel="noopener">' + esc( t.edit ) + '</a> · <a href="' + esc( r.view ) + '" target="_blank" rel="noopener">' + esc( t.view ) + '</a></span>' : '';
				var tr = document.createElement( 'tr' );
				tr.innerHTML = '<td><strong>' + esc( r.title ) + '</strong>' + links + '</td><td><span class="matam-badge' + ( l[ 1 ] ? ' matam-badge--' + l[ 1 ] : '' ) + '">' + esc( l[ 0 ] ) + '</span></td><td>' + esc( img ) + '</td><td class="matam-muted">' + ( r.notes || [] ).map( esc ).join( '<br>' ) + '</td>';
				report.appendChild( tr );
			};
			var i = 0;
			var step = function () {
				if ( i >= list.length ) {
					return Promise.resolve();
				}
				var batch = list.slice( i, i + size );
				return m.api( 'transfer/import', { posts: batch, options: options } ).then( function ( r ) {
					( r.results || [] ).forEach( addRow );
				}, function ( e ) {
					batch.forEach( function ( p ) {
						addRow( { title: p.title, action: 'failed', notes: [ e.message ] } );
					} );
				} ).then( function () {
					i += batch.length;
					progress( im, i, list.length );
					return step();
				} );
			};
			progress( im, 0, list.length );
			step().then( function () {
				var sum = fmt( t.importDone, num( tally.created ), num( tally.updated ), num( tally.skipped ), num( tally.failed ) );
				$( '.matam-im-report-sum', im ).textContent = sum;
				progress( im, 1, 1, sum );
				m.toast( sum, tally.failed > 0 );
				btn.disabled = false;
				$( '.matam-im-report', im ).scrollIntoView( { behavior: 'smooth', block: 'start' } );
			} );
		} );
	}

	/* ---------------------------------------------------------------- Replace */
	var rp = document.getElementById( 'matam-replace' );
	if ( rp ) {
		var lastFound = 0;
		var request = function () {
			return {
				find: $( '.matam-rp-find', rp ).value,
				replace: $( '.matam-rp-with', rp ).value,
				'case': $( '.matam-rp-case', rp ).checked,
				fields: checked( $( '[data-f="fields"]', rp ) ),
				filters: filtersOf( rp )
			};
		};
		var whereLabel = { title: t.title, content: t.content, excerpt: t.excerpt, meta: t.meta };
		var run = function ( dry, btn ) {
			var req = request();
			if ( ! req.find ) {
				m.toast( t.needFind, true );
				return Promise.resolve();
			}
			var rows = [], posts = 0, matches = 0;
			var tb = $( '.matam-rp-result tbody', rp );
			tb.innerHTML = '';
			$( '.matam-rp-result', rp ).hidden = false;
			btn.disabled = true;
			progress( rp, 0, 1, t.searching );
			var step = function ( cursor ) {
				req.cursor = cursor;
				req.dry = dry;
				return m.api( 'transfer/replace', req ).then( function ( r ) {
					r.rows.forEach( function ( row ) {
						posts++;
						matches += row.total;
						if ( rows.length < 300 ) {
							rows.push( row );
							var tr = document.createElement( 'tr' );
							tr.innerHTML = '<td><a href="' + esc( row.edit ) + '" target="_blank" rel="noopener">' + esc( row.title ) + '</a></td><td>' + num( row.total ) + '</td><td>' + Object.keys( row.counts ).map( function ( k ) {
								return '<span class="matam-badge">' + esc( ( whereLabel[ k ] || k ) + ' ' + row.counts[ k ] ) + '</span>';
							} ).join( ' ' ) + '</td>';
							tb.appendChild( tr );
						}
					} );
					progress( rp, 1, 2, fmt( t.found, num( matches ), num( posts ) ) );
					if ( r.more ) {
						return step( r.cursor );
					}
				} );
			};
			return step( 0 ).then( function () {
				var sum = matches ? fmt( t.found, num( matches ), num( posts ) ) : t.noMatches;
				if ( ! dry ) {
					sum = fmt( t.replaced, num( posts ) );
				}
				$( '.matam-rp-sum', rp ).textContent = sum;
				progress( rp, 1, 1, sum );
				lastFound = dry ? posts : 0;
				var go = $( '.matam-rp-go', rp );
				go.hidden = ! lastFound;
				go.textContent = fmt( t.replaceBtn, num( lastFound ) );
				m.toast( sum );
			} ).catch( function ( e ) {
				m.toast( e.message || t.error, true );
			} ).then( function () {
				btn.disabled = false;
			} );
		};
		$( '.matam-rp-preview', rp ).addEventListener( 'click', function () {
			run( true, this );
		} );
		$( '.matam-rp-go', rp ).addEventListener( 'click', function () {
			var req = request();
			// eslint-disable-next-line no-alert
			if ( window.confirm( fmt( t.confirmRep, req.find, req.replace, num( lastFound ) ) ) ) {
				run( false, this );
			}
		} );
		rp.addEventListener( 'input', function () {
			$( '.matam-rp-go', rp ).hidden = true;
		} );
	}
}() );
