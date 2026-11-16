/**
 * Section library in the Elementor editor: a button in every "add section" area
 * opens a window with the bundled sections; picking one inserts it where the
 * button was. No jQuery and no requests outside the site.
 */
( function () {
	'use strict';

	var cfg = window.sanctoriaLibrary;
	if ( ! cfg || ! Array.isArray( cfg.items ) ) {
		return;
	}
	var s = cfg.strings || {};
	var MARK = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.5 7.5c-.7-1.3-2-2-3.6-2-2.1 0-3.6 1.1-3.6 2.8 0 4 7.6 2.3 7.6 6.6 0 1.9-1.7 3.4-4.1 3.4-1.8 0-3.3-.8-4.1-2.3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
	var LOCK = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="5" y="10.5" width="14" height="10" rx="2" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
	var GRID = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/></svg>';

	function esc( str ) {
		var d = document.createElement( 'div' );
		d.textContent = null == str ? '' : String( str );
		return d.innerHTML;
	}

	/* ---------- Button in the add-section area ---------- */

	function buttonHtml() {
		var label = esc( s.button );
		var icon = cfg.whiteLabel ? GRID : MARK;
		return '<button type="button" class="elementor-add-section-area-button sce-library-button' + ( cfg.whiteLabel ? ' sce-library-button--plain' : '' ) + '" data-tooltip="' + label + '" aria-label="' + label + '">' + icon + '</button>';
	}

	function patchTemplate() {
		var tpl = document.getElementById( 'tmpl-elementor-add-section' );
		if ( ! tpl || -1 !== tpl.textContent.indexOf( 'sce-library-button' ) ) {
			return !! tpl;
		}
		var marker = '<div class="elementor-add-section-drag-title';
		if ( -1 === tpl.textContent.indexOf( marker ) ) {
			return true;
		}
		tpl.textContent = tpl.textContent.replace( marker, buttonHtml() + marker );
		return true;
	}

	/* ---------- Insert position ---------- */

	var insertAt = null;

	function positionFor( button ) {
		var area = button.closest( '.elementor-add-section' );
		if ( ! area || ! area.classList.contains( 'elementor-add-section-inline' ) ) {
			return null; // Bottom area: append.
		}
		var index = 0;
		var node = area.previousElementSibling;
		while ( node ) {
			if ( node.classList.contains( 'elementor-element' ) || node.classList.contains( 'elementor-section' ) ) {
				index++;
			}
			node = node.previousElementSibling;
		}
		return { index: index, area: area };
	}

	function closeInline( pos ) {
		if ( ! pos || ! pos.area ) {
			return;
		}
		var close = pos.area.querySelector( '.elementor-add-section-close' );
		if ( close ) {
			close.click();
		}
	}

	/* ---------- Window ---------- */

	var dlg = null;
	var state = { q: '', cat: '', plan: '' };
	var lastFocus = null;

	function counts() {
		var c = {};
		cfg.items.forEach( function ( it ) {
			c[ it.category ] = ( c[ it.category ] || 0 ) + 1;
		} );
		return c;
	}

	function build() {
		dlg = document.createElement( 'dialog' );
		dlg.className = 'sce-lib' + ( cfg.whiteLabel ? ' sce-lib--plain' : '' );
		dlg.setAttribute( 'aria-labelledby', 'sce-lib-title' );
		var hasPro = cfg.items.some( function ( it ) {
			return it.pro;
		} );
		var c = counts();
		var cats = '<button type="button" class="sce-lib__cat" data-cat="" aria-pressed="true">' + esc( s.all ) + ' <span>' + cfg.items.length + '</span></button>';
		Object.keys( cfg.categories ).forEach( function ( slug ) {
			if ( c[ slug ] ) {
				cats += '<button type="button" class="sce-lib__cat" data-cat="' + esc( slug ) + '" aria-pressed="false">' + esc( cfg.categories[ slug ] ) + ' <span>' + c[ slug ] + '</span></button>';
			}
		} );
		var plan = hasPro ? '<div class="sce-lib__plan" role="group" aria-label="' + esc( s.plan ) + '">' +
			'<button type="button" data-plan="" aria-pressed="true">' + esc( s.all ) + '</button>' +
			'<button type="button" data-plan="free" aria-pressed="false">' + esc( s.free ) + '</button>' +
			'<button type="button" data-plan="pro" aria-pressed="false">' + esc( s.pro ) + '</button></div>' : '';
		dlg.innerHTML =
			'<div class="sce-lib__head">' +
				'<h2 id="sce-lib-title" class="sce-lib__title">' + ( cfg.whiteLabel ? '' : '<span class="sce-lib__mark">' + MARK + '</span>' ) + esc( s.title ) + '</h2>' +
				'<p class="sce-lib__intro">' + esc( s.intro ) + '</p>' +
				'<button type="button" class="sce-lib__close" aria-label="' + esc( s.close ) + '"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>' +
			'</div>' +
			'<div class="sce-lib__tools">' +
				'<label class="sce-lib__search"><span class="screen-reader-text">' + esc( s.search ) + '</span><input type="search" placeholder="' + esc( s.search ) + '" autocomplete="off"></label>' +
				plan +
			'</div>' +
			'<div class="sce-lib__body">' +
				'<nav class="sce-lib__cats" aria-label="' + esc( s.category ) + '">' + cats + '</nav>' +
				'<div class="sce-lib__main"><p class="sce-lib__status" role="status" aria-live="polite"></p><ul class="sce-lib__grid" role="list"></ul></div>' +
			'</div>';
		document.body.appendChild( dlg );

		dlg.querySelector( '.sce-lib__close' ).addEventListener( 'click', close );
		dlg.addEventListener( 'click', function ( e ) {
			if ( e.target === dlg ) {
				close();
			}
		} );
		// The editor's own shortcuts swallow Escape, so close the window here first.
		dlg.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key || 'Esc' === e.key ) {
				var field = e.target && e.target.matches && e.target.matches( 'input[type="search"]' ) ? e.target : null;
				e.stopPropagation();
				e.preventDefault();
				if ( field && field.value ) {
					field.value = '';
					field.dispatchEvent( new window.Event( 'input', { bubbles: true } ) );
					return;
				}
				close();
			}
		} );
		dlg.addEventListener( 'close', function () {
			if ( lastFocus && lastFocus.focus ) {
				try {
					lastFocus.focus();
				} catch ( err ) {}
			}
		} );
		dlg.querySelector( 'input[type="search"]' ).addEventListener( 'input', function ( e ) {
			state.q = e.target.value.trim().toLowerCase();
			render();
		} );
		dlg.querySelector( '.sce-lib__cats' ).addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-cat]' );
			if ( ! b ) {
				return;
			}
			state.cat = b.getAttribute( 'data-cat' );
			press( dlg.querySelectorAll( '.sce-lib__cat' ), b );
			render();
		} );
		var planEl = dlg.querySelector( '.sce-lib__plan' );
		if ( planEl ) {
			planEl.addEventListener( 'click', function ( e ) {
				var b = e.target.closest( '[data-plan]' );
				if ( ! b ) {
					return;
				}
				state.plan = b.getAttribute( 'data-plan' );
				press( planEl.querySelectorAll( 'button' ), b );
				render();
			} );
		}
		dlg.querySelector( '.sce-lib__grid' ).addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-id]' );
			if ( b ) {
				pick( b.getAttribute( 'data-id' ) );
			}
		} );
		render();
	}

	function press( all, on ) {
		Array.prototype.forEach.call( all, function ( b ) {
			b.setAttribute( 'aria-pressed', b === on ? 'true' : 'false' );
		} );
	}

	function matches( it ) {
		if ( state.cat && it.category !== state.cat ) {
			return false;
		}
		if ( 'free' === state.plan && it.pro ) {
			return false;
		}
		if ( 'pro' === state.plan && ! it.pro ) {
			return false;
		}
		if ( state.q ) {
			var hay = ( it.title + ' ' + it.tags + ' ' + ( cfg.categories[ it.category ] || '' ) ).toLowerCase();
			return state.q.split( /\s+/ ).every( function ( w ) {
				return -1 !== hay.indexOf( w );
			} );
		}
		return true;
	}

	function card( it ) {
		var label = it.title + ( it.pro ? ' (' + s.proBadge + ')' : '' ) + ( it.locked ? '. ' + s.locked : '' );
		return '<li><button type="button" class="sce-lib__card' + ( it.locked ? ' is-locked' : '' ) + '" data-id="' + esc( it.id ) + '" aria-label="' + esc( label ) + '">' +
			'<span class="sce-lib__thumb">' + ( it.thumb ? '<img src="' + esc( it.thumb ) + '" alt="" loading="lazy">' : '' ) +
			( it.locked ? '<span class="sce-lib__lock" title="' + esc( s.locked ) + '">' + LOCK + '</span>' : '' ) + '</span>' +
			'<span class="sce-lib__meta"><span class="sce-lib__name">' + esc( it.title ) + '</span>' +
			( it.pro ? '<span class="sce-lib__badge">' + esc( s.proBadge ) + '</span>' : '' ) + '</span></button></li>';
	}

	function upsellCard() {
		var u = cfg.upsell;
		return '<li><a class="sce-lib__card sce-lib__card--upsell" href="' + esc( u.url ) + '" target="_blank" rel="noopener">' +
			'<span class="sce-lib__thumb sce-lib__thumb--upsell"><span class="sce-lib__badge">' + esc( s.proBadge ) + '</span><strong>' + esc( u.title ) + '</strong><span>' + esc( u.text ) + '</span></span>' +
			'<span class="sce-lib__meta"><span class="sce-lib__name">' + esc( u.title ) + '</span><span class="screen-reader-text"> (opens in a new tab)</span></span></a></li>';
	}

	function render() {
		var list = cfg.items.filter( matches );
		var html = list.map( card ).join( '' );
		if ( cfg.upsell && 'free' !== state.plan && ! state.q ) {
			html += upsellCard();
		}
		dlg.querySelector( '.sce-lib__grid' ).innerHTML = html;
		status( list.length ? ( s.count || '%d' ).replace( '%d', list.length ) : s.none );
	}

	function status( msg ) {
		dlg.querySelector( '.sce-lib__status' ).textContent = msg;
	}

	function open( pos ) {
		insertAt = pos;
		lastFocus = document.activeElement;
		if ( ! dlg ) {
			build();
		}
		dlg.classList.remove( 'is-busy' );
		render();
		dlg.showModal();
		var input = dlg.querySelector( 'input[type="search"]' );
		input.focus();
	}

	function close() {
		if ( dlg && dlg.open ) {
			dlg.close();
		}
	}

	function postId() {
		try {
			return elementor.documents.getCurrent().id;
		} catch ( err ) {
			return ( window.elementor && elementor.config && elementor.config.document && elementor.config.document.id ) || 0;
		}
	}

	function pick( id ) {
		var it = cfg.items.filter( function ( x ) {
			return x.id === id;
		} )[ 0 ];
		if ( ! it || dlg.classList.contains( 'is-busy' ) ) {
			return;
		}
		if ( it.locked ) {
			close();
			// Same license dialog as locked Pro widgets.
			window.setTimeout( function () {
				if ( 'function' === typeof window.sanctoriaElementsLockDialog ) {
					window.sanctoriaElementsLockDialog( it.title );
				}
			}, 0 );
			return;
		}
		dlg.classList.add( 'is-busy' );
		status( s.inserting );
		var body = new window.FormData();
		body.append( 'action', 'sanctoria_sections_get' );
		body.append( 'nonce', cfg.nonce );
		body.append( 'section', id );
		body.append( 'post', postId() );
		window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( res ) {
				if ( ! res || ! res.success || ! res.data || ! Array.isArray( res.data.content ) ) {
					throw new Error( res && res.data && res.data.message ? res.data.message : s.error );
				}
				var options = {};
				if ( insertAt ) {
					options.at = insertAt.index;
				}
				$e.run( 'document/elements/import', {
					model: new window.Backbone.Model( { title: res.data.title } ),
					data: { content: res.data.content },
					options: options,
				} );
				closeInline( insertAt );
				dlg.classList.remove( 'is-busy' );
				close();
				if ( window.elementor && elementor.notifications ) {
					elementor.notifications.showToast( { message: ( s.inserted || '%s' ).replace( '%s', res.data.title ) } );
				}
			} )
			.catch( function ( err ) {
				dlg.classList.remove( 'is-busy' );
				status( err && err.message ? err.message : s.error );
			} );
	}

	/* ---------- Wiring ---------- */

	function bindPreview() {
		var doc;
		try {
			doc = elementor.$preview[ 0 ].contentDocument;
		} catch ( err ) {
			return;
		}
		if ( ! doc || doc.sceLibraryBound ) {
			return;
		}
		doc.sceLibraryBound = true;
		doc.addEventListener( 'click', function ( e ) {
			var b = e.target.closest && e.target.closest( '.sce-library-button' );
			if ( ! b ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			open( positionFor( b ) );
		}, true );
	}

	function init() {
		patchTemplate();
		if ( window.elementor && elementor.on ) {
			elementor.on( 'preview:loaded', function () {
				bindPreview();
			} );
		}
		bindPreview();
	}

	if ( ! patchTemplate() ) {
		document.addEventListener( 'DOMContentLoaded', patchTemplate );
	}
	var started = false;
	function start() {
		if ( ! started ) {
			started = true;
			init();
		}
	}
	// Elementor announces itself with a jQuery event in the editor window.
	if ( window.jQuery ) {
		window.jQuery( window ).on( 'elementor:init', start );
	}
	if ( window.elementor && window.elementor.on && window.elementor.config ) {
		start();
	}
	// Exposed for tests and add-ons.
	window.sanctoriaLibraryOpen = open;
}() );
