/**
 * Header & Footer Builder front end: the search icon panel, and collapsing the
 * primary menu into the off-canvas menu button when a crowded desktop header
 * cannot fit it on one line. No dependencies.
 */
( function () {
	'use strict';

	function setPanel( button, open ) {
		var panel = document.getElementById( button.getAttribute( 'aria-controls' ) );
		if ( ! panel ) {
			return;
		}
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		panel.hidden = ! open;
		if ( open ) {
			var field = panel.querySelector( 'input[type="search"], input' );
			if ( field ) {
				field.focus();
			}
		}
	}

	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest( '.hf-search__toggle' );
		if ( button ) {
			setPanel( button, 'true' !== button.getAttribute( 'aria-expanded' ) );
			return;
		}
		document.querySelectorAll( '.hf-search__toggle[aria-expanded="true"]' ).forEach( function ( b ) {
			if ( ! b.parentNode.contains( e.target ) ) {
				setPanel( b, false );
			}
		} );
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		document.querySelectorAll( '.hf-search__toggle[aria-expanded="true"]' ).forEach( function ( b ) {
			setPanel( b, false );
			b.focus();
		} );
	} );

	document.addEventListener( 'focusout', function ( e ) {
		var wrap = e.target.closest && e.target.closest( '.hf-search--icon' );
		if ( wrap && e.relatedTarget && ! wrap.contains( e.relatedTarget ) ) {
			var b = wrap.querySelector( '.hf-search__toggle' );
			if ( b && 'true' === b.getAttribute( 'aria-expanded' ) ) {
				setPanel( b, false );
			}
		}
	} );

	// Crowded desktop headers: when the primary menu no longer fits on one line,
	// hide it and show the menu button (the off-canvas menu has the same links).
	var header = document.querySelector( '.sanctoria-hf--header' );
	var desktop = window.matchMedia( '(min-width: 901px)' );
	function wrapped( menu ) {
		var items = menu.children;
		if ( items.length < 2 || ! menu.offsetParent ) {
			return false;
		}
		// Items differ in height (submenu toggles), so compare edges: a second
		// line starts below the bottom of the shortest item on the first line.
		var maxTop = -Infinity;
		var minBottom = Infinity;
		for ( var i = 0; i < items.length; i++ ) {
			var r = items[ i ].getBoundingClientRect();
			if ( r.width ) {
				maxTop = Math.max( maxTop, r.top );
				minBottom = Math.min( minBottom, r.bottom );
			}
		}
		return maxTop >= minBottom - 1;
	}
	function menuWraps() {
		var result = false;
		header.querySelectorAll( '.hf-device--desktop .hf-el--menu-primary .menu, .hf-device--all .hf-el--menu-primary .menu' ).forEach( function ( menu ) {
			if ( ! menu.parentNode.closest( '.menu' ) && wrapped( menu ) ) {
				result = true;
			}
		} );
		return result;
	}
	function fit() {
		if ( ! header ) {
			return;
		}
		header.classList.remove( 'hf-menu-collapsed', 'hf-compact' );
		if ( ! desktop.matches || ! menuWraps() ) {
			return;
		}
		// Step 1: tighter spacing. Step 2: move the menu behind the menu button.
		header.classList.add( 'hf-compact' );
		var focusInMenu = document.activeElement && document.activeElement.closest && document.activeElement.closest( '.hf-el--menu-primary' );
		if ( menuWraps() && ! focusInMenu && header.querySelector( '.hf-device--desktop :is(.hf-el--auto-toggle, .hf-offcanvas-trigger), .hf-device--all :is(.hf-el--auto-toggle, .hf-offcanvas-trigger)' ) ) {
			header.classList.add( 'hf-menu-collapsed' );
		}
	}
	if ( header ) {
		var queued = false;
		var queue = function () {
			if ( ! queued ) {
				queued = true;
				window.requestAnimationFrame( function () {
					queued = false;
					fit();
				} );
			}
		};
		window.addEventListener( 'resize', queue );
		window.addEventListener( 'load', queue );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( queue );
		}
		fit();
	}
} )();
