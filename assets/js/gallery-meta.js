/**
 * Project gallery picker (Details box): pick images in the media library (multi-select),
 * see thumbnails, drag to reorder, remove one or all. Keyboard: focus a thumbnail, use the
 * arrow keys to move it and Delete or Backspace to remove it; every change is announced.
 * Touch: the move and remove buttons on each thumbnail.
 */
( function () {
	'use strict';
	var L = window.sanctoriaGalleryMeta || {};

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str || '' ).replace( /%(\d\$)?d/g, function ( m, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}

	function setup( box ) {
		var input = box.querySelector( 'input[name="sanctoria_gallery"]' );
		var list = box.querySelector( '.sanctoria-gallery-meta__list' );
		var edit = box.querySelector( '.sanctoria-gallery-meta__edit' );
		var clear = box.querySelector( '.sanctoria-gallery-meta__clear' );
		var status = box.querySelector( '.sanctoria-gallery-meta__status' );
		var frame = null;
		var dragged = null;

		function items() {
			return Array.prototype.slice.call( list.children );
		}
		function say( msg ) {
			status.textContent = '';
			window.setTimeout( function () {
				status.textContent = msg;
			}, 30 );
		}
		function sync() {
			var all = items();
			input.value = all.map( function ( li ) {
				return li.getAttribute( 'data-id' );
			} ).join( ',' );
			all.forEach( function ( li, i ) {
				var label = fmt( L.image || 'Image %d', i + 1 );
				var img = li.querySelector( 'img' );
				if ( img && img.getAttribute( 'data-title' ) ) {
					label += ': ' + img.getAttribute( 'data-title' );
				}
				li.setAttribute( 'aria-label', label );
				li.querySelector( '.sanctoria-gallery-meta__earlier' ).disabled = 0 === i;
				li.querySelector( '.sanctoria-gallery-meta__later' ).disabled = i === all.length - 1;
			} );
			clear.hidden = ! all.length;
			edit.textContent = all.length ? ( L.addMore || 'Add more images' ) : ( L.add || 'Add images' );
		}
		function btn( cls, text, symbol ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'sanctoria-gallery-meta__btn ' + cls;
			b.setAttribute( 'aria-label', text );
			b.title = text;
			b.tabIndex = -1;
			b.innerHTML = '<span aria-hidden="true">' + symbol + '</span>';
			return b;
		}
		function decorate( li ) {
			li.className = 'sanctoria-gallery-meta__item';
			li.tabIndex = 0;
			li.draggable = true;
			li.setAttribute( 'aria-describedby', 'sanctoria-gallery-help' );
			var tools = document.createElement( 'span' );
			tools.className = 'sanctoria-gallery-meta__tools';
			tools.appendChild( btn( 'sanctoria-gallery-meta__earlier', L.earlier || 'Move earlier', '&#8249;' ) );
			tools.appendChild( btn( 'sanctoria-gallery-meta__later', L.later || 'Move later', '&#8250;' ) );
			li.appendChild( tools );
			li.appendChild( btn( 'sanctoria-gallery-meta__remove', L.remove || 'Remove', '&times;' ) );
		}
		function move( li, by ) {
			var all = items();
			var to = all.indexOf( li ) + by;
			if ( to < 0 || to >= all.length ) {
				return;
			}
			if ( by < 0 ) {
				list.insertBefore( li, all[ to ] );
			} else {
				list.insertBefore( li, all[ to ].nextSibling );
			}
			sync();
			li.focus();
			say( fmt( L.moved || 'Moved to position %1$d of %2$d.', to + 1, all.length ) );
		}
		function remove( li ) {
			var all = items();
			var at = all.indexOf( li );
			li.remove();
			sync();
			var rest = items();
			( rest[ Math.min( at, rest.length - 1 ) ] || edit ).focus();
			say( L.removed || 'Image removed.' );
		}
		function add( attachment ) {
			if ( list.querySelector( '[data-id="' + attachment.id + '"]' ) ) {
				return false;
			}
			var li = document.createElement( 'li' );
			li.setAttribute( 'data-id', attachment.id );
			var img = document.createElement( 'img' );
			var sizes = attachment.sizes || {};
			img.src = ( sizes.thumbnail || sizes.medium || sizes.full || attachment ).url;
			img.alt = '';
			img.setAttribute( 'data-title', attachment.alt || attachment.title || '' );
			li.appendChild( img );
			decorate( li );
			list.appendChild( li );
			return true;
		}

		items().forEach( decorate );
		sync();

		list.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.sanctoria-gallery-meta__btn' );
			if ( ! b ) {
				return;
			}
			var li = b.closest( 'li' );
			if ( b.classList.contains( 'sanctoria-gallery-meta__remove' ) ) {
				remove( li );
			} else {
				move( li, b.classList.contains( 'sanctoria-gallery-meta__earlier' ) ? -1 : 1 );
			}
		} );
		list.addEventListener( 'keydown', function ( e ) {
			var li = e.target;
			if ( ! li.classList || ! li.classList.contains( 'sanctoria-gallery-meta__item' ) ) {
				return;
			}
			var rtl = 'rtl' === getComputedStyle( list ).direction;
			if ( 'ArrowUp' === e.key || e.key === ( rtl ? 'ArrowRight' : 'ArrowLeft' ) ) {
				e.preventDefault();
				move( li, -1 );
			} else if ( 'ArrowDown' === e.key || e.key === ( rtl ? 'ArrowLeft' : 'ArrowRight' ) ) {
				e.preventDefault();
				move( li, 1 );
			} else if ( 'Delete' === e.key || 'Backspace' === e.key ) {
				e.preventDefault();
				remove( li );
			}
		} );

		// Drag to reorder (mouse and pen).
		list.addEventListener( 'dragstart', function ( e ) {
			dragged = e.target.closest( 'li' );
			if ( ! dragged ) {
				return;
			}
			dragged.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', dragged.getAttribute( 'data-id' ) );
		} );
		list.addEventListener( 'dragover', function ( e ) {
			if ( ! dragged ) {
				return;
			}
			e.preventDefault();
			var over = e.target.closest( 'li' );
			if ( ! over || over === dragged ) {
				return;
			}
			var r = over.getBoundingClientRect();
			var rtl = 'rtl' === getComputedStyle( list ).direction;
			var after = rtl ? e.clientX < r.left + r.width / 2 : e.clientX > r.left + r.width / 2;
			list.insertBefore( dragged, after ? over.nextSibling : over );
		} );
		list.addEventListener( 'drop', function ( e ) {
			if ( dragged ) {
				e.preventDefault();
			}
		} );
		list.addEventListener( 'dragend', function () {
			if ( ! dragged ) {
				return;
			}
			dragged.classList.remove( 'is-dragging' );
			var all = items();
			var at = all.indexOf( dragged );
			dragged = null;
			sync();
			say( fmt( L.moved || 'Moved to position %1$d of %2$d.', at + 1, all.length ) );
		} );

		edit.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: L.frameTitle || 'Project gallery',
					button: { text: L.button || 'Add to gallery' },
					multiple: 'add',
					library: { type: 'image' },
				} );
				frame.on( 'open', function () {
					// Start with the current gallery selected, so the media library shows what is already in it.
					var selection = frame.state().get( 'selection' );
					selection.reset( [] );
					items().forEach( function ( li ) {
						var a = window.wp.media.attachment( li.getAttribute( 'data-id' ) );
						a.fetch();
						selection.add( a );
					} );
					// Show the library (not the upload tab) so the current images can be seen and changed.
					frame.content.mode( 'browse' );
				} );
				frame.on( 'select', function () {
					var picked = frame.state().get( 'selection' ).toJSON();
					var keep = {};
					var n = 0;
					picked.forEach( function ( a ) {
						keep[ a.id ] = true;
						if ( add( a ) ) {
							n++;
						}
					} );
					// Images unticked in the media library leave the gallery.
					items().forEach( function ( li ) {
						if ( ! keep[ li.getAttribute( 'data-id' ) ] ) {
							li.remove();
						}
					} );
					sync();
					edit.focus();
					say( fmt( L.added || '%d images added.', n ) );
				} );
			}
			frame.open();
		} );
		clear.addEventListener( 'click', function () {
			list.innerHTML = '';
			sync();
			edit.focus();
			say( L.cleared || 'All images removed.' );
		} );
	}
	document.querySelectorAll( '.sanctoria-gallery-meta' ).forEach( setup );
}() );
