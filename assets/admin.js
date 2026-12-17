/* Sidebars per Page — page editor builder. */
( function () {
	'use strict';

	var cfg = window.sppjmAdmin || {};
	var editors = [];

	function qs( sel, ctx ) {
		return ( ctx || document ).querySelector( sel );
	}
	function qsa( sel, ctx ) {
		return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) );
	}
	function closest( el, sel ) {
		while ( el && el.nodeType === 1 ) {
			if ( el.matches( sel ) ) {
				return el;
			}
			el = el.parentElement;
		}
		return null;
	}

	/* ---------- Code editor (CodeMirror via wp.codeEditor) ---------- */

	function findEditor( block ) {
		for ( var i = 0; i < editors.length; i++ ) {
			if ( editors[ i ].block === block ) {
				return i;
			}
		}
		return -1;
	}

	function destroyEditor( block ) {
		var i = findEditor( block );
		if ( i > -1 ) {
			editors[ i ].cm.save();
			editors[ i ].cm.toTextArea();
			editors.splice( i, 1 );
		}
	}

	function initEditor( block ) {
		var type = block.getAttribute( 'data-type' );
		if ( ! cfg.codeEditor || ! window.wp || ! wp.codeEditor ) {
			return;
		}
		var modes = cfg.codeTypes || { html: 'htmlmixed' };
		if ( ! Object.prototype.hasOwnProperty.call( modes, type ) ) {
			return;
		}
		var ta = qs( '.sppjm-content', block );
		if ( ! ta ) {
			return;
		}
		var settings = JSON.parse( JSON.stringify( cfg.codeEditor ) );
		settings.codemirror = Object.assign( {}, settings.codemirror || {}, {
			mode: modes[ type ],
			lint: false,
			gutters: [],
			lineNumbers: true,
			lineWrapping: true,
			viewportMargin: Infinity
		} );

		var instance = wp.codeEditor.initialize( ta, settings );
		var cm = instance.codemirror;
		// Keep the textarea in sync so the block editor's meta box save picks it up.
		cm.on( 'change', function () {
			cm.save();
		} );
		editors.push( { block: block, cm: cm } );
	}

	function refreshEditors() {
		editors.forEach( function ( e ) {
			e.cm.refresh();
		} );
	}

	/* ---------- Blocks ---------- */

	function setType( block, type ) {
		destroyEditor( block );
		block.setAttribute( 'data-type', type );

		var ta = qs( '.sppjm-content', block );
		if ( ta && cfg.placeholders ) {
			ta.setAttribute( 'placeholder', cfg.placeholders[ type ] || '' );
		}
		var help = qsa( '.sppjm-block-body > .sppjm-help', block ).pop();
		if ( help && cfg.help ) {
			help.textContent = cfg.help[ type ] || '';
		}
		initEditor( block );
	}

	function updateEmpty( side ) {
		var list = qs( '.sppjm-list', side );
		var empty = qs( '.sppjm-empty', side );
		if ( list && empty ) {
			empty.classList.toggle( 'is-hidden', list.children.length > 0 );
		}
	}

	function uid() {
		return 'b' + Math.random().toString( 36 ).slice( 2, 12 );
	}

	function addBlock( side ) {
		var tpl = document.getElementById( 'tmpl-sppjm-block' );
		var list = qs( '.sppjm-list', side );
		if ( ! tpl || ! list ) {
			return;
		}
		var html = tpl.innerHTML
			.replace( /__SIDE__/g, side.getAttribute( 'data-side' ) )
			.replace( /__UID__/g, uid() );
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = html.trim();
		var block = wrap.firstElementChild;
		list.appendChild( block );
		setType( block, qs( '.sppjm-type', block ).value );
		updateEmpty( side );
		qs( '.sppjm-type', block ).focus();
	}

	function blockHasContent( block ) {
		var ta = qs( '.sppjm-content', block );
		var menu = qs( '.sppjm-menu', block );
		return ( ta && ta.value.trim() !== '' ) || ( menu && menu.value !== '0' );
	}

	/* ---------- Wire up ---------- */

	function init() {
		var root = document.getElementById( 'sppjm-builder' );
		if ( ! root || root.getAttribute( 'data-ready' ) ) {
			return;
		}
		root.setAttribute( 'data-ready', '1' );

		qsa( '.sppjm-block', root ).forEach( function ( block ) {
			if ( ! block.classList.contains( 'is-locked' ) ) {
				initEditor( block );
			}
		} );

		root.addEventListener( 'click', function ( e ) {
			var btn = closest( e.target, 'button' );
			if ( ! btn || ! root.contains( btn ) ) {
				return;
			}
			var side = closest( btn, '.sppjm-side' );
			var block = closest( btn, '.sppjm-block' );

			if ( btn.classList.contains( 'sppjm-add' ) ) {
				e.preventDefault();
				addBlock( side );
			} else if ( btn.classList.contains( 'sppjm-remove' ) && block ) {
				e.preventDefault();
				if ( blockHasContent( block ) && ! window.confirm( ( cfg.i18n && cfg.i18n.confirmRemove ) || 'Remove this block?' ) ) {
					return;
				}
				destroyEditor( block );
				block.parentNode.removeChild( block );
				updateEmpty( side );
			} else if ( btn.classList.contains( 'sppjm-up' ) && block ) {
				e.preventDefault();
				if ( block.previousElementSibling ) {
					block.parentNode.insertBefore( block, block.previousElementSibling );
					refreshEditors();
				}
			} else if ( btn.classList.contains( 'sppjm-down' ) && block ) {
				e.preventDefault();
				if ( block.nextElementSibling ) {
					block.parentNode.insertBefore( block.nextElementSibling, block );
					refreshEditors();
				}
			}
		} );

		root.addEventListener( 'change', function ( e ) {
			if ( e.target.classList.contains( 'sppjm-type' ) ) {
				setType( closest( e.target, '.sppjm-block' ), e.target.value );
			} else if ( e.target.classList.contains( 'sppjm-mode-select' ) ) {
				closest( e.target, '.sppjm-side' ).setAttribute( 'data-mode', e.target.value );
				refreshEditors();
			}
		} );

		// Enter in a title field shouldn't publish the page.
		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && e.target.classList.contains( 'sppjm-title' ) ) {
				e.preventDefault();
			}
		} );

		// CodeMirror needs a refresh once it becomes visible (collapsed box, block editor panel, etc.).
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( entries ) {
				if ( entries.some( function ( en ) { return en.isIntersecting; } ) ) {
					refreshEditors();
				}
			} ).observe( root );
		}
		if ( window.jQuery ) {
			window.jQuery( document ).on( 'postbox-toggled', refreshEditors );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
