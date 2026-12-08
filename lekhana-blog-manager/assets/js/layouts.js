/* Lekhana Blog Manager – Layouts screen (live preview) and Change layouts screen (batched migration with roll back). */
( function () {
	'use strict';
	var cfg = window.lekhanaLayouts || {};
	var t = cfg.i18n || {};
	var m = window.lekhana;

	function debounce( fn, ms ) {
		var timer;
		return function () {
			var args = arguments;
			clearTimeout( timer );
			timer = setTimeout( function () {
				fn.apply( null, args );
			}, ms );
		};
	}
	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s || '' ).replace( /%(\d\$)?s/g, function ( x, n ) {
			return n ? args[ parseInt( n, 10 ) - 1 ] : args[ i++ ];
		} );
	}
	function previewUrl( base, layout, design ) {
		var u = new URL( base, window.location.href );
		u.searchParams.set( 'lekhana_preview_layout', layout || 'theme' );
		u.searchParams.set( '_wpnonce', cfg.previewNonce );
		if ( design ) {
			u.searchParams.set( 'lekhana_design', design );
		}
		return u.toString();
	}

	/* ------------------------------------------------------------------
	 * Layouts screen.
	 * ---------------------------------------------------------------- */
	function layoutsScreen( form ) {
		var scope = form.getAttribute( 'data-scope' );
		var frame = document.getElementById( 'lekhana-lay-frame' );
		var stage = form.querySelector( '.lekhana-lay__stage' );
		var box = form.querySelector( '.lekhana-lay__frame' );
		var pageSel = document.getElementById( 'lekhana-lay-page' );
		var openLink = document.getElementById( 'lekhana-lay-open' );
		var device = 1280;
		var last = null;
		var lastLayout = null;
		var key = '';

		// Range and number, colour picker and text stay in step.
		form.addEventListener( 'input', function ( e ) {
			var el = e.target;
			var pair;
			if ( el.hasAttribute( 'data-for' ) ) {
				pair = document.getElementById( el.getAttribute( 'data-for' ) );
				if ( pair ) {
					pair.value = el.value;
				}
			} else if ( el.id ) {
				pair = form.querySelector( '[data-for="' + el.id + '"]' );
				if ( pair && ( 'color' !== pair.type || /^#[0-9a-f]{6}$/i.test( el.value ) ) ) {
					pair.value = el.value;
				}
			}
			schedule();
		} );
		form.addEventListener( 'change', function ( e ) {
			if ( 'layout' === e.target.name && 'masonry' === e.target.value ) {
				var ratio = document.getElementById( 'lekhana-d-image_ratio' );
				if ( ratio && '16/9' === ratio.value ) {
					ratio.value = 'auto';
				}
			}
			schedule();
		} );

		// Sortable lists: arrows and drag and drop.
		form.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-move]' );
			if ( ! b ) {
				return;
			}
			var li = b.closest( 'li' );
			var dir = parseInt( b.getAttribute( 'data-move' ), 10 );
			var other = dir < 0 ? li.previousElementSibling : li.nextElementSibling;
			if ( other ) {
				li.parentNode.insertBefore( li, dir < 0 ? other : other.nextElementSibling );
				b.focus();
				schedule();
			}
		} );
		var dragged = null;
		form.querySelectorAll( '.lekhana-lay__list.is-sortable' ).forEach( function ( ul ) {
			ul.addEventListener( 'dragstart', function ( e ) {
				dragged = e.target.closest( 'li' );
				if ( dragged ) {
					dragged.classList.add( 'is-drag' );
					e.dataTransfer.effectAllowed = 'move';
					e.dataTransfer.setData( 'text/plain', '' );
				}
			} );
			ul.addEventListener( 'dragover', function ( e ) {
				var over = e.target.closest( 'li' );
				if ( ! dragged || ! over || over === dragged || over.parentNode !== ul ) {
					return;
				}
				e.preventDefault();
				var r = over.getBoundingClientRect();
				ul.insertBefore( dragged, e.clientY > r.top + r.height / 2 ? over.nextElementSibling : over );
			} );
			ul.addEventListener( 'dragend', function () {
				if ( dragged ) {
					dragged.classList.remove( 'is-drag' );
				}
				dragged = null;
				schedule();
			} );
		} );

		var reset = form.querySelector( '[data-lekhana-reset]' );
		if ( reset ) {
			reset.addEventListener( 'click', function () {
				var input = document.createElement( 'input' );
				input.type = 'hidden';
				input.name = 'reset';
				input.value = '1';
				form.appendChild( input );
				form.submit();
			} );
		}

		function collect() {
			var data = new FormData( form );
			var design = {};
			data.forEach( function ( value, name ) {
				var mm = /^design\[([a-z0-9_]+)\](\[\])?$/.exec( name );
				if ( ! mm ) {
					return;
				}
				if ( mm[ 2 ] ) {
					design[ mm[ 1 ] ] = design[ mm[ 1 ] ] || [];
					if ( '' !== value ) {
						design[ mm[ 1 ] ].push( value );
					}
				} else {
					design[ mm[ 1 ] ] = value;
				}
			} );
			var layout = form.querySelector( 'input[name=layout]:checked' );
			return { layout: layout ? layout.value : 'theme', design: design };
		}

		function fit() {
			var w = stage.clientWidth;
			var h = stage.clientHeight;
			var scale = Math.min( 1, w / device );
			frame.style.width = device + 'px';
			frame.style.height = h / scale + 'px';
			frame.style.transform = 'scale(' + scale + ')';
			box.style.width = device * scale + 'px';
		}

		function load() {
			stage.classList.add( 'is-loading' );
			var url = previewUrl( pageSel.value, lastLayout, key );
			openLink.href = url;
			var u = new URL( url );
			u.searchParams.set( 'lekhana_frame', '1' );
			frame.src = u.toString();
		}
		frame.addEventListener( 'load', function () {
			stage.classList.remove( 'is-loading' );
			try {
				// Keep clicks inside the preview from leaving it.
				frame.contentDocument.addEventListener( 'click', function ( e ) {
					var a = e.target.closest && e.target.closest( 'a[href]' );
					if ( a ) {
						e.preventDefault();
					}
				} );
			} catch ( err ) {}
		} );

		function patch( vars, classes ) {
			var doc;
			try {
				doc = frame.contentDocument;
			} catch ( err ) {
				return false;
			}
			if ( ! doc ) {
				return false;
			}
			var sel = 'single' === scope ? '.lekhana-article' : '.lekhana-archive, .lekhana-posts:not(.lekhana-related .lekhana-posts)';
			var els = doc.querySelectorAll( sel );
			if ( ! els.length ) {
				return false;
			}
			els.forEach( function ( el ) {
				el.setAttribute( 'style', vars );
				Array.prototype.slice.call( el.classList ).forEach( function ( c ) {
					if ( /^lekhana-(hover|img|btn|cat|h|title)-/.test( c ) ) {
						el.classList.remove( c );
					}
				} );
				classes.split( ' ' ).forEach( function ( c ) {
					if ( c ) {
						el.classList.add( c );
					}
				} );
			} );
			if ( frame.contentWindow.lekhanaLayouts && doc.querySelector( '.lekhana-l-masonry' ) ) {
				doc.querySelectorAll( '.lekhana-l-masonry' ).forEach( frame.contentWindow.lekhanaLayouts.masonry );
			}
			return true;
		}

		var send = debounce( function ( force ) {
			var now = collect();
			var cssOnly = ! force && last && now.layout === lastLayout;
			if ( cssOnly ) {
				Object.keys( now.design ).forEach( function ( k ) {
					if ( JSON.stringify( now.design[ k ] ) !== JSON.stringify( last[ k ] ) && ( cfg.cssKeys || [] ).indexOf( k ) < 0 ) {
						cssOnly = false;
					}
				} );
			}
			m.api( 'layout-preview', { scope: scope, design: now.design } )
				.then( function ( res ) {
					key = res.key;
					if ( res.nonce ) {
						cfg.previewNonce = res.nonce;
					}
					last = now.design;
					lastLayout = now.layout;
					if ( ! cssOnly || ! patch( res.vars, res.classes ) ) {
						load();
					} else {
						openLink.href = previewUrl( pageSel.value, lastLayout, key );
					}
				} )
				.catch( function ( err ) {
					m.toast( err.message || t.error, true );
				} );
		}, 350 );
		function schedule() {
			send( false );
		}

		pageSel.addEventListener( 'change', function () {
			if ( key ) {
				load();
			}
		} );
		form.querySelectorAll( '[data-device]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				form.querySelectorAll( '[data-device]' ).forEach( function ( x ) {
					x.classList.toggle( 'is-active', x === b );
					x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
				} );
				device = parseInt( b.getAttribute( 'data-device' ), 10 );
				fit();
			} );
		} );
		window.addEventListener( 'resize', debounce( fit, 100 ) );
		fit();
		send( true );
	}

	/* ------------------------------------------------------------------
	 * Change layouts screen.
	 * ---------------------------------------------------------------- */
	function migScreen( root ) {
		var chosen = {}; // id => title
		var countEl = document.getElementById( 'lekhana-mig-count' );
		var samplesEl = document.getElementById( 'lekhana-mig-samples' );
		var frameWrap = root.querySelector( '.lekhana-mig__frame' );
		var frame = document.getElementById( 'lekhana-mig-frame' );
		var results = document.getElementById( 'lekhana-mig-results' );
		var moreBtn = document.getElementById( 'lekhana-mig-more' );
		var search = document.getElementById( 'lekhana-mig-search' );
		var chosenEl = document.getElementById( 'lekhana-mig-chosen' );
		var chosenN = document.getElementById( 'lekhana-mig-chosen-n' );
		var progress = document.getElementById( 'lekhana-mig-progress' );
		var applyBtn = document.getElementById( 'lekhana-mig-apply' );
		var page = 1;
		var samples = [];
		var current = 0;
		var busy = false;

		function val( name ) {
			var el = root.querySelector( 'input[name=' + name + ']:checked' );
			return el ? el.value : null;
		}
		function scope() {
			var type = val( 'lekhana_scope' );
			var types = Array.prototype.map.call( root.querySelectorAll( 'input[name=lekhana_types]:checked' ), function ( x ) {
				return x.value;
			} );
			var s = { type: type, post_types: types };
			if ( 'category' === type ) {
				s.term_id = document.getElementById( 'lekhana-mig-cat' ).value;
				s.children = document.getElementById( 'lekhana-mig-children' ).checked;
			}
			if ( 'posts' === type || 'post' === type ) {
				s.ids = Object.keys( chosen ).map( Number );
			}
			return s;
		}
		function valid( quiet ) {
			var s = scope();
			var msg = '';
			if ( ( 'posts' === s.type || 'post' === s.type ) && ! s.ids.length ) {
				msg = t.pick;
			} else if ( 'category' === s.type && ! s.term_id ) {
				msg = t.pickCat;
			}
			if ( msg && ! quiet ) {
				m.toast( msg, true );
			}
			return ! msg;
		}

		// Show the options of the chosen scope.
		function showOpts() {
			var type = val( 'lekhana_scope' );
			root.querySelectorAll( '.lekhana-mig__opt' ).forEach( function ( o ) {
				o.hidden = o.getAttribute( 'data-for' ).split( ' ' ).indexOf( type ) < 0;
			} );
			var allB = document.getElementById( 'lekhana-mig-all' );
			if ( allB ) {
				allB.hidden = 'post' === type;
			}
			if ( 'post' === type ) {
				var ids = Object.keys( chosen );
				ids.slice( 1 ).forEach( function ( id ) {
					delete chosen[ id ];
				} );
				renderChosen();
			}
			if ( ( 'posts' === type || 'post' === type ) && ! results.children.length ) {
				find( true );
			}
		}

		function renderChosen() {
			chosenEl.innerHTML = '';
			Object.keys( chosen ).forEach( function ( id ) {
				var li = document.createElement( 'li' );
				li.innerHTML = '<span>' + m.esc( chosen[ id ] ) + '</span> <button type="button" class="button-link" data-remove="' + id + '">' + m.esc( t.remove ) + '</button>';
				chosenEl.appendChild( li );
			} );
			chosenN.textContent = Object.keys( chosen ).length;
			results.querySelectorAll( '[data-add]' ).forEach( function ( b ) {
				b.setAttribute( 'aria-pressed', chosen[ b.getAttribute( 'data-add' ) ] ? 'true' : 'false' );
			} );
			recount();
		}

		function find( reset ) {
			if ( reset ) {
				page = 1;
				results.innerHTML = '';
			}
			var types = Array.prototype.map.call( root.querySelectorAll( 'input[name=lekhana_types]:checked' ), function ( x ) {
				return x.value;
			} ).join( ',' );
			m.api( 'layout-posts?search=' + encodeURIComponent( search.value ) + '&page=' + page + '&types=' + encodeURIComponent( types ) )
				.then( function ( res ) {
					if ( ! res.posts.length && 1 === page ) {
						results.innerHTML = '<li class="lekhana-muted">' + m.esc( t.noResults ) + '</li>';
					}
					res.posts.forEach( function ( p ) {
						var li = document.createElement( 'li' );
						li.innerHTML = '<button type="button" data-add="' + p.id + '" aria-pressed="' + ( chosen[ p.id ] ? 'true' : 'false' ) + '"><span class="lekhana-mig__t">' + m.esc( p.title ) + '</span><span class="lekhana-mig__s">' + m.esc( p.date ) + ' · ' + m.esc( p.status ) + ' · ' + m.esc( p.layout ) + '</span></button>';
						li.querySelector( 'button' ).setAttribute( 'data-title', p.title );
						results.appendChild( li );
					} );
					moreBtn.hidden = page >= res.pages;
				} )
				.catch( function ( err ) {
					m.toast( err.message, true );
				} );
		}
		search.addEventListener( 'input', debounce( function () {
			find( true );
		}, 300 ) );
		moreBtn.addEventListener( 'click', function () {
			page++;
			find( false );
		} );
		results.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-add]' );
			if ( ! b ) {
				return;
			}
			var id = b.getAttribute( 'data-add' );
			if ( 'post' === val( 'lekhana_scope' ) ) {
				chosen = {};
				chosen[ id ] = b.getAttribute( 'data-title' );
			} else if ( chosen[ id ] ) {
				delete chosen[ id ];
			} else {
				chosen[ id ] = b.getAttribute( 'data-title' );
			}
			renderChosen();
		} );
		var allBtn = document.getElementById( 'lekhana-mig-all' );
		if ( allBtn ) {
			allBtn.addEventListener( 'click', function () {
				var single = 'post' === val( 'lekhana_scope' );
				results.querySelectorAll( '[data-add]' ).forEach( function ( b, i ) {
					if ( ! single || 0 === i ) {
						if ( single ) {
							chosen = {};
						}
						chosen[ b.getAttribute( 'data-add' ) ] = b.getAttribute( 'data-title' );
					}
				} );
				renderChosen();
			} );
		}
		chosenEl.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-remove]' );
			if ( b ) {
				delete chosen[ b.getAttribute( 'data-remove' ) ];
				renderChosen();
			}
		} );

		// Count and samples.
		var recount = debounce( function () {
			if ( ! valid( true ) ) {
				countEl.textContent = '';
				samples = [];
				renderSamples();
				return;
			}
			m.api( 'layout-count', { scope: scope(), from: document.getElementById( 'lekhana-mig-from' ).value } )
				.then( function ( res ) {
					countEl.textContent = res.count ? fmt( t.willChange, res.count.toLocaleString() ) : t.none;
					countEl.classList.toggle( 'is-zero', ! res.count );
					samples = res.samples || [];
					current = 0;
					renderSamples();
				} )
				.catch( function ( err ) {
					countEl.textContent = err.message;
				} );
		}, 250 );

		function toLayout() {
			var v = val( 'lekhana_to' );
			if ( null === v ) {
				return null;
			}
			return '' === v ? cfg.singleLayout || 'theme' : v;
		}
		function renderSamples() {
			var to = toLayout();
			if ( ! samples.length || null === to ) {
				samplesEl.innerHTML = '<p class="lekhana-muted">' + m.esc( null === to ? t.pickTo : t.none ) + '</p>';
				frameWrap.hidden = true;
				return;
			}
			samplesEl.innerHTML = '';
			samples.forEach( function ( s, i ) {
				var b = document.createElement( 'button' );
				b.type = 'button';
				b.className = 'button' + ( i === current ? ' button-primary' : '' );
				b.textContent = s.title;
				b.addEventListener( 'click', function () {
					current = i;
					renderSamples();
				} );
				samplesEl.appendChild( b );
			} );
			var a = document.createElement( 'a' );
			a.href = previewUrl( samples[ current ].url, to );
			a.target = '_blank';
			a.rel = 'noopener';
			a.className = 'lekhana-mig__newtab';
			a.textContent = '↗';
			a.setAttribute( 'aria-label', 'Open in new tab' );
			samplesEl.appendChild( a );
			frameWrap.hidden = false;
			var u = new URL( previewUrl( samples[ current ].url, to ) );
			u.searchParams.set( 'lekhana_frame', '1' );
			if ( frame.getAttribute( 'src' ) !== u.toString() ) {
				frame.setAttribute( 'src', u.toString() );
			}
		}

		root.addEventListener( 'change', function ( e ) {
			var n = e.target.name;
			if ( 'lekhana_scope' === n ) {
				showOpts();
			}
			if ( 'lekhana_to' === n ) {
				renderSamples();
				return;
			}
			if ( 'lekhana_when' === n || 'lekhana-mig-at' === e.target.id ) {
				return;
			}
			recount();
		} );

		// Jobs.
		function setProgress( job, rolling ) {
			progress.hidden = false;
			var total = Math.max( 1, job.counts.total );
			var done = rolling ? job.counts.rolled : job.counts.done + ( job.counts.skipped || 0 );
			progress.querySelector( '.lekhana-bar > span' ).style.width = Math.min( 100, Math.round( ( done / total ) * 100 ) ) + '%';
			progress.querySelector( '[role=status]' ).textContent = fmt( t.progress, done.toLocaleString(), job.counts.total.toLocaleString() );
		}
		function loop( id, rolling ) {
			busy = true;
			applyBtn.disabled = true;
			var path = 'layout-jobs/' + id + ( rolling ? '/rollback' : '/run' );
			var last = -1;
			var step = function () {
				return m.api( path, {} ).then( function ( job ) {
					setProgress( job, rolling );
					if ( ( ! rolling && ( 'running' === job.status || 'planned' === job.status ) ) || ( rolling && 'rolling_back' === job.status ) ) {
						// Busy elsewhere (the background task holds the job): wait a little before asking again.
						var now = rolling ? job.counts.rolled : job.counts.done + ( job.counts.skipped || 0 );
						var wait = now === last ? 1500 : 0;
						last = now;
						return new Promise( function ( resolve ) {
							setTimeout( resolve, wait );
						} ).then( step );
					}
					return job;
				} );
			};
			return step()
				.then( function ( job ) {
					m.toast( rolling ? t.rolled : t.applied );
					return job;
				} )
				.catch( function ( err ) {
					m.toast( err.message || t.error, true );
				} )
				.then( function () {
					busy = false;
					applyBtn.disabled = false;
					loadJobs();
					recount();
				} );
		}
		applyBtn.addEventListener( 'click', function () {
			if ( busy || ! valid( false ) ) {
				return;
			}
			var to = val( 'lekhana_to' );
			if ( null === to ) {
				m.toast( t.pickTo, true );
				return;
			}
			var when = val( 'lekhana_when' );
			var at = document.getElementById( 'lekhana-mig-at' ).value;
			if ( 'later' === when && ! at ) {
				m.toast( t.when, true );
				return;
			}
			applyBtn.disabled = true;
			m.api( 'layout-jobs', { scope: scope(), from: document.getElementById( 'lekhana-mig-from' ).value, to: to, when: when, run_at: at } )
				.then( function ( job ) {
					if ( 'planned' === job.status ) {
						m.toast( t.scheduled );
						applyBtn.disabled = false;
						loadJobs();
						return;
					}
					setProgress( job, false );
					loop( job.id, false );
				} )
				.catch( function ( err ) {
					applyBtn.disabled = false;
					m.toast( err.message || t.error, true );
				} );
		} );

		var tbody = document.querySelector( '#lekhana-mig-jobs tbody' );
		function loadJobs() {
			m.api( 'layout-jobs' ).then( function ( jobs ) {
				if ( ! jobs.length ) {
					tbody.innerHTML = '<tr><td colspan="6" class="lekhana-muted">' + m.esc( t.empty ) + '</td></tr>';
					return;
				}
				var st = cfg.statuses || {};
				var badge = { planned: 'brand', running: 'warn', done: 'ok', rolling_back: 'warn', rolled_back: '', cancelled: '' };
				tbody.innerHTML = jobs
					.map( function ( j ) {
						var acts = '';
						if ( 'planned' === j.status ) {
							acts = '<button type="button" class="button button-small" data-run="' + j.id + '">' + m.esc( t.runNow ) + '</button> <button type="button" class="button-link" data-cancel="' + j.id + '">' + m.esc( t.cancel ) + '</button>';
						} else if ( 'running' === j.status ) {
							acts = '<button type="button" class="button button-small" data-run="' + j.id + '">' + m.esc( t.runNow ) + '</button>';
						} else if ( 'done' === j.status || 'rolling_back' === j.status ) {
							acts = '<button type="button" class="button button-small" data-rollback="' + j.id + '">' + m.esc( t.rollback ) + '</button>';
						}
						var when = 'planned' === j.status ? j.run_at : j.finished || j.created;
						return '<tr><td><strong>' + m.esc( j.title ) + '</strong>' + ( j.from ? '<br><span class="lekhana-muted">' + m.esc( j.from ) + ' →</span>' : '' ) + '</td>' +
							'<td><span class="lekhana-badge' + ( badge[ j.status ] ? ' lekhana-badge--' + badge[ j.status ] : '' ) + '">' + m.esc( st[ j.status ] || j.status ) + '</span></td>' +
							'<td>' + m.esc( fmt( t.counts, j.counts.done, j.counts.rolled ) ) + '</td>' +
							'<td>' + m.esc( when ) + '</td><td>' + m.esc( j.user ) + '</td><td class="lekhana-mig__acts">' + acts + '</td></tr>';
					} )
					.join( '' );
			} );
		}
		tbody.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( ! b || busy ) {
				return;
			}
			if ( b.hasAttribute( 'data-run' ) ) {
				loop( b.getAttribute( 'data-run' ), false );
			} else if ( b.hasAttribute( 'data-rollback' ) ) {
				if ( window.confirm( t.confirmRb ) ) {
					loop( b.getAttribute( 'data-rollback' ), true );
				}
			} else if ( b.hasAttribute( 'data-cancel' ) ) {
				if ( window.confirm( t.confirmDel ) ) {
					m.api( 'layout-jobs/' + b.getAttribute( 'data-cancel' ), null, 'DELETE' ).then( loadJobs ).catch( function ( err ) {
						m.toast( err.message, true );
					} );
				}
			}
		} );

		showOpts();
		recount();
		loadJobs();
	}

	var form = document.getElementById( 'lekhana-lay-form' );
	if ( form ) {
		layoutsScreen( form );
	}
	var mig = document.getElementById( 'lekhana-mig' );
	if ( mig ) {
		migScreen( mig );
	}
}() );
