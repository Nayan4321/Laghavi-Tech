/**
 * Sabdah Contact Form: front end behaviour.
 * Conditional logic, pages, AJAX submit, Save and Continue, calculations, masks, counters,
 * list rows, choice helpers and file checks. Plain JavaScript, no jQuery.
 */
( function () {
	'use strict';

	var G = window.sabdahForm || {};
	var I18N = G.i18n || {};
	var AJAX = G.ajaxUrl || '/wp-admin/admin-ajax.php';
	var OTHER = 'sabdah_other';
	var reduceMotion = !! ( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );

	/* ------------------------------------------------------------ helpers */

	function t( key ) {
		var s = I18N[ key ] || '';
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return s.replace( /%(\d+\$)?s/g, function ( m, pos ) {
			var idx = pos ? parseInt( pos, 10 ) - 1 : i++;
			return args[ idx ] !== undefined ? String( args[ idx ] ) : '';
		} );
	}

	function qsa( root, sel ) {
		return root ? Array.prototype.slice.call( root.querySelectorAll( sel ) ) : [];
	}

	function lower( s ) {
		return String( s === null || s === undefined ? '' : s ).trim().toLowerCase();
	}

	function toNumber( s, format ) {
		s = String( s === null || s === undefined ? '' : s );
		if ( format === 'decimal_comma' ) {
			s = s.replace( /[^0-9,\-]/g, '' ).replace( ',', '.' );
		} else {
			s = s.replace( /[^0-9.\-]/g, '' );
		}
		if ( s === '' || s === '-' || s === '.' ) {
			return null;
		}
		var n = parseFloat( s );
		return isNaN( n ) ? null : n;
	}

	function anyNumber( s ) {
		s = String( s === null || s === undefined ? '' : s ).replace( /[^0-9,.\-]/g, '' );
		if ( s === '' || s === '-' ) {
			return null;
		}
		var dot = s.lastIndexOf( '.' ), comma = s.lastIndexOf( ',' );
		if ( dot > -1 && comma > -1 ) {
			s = comma > dot ? s.replace( /\./g, '' ).replace( ',', '.' ) : s.replace( /,/g, '' );
		} else if ( comma > -1 ) {
			s = ( /,\d{3}$/.test( s ) && s.length > 4 ) ? s.replace( /,/g, '' ) : s.replace( ',', '.' );
		}
		var n = parseFloat( s );
		return isNaN( n ) ? null : n;
	}

	function compare( value, op, target ) {
		var a = lower( value ), b = lower( target ), x, y;
		switch ( op ) {
			case 'isnot':
				return a !== b;
			case '>':
			case '<':
				x = anyNumber( a );
				y = anyNumber( b );
				if ( x === null || y === null ) {
					return false;
				}
				return op === '>' ? x > y : x < y;
			case 'contains':
				return b !== '' && a.indexOf( b ) > -1;
			case 'starts_with':
				return b !== '' && a.indexOf( b ) === 0;
			case 'ends_with':
				return b !== '' && a.length >= b.length && a.slice( -b.length ) === b;
			default:
				if ( a === b ) {
					return true;
				}
				x = anyNumber( a );
				y = anyNumber( b );
				return a !== '' && b !== '' && x !== null && y !== null && Math.abs( x - y ) < 1e-7;
		}
	}

	function hasRules( logic ) {
		return !! ( logic && logic.rules && logic.rules.length );
	}

	function post( data ) {
		return window.fetch( AJAX, {
			method: 'POST',
			body: data,
			credentials: 'same-origin',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		} ).then( function ( r ) {
			return r.json();
		} );
	}

	/* ------------------------------------------------- arithmetic (no eval) */

	function tokenize( expr ) {
		var out = [], i = 0, c, j;
		while ( i < expr.length ) {
			c = expr.charAt( i );
			if ( /\s/.test( c ) ) {
				i++;
				continue;
			}
			if ( /[0-9.]/.test( c ) ) {
				j = i;
				while ( j < expr.length && /[0-9.]/.test( expr.charAt( j ) ) ) {
					j++;
				}
				var num = expr.slice( i, j );
				if ( ( num.match( /\./g ) || [] ).length > 1 || num === '.' ) {
					return null;
				}
				out.push( parseFloat( num ) );
				i = j;
				continue;
			}
			if ( '+-*/()'.indexOf( c ) > -1 ) {
				out.push( c );
				i++;
				continue;
			}
			return null;
		}
		return out;
	}

	function evaluate( expr ) {
		var tokens = tokenize( expr );
		if ( ! tokens || ! tokens.length ) {
			return null;
		}
		var prec = { '+': 1, '-': 1, '*': 2, '/': 2, u: 3 };
		var out = [], ops = [], prev = null, k, tk;
		for ( k = 0; k < tokens.length; k++ ) {
			tk = tokens[ k ];
			if ( typeof tk === 'number' ) {
				out.push( tk );
			} else if ( tk === '(' ) {
				ops.push( tk );
			} else if ( tk === ')' ) {
				while ( ops.length && ops[ ops.length - 1 ] !== '(' ) {
					out.push( ops.pop() );
				}
				if ( ! ops.length ) {
					return null;
				}
				ops.pop();
			} else {
				if ( prev === null || ( typeof prev === 'string' && prev !== ')' ) ) {
					if ( tk === '+' ) {
						prev = tk;
						continue;
					}
					if ( tk !== '-' ) {
						return null;
					}
					tk = 'u';
				}
				while ( ops.length && ops[ ops.length - 1 ] !== '(' ) {
					var top = ops[ ops.length - 1 ];
					if ( ( tk !== 'u' && prec[ top ] >= prec[ tk ] ) || ( tk === 'u' && prec[ top ] > prec[ tk ] ) ) {
						out.push( ops.pop() );
					} else {
						break;
					}
				}
				ops.push( tk );
			}
			prev = tk;
		}
		while ( ops.length ) {
			tk = ops.pop();
			if ( tk === '(' ) {
				return null;
			}
			out.push( tk );
		}
		var st = [], a, b;
		for ( k = 0; k < out.length; k++ ) {
			tk = out[ k ];
			if ( typeof tk === 'number' ) {
				st.push( tk );
				continue;
			}
			if ( tk === 'u' ) {
				if ( ! st.length ) {
					return null;
				}
				st.push( -st.pop() );
				continue;
			}
			if ( st.length < 2 ) {
				return null;
			}
			b = st.pop();
			a = st.pop();
			st.push( tk === '+' ? a + b : tk === '-' ? a - b : tk === '*' ? a * b : ( b === 0 ? 0 : a / b ) );
		}
		return st.length === 1 && isFinite( st[ 0 ] ) ? st[ 0 ] : null;
	}

	/* ------------------------------------------------------------ masks */

	function maskSlot( m, ch ) {
		if ( m === '9' ) {
			return /[0-9]/.test( ch );
		}
		if ( m === 'a' ) {
			return /[A-Za-z]/.test( ch );
		}
		return /[A-Za-z0-9]/.test( ch );
	}

	function applyMask( value, mask ) {
		mask = mask.replace( '?', '' );
		var out = '', vi = 0, mi, m;
		for ( mi = 0; mi < mask.length && vi < value.length; mi++ ) {
			m = mask.charAt( mi );
			if ( m === '9' || m === 'a' || m === '*' ) {
				while ( vi < value.length && ! maskSlot( m, value.charAt( vi ) ) ) {
					vi++;
				}
				if ( vi >= value.length ) {
					break;
				}
				out += value.charAt( vi++ );
			} else {
				out += m;
				if ( value.charAt( vi ) === m ) {
					vi++;
				}
			}
		}
		return out;
	}


	/* ------------------------------------------------------------ phone */

	function flag( iso ) {
		iso = String( iso || '' ).toUpperCase();
		if ( ! /^[A-Z]{2}$/.test( iso ) || ! String.fromCodePoint ) {
			return '';
		}
		return String.fromCodePoint( 0x1F1E6 + iso.charCodeAt( 0 ) - 65, 0x1F1E6 + iso.charCodeAt( 1 ) - 65 );
	}

	var phoneSeq = 0;

	/**
	 * Searchable country code picker on top of the plain <select name="input_X_cc">.
	 * The select stays in the form (hidden) and is always kept in sync, so the post is the same with or without JS.
	 */
	function SabdahPhone( box, owner ) {
		this.box = box;
		this.owner = owner;
		this.select = box.querySelector( 'select' );
		this.input = box.querySelector( 'input[type=tel], input[type=text]' );
		if ( ! this.select || ! this.input || box.__sabdahPhone ) {
			return;
		}
		box.__sabdahPhone = this;
		var cfg = {};
		try {
			cfg = JSON.parse( box.getAttribute( 'data-sabdah-phone' ) || ( box.closest( '[data-sabdah-phone]' ) || box ).getAttribute( 'data-sabdah-phone' ) || '{}' ) || {};
		} catch ( e ) {}
		this.cfg = cfg;
		this.countries = this.readCountries();
		if ( ! this.countries.length ) {
			return;
		}
		this.id = 'sabdah-phone-' + ( ++phoneSeq );
		this.build();
		this.autoCountry();
		this.sync();
	}

	SabdahPhone.prototype.readCountries = function () {
		var names = {}, dials = {}, cfg = this.cfg;
		( cfg.countries || [] ).forEach( function ( c ) {
			var iso = Array.isArray( c ) ? c[ 0 ] : ( c.iso || c.code );
			if ( iso ) {
				names[ iso ] = Array.isArray( c ) ? c[ 1 ] : c.name;
				dials[ iso ] = String( Array.isArray( c ) ? c[ 2 ] : ( c.dial || '' ) ).replace( /\D/g, '' );
			}
		} );
		var preferred = ( cfg.preferred || [] ).map( function ( x ) {
			return String( x ).toUpperCase();
		} );
		var out = [];
		qsa( this.select, 'option' ).forEach( function ( o ) {
			var text = o.textContent.trim(), val = o.value;
			var iso = ( o.getAttribute( 'data-iso' ) || ( /^[A-Za-z]{2}$/.test( val ) ? val : ( text.match( /\b([A-Z]{2})\b/ ) || [] )[ 1 ] ) || '' ).toUpperCase();
			var dial = ( o.getAttribute( 'data-dial' ) || dials[ iso ] || ( ( text + ' ' + val ).match( /\+\s?(\d{1,4})/ ) || [] )[ 1 ] || '' ).replace( /\D/g, '' );
			if ( ! iso || ! dial ) {
				return;
			}
			var name = o.getAttribute( 'data-name' ) || names[ iso ] || o.getAttribute( 'title' ) || text.replace( /\(?\+\s?\d+\)?/, '' ).replace( new RegExp( '^' + iso + '\\b' ), '' ).trim() || iso;
			out.push( { iso: iso, dial: dial, name: name, option: o, pref: preferred.indexOf( iso ) } );
		} );
		var seen = {};
		return out.filter( function ( c ) {
			if ( seen[ c.iso ] ) {
				return false;
			}
			seen[ c.iso ] = true;
			return true;
		} );
	};

	SabdahPhone.prototype.ordered = function () {
		var pref = this.countries.filter( function ( c ) {
			return c.pref > -1;
		} ).sort( function ( a, b ) {
			return a.pref - b.pref;
		} );
		var rest = this.countries.filter( function ( c ) {
			return c.pref === -1;
		} ).sort( function ( a, b ) {
			return a.name.localeCompare( b.name );
		} );
		return { pref: pref, rest: rest };
	};

	SabdahPhone.prototype.current = function () {
		var v = this.select.value, opt = this.select.options[ this.select.selectedIndex ];
		return this.countries.filter( function ( c ) {
			return c.option === opt || c.option.value === v;
		} )[ 0 ] || this.countries[ 0 ];
	};

	SabdahPhone.prototype.build = function () {
		var self = this;
		var field = this.box.closest( '.sabdah-field' );
		var label = field && field.querySelector( '.sabdah-label' );
		this.box.classList.add( 'is-enhanced' );
		this.select.classList.add( 'sabdah-phone__native' );
		this.select.setAttribute( 'tabindex', '-1' );
		this.select.setAttribute( 'aria-hidden', 'true' );

		var wrap = document.createElement( 'div' );
		wrap.className = 'sabdah-phone__picker';
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'sabdah-phone__btn';
		btn.id = this.id + '-btn';
		btn.setAttribute( 'aria-haspopup', 'listbox' );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-controls', this.id + '-pop' );
		btn.innerHTML = '<span class="sabdah-phone__flag" aria-hidden="true"></span><span class="sabdah-phone__dial"></span><span class="sabdah-phone__chev" aria-hidden="true"></span>';
		var pop = document.createElement( 'div' );
		pop.className = 'sabdah-phone__pop';
		pop.id = this.id + '-pop';
		pop.hidden = true;
		var search = document.createElement( 'input' );
		search.type = 'search';
		search.className = 'sabdah-phone__search';
		search.setAttribute( 'role', 'combobox' );
		search.setAttribute( 'aria-expanded', 'true' );
		search.setAttribute( 'aria-autocomplete', 'list' );
		search.setAttribute( 'aria-controls', this.id + '-list' );
		search.setAttribute( 'autocomplete', 'off' );
		search.placeholder = I18N.phoneSearch || 'Search country or code';
		search.setAttribute( 'aria-label', I18N.phoneSearch || 'Search country or code' );
		var list = document.createElement( 'ul' );
		list.className = 'sabdah-phone__list';
		list.id = this.id + '-list';
		list.setAttribute( 'role', 'listbox' );
		list.setAttribute( 'aria-label', ( label ? label.textContent.replace( /\(.*?\)|\*/g, '' ).trim() + ': ' : '' ) + ( I18N.phoneCountry || 'Country code' ) );
		list.tabIndex = -1;
		pop.appendChild( search );
		pop.appendChild( list );
		wrap.appendChild( btn );
		wrap.appendChild( pop );
		this.select.insertAdjacentElement( 'beforebegin', wrap );
		this.btn = btn;
		this.pop = pop;
		this.search = search;
		this.list = list;
		this.active = -1;

		btn.addEventListener( 'click', function () {
			if ( self.pop.hidden ) {
				self.open();
			} else {
				self.close( true );
			}
		} );
		btn.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowDown' || e.key === 'ArrowUp' ) {
				e.preventDefault();
				self.open();
			}
		} );
		search.addEventListener( 'input', function () {
			self.render( search.value );
		} );
		search.addEventListener( 'keydown', function ( e ) {
			self.onKey( e );
		} );
		list.addEventListener( 'click', function ( e ) {
			var li = e.target.closest( '[role=option]' );
			if ( li ) {
				self.choose( li.getAttribute( 'data-iso' ), true );
			}
		} );
		list.addEventListener( 'mousedown', function ( e ) {
			e.preventDefault();
		} );
		this.onDoc = function ( e ) {
			if ( ! wrap.contains( e.target ) ) {
				self.close( false );
			}
		};
		this.select.addEventListener( 'change', function () {
			self.sync();
		} );
		this.input.addEventListener( 'input', function () {
			self.detectCode();
		} );
		this.input.addEventListener( 'paste', function () {
			window.setTimeout( function () {
				self.detectCode();
			}, 0 );
		} );
		if ( ! this.input.getAttribute( 'inputmode' ) ) {
			this.input.setAttribute( 'inputmode', 'tel' );
		}
	};

	SabdahPhone.prototype.sync = function () {
		var c = this.current();
		if ( ! c ) {
			return;
		}
		this.btn.querySelector( '.sabdah-phone__flag' ).textContent = flag( c.iso );
		this.btn.querySelector( '.sabdah-phone__dial' ).textContent = '+' + c.dial;
		this.btn.setAttribute( 'aria-label', ( I18N.phoneCountry || 'Country code' ) + ': ' + c.name + ' +' + c.dial );
		this.btn.title = c.name;
	};

	SabdahPhone.prototype.choose = function ( iso, focusInput ) {
		var c = this.countries.filter( function ( x ) {
			return x.iso === iso;
		} )[ 0 ];
		if ( ! c ) {
			return;
		}
		this.select.value = c.option.value;
		c.option.selected = true;
		this.sync();
		this.select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		this.close( false );
		if ( focusInput ) {
			this.input.focus();
		}
	};

	SabdahPhone.prototype.open = function () {
		this.pop.hidden = false;
		this.btn.setAttribute( 'aria-expanded', 'true' );
		this.box.classList.add( 'is-open' );
		this.search.value = '';
		this.render( '' );
		this.search.focus();
		document.addEventListener( 'mousedown', this.onDoc );
		document.addEventListener( 'touchstart', this.onDoc );
	};

	SabdahPhone.prototype.close = function ( focusBtn ) {
		if ( this.pop.hidden ) {
			return;
		}
		this.pop.hidden = true;
		this.btn.setAttribute( 'aria-expanded', 'false' );
		this.box.classList.remove( 'is-open' );
		document.removeEventListener( 'mousedown', this.onDoc );
		document.removeEventListener( 'touchstart', this.onDoc );
		if ( focusBtn ) {
			this.btn.focus();
		}
	};

	SabdahPhone.prototype.render = function ( q ) {
		var self = this, groups = this.ordered(), cur = this.current();
		q = lower( q ).replace( /^\+/, '' );
		var match = function ( c ) {
			if ( ! q ) {
				return true;
			}
			return lower( c.name ).indexOf( q ) > -1 || lower( c.iso ) === q || c.dial.indexOf( q.replace( /\D/g, '' ) || '#' ) === 0;
		};
		var items = [];
		var pref = groups.pref.filter( match ), rest = groups.rest.filter( match );
		this.list.innerHTML = '';
		var add = function ( c, prefix ) {
			var li = document.createElement( 'li' );
			li.setAttribute( 'role', 'option' );
			li.id = self.id + '-' + prefix + c.iso;
			li.className = 'sabdah-phone__option';
			li.setAttribute( 'data-iso', c.iso );
			li.setAttribute( 'aria-selected', cur && c.iso === cur.iso ? 'true' : 'false' );
			li.innerHTML = '<span class="sabdah-phone__flag" aria-hidden="true"></span><span class="sabdah-phone__name"></span><span class="sabdah-phone__code"></span>';
			li.children[ 0 ].textContent = flag( c.iso );
			li.children[ 1 ].textContent = c.name;
			li.children[ 2 ].textContent = '+' + c.dial;
			self.list.appendChild( li );
			items.push( li );
		};
		pref.forEach( function ( c ) {
			add( c, 'p' );
		} );
		if ( pref.length && rest.length ) {
			var sep = document.createElement( 'li' );
			sep.className = 'sabdah-phone__sep';
			sep.setAttribute( 'role', 'presentation' );
			this.list.appendChild( sep );
		}
		rest.forEach( function ( c ) {
			add( c, 'a' );
		} );
		if ( ! items.length ) {
			var none = document.createElement( 'li' );
			none.className = 'sabdah-phone__none';
			none.setAttribute( 'role', 'presentation' );
			none.textContent = I18N.phoneNone || 'No country found.';
			this.list.appendChild( none );
		}
		this.items = items;
		var sel = -1;
		items.forEach( function ( li, i ) {
			if ( sel === -1 && li.getAttribute( 'aria-selected' ) === 'true' ) {
				sel = i;
			}
		} );
		this.setActive( q ? 0 : Math.max( 0, sel ) );
	};

	SabdahPhone.prototype.setActive = function ( i ) {
		if ( ! this.items || ! this.items.length ) {
			this.search.removeAttribute( 'aria-activedescendant' );
			return;
		}
		i = Math.max( 0, Math.min( this.items.length - 1, i ) );
		if ( this.items[ this.active ] ) {
			this.items[ this.active ].classList.remove( 'is-active' );
		}
		this.active = i;
		var li = this.items[ i ];
		li.classList.add( 'is-active' );
		this.search.setAttribute( 'aria-activedescendant', li.id );
		var top = li.offsetTop, bottom = top + li.offsetHeight;
		if ( top < this.list.scrollTop ) {
			this.list.scrollTop = top;
		} else if ( bottom > this.list.scrollTop + this.list.clientHeight ) {
			this.list.scrollTop = bottom - this.list.clientHeight;
		}
	};

	SabdahPhone.prototype.onKey = function ( e ) {
		switch ( e.key ) {
			case 'ArrowDown':
				e.preventDefault();
				this.setActive( this.active + 1 );
				break;
			case 'ArrowUp':
				e.preventDefault();
				this.setActive( this.active - 1 );
				break;
			case 'Home':
				if ( ! this.search.value ) {
					e.preventDefault();
					this.setActive( 0 );
				}
				break;
			case 'End':
				if ( ! this.search.value ) {
					e.preventDefault();
					this.setActive( this.items.length - 1 );
				}
				break;
			case 'Enter':
				e.preventDefault();
				e.stopPropagation();
				if ( this.items[ this.active ] ) {
					this.choose( this.items[ this.active ].getAttribute( 'data-iso' ), true );
				}
				break;
			case 'Escape':
				e.preventDefault();
				e.stopPropagation();
				this.close( true );
				break;
			case 'Tab':
				this.close( false );
				break;
		}
	};

	SabdahPhone.prototype.allowed = function () {
		var only = ( this.cfg.only || [] ).map( function ( x ) {
			return String( x ).toUpperCase();
		} );
		return this.countries.filter( function ( c ) {
			return ! only.length || only.indexOf( c.iso ) > -1;
		} );
	};

	SabdahPhone.prototype.autoCountry = function () {
		var def = String( this.cfg.default || this.cfg.country || '' ).toLowerCase();
		if ( ( def !== 'auto' && this.cfg.auto !== true ) || this.input.value.trim() !== '' || this.box.hasAttribute( 'data-sabdah-phone-set' ) ) {
			return;
		}
		var langs = navigator.languages && navigator.languages.length ? navigator.languages : [ navigator.language || '' ];
		for ( var i = 0; i < langs.length; i++ ) {
			var m = String( langs[ i ] ).match( /[-_]([A-Za-z]{2})\b/ );
			if ( m ) {
				var iso = m[ 1 ].toUpperCase();
				if ( this.allowed().some( function ( c ) {
					return c.iso === iso;
				} ) ) {
					this.choose( iso, false );
					return;
				}
			}
		}
	};

	/**
	 * "+971 50..." or "00971 50..." typed or pasted: pick the country and keep only the national number.
	 */
	SabdahPhone.prototype.detectCode = function () {
		var v = this.input.value, m = v.match( /^\s*(\+|00)\s*([\d\s\-().]+)$/ );
		if ( ! m ) {
			return;
		}
		var digits = m[ 2 ].replace( /\D/g, '' );
		if ( digits.length < 6 ) {
			return; // Wait until enough is typed.
		}
		var best = null, cur = this.current();
		this.allowed().forEach( function ( c ) {
			if ( digits.indexOf( c.dial ) === 0 && ( ! best || c.dial.length > best.dial.length || ( c.dial.length === best.dial.length && cur && c.iso === cur.iso ) ) ) {
				best = c;
			}
		} );
		if ( ! best ) {
			return;
		}
		if ( ! cur || cur.dial !== best.dial ) {
			this.choose( best.iso, false );
		}
		var rest = m[ 2 ].replace( /^[\s\-().]*/, '' );
		var n = 0, cut = 0;
		while ( cut < rest.length && n < best.dial.length ) {
			if ( /\d/.test( rest.charAt( cut ) ) ) {
				n++;
			}
			cut++;
		}
		this.input.value = rest.slice( cut ).replace( /^[\s\-().]+/, '' );
	};

	/* ------------------------------------------------------------ form */

	function SabdahForm( wrap ) {
		this.wrap = wrap;
		try {
			this.cfg = JSON.parse( wrap.getAttribute( 'data-sabdah-config' ) || '{}' );
		} catch ( e ) {
			this.cfg = {};
		}
		this.cfg.fields = this.cfg.fields || {};
		this.form = wrap.querySelector( 'form.sabdah-form' );
		this.hidden = {};
		this.busy = false;
		wrap.classList.add( 'sabdah-js' );
		this.bindSaveBox();
		if ( ! this.form ) {
			return;
		}
		this.form.noValidate = true;
		this.pages = qsa( this.form, '.sabdah-page' );
		this.page = parseInt( this.cfg.page, 10 ) || 1;
		var src = this.form.querySelector( '.sabdah-source-url' );
		if ( src ) {
			src.value = window.location.href.split( '#' )[ 0 ];
		}
		this.bind();
		var owner = this;
		qsa( this.form, '.sabdah-phone' ).forEach( function ( box ) {
			new SabdahPhone( box, owner );
		} );
		this.calculate();
		this.applyLogic( false );
		this.updateProgress();
	}

	SabdahForm.prototype.fieldEls = function () {
		return qsa( this.form, '[data-field-id]' ).filter( function ( el ) {
			return el.classList.contains( 'sabdah-field' ) || el.hasAttribute( 'data-type' );
		} );
	};

	SabdahForm.prototype.fieldEl = function ( id ) {
		return this.form.querySelector( '.sabdah-field[data-field-id="' + String( id ).split( '.' )[ 0 ] + '"]' );
	};

	SabdahForm.prototype.meta = function ( id ) {
		return this.cfg.fields[ String( id ) ] || {};
	};

	SabdahForm.prototype.logicOf = function ( id ) {
		var m = this.meta( id );
		if ( m.l ) {
			return m.l;
		}
		var el = this.fieldEl( id );
		if ( el && el.getAttribute( 'data-sabdah-logic' ) ) {
			try {
				return JSON.parse( el.getAttribute( 'data-sabdah-logic' ) );
			} catch ( e ) {}
		}
		return null;
	};

	SabdahForm.prototype.pageOf = function ( id ) {
		var m = this.meta( id );
		if ( m.p ) {
			return m.p;
		}
		var el = this.fieldEl( id );
		var pg = el && el.closest( '.sabdah-page' );
		return pg ? parseInt( pg.getAttribute( 'data-page' ), 10 ) : 1;
	};

	/* Values ------------------------------------------------------------ */

	SabdahForm.prototype.elementValues = function ( els ) {
		var out = [], self = this;
		els.forEach( function ( el ) {
			if ( el.disabled && ! el.hasAttribute( 'data-sabdah-disabled' ) ) {
				return;
			}
			if ( el.type === 'radio' || el.type === 'checkbox' ) {
				if ( el.checked ) {
					if ( el.value === OTHER ) {
						var txt = self.form.querySelector( '[name="' + el.name.replace( /\[\]$/, '' ) + '_other"]' );
						out.push( txt ? txt.value : '' );
					} else {
						out.push( el.value );
					}
				}
			} else if ( el.tagName === 'SELECT' && el.multiple ) {
				qsa( el, 'option' ).forEach( function ( o ) {
					if ( o.selected ) {
						out.push( o.value );
					}
				} );
			} else if ( el.type === 'file' ) {
				Array.prototype.forEach.call( el.files || [], function ( f ) {
					out.push( f.name );
				} );
			} else if ( el.type !== 'button' && el.type !== 'submit' ) {
				out.push( el.value );
			}
		} );
		return out;
	};

	/**
	 * Value used by rules: string, or array for several selected values.
	 */
	SabdahForm.prototype.value = function ( key ) {
		key = String( key );
		var fid = key.split( '.' )[ 0 ];
		if ( this.hidden[ fid ] ) {
			return '';
		}
		var base = 'input_' + key.replace( '.', '_' );
		var exact = qsa( this.form, '[name="' + base + '"], [name="' + base + '[]"]' );
		var vals;
		if ( exact.length ) {
			vals = this.elementValues( exact );
		} else if ( key.indexOf( '.' ) === -1 ) {
			var subs = qsa( this.form, '[name^="' + base + '_"]' ).filter( function ( el ) {
				return /^input_\d+_\d+(\[\])?$/.test( el.name );
			} );
			vals = this.elementValues( subs ).filter( function ( v ) {
				return v !== '';
			} );
		} else {
			vals = [];
		}
		if ( vals.length === 0 ) {
			return '';
		}
		return vals.length === 1 && ! exact.some( function ( e ) {
			return e.type === 'checkbox' || e.multiple || /\[\]$/.test( e.name );
		} ) ? vals[ 0 ] : vals;
	};

	SabdahForm.prototype.ruleMatches = function ( rule ) {
		var v = this.value( rule.fieldId ), op = rule.operator || 'is', target = rule.value === undefined ? '' : rule.value;
		if ( Array.isArray( v ) ) {
			var list = v.filter( function ( x ) {
				return String( x ) !== '';
			} );
			if ( ! list.length ) {
				return compare( '', op, target );
			}
			if ( op === 'isnot' ) {
				return list.every( function ( x ) {
					return compare( x, 'isnot', target );
				} );
			}
			return list.some( function ( x ) {
				return compare( x, op, target );
			} );
		}
		return compare( v, op, target );
	};

	SabdahForm.prototype.isMet = function ( logic ) {
		if ( ! hasRules( logic ) ) {
			return true;
		}
		var self = this, any = logic.logicType === 'any';
		var rules = logic.rules.filter( function ( r ) {
			return r && r.fieldId !== undefined && String( r.fieldId ) !== '';
		} );
		if ( ! rules.length ) {
			return true;
		}
		return any ? rules.some( function ( r ) {
			return self.ruleMatches( r );
		} ) : rules.every( function ( r ) {
			return self.ruleMatches( r );
		} );
	};

	SabdahForm.prototype.isShown = function ( logic ) {
		if ( ! hasRules( logic ) ) {
			return true;
		}
		var met = this.isMet( logic );
		return logic.actionType === 'hide' ? ! met : met;
	};

	SabdahForm.prototype.pageHidden = function ( n ) {
		var pl = this.cfg.pageLogic || {};
		return n > 1 && pl[ n ] ? ! this.isShown( pl[ n ] ) : false;
	};

	/* Logic ------------------------------------------------------------- */

	SabdahForm.prototype.applyLogic = function ( animate ) {
		var self = this, ids = this.fieldEls().map( function ( el ) {
			return el.getAttribute( 'data-field-id' );
		} );
		var pass, changed, state = {};
		// Repeat until stable: a field can depend on a field that depends on another one.
		for ( pass = 0; pass < 6; pass++ ) {
			changed = false;
			ids.forEach( function ( id ) {
				var m = self.meta( id ), hide = false, logic = self.logicOf( id );
				if ( logic && ! self.isShown( logic ) ) {
					hide = true;
				}
				if ( ! hide && m.s && state[ m.s ] ) {
					hide = true;
				}
				var pg = self.pageOf( id );
				if ( ! hide && self.pageHidden( pg ) ) {
					hide = true;
				}
				if ( !! state[ id ] !== hide ) {
					changed = true;
				}
				state[ id ] = hide;
			} );
			self.hidden = state;
			if ( ! changed && pass > 0 ) {
				break;
			}
		}
		ids.forEach( function ( id ) {
			var el = self.fieldEl( id );
			if ( el ) {
				self.toggle( el, ! state[ id ] && ! el.hasAttribute( 'data-sabdah-always-hidden' ), animate );
			}
		} );
		// Buttons.
		var nl = this.cfg.nextLogic || {};
		this.pages.forEach( function ( pg ) {
			var n = parseInt( pg.getAttribute( 'data-page' ), 10 );
			var next = pg.querySelector( '.sabdah-footer .sabdah-button--next' );
			if ( next && nl[ n ] ) {
				self.toggle( next, self.isShown( nl[ n ] ), animate );
			}
		} );
		if ( this.cfg.submitLogic ) {
			qsa( this.form, '.sabdah-button--submit' ).forEach( function ( b ) {
				self.toggle( b, self.isShown( self.cfg.submitLogic ), animate );
			} );
		}
		this.updateProgress();
	};

	SabdahForm.prototype.toggle = function ( el, show, animate ) {
		var isHidden = el.hasAttribute( 'hidden' );
		if ( show === ! isHidden ) {
			return;
		}
		var anim = animate && this.cfg.animation && ! reduceMotion ? this.cfg.animation : '';
		if ( show ) {
			el.removeAttribute( 'hidden' );
			if ( el.style.display === 'none' && ! el.hasAttribute( 'data-sabdah-always-hidden' ) ) {
				el.style.display = '';
			}
			if ( anim ) {
				el.classList.remove( 'sabdah-anim-out' );
				el.classList.add( 'sabdah-anim-in', 'sabdah-anim--' + anim );
				el.addEventListener( 'animationend', function done() {
					el.classList.remove( 'sabdah-anim-in' );
					el.removeEventListener( 'animationend', done );
				} );
			}
		} else if ( anim ) {
			el.classList.add( 'sabdah-anim-out', 'sabdah-anim--' + anim );
			var finished = false;
			var end = function () {
				if ( finished ) {
					return;
				}
				finished = true;
				el.classList.remove( 'sabdah-anim-out' );
				el.setAttribute( 'hidden', '' );
			};
			el.addEventListener( 'animationend', end, { once: true } );
			window.setTimeout( end, 400 );
		} else {
			el.setAttribute( 'hidden', '' );
		}
	};

	/* Calculations -------------------------------------------------------- */

	SabdahForm.prototype.calculate = function () {
		var self = this;
		var calcs = qsa( this.form, 'input[data-sabdah-calc]' );
		if ( ! calcs.length ) {
			return;
		}
		for ( var pass = 0; pass < 3; pass++ ) {
			calcs.forEach( function ( input ) {
				var formula = input.getAttribute( 'data-sabdah-calc' ) || '';
				var expr = formula.replace( /\{[^{}]*?:(\d+(?:\.\d+)?)(?::[^{}]*)?\}/g, function ( m, key ) {
					var v = self.value( key ), fmt = self.numberFormatOf( key );
					if ( Array.isArray( v ) ) {
						var sum = 0;
						v.forEach( function ( x ) {
							var n = anyNumber( x );
							sum += n === null ? 0 : n;
						} );
						return '(' + sum + ')';
					}
					var n = toNumber( v, fmt );
					return '(' + ( n === null ? 0 : n ) + ')';
				} );
				var r = evaluate( expr );
				var rounding = input.getAttribute( 'data-sabdah-calc-rounding' );
				var text = '';
				if ( r !== null ) {
					if ( rounding !== null && rounding !== '' && ! isNaN( parseInt( rounding, 10 ) ) ) {
						text = r.toFixed( Math.max( 0, Math.min( 4, parseInt( rounding, 10 ) ) ) );
					} else {
						text = String( Math.round( r * 1e10 ) / 1e10 );
					}
					var own = input.getAttribute( 'data-sabdah-number-format' );
					if ( own === 'decimal_comma' ) {
						text = text.replace( '.', ',' );
					} else if ( own === 'currency' ) {
						text = ( Math.round( r * 100 ) / 100 ).toFixed( 2 );
					}
				}
				if ( input.value !== text ) {
					input.value = text;
				}
			} );
		}
	};

	SabdahForm.prototype.numberFormatOf = function ( key ) {
		var el = this.fieldEl( key );
		var input = el && el.querySelector( '[data-sabdah-number-format]' );
		return input ? input.getAttribute( 'data-sabdah-number-format' ) : 'decimal_dot';
	};

	/* Events ------------------------------------------------------------- */

	SabdahForm.prototype.bind = function () {
		var self = this;
		var onChange = function ( e ) {
			var tg = e.target;
			if ( e.type === 'input' && tg.hasAttribute && tg.hasAttribute( 'data-sabdah-mask' ) && ! /^delete/.test( e.inputType || '' ) ) {
				var mv = applyMask( tg.value, tg.getAttribute( 'data-sabdah-mask' ) );
				if ( mv !== tg.value ) {
					tg.value = mv;
				}
			}
			if ( tg.classList && tg.classList.contains( 'sabdah-choice__other-text' ) && e.type === 'input' ) {
				var radio = tg.closest( '.sabdah-choice' ) && tg.closest( '.sabdah-choice' ).querySelector( 'input[type=radio],input[type=checkbox]' );
				if ( radio && ! radio.checked ) {
					radio.checked = true;
				}
			}
			if ( tg.type === 'file' ) {
				self.checkFiles( tg );
			}
			if ( e.type === 'change' && tg.closest && tg.closest( '.sabdah-email-confirm' ) ) {
				self.checkEmailConfirm( tg.closest( '.sabdah-email-confirm' ) );
			}
			self.updateCounter( tg );
			if ( e.type === 'input' ) {
				self.scheduleLinkCheck( tg );
			} else {
				self.checkLinks( tg );
			}
			self.syncChoices( tg );
			self.calculate();
			self.applyLogic( true );
		};
		this.form.addEventListener( 'input', onChange );
		this.form.addEventListener( 'change', onChange );
		this.form.addEventListener( 'click', function ( e ) {
			self.onClick( e );
		} );
		this.form.addEventListener( 'submit', function ( e ) {
			self.onSubmit( e );
		} );
		this.form.addEventListener( 'keydown', function ( e ) {
			// Enter in a one-line input moves on (like the visible Next/Submit button), never "Previous".
			if ( e.key === 'Enter' && e.target.tagName === 'INPUT' && ! /^(submit|button|checkbox|radio|file|image)$/.test( e.target.type ) ) {
				e.preventDefault();
				var btn = self.currentPage() && qsa( self.currentPage(), '.sabdah-footer .sabdah-button--next, .sabdah-footer .sabdah-button--submit' ).filter( function ( b ) {
					return ! b.hidden;
				} )[ 0 ];
				if ( btn ) {
					btn.click();
				}
			}
		} );
		qsa( this.form, 'input, textarea' ).forEach( function ( el ) {
			self.updateCounter( el );
		} );
		qsa( this.form, '.sabdah-choice__other-text' ).forEach( function ( el ) {
			self.syncChoices( el );
		} );
	};

	SabdahForm.prototype.currentPage = function () {
		var self = this;
		return this.pages.filter( function ( p ) {
			return parseInt( p.getAttribute( 'data-page' ), 10 ) === self.page;
		} )[ 0 ] || this.pages[ 0 ];
	};

	SabdahForm.prototype.onClick = function ( e ) {
		var tg = e.target.closest ? e.target.closest( 'button, input[type=checkbox]' ) : null;
		if ( ! tg || ! this.form.contains( tg ) ) {
			return;
		}
		if ( tg.classList.contains( 'sabdah-select-all' ) || tg.hasAttribute( 'data-sabdah-select-all' ) ) {
			this.selectAll( tg );
			return;
		}
		if ( tg.classList.contains( 'sabdah-list-add' ) || tg.hasAttribute( 'data-sabdah-list-add' ) ) {
			e.preventDefault();
			this.listAdd( tg );
			return;
		}
		if ( tg.classList.contains( 'sabdah-list-remove' ) || tg.hasAttribute( 'data-sabdah-list-remove' ) ) {
			e.preventDefault();
			this.listRemove( tg );
			return;
		}
		if ( tg.classList.contains( 'sabdah-file-remove' ) ) {
			e.preventDefault();
			this.fileRemove( tg );
		}
	};

	/* Counters, choices, select all, lists, files -------------------------- */

	/**
	 * Character limit of a text input (data-sabdah-max or maxlength). Number inputs use
	 * data-sabdah-min/max for their range, so they are skipped.
	 */
	function charLimit( el ) {
		if ( ! el || ! el.getAttribute || el.type === 'hidden' || el.hasAttribute( 'data-sabdah-number-format' ) ) {
			return 0;
		}
		if ( el.tagName !== 'TEXTAREA' && el.type !== 'text' ) {
			return 0;
		}
		var f = el.closest( '.sabdah-field' ), ft = f ? f.getAttribute( 'data-type' ) : '';
		if ( ft && [ 'text', 'textarea', 'name', 'address' ].indexOf( ft ) === -1 ) {
			return 0;
		}
		return parseInt( el.getAttribute( 'data-sabdah-max' ) || el.getAttribute( 'maxlength' ) || 0, 10 ) || 0;
	}

	function charCount( v ) {
		return Array.from( String( v ).replace( /\r\n/g, '\n' ).trim() ).length;
	}

	SabdahForm.prototype.updateCounter = function ( el ) {
		var max = charLimit( el );
		if ( ! max ) {
			return;
		}
		var c = el.__sabdahCounter;
		if ( ! c ) {
			var field = el.closest( '.sabdah-field' );
			var subs = field ? qsa( field, 'input, textarea' ).filter( function ( i ) {
				return charLimit( i ) > 0;
			} ) : [];
			// One counter per field (B2 prints one); sub inputs of name/address get their own.
			c = subs.length === 1 && field ? field.querySelector( '.sabdah-counter' ) : null;
			if ( ! c ) {
				c = document.createElement( 'span' );
				c.className = 'sabdah-counter';
				el.insertAdjacentElement( 'afterend', c );
			}
			if ( ! c.id ) {
				c.id = ( el.id || 'sabdah-c' + Math.random().toString( 36 ).slice( 2 ) ) + '-counter';
			}
			el.__sabdahCounter = c;
			c.setAttribute( 'aria-live', 'off' );
			var by = ( el.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( Boolean );
			if ( by.indexOf( c.id ) === -1 ) {
				by.push( c.id );
				el.setAttribute( 'aria-describedby', by.join( ' ' ) );
			}
		}
		var n = charCount( el.value );
		c.textContent = n + ' / ' + max;
		c.hidden = false;
		c.classList.toggle( 'is-over', n > max );
		c.classList.toggle( 'is-near', n <= max && n >= max * 0.9 );
	};

	/* Links (per field rule 'block'; 'spam' stays silent and is handled on the server) */

	// Same rules as the server (Sabdah_Fields::has_link): schemes, www., [url, <a, or a bare domain.
	var LINK_RE = /(https?:\/{1,}|\bwww\.|\[url[=\]]|<a[\s>]|\bhxxps?:\/\/)/i;
	var DOMAIN_RE = /(^|[^\w.@\-])((?:[a-z0-9](?:[a-z0-9\-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,24}|xn--[a-z0-9\-]{2,20}))(?=$|[\s\/:?#,;!)\]>"'.])/gi;
	var COMMON_TLD = ( 'com net org info biz io co ru xyz top online site shop store app dev club live link click pro me tv cc us uk de cn in fr nl pl br au ca es it eu ly su ua tk ml ga cf gq buzz win bid loan work icu vip fun space website tech blog news today agency media email cloud host ai gg to ws cam rest porn sex xxx casino bet mobi name asia ae sa pk bd ng za ke id vn th ph my sg jp kr tw hk mx ar cl pe tr ir kz by gov edu' ).split( ' ' );
	var NOT_TLD = [ 'eg', 'ie', 'am', 'pm', 'vs', 'js', 'mr', 'ms', 'dr', 'st', 'jr', 'sr', 'no' ];

	function looksLikeDomain( m ) {
		var parts = m.replace( /\.+$/, '' ).split( '.' ), tld = parts[ parts.length - 1 ];
		if ( tld.toLowerCase() !== tld ) {
			return false;
		}
		if ( tld.indexOf( 'xn--' ) === 0 || COMMON_TLD.indexOf( tld ) > -1 ) {
			return true;
		}
		var name = parts[ parts.length - 2 ] || '';
		return tld.length === 2 && name.length >= 3 && /[a-z]/i.test( name ) && NOT_TLD.indexOf( tld ) === -1;
	}

	function hasLink( text ) {
		text = String( text || '' );
		if ( ! text.trim() ) {
			return false;
		}
		if ( LINK_RE.test( text ) ) {
			return true;
		}
		text = text.replace( /[^\s@<>()\[\]]+@[^\s@<>()\[\]]+/g, ' ' );
		var m;
		DOMAIN_RE.lastIndex = 0;
		while ( ( m = DOMAIN_RE.exec( text ) ) ) {
			if ( looksLikeDomain( m[ 2 ] ) ) {
				return true;
			}
		}
		return false;
	}

	SabdahForm.prototype.linkMessage = function ( el ) {
		var field = el.closest( '.sabdah-field' );
		return el.getAttribute( 'data-sabdah-link-error' ) || ( field && field.getAttribute( 'data-sabdah-link-error' ) ) || t( 'links' ) || 'Links are not allowed in this field.';
	};

	SabdahForm.prototype.checkLinks = function ( el ) {
		if ( ! el || ! el.getAttribute || el.getAttribute( 'data-sabdah-links' ) !== 'block' ) {
			return true;
		}
		var field = el.closest( '.sabdah-field' );
		var bad = qsa( field, '[data-sabdah-links="block"]' ).some( function ( i ) {
			return hasLink( i.value );
		} );
		this.fieldError( field, bad ? this.linkMessage( el ) : '', true );
		return ! bad;
	};

	SabdahForm.prototype.scheduleLinkCheck = function ( el ) {
		var self = this;
		if ( ! el || ! el.getAttribute || el.getAttribute( 'data-sabdah-links' ) !== 'block' ) {
			return;
		}
		window.clearTimeout( el.__sabdahLinkTimer );
		el.__sabdahLinkTimer = window.setTimeout( function () {
			self.checkLinks( el );
		}, 600 );
	};

	/**
	 * Checks done in the browser before sending: links ('block') and character limits.
	 * Returns the first field with a problem, or null.
	 */
	SabdahForm.prototype.localProblems = function ( pageOnly ) {
		var self = this, first = null, scope = pageOnly ? this.currentPage() : this.form;
		qsa( scope, '[data-sabdah-links="block"]' ).forEach( function ( el ) {
			var pg = el.closest( '.sabdah-page' );
			if ( el.closest( '.sabdah-field[hidden]' ) || ( pg && self.pageHidden( parseInt( pg.getAttribute( 'data-page' ), 10 ) ) ) ) {
				return;
			}
			if ( ! self.checkLinks( el ) && ! first ) {
				first = el.closest( '.sabdah-field' );
			}
		} );
		qsa( scope, 'input[type=file]' ).forEach( function ( f ) {
			if ( f.__sabdahBad && ! f.closest( '.sabdah-field[hidden]' ) && ! first ) {
				first = f.closest( '.sabdah-field' );
			}
		} );
		return first;
	};

	SabdahForm.prototype.syncChoices = function ( tg ) {
		var field = tg && tg.closest ? tg.closest( '.sabdah-field' ) : null;
		if ( ! field ) {
			return;
		}
		// "Other" text box: only usable while "Other" is picked.
		qsa( field, '.sabdah-choice--other' ).forEach( function ( ch ) {
			var radio = ch.querySelector( 'input[type=radio],input[type=checkbox]' );
			var txt = ch.querySelector( '.sabdah-choice__other-text' );
			if ( radio && txt ) {
				ch.classList.toggle( 'is-checked', radio.checked );
			}
		} );
		// Select all state.
		var all = field.querySelector( '.sabdah-select-all, [data-sabdah-select-all]' );
		if ( all && all.type === 'checkbox' ) {
			var boxes = qsa( field, '.sabdah-choice input[type=checkbox]' ).filter( function ( b ) {
				return b !== all;
			} );
			var on = boxes.filter( function ( b ) {
				return b.checked;
			} ).length;
			all.checked = on === boxes.length && on > 0;
			all.indeterminate = on > 0 && on < boxes.length;
		}
		// Image choice cards.
		qsa( field, '.sabdah-choice' ).forEach( function ( ch ) {
			var inp = ch.querySelector( 'input[type=radio],input[type=checkbox]' );
			if ( inp ) {
				ch.classList.toggle( 'is-checked', inp.checked );
			}
		} );
	};

	SabdahForm.prototype.selectAll = function ( btn ) {
		var field = btn.closest( '.sabdah-field' );
		var boxes = qsa( field, '.sabdah-choice input[type=checkbox]' ).filter( function ( b ) {
			return b !== btn && ! b.disabled;
		} );
		var target;
		if ( btn.type === 'checkbox' ) {
			target = btn.checked;
		} else {
			target = boxes.some( function ( b ) {
				return ! b.checked;
			} );
			if ( btn.getAttribute( 'data-select-text' ) && btn.getAttribute( 'data-deselect-text' ) ) {
				btn.textContent = btn.getAttribute( target ? 'data-deselect-text' : 'data-select-text' );
			}
			btn.setAttribute( 'aria-pressed', target ? 'true' : 'false' );
		}
		boxes.forEach( function ( b ) {
			b.checked = target;
		} );
		this.syncChoices( btn );
		this.calculate();
		this.applyLogic( true );
	};

	SabdahForm.prototype.listAdd = function ( btn ) {
		var row = btn.closest( 'tr, .sabdah-list__row' );
		var field = btn.closest( '.sabdah-field' );
		if ( ! row || ! field ) {
			return;
		}
		var rows = qsa( field, 'tbody tr, .sabdah-list__row' ).filter( function ( r ) {
			return ! r.closest( 'thead' );
		} );
		var max = parseInt( ( this.meta( field.getAttribute( 'data-field-id' ) ).rows ) || field.getAttribute( 'data-max-rows' ) || 0, 10 );
		if ( max && rows.length >= max ) {
			return;
		}
		var clone = row.cloneNode( true );
		var stamp = Date.now().toString( 36 );
		qsa( clone, 'input, select, textarea' ).forEach( function ( inp ) {
			if ( inp.type === 'checkbox' || inp.type === 'radio' ) {
				inp.checked = false;
			} else {
				inp.value = '';
			}
			if ( inp.id ) {
				inp.id = inp.id + '_' + stamp;
			}
			inp.removeAttribute( 'aria-invalid' );
		} );
		qsa( clone, 'label[for]' ).forEach( function ( l ) {
			l.setAttribute( 'for', l.getAttribute( 'for' ) + '_' + stamp );
		} );
		row.insertAdjacentElement( 'afterend', clone );
		this.listState( field, max );
		var first = clone.querySelector( 'input, select, textarea' );
		if ( first ) {
			first.focus();
		}
	};

	SabdahForm.prototype.listRemove = function ( btn ) {
		var row = btn.closest( 'tr, .sabdah-list__row' );
		var field = btn.closest( '.sabdah-field' );
		if ( ! row || ! field ) {
			return;
		}
		var rows = qsa( field, 'tbody tr, .sabdah-list__row' );
		var prev = row.previousElementSibling || row.nextElementSibling;
		if ( rows.length <= 1 ) {
			qsa( row, 'input, select, textarea' ).forEach( function ( inp ) {
				inp.value = '';
			} );
		} else {
			row.parentNode.removeChild( row );
		}
		var max = parseInt( ( this.meta( field.getAttribute( 'data-field-id' ) ).rows ) || field.getAttribute( 'data-max-rows' ) || 0, 10 );
		this.listState( field, max );
		var focus = prev && prev.querySelector( 'input, select, textarea' );
		if ( focus ) {
			focus.focus();
		}
		this.calculate();
		this.applyLogic( true );
	};

	SabdahForm.prototype.listState = function ( field, max ) {
		var rows = qsa( field, 'tbody tr, .sabdah-list__row' );
		qsa( field, '.sabdah-list-add, [data-sabdah-list-add]' ).forEach( function ( b ) {
			b.disabled = !! ( max && rows.length >= max );
		} );
		qsa( field, '.sabdah-list-remove, [data-sabdah-list-remove]' ).forEach( function ( b ) {
			b.hidden = rows.length <= 1;
		} );
	};

	SabdahForm.prototype.fileLimits = function ( input ) {
		var field = input.closest( '.sabdah-field' );
		var m = field ? this.meta( field.getAttribute( 'data-field-id' ) ) : {};
		var ext = input.getAttribute( 'data-sabdah-extensions' ) || input.getAttribute( 'data-extensions' ) || m.ext || '';
		// data-sabdah-max-size is in bytes (B2); the config value is in MB.
		var bytes = parseFloat( input.getAttribute( 'data-sabdah-max-size' ) || 0 );
		var size = bytes ? bytes / 1048576 : parseFloat( m.size || 0 );
		var maxf = parseInt( input.getAttribute( 'data-sabdah-max-files' ) || input.getAttribute( 'data-max-files' ) || m.maxf || 0, 10 );
		return {
			field: field,
			ext: ext ? ext.toLowerCase().split( /[\s,]+/ ).filter( Boolean ) : [],
			size: size,
			maxf: maxf
		};
	};

	SabdahForm.prototype.checkFiles = function ( input ) {
		var lim = this.fileLimits( input ), files = Array.prototype.slice.call( input.files || [] ), errors = [];
		files.forEach( function ( f ) {
			var dot = f.name.lastIndexOf( '.' ), e = dot > -1 ? f.name.slice( dot + 1 ).toLowerCase() : '';
			if ( lim.ext.length && lim.ext.indexOf( e ) === -1 ) {
				errors.push( f.name + ': ' + t( 'fileType', lim.ext.join( ', ' ) ) );
			} else if ( lim.size && f.size > lim.size * 1048576 ) {
				errors.push( f.name + ': ' + t( 'fileSize', Math.round( lim.size * 100 ) / 100 ) );
			}
		} );
		if ( lim.maxf && files.length > lim.maxf ) {
			errors.push( t( 'fileCount', lim.maxf ) );
		}
		// The list of chosen files.
		var list = input.__sabdahList;
		if ( ! list ) {
			list = document.createElement( 'ul' );
			list.className = 'sabdah-file-list';
			input.insertAdjacentElement( 'afterend', list );
			input.__sabdahList = list;
		}
		list.innerHTML = '';
		files.forEach( function ( f ) {
			var li = document.createElement( 'li' );
			li.className = 'sabdah-file-list__item';
			var name = document.createElement( 'span' );
			name.className = 'sabdah-file-list__name';
			name.textContent = f.name + ' (' + ( f.size >= 1048576 ? ( f.size / 1048576 ).toFixed( 1 ) + ' MB' : Math.max( 1, Math.round( f.size / 1024 ) ) + ' KB' ) + ')';
			li.appendChild( name );
			list.appendChild( li );
		} );
		if ( files.length ) {
			var li = document.createElement( 'li' );
			var rm = document.createElement( 'button' );
			rm.type = 'button';
			rm.className = 'sabdah-file-remove';
			rm.textContent = t( 'removeFile' ) || 'Remove file';
			li.appendChild( rm );
			list.appendChild( li );
		}
		this.fieldError( lim.field, errors.join( ' ' ), true );
		input.__sabdahBad = errors.length > 0;
		return ! errors.length;
	};

	SabdahForm.prototype.fileRemove = function ( btn ) {
		var list = btn.closest( '.sabdah-file-list' );
		var input = list && list.previousElementSibling;
		while ( input && input.type !== 'file' ) {
			input = input.previousElementSibling;
		}
		if ( input ) {
			input.value = '';
			this.checkFiles( input );
			input.focus();
		}
	};

	SabdahForm.prototype.checkEmailConfirm = function ( group ) {
		var ins = qsa( group, 'input[type=email], input[type=text]' );
		if ( ins.length < 2 ) {
			return;
		}
		var a = ins[ 0 ].value.trim(), b = ins[ 1 ].value.trim();
		var bad = a !== '' && b !== '' && a.toLowerCase() !== b.toLowerCase();
		this.fieldError( group.closest( '.sabdah-field' ), bad ? t( 'emailMatch' ) : '', true );
	};

	/* Errors --------------------------------------------------------------- */

	SabdahForm.prototype.fieldError = function ( field, msg, local ) {
		if ( ! field ) {
			return;
		}
		var box = field.querySelector( '.sabdah-field-error' );
		var inputs = qsa( field, 'input, select, textarea' ).filter( function ( i ) {
			return i.type !== 'hidden';
		} );
		if ( ! msg ) {
			if ( box && ( ! local || box.hasAttribute( 'data-sabdah-local' ) ) ) {
				box.parentNode.removeChild( box );
				field.classList.remove( 'sabdah-field--error' );
				inputs.forEach( function ( i ) {
					i.setAttribute( 'aria-invalid', 'false' );
					var by = ( i.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( function ( x ) {
						return x && x !== box.id;
					} );
					if ( by.length ) {
						i.setAttribute( 'aria-describedby', by.join( ' ' ) );
					} else {
						i.removeAttribute( 'aria-describedby' );
					}
				} );
			}
			return;
		}
		if ( ! box ) {
			box = document.createElement( 'div' );
			box.className = 'sabdah-field-error';
			box.id = ( field.id || 'sabdah-f' + field.getAttribute( 'data-field-id' ) ) + '_error';
			var wrapEl = field.querySelector( '.sabdah-input-wrap' );
			var desc = field.querySelector( ':scope > .sabdah-field-description' );
			var above = this.wrap.classList.contains( 'sabdah-errors--above' );
			if ( above && wrapEl ) {
				wrapEl.insertAdjacentElement( 'beforebegin', box );
			} else if ( desc && wrapEl && desc.compareDocumentPosition( wrapEl ) & Node.DOCUMENT_POSITION_PRECEDING ) {
				desc.insertAdjacentElement( 'afterend', box );
			} else if ( wrapEl ) {
				wrapEl.insertAdjacentElement( 'afterend', box );
			} else {
				field.appendChild( box );
			}
		}
		if ( local ) {
			box.setAttribute( 'data-sabdah-local', '1' );
		} else {
			box.removeAttribute( 'data-sabdah-local' );
		}
		box.textContent = msg;
		field.classList.add( 'sabdah-field--error' );
		inputs.forEach( function ( i ) {
			i.setAttribute( 'aria-invalid', 'true' );
			var by = ( i.getAttribute( 'aria-describedby' ) || '' ).split( /\s+/ ).filter( Boolean );
			if ( by.indexOf( box.id ) === -1 ) {
				by.push( box.id );
			}
			i.setAttribute( 'aria-describedby', by.join( ' ' ) );
		} );
	};

	SabdahForm.prototype.clearErrors = function () {
		var self = this;
		qsa( this.form, '.sabdah-field--error' ).forEach( function ( f ) {
			var box = f.querySelector( '.sabdah-field-error' );
			if ( box && ! box.hasAttribute( 'data-sabdah-local' ) ) {
				self.fieldError( f, '' );
			}
		} );
		var top = this.errorBox();
		if ( top ) {
			top.innerHTML = '';
			top.hidden = true;
		}
	};

	SabdahForm.prototype.errorBox = function () {
		var box = this.form.querySelector( '.sabdah-message--error' );
		if ( ! box ) {
			box = document.createElement( 'div' );
			box.className = 'sabdah-message sabdah-message--error';
			box.setAttribute( 'role', 'alert' );
			box.tabIndex = -1;
			this.form.insertBefore( box, this.form.firstChild );
		}
		return box;
	};

	SabdahForm.prototype.showErrors = function ( errors, message ) {
		var self = this, ids = Object.keys( errors || {} ), box = this.errorBox(), summary = this.cfg.summary;
		ids.forEach( function ( id ) {
			self.fieldError( self.fieldEl( id ), errors[ id ], false );
		} );
		box.innerHTML = '';
		var add = function ( text ) {
			var p = document.createElement( 'p' );
			p.className = 'sabdah-message__text';
			p.textContent = text;
			box.appendChild( p );
		};
		if ( message ) {
			var p = document.createElement( 'p' );
			p.className = 'sabdah-message__text';
			p.innerHTML = message;
			box.appendChild( p );
		}
		if ( ids.length ) {
			add( ids.length === 1 ? t( 'errorsCount1' ) : t( 'errorsCount', ids.length ) );
			if ( summary ) {
				var ul = document.createElement( 'ul' );
				ul.className = 'sabdah-validation-summary';
				ids.forEach( function ( id ) {
					var f = self.fieldEl( id );
					if ( ! f ) {
						return;
					}
					var li = document.createElement( 'li' ), a = document.createElement( 'a' );
					var lab = f.querySelector( '.sabdah-label' );
					var labText = lab ? lab.cloneNode( true ) : null;
					if ( labText ) {
						qsa( labText, '.sabdah-required' ).forEach( function ( r ) {
							r.parentNode.removeChild( r );
						} );
					}
					a.href = '#' + f.id;
					a.textContent = ( labText && labText.textContent.trim() ? labText.textContent.trim() + ': ' : '' ) + errors[ id ];
					a.addEventListener( 'click', function ( ev ) {
						ev.preventDefault();
						self.focusField( f );
					} );
					li.appendChild( a );
					ul.appendChild( li );
				} );
				box.appendChild( ul );
			}
		}
		if ( ! ids.length && ! message ) {
			add( t( 'error' ) );
		}
		box.hidden = false;
		this.scrollTo( box );
		if ( summary || ! ids.length ) {
			box.focus( { preventScroll: true } );
		} else {
			this.focusField( this.fieldEl( ids[ 0 ] ) );
		}
	};

	SabdahForm.prototype.focusField = function ( f ) {
		if ( ! f ) {
			return;
		}
		var inp = qsa( f, 'input, select, textarea, button' ).filter( function ( i ) {
			return i.type !== 'hidden' && ! i.disabled && i.offsetParent !== null;
		} )[ 0 ];
		if ( inp ) {
			inp.focus( { preventScroll: true } );
		}
		this.scrollTo( f );
	};

	SabdahForm.prototype.scrollTo = function ( el ) {
		if ( ! el || ! el.getBoundingClientRect ) {
			return;
		}
		var r = el.getBoundingClientRect();
		if ( r.top < 0 || r.top > window.innerHeight * 0.8 ) {
			el.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' } );
		}
	};

	/* Pages ---------------------------------------------------------------- */

	SabdahForm.prototype.visiblePages = function () {
		var out = [];
		for ( var n = 1; n <= ( this.cfg.pages || 1 ); n++ ) {
			if ( ! this.pageHidden( n ) ) {
				out.push( n );
			}
		}
		return out;
	};

	SabdahForm.prototype.step = function ( dir ) {
		var p = this.page + dir, max = this.cfg.pages || 1;
		while ( p > 1 && p <= max && this.pageHidden( p ) ) {
			p += dir;
		}
		return Math.max( 1, Math.min( max + 1, p ) );
	};

	SabdahForm.prototype.goTo = function ( n ) {
		var self = this, max = this.cfg.pages || 1;
		n = Math.max( 1, Math.min( max, n ) );
		if ( n === this.page ) {
			return;
		}
		var from = this.currentPage();
		this.page = n;
		var to = this.currentPage();
		var cur = this.form.querySelector( '.sabdah-current-page' );
		if ( cur ) {
			cur.value = n;
		}
		if ( from ) {
			from.hidden = true;
		}
		if ( to ) {
			to.hidden = false;
			if ( this.cfg.animation && ! reduceMotion ) {
				to.classList.add( 'sabdah-anim-in', 'sabdah-anim--' + this.cfg.animation );
				to.addEventListener( 'animationend', function () {
					to.classList.remove( 'sabdah-anim-in' );
				}, { once: true } );
			}
		}
		this.updateProgress();
		// Focus the new page so screen readers announce it; scroll the form top into view.
		if ( to ) {
			to.tabIndex = -1;
			to.focus( { preventScroll: true } );
		}
		var top = this.form.querySelector( '.sabdah-progress' ) || this.form;
		this.scrollTo( top );
		this.wrap.dispatchEvent( new CustomEvent( 'sabdah:page', { bubbles: true, detail: { form: self.cfg.id, page: n } } ) );
	};

	SabdahForm.prototype.updateProgress = function () {
		var vis = this.visiblePages(), pos = vis.indexOf( this.page ), total = Math.max( 1, vis.length ), names = this.cfg.pageNames || [];
		pos = pos < 0 ? 0 : pos;
		var bar = this.form.querySelector( '.sabdah-progress--percentage' );
		if ( bar ) {
			var pct = Math.round( ( pos + 1 ) / total * 100 );
			var c = bar.querySelector( '.sabdah-progress__current' ), tt = bar.querySelector( '.sabdah-progress__total' );
			if ( c ) {
				c.textContent = pos + 1;
			}
			if ( tt ) {
				tt.textContent = total;
			}
			var nm = bar.querySelector( '.sabdah-progress__name' );
			if ( nm ) {
				nm.textContent = names[ this.page - 1 ] ? ' – ' + names[ this.page - 1 ] : '';
			}
			var pb = bar.querySelector( '[role=progressbar]' );
			if ( pb ) {
				pb.setAttribute( 'aria-valuenow', pct );
				pb.setAttribute( 'aria-valuetext', t( 'stepOf', pos + 1, total ) );
			}
			var fill = bar.querySelector( '.sabdah-progress__fill' );
			if ( fill ) {
				fill.style.width = pct + '%';
			}
			var pc = bar.querySelector( '.sabdah-progress__pct' );
			if ( pc ) {
				pc.textContent = pct + '%';
			}
		}
		var self = this;
		qsa( this.form, '.sabdah-steps .sabdah-step' ).forEach( function ( li ) {
			var n = parseInt( li.getAttribute( 'data-page' ), 10 ), i = vis.indexOf( n );
			li.hidden = i === -1;
			li.classList.toggle( 'is-active', n === self.page );
			li.classList.toggle( 'is-done', n < self.page && i !== -1 );
			if ( n === self.page ) {
				li.setAttribute( 'aria-current', 'step' );
			} else {
				li.removeAttribute( 'aria-current' );
			}
			var num = li.querySelector( '.sabdah-step__num' );
			if ( num && i !== -1 ) {
				num.textContent = i + 1;
			}
		} );
	};

	/* Submit --------------------------------------------------------------- */

	SabdahForm.prototype.data = function ( action, withFiles ) {
		var fd = new window.FormData( this.form );
		if ( ! withFiles ) {
			qsa( this.form, 'input[type=file]' ).forEach( function ( f ) {
				if ( f.name ) {
					fd.delete( f.name );
				}
			} );
		}
		fd.set( 'action', action );
		fd.set( 'sabdah_page', this.page );
		return fd;
	};

	SabdahForm.prototype.setBusy = function ( on, btn ) {
		this.busy = on;
		this.form.classList.toggle( 'is-busy', on );
		this.form.setAttribute( 'aria-busy', on ? 'true' : 'false' );
		qsa( this.form, '.sabdah-footer button' ).forEach( function ( b ) {
			b.disabled = on;
		} );
		var page = this.currentPage();
		var sp = page && page.querySelector( '.sabdah-spinner' );
		if ( ! sp && btn ) {
			sp = document.createElement( 'span' );
			sp.className = 'sabdah-spinner';
			sp.setAttribute( 'aria-hidden', 'true' );
			btn.insertAdjacentElement( 'afterend', sp );
		}
		if ( sp ) {
			sp.hidden = ! on;
		}
	};

	SabdahForm.prototype.onSubmit = function ( e ) {
		var sub = e.submitter || null;
		var action = sub && sub.name === 'sabdah_action' ? sub.value : 'next';
		var page = this.currentPage();
		if ( this.busy ) {
			e.preventDefault();
			return;
		}
		// A hidden page's button (Enter key) counts as "next" from the current page.
		if ( sub && page && ! page.contains( sub ) ) {
			action = 'next';
		}
		var last = this.step( 1 ) > ( this.cfg.pages || 1 );
		if ( action === 'next' && last ) {
			action = 'submit';
		}
		if ( action === 'prev' ) {
			e.preventDefault();
			this.clearErrors();
			this.goTo( this.step( -1 ) );
			return;
		}
		if ( action === 'save' ) {
			e.preventDefault();
			this.saveDraft( sub );
			return;
		}
		if ( action === 'next' ) {
			e.preventDefault();
			var badp = this.localProblems( true );
			if ( badp ) {
				this.focusField( badp );
				return;
			}
			this.validatePage( sub );
			return;
		}
		// Submit: browser checks first (links, files). The server checks again.
		var bad = this.localProblems( false );
		if ( bad ) {
			e.preventDefault();
			var pg = parseInt( ( bad.closest( '.sabdah-page' ) || {} ).getAttribute ? bad.closest( '.sabdah-page' ).getAttribute( 'data-page' ) : this.page, 10 );
			if ( pg && pg !== this.page ) {
				this.goTo( pg );
			}
			this.focusField( bad );
			return;
		}
		if ( ! this.cfg.ajax ) {
			// Normal post: show we are working, keep the button value.
			var self = this;
			window.setTimeout( function () {
				self.setBusy( true, sub );
			}, 0 );
			return;
		}
		e.preventDefault();
		this.ajaxSubmit( sub );
	};

	SabdahForm.prototype.validatePage = function ( btn ) {
		var self = this;
		this.setBusy( true, btn );
		post( this.data( 'sabdah_validate_page', false ) ).then( function ( r ) {
			self.setBusy( false );
			self.clearErrors();
			if ( r && r.is_valid ) {
				var target = r.page && r.page !== self.page ? r.page : self.step( 1 );
				self.goTo( target );
			} else {
				self.showErrors( ( r && r.errors ) || {}, r && r.message );
			}
		} ).catch( function () {
			self.setBusy( false );
			self.showErrors( {}, '' );
			self.errorBox().firstChild.textContent = t( 'network' );
		} );
	};

	SabdahForm.prototype.ajaxSubmit = function ( btn ) {
		var self = this;
		this.setBusy( true, btn );
		var fd = this.data( 'sabdah_submit', true );
		fd.set( 'sabdah_action', 'submit' );
		post( fd ).then( function ( r ) {
			if ( r && r.confirmation ) {
				self.confirm( r.confirmation );
				return;
			}
			self.setBusy( false );
			self.clearErrors();
			if ( r && r.page && r.page !== self.page ) {
				self.goTo( r.page );
			}
			self.showErrors( ( r && r.errors ) || {}, r && r.message );
		} ).catch( function () {
			self.setBusy( false );
			self.clearErrors();
			self.showErrors( {}, '' );
			self.errorBox().firstChild.textContent = t( 'network' );
		} );
	};

	SabdahForm.prototype.confirm = function ( c ) {
		if ( c.type === 'redirect' && c.url ) {
			// Pages that show the form in a frame can take over the redirect (embed page).
			var go = this.wrap.dispatchEvent( new CustomEvent( 'sabdah:redirect', { bubbles: true, cancelable: true, detail: { form: this.cfg.id, url: c.url } } ) );
			if ( go ) {
				window.location.href = c.url;
			}
			return;
		}
		var wrap = this.wrap;
		wrap.innerHTML = c.html || '<div class="sabdah-confirmation" role="status" tabindex="-1">' + ( c.message || '' ) + '</div>';
		wrap.classList.add( 'sabdah-wrap--confirmed' );
		var box = wrap.querySelector( '.sabdah-confirmation' );
		if ( box ) {
			box.tabIndex = -1;
			box.focus( { preventScroll: true } );
			if ( this.cfg.scroll ) {
				box.scrollIntoView( { behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' } );
			}
		}
		wrap.dispatchEvent( new CustomEvent( 'sabdah:confirmation', { bubbles: true, detail: { form: this.cfg.id } } ) );
	};

	/* Save and Continue ------------------------------------------------------ */

	SabdahForm.prototype.saveDraft = function ( btn ) {
		var self = this;
		this.setBusy( true, btn );
		var fd = this.data( 'sabdah_save_draft', false );
		fd.set( 'sabdah_action', 'save' );
		post( fd ).then( function ( r ) {
			self.setBusy( false );
			if ( r && r.save && r.save.html ) {
				self.form.hidden = true;
				var old = self.wrap.querySelector( '.sabdah-save-box' );
				if ( old ) {
					old.parentNode.removeChild( old );
				}
				var holder = document.createElement( 'div' );
				holder.innerHTML = r.save.html;
				var box = holder.firstElementChild;
				self.form.insertAdjacentElement( 'beforebegin', box );
				var legend = self.wrap.querySelector( '.sabdah-required-legend' );
				if ( legend ) {
					legend.hidden = true;
				}
				self.bindSaveBox();
				box.focus( { preventScroll: true } );
				self.scrollTo( box );
				// Keep working on the same draft if the form is used again.
				var d = self.form.querySelector( 'input[name=sabdah_draft]' );
				if ( ! d ) {
					d = document.createElement( 'input' );
					d.type = 'hidden';
					d.name = 'sabdah_draft';
					self.form.appendChild( d );
				}
				d.value = r.save.uuid || '';
			} else {
				self.showErrors( {}, r && r.message );
			}
		} ).catch( function () {
			self.setBusy( false );
			self.showErrors( {}, '' );
			self.errorBox().firstChild.textContent = t( 'network' );
		} );
	};

	SabdahForm.prototype.bindSaveBox = function () {
		var self = this;
		qsa( this.wrap, '.sabdah-save-box' ).forEach( function ( box ) {
			if ( box.__sabdahBound ) {
				return;
			}
			box.__sabdahBound = true;
			var copy = box.querySelector( '.sabdah-copy-link' );
			var url = box.querySelector( '.sabdah-resume-url' );
			if ( copy && url && navigator.clipboard ) {
				copy.hidden = false;
				copy.addEventListener( 'click', function () {
					navigator.clipboard.writeText( url.value ).then( function () {
						var old = copy.textContent;
						copy.textContent = t( 'copied' ) || old;
						window.setTimeout( function () {
							copy.textContent = old;
						}, 2000 );
					} ).catch( function () {
						// No clipboard permission: select the link so it can be copied by hand.
						url.focus();
						url.select();
					} );
				} );
			}
			if ( url ) {
				url.addEventListener( 'focus', function () {
					url.select();
				} );
			}
			var mail = box.querySelector( 'form.sabdah-save-email' );
			if ( mail ) {
				mail.noValidate = true;
				mail.addEventListener( 'submit', function ( e ) {
					e.preventDefault();
					var fd = new window.FormData( mail );
					fd.set( 'action', 'sabdah_send_draft_link' );
					var btn = mail.querySelector( 'button' );
					if ( btn ) {
						btn.disabled = true;
					}
					post( fd ).then( function ( r ) {
						if ( r && r.html ) {
							var holder = document.createElement( 'div' );
							holder.innerHTML = r.html;
							var nb = holder.firstElementChild;
							box.parentNode.replaceChild( nb, box );
							self.bindSaveBox();
							var note = nb.querySelector( '.sabdah-save-box__note' );
							var inp = nb.querySelector( 'input[type=email]' );
							if ( r.sent && note ) {
								note.tabIndex = -1;
								note.focus();
							} else if ( inp ) {
								inp.focus();
							}
						} else if ( btn ) {
							btn.disabled = false;
						}
					} ).catch( function () {
						if ( btn ) {
							btn.disabled = false;
						}
					} );
				} );
			}
		} );
	};

	/* Boot ------------------------------------------------------------------ */

	function boot( root ) {
		qsa( root || document, '.sabdah-wrap[data-sabdah-config]' ).forEach( function ( wrap ) {
			if ( ! wrap.__sabdah ) {
				wrap.__sabdah = new SabdahForm( wrap );
			}
		} );
	}

	window.sabdahInit = boot;
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			boot( document );
		} );
	} else {
		boot( document );
	}
	// Forms added later (popups, page builders).
	document.addEventListener( 'sabdah:init', function ( e ) {
		boot( e.target && e.target.querySelectorAll ? e.target : document );
	} );
}() );
