/**
 * Sabdah form settings: show/hide rows, conditional logic builder, notification routing,
 * merge tag picker, notification on/off switch, From Email check and the media picker.
 */
( function () {
	'use strict';

	var D = window.SabdahFormSettings || {};
	var T = D.i18n || {};
	var FIELDS = D.fields || [];
	var OPS = D.operators || { is: 'is', isnot: 'is not' };

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				node.textContent = attrs[ k ];
			} else if ( 'className' === k ) {
				node.className = attrs[ k ];
			} else if ( null !== attrs[ k ] && undefined !== attrs[ k ] ) {
				node.setAttribute( k, attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				node.appendChild( 'string' === typeof c ? document.createTextNode( c ) : c );
			}
		} );
		return node;
	}

	function options( select, list, current ) {
		list.forEach( function ( o ) {
			var opt = el( 'option', { value: o.value, text: o.text } );
			if ( String( o.value ) === String( current ) ) {
				opt.selected = true;
			}
			select.appendChild( opt );
		} );
		return select;
	}

	function fieldById( id ) {
		for ( var i = 0; i < FIELDS.length; i++ ) {
			if ( String( FIELDS[ i ].id ) === String( id ) ) {
				return FIELDS[ i ];
			}
		}
		return null;
	}

	function parse( json, fallback ) {
		if ( ! json ) {
			return fallback;
		}
		try {
			var v = JSON.parse( json );
			return v || fallback;
		} catch ( e ) {
			return fallback;
		}
	}

	var uid = 0;
	function nextId( base ) {
		uid++;
		return base + '-' + uid;
	}

	/* ------------------------------------------------------------------
	 * Show / hide rows: data-sabdah-if="name" (checked) or "name=a|b"
	 * ---------------------------------------------------------------- */

	function currentValue( name ) {
		var list = document.getElementsByName( name );
		var out = '';
		for ( var i = 0; i < list.length; i++ ) {
			var n = list[ i ];
			if ( 'radio' === n.type ) {
				if ( n.checked ) {
					out = n.value;
				}
			} else if ( 'checkbox' === n.type ) {
				if ( n.checked ) {
					out = n.value || '1';
				}
			} else if ( 'hidden' !== n.type ) {
				out = n.value;
			}
		}
		return out;
	}

	function test( expr ) {
		var parts = expr.split( '=' );
		var value = currentValue( parts[ 0 ] );
		if ( parts.length < 2 ) {
			return '' !== value && '0' !== value;
		}
		return parts[ 1 ].split( '|' ).indexOf( value ) !== -1;
	}

	function refreshConditions() {
		var nodes = document.querySelectorAll( '[data-sabdah-if]' );
		Array.prototype.forEach.call( nodes, function ( n ) {
			var ok = test( n.getAttribute( 'data-sabdah-if' ) );
			if ( 'enable' === n.getAttribute( 'data-sabdah-if-mode' ) ) {
				n.disabled = ! ok;
			} else {
				n.hidden = ! ok;
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Rule controls (shared by logic builder and routing)
	 * ---------------------------------------------------------------- */

	function ruleControls( rule, onChange ) {
		var fieldSel = el( 'select', { className: 'sabdah-rule__field', 'aria-label': T.field || 'Field' } );
		var opSel = el( 'select', { className: 'sabdah-rule__op', 'aria-label': T.operator || 'Operator' } );
		var valueWrap = el( 'span', { className: 'sabdah-rule__value' } );

		options( fieldSel, FIELDS.map( function ( f ) {
			return { value: f.id, text: f.label };
		} ), rule.fieldId );
		if ( ! fieldById( rule.fieldId ) && FIELDS.length ) {
			rule.fieldId = String( FIELDS[ 0 ].id );
			fieldSel.value = rule.fieldId;
		}
		options( opSel, Object.keys( OPS ).map( function ( k ) {
			return { value: k, text: OPS[ k ] };
		} ), rule.operator || 'is' );

		function drawValue() {
			valueWrap.innerHTML = '';
			var f = fieldById( rule.fieldId );
			var useSelect = f && f.choices && f.choices.length && ( 'is' === rule.operator || 'isnot' === rule.operator || ! rule.operator );
			var input;
			if ( useSelect ) {
				input = el( 'select', { 'aria-label': T.enterValue } );
				var list = f.choices.map( function ( c ) {
					return { value: c.value, text: c.text };
				} );
				var found = list.some( function ( c ) {
					return String( c.value ) === String( rule.value );
				} );
				if ( ! found && rule.value ) {
					list.unshift( { value: rule.value, text: rule.value } );
				}
				options( input, list, rule.value );
				if ( ! found && ! rule.value && list.length ) {
					rule.value = String( list[ 0 ].value );
				}
			} else {
				input = el( 'input', { type: 'text', placeholder: T.enterValue, 'aria-label': T.enterValue } );
				input.value = rule.value || '';
			}
			input.addEventListener( 'input', function () {
				rule.value = input.value;
				onChange();
			} );
			input.addEventListener( 'change', function () {
				rule.value = input.value;
				onChange();
			} );
			valueWrap.appendChild( input );
		}

		fieldSel.addEventListener( 'change', function () {
			rule.fieldId = fieldSel.value;
			rule.value = '';
			drawValue();
			onChange();
		} );
		opSel.addEventListener( 'change', function () {
			rule.operator = opSel.value;
			drawValue();
			onChange();
		} );
		rule.operator = rule.operator || 'is';
		drawValue();
		return [ fieldSel, opSel, valueWrap ];
	}

	function rowButtons( onAdd, onRemove, canRemove ) {
		var add = el( 'button', { type: 'button', className: 'sabdah-icon-btn', title: T.addRule, 'aria-label': T.addRule }, [ el( 'span', { className: 'dashicons dashicons-plus-alt2', 'aria-hidden': 'true' } ) ] );
		var rem = el( 'button', { type: 'button', className: 'sabdah-icon-btn', title: T.removeRule, 'aria-label': T.removeRule }, [ el( 'span', { className: 'dashicons dashicons-minus', 'aria-hidden': 'true' } ) ] );
		add.addEventListener( 'click', onAdd );
		rem.addEventListener( 'click', onRemove );
		if ( ! canRemove ) {
			rem.disabled = true;
		}
		return [ add, rem ];
	}

	function newRule() {
		var f = FIELDS[ 0 ];
		return { fieldId: f ? String( f.id ) : '', operator: 'is', value: '' };
	}

	/* ------------------------------------------------------------------
	 * Conditional logic builder
	 * ---------------------------------------------------------------- */

	function sentence( text, parts ) {
		// Split a translated sentence on %1$s / %2$s / %s and put the nodes in.
		var out = [];
		var re = /%(\d)\$s|%s/g;
		var last = 0;
		var n = 0;
		var m;
		while ( ( m = re.exec( text ) ) ) {
			if ( m.index > last ) {
				out.push( el( 'span', { text: text.slice( last, m.index ) } ) );
			}
			var idx = m[ 1 ] ? parseInt( m[ 1 ], 10 ) - 1 : n;
			n++;
			out.push( parts[ idx ] );
			last = re.lastIndex;
		}
		if ( last < text.length ) {
			out.push( el( 'span', { text: text.slice( last ) } ) );
		}
		return out;
	}

	function LogicBuilder( root ) {
		var enable = root.querySelector( '.sabdah-logic__enable' );
		var hidden = root.querySelector( '.sabdah-logic__value' );
		var box = root.querySelector( '.sabdah-logic__box' );
		var withAction = '1' === root.getAttribute( 'data-action' );
		var object = root.getAttribute( 'data-object' ) || '';
		var state = parse( hidden.value, null );
		if ( ! state || ! state.rules || ! state.rules.length ) {
			state = { actionType: 'show', logicType: 'all', rules: [ newRule() ] };
		}

		function save() {
			hidden.value = enable.checked && FIELDS.length ? JSON.stringify( withAction ? state : { logicType: state.logicType, rules: state.rules } ) : '';
		}

		function draw() {
			box.innerHTML = '';
			if ( ! FIELDS.length ) {
				box.appendChild( el( 'p', { className: 'sabdah-logic__empty', text: T.noFields } ) );
				return;
			}
			var typeSel = options( el( 'select', { className: 'sabdah-logic__type', 'aria-label': T.all + ' / ' + T.any } ), [
				{ value: 'all', text: T.all },
				{ value: 'any', text: T.any },
			], state.logicType );
			typeSel.addEventListener( 'change', function () {
				state.logicType = typeSel.value;
				save();
			} );
			var head = el( 'div', { className: 'sabdah-logic__head' } );
			if ( withAction ) {
				var actSel = options( el( 'select', { className: 'sabdah-logic__action', 'aria-label': T.show + ' / ' + T.hide } ), [
					{ value: 'show', text: T.show },
					{ value: 'hide', text: T.hide },
				], state.actionType );
				actSel.addEventListener( 'change', function () {
					state.actionType = actSel.value;
					save();
				} );
				head.appendChild( actSel );
				head.appendChild( el( 'span', { text: object } ) );
				sentence( T.ifMatch || 'if %s of the following match:', [ typeSel ] ).forEach( function ( n ) {
					head.appendChild( n );
				} );
			} else {
				sentence( T.sendIf || 'Use this %1$s if %2$s of the following match:', [ el( 'span', { text: object } ), typeSel ] ).forEach( function ( n ) {
					head.appendChild( n );
				} );
			}
			box.appendChild( head );
			var rules = el( 'div', { className: 'sabdah-logic__rules' } );
			state.rules.forEach( function ( rule, i ) {
				var row = el( 'div', { className: 'sabdah-rule' } );
				ruleControls( rule, save ).forEach( function ( n ) {
					row.appendChild( n );
				} );
				rowButtons( function () {
					state.rules.splice( i + 1, 0, newRule() );
					draw();
					save();
				}, function () {
					state.rules.splice( i, 1 );
					draw();
					save();
				}, state.rules.length > 1 ).forEach( function ( n ) {
					row.appendChild( n );
				} );
				rules.appendChild( row );
			} );
			box.appendChild( rules );
		}

		enable.addEventListener( 'change', function () {
			box.hidden = ! enable.checked;
			save();
		} );
		draw();
		save();
	}

	/* ------------------------------------------------------------------
	 * Notification routing
	 * ---------------------------------------------------------------- */

	function Routing( root ) {
		var hidden = root.querySelector( '.sabdah-routing__value' );
		var wrap = root.querySelector( '.sabdah-routing__rows' );
		var rows = parse( hidden.value, [] );
		if ( ! Array.isArray( rows ) || ! rows.length ) {
			rows = [ Object.assign( { email: '' }, newRule() ) ];
		}

		function save() {
			hidden.value = JSON.stringify( rows.filter( function ( r ) {
				return r.email && r.email.trim();
			} ) );
		}

		function draw() {
			wrap.innerHTML = '';
			if ( ! FIELDS.length ) {
				wrap.appendChild( el( 'p', { className: 'sabdah-logic__empty', text: T.noFields } ) );
				return;
			}
			rows.forEach( function ( r, i ) {
				var row = el( 'div', { className: 'sabdah-rule sabdah-rule--routing' } );
				var id = nextId( 'sabdah-route-email' );
				var email = el( 'input', { type: 'text', id: id, className: 'sabdah-rule__email', placeholder: T.email, 'aria-label': T.email } );
				email.value = r.email || '';
				email.addEventListener( 'input', function () {
					r.email = email.value;
					save();
				} );
				row.appendChild( el( 'span', { className: 'sabdah-rule__word', text: T.sendTo } ) );
				row.appendChild( email );
				row.appendChild( el( 'span', { className: 'sabdah-rule__word', text: T.if } ) );
				ruleControls( r, save ).forEach( function ( n ) {
					row.appendChild( n );
				} );
				rowButtons( function () {
					rows.splice( i + 1, 0, Object.assign( { email: '' }, newRule() ) );
					draw();
					save();
				}, function () {
					rows.splice( i, 1 );
					draw();
					save();
				}, rows.length > 1 ).forEach( function ( n ) {
					row.appendChild( n );
				} );
				wrap.appendChild( row );
			} );
		}
		draw();
		save();
	}

	/* ------------------------------------------------------------------
	 * Merge tag picker
	 * ---------------------------------------------------------------- */

	var picker = null;
	var pickerBtn = null;

	function buildPicker() {
		var search = el( 'input', { type: 'search', className: 'sabdah-mt__search', placeholder: T.search, 'aria-label': T.search } );
		var list = el( 'div', { className: 'sabdah-mt__list', role: 'listbox', 'aria-label': T.mergeTags } );
		picker = el( 'div', { className: 'sabdah-mt', hidden: 'hidden' }, [ search, list ] );
		document.body.appendChild( picker );
		search.addEventListener( 'input', function () {
			fillPicker( search.value );
		} );
		picker.addEventListener( 'keydown', function ( e ) {
			var items = Array.prototype.slice.call( list.querySelectorAll( '.sabdah-mt__item' ) );
			var idx = items.indexOf( document.activeElement );
			if ( 'ArrowDown' === e.key ) {
				e.preventDefault();
				( items[ idx + 1 ] || items[ 0 ] || search ).focus();
			} else if ( 'ArrowUp' === e.key ) {
				e.preventDefault();
				( idx > 0 ? items[ idx - 1 ] : search ).focus();
			} else if ( 'Escape' === e.key ) {
				e.preventDefault();
				closePicker( true );
			} else if ( 'Enter' === e.key && document.activeElement === search && items[ 0 ] ) {
				e.preventDefault();
				items[ 0 ].click();
			}
		} );
	}

	function fillPicker( term ) {
		var list = picker.querySelector( '.sabdah-mt__list' );
		list.innerHTML = '';
		term = ( term || '' ).toLowerCase();
		var count = 0;
		( D.tags || [] ).forEach( function ( group ) {
			var items = group.tags.filter( function ( t ) {
				return ! term || t.label.toLowerCase().indexOf( term ) !== -1 || t.tag.toLowerCase().indexOf( term ) !== -1;
			} );
			if ( ! items.length ) {
				return;
			}
			list.appendChild( el( 'div', { className: 'sabdah-mt__group', text: group.label } ) );
			items.forEach( function ( t ) {
				var b = el( 'button', { type: 'button', className: 'sabdah-mt__item', role: 'option', 'data-tag': t.tag }, [
					el( 'span', { className: 'sabdah-mt__label', text: t.label } ),
					el( 'code', { text: t.tag } ),
				] );
				b.addEventListener( 'click', function () {
					insertTag( pickerBtn, t.tag );
					closePicker( true );
				} );
				list.appendChild( b );
				count++;
			} );
		} );
		if ( ! count ) {
			list.appendChild( el( 'p', { className: 'sabdah-mt__none', text: T.noTags } ) );
		}
	}

	function openPicker( btn ) {
		if ( ! picker ) {
			buildPicker();
		}
		if ( pickerBtn === btn && ! picker.hidden ) {
			closePicker( true );
			return;
		}
		pickerBtn = btn;
		var search = picker.querySelector( '.sabdah-mt__search' );
		search.value = '';
		fillPicker( '' );
		picker.hidden = false;
		var r = btn.getBoundingClientRect();
		var width = picker.offsetWidth;
		var left = window.scrollX + r.right - width;
		if ( document.dir === 'rtl' || document.documentElement.dir === 'rtl' ) {
			left = window.scrollX + r.left;
		}
		picker.style.top = ( window.scrollY + r.bottom + 4 ) + 'px';
		picker.style.left = Math.max( 8, left ) + 'px';
		btn.setAttribute( 'aria-expanded', 'true' );
		search.focus();
	}

	function closePicker( focusBtn ) {
		if ( ! picker || picker.hidden ) {
			return;
		}
		picker.hidden = true;
		if ( pickerBtn ) {
			pickerBtn.setAttribute( 'aria-expanded', 'false' );
			if ( focusBtn ) {
				pickerBtn.focus();
			}
		}
	}

	function insertTag( btn, tag ) {
		var id = btn.getAttribute( 'data-sabdah-mt' );
		if ( btn.getAttribute( 'data-sabdah-mt-editor' ) && window.tinymce ) {
			var ed = window.tinymce.get( id );
			if ( ed && ! ed.isHidden() ) {
				ed.focus();
				ed.execCommand( 'mceInsertContent', false, tag );
				return;
			}
		}
		var input = document.getElementById( id );
		if ( ! input ) {
			return;
		}
		var start = 'number' === typeof input.selectionStart ? input.selectionStart : input.value.length;
		var end = 'number' === typeof input.selectionEnd ? input.selectionEnd : start;
		input.value = input.value.slice( 0, start ) + tag + input.value.slice( end );
		input.focus();
		try {
			input.setSelectionRange( start + tag.length, start + tag.length );
		} catch ( e ) {}
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	/* ------------------------------------------------------------------
	 * Other small parts
	 * ---------------------------------------------------------------- */

	function checkFrom( input ) {
		var box = document.querySelector( '.sabdah-from-warning' );
		if ( ! box ) {
			return;
		}
		var v = input.value.trim().toLowerCase();
		var domain = ( D.siteDomain || '' ).toLowerCase();
		var show = false;
		if ( v && v.indexOf( '{' ) === -1 && /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test( v ) && domain ) {
			var host = v.split( '@' )[ 1 ];
			show = host !== domain && host.slice( -( domain.length + 1 ) ) !== '.' + domain;
		}
		box.hidden = ! show;
	}

	function toggleNotification( input ) {
		var data = new window.FormData();
		data.append( 'action', 'sabdah_toggle_notification' );
		data.append( 'nonce', D.nonce );
		data.append( 'form_id', D.formId );
		data.append( 'nid', input.getAttribute( 'data-nid' ) );
		data.append( 'active', input.checked ? '1' : '0' );
		var row = input.closest( 'tr' );
		var label = input.closest( 'label' );
		input.disabled = true;
		window.fetch( D.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( r ) {
				if ( ! r || ! r.success ) {
					throw new Error( 'fail' );
				}
				if ( row ) {
					row.classList.toggle( 'is-inactive', ! input.checked );
				}
				if ( label ) {
					label.title = input.checked ? T.active : T.inactive;
				}
			} )
			.catch( function () {
				input.checked = ! input.checked;
				window.alert( T.toggleFailed );
			} )
			.then( function () {
				input.disabled = false;
			} );
	}

	function mediaPicker( btn ) {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}
		var target = document.getElementById( btn.getAttribute( 'data-sabdah-media' ) );
		var frame = window.wp.media( {
			title: T.chooseImage,
			button: { text: T.useImage },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			if ( target && a.url ) {
				target.value = a.url;
				target.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			}
		} );
		frame.open();
	}

	/* ------------------------------------------------------------------
	 * Boot
	 * ---------------------------------------------------------------- */

	function boot() {
		Array.prototype.forEach.call( document.querySelectorAll( '.sabdah-logic' ), function ( n ) {
			LogicBuilder( n );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '.sabdah-routing' ), function ( n ) {
			Routing( n );
		} );
		var from = document.querySelector( '[data-sabdah-from]' );
		if ( from ) {
			from.addEventListener( 'input', function () {
				checkFrom( from );
			} );
		}
		refreshConditions();

		document.addEventListener( 'change', function ( e ) {
			var t = e.target;
			if ( t.classList && t.classList.contains( 'sabdah-notif-toggle' ) ) {
				toggleNotification( t );
				return;
			}
			refreshConditions();
		} );
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '.sabdah-mt-btn' ) : null;
			if ( btn ) {
				e.preventDefault();
				openPicker( btn );
				return;
			}
			var media = e.target.closest ? e.target.closest( '[data-sabdah-media]' ) : null;
			if ( media ) {
				e.preventDefault();
				mediaPicker( media );
				return;
			}
			var all = e.target.closest ? e.target.closest( '[data-sabdah-check-all]' ) : null;
			if ( all ) {
				var on = '1' === all.getAttribute( 'data-sabdah-check-all' );
				var box = all.closest( '.sabdah-checklist' );
				Array.prototype.forEach.call( box.querySelectorAll( 'input[type="checkbox"]' ), function ( c ) {
					c.checked = on;
				} );
				return;
			}
			if ( picker && ! picker.hidden && ! picker.contains( e.target ) ) {
				closePicker( false );
			}
		} );
		window.addEventListener( 'resize', function () {
			closePicker( false );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
