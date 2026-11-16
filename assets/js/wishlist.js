/**
 * Sanctoria wishlist: heart buttons and the wishlist page. Guests: stored in this browser
 * (localStorage). Customers: saved to the account (REST) and merged with anything saved
 * before signing in. No jQuery.
 *
 * Events (document):
 * - sanctoria:wishlist-change detail { ids }
 * - sanctoria:wishlist-render detail { container, products, shared }
 */
( function () {
	'use strict';

	var cfg = window.sanctoriaWishlist;
	if ( ! cfg ) {
		return;
	}
	var t = cfg.i18n || {};
	var KEY = 'sanctoria_wishlist';
	var ids = [];
	var saveTimer = 0;
	var storeNonce = cfg.nonce;

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s ).replace( /%(\d+\$)?[sd]/g, function ( m, n ) {
			return String( n ? args[ parseInt( n, 10 ) - 1 ] : args[ i++ ] );
		} );
	}
	function el( tag, attrs, text ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			n.setAttribute( k, attrs[ k ] );
		} );
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}
	function decode( s ) {
		var d = document.createElement( 'textarea' );
		d.innerHTML = s || '';
		return d.value;
	}
	function clean( list ) {
		var seen = {};
		return ( list || [] ).map( function ( v ) {
			return parseInt( v, 10 );
		} ).filter( function ( v ) {
			if ( ! v || v < 0 || seen[ v ] ) {
				return false;
			}
			seen[ v ] = true;
			return true;
		} ).slice( 0, cfg.max || 100 );
	}
	function readLocal() {
		try {
			return clean( JSON.parse( window.localStorage.getItem( KEY ) || '[]' ) );
		} catch ( e ) {
			return [];
		}
	}
	function writeLocal( list ) {
		try {
			if ( list.length ) {
				window.localStorage.setItem( KEY, JSON.stringify( list ) );
			} else {
				window.localStorage.removeItem( KEY );
			}
		} catch ( e ) {}
	}
	var pending = false;
	function postRemote() {
		pending = false;
		window.clearTimeout( saveTimer );
		return window.fetch( cfg.rest, {
			method: 'POST',
			credentials: 'same-origin',
			keepalive: true, // Finish the save even if the visitor leaves the page.
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.restNonce },
			body: JSON.stringify( { ids: ids } ),
		} ).then( function ( r ) {
			if ( ! r.ok ) {
				throw new Error( t.error );
			}
			return r;
		} );
	}
	function saveRemote() {
		pending = true;
		window.clearTimeout( saveTimer );
		saveTimer = window.setTimeout( function () {
			postRemote().catch( function () {} );
		}, 250 );
	}
	window.addEventListener( 'pagehide', function () {
		if ( pending ) {
			postRemote().catch( function () {} );
		}
	} );

	// Polite announcements.
	var status = null;
	function announce( msg ) {
		var region = document.querySelector( '.sc-wishlist__status' );
		if ( ! region ) {
			if ( ! status ) {
				status = el( 'p', { class: 'screen-reader-text', role: 'status', 'aria-live': 'polite' } );
				document.body.appendChild( status );
			}
			region = status;
		}
		region.textContent = '';
		window.setTimeout( function () {
			region.textContent = msg;
		}, 60 );
	}

	function has( id ) {
		return ids.indexOf( parseInt( id, 10 ) ) > -1;
	}
	function set( list, silent ) {
		ids = clean( list );
		if ( cfg.loggedIn ) {
			saveRemote();
		} else {
			writeLocal( ids );
		}
		syncButtons();
		if ( ! silent ) {
			document.dispatchEvent( new window.CustomEvent( 'sanctoria:wishlist-change', { detail: { ids: ids.slice() } } ) );
		}
	}
	function toggle( id, name ) {
		id = parseInt( id, 10 );
		if ( has( id ) ) {
			set( ids.filter( function ( v ) {
				return v !== id;
			} ) );
			announce( fmt( t.removed, name ) );
			return false;
		}
		if ( ids.length >= ( cfg.max || 100 ) ) {
			announce( t.full );
			return false;
		}
		set( [ id ].concat( ids ) );
		announce( fmt( t.added, name ) );
		return true;
	}

	function syncButtons() {
		document.querySelectorAll( '.sc-wl-button[data-product-id]' ).forEach( function ( b ) {
			var on = has( b.getAttribute( 'data-product-id' ) );
			var name = b.getAttribute( 'data-product-name' ) || '';
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			b.classList.toggle( 'is-active', on );
			var sr = b.querySelector( '.screen-reader-text' );
			if ( sr ) {
				sr.textContent = fmt( t.add, name );
			}
			var txt = b.querySelector( '.sc-wl-button__text' );
			if ( txt ) {
				txt.textContent = on ? t.inList : t.addShort;
			}
			var view = b.parentNode && b.parentNode.querySelector( '.sc-wl-view' );
			if ( view ) {
				view.hidden = ! on;
			}
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.sc-wl-button[data-product-id]' );
		if ( ! b ) {
			return;
		}
		e.preventDefault();
		toggle( b.getAttribute( 'data-product-id' ), b.getAttribute( 'data-product-name' ) || '' );
		renderPages();
	} );

	// Another tab changed the list.
	window.addEventListener( 'storage', function ( e ) {
		if ( KEY === e.key && ! cfg.loggedIn ) {
			ids = readLocal();
			syncButtons();
			renderPages();
		}
	} );

	// Store API (wishlist page) ------------------------------------------------------------
	function store( path, method, body ) {
		var opts = { method: method || 'GET', credentials: 'same-origin', headers: { Nonce: storeNonce } };
		if ( body ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		return window.fetch( cfg.store + path, opts ).then( function ( r ) {
			var n = r.headers.get( 'Nonce' );
			if ( n ) {
				storeNonce = n;
			}
			return r.json().then( function ( data ) {
				if ( ! r.ok ) {
					throw new Error( data && data.message ? decode( data.message ) : t.error );
				}
				return data;
			} );
		} );
	}
	var productCache = {};
	function loadProducts( list ) {
		var missing = list.filter( function ( id ) {
			return ! productCache[ id ];
		} );
		var req = missing.length ? store( 'products?per_page=100&include=' + missing.join( ',' ) ) : Promise.resolve( [] );
		return req.then( function ( found ) {
			found.forEach( function ( p ) {
				productCache[ p.id ] = p;
			} );
			missing.forEach( function ( id ) {
				if ( ! productCache[ id ] ) {
					productCache[ id ] = false; // Deleted or hidden.
				}
			} );
			return list.map( function ( id ) {
				return productCache[ id ];
			} ).filter( Boolean );
		} );
	}

	function addToCart( p, btn ) {
		btn.disabled = true;
		btn.setAttribute( 'aria-busy', 'true' );
		var shop = window.sanctoriaShopApi;
		var req = shop && shop.addItem ? shop.addItem( p.id, 1 ) : store( 'cart/add-item', 'POST', { id: p.id, quantity: 1 } );
		req.then( function ( cart ) {
			btn.disabled = false;
			btn.removeAttribute( 'aria-busy' );
			if ( shop && shop.cartAdded ) {
				shop.cartAdded( cart, decode( p.name ), btn );
			} else {
				announce( fmt( t.cartAdded, decode( p.name ) ) );
				document.querySelectorAll( '.header-cart__count' ).forEach( function ( n ) {
					n.textContent = String( cart.items_count || 0 );
				} );
			}
		} ).catch( function ( err ) {
			btn.disabled = false;
			btn.removeAttribute( 'aria-busy' );
			announce( err.message || t.error );
		} );
	}

	function renderItem( p, shared, list ) {
		var li = el( 'li', { class: 'sc-wl-item', 'data-product-id': String( p.id ) } );
		var media = el( 'a', { class: 'sc-wl-item__media', href: p.permalink, tabindex: '-1', 'aria-hidden': 'true' } );
		var img = p.images && p.images[ 0 ];
		if ( img ) {
			media.appendChild( el( 'img', { src: img.thumbnail || img.src, alt: '', width: '96', height: '96', loading: 'lazy' } ) );
		}
		li.appendChild( media );
		var info = el( 'div', { class: 'sc-wl-item__info' } );
		var title = el( 'h3', { class: 'sc-wl-item__name' } );
		title.appendChild( el( 'a', { href: p.permalink }, decode( p.name ) ) );
		info.appendChild( title );
		var price = el( 'div', { class: 'sc-wl-item__price' } );
		price.innerHTML = p.price_html || '';
		info.appendChild( price );
		info.appendChild( el( 'p', { class: 'sc-wl-item__stock' + ( p.is_in_stock ? '' : ' is-out' ) }, p.is_in_stock ? t.inStock : t.outStock ) );
		li.appendChild( info );
		var actions = el( 'div', { class: 'sc-wl-item__actions' } );
		if ( p.is_in_stock && p.is_purchasable && 'simple' === p.type ) {
			var add = el( 'button', { type: 'button', class: 'button sc-wl-item__add' }, t.addToCart );
			add.appendChild( el( 'span', { class: 'screen-reader-text' }, ': ' + decode( p.name ) ) );
			add.addEventListener( 'click', function () {
				addToCart( p, add );
			} );
			actions.appendChild( add );
		} else if ( p.is_in_stock ) {
			var opt = el( 'a', { class: 'button sc-wl-item__add', href: p.permalink }, t.options );
			opt.appendChild( el( 'span', { class: 'screen-reader-text' }, ': ' + decode( p.name ) ) );
			actions.appendChild( opt );
		}
		if ( ! shared ) {
			var rm = el( 'button', { type: 'button', class: 'sc-wl-item__remove', 'aria-label': fmt( t.remove, decode( p.name ) ) } );
			rm.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.4 5 5 6.4 10.6 12 5 17.6 6.4 19l5.6-5.6 5.6 5.6 1.4-1.4-5.6-5.6L19 6.4 17.6 5 12 10.6z"/></svg>';
			rm.addEventListener( 'click', function () {
				var next = li.nextElementSibling || li.previousElementSibling;
				set( ids.filter( function ( v ) {
					return v !== p.id;
				} ) );
				li.remove();
				announce( fmt( t.removed, decode( p.name ) ) );
				updateCount( list.closest( '[data-sc-wishlist]' ) );
				if ( next ) {
					next.querySelector( '.sc-wl-item__remove' ).focus();
				} else {
					renderPages( true );
				}
			} );
			actions.appendChild( rm );
		}
		li.appendChild( actions );
		return li;
	}

	function updateCount( box ) {
		var n = box.querySelectorAll( '.sc-wl-item' ).length;
		var c = box.querySelector( '.sc-wishlist__count' );
		if ( c ) {
			c.textContent = fmt( 1 === n ? t.countOne : t.countMany, n );
		}
	}

	function renderEmpty( body, focus ) {
		body.textContent = '';
		var wrap = el( 'div', { class: 'sc-wishlist__empty' } );
		wrap.appendChild( el( 'p', {}, t.empty ) );
		var a = el( 'a', { class: 'button', href: cfg.shop }, t.browse );
		wrap.appendChild( a );
		body.appendChild( wrap );
		if ( focus ) {
			a.focus();
		}
	}

	function renderPage( box, focusEmpty ) {
		var sharedAttr = box.getAttribute( 'data-shared' );
		var shared = !! sharedAttr;
		var list = shared ? clean( sharedAttr.split( ',' ) ) : ids.slice();
		var body = box.querySelector( '.sc-wishlist__body' );
		if ( ! list.length ) {
			box.setAttribute( 'aria-busy', 'false' );
			renderEmpty( body, focusEmpty );
			document.dispatchEvent( new window.CustomEvent( 'sanctoria:wishlist-render', { detail: { container: box, products: [], shared: shared } } ) );
			return;
		}
		box.setAttribute( 'aria-busy', 'true' );
		loadProducts( list ).then( function ( products ) {
			if ( ! shared && products.length !== list.length ) {
				set( products.map( function ( p ) {
					return p.id;
				} ), true ); // Drop products that no longer exist.
			}
			body.textContent = '';
			var head = el( 'div', { class: 'sc-wishlist__head' } );
			if ( shared ) {
				head.appendChild( el( 'h2', { class: 'sc-wishlist__title' }, t.shared ) );
			}
			head.appendChild( el( 'p', { class: 'sc-wishlist__count' } ) );
			var tools = el( 'div', { class: 'sc-wishlist__tools' } );
			if ( shared ) {
				var save = el( 'button', { type: 'button', class: 'button sc-wishlist__save' }, t.saveAll );
				save.addEventListener( 'click', function () {
					set( ids.concat( list ) );
					announce( t.savedAll );
				} );
				tools.appendChild( save );
			}
			head.appendChild( tools );
			body.appendChild( head );
			if ( ! products.length ) {
				renderEmpty( body, focusEmpty );
			} else {
				var ul = el( 'ul', { class: 'sc-wl-list' } );
				products.forEach( function ( p ) {
					ul.appendChild( renderItem( p, shared, ul ) );
				} );
				body.appendChild( ul );
				updateCount( box );
			}
			box.setAttribute( 'aria-busy', 'false' );
			document.dispatchEvent( new window.CustomEvent( 'sanctoria:wishlist-render', { detail: { container: box, products: products, shared: shared } } ) );
		} ).catch( function () {
			box.setAttribute( 'aria-busy', 'false' );
			body.textContent = t.error;
		} );
	}
	function renderPages( focusEmpty ) {
		document.querySelectorAll( '[data-sc-wishlist]' ).forEach( function ( box ) {
			// Re-render own lists only when the item set changed (removing in place is handled above).
			if ( box.getAttribute( 'data-shared' ) ) {
				return;
			}
			var shown = Array.prototype.map.call( box.querySelectorAll( '.sc-wl-item' ), function ( li ) {
				return parseInt( li.getAttribute( 'data-product-id' ), 10 );
			} );
			if ( focusEmpty || shown.join( ',' ) !== ids.join( ',' ) ) {
				renderPage( box, focusEmpty );
			}
		} );
	}

	// Start: customers get their saved list, plus anything saved in this browser before signing in.
	ids = cfg.loggedIn ? clean( cfg.ids ) : readLocal();
	if ( cfg.loggedIn ) {
		var local = readLocal();
		if ( local.length ) {
			ids = clean( ids.concat( local.filter( function ( v ) {
				return ids.indexOf( v ) < 0;
			} ) ) );
			// Clear the browser copy only once the account has it.
			postRemote().then( function () {
				writeLocal( [] );
			} ).catch( function () {} );
		}
	}
	syncButtons();
	document.querySelectorAll( '[data-sc-wishlist]' ).forEach( function ( box ) {
		renderPage( box, false );
	} );
	// Product grids loaded in place (filters, pagination).
	document.addEventListener( 'sanctoria:filters-updated', syncButtons );

	window.sanctoriaWishlistApi = { get: function () {
		return ids.slice();
	}, set: set, has: has, toggle: toggle, announce: announce, store: store, products: loadProducts, format: fmt, el: el, decode: decode };
} )();
