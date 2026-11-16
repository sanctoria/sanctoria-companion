/**
 * Sanctoria Before / After (no dependencies). The native range input does the dragging and the
 * keyboard handling; this only mirrors its value into the --sce-pos custom property.
 */
( function () {
	'use strict';

	function setup( el ) {
		var range = el.querySelector( '.sce-ba__range' );
		if ( ! range || el.sceBa ) {
			return;
		}
		el.sceBa = true;
		var label = range.getAttribute( 'data-label' ) || '';
		var fmt = window.Intl && window.Intl.NumberFormat ? new window.Intl.NumberFormat( document.documentElement.lang || undefined ) : null;
		function update() {
			var v = Math.max( 0, Math.min( 100, parseFloat( range.value ) || 0 ) );
			el.style.setProperty( '--sce-pos', v + '%' );
			range.setAttribute( 'aria-valuetext', ( fmt ? fmt.format( v ) : v ) + '% ' + label );
		}
		range.addEventListener( 'input', update );
		range.addEventListener( 'change', update );
		update();
	}

	function initAll( scope ) {
		var base = scope || document;
		if ( base.matches && base.matches( '[data-sce-ba]' ) ) {
			setup( base );
		}
		Array.prototype.forEach.call( base.querySelectorAll( '[data-sce-ba]' ), setup );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	} else {
		initAll();
	}
	window.addEventListener( 'elementor/frontend/init', function () {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/sce-before-after.default', function ( $scope ) {
				if ( $scope && $scope[ 0 ] ) {
					initAll( $scope[ 0 ] );
				}
			} );
		}
	} );
}() );
