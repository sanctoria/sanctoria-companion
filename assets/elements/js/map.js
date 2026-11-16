/* Sanctoria Elements: Map. Loads the OpenStreetMap frame only when asked. No jQuery. */
( function () {
	'use strict';

	function init( map ) {
		if ( map.sceReady ) {
			return;
		}
		map.sceReady = true;
		var btn = map.querySelector( '.sce-map__load' );
		if ( ! btn ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			var canvas = map.querySelector( '.sce-map__canvas' );
			var frame = document.createElement( 'iframe' );
			frame.className = 'sce-map__frame';
			frame.title = map.getAttribute( 'data-title' ) || '';
			frame.src = map.getAttribute( 'data-sce-map' );
			frame.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
			frame.setAttribute( 'sandbox', 'allow-scripts allow-same-origin allow-popups' );
			frame.setAttribute( 'tabindex', '0' );
			canvas.innerHTML = '';
			canvas.appendChild( frame );
			frame.focus();
		} );
	}

	function initAll( root ) {
		[].forEach.call( ( root || document ).querySelectorAll( '[data-sce-map]' ), init );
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
			elementorFrontend.hooks.addAction( 'frontend/element_ready/sce-map.default', function ( $el ) {
				initAll( $el[ 0 ] );
			} );
		}
	} );
}() );
