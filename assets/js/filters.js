/**
 * Sanctoria shop filters: update the product grid in place (no reload, no jQuery).
 *
 * Without JavaScript the filter form submits normally. With it, changes fetch the
 * filtered archive page, swap #sanctoria-shop-results and keep the URL in sync.
 * Sorting and pagination inside the results are handled the same way.
 *
 * Event for add-ons (on document): sanctoria:filters-updated detail { url, form, results }.
 */
( function () {
	'use strict';

	var form = document.querySelector( '[data-sc-filters]' );
	var results = document.getElementById( 'sanctoria-shop-results' );
	if ( ! form || ! results || ! window.fetch || ! window.DOMParser || ! window.history.pushState ) {
		return;
	}
	var t = window.sanctoriaFilters || {};
	var status = document.querySelector( '[data-sc-filter-status]' );
	var base = form.getAttribute( 'action' );
	var timer = 0;
	var controller = null;
	form.classList.add( 'sc-filters--live' );
	var applyBtn = form.querySelector( '.sc-filters__apply' );
	if ( applyBtn ) {
		applyBtn.hidden = true; // Changes apply as you go.
	}

	function announce( msg ) {
		if ( ! status ) {
			return;
		}
		status.textContent = '';
		window.setTimeout( function () {
			status.textContent = msg;
		}, 60 );
	}

	// URL for the current form state: multiple checkbox values become one comma list.
	function formUrl() {
		var data = new window.FormData( form );
		var groups = {};
		data.forEach( function ( value, key ) {
			if ( '' === String( value ).trim() ) {
				return;
			}
			var k = key.replace( /\[\]$/, '' );
			( groups[ k ] = groups[ k ] || [] ).push( String( value ) );
		} );
		var url = new window.URL( base, window.location.href );
		Object.keys( groups ).forEach( function ( k ) {
			url.searchParams.set( k, groups[ k ].join( ',' ) );
		} );
		return url.toString();
	}

	// Set the form fields from a URL (back/forward).
	function syncForm( href ) {
		var params = new window.URL( href, window.location.href ).searchParams;
		form.querySelectorAll( 'input, select' ).forEach( function ( f ) {
			var key = f.name.replace( /\[\]$/, '' );
			if ( ! key ) {
				return;
			}
			var vals = ( params.get( key ) || '' ).split( ',' ).filter( Boolean );
			if ( 'checkbox' === f.type || 'radio' === f.type ) {
				f.checked = f.value ? vals.indexOf( f.value ) > -1 : ! vals.length;
			} else if ( 'hidden' !== f.type ) {
				f.value = vals[ 0 ] || '';
			} else if ( params.has( key ) ) {
				f.value = params.get( key );
			}
		} );
		refreshBadges();
	}

	function refreshBadges() {
		var any = false;
		form.querySelectorAll( 'details.sc-filter' ).forEach( function ( d ) {
			var n = 0;
			d.querySelectorAll( 'input' ).forEach( function ( f ) {
				if ( ( ( 'checkbox' === f.type || 'radio' === f.type ) && f.checked && f.value ) || ( 'number' === f.type && '' !== f.value ) ) {
					n++;
				}
			} );
			if ( d.getAttribute( 'data-filter' ) === 'price' && n ) {
				n = 1;
			}
			var badge = d.querySelector( '.sc-filter__badge' );
			if ( badge ) {
				badge.textContent = n ? String( n ) : '';
				badge.hidden = ! n;
			}
			any = any || n > 0;
		} );
		form.querySelectorAll( '.sc-filter--plain input' ).forEach( function ( f ) {
			any = any || ( f.checked && f.value );
		} );
		var clear = form.querySelector( '.sc-filters__clear' );
		if ( clear ) {
			clear.hidden = ! any;
		}
		form.dispatchEvent( new window.CustomEvent( 'sanctoria:filters-state', { bubbles: true } ) );
	}

	function load( url, push, focusResults ) {
		if ( controller ) {
			controller.abort();
		}
		controller = window.AbortController ? new window.AbortController() : null;
		results.setAttribute( 'aria-busy', 'true' );
		results.classList.add( 'is-loading' );
		window.fetch( url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' }, signal: controller ? controller.signal : undefined } )
			.then( function ( r ) {
				return r.text().then( function ( html ) {
					return { ok: r.ok || 404 === r.status, html: html };
				} );
			} )
			.then( function ( res ) {
				var doc = new window.DOMParser().parseFromString( res.html, 'text/html' );
				var fresh = doc.getElementById( 'sanctoria-shop-results' );
				if ( ! res.ok || ! fresh ) {
					throw new Error( 'bad response' );
				}
				results.innerHTML = fresh.innerHTML;
				results.removeAttribute( 'aria-busy' );
				results.classList.remove( 'is-loading' );
				if ( doc.title ) {
					document.title = doc.title;
				}
				if ( push ) {
					window.history.pushState( { sanctoriaFilters: true }, '', url );
				}
				var count = results.querySelector( '.woocommerce-result-count' );
				var none = results.querySelector( '.woocommerce-info, .woocommerce-no-products-found' );
				announce( count ? count.textContent.trim() : ( none ? none.textContent.trim() : t.none ) );
				if ( focusResults ) {
					results.focus( { preventScroll: true } );
					results.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'start' } );
				}
				document.dispatchEvent( new window.CustomEvent( 'sanctoria:filters-updated', { detail: { url: url, form: form, results: results } } ) );
			} )
			.catch( function ( e ) {
				if ( e && 'AbortError' === e.name ) {
					return;
				}
				results.removeAttribute( 'aria-busy' );
				results.classList.remove( 'is-loading' );
				announce( t.error );
				window.location.href = url; // Fall back to a normal page load.
			} );
	}

	function apply( delay ) {
		window.clearTimeout( timer );
		refreshBadges();
		timer = window.setTimeout( function () {
			load( formUrl(), true, false );
		}, delay || 0 );
	}

	form.addEventListener( 'change', function ( e ) {
		apply( 'number' === e.target.type ? 450 : 0 );
	} );
	form.addEventListener( 'input', function ( e ) {
		if ( 'number' === e.target.type ) {
			apply( 700 );
		}
	} );
	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		apply( 0 );
	} );
	form.addEventListener( 'click', function ( e ) {
		var clear = e.target.closest( '.sc-filters__clear' );
		if ( ! clear ) {
			return;
		}
		e.preventDefault();
		form.querySelectorAll( 'input' ).forEach( function ( f ) {
			if ( 'checkbox' === f.type || 'radio' === f.type ) {
				f.checked = 'radio' === f.type && '' === f.value;
			} else if ( 'hidden' !== f.type ) {
				f.value = '';
			}
		} );
		apply( 0 );
		form.querySelector( '.sc-filter__summary, input' ).focus();
	} );

	// Drop-down panels: one open at a time; Esc or a click outside closes them.
	form.addEventListener( 'toggle', function ( e ) {
		if ( e.target.matches && e.target.matches( 'details.sc-filter' ) && e.target.open ) {
			form.querySelectorAll( 'details.sc-filter[open]' ).forEach( function ( d ) {
				if ( d !== e.target ) {
					d.open = false;
				}
			} );
		}
	}, true );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		var open = form.querySelector( 'details.sc-filter[open]' );
		if ( open ) {
			open.open = false;
			open.querySelector( 'summary' ).focus();
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		if ( ! e.target.closest( 'details.sc-filter' ) ) {
			form.querySelectorAll( 'details.sc-filter[open]' ).forEach( function ( d ) {
				d.open = false;
			} );
		}
	} );

	// Sorting: capture phase so WooCommerce's own handler does not reload the page.
	document.addEventListener( 'change', function ( e ) {
		var sel = e.target.closest && e.target.closest( '#sanctoria-shop-results .woocommerce-ordering select' );
		if ( ! sel ) {
			return;
		}
		e.stopPropagation();
		var hidden = form.querySelector( 'input[type="hidden"][name="orderby"]' );
		if ( ! hidden ) {
			hidden = document.createElement( 'input' );
			hidden.type = 'hidden';
			hidden.name = 'orderby';
			form.appendChild( hidden );
		}
		hidden.value = sel.value;
		apply( 0 );
	}, true );
	document.addEventListener( 'submit', function ( e ) {
		if ( e.target.closest && e.target.closest( '#sanctoria-shop-results .woocommerce-ordering' ) ) {
			e.preventDefault();
		}
	}, true );

	// Pagination.
	results.addEventListener( 'click', function ( e ) {
		var a = e.target.closest( '.woocommerce-pagination a' );
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || 0 !== e.button ) {
			return;
		}
		e.preventDefault();
		load( a.href, true, true );
	} );

	window.addEventListener( 'popstate', function () {
		syncForm( window.location.href );
		load( window.location.href, false, false );
	} );
	window.history.replaceState( { sanctoriaFilters: true }, '', window.location.href );

	window.sanctoriaFiltersApi = { apply: apply, refreshBadges: refreshBadges, form: form };
} )();
