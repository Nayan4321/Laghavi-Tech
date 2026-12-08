/* Matam Discussion Pro – Discussion insights screen and the quick reply tools on the Comments screen. */
( function () {
	'use strict';
	var cfg = window.mtdpInsights || {};
	var t = cfg.i18n || {};
	var m = window.matam || {};

	function api( path, data ) {
		return m.api( cfg.rest + path, data || {} );
	}
	function busy( btn, on ) {
		if ( ! btn ) {
			return;
		}
		btn.disabled = on;
		btn.setAttribute( 'aria-busy', on ? 'true' : 'false' );
	}
	function fail( err ) {
		m.toast( err && err.message ? err.message : 'Error', true );
	}
	function insertText( ta, text ) {
		var v = ta.value;
		ta.value = v + ( v && ! /\s$/.test( v ) ? ' ' : '' ) + text;
		ta.focus();
	}
	function copy( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		var ta = document.createElement( 'textarea' );
		ta.value = text;
		ta.setAttribute( 'readonly', '' );
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild( ta );
		ta.select();
		document.execCommand( 'copy' );
		ta.remove();
		return Promise.resolve();
	}

	// Scan older comments in batches with a progress bar.
	var scan = document.querySelector( '[data-mtdp-scan]' );
	if ( scan ) {
		scan.querySelector( '[data-mtdp-scan-start]' ).addEventListener( 'click', function () {
			var btn = this;
			var total = parseInt( scan.getAttribute( 'data-left' ), 10 ) || 1;
			var bar = scan.querySelector( '.mtdp-in__progress' );
			bar.hidden = false;
			busy( btn, true );
			( function step() {
				api( 'scan' ).then( function ( r ) {
					var pct = Math.max( 2, Math.round( 100 * ( total - r.left ) / total ) );
					bar.firstElementChild.style.width = pct + '%';
					if ( r.left > 0 && r.done > 0 ) {
						step();
					} else {
						m.toast( t.scanned );
						window.location.reload();
					}
				} ).catch( function ( e ) {
					busy( btn, false );
					fail( e );
				} );
			}() );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var el;
		// ---- Content ideas.
		if ( ( el = e.target.closest( '[data-mtdp-draft]' ) ) ) {
			var topic = el.closest( '[data-topic]' );
			var picked = topic.querySelector( 'input[type=radio]:checked' );
			var title = picked && picked.value ? picked.value : ( topic.querySelector( '.mtdp-in__own input[type=text]' ).value || '' );
			busy( el, true );
			api( 'draft', { key: topic.getAttribute( 'data-topic' ), post_id: topic.getAttribute( 'data-post' ), title: title } ).then( function ( r ) {
				m.toast( t.draft );
				window.location.href = r.edit;
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		if ( ( el = e.target.closest( '[data-mtdp-ai-titles]' ) ) ) {
			var tp = el.closest( '[data-topic]' );
			busy( el, true );
			el.textContent = t.working;
			api( 'titles', { key: tp.getAttribute( 'data-topic' ), post_id: tp.getAttribute( 'data-post' ) } ).then( function ( r ) {
				var fs = tp.querySelector( '.mtdp-in__titles' );
				var own = fs.querySelector( '.mtdp-in__own' );
				( r.titles || [] ).forEach( function ( title, i ) {
					var lab = document.createElement( 'label' );
					var inp = document.createElement( 'input' );
					inp.type = 'radio';
					inp.name = 'mtdp-title-' + tp.getAttribute( 'data-topic' );
					inp.value = title;
					inp.checked = 0 === i;
					lab.appendChild( inp );
					lab.appendChild( document.createTextNode( ' ' + title + ' (AI)' ) );
					fs.insertBefore( lab, fs.querySelector( 'label' ) || own );
				} );
				el.remove();
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		if ( ( el = e.target.closest( '[data-mtdp-ai-group]' ) ) ) {
			busy( el, true );
			el.textContent = t.working;
			api( 'group', { post_id: el.getAttribute( 'data-mtdp-ai-group' ) } ).then( function () {
				window.location.reload();
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		// ---- Unanswered questions and duplicates.
		var card = e.target.closest( '[data-comment]' );
		if ( card && ( el = e.target.closest( '[data-mtdp-reply]' ) ) ) {
			var ta = card.querySelector( 'textarea' );
			if ( ! ta.value.trim() ) {
				m.toast( t.empty, true );
				ta.focus();
				return;
			}
			busy( el, true );
			api( 'reply', { comment_id: card.getAttribute( 'data-comment' ), content: ta.value } ).then( function () {
				m.toast( t.sent );
				card.classList.add( 'is-done' );
				card.querySelectorAll( 'button, textarea' ).forEach( function ( b ) {
					b.disabled = true;
				} );
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		if ( card && ( el = e.target.closest( '[data-mtdp-suggest]' ) ) ) {
			var area = card.querySelector( 'textarea' );
			busy( el, true );
			api( 'suggest', { comment_id: card.getAttribute( 'data-comment' ), mode: el.getAttribute( 'data-mtdp-suggest' ) } ).then( function ( r ) {
				area.value = r.reply || '';
				area.focus();
			} ).catch( fail ).finally( function () {
				busy( el, false );
			} );
			return;
		}
		if ( card && ( el = e.target.closest( '[data-mtdp-link]' ) ) ) {
			insertText( card.querySelector( 'textarea' ), t.moreinfo + ' ' + el.getAttribute( 'data-title' ) + ' – ' + el.getAttribute( 'data-mtdp-link' ) );
			return;
		}
		if ( card && ( el = e.target.closest( '[data-mtdp-point]' ) ) ) {
			busy( el, true );
			var text = t.moreinfo.replace( /:$/, '' ) + ': ' + el.getAttribute( 'data-mtdp-point' );
			api( 'reply', { comment_id: card.getAttribute( 'data-comment' ), content: text } ).then( function () {
				m.toast( t.sent );
				card.classList.add( 'is-done' );
				el.remove();
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		if ( card && ( el = e.target.closest( '[data-mtdp-mark]' ) ) ) {
			busy( el, true );
			api( 'mark', { comment_id: card.getAttribute( 'data-comment' ), what: el.getAttribute( 'data-mtdp-mark' ) } ).then( function () {
				m.toast( t.saved );
				card.remove();
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		// ---- Summaries.
		if ( ( el = e.target.closest( '[data-mtdp-summary]' ) ) ) {
			var sec = el.closest( '[data-post]' );
			busy( el, true );
			var label = el.textContent;
			el.textContent = t.working;
			api( 'summary', { post_id: sec.getAttribute( 'data-post' ), mode: el.getAttribute( 'data-mtdp-summary' ) } ).then( function ( r ) {
				sec.querySelector( '.mtdp-in__sumbody' ).innerHTML = r.html;
				var stale = sec.querySelector( '.matam-badge--warn' );
				if ( stale ) {
					stale.remove();
				}
			} ).catch( fail ).finally( function () {
				el.textContent = label;
				busy( el, false );
			} );
			return;
		}
		// ---- FAQ.
		if ( ( el = e.target.closest( '[data-mtdp-faq]' ) ) ) {
			var form = el.closest( '.mtdp-in__faq' );
			var items = [];
			form.querySelectorAll( '.mtdp-in__faqitem' ).forEach( function ( it ) {
				if ( it.querySelector( '.mtdp-faq-use' ).checked ) {
					items.push( { q: it.querySelector( '.mtdp-faq-q' ).value, a: it.querySelector( '.mtdp-faq-a' ).value } );
				}
			} );
			var what = el.getAttribute( 'data-mtdp-faq' );
			if ( 'insert' === what && ! window.confirm( t.confirm ) ) {
				return;
			}
			busy( el, true );
			api( 'faq', { do: what, items: items, post_id: form.getAttribute( 'data-post' ) } ).then( function ( r ) {
				if ( r.text ) {
					var out = form.querySelector( '.mtdp-in__out' );
					out.hidden = false;
					out.value = r.text;
					copy( r.text ).then( function () {
						m.toast( t.copied );
					}, function () {
						// No clipboard access: the text is in the box, ready to copy by hand.
						out.focus();
						out.select();
					} );
				} else if ( r.edit ) {
					m.toast( t.saved );
				}
			} ).catch( fail ).finally( function () {
				busy( el, false );
			} );
			return;
		}
		// ---- Locks.
		if ( ( el = e.target.closest( '[data-mtdp-unlock]' ) ) ) {
			var li = el.closest( '[data-post]' );
			busy( el, true );
			api( 'lock', { post_id: li.getAttribute( 'data-post' ), locked: false } ).then( function () {
				li.remove();
				m.toast( t.saved );
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		if ( ( el = e.target.closest( '[data-mtdp-sentiment-ai]' ) ) ) {
			busy( el, true );
			el.textContent = t.working;
			api( 'sentiment-ai' ).then( function () {
				window.location.reload();
			} ).catch( function ( err ) {
				busy( el, false );
				fail( err );
			} );
			return;
		}
		// ---- Quick reply tools on the Comments screen.
		if ( ( el = e.target.closest( '[data-mtdp-qr]' ) ) ) {
			var box = el.closest( '.moderation-reply' ) || el.closest( 'td, form, div' );
			var tx = box ? box.querySelector( 'textarea' ) : null;
			var id = box ? box.getAttribute( 'data-mtdp-id' ) : '';
			var outEl = el.parentNode.querySelector( '.mtdp-qr-out' );
			if ( ! id || ! tx ) {
				return;
			}
			var mode = el.getAttribute( 'data-mtdp-qr' );
			busy( el, true );
			api( 'suggest', { comment_id: id, mode: mode } ).then( function ( r ) {
				if ( 'ai' === mode ) {
					tx.value = r.reply || '';
					tx.focus();
					return;
				}
				outEl.textContent = '';
				if ( ! r.articles || ! r.articles.length ) {
					outEl.textContent = t.none;
					return;
				}
				r.articles.forEach( function ( a ) {
					var b = document.createElement( 'button' );
					b.type = 'button';
					b.className = 'button-link';
					b.textContent = t.insert + ': ' + a.title;
					b.addEventListener( 'click', function () {
						insertText( tx, t.moreinfo + ' ' + a.title + ' – ' + a.url );
					} );
					outEl.appendChild( b );
				} );
			} ).catch( fail ).finally( function () {
				busy( el, false );
			} );
		}
	} );

	// FAQ schema switch.
	document.addEventListener( 'change', function ( e ) {
		var sw = e.target.closest( '[data-mtdp-faq-schema]' );
		if ( ! sw ) {
			return;
		}
		var form = sw.closest( '.mtdp-in__faq' );
		var items = [];
		form.querySelectorAll( '.mtdp-in__faqitem' ).forEach( function ( it ) {
			if ( it.querySelector( '.mtdp-faq-use' ).checked ) {
				items.push( { q: it.querySelector( '.mtdp-faq-q' ).value, a: it.querySelector( '.mtdp-faq-a' ).value } );
			}
		} );
		api( 'faq', { do: sw.checked ? 'schema_on' : 'schema_off', items: items, post_id: form.getAttribute( 'data-post' ) } ).then( function () {
			m.toast( t.saved );
		} ).catch( function ( err ) {
			sw.checked = ! sw.checked;
			fail( err );
		} );
	} );

	// Remember which comment a quick reply box belongs to.
	document.addEventListener( 'mtdp:quickreply', function ( e ) {
		if ( e.detail && e.detail.box ) {
			e.detail.box.setAttribute( 'data-mtdp-id', e.detail.id );
			var out = e.detail.box.querySelector( '.mtdp-qr-out' );
			if ( out ) {
				out.textContent = '';
			}
		}
	} );
}() );
