/**
 * Sanctoria lightbox (no dependencies): a modal <dialog> image viewer shared by the
 * Gallery and Portfolio Grid widgets. Keyboard (Esc, arrows, Tab kept inside), swipe,
 * RTL-aware arrows, focus returns to the opener. Motion respects reduced-motion in CSS.
 *
 * window.sanctoriaLightbox( config ) returns { open( items, index, opener, title, url ), dialog }.
 * items: [ { src, alt, caption, title, url } ]; an item's title and url (if set) replace the ones
 * passed to open(), so a sequence across several projects can name and link each one.
 * config.titleLink: the title links to url (label from config.viewLabel, "%s" = title).
 * config.details: text of an optional "View details" link to url ('' hides it).
 * The dialog is always appended to <body>, sits above sticky headers, menus and the admin bar
 * (CSS variable --sce-z-lightbox), locks page scroll and makes the rest of the page inert.
 */
( function () {
	'use strict';

	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return String( str ).replace( /%(\d\$)?d/g, function ( m, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}

	function Lightbox( config ) {
		var self = this;
		var c = this.config = config || {};
		var d = this.dialog = document.createElement( 'dialog' );
		d.className = 'sce-lightbox';
		d.setAttribute( 'aria-label', c.dialog || 'Image viewer' );
		d.innerHTML = '<div class="sce-lightbox__frame"><p class="sce-lightbox__title"></p><figure class="sce-lightbox__figure"><img class="sce-lightbox__img" alt=""><figcaption class="sce-lightbox__caption"></figcaption></figure>' +
			'<p class="sce-lightbox__count" aria-live="polite"></p>' +
			'<a class="sce-lightbox__details" hidden></a>' +
			'<button type="button" class="sce-lightbox__btn sce-lightbox__prev"><span aria-hidden="true">&#8249;</span></button>' +
			'<button type="button" class="sce-lightbox__btn sce-lightbox__next"><span aria-hidden="true">&#8250;</span></button>' +
			'<button type="button" class="sce-lightbox__btn sce-lightbox__close"><span aria-hidden="true">&times;</span></button></div>';
		// Always a direct child of <body>: never inside a widget's stacking context (transforms,
		// sticky or overflow on an ancestor), whatever config.parent says.
		document.body.appendChild( d );
		this.img = d.querySelector( '.sce-lightbox__img' );
		this.cap = d.querySelector( '.sce-lightbox__caption' );
		this.count = d.querySelector( '.sce-lightbox__count' );
		this.title = d.querySelector( '.sce-lightbox__title' );
		this.prevBtn = d.querySelector( '.sce-lightbox__prev' );
		this.nextBtn = d.querySelector( '.sce-lightbox__next' );
		this.closeBtn = d.querySelector( '.sce-lightbox__close' );
		this.details = d.querySelector( '.sce-lightbox__details' );
		this.titleLink = null;
		this.prevBtn.setAttribute( 'aria-label', c.prev || 'Previous image' );
		this.nextBtn.setAttribute( 'aria-label', c.next || 'Next image' );
		this.closeBtn.setAttribute( 'aria-label', c.close || 'Close' );
		this.items = [];
		this.index = 0;
		this.prevBtn.addEventListener( 'click', function () {
			self.show( self.index - 1 );
		} );
		this.nextBtn.addEventListener( 'click', function () {
			self.show( self.index + 1 );
		} );
		this.closeBtn.addEventListener( 'click', function () {
			self.close();
		} );
		d.addEventListener( 'click', function ( e ) {
			if ( e.target === d || e.target.classList.contains( 'sce-lightbox__frame' ) ) {
				self.close();
			}
		} );
		d.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! d.showModal ) {
				self.close();
				return;
			}
			var back = self.rtl ? 'ArrowRight' : 'ArrowLeft';
			var fwd = self.rtl ? 'ArrowLeft' : 'ArrowRight';
			if ( e.key === back ) {
				e.preventDefault();
				self.show( self.index - 1 );
			} else if ( e.key === fwd ) {
				e.preventDefault();
				self.show( self.index + 1 );
			} else if ( 'Tab' === e.key ) {
				// Keep focus on the viewer's own buttons.
				var f = [ self.titleLink, self.prevBtn, self.nextBtn, self.details, self.closeBtn ].filter( function ( b ) {
					return b && ! b.hidden && b.isConnected;
				} );
				var at = f.indexOf( document.activeElement );
				e.preventDefault();
				var to = at < 0 ? 0 : ( at + ( e.shiftKey ? -1 : 1 ) + f.length ) % f.length;
				f[ to ].focus();
			}
		} );
		// Esc: lift inert before the browser hands focus back, so the opener can take it.
		d.addEventListener( 'cancel', function () {
			self.unlock();
		} );
		d.addEventListener( 'close', function () {
			self.unlock();
			if ( self.opener && self.opener.focus ) {
				self.opener.focus();
			}
		} );
		var startX = null;
		d.addEventListener( 'pointerdown', function ( e ) {
			startX = e.clientX;
		} );
		d.addEventListener( 'pointerup', function ( e ) {
			if ( null === startX ) {
				return;
			}
			var dx = e.clientX - startX;
			startX = null;
			if ( Math.abs( dx ) > 50 && self.items.length > 1 ) {
				var forward = dx < 0;
				if ( self.rtl ) {
					forward = ! forward;
				}
				self.show( self.index + ( forward ? 1 : -1 ) );
			}
		} );
	}

	Lightbox.prototype.open = function ( items, index, opener, title, url ) {
		if ( ! items || ! items.length ) {
			return false;
		}
		this.items = items;
		this.opener = opener || null;
		this.rtl = 'rtl' === getComputedStyle( opener || document.documentElement ).direction;
		this.baseTitle = title || '';
		this.baseUrl = url || '';
		if ( ! this.dialog.open ) {
			if ( this.dialog.parentNode !== document.body ) {
				document.body.appendChild( this.dialog );
			}
			// Open first so the dialog remembers the opener as the element to give focus back to.
			if ( this.dialog.showModal ) {
				this.dialog.showModal();
			} else {
				this.dialog.setAttribute( 'open', '' );
			}
			this.lock();
		}
		this.show( index || 0 );
		this.closeBtn.focus();
		return true;
	};

	/**
	 * Lock page scroll (keeping the scrollbar gap so the page does not jump) and make
	 * everything except the viewer inert while it is open.
	 */
	Lightbox.prototype.lock = function () {
		var root = document.documentElement;
		var gap = window.innerWidth - root.clientWidth;
		var d = this.dialog;
		root.classList.add( 'sce-lightbox-open' );
		if ( gap > 0 ) {
			root.style.setProperty( '--sce-scrollbar-gap', gap + 'px' );
		}
		this.inerted = Array.prototype.filter.call( document.body.children, function ( el ) {
			return el !== d && ! el.inert && 'SCRIPT' !== el.tagName;
		} );
		this.inerted.forEach( function ( el ) {
			el.inert = true;
		} );
	};

	Lightbox.prototype.close = function () {
		this.unlock();
		if ( this.dialog.close ) {
			this.dialog.close();
		} else if ( this.dialog.hasAttribute( 'open' ) ) {
			this.dialog.removeAttribute( 'open' );
			this.dialog.dispatchEvent( new Event( 'close' ) );
		}
	};

	Lightbox.prototype.unlock = function () {
		var root = document.documentElement;
		root.classList.remove( 'sce-lightbox-open' );
		root.style.removeProperty( '--sce-scrollbar-gap' );
		( this.inerted || [] ).forEach( function ( el ) {
			el.inert = false;
		} );
		this.inerted = [];
	};

	Lightbox.prototype.show = function ( i ) {
		var n = this.items.length;
		if ( ! n ) {
			return;
		}
		i = ( ( i % n ) + n ) % n;
		this.index = i;
		var it = this.items[ i ];
		this.img.src = it.src;
		this.img.alt = it.alt || '';
		this.cap.textContent = it.caption || '';
		this.cap.hidden = ! it.caption;
		this.count.textContent = n > 1 ? fmt( this.config.count || '%1$d of %2$d', i + 1, n ) : '';
		this.setTitle( undefined !== it.title ? it.title : this.baseTitle, it.url || this.baseUrl );
		this.prevBtn.hidden = n < 2;
		this.nextBtn.hidden = n < 2;
		if ( this.config.onShow ) {
			this.config.onShow( i );
		}
	};

	Lightbox.prototype.setTitle = function ( title, url ) {
		var c = this.config;
		var hadFocus = this.titleLink && document.activeElement === this.titleLink;
		this.title.textContent = '';
		this.titleLink = null;
		if ( title && url && c.titleLink ) {
			var a = document.createElement( 'a' );
			a.className = 'sce-lightbox__title-link';
			a.href = url;
			a.textContent = title;
			a.setAttribute( 'aria-label', String( c.viewLabel || 'View project: %s' ).replace( '%s', title ) );
			this.title.appendChild( a );
			this.titleLink = a;
			if ( hadFocus ) {
				a.focus();
			}
		} else {
			this.title.textContent = title || '';
		}
		if ( c.details && url ) {
			this.details.href = url;
			this.details.textContent = c.details;
			this.details.setAttribute( 'aria-label', title ? c.details + ': ' + title : c.details );
			this.details.hidden = false;
		} else {
			this.details.hidden = true;
			this.details.removeAttribute( 'href' );
		}
	};

	window.sanctoriaLightbox = function ( config ) {
		return new Lightbox( config );
	};
}() );
