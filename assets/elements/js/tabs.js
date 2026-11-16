/**
 * Sanctoria Tabs (no dependencies). WAI-ARIA tabs with automatic activation:
 * arrow keys (mirrored in right-to-left pages), Home and End; #link opens a tab.
 */
( function () {
	'use strict';

	function Tabs( root ) {
		this.root = root;
		this.tabs = Array.prototype.slice.call( root.querySelectorAll( ':scope > .sce-tabs__list > [role="tab"]' ) );
		this.panels = this.tabs.map( function ( t ) {
			return document.getElementById( t.getAttribute( 'aria-controls' ) );
		} );
		this.vertical = 'vertical' === root.querySelector( ':scope > .sce-tabs__list' ).getAttribute( 'aria-orientation' );
		var self = this;
		this.tabs.forEach( function ( tab, i ) {
			tab.addEventListener( 'click', function () {
				self.select( i, false );
			} );
			tab.addEventListener( 'keydown', function ( e ) {
				self.key( e, i );
			} );
		} );
		this.fromHash();
		window.addEventListener( 'hashchange', function () {
			self.fromHash( true );
		} );
	}
	Tabs.prototype.select = function ( index, focus ) {
		this.tabs.forEach( function ( tab, i ) {
			var on = i === index;
			tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			tab.tabIndex = on ? 0 : -1;
			if ( this.panels[ i ] ) {
				this.panels[ i ].hidden = ! on;
			}
		}, this );
		if ( focus ) {
			this.tabs[ index ].focus();
		}
		this.root.dispatchEvent( new window.CustomEvent( 'sce:tab-change', { bubbles: true, detail: { index: index } } ) );
	};
	Tabs.prototype.key = function ( e, i ) {
		var n = this.tabs.length;
		var rtl = 'rtl' === window.getComputedStyle( this.root ).direction;
		var next = null;
		var fwd = this.vertical ? 'ArrowDown' : ( rtl ? 'ArrowLeft' : 'ArrowRight' );
		var back = this.vertical ? 'ArrowUp' : ( rtl ? 'ArrowRight' : 'ArrowLeft' );
		if ( e.key === fwd ) {
			next = ( i + 1 ) % n;
		} else if ( e.key === back ) {
			next = ( i - 1 + n ) % n;
		} else if ( 'Home' === e.key ) {
			next = 0;
		} else if ( 'End' === e.key ) {
			next = n - 1;
		}
		if ( null !== next ) {
			e.preventDefault();
			this.select( next, true );
		}
	};
	Tabs.prototype.fromHash = function ( scroll ) {
		var hash = decodeURIComponent( ( window.location.hash || '' ).slice( 1 ) );
		if ( ! hash ) {
			return;
		}
		for ( var i = 0; i < this.panels.length; i++ ) {
			var p = this.panels[ i ];
			if ( p && ( p.id === hash || p.getAttribute( 'data-anchor' ) === hash || this.tabs[ i ].id === hash ) ) {
				this.select( i, false );
				if ( scroll ) {
					this.tabs[ i ].scrollIntoView( { block: 'nearest' } );
				}
				return;
			}
		}
	};

	function initAll( scope ) {
		Array.prototype.forEach.call( ( scope || document ).querySelectorAll( '[data-sce-tabs]' ), function ( el ) {
			if ( ! el.sceTabs ) {
				el.sceTabs = new Tabs( el );
			}
		} );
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
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/sce-tabs.default', function ( $scope ) {
				if ( $scope && $scope[ 0 ] ) {
					initAll( $scope[ 0 ] );
				}
			} );
		}
	} );
}() );
