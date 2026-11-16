/**
 * Sanctoria shop: side cart and quick view (WooCommerce Store API, no jQuery).
 *
 * Events for add-ons (dispatched on document):
 * - sanctoria:side-cart-render  detail { cart, drawer }
 * - sanctoria:quick-view-render detail { product, dialog }
 */
( function () {
	'use strict';

	var cfg = window.sanctoriaShop;
	if ( ! cfg || ! window.fetch ) {
		return;
	}
	var t = cfg.i18n || {};
	var nonce = cfg.nonce;
	var drawer = document.getElementById( 'sanctoria-side-cart' );
	var qv = document.getElementById( 'sanctoria-quick-view' );
	var lastCart = null;

	function fmt( s ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( s || '' ).replace( /%(\d\$)?[sd]/g, function ( m, pos ) {
			var v = pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
			return undefined === v ? '' : String( v );
		} );
	}
	function el( tag, attrs, text ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			n.setAttribute( k, attrs[ k ] );
		} );
		if ( undefined !== text && null !== text ) {
			n.textContent = text;
		}
		return n;
	}
	function decode( html ) {
		var d = document.createElement( 'textarea' );
		d.innerHTML = html || '';
		return d.value;
	}

	// Money in minor units, formatted with the store's currency settings.
	function money( minor, cur ) {
		cur = cur || {};
		var unit = parseInt( cur.currency_minor_unit, 10 );
		unit = isNaN( unit ) ? 2 : unit;
		var n = parseInt( minor, 10 ) || 0;
		var neg = n < 0;
		n = Math.abs( n );
		var str = String( n );
		while ( str.length <= unit ) {
			str = '0' + str;
		}
		var whole = unit ? str.slice( 0, -unit ) : str;
		var frac = unit ? str.slice( -unit ) : '';
		whole = whole.replace( /\B(?=(\d{3})+(?!\d))/g, cur.currency_thousand_separator || '' );
		var out = whole + ( frac ? ( cur.currency_decimal_separator || '.' ) + frac : '' );
		return ( neg ? '-' : '' ) + decode( cur.currency_prefix || '' ) + out + decode( cur.currency_suffix || '' );
	}

	function api( path, method, body ) {
		var opts = { method: method || 'GET', credentials: 'same-origin', headers: { Nonce: nonce } };
		if ( body ) {
			opts.headers[ 'Content-Type' ] = 'application/json';
			opts.body = JSON.stringify( body );
		}
		return window.fetch( cfg.api + path, opts ).then( function ( r ) {
			var n = r.headers.get( 'Nonce' );
			if ( n ) {
				nonce = n;
			}
			return r.json().then( function ( data ) {
				if ( ! r.ok ) {
					var err = new Error( ( data && data.message ) ? decode( data.message ) : t.error );
					err.data = data;
					throw err;
				}
				return data;
			} );
		} );
	}

	// Header cart count and label (theme cart and header builder cart).
	function updateCounts( cart ) {
		var count = cart && 'number' === typeof cart.items_count ? cart.items_count : 0;
		document.querySelectorAll( '.header-cart__count' ).forEach( function ( n ) {
			n.textContent = String( count );
		} );
		document.querySelectorAll( '.header-cart__label' ).forEach( function ( n ) {
			n.textContent = fmt( 1 === count ? t.cartSingle : t.cartPlural, count );
		} );
	}

	// Polite announcements (inside the open dialog, or a page-level region).
	var pageStatus = null;
	function announce( msg ) {
		var region = null;
		if ( drawer && drawer.open ) {
			region = drawer.querySelector( '.sc-drawer__status' );
		} else if ( qv && qv.open ) {
			region = qv.querySelector( '.sc-qv__status' );
		} else {
			if ( ! pageStatus ) {
				pageStatus = el( 'p', { class: 'screen-reader-text', role: 'status', 'aria-live': 'polite' } );
				document.body.appendChild( pageStatus );
			}
			region = pageStatus;
		}
		region.textContent = '';
		window.setTimeout( function () {
			region.textContent = msg;
		}, 60 );
	}

	// Side cart -----------------------------------------------------------------
	function lineTotal( item, cur ) {
		var v = parseInt( item.totals.line_subtotal, 10 ) + ( cfg.inclTax ? parseInt( item.totals.line_subtotal_tax, 10 ) || 0 : 0 );
		return money( v, cur );
	}
	function renderCart( cart ) {
		lastCart = cart;
		updateCounts( cart );
		if ( ! drawer ) {
			return;
		}
		var list = drawer.querySelector( '.sc-drawer__items' );
		var empty = drawer.querySelector( '.sc-drawer__empty' );
		var foot = drawer.querySelector( '.sc-drawer__foot' );
		var focusKey = document.activeElement && drawer.contains( document.activeElement ) ? document.activeElement.getAttribute( 'data-sc-focus' ) : null;
		list.textContent = '';
		var items = cart.items || [];
		items.forEach( function ( item ) {
			var name = decode( item.name );
			var li = el( 'li', { class: 'sc-item', 'data-key': item.key } );
			var img = item.images && item.images[ 0 ];
			var media = el( 'a', { class: 'sc-item__media', href: item.permalink, tabindex: '-1', 'aria-hidden': 'true' } );
			if ( img ) {
				media.appendChild( el( 'img', { src: img.thumbnail || img.src, alt: '', width: '72', height: '72', loading: 'lazy' } ) );
			}
			li.appendChild( media );
			var info = el( 'div', { class: 'sc-item__info' } );
			info.appendChild( el( 'a', { class: 'sc-item__name', href: item.permalink }, name ) );
			( item.variation || [] ).forEach( function ( v ) {
				info.appendChild( el( 'span', { class: 'sc-item__meta' }, decode( v.attribute ) + ': ' + decode( v.value ) ) );
			} );
			var qty = el( 'div', { class: 'sc-qty', role: 'group', 'aria-label': fmt( t.qtyLabel, name ) } );
			var max = item.quantity_limits ? item.quantity_limits.maximum : 9999;
			var minus = el( 'button', { type: 'button', class: 'sc-qty__btn', 'data-sc-action': 'dec', 'data-sc-focus': item.key + ':dec', 'aria-label': fmt( t.decrease, name ) }, '−' );
			var input = el( 'input', { type: 'number', class: 'sc-qty__input', min: '1', max: String( max ), step: '1', inputmode: 'numeric', value: String( item.quantity ), 'data-sc-focus': item.key + ':qty', 'aria-label': fmt( t.qtyLabel, name ) } );
			var plus = el( 'button', { type: 'button', class: 'sc-qty__btn', 'data-sc-action': 'inc', 'data-sc-focus': item.key + ':inc', 'aria-label': fmt( t.increase, name ) }, '+' );
			if ( item.quantity <= 1 ) {
				minus.disabled = true;
			}
			if ( item.quantity >= max ) {
				plus.disabled = true;
			}
			qty.appendChild( minus );
			qty.appendChild( input );
			qty.appendChild( plus );
			info.appendChild( qty );
			li.appendChild( info );
			var side = el( 'div', { class: 'sc-item__side' } );
			side.appendChild( el( 'span', { class: 'sc-item__price' }, lineTotal( item, cart.totals ) ) );
			var rm = el( 'button', { type: 'button', class: 'sc-item__remove', 'data-sc-action': 'remove', 'data-sc-focus': item.key + ':remove', 'aria-label': fmt( t.remove, name ) } );
			rm.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M9 3h6l1 2h4v2H4V5h4l1-2Zm-3 6h12l-1 12H7L6 9Z"/></svg>';
			side.appendChild( rm );
			li.appendChild( side );
			list.appendChild( li );
		} );
		empty.hidden = items.length > 0;
		foot.hidden = 0 === items.length;
		var sub = parseInt( cart.totals.total_items, 10 ) + ( cfg.inclTax ? parseInt( cart.totals.total_items_tax, 10 ) || 0 : 0 );
		drawer.querySelector( '.sc-drawer__subtotal-value' ).textContent = money( sub, cart.totals );
		drawer.querySelector( '.sc-drawer__body' ).setAttribute( 'aria-busy', 'false' );
		if ( focusKey ) {
			var f = drawer.querySelector( '[data-sc-focus="' + focusKey + '"]' );
			if ( f && ! f.disabled ) {
				f.focus();
			} else {
				drawer.querySelector( '.sc-shop-close' ).focus();
			}
		}
		document.dispatchEvent( new window.CustomEvent( 'sanctoria:side-cart-render', { detail: { cart: cart, drawer: drawer } } ) );
	}
	function refresh() {
		return api( 'cart' ).then( renderCart );
	}
	function openCart( cart ) {
		if ( ! drawer ) {
			return;
		}
		if ( ! drawer.open ) {
			drawer.showModal();
			document.documentElement.classList.add( 'sanctoria-dialog-open' );
		}
		if ( cart ) {
			renderCart( cart );
		} else {
			if ( lastCart ) {
				renderCart( lastCart );
			}
			refresh().catch( function () {
				announce( t.error );
			} );
		}
	}
	function itemByKey( key ) {
		return ( lastCart && lastCart.items || [] ).filter( function ( i ) {
			return i.key === key;
		} )[ 0 ];
	}
	function setQty( key, q ) {
		var item = itemByKey( key );
		if ( ! item ) {
			return;
		}
		var name = decode( item.name );
		drawer.querySelector( '.sc-drawer__body' ).setAttribute( 'aria-busy', 'true' );
		var req = q < 1 ? api( 'cart/remove-item', 'POST', { key: key } ) : api( 'cart/update-item', 'POST', { key: key, quantity: q } );
		req.then( function ( cart ) {
			renderCart( cart );
			announce( q < 1 ? fmt( t.removed, name ) : fmt( t.qtyChanged, name, q ) );
		} ).catch( function ( e ) {
			announce( e.message || t.error );
			refresh();
		} );
	}
	if ( drawer ) {
		drawer.addEventListener( 'click', function ( e ) {
			if ( e.target === drawer ) {
				drawer.close(); // Backdrop.
				return;
			}
			var b = e.target.closest( '[data-sc-action]' );
			if ( ! b ) {
				return;
			}
			var li = b.closest( '.sc-item' );
			var item = li && itemByKey( li.getAttribute( 'data-key' ) );
			if ( ! item ) {
				return;
			}
			var a = b.getAttribute( 'data-sc-action' );
			setQty( item.key, 'remove' === a ? 0 : item.quantity + ( 'inc' === a ? 1 : -1 ) );
		} );
		drawer.addEventListener( 'change', function ( e ) {
			if ( ! e.target.classList.contains( 'sc-qty__input' ) ) {
				return;
			}
			var li = e.target.closest( '.sc-item' );
			var q = parseInt( e.target.value, 10 );
			if ( li && ! isNaN( q ) ) {
				setQty( li.getAttribute( 'data-key' ), Math.max( 0, q ) );
			}
		} );
	}

	// Close buttons, and page scroll lock while a dialog is open.
	[ drawer, qv ].forEach( function ( d ) {
		if ( ! d ) {
			return;
		}
		d.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-sc-close]' ) || e.target === d ) {
				d.close();
			}
		} );
		d.addEventListener( 'close', function () {
			if ( ! ( drawer && drawer.open ) && ! ( qv && qv.open ) ) {
				document.documentElement.classList.remove( 'sanctoria-dialog-open' );
			}
		} );
	} );

	// Open from the header cart.
	if ( cfg.sideCart && drawer ) {
		document.addEventListener( 'click', function ( e ) {
			var a = e.target.closest( '.header-cart__link, [data-sanctoria-open-cart]' );
			if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey || 0 !== e.button ) {
				return;
			}
			e.preventDefault();
			openCart();
		} );
		document.querySelectorAll( '.header-cart__link' ).forEach( function ( a ) {
			a.setAttribute( 'aria-haspopup', 'dialog' );
			a.setAttribute( 'aria-controls', 'sanctoria-side-cart' );
		} );
	}

	// Adding to the cart -------------------------------------------------------
	function afterAdd( cart, name, opener ) {
		updateCounts( cart );
		lastCart = cart;
		if ( cfg.openOnAdd && drawer ) {
			openCart( cart );
			announce( fmt( t.added, name ) );
		} else {
			if ( drawer ) {
				renderCart( cart );
			}
			announce( fmt( t.added, name ) );
			if ( opener ) {
				opener.focus();
			}
		}
	}
	function addItem( id, qty ) {
		return api( 'cart/add-item', 'POST', { id: id, quantity: qty } );
	}
	if ( cfg.sideCart ) {
		// Classic AJAX add-to-cart buttons on product cards. Taken over here (capture
		// phase) so WooCommerce's jQuery handler does not need to run.
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'a.ajax_add_to_cart[data-product_id], button.ajax_add_to_cart[data-product_id]' );
			if ( ! b || e.ctrlKey || e.metaKey || e.shiftKey || 0 !== e.button ) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			if ( b.classList.contains( 'loading' ) ) {
				return;
			}
			var href = b.getAttribute( 'href' );
			var name = b.getAttribute( 'data-product_name' ) || decode( ( b.getAttribute( 'aria-label' ) || '' ).replace( /^[^“"]*[“"]|[”"].*$/g, '' ) );
			b.classList.add( 'loading' );
			b.setAttribute( 'aria-busy', 'true' );
			addItem( parseInt( b.getAttribute( 'data-product_id' ), 10 ), parseInt( b.getAttribute( 'data-quantity' ) || '1', 10 ) ).then( function ( cart ) {
				b.classList.remove( 'loading' );
				b.classList.add( 'added' );
				b.removeAttribute( 'aria-busy' );
				var added = ( cart.items || [] ).filter( function ( i ) {
					return String( i.id ) === b.getAttribute( 'data-product_id' );
				} )[ 0 ];
				afterAdd( cart, added ? decode( added.name ) : name, b );
			} ).catch( function () {
				b.classList.remove( 'loading' );
				b.removeAttribute( 'aria-busy' );
				if ( href && '#' !== href ) {
					window.location.href = href; // Let WooCommerce handle it (and show its notice).
				}
			} );
		}, true );

		// Single product page: simple products only (variable/grouped forms post normally).
		document.addEventListener( 'submit', function ( e ) {
			var form = e.target;
			if ( ! form.matches || ! form.matches( 'form.cart' ) || form.querySelector( '[name="variation_id"], [name^="quantity["]' ) || ! form.closest( '.product-type-simple' ) ) {
				return;
			}
			var btn = form.querySelector( '[name="add-to-cart"]' );
			if ( ! btn || ! btn.value ) {
				return;
			}
			e.preventDefault();
			var qtyEl = form.querySelector( '[name="quantity"]' );
			btn.classList.add( 'loading' );
			btn.setAttribute( 'aria-busy', 'true' );
			addItem( parseInt( btn.value, 10 ), qtyEl ? Math.max( 1, parseInt( qtyEl.value, 10 ) || 1 ) : 1 ).then( function ( cart ) {
				btn.classList.remove( 'loading' );
				btn.removeAttribute( 'aria-busy' );
				var title = document.querySelector( '.product_title' );
				afterAdd( cart, title ? title.textContent.trim() : '', btn );
			} ).catch( function () {
				btn.classList.remove( 'loading' );
				btn.removeAttribute( 'aria-busy' );
				form.submit();
			} );
		} );

		// Product blocks (Store API) tell us when they add something.
		document.body.addEventListener( 'wc-blocks_added_to_cart', function () {
			refresh().then( function ( cart ) {
				if ( cfg.openOnAdd ) {
					openCart( cart );
				}
			} ).catch( function () {} );
		} );
	}

	// Quick view ------------------------------------------------------------------
	var products = {};
	function quickViewAdded( cart, name ) {
		if ( cfg.openOnAdd && drawer ) {
			if ( qv && qv.open ) {
				qv.close();
			}
			afterAdd( cart, name );
		} else {
			updateCounts( cart );
			lastCart = cart;
			announce( fmt( t.added, name ) );
		}
	}
	function renderProduct( p ) {
		var media = qv.querySelector( '.sc-qv__media' );
		media.textContent = '';
		var img = p.images && p.images[ 0 ];
		if ( img ) {
			var im = el( 'img', { class: 'sc-qv__image', src: img.src, alt: decode( img.alt || p.name ) } );
			if ( img.srcset ) {
				im.setAttribute( 'srcset', img.srcset );
				im.setAttribute( 'sizes', '(min-width: 800px) 420px, 90vw' );
			}
			media.appendChild( im );
		}
		qv.querySelector( '.sc-qv__title' ).textContent = decode( p.name );
		qv.querySelector( '.sc-qv__price' ).innerHTML = p.price_html || '';
		var rating = qv.querySelector( '.sc-qv__rating' );
		rating.textContent = '';
		var avg = parseFloat( p.average_rating );
		if ( avg > 0 ) {
			var stars = el( 'span', { class: 'sc-stars', role: 'img', 'aria-label': fmt( t.rating, avg.toFixed( 1 ), p.review_count || 0 ) } );
			stars.style.setProperty( '--sc-rating', String( avg / 5 ) );
			rating.appendChild( stars );
		}
		qv.querySelector( '.sc-qv__desc' ).innerHTML = p.short_description || '';
		var buy = qv.querySelector( '.sc-qv__buy' );
		buy.textContent = '';
		if ( ! p.is_in_stock ) {
			buy.appendChild( el( 'p', { class: 'sc-qv__stock' }, t.outOfStock ) );
		} else if ( 'simple' === p.type && p.is_purchasable ) {
			var form = el( 'form', { class: 'sc-qv__form' } );
			var lim = p.add_to_cart || {};
			var lab = el( 'label', { class: 'screen-reader-text', for: 'sc-qv-qty' }, t.quantity );
			var qty = el( 'input', { id: 'sc-qv-qty', type: 'number', class: 'sc-qty__input', min: String( lim.minimum || 1 ), step: String( lim.multiple_of || 1 ), value: String( lim.minimum || 1 ), inputmode: 'numeric' } );
			if ( lim.maximum && lim.maximum < 9999 ) {
				qty.setAttribute( 'max', String( lim.maximum ) );
			}
			var btn = el( 'button', { type: 'submit', class: 'button sc-button--primary sc-qv__add' }, decode( lim.text ) || t.addToCart );
			form.appendChild( lab );
			form.appendChild( qty );
			form.appendChild( btn );
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				btn.disabled = true;
				btn.setAttribute( 'aria-busy', 'true' );
				addItem( p.id, Math.max( 1, parseInt( qty.value, 10 ) || 1 ) ).then( function ( cart ) {
					btn.disabled = false;
					btn.removeAttribute( 'aria-busy' );
					quickViewAdded( cart, decode( p.name ) );
				} ).catch( function ( err ) {
					btn.disabled = false;
					btn.removeAttribute( 'aria-busy' );
					announce( err.message || t.error );
				} );
			} );
			buy.appendChild( form );
		} else {
			buy.appendChild( el( 'a', { class: 'button sc-button--primary', href: p.permalink }, t.options ) );
		}
		qv.querySelector( '.sc-qv__more' ).setAttribute( 'href', p.permalink );
		qv.querySelector( '.sc-qv__inner' ).setAttribute( 'aria-busy', 'false' );
		document.dispatchEvent( new window.CustomEvent( 'sanctoria:quick-view-render', { detail: { product: p, dialog: qv } } ) );
	}
	if ( cfg.quickView && qv ) {
		document.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.sc-qv-button[data-product-id]' );
			if ( ! b ) {
				return;
			}
			e.preventDefault();
			var id = b.getAttribute( 'data-product-id' );
			var inner = qv.querySelector( '.sc-qv__inner' );
			inner.setAttribute( 'aria-busy', 'true' );
			qv.classList.add( 'is-loading' );
			qv.querySelector( '.sc-qv__title' ).textContent = t.loading;
			[ '.sc-qv__media', '.sc-qv__price', '.sc-qv__rating', '.sc-qv__desc', '.sc-qv__buy', '.sc-qv__status' ].forEach( function ( s ) {
				qv.querySelector( s ).textContent = '';
			} );
			if ( ! qv.open ) {
				qv.showModal();
				document.documentElement.classList.add( 'sanctoria-dialog-open' );
			}
			var load = products[ id ] ? Promise.resolve( products[ id ] ) : api( 'products/' + encodeURIComponent( id ) );
			load.then( function ( p ) {
				products[ id ] = p;
				qv.classList.remove( 'is-loading' );
				renderProduct( p );
			} ).catch( function () {
				qv.classList.remove( 'is-loading' );
				qv.querySelector( '.sc-qv__title' ).textContent = t.error;
			} );
		} );
	}

	// Small API for add-ons.
	window.sanctoriaShopApi = { money: money, api: api, refresh: refresh, openCart: openCart, format: fmt, el: el, decode: decode, announce: announce, quickViewAdded: quickViewAdded, cartAdded: afterAdd, render: renderCart, addItem: addItem, updateCounts: updateCounts, strings: t };
} )();
