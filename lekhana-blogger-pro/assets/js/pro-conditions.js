/* Lekhana Blogger Pro – Conditional layouts screen. Plain JS, uses window.lekhana from the free plugin. */
( function () {
	'use strict';
	var D = window.lkbpConditions, m = window.lekhana;
	if ( ! D || ! m ) {
		return;
	}
	var t = D.i18n, rules = JSON.parse( JSON.stringify( D.rules || [] ) ), dirty = false;
	var list = document.getElementById( 'lkbp-cond-list' );
	var esc = m.esc;

	var uid = function () {
		return 'r' + Math.random().toString( 36 ).slice( 2, 8 );
	};
	var opts = function ( items, sel, first ) {
		var h = first ? '<option value="">' + esc( first ) + '</option>' : '';
		items.forEach( function ( o ) {
			h += '<option value="' + esc( o[ 0 ] ) + '"' + ( String( o[ 0 ] ) === String( sel ) ? ' selected' : '' ) + '>' + esc( o[ 1 ] ) + '</option>';
		} );
		return h;
	};
	var typesFor = function ( on ) {
		var out = [];
		Object.keys( D.types ).forEach( function ( k ) {
			if ( D.types[ k ].on === 'both' || D.types[ k ].on === on ) {
				out.push( [ k, D.types[ k ].label ] );
			}
		} );
		return out;
	};
	var condHtml = function ( c, ri, ci ) {
		var id = 'lkbp-c-' + ri + '-' + ci, h = '<div class="lkbp-cond-row" data-ci="' + ci + '">';
		h += '<label class="screen-reader-text" for="' + id + '-t">' + esc( t.if ) + '</label>';
		h += '<select id="' + id + '-t" data-f="type">' + opts( typesFor( rules[ ri ].on ), c.type ) + '</select>';
		if ( 'field' === c.type ) {
			h += '<input type="text" data-f="key" placeholder="' + esc( t.fieldKey ) + '" aria-label="' + esc( t.fieldKey ) + '" value="' + esc( c.key || '' ) + '" />';
			h += '<select data-f="op" aria-label="' + esc( t.is ) + '">' + opts( [ [ 'equals', t.equals ], [ 'contains', t.contains ], [ 'exists', t.exists ], [ 'empty', t.empty ] ], c.op || 'equals' ) + '</select>';
			if ( 'exists' !== c.op && 'empty' !== c.op ) {
				h += '<input type="text" data-f="value" placeholder="' + esc( t.value ) + '" aria-label="' + esc( t.value ) + '" value="' + esc( c.value || '' ) + '" />';
			}
		} else if ( 'older' === c.type ) {
			h += '<input type="number" min="1" data-f="value" class="small-text" aria-label="' + esc( t.days ) + '" value="' + esc( c.value || '365' ) + '" /> <span>' + esc( t.days ) + '</span>';
		} else if ( 'no_image' === c.type || 'mobile' === c.type ) {
			h += '<select data-f="op" aria-label="' + esc( t.is ) + '">' + opts( [ [ 'is', t.yes ], [ 'not', t.no ] ], c.op || 'is' ) + '</select>';
		} else {
			h += '<select data-f="op" aria-label="' + esc( t.is ) + '">' + opts( [ [ 'is', t.is ], [ 'not', t.not ] ], c.op || 'is' ) + '</select>';
			h += '<select data-f="value" aria-label="' + esc( t.value ) + '">' + opts( D.options[ c.type ] || [], c.value ) + '</select>';
		}
		h += '<button type="button" class="button-link lkbp-cond-x" data-act="rmc" aria-label="' + esc( t.remove ) + '">×</button></div>';
		return h;
	};
	var hasMobile = function ( r ) {
		return r.when.some( function ( c ) {
			return 'mobile' === c.type;
		} );
	};
	var render = function () {
		if ( ! rules.length ) {
			list.innerHTML = '<div class="lekhana-card lekhana-empty">' + esc( t.empty_l ) + '</div>';
			return;
		}
		var h = '';
		rules.forEach( function ( r, ri ) {
			var designs = D.designs.filter( function ( d ) {
				return d[ 2 ] === r.on || ! d[ 2 ] || 'any' === d[ 2 ];
			} );
			h += '<div class="lekhana-card lkbp-rule' + ( r.enabled ? '' : ' is-off' ) + '" data-ri="' + ri + '">';
			h += '<div class="lkbp-rule__head"><span class="lkbp-rule__num">' + esc( t.rule ) + ' ' + ( ri + 1 ) + '</span>';
			h += '<input type="text" data-r="name" class="lkbp-rule__name" placeholder="' + esc( t.name ) + '" aria-label="' + esc( t.name ) + '" value="' + esc( r.name || '' ) + '" />';
			h += '<label class="lkbp-switch"><input type="checkbox" data-r="enabled"' + ( r.enabled ? ' checked' : '' ) + ' /> ' + esc( t.on ) + '</label>';
			h += '<span class="lkbp-rule__tools"><button type="button" class="button button-small" data-act="up" aria-label="' + esc( t.up ) + '"' + ( ri ? '' : ' disabled' ) + '>↑</button>';
			h += '<button type="button" class="button button-small" data-act="down" aria-label="' + esc( t.down ) + '"' + ( ri < rules.length - 1 ? '' : ' disabled' ) + '>↓</button>';
			h += '<button type="button" class="button button-small lkbp-danger" data-act="rm">' + esc( t.remove ) + '</button></span></div>';
			h += '<div class="lkbp-rule__on"><span class="lekhana-label">' + esc( t.appliesTo ) + '</span> <label><input type="radio" name="lkbp-on-' + ri + '" data-r="on" value="single"' + ( 'single' === r.on ? ' checked' : '' ) + ' /> ' + esc( t.articles ) + '</label> <label><input type="radio" name="lkbp-on-' + ri + '" data-r="on" value="archive"' + ( 'archive' === r.on ? ' checked' : '' ) + ' /> ' + esc( t.lists ) + '</label></div>';
			h += '<div class="lkbp-rule__if"><span class="lkbp-rule__kw">' + esc( t.if ) + '</span><div class="lkbp-rule__conds">';
			r.when.forEach( function ( c, ci ) {
				h += ( ci ? '<span class="lkbp-rule__and">' + esc( t.and ) + '</span>' : '' ) + condHtml( c, ri, ci );
			} );
			h += '<button type="button" class="button button-small" data-act="addc">+ ' + esc( t.addCond ) + '</button></div></div>';
			h += '<div class="lkbp-rule__then"><span class="lkbp-rule__kw">' + esc( t.then ) + '</span>';
			h += '<select data-r="layout" aria-label="' + esc( t.then ) + '">' + opts( D.layouts[ r.on ], r.layout, t.keepL ) + '</select>';
			h += '<span>' + esc( t.with ) + '</span><select data-r="design" aria-label="' + esc( t.with ) + '">' + opts( designs, r.design, t.keepD ) + '</select></div>';
			h += '<div class="lkbp-rule__opts"><label><input type="checkbox" data-r="force"' + ( r.force ? ' checked' : '' ) + ' /> ' + esc( t.force ) + '</label>';
			if ( hasMobile( r ) ) {
				h += '<label><input type="checkbox" data-r="css_mobile"' + ( r.css_mobile ? ' checked' : '' ) + ' /> ' + esc( t.cssMobile ) + '</label>';
			}
			h += '</div></div>';
		} );
		list.innerHTML = h;
	};
	var touch = function () {
		dirty = true;
	};
	var newCond = function ( on ) {
		return { type: typesFor( on )[ 0 ][ 0 ], op: 'is', value: ( D.options.category[ 0 ] || [ '' ] )[ 0 ], key: '' };
	};
	var fixCond = function ( c ) {
		if ( D.options[ c.type ] && ! D.options[ c.type ].some( function ( o ) {
			return String( o[ 0 ] ) === String( c.value );
		} ) ) {
			c.value = ( D.options[ c.type ][ 0 ] || [ '' ] )[ 0 ];
		}
		if ( 'field' === c.type && [ 'equals', 'contains', 'exists', 'empty' ].indexOf( c.op ) < 0 ) {
			c.op = 'equals';
		}
		if ( 'field' !== c.type && [ 'is', 'not' ].indexOf( c.op ) < 0 ) {
			c.op = 'is';
		}
		if ( 'older' === c.type && ! ( parseInt( c.value, 10 ) > 0 ) ) {
			c.value = '365';
		}
	};

	document.getElementById( 'lkbp-cond-add' ).addEventListener( 'click', function () {
		rules.push( { id: uid(), name: '', enabled: true, on: 'single', when: [ newCond( 'single' ) ], layout: '', design: '', force: false, css_mobile: false } );
		touch();
		render();
		var last = list.querySelector( '.lkbp-rule:last-child select' );
		if ( last ) {
			last.focus();
		}
	} );
	list.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-act]' );
		if ( ! b ) {
			return;
		}
		var card = b.closest( '.lkbp-rule' ), ri = parseInt( card.getAttribute( 'data-ri' ), 10 ), act = b.getAttribute( 'data-act' );
		if ( 'rm' === act && window.confirm( t.confirmRm ) ) {
			rules.splice( ri, 1 );
		} else if ( 'up' === act && ri > 0 ) {
			rules.splice( ri - 1, 0, rules.splice( ri, 1 )[ 0 ] );
		} else if ( 'down' === act && ri < rules.length - 1 ) {
			rules.splice( ri + 1, 0, rules.splice( ri, 1 )[ 0 ] );
		} else if ( 'addc' === act ) {
			rules[ ri ].when.push( newCond( rules[ ri ].on ) );
		} else if ( 'rmc' === act ) {
			var ci = parseInt( b.closest( '.lkbp-cond-row' ).getAttribute( 'data-ci' ), 10 );
			rules[ ri ].when.splice( ci, 1 );
			if ( ! rules[ ri ].when.length ) {
				rules[ ri ].when.push( newCond( rules[ ri ].on ) );
			}
		} else {
			return;
		}
		touch();
		render();
	} );
	list.addEventListener( 'change', function ( e ) {
		var el = e.target, card = el.closest( '.lkbp-rule' );
		if ( ! card ) {
			return;
		}
		var r = rules[ parseInt( card.getAttribute( 'data-ri' ), 10 ) ], rerender = false;
		if ( el.hasAttribute( 'data-r' ) ) {
			var k = el.getAttribute( 'data-r' );
			r[ k ] = 'checkbox' === el.type ? el.checked : el.value;
			if ( 'on' === k ) {
				r.layout = '';
				r.design = '';
				r.when = r.when.filter( function ( c ) {
					return D.types[ c.type ].on === 'both' || D.types[ c.type ].on === r.on;
				} );
				if ( ! r.when.length ) {
					r.when.push( newCond( r.on ) );
				}
				rerender = true;
			}
			if ( 'enabled' === k ) {
				card.classList.toggle( 'is-off', ! el.checked );
			}
		} else if ( el.hasAttribute( 'data-f' ) ) {
			var c = r.when[ parseInt( el.closest( '.lkbp-cond-row' ).getAttribute( 'data-ci' ), 10 ) ];
			c[ el.getAttribute( 'data-f' ) ] = el.value;
			if ( 'type' === el.getAttribute( 'data-f' ) || 'op' === el.getAttribute( 'data-f' ) ) {
				fixCond( c );
				rerender = true;
			}
		}
		touch();
		if ( rerender ) {
			render();
		}
	} );
	list.addEventListener( 'input', function ( e ) {
		var el = e.target, card = el.closest( '.lkbp-rule' );
		if ( card && 'INPUT' === el.tagName && 'text' === el.type || card && 'number' === el.type ) {
			var r = rules[ parseInt( card.getAttribute( 'data-ri' ), 10 ) ];
			if ( el.hasAttribute( 'data-r' ) ) {
				r[ el.getAttribute( 'data-r' ) ] = el.value;
			} else if ( el.hasAttribute( 'data-f' ) ) {
				r.when[ parseInt( el.closest( '.lkbp-cond-row' ).getAttribute( 'data-ci' ), 10 ) ][ el.getAttribute( 'data-f' ) ] = el.value;
			}
			touch();
		}
	} );
	var saveBtn = document.getElementById( 'lkbp-cond-save' );
	saveBtn.addEventListener( 'click', function () {
		saveBtn.disabled = true;
		m.api( D.rest + 'conditions', { rules: rules } ).then( function ( res ) {
			rules = res.rules;
			dirty = false;
			render();
			m.toast( t.saved );
		} ).catch( function ( err ) {
			m.toast( err.message || t.error, true );
		} ).then( function () {
			saveBtn.disabled = false;
		} );
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = t.unsaved;
		}
	} );

	// Test tool.
	var kind = document.getElementById( 'lkbp-test-kind' ), postIn = document.getElementById( 'lkbp-test-post' ), dl = document.getElementById( 'lkbp-test-posts' );
	var obj = document.getElementById( 'lkbp-test-obj' ), out = document.getElementById( 'lkbp-test-out' ), found = {}, timer;
	kind.addEventListener( 'change', function () {
		var k = kind.value;
		document.getElementById( 'lkbp-test-post-wrap' ).hidden = 'post' !== k;
		document.getElementById( 'lkbp-test-obj-wrap' ).hidden = 'post' === k || 'home' === k;
		if ( D.options[ k ] ) {
			obj.innerHTML = opts( D.options[ k ], '' );
		}
	} );
	postIn.addEventListener( 'input', function () {
		clearTimeout( timer );
		timer = setTimeout( function () {
			if ( postIn.value.length < 2 || /^\d+$/.test( postIn.value ) ) {
				return;
			}
			m.api( D.rest + 'conditions/posts?s=' + encodeURIComponent( postIn.value ) ).then( function ( rows ) {
				dl.innerHTML = '';
				rows.forEach( function ( p ) {
					found[ p.title + ' (#' + p.id + ')' ] = p.id;
					var o = document.createElement( 'option' );
					o.value = p.title + ' (#' + p.id + ')';
					dl.appendChild( o );
				} );
			} );
		}, 250 );
	} );
	document.getElementById( 'lkbp-test-run' ).addEventListener( 'click', function () {
		var k = kind.value, id = 0;
		if ( 'post' === k ) {
			var mm = postIn.value.match( /#?(\d+)\)?\s*$/ );
			id = found[ postIn.value ] || ( mm ? parseInt( mm[ 1 ], 10 ) : 0 );
		} else if ( 'home' !== k ) {
			id = obj.value;
		}
		var q = 'conditions/test?kind=' + k + '&id=' + id + '&mobile=' + ( document.getElementById( 'lkbp-test-mobile' ).checked ? 1 : 0 );
		var go = function () {
			return m.api( D.rest + q ).then( function ( r ) {
				var h = '<p><strong>' + esc( r.title ) + '</strong></p><ul>';
				h += '<li>' + ( r.rule ? esc( t.rule ) + ' ' + r.rule + ( r.name ? ' – ' + esc( r.name ) : '' ) : esc( t.noRule ) ) + '</li>';
				h += '<li>' + esc( r.layout ) + ( r.design ? ' · ' + esc( r.design ) : '' ) + '</li></ul>';
				out.innerHTML = h;
			} ).catch( function ( err ) {
				out.innerHTML = '<p class="lekhana-muted">' + esc( err.message ) + '</p>';
			} );
		};
		if ( dirty ) {
			saveBtn.click();
			setTimeout( go, 600 );
		} else {
			go();
		}
	} );
	render();
}() );
