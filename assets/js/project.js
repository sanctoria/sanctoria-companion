/**
 * Sanctoria single project gallery: opens the images in the shared lightbox (lightbox.js)
 * and drives the optional slider (scroll-snap track with previous/next buttons, RTL-aware,
 * arrow keys on the focused track, status announced politely). No dependencies.
 */
( function () {
	'use strict';

	function fmt( str, a, b ) {
		return String( str ).replace( '%1$d', a ).replace( '%2$d', b );
	}

	function setup( root ) {
		if ( root.scProject ) {
			return;
		}
		root.scProject = true;
		var links = Array.prototype.slice.call( root.querySelectorAll( '.sc-project-gallery__link' ) );
		var box = null;
		var config = {};
		try {
			config = JSON.parse( root.getAttribute( 'data-sc-lightbox' ) || '{}' );
		} catch ( e ) {
			config = {};
		}
		var items = links.map( function ( a ) {
			var img = a.querySelector( 'img' );
			return { src: a.getAttribute( 'href' ), alt: img ? img.getAttribute( 'alt' ) : '', caption: a.getAttribute( 'data-caption' ) || '' };
		} );
		root.addEventListener( 'click', function ( e ) {
			var a = e.target.closest && e.target.closest( '.sc-project-gallery__link' );
			if ( ! a || 'function' !== typeof window.sanctoriaLightbox ) {
				return;
			}
			if ( ! box ) {
				config.onShow = function ( i ) {
					if ( slider ) {
						slider.go( i, true );
					}
				};
				box = window.sanctoriaLightbox( config );
			}
			if ( box.open( items, parseInt( a.getAttribute( 'data-index' ), 10 ) || 0, a, root.getAttribute( 'data-title' ) || '' ) ) {
				e.preventDefault();
			}
		} );
		var slider = root.classList.contains( 'sc-project-gallery--slider' ) ? setupSlider( root ) : null;
	}

	function setupSlider( root ) {
		var track = root.querySelector( '.sc-project-gallery__list' );
		var slides = Array.prototype.slice.call( track.children );
		var prev = root.querySelector( '.sc-project-gallery__prev' );
		var next = root.querySelector( '.sc-project-gallery__next' );
		var status = root.querySelector( '.sc-project-gallery__status' );
		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var current = 0;
		prev.hidden = false;
		next.hidden = false;
		root.classList.add( 'is-ready' );
		slides.forEach( function ( li, i ) {
			li.setAttribute( 'role', 'group' );
			li.setAttribute( 'aria-roledescription', 'slide' );
			li.setAttribute( 'aria-label', fmt( status.getAttribute( 'data-template' ) || '%1$d / %2$d', i + 1, slides.length ) );
		} );
		function update( announce ) {
			prev.disabled = current <= 0;
			next.disabled = current >= slides.length - 1;
			if ( announce ) {
				status.textContent = fmt( status.getAttribute( 'data-template' ) || '%1$d / %2$d', current + 1, slides.length );
			}
		}
		function go( i, quiet ) {
			current = Math.max( 0, Math.min( slides.length - 1, i ) );
			var li = slides[ current ];
			var rtl = 'rtl' === getComputedStyle( track ).direction;
			var r = li.getBoundingClientRect();
			var t = track.getBoundingClientRect();
			var left = track.scrollLeft + ( rtl ? r.right - t.right : r.left - t.left );
			track.scrollTo( { left: left, behavior: reduce || quiet ? 'auto' : 'smooth' } );
			update( ! quiet );
		}
		prev.addEventListener( 'click', function () {
			go( current - 1 );
		} );
		next.addEventListener( 'click', function () {
			go( current + 1 );
		} );
		track.addEventListener( 'keydown', function ( e ) {
			if ( e.target !== track ) {
				return;
			}
			var rtl = 'rtl' === getComputedStyle( track ).direction;
			if ( e.key === ( rtl ? 'ArrowRight' : 'ArrowLeft' ) ) {
				e.preventDefault();
				go( current - 1 );
			} else if ( e.key === ( rtl ? 'ArrowLeft' : 'ArrowRight' ) ) {
				e.preventDefault();
				go( current + 1 );
			}
		} );
		// Keep the current slide in step with swipes and scrolling.
		var timer = null;
		track.addEventListener( 'scroll', function () {
			clearTimeout( timer );
			timer = setTimeout( function () {
				var mid = track.getBoundingClientRect().left + track.clientWidth / 2;
				var best = 0;
				var dist = Infinity;
				slides.forEach( function ( li, i ) {
					var r = li.getBoundingClientRect();
					var d = Math.abs( r.left + r.width / 2 - mid );
					if ( d < dist ) {
						dist = d;
						best = i;
					}
				} );
				if ( best !== current ) {
					current = best;
					update( true );
				}
			}, 120 );
		}, { passive: true } );
		update( false );
		return { go: go };
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-sc-project-gallery]' ), setup );
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
