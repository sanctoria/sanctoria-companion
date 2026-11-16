/**
 * Sanctoria Animated Headline (no dependencies). Rotates words a limited number of times,
 * pauses while hovered or while the tab is hidden, and stays static for reduced motion.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia ? window.matchMedia( '(prefers-reduced-motion: reduce)' ) : null;

	function setup( el ) {
		if ( el.sceHeadline ) {
			return;
		}
		var words = el.querySelectorAll( '.sce-headline__word' );
		var delay = Math.max( 1000, parseInt( el.getAttribute( 'data-delay' ), 10 ) || 2500 );
		var loops = Math.max( 1, parseInt( el.getAttribute( 'data-loops' ), 10 ) || 3 );
		var index = 0;
		var steps = 0;
		var total = words.length * loops;
		var paused = false;
		var timer = null;
		el.sceHeadline = true;

		if ( words.length < 2 ) {
			el.classList.add( 'is-done' );
			return;
		}

		function finish() {
			el.classList.add( 'is-done' );
			window.clearTimeout( timer );
			timer = null;
		}

		function step() {
			timer = null;
			if ( paused || document.hidden ) {
				schedule();
				return;
			}
			if ( reduce && reduce.matches ) {
				finish();
				return;
			}
			var current = words[ index ];
			index = ( index + 1 ) % words.length;
			steps++;
			current.classList.remove( 'is-active' );
			current.classList.add( 'is-leaving' );
			words[ index ].classList.add( 'is-active' );
			window.setTimeout( function () {
				current.classList.remove( 'is-leaving' );
			}, 700 );
			// Stop on the first word once every loop has run.
			if ( steps >= total && 0 === index ) {
				finish();
				return;
			}
			schedule();
		}

		function schedule() {
			if ( ! timer && ! el.classList.contains( 'is-done' ) ) {
				timer = window.setTimeout( step, delay );
			}
		}

		el.addEventListener( 'mouseenter', function () {
			paused = true;
		} );
		el.addEventListener( 'mouseleave', function () {
			paused = false;
		} );
		if ( reduce && reduce.matches ) {
			finish();
			return;
		}
		schedule();
	}

	function initAll( scope ) {
		var base = scope || document;
		if ( base.matches && base.matches( '[data-sce-headline]' ) ) {
			setup( base );
		}
		Array.prototype.forEach.call( base.querySelectorAll( '[data-sce-headline]' ), setup );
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
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/sce-animated-headline.default', function ( $scope ) {
				if ( $scope && $scope[ 0 ] ) {
					initAll( $scope[ 0 ] );
				}
			} );
		}
	} );
}() );
