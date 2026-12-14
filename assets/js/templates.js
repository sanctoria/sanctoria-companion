/* Sanctoria Companion: template filters, search and step-by-step import. */
( function () {
	'use strict';

	var cfg = window.sanctoriaCompanion || {};
	var __ = ( window.wp && wp.i18n && wp.i18n.__ ) || function ( s ) {
		return s;
	};
	var sites = window.sanctoriaCompanionSites || {};
	var cards = [].slice.call( document.querySelectorAll( '.sc-template' ) );
	var empty = document.querySelector( '.sc-empty' );
	var search = document.querySelector( '.sc-search__input' );
	var filter = 'all';

	function apply() {
		var q = search ? search.value.trim().toLowerCase() : '';
		var shown = 0;
		cards.forEach( function ( card ) {
			var cats = ( card.getAttribute( 'data-categories' ) || '' ).split( ' ' );
			var ok = ( 'all' === filter || cats.indexOf( filter ) > -1 ) && ( ! q || card.getAttribute( 'data-search' ).indexOf( q ) > -1 );
			card.hidden = ! ok;
			shown += ok ? 1 : 0;
		} );
		if ( empty ) {
			empty.hidden = shown > 0;
		}
	}

	[].forEach.call( document.querySelectorAll( '.sc-filter' ), function ( btn ) {
		btn.addEventListener( 'click', function () {
			filter = btn.getAttribute( 'data-filter' );
			[].forEach.call( document.querySelectorAll( '.sc-filter' ), function ( b ) {
				b.classList.toggle( 'is-active', b === btn );
				b.setAttribute( 'aria-pressed', b === btn ? 'true' : 'false' );
			} );
			apply();
		} );
	} );
	if ( search ) {
		search.addEventListener( 'input', apply );
	}

	function post( params ) {
		var body = new FormData();
		body.append( 'nonce', cfg.nonce );
		Object.keys( params ).forEach( function ( k ) {
			if ( 'object' === typeof params[ k ] ) {
				Object.keys( params[ k ] ).forEach( function ( o ) {
					body.append( k + '[' + o + ']', params[ k ][ o ] ? '1' : '0' );
				} );
			} else {
				body.append( k, params[ k ] );
			}
		} );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function ( r ) {
			return r.json().catch( function () {
				throw new Error( __( 'The server returned an unexpected response.', 'sanctoria-companion' ) + ' (HTTP ' + r.status + ')' );
			} );
		} ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				throw new Error( ( json && json.data && json.data.message ) || __( 'Something went wrong.', 'sanctoria-companion' ) );
			}
			return json.data;
		} );
	}

	// Modal.
	var modal = document.querySelector( '.sc-modal' );
	if ( ! modal ) {
		return;
	}
	var title = modal.querySelector( '#sc-modal-title' );
	var reqList = modal.querySelector( '.sc-requires' );
	var setup = modal.querySelector( '.sc-modal__setup' );
	var progressWrap = modal.querySelector( '.sc-modal__progress' );
	var bar = modal.querySelector( '.sc-progress' );
	var stepsList = modal.querySelector( '.sc-steps' );
	var errorBox = modal.querySelector( '.sc-modal__error' );
	var start = modal.querySelector( '.sc-start' );
	var view = modal.querySelector( '.sc-view' );
	var current = null;
	var running = false;

	function stateLabel( s ) {
		return 'active' === s ? __( 'Active', 'sanctoria-companion' ) : ( 'inactive' === s ? __( 'Installed, not active', 'sanctoria-companion' ) : __( 'Not installed', 'sanctoria-companion' ) );
	}

	function open( id ) {
		var site = sites[ id ];
		if ( ! site ) {
			return;
		}
		current = id;
		title.textContent = __( 'Import', 'sanctoria-companion' ) + ': ' + site.title;
		reqList.innerHTML = '';
		var ready = true;
		site.requires.forEach( function ( p ) {
			var li = document.createElement( 'li' );
			li.className = 'sc-req sc-req--' + p.state;
			var name = document.createElement( 'strong' );
			name.textContent = p.name;
			var st = document.createElement( 'span' );
			st.textContent = ' ' + stateLabel( p.state );
			li.appendChild( name );
			li.appendChild( st );
			if ( 'active' !== p.state ) {
				ready = false;
				if ( p.action ) {
					var a = document.createElement( 'a' );
					a.className = 'button button-small';
					a.href = p.action;
					a.textContent = 'missing' === p.state ? __( 'Install', 'sanctoria-companion' ) : __( 'Activate', 'sanctoria-companion' );
					li.appendChild( document.createTextNode( ' ' ) );
					li.appendChild( a );
				}
			}
			reqList.appendChild( li );
		} );
		if ( ! site.requires.length ) {
			reqList.innerHTML = '<li>' + __( 'None', 'sanctoria-companion' ) + '</li>';
		}
		[].forEach.call( modal.querySelectorAll( '.sc-shop-only' ), function ( el ) {
			el.hidden = ! site.shop;
		} );
		setup.hidden = false;
		progressWrap.hidden = true;
		errorBox.hidden = true;
		view.hidden = true;
		start.hidden = false;
		start.disabled = ! ready || site.locked;
		start.title = ready ? '' : __( 'Install and activate the required plugins first.', 'sanctoria-companion' );
		modal.showModal();
	}

	[].forEach.call( document.querySelectorAll( '.sc-import' ), function ( btn ) {
		btn.addEventListener( 'click', function () {
			open( btn.getAttribute( 'data-site' ) );
		} );
	} );

	modal.addEventListener( 'cancel', function ( e ) {
		if ( running ) {
			e.preventDefault();
		}
	} );
	modal.addEventListener( 'close', function () {
		if ( view && ! view.hidden ) {
			window.location.reload();
		}
	} );

	start.addEventListener( 'click', function () {
		var options = {};
		[].forEach.call( modal.querySelectorAll( '.sc-options input' ), function ( i ) {
			options[ i.name ] = i.checked;
		} );
		setup.hidden = true;
		progressWrap.hidden = false;
		start.hidden = true;
		running = true;
		[].forEach.call( modal.querySelectorAll( 'button[value="cancel"]' ), function ( b ) {
			b.disabled = true;
		} );
		stepsList.innerHTML = '';
		var items = cfg.steps.map( function ( s ) {
			var li = document.createElement( 'li' );
			li.textContent = s.label;
			li.className = 'is-pending';
			stepsList.appendChild( li );
			return li;
		} );
		var i = 0;
		function next() {
			if ( i >= cfg.steps.length ) {
				running = false;
				view.hidden = false;
				[].forEach.call( modal.querySelectorAll( 'button[value="cancel"]' ), function ( b ) {
					b.disabled = false;
					if ( ! b.classList.contains( 'sc-modal__close' ) ) {
						b.textContent = __( 'Close', 'sanctoria-companion' );
					}
				} );
				return;
			}
			items[ i ].className = 'is-running';
			post( { action: 'sanctoria_companion_import', site: current, step: cfg.steps[ i ].id, options: options } ).then( function ( data ) {
				if ( data && data.more ) {
					next(); // Same step again: it works through its items a few per request.
					return;
				}
				items[ i ].className = 'is-done';
				if ( data && data.message ) {
					var note = document.createElement( 'span' );
					note.className = 'sc-step-note';
					note.textContent = ' ' + data.message;
					items[ i ].appendChild( note );
				}
				i++;
				var pct = Math.round( ( i / cfg.steps.length ) * 100 );
				bar.setAttribute( 'aria-valuenow', pct );
				bar.firstElementChild.style.width = pct + '%';
				next();
			} ).catch( function ( err ) {
				items[ i ].className = 'is-failed';
				errorBox.textContent = err.message;
				errorBox.hidden = false;
				running = false;
				[].forEach.call( modal.querySelectorAll( 'button[value="cancel"]' ), function ( b ) {
					b.disabled = false;
				} );
			} );
		}
		next();
	} );

	// Remove imported demo.
	var remove = document.querySelector( '.sc-remove' );
	if ( remove ) {
		remove.addEventListener( 'click', function () {
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( remove.getAttribute( 'data-confirm' ) ) ) {
				return;
			}
			remove.disabled = true;
			remove.textContent = __( 'Removing…', 'sanctoria-companion' );
			post( { action: 'sanctoria_companion_remove' } ).then( function () {
				window.location.reload();
			} ).catch( function ( err ) {
				remove.disabled = false;
				// eslint-disable-next-line no-alert
				window.alert( err.message );
			} );
		} );
	}
}() );
