/* Lekhana Blogger Pro – Intelligence screens (Content monitor, Topics, Overlaps, Google data, Performance). Plain JS. */
( function () {
	'use strict';
	var cfg = window.lkbpIntel || {};
	var m = window.lekhana || {};
	var t = cfg.i18n || {};
	var esc = m.esc || function ( s ) {
		return String( s == null ? '' : s );
	};
	var root = document.querySelector( '.lkbp-intel' );
	if ( ! root ) {
		return;
	}
	var screen = root.getAttribute( 'data-lkbp-screen' );

	function api( path, data, method ) {
		return m.api( cfg.rest + path.replace( /^\//, '' ), data, method );
	}
	function fail( e ) {
		m.toast( ( t.failed || 'Error:' ) + ' ' + ( e && e.message ? e.message : e ), true );
	}
	function el( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html.trim();
		return d.firstChild;
	}
	function busy( btn, on ) {
		if ( ! btn ) {
			return;
		}
		btn.disabled = on;
		btn.classList.toggle( 'is-busy', on );
	}
	// Modal helpers (shared #lkbp-modal).
	function modal( title, body, foot ) {
		document.getElementById( 'lkbp-modal-title' ).textContent = title;
		var b = document.getElementById( 'lkbp-modal-body' );
		var f = document.getElementById( 'lkbp-modal-foot' );
		b.innerHTML = body || '';
		f.innerHTML = foot || '<button type="button" class="button" data-lekhana-close>' + esc( t.close ) + '</button>';
		m.modal( 'lkbp-modal', true );
		return b;
	}
	function closeModal() {
		m.modal( 'lkbp-modal', false );
	}
	function L( key, fallback ) {
		return ( cfg.L && cfg.L[ key ] ) || fallback;
	}

	/* ------------------------------------------------------------
	 * Batched jobs: <button data-lkbp-run="monitor/scan">.
	 * ------------------------------------------------------------ */
	function runJob( btn ) {
		var path = btn.getAttribute( 'data-lkbp-run' );
		var box = btn.closest( '.lekhana-card' ) && btn.closest( '.lekhana-card' ).querySelector( '.lkbp-progress' ) || root.querySelector( '.lkbp-progress' );
		var bar = box ? box.querySelector( '.lekhana-bar span' ) : null;
		var txt = box ? box.querySelector( '.lkbp-progress__text' ) : null;
		var first = true;
		busy( btn, true );
		if ( box ) {
			box.hidden = false;
		}
		function step() {
			var data = first ? { restart: 1, full: btn.getAttribute( 'data-full' ) ? 1 : 0 } : {};
			first = false;
			api( path, data, 'POST' ).then( function ( r ) {
				if ( bar ) {
					bar.style.width = ( r.percent || 0 ) + '%';
				}
				if ( txt ) {
					txt.textContent = r.message || '';
				}
				if ( r.done ) {
					m.toast( r.message || t.done );
					setTimeout( function () {
						window.location.reload();
					}, 700 );
				} else {
					step();
				}
			} ).catch( function ( e ) {
				busy( btn, false );
				if ( txt ) {
					txt.textContent = e.message;
				}
				fail( e );
			} );
		}
		step();
	}
	document.addEventListener( 'click', function ( e ) {
		var run = e.target.closest( '[data-lkbp-run]' );
		if ( run ) {
			e.preventDefault();
			runJob( run );
			return;
		}
		var copy = e.target.closest( '[data-lkbp-copy]' );
		if ( copy ) {
			var input = document.querySelector( copy.getAttribute( 'data-lkbp-copy' ) );
			if ( input ) {
				input.select();
				( navigator.clipboard ? navigator.clipboard.writeText( input.value ) : Promise.resolve( document.execCommand( 'copy' ) ) ).then( function () {
					m.toast( t.done );
				} );
			}
		}
	} );

	/* ------------------------------------------------------------
	 * Content monitor.
	 * ------------------------------------------------------------ */
	if ( 'monitor' === screen ) {
		var types = cfg.issueTypes || {};
		var state = { issue: root.getAttribute( 'data-issue' ) || '', page: 1, search: '', status: '' };
		var list = document.getElementById( 'lkbp-monitor-list' );
		var current = null;

		var sevBadge = function ( sev ) {
			return 'bad' === sev ? 'lekhana-badge--bad' : ( 'warn' === sev ? 'lekhana-badge--warn' : '' );
		};

		var loadList = function () {
			list.innerHTML = '<p class="lekhana-empty"><span class="lekhana-spinner"></span></p>';
			var q = 'monitor/list?issue=' + encodeURIComponent( state.issue ) + '&page=' + state.page + '&search=' + encodeURIComponent( state.search ) + '&status=' + state.status;
			api( q ).then( function ( r ) {
				if ( ! r.rows.length ) {
					list.innerHTML = '<p class="lekhana-empty">' + esc( state.issue || state.search ? t.nothing : L( 'allGood', 'No issues found. Click "Check all posts now" if you have not run a full check yet.' ) ) + '</p>';
					return;
				}
				var h = '<table class="lekhana-table lkbp-monitor-table"><thead><tr><th>' + esc( L( 'post', 'Post' ) ) + '</th><th>' + esc( L( 'issues', 'Issues' ) ) + '</th><th></th></tr></thead><tbody>';
				r.rows.forEach( function ( row ) {
					h += '<tr><td><strong><a href="#" data-open="' + row.id + '">' + esc( row.title ) + '</a></strong><div class="lekhana-muted">' + esc( row.status ) + ' · ' + esc( row.date ) + '</div></td><td class="lkbp-badges">';
					row.issues.forEach( function ( i ) {
						h += '<span class="lekhana-badge ' + sevBadge( i.severity ) + '">' + esc( i.label ) + '</span> ';
					} );
					h += '</td><td class="lkbp-right"><button type="button" class="button" data-open="' + row.id + '">' + esc( L( 'review', 'Review & fix' ) ) + '</button></td></tr>';
				} );
				h += '</tbody></table>';
				if ( r.pages > 1 ) {
					h += '<div class="lkbp-pager">';
					for ( var p = 1; p <= r.pages; p++ ) {
						h += '<button type="button" class="button' + ( p === r.page ? ' button-primary' : '' ) + '" data-page="' + p + '">' + p + '</button>';
					}
					h += '<span class="lekhana-muted">' + esc( r.total ) + '</span></div>';
				}
				list.innerHTML = h;
			} ).catch( fail );
		};

		var thumbs = function ( items, name ) {
			return '<div class="lkbp-thumbs">' + items.map( function ( c ) {
				return '<label class="lkbp-thumb"><input type="radio" name="' + name + '" value="' + c.id + '"><img src="' + esc( c.thumb ) + '" alt=""><span>' + esc( c.title ) + '</span></label>';
			} ).join( '' ) + '</div>';
		};

		var issueHtml = function ( it, post ) {
			var ty = types[ it.key ] || { label: it.key, severity: 'info', problem: '', impact: '', fix: '' };
			var d = it.data || {};
			var a = '';
			switch ( it.key ) {
				case 'no_image':
					a += d.candidates && d.candidates.length ? '<p>' + esc( L( 'fromContent', 'Images used in this article:' ) ) + '</p>' + thumbs( d.candidates, 'img-' + post.id ) : '<p class="lekhana-muted">' + esc( L( 'noImages', 'The article has no images of its own. Pick one from the media library.' ) ) + '</p>';
					a += '<p class="lekhana-row"><button type="button" class="button" data-media>' + esc( L( 'library', 'Choose from media library…' ) ) + '</button><button type="button" class="button button-primary" data-fix="image">' + esc( L( 'setImage', 'Set as featured image' ) ) + '</button></p>';
					break;
				case 'no_excerpt':
				case 'no_metadesc':
					var what = 'no_excerpt' === it.key ? 'excerpt' : 'metadesc';
					if ( 'metadesc' === what ) {
						a += '<p class="lekhana-muted">' + esc( L( 'savedIn', 'Saved in:' ) ) + ' ' + esc( d.plugin_name || '' ) + '</p>';
					}
					a += '<textarea rows="3" class="large-text" data-text="' + what + '" maxlength="' + ( 'metadesc' === what ? 320 : 1000 ) + '"></textarea><p class="lekhana-help" data-count></p>';
					a += '<p class="lekhana-row"><button type="button" class="button" data-gen="' + what + '">' + esc( L( 'draft', 'Draft from the first sentences' ) ) + '</button>';
					if ( cfg.ai ) {
						a += '<button type="button" class="button" data-gen="' + what + '" data-ai="1">' + esc( L( 'draftAi', 'Draft with AI' ) ) + '</button>';
					}
					a += ( 'metadesc' === what && d.writable === false ) ? '<a class="button" href="' + esc( post.edit ) + '">' + esc( t.editPost ) + '</a>' : '<button type="button" class="button button-primary" data-fix="' + what + '">' + esc( L( 'save', 'Save' ) ) + '</button>';
					a += '</p>';
					break;
				case 'thin':
					a += '<p>' + esc( L( 'words', 'Words:' ) ) + ' <strong>' + esc( d.words ) + '</strong> · ' + esc( L( 'goal', 'complete articles have' ) ) + ' ' + esc( d.min ) + '+</p><p><a class="button" href="' + esc( post.edit ) + '">' + esc( t.editPost ) + '</a></p>';
					break;
				case 'outdated':
					a += '<p>' + esc( L( 'lastTouched', 'Days since last update or fact-check:' ) ) + ' <strong>' + esc( d.days ) + '</strong>' + ( d.year ? ' · ' + esc( L( 'oldYear', 'old year in the title:' ) ) + ' <strong>' + esc( d.year ) + '</strong>' : '' ) + '</p>';
					a += '<p class="lekhana-row"><a class="button" href="' + esc( post.edit ) + '">' + esc( t.editPost ) + '</a><button type="button" class="button button-primary" data-fix="factcheck">' + esc( L( 'factcheck', 'I reviewed it: mark as fact-checked today' ) ) + '</button></p>';
					break;
				case 'broken_internal':
				case 'broken_external':
					( d.links || [] ).forEach( function ( l ) {
						a += '<div class="lkbp-link-fix" data-url="' + esc( l.url ) + '"><p><code>' + esc( l.url ) + '</code> <span class="lekhana-badge lekhana-badge--bad">' + esc( l.status === -1 ? L( 'noConnect', 'no connection' ) : l.status ) + '</span></p>';
						if ( 'broken_internal' === it.key ) {
							if ( l.suggest && l.suggest.length ) {
								a += '<p class="lekhana-muted">' + esc( L( 'probably', 'Probably meant:' ) ) + '</p><ul class="lkbp-sugs">' + l.suggest.map( function ( s ) {
									return '<li><a href="' + esc( s.url ) + '" target="_blank" rel="noopener">' + esc( s.title ) + '</a> <button type="button" class="button button-small" data-fix="replace_link" data-target="' + s.id + '">' + esc( L( 'useThis', 'Link here instead' ) ) + '</button></li>';
								} ).join( '' ) + '</ul>';
							}
							a += '<p class="lekhana-row"><input type="search" class="regular-text" data-find placeholder="' + esc( L( 'findPost', 'Search for the right article…' ) ) + '"></p><ul class="lkbp-sugs" data-found></ul>';
						} else {
							a += '<p class="lekhana-row"><input type="url" class="regular-text" data-newurl placeholder="https://"><button type="button" class="button" data-fix="replace_link">' + esc( L( 'replace', 'Replace address' ) ) + '</button></p>';
						}
						a += '<p><button type="button" class="button-link" data-fix="unlink">' + esc( L( 'unlink', 'Remove the link, keep the text' ) ) + '</button></p></div>';
					} );
					break;
				case 'heading':
					a += d.h1 > 0 ? '<p>' + esc( L( 'h1count', 'H1 headings inside the text:' ) ) + ' <strong>' + esc( d.h1 ) + '</strong></p><p><button type="button" class="button button-primary" data-fix="heading">' + esc( L( 'toH2', 'Change them to H2' ) ) + '</button></p>' : '<p>' + esc( L( 'noTitle', 'The article has no title.' ) ) + ' <a href="' + esc( post.edit ) + '">' + esc( t.editPost ) + '</a></p>';
					break;
				case 'alt':
					a += '<div class="lkbp-alts">' + ( d.images || [] ).map( function ( img ) {
						return '<label class="lkbp-alt"><img src="' + esc( img.src ) + '" alt=""><span>' + ( img.index < 0 ? esc( L( 'featured', 'Featured image' ) ) : '' ) + '<input type="text" class="regular-text" data-alt="' + img.index + '" placeholder="' + esc( L( 'describe', 'Describe the image…' ) ) + '"></span></label>';
					} ).join( '' ) + '</div><p><label><input type="checkbox" data-media-too checked> ' + esc( L( 'mediaToo', 'Also save as the image\'s alt text in the media library (when it has none)' ) ) + '</label></p><p><button type="button" class="button button-primary" data-fix="alt">' + esc( L( 'saveAlt', 'Save alt texts' ) ) + '</button></p>';
					break;
				case 'no_internal_links':
					if ( d.suggestions && d.suggestions.length ) {
						a += '<ul class="lkbp-sugs lkbp-sugs--links">' + d.suggestions.map( function ( s ) {
							var how = s.anchor ? esc( L( 'wouldLink', 'We would link the words' ) ) + ' “<mark>' + esc( s.anchor ) + '</mark>” ' + esc( L( 'inText', 'in:' ) ) + ' <em>' + esc( s.context ) + '</em>' : esc( L( 'appendLine', 'No matching words in the text: we would add a "Read also" line at the end.' ) );
							return '<li><div><a href="' + esc( s.url ) + '" target="_blank" rel="noopener"><strong>' + esc( s.title ) + '</strong></a> <span class="lekhana-badge">' + esc( s.score ) + '% ' + esc( L( 'similar', 'similar' ) ) + '</span></div><div class="lekhana-muted">' + how + '</div><button type="button" class="button button-small" data-fix="link" data-target="' + s.id + '">' + esc( L( 'insertLink', 'Insert link' ) ) + '</button></li>';
						} ).join( '' ) + '</ul>';
					} else {
						a += '<p class="lekhana-muted">' + esc( L( 'noRelated', 'No related articles found yet. Run "Find topics now" on the Topics screen first.' ) ) + '</p>';
					}
					break;
				case 'no_category':
					a += ( d.suggestions || [] ).map( function ( s ) {
						return '<button type="button" class="button" data-fix="category" data-cat="' + s.id + '">' + esc( s.name ) + '</button> <span class="lekhana-muted">' + esc( s.why ) + '</span><br>';
					} ).join( '' );
					a += '<p class="lekhana-row"><select data-cat-select><option value="">' + esc( L( 'other', 'Another category…' ) ) + '</option>' + ( d.all || [] ).map( function ( c ) {
						return '<option value="' + c.id + '">' + esc( c.name ) + '</option>';
					} ).join( '' ) + '</select><button type="button" class="button" data-fix="category">' + esc( L( 'assign', 'Assign' ) ) + '</button></p>';
					break;
				case 'duplicate_title':
					a += '<ul>' + ( d.posts || [] ).map( function ( p ) {
						return '<li><a href="' + esc( p.edit ) + '">' + esc( p.title ) + '</a> <span class="lekhana-muted">' + esc( p.status ) + ' · ' + esc( p.date ) + '</span></li>';
					} ).join( '' ) + '</ul><p class="lekhana-row"><a class="button" href="' + esc( post.edit ) + '">' + esc( t.editPost ) + '</a><a class="button-link" href="admin.php?page=lekhana-overlaps">' + esc( L( 'overlaps', 'See overlapping articles' ) ) + '</a></p>';
					break;
				case 'no_author_info':
					a += '<p>' + esc( d.name ) + '</p>' + ( d.can_edit ? '<p><a class="button" href="' + esc( d.edit ) + '">' + esc( L( 'editProfile', 'Edit the author profile' ) ) + '</a></p>' : '' );
					break;
				case 'no_schema':
					a += d.can ? '<p><button type="button" class="button button-primary" data-schema-on>' + esc( L( 'schemaOn', 'Turn on Article schema' ) ) + '</button></p>' : '';
					break;
			}
			return '<section class="lkbp-issue lkbp-sev-' + esc( ty.severity ) + ( it.ignored ? ' is-ignored' : '' ) + '" data-key="' + esc( it.key ) + '">' +
				'<header><h3>' + esc( ty.label ) + '</h3>' + ( it.ignored ? '<span class="lekhana-badge">' + esc( L( 'ignored', 'Ignored' ) ) + '</span>' : '' ) + '</header>' +
				'<dl><dt>' + esc( L( 'problem', 'Problem' ) ) + '</dt><dd>' + esc( ty.problem ) + '</dd><dt>' + esc( L( 'impact', 'Why it matters' ) ) + '</dt><dd>' + esc( ty.impact ) + '</dd><dt>' + esc( L( 'fix', 'Suggested fix' ) ) + '</dt><dd>' + esc( ty.fix ) + '</dd></dl>' +
				'<div class="lkbp-issue__act">' + a + '</div>' +
				'<p class="lkbp-issue__ignore"><button type="button" class="button-link" data-fix="' + ( it.ignored ? 'unignore' : 'ignore' ) + '" data-issue="' + esc( it.key ) + '">' + esc( it.ignored ? L( 'unignore', 'Show this issue again' ) : L( 'ignore', 'Ignore for this post' ) ) + '</button></p></section>';
		};

		var renderPost = function ( post ) {
			current = post;
			var body = '<p class="lekhana-row"><a href="' + esc( post.edit ) + '" class="button">' + esc( t.editPost ) + '</a><a href="' + esc( post.url ) + '" class="button-link" target="_blank" rel="noopener">' + esc( t.view ) + '</a><span class="lekhana-muted">' + esc( post.words ) + ' ' + esc( L( 'wordsShort', 'words' ) ) + '</span></p>';
			if ( ! post.issues.length ) {
				body += '<p class="lekhana-empty">' + esc( L( 'noIssues', 'No issues left in this post.' ) ) + '</p>';
			}
			post.issues.forEach( function ( it ) {
				body += issueHtml( it, post );
			} );
			var b = modal( post.title, body );
			b.querySelectorAll( '[data-text]' ).forEach( function ( ta ) {
				ta.value = 'excerpt' === ta.getAttribute( 'data-text' ) ? ( post.excerpt || '' ) : ( post.metadesc || '' );
				countChars( ta );
			} );
		};

		var countChars = function ( ta ) {
			var c = ta.parentNode.querySelector( '[data-count]' );
			if ( c ) {
				var n = ta.value.length;
				c.textContent = n + ' ' + L( 'chars', 'characters' ) + ( 'metadesc' === ta.getAttribute( 'data-text' ) ? ( n > 155 ? ' – ' + L( 'tooLong', 'Google usually cuts after about 155.' ) : '' ) : '' );
			}
		};

		var openPost = function ( id ) {
			modal( t.loading, '<p class="lekhana-empty"><span class="lekhana-spinner"></span></p>' );
			api( 'monitor/post/' + id ).then( renderPost ).catch( fail );
		};

		var fix = function ( btn ) {
			var sec = btn.closest( '.lkbp-issue' );
			var name = btn.getAttribute( 'data-fix' );
			var data = { fix: name };
			if ( 'image' === name ) {
				var picked = sec.querySelector( 'input[type=radio]:checked' );
				data.image_id = picked ? picked.value : sec.getAttribute( 'data-picked' );
				if ( ! data.image_id ) {
					m.toast( L( 'pickImage', 'Pick an image first.' ), true );
					return;
				}
			} else if ( 'excerpt' === name || 'metadesc' === name ) {
				data.text = sec.querySelector( '[data-text]' ).value;
			} else if ( 'alt' === name ) {
				data.alts = {};
				sec.querySelectorAll( '[data-alt]' ).forEach( function ( i ) {
					if ( i.value.trim() !== '' ) {
						data.alts[ i.getAttribute( 'data-alt' ) ] = i.value.trim();
					}
				} );
				data.media = sec.querySelector( '[data-media-too]' ).checked ? 1 : 0;
				if ( ! Object.keys( data.alts ).length ) {
					m.toast( L( 'typeAlt', 'Type at least one description.' ), true );
					return;
				}
			} else if ( 'link' === name ) {
				data.target = btn.getAttribute( 'data-target' );
			} else if ( 'replace_link' === name || 'unlink' === name ) {
				var wrap = btn.closest( '.lkbp-link-fix' );
				data.url = wrap.getAttribute( 'data-url' );
				if ( btn.getAttribute( 'data-target' ) ) {
					data.target = btn.getAttribute( 'data-target' );
				} else if ( wrap.querySelector( '[data-newurl]' ) ) {
					data.new_url = wrap.querySelector( '[data-newurl]' ).value;
				}
			} else if ( 'category' === name ) {
				data.category = btn.getAttribute( 'data-cat' ) || ( sec.querySelector( '[data-cat-select]' ) || {} ).value;
			} else if ( 'ignore' === name || 'unignore' === name ) {
				data.issue = btn.getAttribute( 'data-issue' );
			}
			busy( btn, true );
			api( 'monitor/post/' + current.id, data, 'POST' ).then( function ( post ) {
				m.toast( t.saved );
				renderPost( post );
				loadList();
			} ).catch( function ( e ) {
				busy( btn, false );
				fail( e );
			} );
		};

		document.addEventListener( 'click', function ( e ) {
			var tile = e.target.closest( '.lkbp-issue-tile' );
			if ( tile ) {
				root.querySelectorAll( '.lkbp-issue-tile' ).forEach( function ( x ) {
					x.classList.toggle( 'is-active', x === tile );
				} );
				state.issue = tile.getAttribute( 'data-issue' );
				state.page = 1;
				loadList();
				return;
			}
			var open = e.target.closest( '[data-open]' );
			if ( open ) {
				e.preventDefault();
				openPost( open.getAttribute( 'data-open' ) );
				return;
			}
			var pg = e.target.closest( '[data-page]' );
			if ( pg ) {
				state.page = parseInt( pg.getAttribute( 'data-page' ), 10 );
				loadList();
				return;
			}
			var f = e.target.closest( '[data-fix]' );
			if ( f && current ) {
				fix( f );
				return;
			}
			var gen = e.target.closest( '[data-gen]' );
			if ( gen && current ) {
				var ta = gen.closest( '.lkbp-issue' ).querySelector( '[data-text]' );
				busy( gen, true );
				api( 'monitor/post/' + current.id + '/generate', { what: gen.getAttribute( 'data-gen' ), ai: gen.getAttribute( 'data-ai' ) ? 1 : 0 }, 'POST' ).then( function ( r ) {
					busy( gen, false );
					ta.value = r.text;
					countChars( ta );
					ta.focus();
				} ).catch( function ( er ) {
					busy( gen, false );
					fail( er );
				} );
				return;
			}
			var media = e.target.closest( '[data-media]' );
			if ( media && window.wp && wp.media ) {
				var sec = media.closest( '.lkbp-issue' );
				var frame = wp.media( { title: L( 'chooseImage', 'Choose an image' ), library: { type: 'image' }, multiple: false } );
				frame.on( 'select', function () {
					var att = frame.state().get( 'selection' ).first().toJSON();
					sec.setAttribute( 'data-picked', att.id );
					sec.querySelectorAll( 'input[type=radio]' ).forEach( function ( r ) {
						r.checked = false;
					} );
					var th = sec.querySelector( '.lkbp-thumbs' );
					if ( ! th ) {
						th = el( '<div class="lkbp-thumbs"></div>' );
						media.parentNode.parentNode.insertBefore( th, media.parentNode );
					}
					var src = att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url;
					th.appendChild( el( '<label class="lkbp-thumb"><input type="radio" name="img-' + current.id + '" value="' + att.id + '" checked><img src="' + esc( src ) + '" alt=""><span>' + esc( att.title ) + '</span></label>' ) );
				} );
				frame.open();
				return;
			}
			if ( e.target.closest( '[data-schema-on]' ) ) {
				api( 'monitor/schema', { on: 1 }, 'POST' ).then( function () {
					m.toast( t.saved );
					var tg = document.getElementById( 'lkbp-schema-toggle' );
					if ( tg ) {
						tg.checked = true;
					}
					openPost( current.id );
				} ).catch( fail );
			}
		} );

		var findTimer = null;
		document.addEventListener( 'input', function ( e ) {
			if ( e.target.matches( '[data-text]' ) ) {
				countChars( e.target );
			}
			if ( e.target.matches( '[data-find]' ) ) {
				var inp = e.target;
				clearTimeout( findTimer );
				findTimer = setTimeout( function () {
					var out = inp.closest( '.lkbp-link-fix' ).querySelector( '[data-found]' );
					if ( inp.value.trim().length < 2 ) {
						out.innerHTML = '';
						return;
					}
					api( 'monitor/find?search=' + encodeURIComponent( inp.value ) ).then( function ( r ) {
						out.innerHTML = r.map( function ( s ) {
							return '<li>' + esc( s.title ) + ' <button type="button" class="button button-small" data-fix="replace_link" data-target="' + s.id + '">' + esc( L( 'useThis', 'Link here instead' ) ) + '</button></li>';
						} ).join( '' );
					} ).catch( fail );
				}, 300 );
			}
		} );

		var searchBox = document.getElementById( 'lkbp-monitor-search' );
		var searchTimer = null;
		searchBox.addEventListener( 'input', function () {
			clearTimeout( searchTimer );
			searchTimer = setTimeout( function () {
				state.search = searchBox.value;
				state.page = 1;
				loadList();
			}, 350 );
		} );
		document.getElementById( 'lkbp-monitor-status' ).addEventListener( 'change', function ( e ) {
			state.status = e.target.value;
			state.page = 1;
			loadList();
		} );
		var toggle = document.getElementById( 'lkbp-schema-toggle' );
		if ( toggle ) {
			toggle.addEventListener( 'change', function () {
				api( 'monitor/schema', { on: toggle.checked ? 1 : 0 }, 'POST' ).then( function () {
					m.toast( t.saved );
				} ).catch( fail );
			} );
		}
		var probe = document.getElementById( 'lkbp-schema-probe' );
		if ( probe ) {
			probe.addEventListener( 'click', function () {
				busy( probe, true );
				api( 'monitor/schema', { probe: 1 }, 'POST' ).then( function ( r ) {
					busy( probe, false );
					m.toast( r.source.label );
				} ).catch( function ( e ) {
					busy( probe, false );
					fail( e );
				} );
			} );
		}
		loadList();
		var openId = root.getAttribute( 'data-open-post' );
		if ( openId && '0' !== openId ) {
			openPost( openId );
		}
	}

	/* ------------------------------------------------------------
	 * Topics.
	 * ------------------------------------------------------------ */
	if ( 'topics' === screen ) {
		var dataEl = document.getElementById( 'lkbp-topics-data' );
		var holder = document.getElementById( 'lkbp-topics' );
		var topics = dataEl ? JSON.parse( dataEl.textContent ) : [];
		var renderTopics = function () {
			if ( ! holder ) {
				return;
			}
			holder.innerHTML = topics.map( function ( tp ) {
				var posts = tp.posts.map( function ( p ) {
					return '<li><a href="' + esc( p.edit ) + '">' + esc( p.title ) + '</a> <span class="lekhana-badge" title="' + esc( L( 'fit', 'How well it fits the topic' ) ) + '">' + p.score + '%</span>' +
						( p.links ? ' <span class="lekhana-badge lekhana-badge--ok">' + esc( p.links ) + ' ' + esc( L( 'linksIn', 'links to the topic' ) ) + '</span>' : ' <span class="lekhana-badge lekhana-badge--warn">' + esc( L( 'noLinksIn', 'no links to the topic' ) ) + '</span>' ) +
						' <button type="button" class="button-link" data-topic-act="links" data-post="' + p.id + '">' + esc( L( 'addRelated', 'Add "Related reading"' ) ) + '</button></li>';
				} ).join( '' );
				return '<article class="lekhana-card lkbp-topic" data-topic="' + tp.id + '">' +
					'<header class="lkbp-topic__head"><div><h2 class="lkbp-topic__name">' + esc( tp.label ) + ' <button type="button" class="button-link" data-topic-act="rename" title="' + esc( L( 'rename', 'Rename' ) ) + '"><span class="dashicons dashicons-edit"></span></button></h2>' +
					'<div class="lkbp-chips">' + tp.keywords.map( function ( k ) {
						return '<span class="lkbp-chip">' + esc( k ) + '</span>';
					} ).join( '' ) + '</div></div><div class="lkbp-topic__count"><strong>' + tp.posts.length + '</strong> ' + esc( L( 'articles', 'articles' ) ) + '</div></header>' +
					'<ul class="lkbp-topic__posts">' + posts + '</ul>' +
					'<div class="lkbp-topic__suggest"><h3>' + esc( L( 'suggestions', 'Suggestions' ) ) + '</h3><ul>' +
					( tp.unlinked ? '<li><strong>' + esc( L( 'linkThem', 'Link related articles' ) ) + '</strong> – ' + esc( tp.unlinked + ' ' + L( 'unlinkedText', 'of these articles do not link to any other article of the topic. A "Related reading" list at the end of each helps readers and search engines.' ) ) + ' <button type="button" class="button button-small" data-topic-act="links">' + esc( L( 'linkAll', 'Add to all articles of the topic' ) ) + '</button></li>' : '' ) +
					( tp.pillar ? '<li><strong>' + esc( L( 'pillar', 'Pillar article' ) ) + '</strong> – <a href="' + esc( tp.pillar.edit ) + '">' + esc( tp.pillar.title ) + '</a> <span class="lekhana-badge">' + esc( tp.pillar.status ) + '</span></li>' : '<li><strong>' + esc( L( 'createPillar', 'Create a pillar article' ) ) + '</strong> – ' + esc( L( 'pillarText', 'One overview article that introduces the topic and links to every article in it. We create a draft outline for you to write.' ) ) + ' <button type="button" class="button button-small" data-topic-act="pillar">' + esc( L( 'createDraft', 'Create draft' ) ) + '</button>' + ( cfg.ai ? ' <button type="button" class="button button-small" data-topic-act="pillar" data-ai="1">' + esc( L( 'createDraftAi', 'Create draft with AI outline' ) ) + '</button>' : '' ) + '</li>' ) +
					'<li><strong>' + esc( L( 'collection', 'Create a topic collection' ) ) + '</strong> – ' + esc( L( 'collectionText', 'Group these articles so readers can browse them together.' ) ) + ' <button type="button" class="button button-small" data-topic-act="collection">' + esc( L( 'createCollection', 'Create collection' ) ) + '</button></li>' +
					'<li><strong>' + esc( L( 'missing', 'Missing supporting topics' ) ) + '</strong> – ' + esc( L( 'missingText', 'Subjects your articles mention but never cover in their own article.' ) ) + ' <button type="button" class="button button-small" data-topic-act="missing">' + esc( L( 'findMissing', 'Find them' ) ) + '</button>' + ( cfg.ai ? ' <button type="button" class="button button-small" data-topic-act="missing" data-ai="1">' + esc( L( 'findMissingAi', 'Ask AI' ) ) + '</button>' : '' ) + '<div class="lkbp-missing"></div></li>' +
					'<li><label><input type="checkbox" data-box="' + tp.id + '"' + ( tp.box ? ' checked' : '' ) + '> <strong>' + esc( L( 'boxLabel', 'Add a related content section' ) ) + '</strong> – ' + esc( L( 'boxText', 'Show a "More on this topic" box under each of these articles.' ) ) + '</label></li>' +
					'</ul></div></article>';
			} ).join( '' );
		};
		renderTopics();
		var topicOf = function ( node ) {
			var art = node.closest( '[data-topic]' );
			return art ? art.getAttribute( 'data-topic' ) : null;
		};
		document.addEventListener( 'change', function ( e ) {
			var box = e.target.closest( '[data-box]' );
			if ( box ) {
				api( 'topics/box', { topic: box.getAttribute( 'data-box' ), on: box.checked ? 1 : 0 }, 'POST' ).then( function () {
					m.toast( t.saved );
				} ).catch( fail );
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-topic-act]' );
			if ( ! b ) {
				return;
			}
			var id = topicOf( b );
			var act = b.getAttribute( 'data-topic-act' );
			var data = { ai: b.getAttribute( 'data-ai' ) ? 1 : 0 };
			if ( 'rename' === act ) {
				var cur = b.closest( '.lkbp-topic__name' ).firstChild.textContent.trim();
				var nn = window.prompt( L( 'newName', 'New name for this topic:' ), cur );
				if ( ! nn ) {
					return;
				}
				data.label = nn;
			}
			if ( 'links' === act ) {
				if ( b.getAttribute( 'data-post' ) ) {
					data.post_id = b.getAttribute( 'data-post' );
				} else if ( ! window.confirm( L( 'confirmLinks', 'Add or refresh a "Related reading" list at the end of every article in this topic?' ) ) ) {
					return;
				}
			}
			busy( b, true );
			api( 'topics/' + id + '/' + act, data, 'POST' ).then( function ( r ) {
				busy( b, false );
				if ( 'rename' === act ) {
					topics.forEach( function ( tp ) {
						if ( String( tp.id ) === String( id ) ) {
							tp.label = r.label;
						}
					} );
					renderTopics();
				} else if ( 'pillar' === act ) {
					modal( L( 'pillarReady', 'Pillar draft created' ), '<p>' + esc( L( 'pillarReadyText', 'A draft with an outline and links to every article of the topic is ready. Nothing is published.' ) ) + '</p>', '<a class="button button-primary" href="' + esc( r.edit ) + '">' + esc( L( 'openDraft', 'Open the draft' ) ) + '</a>' );
				} else if ( 'collection' === act ) {
					m.toast( L( 'collectionDone', 'Collection created.' ) );
					if ( r.link ) {
						modal( L( 'collectionDone', 'Collection created.' ), '<p>' + esc( 'lekhana_group' === r.taxonomy ? L( 'groupMade', 'The articles were added to a new collection.' ) : L( 'tagMade', 'The articles got a new tag with the topic name.' ) ) + '</p>', '<a class="button" href="' + esc( r.link ) + '">' + esc( L( 'open', 'Open' ) ) + '</a>' );
					}
				} else if ( 'missing' === act ) {
					var out = b.closest( 'li' ).querySelector( '.lkbp-missing' );
					out.innerHTML = r.ideas.length ? '<ul>' + r.ideas.map( function ( i ) {
						return '<li><strong>' + esc( i.title ) + '</strong> <span class="lekhana-muted">' + esc( i.why ) + '</span> <button type="button" class="button button-small" data-topic-draft="' + esc( i.title ) + '">' + esc( L( 'draftIt', 'Create draft' ) ) + '</button></li>';
					} ).join( '' ) + '</ul>' : '<p class="lekhana-muted">' + esc( L( 'noMissing', 'Nothing missing found: the subjects mentioned in these articles already have their own articles.' ) ) + '</p>';
				} else if ( 'links' === act ) {
					m.toast( ( r.done || 0 ) + ' ' + L( 'updated', 'articles updated.' ) + ( r.errors && r.errors.length ? ' ' + r.errors.join( '; ' ) : '' ), r.errors && r.errors.length );
				}
			} ).catch( function ( er ) {
				busy( b, false );
				fail( er );
			} );
		} );
		document.addEventListener( 'click', function ( e ) {
			var d = e.target.closest( '[data-topic-draft]' );
			if ( ! d ) {
				return;
			}
			busy( d, true );
			api( 'topics/' + topicOf( d ) + '/draft', { title: d.getAttribute( 'data-topic-draft' ) }, 'POST' ).then( function ( r ) {
				d.outerHTML = '<a class="button button-small" href="' + esc( r.edit ) + '">' + esc( L( 'openDraft', 'Open the draft' ) ) + '</a>';
			} ).catch( function ( er ) {
				busy( d, false );
				fail( er );
			} );
		} );
		var all = root.querySelector( '[data-lkbp-box="all"]' );
		if ( all ) {
			all.addEventListener( 'change', function () {
				api( 'topics/box', { topic: 'all', on: all.checked ? 1 : 0 }, 'POST' ).then( function () {
					m.toast( t.saved );
				} ).catch( fail );
			} );
		}
	}

	/* ------------------------------------------------------------
	 * Overlaps (cannibalization).
	 * ------------------------------------------------------------ */
	if ( 'overlaps' === screen ) {
		var status = root.getAttribute( 'data-status' ) || 'open';
		var box = document.getElementById( 'lkbp-pairs' );
		var pairs = {};
		var side = function ( s, main ) {
			return '<div class="lkbp-side' + ( s.id === main ? ' is-main' : '' ) + '"><h3><a href="' + esc( s.url ) + '" target="_blank" rel="noopener">' + esc( s.title ) + '</a></h3>' +
				'<p class="lekhana-muted">' + esc( s.date ) + ' · ' + esc( s.words ) + ' ' + esc( L( 'wordsShort', 'words' ) ) + ( s.clicks !== null ? ' · ' + esc( s.clicks ) + ' ' + esc( L( 'clicks', 'clicks (28 days)' ) ) : '' ) + ( s.keyword ? ' · ' + esc( L( 'keyword', 'focus keyword' ) ) + ': “' + esc( s.keyword ) + '”' : '' ) + ( 'publish' !== s.status ? ' · <span class="lekhana-badge">' + esc( s.status ) + '</span>' : '' ) + '</p>' +
				( s.id === main ? '<span class="lekhana-badge lekhana-badge--brand">' + esc( L( 'suggestedMain', 'Suggested main article' ) ) + '</span> ' : '' ) + '<a href="' + esc( s.edit ) + '" class="button-link">' + esc( t.editPost ) + '</a></div>';
		};
		var load = function () {
			box.innerHTML = '<p class="lekhana-empty"><span class="lekhana-spinner"></span></p>';
			api( 'cannibal/list?status=' + status ).then( function ( r ) {
				if ( ! r.rows.length ) {
					box.innerHTML = '<div class="lekhana-card lekhana-empty"><p>' + esc( 'open' === status ? L( 'noPairs', 'No overlapping articles to review. Good!' ) : t.nothing ) + '</p></div>';
					return;
				}
				box.innerHTML = r.rows.map( function ( p ) {
					pairs[ p.id ] = p;
					var c = p.score >= 70 ? '#f04438' : ( p.score >= 50 ? '#f79009' : '#667085' );
					var actions = 'open' === p.status ?
						'<button type="button" class="button" data-pair-act="link">' + esc( L( 'actLink', 'Link them together' ) ) + '</button>' +
						'<button type="button" class="button" data-pair-act="merge">' + esc( L( 'actMerge', 'Merge…' ) ) + '</button>' +
						'<button type="button" class="button" data-pair-act="redirect">' + esc( L( 'actRedirect', 'Redirect one…' ) ) + '</button>' +
						'<button type="button" class="button" data-pair-act="angle">' + esc( L( 'actAngle', 'Change the angle…' ) ) + '</button>' +
						'<button type="button" class="button-link" data-pair-act="keep">' + esc( L( 'actKeep', 'Keep both as they are' ) ) + '</button>' :
						'<span class="lekhana-badge lekhana-badge--brand">' + esc( p.label ) + '</span>' + ( p.note ? ' <span class="lekhana-muted">' + esc( p.note ) + '</span>' : '' ) + ' <button type="button" class="button-link" data-pair-act="reopen">' + esc( L( 'reopen', 'Review again' ) ) + '</button>';
					return '<article class="lekhana-card lkbp-pair" data-pair="' + p.id + '">' +
						'<header class="lkbp-pair__head"><span class="lekhana-score" style="--v:' + p.score + ';--c:' + c + '"><span>' + p.score + '</span></span><div><strong>' + esc( p.advice.level ) + '</strong><div class="lekhana-muted">' + esc( p.advice.text ) + '</div></div></header>' +
						'<div class="lkbp-pair__sides">' + side( p.a, p.main.main ) + side( p.b, p.main.main ) + '</div>' +
						'<div class="lkbp-pair__why"><strong>' + esc( L( 'whyFlagged', 'Why we flagged them' ) ) + '</strong><ul>' + p.reasons.map( function ( x ) {
							return '<li>' + esc( x ) + '</li>';
						} ).join( '' ) + '</ul><p class="lekhana-muted">' + esc( L( 'mainWhy', 'If you merge or redirect, we suggest keeping the highlighted article because' ) ) + ' ' + esc( p.main.why ) + '.</p></div>' +
						'<footer class="lekhana-row lkbp-pair__acts">' + actions + '</footer></article>';
				} ).join( '' );
			} ).catch( fail );
		};
		var choose = function ( p, name ) {
			return '<div class="lkbp-choose">' + [ p.a, p.b ].map( function ( s ) {
				return '<label><input type="radio" name="' + name + '" value="' + s.id + '"' + ( s.id === p.main.main ? ' checked' : '' ) + '> ' + esc( s.title ) + '</label>';
			} ).join( '' ) + '</div>';
		};
		var act = function ( id, data, btn ) {
			busy( btn, true );
			return api( 'cannibal/' + id, data, 'POST' ).then( function ( r ) {
				busy( btn, false );
				return r;
			} ).catch( function ( e ) {
				busy( btn, false );
				fail( e );
				throw e;
			} );
		};
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-pair-act]' );
			if ( b ) {
				var id = b.closest( '[data-pair]' ).getAttribute( 'data-pair' );
				var p = pairs[ id ];
				var a = b.getAttribute( 'data-pair-act' );
				if ( 'link' === a ) {
					if ( window.confirm( L( 'confirmLink', 'Add a link from each article to the other? We link matching words in the text, or add a "Read also" line at the end.' ) ) ) {
						act( id, { do: 'link' }, b ).then( function () {
							m.toast( t.done );
							load();
						} );
					}
				} else if ( 'keep' === a ) {
					var note = window.prompt( L( 'keepNote', 'Optional: why do both stay? (for example "different readers")' ), '' );
					if ( null !== note ) {
						act( id, { do: 'keep', note: note }, b ).then( load );
					}
				} else if ( 'reopen' === a ) {
					act( id, { do: 'reopen' }, b ).then( load );
				} else if ( 'merge' === a ) {
					modal( L( 'mergeTitle', 'Merge into one article' ), '<p>' + esc( L( 'mergeText', 'We create a new DRAFT: the main article plus the sections of the other one that it does not have yet. Nothing changes on your site until you publish that draft. When you publish it, it takes over the main article\'s address, the other article\'s address redirects to it (301), and both old articles move to drafts.' ) ) + '</p><p><strong>' + esc( L( 'whichMain', 'Main article (its title and address are kept):' ) ) + '</strong></p>' + choose( p, 'lkbp-main' ), '<button type="button" class="button" data-lekhana-close>' + esc( t.close ) + '</button><button type="button" class="button button-primary" data-do-merge="' + id + '">' + esc( L( 'createMerged', 'Create merged draft' ) ) + '</button>' );
				} else if ( 'redirect' === a ) {
					modal( L( 'redirectTitle', 'Redirect one article to the other' ), '<p>' + esc( L( 'redirectText', 'Visitors and search engines that open the redirected article are sent to the one you keep (301 redirect).' ) ) + '</p><p><strong>' + esc( L( 'whichKeep', 'Article to keep:' ) ) + '</strong></p>' + choose( p, 'lkbp-main' ) + '<p><label><input type="checkbox" id="lkbp-redir-draft" checked> ' + esc( L( 'toDraft', 'Also move the redirected article to drafts' ) ) + '</label></p>', '<button type="button" class="button" data-lekhana-close>' + esc( t.close ) + '</button><button type="button" class="button button-primary" data-do-redirect="' + id + '">' + esc( L( 'createRedirect', 'Redirect' ) ) + '</button>' );
				} else if ( 'angle' === a ) {
					modal( L( 'angleTitle', 'Give one article a different angle' ), '<p>' + esc( L( 'angleText', 'Make the two articles serve different readers or questions, so they stop competing.' ) ) + '</p><p><strong>' + esc( L( 'whichChange', 'Article to change:' ) ) + '</strong></p>' + choose( p, 'lkbp-main' ) + '<p><button type="button" class="button" data-get-angles="' + id + '">' + esc( cfg.ai ? L( 'anglesAi', 'Suggest angles with AI' ) : L( 'angles', 'Show ideas' ) ) + '</button></p><div id="lkbp-angles"></div><p><label for="lkbp-angle-note"><strong>' + esc( L( 'yourPlan', 'Your plan (saved as a note on the article):' ) ) + '</strong></label><textarea id="lkbp-angle-note" rows="3" class="large-text">' + esc( p.note ) + '</textarea></p>', '<button type="button" class="button" data-lekhana-close>' + esc( t.close ) + '</button><button type="button" class="button button-primary" data-do-angle="' + id + '">' + esc( L( 'saveAngle', 'Save plan' ) ) + '</button>' );
				}
				return;
			}
			var mainOf = function () {
				var r = document.querySelector( 'input[name="lkbp-main"]:checked' );
				return r ? r.value : 0;
			};
			var mg = e.target.closest( '[data-do-merge]' );
			if ( mg ) {
				act( mg.getAttribute( 'data-do-merge' ), { do: 'merge', main: mainOf() }, mg ).then( function ( r ) {
					modal( L( 'mergedReady', 'Merged draft created' ), '<p>' + esc( L( 'mergedReadyText', 'Review the draft, remove repeated parts, then publish it when you are happy.' ) ) + '</p>', '<a class="button button-primary" href="' + esc( r.edit ) + '">' + esc( L( 'openDraft', 'Open the draft' ) ) + '</a>' );
				} );
				return;
			}
			var rd = e.target.closest( '[data-do-redirect]' );
			if ( rd ) {
				act( rd.getAttribute( 'data-do-redirect' ), { do: 'redirect', main: mainOf(), draft: document.getElementById( 'lkbp-redir-draft' ).checked ? 1 : 0 }, rd ).then( function ( r ) {
					closeModal();
					m.toast( 'redirection' === r.where ? L( 'redirDoneRed', 'Redirect added in the Redirection plugin.' ) : L( 'redirDone', 'Redirect added.' ) );
					load();
				} );
				return;
			}
			var ga = e.target.closest( '[data-get-angles]' );
			if ( ga ) {
				act( ga.getAttribute( 'data-get-angles' ), { do: 'angles', main: mainOf() }, ga ).then( function ( r ) {
					document.getElementById( 'lkbp-angles' ).innerHTML = '<ul class="lkbp-angles">' + r.angles.map( function ( x ) {
						return '<li><strong>' + esc( x.title ) + '</strong><br><span class="lekhana-muted">' + esc( x.angle ) + '</span> <button type="button" class="button-link" data-use-angle="' + esc( x.title + ' – ' + x.angle ) + '">' + esc( L( 'useAngle', 'Use this' ) ) + '</button></li>';
					} ).join( '' ) + '</ul>';
				} );
				return;
			}
			var ua = e.target.closest( '[data-use-angle]' );
			if ( ua ) {
				document.getElementById( 'lkbp-angle-note' ).value = ua.getAttribute( 'data-use-angle' );
				return;
			}
			var sa = e.target.closest( '[data-do-angle]' );
			if ( sa ) {
				act( sa.getAttribute( 'data-do-angle' ), { do: 'angle', main: mainOf(), note: document.getElementById( 'lkbp-angle-note' ).value }, sa ).then( function () {
					closeModal();
					m.toast( t.saved );
					load();
				} );
				return;
			}
			var del = e.target.closest( '[data-lkbp-del-redirect]' );
			if ( del && window.confirm( t.confirm ) ) {
				api( 'cannibal/redirect?path=' + encodeURIComponent( del.getAttribute( 'data-lkbp-del-redirect' ) ), null, 'DELETE' ).then( function () {
					del.closest( 'tr' ).remove();
					m.toast( t.done );
				} ).catch( fail );
			}
		} );
		if ( box ) {
			load();
		}
	}
}() );
