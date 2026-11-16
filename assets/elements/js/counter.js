/**
 * Sanctoria Elements counter (no dependencies): counts numbers up once they scroll into view.
 * The final number is in the HTML (and in screen reader text), so nothing depends on JavaScript;
 * visitors who prefer reduced motion see the final number straight away.
 */
( function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function formatter( decimals, group ) {
		var lang = document.documentElement.lang || undefined;
		try {
			return new Intl.NumberFormat( lang, { minimumFractionDigits: decimals, maximumFractionDigits: decimals, useGrouping: !! group } );
		} catch ( e ) {
			return { format: function ( n ) {
				return n.toFixed( decimals );
			} };
		}
	}

	function run( el, duration ) {
		var to = parseFloat( el.getAttribute( 'data-to' ) ) || 0;
		var decimals = parseInt( el.getAttribute( 'data-decimals' ), 10 ) || 0;
		var group = '1' === el.getAttribute( 'data-group' );
		var finalText = el.textContent;
		var fmt = formatter( decimals, group );
		var start = null;
		el.classList.add( 'is-counting' );
		function step( now ) {
			if ( null === start ) {
				start = now;
			}
			var p = Math.min( 1, ( now - start ) / duration );
			var eased = 1 - Math.pow( 1 - p, 3 );
			if ( p < 1 ) {
				el.textContent = fmt.format( to * eased );
				window.requestAnimationFrame( step );
			} else {
				el.textContent = finalText;
				el.classList.remove( 'is-counting' );
			}
		}
		el.textContent = fmt.format( 0 );
		window.requestAnimationFrame( step );
	}

	function setup( root ) {
		if ( root.sceCounter ) {
			return;
		}
		root.sceCounter = true;
		if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var duration = Math.max( 300, parseInt( root.getAttribute( 'data-sce-counter' ), 10 ) || 2000 );
		var io = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( entry.isIntersecting ) {
					io.unobserve( entry.target );
					Array.prototype.forEach.call( entry.target.querySelectorAll( '.sce-counter__number' ), function ( n ) {
						run( n, duration );
					} );
				}
			} );
		}, { threshold: 0.3 } );
		io.observe( root );
	}

	function initAll( scope ) {
		var base = scope || document;
		if ( base.matches && base.matches( '[data-sce-counter]' ) ) {
			setup( base );
		}
		Array.prototype.forEach.call( base.querySelectorAll( '[data-sce-counter]' ), setup );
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
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $scope ) {
				if ( $scope && $scope[ 0 ] ) {
					initAll( $scope[ 0 ] );
				}
			} );
		}
	} );
}() );
