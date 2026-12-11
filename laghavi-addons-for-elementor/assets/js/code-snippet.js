/* Code Snippet: simple built-in colouring, line numbers, highlighted lines and a copy button. */
( function () {
	'use strict';

	var LGAE = window.LGAE;

	var JS_KW = 'async|await|break|case|catch|class|const|continue|default|delete|do|else|export|extends|finally|for|from|function|if|import|in|instanceof|let|new|of|return|static|super|switch|this|throw|try|typeof|var|void|while|yield';
	var PHP_KW = 'abstract|and|array|as|break|case|catch|class|clone|const|continue|declare|default|do|echo|else|elseif|empty|enddeclare|endfor|endforeach|endif|endswitch|endwhile|extends|final|finally|fn|for|foreach|function|global|if|implements|include|include_once|instanceof|insteadof|interface|isset|list|match|namespace|new|or|print|private|protected|public|readonly|require|require_once|return|static|switch|throw|trait|try|unset|use|var|while|yield';

	/* Each language: ordered rules [ token type, regular expression ]. The first rule that matches at a position wins. */
	var RULES = {
		js: [
			[ 'comment', /\/\/[^\n]*|\/\*[\s\S]*?(?:\*\/|$)/y ],
			[ 'string', /`(?:\\[\s\S]|[^\\`])*`?|'(?:\\.|[^\\'\n])*'?|"(?:\\.|[^\\"\n])*"?/y ],
			[ 'keyword', new RegExp( '\\b(?:' + JS_KW + ')\\b', 'y' ) ],
			[ 'literal', /\b(?:true|false|null|undefined|NaN|Infinity)\b/y ],
			[ 'number', /\b(?:0x[\da-f]+|\d+(?:\.\d+)?(?:e[+-]?\d+)?)\b/iy ],
			[ 'function', /[A-Za-z_$][\w$]*(?=\s*\()/y ],
			[ 'plain', /[A-Za-z_$][\w$]*/y ],
			[ 'punct', /[{}()[\];,.<>=+\-*/%!&|?:^~]+/y ]
		],
		php: [
			[ 'tag', /<\?php|<\?=|\?>/y ],
			[ 'comment', /\/\/[^\n]*|#(?!\[)[^\n]*|\/\*[\s\S]*?(?:\*\/|$)/y ],
			[ 'string', /'(?:\\.|[^\\'])*'?|"(?:\\.|[^\\"])*"?/y ],
			[ 'variable', /\$[A-Za-z_]\w*/y ],
			[ 'keyword', new RegExp( '\\b(?:' + PHP_KW + ')\\b', 'iy' ) ],
			[ 'literal', /\b(?:true|false|null|TRUE|FALSE|NULL)\b/y ],
			[ 'number', /\b\d+(?:\.\d+)?\b/y ],
			[ 'function', /[A-Za-z_]\w*(?=\s*\()/y ],
			[ 'plain', /[A-Za-z_]\w*/y ],
			[ 'punct', /[{}()[\];,.<>=+\-*/%!&|?:^~@]+/y ]
		],
		css: [
			[ 'comment', /\/\*[\s\S]*?(?:\*\/|$)/y ],
			[ 'string', /'(?:\\.|[^\\'\n])*'?|"(?:\\.|[^\\"\n])*"?/y ],
			[ 'keyword', /@[\w-]+/y ],
			[ 'property', /--?[A-Za-z][\w-]*(?=\s*:(?!:))|[a-z-]+(?=\s*:\s*[^;{}]*;)/y ],
			[ 'number', /#[\da-f]{3,8}\b|-?\d*\.?\d+(?:px|em|rem|%|vh|vw|s|ms|deg|fr)?\b/iy ],
			[ 'selector', /[.#]?[A-Za-z_][\w-]*/y ],
			[ 'punct', /[{}();:,>+~*[\]=]+/y ]
		],
		json: [
			[ 'property', /"(?:\\.|[^\\"\n])*"(?=\s*:)/y ],
			[ 'string', /"(?:\\.|[^\\"\n])*"?/y ],
			[ 'literal', /\b(?:true|false|null)\b/y ],
			[ 'number', /-?\d+(?:\.\d+)?(?:e[+-]?\d+)?/iy ],
			[ 'punct', /[{}[\],:]+/y ]
		],
		html: [
			[ 'comment', /<!--[\s\S]*?(?:-->|$)/y ],
			[ 'keyword', /<!DOCTYPE[^>]*>/iy ],
			[ 'tag', /<\/?[A-Za-z][\w:-]*/y ],
			[ 'tag', /\/?>/y ],
			[ 'property', /[A-Za-z_:@][\w:.-]*(?==)/y ],
			[ 'string', /"[^"]*"?|'[^']*'?/y ],
			[ 'literal', /&[#\w]+;/y ]
		],
		bash: [
			[ 'comment', /#[^\n]*/y ],
			[ 'string', /'[^']*'?|"(?:\\.|[^\\"])*"?/y ],
			[ 'variable', /\$\{?[\w@#?*!-]+\}?/y ],
			[ 'keyword', /\b(?:if|then|else|elif|fi|for|in|do|done|while|case|esac|function|return|export|local|sudo|cd|echo)\b/y ],
			[ 'number', /\b\d+\b/y ],
			[ 'punct', /[|&;<>()]+/y ]
		]
	};

	/* Split text into [ type, text ] tokens. Unknown characters stay plain. */
	function tokenize( text, lang ) {
		var rules = RULES[ lang ];
		var out = [];
		if ( ! rules ) {
			return [ [ 'plain', text ] ];
		}
		var i = 0;
		var plain = '';
		while ( i < text.length ) {
			var hit = null;
			for ( var r = 0; r < rules.length; r++ ) {
				var re = rules[ r ][ 1 ];
				re.lastIndex = i;
				var m = re.exec( text );
				if ( m && m[ 0 ].length ) {
					hit = [ rules[ r ][ 0 ], m[ 0 ] ];
					break;
				}
			}
			if ( hit ) {
				if ( plain ) {
					out.push( [ 'plain', plain ] );
					plain = '';
				}
				out.push( hit );
				i += hit[ 1 ].length;
			} else {
				plain += text[ i ];
				i++;
			}
		}
		if ( plain ) {
			out.push( [ 'plain', plain ] );
		}
		return out;
	}

	/* Build one element per line so numbers, wrapping and highlighted lines line up. */
	function render( code, text, lang, cfg ) {
		var tokens = tokenize( text, lang );
		var frag = document.createDocumentFragment();
		var mark = cfg.mark || [];
		var start = typeof cfg.start === 'number' ? cfg.start : 1;
		var n = 0;
		var line;
		function newLine() {
			line = document.createElement( 'span' );
			line.className = 'lgae-code-snippet__line';
			line.setAttribute( 'data-n', start + n );
			if ( mark.indexOf( n + 1 ) !== -1 ) {
				line.classList.add( 'is-marked' );
			}
			frag.appendChild( line );
			n++;
		}
		newLine();
		tokens.forEach( function ( t ) {
			t[ 1 ].split( '\n' ).forEach( function ( part, k ) {
				if ( k > 0 ) {
					newLine();
				}
				if ( ! part ) {
					return;
				}
				if ( 'plain' === t[ 0 ] ) {
					line.appendChild( document.createTextNode( part ) );
				} else {
					var sp = document.createElement( 'span' );
					sp.className = 'lgae-tok-' + t[ 0 ];
					sp.textContent = part;
					line.appendChild( sp );
				}
			} );
		} );
		code.textContent = '';
		code.appendChild( frag );
		code.style.setProperty( '--lgae-digits', String( String( start + n - 1 ).length ) );
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}
		return new Promise( function ( resolve, reject ) {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					resolve();
				} else {
					reject();
				}
			} catch ( e ) {
				reject( e );
			}
			document.body.removeChild( ta );
		} );
	}

	LGAE.ready( 'code-snippet', function ( el ) {
		var root = el.querySelector( '.lgae-code-snippet' );
		var code = root && root.querySelector( '.lgae-code-snippet__code' );
		if ( ! code ) {
			return;
		}
		var cfg = LGAE.data( root, 'lgae', {} );
		var text = code.textContent;
		render( code, text, cfg.lang, cfg );

		var btn = root.querySelector( '.lgae-code-snippet__copy' );
		if ( ! btn ) {
			return;
		}
		var label = btn.querySelector( '.lgae-code-snippet__copy-text' );
		var status = root.querySelector( '[role="status"]' );
		var original = label ? label.textContent : '';
		var timer;
		btn.addEventListener( 'click', function () {
			copyText( text ).then( function () {
				btn.classList.add( 'is-copied' );
				if ( label ) {
					label.textContent = cfg.copied || original;
				}
				if ( status ) {
					status.textContent = cfg.copied || original;
				}
				window.clearTimeout( timer );
				timer = window.setTimeout( function () {
					btn.classList.remove( 'is-copied' );
					if ( label ) {
						label.textContent = original;
					}
					if ( status ) {
						status.textContent = '';
					}
				}, 2000 );
			} ).catch( function () {} );
		} );
	} );

	LGAE.codeTokens = tokenize;
} )();
