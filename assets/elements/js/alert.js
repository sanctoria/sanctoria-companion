/* Sanctoria Elements: dismissible Alert. No jQuery. */
( function () {
	'use strict';

	function store( key, value ) {
		try {
			if ( undefined === value ) {
				return window.localStorage.getItem( key );
			}
			window.localStorage.setItem( key, value );
		} catch ( e ) {
			return null;
		}
		return null;
	}

	function init( alert ) {
		if ( alert.sceReady ) {
			return;
		}
		alert.sceReady = true;
		var key = alert.getAttribute( 'data-sce-alert' );
		var remember = key && '1' !== key;
		var editing = document.body.classList.contains( 'elementor-editor-active' );
		var wrap = alert.closest( '.elementor-widget' ) || alert;
		if ( remember && ! editing && '1' === store( key ) ) {
			wrap.hidden = true;
			return;
		}
		var btn = alert.querySelector( '.sce-alert__close' );
		if ( ! btn ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			// Move focus somewhere sensible before the alert disappears.
			var next = wrap.nextElementSibling;
			var target = next && next.querySelector( 'a[href], button, input, select, textarea, [tabindex]:not([tabindex="-1"])' );
			alert.classList.add( 'is-closing' );
			var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			window.setTimeout( function () {
				if ( editing ) {
					alert.classList.remove( 'is-closing' );
					return;
				}
				wrap.hidden = true;
				if ( target ) {
					target.focus();
				} else {
					var main = document.querySelector( 'main, #content, [role="main"]' );
					if ( main ) {
						main.setAttribute( 'tabindex', '-1' );
						main.focus( { preventScroll: true } );
					}
				}
			}, reduce ? 0 : 200 );
			if ( remember && ! editing ) {
				store( key, '1' );
			}
		} );
	}

	function initAll( root ) {
		[].forEach.call( ( root || document ).querySelectorAll( '[data-sce-alert]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	} else {
		initAll();
	}
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && elementorFrontend.hooks ) {
			elementorFrontend.hooks.addAction( 'frontend/element_ready/sce-alert.default', function ( $el ) {
				initAll( $el[ 0 ] );
			} );
		}
	} );
}() );
