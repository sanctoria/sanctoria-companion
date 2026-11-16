/**
 * Sanctoria Header & Footer Builder (admin). Vanilla JS, no dependencies besides wp.a11y.
 *
 * Elements are placed in zones (rows x columns) per area and device. Mouse users
 * drag chips between zones; keyboard users focus a chip and use the arrow keys
 * (moves within a zone and on to the next or previous zone), or remove a chip
 * and add it elsewhere with the zone's "+" button. Every change is announced.
 */
( function () {
	'use strict';

	var cfg = window.sanctoriaHF;
	var app = document.getElementById( 'sanctoria-hf-app' );
	var input = document.getElementById( 'sanctoria-hf-json' );
	if ( ! cfg || ! app || ! input ) {
		return;
	}

	var t = cfg.i18n;
	var data = JSON.parse( JSON.stringify( cfg.data ) );
	var state = { area: 'header', device: 'desktop' };
	var dirty = false;
	var rtl = 'rtl' === document.documentElement.dir;
	var dragId = null;
	var uid = 0;

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( 'text' === k ) {
				node.textContent = attrs[ k ];
			} else if ( 'class' === k ) {
				node.className = attrs[ k ];
			} else if ( 0 === k.indexOf( 'on' ) ) {
				node.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else if ( false !== attrs[ k ] && null !== attrs[ k ] && undefined !== attrs[ k ] ) {
				node.setAttribute( k, true === attrs[ k ] ? '' : attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				node.appendChild( 'string' === typeof c ? document.createTextNode( c ) : c );
			}
		} );
		return node;
	}

	function sprintf( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return str.replace( /%(\d+\$)?s/g, function ( m, pos ) {
			return pos ? args[ parseInt( pos, 10 ) - 1 ] : args[ i++ ];
		} );
	}

	function speak( msg ) {
		if ( window.wp && window.wp.a11y ) {
			window.wp.a11y.speak( msg );
		}
	}

	function save() {
		input.value = JSON.stringify( data );
	}

	var previewTimer = null;
	function refreshPreview() {
		var pf = document.getElementById( 'sanctoria-hf-preview-form' );
		if ( ! pf ) {
			return;
		}
		window.clearTimeout( previewTimer );
		previewTimer = window.setTimeout( function () {
			pf.querySelector( '[name="sanctoria_hf_preview"]' ).value = JSON.stringify( data );
			pf.submit();
		}, 500 );
	}

	function changed() {
		dirty = true;
		save();
		refreshPreview();
	}

	// Data helpers -------------------------------------------------------------
	function zonesFor( area, row ) {
		var all = cfg.zones[ area ];
		if ( 'footer' !== area ) {
			return all;
		}
		var n = parseInt( ( data.rows[ area + '_' + row ] || {} ).columns || 3, 10 );
		return all.slice( 0, Math.max( 1, Math.min( 4, n ) ) );
	}

	function layout( area, device ) {
		data[ area ] = data[ area ] || {};
		if ( ! data[ area ][ device ] ) {
			data[ area ][ device ] = {};
		}
		var l = data[ area ][ device ];
		cfg.rows.forEach( function ( row ) {
			l[ row ] = l[ row ] || {};
			cfg.zones[ area ].forEach( function ( z ) {
				if ( ! Array.isArray( l[ row ][ z ] ) ) {
					l[ row ][ z ] = [];
				}
			} );
		} );
		return l;
	}

	function find( l, id ) {
		var found = null;
		cfg.rows.forEach( function ( row ) {
			Object.keys( l[ row ] ).forEach( function ( z ) {
				var i = l[ row ][ z ].indexOf( id );
				if ( -1 !== i ) {
					found = { row: row, zone: z, index: i };
				}
			} );
		} );
		return found;
	}

	function zoneName( row, zone ) {
		return t.rows[ row ] + ', ' + t.zones[ zone ];
	}

	function elementFits( id, area ) {
		var e = cfg.elements[ id ];
		return e && ( 'both' === e.area || area === e.area );
	}

	function settingsFor( id ) {
		var e = cfg.elements[ id ];
		data.elements = data.elements && ! Array.isArray( data.elements ) ? data.elements : {};
		if ( ! data.elements[ id ] ) {
			data.elements[ id ] = {};
		}
		Object.keys( e.fields || {} ).forEach( function ( f ) {
			if ( undefined === data.elements[ id ][ f ] ) {
				data.elements[ id ][ f ] = JSON.parse( JSON.stringify( e.fields[ f ][ 'default' ] ) );
			}
		} );
		return data.elements[ id ];
	}

	// Rendering ----------------------------------------------------------------
	function render( focusSelector ) {
		app.textContent = '';
		var area = state.area;
		var devices = cfg.config[ area ].devices;
		if ( ! devices[ state.device ] ) {
			state.device = 'desktop';
		}

		// Area tabs.
		var tabs = el( 'div', { class: 'hf-tabs', role: 'tablist', 'aria-label': t.areas } );
		[ [ 'header', t.tabHeader ], [ 'footer', t.tabFooter ] ].forEach( function ( a ) {
			var label = a[ 1 ];
			tabs.appendChild( el( 'button', {
				type: 'button',
				role: 'tab',
				class: 'hf-tab',
				id: 'hf-tab-' + a[ 0 ],
				'aria-selected': area === a[ 0 ] ? 'true' : 'false',
				'aria-controls': 'hf-panel',
				tabindex: area === a[ 0 ] ? '0' : '-1',
				text: label,
				onclick: function () {
					state.area = a[ 0 ];
					state.device = 'desktop';
					render( '#hf-tab-' + a[ 0 ] );
				},
				onkeydown: function ( e ) {
					if ( 'ArrowRight' === e.key || 'ArrowLeft' === e.key ) {
						e.preventDefault();
						state.area = 'header' === state.area ? 'footer' : 'header';
						render( '#hf-tab-' + state.area );
					}
				},
			} ) );
		} );
		app.appendChild( tabs );

		var panel = el( 'div', { class: 'hf-panel', id: 'hf-panel', role: 'tabpanel', 'aria-labelledby': 'hf-tab-' + area } );
		app.appendChild( panel );

		// Enable switch.
		var enabledKey = area + '_enabled';
		var sw = el( 'input', {
			type: 'checkbox',
			id: 'hf-enabled',
			class: 'hf-switch__input',
			onchange: function ( e ) {
				data[ enabledKey ] = e.target.checked;
				changed();
				render( '#hf-enabled' );
			},
		} );
		sw.checked = !! data[ enabledKey ];
		panel.appendChild( el( 'div', { class: 'hf-enable' }, [
			el( 'label', { class: 'hf-switch', for: 'hf-enabled' }, [ sw, el( 'span', { class: 'hf-switch__track', 'aria-hidden': 'true' } ), el( 'span', { text: 'header' === area ? t.useHeader : t.useFooter } ) ] ),
			el( 'span', { class: 'hf-enable__state ' + ( data[ enabledKey ] ? 'is-on' : 'is-off' ), text: data[ enabledKey ] ? t.builderOn : t.builderOff } ),
		] ) );

		// Device tabs.
		var deviceIds = Object.keys( devices );
		if ( deviceIds.length > 1 ) {
			var dev = el( 'div', { class: 'hf-devices', role: 'group', 'aria-label': t.devices } );
			deviceIds.forEach( function ( d ) {
				var info = devices[ d ];
				dev.appendChild( el( 'button', {
					type: 'button',
					class: 'button hf-device-btn',
					id: 'hf-device-' + d,
					'aria-pressed': state.device === d ? 'true' : 'false',
					onclick: function () {
						state.device = d;
						render( '#hf-device-' + d );
					},
				}, [ el( 'span', { class: 'dashicons ' + ( 'desktop' === d ? 'dashicons-desktop' : 'dashicons-smartphone' ), 'aria-hidden': 'true' } ), info.label, info.locked ? el( 'span', { class: 'hf-badge', text: t.pro } ) : null ] ) );
			} );
			panel.appendChild( dev );
		}

		var deviceInfo = devices[ state.device ];
		if ( deviceInfo.locked ) {
			panel.appendChild( el( 'div', { class: 'hf-locked-device notice notice-warning inline' }, [
				el( 'p', { text: t.lockedDevice } ),
				cfg.licenseUrl ? el( 'p', {}, [ el( 'a', { class: 'button button-primary', href: cfg.licenseUrl, text: t.activate } ) ] ) : null,
			] ) );
			bindFocus( focusSelector );
			return;
		}

		var l = layout( area, state.device );
		var grid = el( 'div', { class: 'hf-grid hf-grid--' + area } );
		panel.appendChild( el( 'p', { class: 'hf-help', id: 'hf-move-help', text: t.moveHelp } ) );
		cfg.rows.forEach( function ( row ) {
			var rowEl = el( 'div', { class: 'hf-row-edit', 'data-row': row } );
			var rowSettings = el( 'button', {
				type: 'button',
				class: 'hf-row-edit__settings',
				id: 'hf-row-' + row,
				'aria-label': sprintf( t.rowSettings, t.rows[ row ] ),
				onclick: function () {
					openDrawer( { type: 'row', row: row }, '#hf-row-' + row );
				},
			}, [ el( 'span', { class: 'dashicons dashicons-admin-generic', 'aria-hidden': 'true' } ) ] );
			rowEl.appendChild( el( 'div', { class: 'hf-row-edit__head' }, [ el( 'span', { class: 'hf-row-edit__label', text: t.rows[ row ] } ), rowSettings ] ) );
			var zonesWrap = el( 'div', { class: 'hf-row-edit__zones', style: '--hf-cols:' + zonesFor( area, row ).length } );
			zonesFor( area, row ).forEach( function ( zone ) {
				zonesWrap.appendChild( renderZone( l, row, zone ) );
			} );
			rowEl.appendChild( zonesWrap );
			grid.appendChild( rowEl );
		} );
		panel.appendChild( grid );

		if ( 'header' === area && deviceIds.length < 2 ) {
			panel.appendChild( el( 'p', { class: 'hf-note' }, [ el( 'span', { class: 'dashicons dashicons-smartphone', 'aria-hidden': 'true' } ), ' ' + t.mobileAuto ] ) );
		} else if ( 'header' === area && 'desktop' !== state.device ) {
			panel.appendChild( el( 'p', { class: 'hf-note', text: t.mobileEmpty } ) );
		}
		bindFocus( focusSelector );
	}

	function bindFocus( selector ) {
		if ( selector ) {
			var node = app.querySelector( selector );
			if ( node ) {
				node.focus();
			}
		}
	}

	function renderZone( l, row, zone ) {
		var area = state.area;
		var ids = l[ row ][ zone ];
		var list = el( 'ul', { class: 'hf-zone-edit__list', 'aria-label': zoneName( row, zone ) } );
		ids.forEach( function ( id ) {
			if ( cfg.elements[ id ] ) {
				list.appendChild( renderChip( id, row, zone ) );
			}
		} );
		var zoneEl = el( 'div', { class: 'hf-zone-edit hf-zone-edit--' + zone + ( ids.length ? '' : ' is-empty' ), 'data-row': row, 'data-zone': zone }, [
			el( 'span', { class: 'hf-zone-edit__label', text: t.zones[ zone ], 'aria-hidden': 'true' } ),
			list,
			el( 'button', {
				type: 'button',
				class: 'hf-zone-edit__add',
				id: 'hf-add-' + row + '-' + zone,
				'aria-label': sprintf( t.addTo, zoneName( row, zone ) ),
				'aria-haspopup': 'true',
				'aria-expanded': 'false',
				onclick: function ( e ) {
					openPicker( e.currentTarget, row, zone );
				},
			}, [ el( 'span', { class: 'dashicons dashicons-plus-alt2', 'aria-hidden': 'true' } ) ] ),
		] );

		zoneEl.addEventListener( 'dragover', function ( e ) {
			if ( ! dragId ) {
				return;
			}
			e.preventDefault();
			zoneEl.classList.add( 'is-over' );
		} );
		zoneEl.addEventListener( 'dragleave', function ( e ) {
			if ( ! zoneEl.contains( e.relatedTarget ) ) {
				zoneEl.classList.remove( 'is-over' );
			}
		} );
		zoneEl.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
			zoneEl.classList.remove( 'is-over' );
			if ( ! dragId ) {
				return;
			}
			var chips = Array.prototype.slice.call( list.querySelectorAll( '.hf-chip' ) ).filter( function ( c ) {
				return c.getAttribute( 'data-id' ) !== dragId;
			} );
			var index = chips.length;
			for ( var i = 0; i < chips.length; i++ ) {
				var r = chips[ i ].getBoundingClientRect();
				var mid = r.left + r.width / 2;
				if ( ( ! rtl && e.clientX < mid ) || ( rtl && e.clientX > mid ) ) {
					index = i;
					break;
				}
			}
			moveTo( dragId, row, zone, index );
			var moved = dragId;
			dragId = null;
			render( '.hf-chip[data-id="' + moved + '"] .hf-chip__label' );
			speak( sprintf( t.moved, cfg.elements[ moved ].label, zoneName( row, zone ) ) );
		} );
		unused( area );
		return zoneEl;
	}

	function unused() {}

	function renderChip( id, row, zone ) {
		var e = cfg.elements[ id ];
		var hasFields = Object.keys( e.fields || {} ).length > 0;
		var chip = el( 'li', { class: 'hf-chip' + ( e.locked ? ' is-locked' : '' ), 'data-id': id, draggable: e.locked ? 'false' : 'true' }, [
			el( 'button', {
				type: 'button',
				class: 'hf-chip__label',
				'aria-describedby': 'hf-move-help',
				title: e.description || '',
				onkeydown: function ( ev ) {
					keyMove( ev, id );
				},
				onclick: function () {
					if ( hasFields && ! e.locked ) {
						openDrawer( { type: 'element', id: id }, '.hf-chip[data-id="' + id + '"] .hf-chip__label' );
					}
				},
			}, [ el( 'span', { class: 'dashicons ' + e.icon, 'aria-hidden': 'true' } ), el( 'span', { text: e.label } ), e.pro ? el( 'span', { class: 'hf-badge', text: t.pro } ) : null, e.locked ? el( 'span', { class: 'dashicons dashicons-lock', 'aria-label': t.locked, role: 'img' } ) : null ] ),
			hasFields && ! e.locked ? el( 'button', {
				type: 'button',
				class: 'hf-chip__icon',
				'aria-label': sprintf( t.settingsFor, e.label ),
				onclick: function () {
					openDrawer( { type: 'element', id: id }, '.hf-chip[data-id="' + id + '"] .hf-chip__label' );
				},
			}, [ el( 'span', { class: 'dashicons dashicons-admin-generic', 'aria-hidden': 'true' } ) ] ) : null,
			el( 'button', {
				type: 'button',
				class: 'hf-chip__icon hf-chip__remove',
				'aria-label': sprintf( t.remove, e.label ),
				onclick: function () {
					var l = layout( state.area, state.device );
					l[ row ][ zone ] = l[ row ][ zone ].filter( function ( x ) {
						return x !== id;
					} );
					changed();
					render( '#hf-add-' + row + '-' + zone );
					speak( sprintf( t.removed, e.label ) );
				},
			}, [ el( 'span', { class: 'dashicons dashicons-no-alt', 'aria-hidden': 'true' } ) ] ),
		] );
		chip.addEventListener( 'dragstart', function ( ev ) {
			dragId = id;
			chip.classList.add( 'is-dragging' );
			ev.dataTransfer.effectAllowed = 'move';
			ev.dataTransfer.setData( 'text/plain', id );
		} );
		chip.addEventListener( 'dragend', function () {
			dragId = null;
			chip.classList.remove( 'is-dragging' );
		} );
		return chip;
	}

	function moveTo( id, row, zone, index ) {
		var l = layout( state.area, state.device );
		var from = find( l, id );
		if ( from ) {
			l[ from.row ][ from.zone ].splice( from.index, 1 );
			if ( from.row === row && from.zone === zone && from.index < index ) {
				index = Math.max( 0, index );
			}
		}
		var list = l[ row ][ zone ];
		list.splice( Math.min( index, list.length ), 0, id );
		changed();
	}

	// Keyboard move: arrows step through positions in reading order across zones.
	function keyMove( ev, id ) {
		var forward = rtl ? 'ArrowLeft' : 'ArrowRight';
		var back = rtl ? 'ArrowRight' : 'ArrowLeft';
		if ( ev.key !== forward && ev.key !== back ) {
			return;
		}
		if ( cfg.elements[ id ].locked ) {
			return;
		}
		ev.preventDefault();
		var l = layout( state.area, state.device );
		var slots = [];
		cfg.rows.forEach( function ( row ) {
			zonesFor( state.area, row ).forEach( function ( zone ) {
				slots.push( [ row, zone ] );
			} );
		} );
		var at = find( l, id );
		var si = slots.findIndex( function ( s ) {
			return s[ 0 ] === at.row && s[ 1 ] === at.zone;
		} );
		var len = l[ at.row ][ at.zone ].length;
		var target;
		if ( ev.key === forward ) {
			if ( at.index < len - 1 ) {
				target = [ at.row, at.zone, at.index + 1 ];
			} else if ( si < slots.length - 1 ) {
				target = [ slots[ si + 1 ][ 0 ], slots[ si + 1 ][ 1 ], 0 ];
			}
		} else if ( at.index > 0 ) {
			target = [ at.row, at.zone, at.index - 1 ];
		} else if ( si > 0 ) {
			var prev = slots[ si - 1 ];
			target = [ prev[ 0 ], prev[ 1 ], l[ prev[ 0 ] ][ prev[ 1 ] ].length ];
		}
		if ( ! target ) {
			return;
		}
		l[ at.row ][ at.zone ].splice( at.index, 1 );
		l[ target[ 0 ] ][ target[ 1 ] ].splice( target[ 2 ], 0, id );
		changed();
		render( '.hf-chip[data-id="' + id + '"] .hf-chip__label' );
		speak( sprintf( t.moved, cfg.elements[ id ].label, zoneName( target[ 0 ], target[ 1 ] ) ) );
	}

	// "+" picker -----------------------------------------------------------------
	var picker = null;

	function closePicker( focusBack ) {
		if ( ! picker ) {
			return;
		}
		var opener = picker.opener;
		picker.node.remove();
		opener.setAttribute( 'aria-expanded', 'false' );
		picker = null;
		if ( focusBack ) {
			opener.focus();
		}
	}

	function openPicker( opener, row, zone ) {
		if ( picker && picker.opener === opener ) {
			closePicker( true );
			return;
		}
		closePicker( false );
		var l = layout( state.area, state.device );
		var available = Object.keys( cfg.elements ).filter( function ( id ) {
			return elementFits( id, state.area ) && ! find( l, id );
		} );
		var menu = el( 'div', { class: 'hf-picker', role: 'dialog', 'aria-label': sprintf( t.addTo, zoneName( row, zone ) ) } );
		if ( ! available.length ) {
			menu.appendChild( el( 'p', { text: t.noneLeft } ) );
		}
		var listEl = el( 'ul', {} );
		available.forEach( function ( id ) {
			var e = cfg.elements[ id ];
			listEl.appendChild( el( 'li', {}, [ el( 'button', {
				type: 'button',
				class: 'hf-picker__item',
				disabled: e.locked ? true : null,
				onclick: function () {
					closePicker( false );
					var list = layout( state.area, state.device )[ row ][ zone ];
					list.push( id );
					changed();
					render( '.hf-chip[data-id="' + id + '"] .hf-chip__label' );
					speak( sprintf( t.added, e.label, zoneName( row, zone ) ) );
				},
			}, [ el( 'span', { class: 'dashicons ' + e.icon, 'aria-hidden': 'true' } ), el( 'span', { class: 'hf-picker__text' }, [ el( 'strong', { text: e.label } ), e.description ? el( 'small', { text: e.locked ? t.locked : e.description } ) : null ] ), e.pro ? el( 'span', { class: 'hf-badge', text: t.pro } ) : null ] ) ] ) );
		} );
		menu.appendChild( listEl );
		menu.addEventListener( 'keydown', function ( e ) {
			var items = Array.prototype.slice.call( menu.querySelectorAll( 'button:not([disabled])' ) );
			var i = items.indexOf( document.activeElement );
			if ( 'Escape' === e.key ) {
				e.preventDefault();
				closePicker( true );
			} else if ( 'ArrowDown' === e.key && items.length ) {
				e.preventDefault();
				items[ ( i + 1 ) % items.length ].focus();
			} else if ( 'ArrowUp' === e.key && items.length ) {
				e.preventDefault();
				items[ ( i - 1 + items.length ) % items.length ].focus();
			} else if ( 'Tab' === e.key ) {
				closePicker( false );
			}
		} );
		opener.parentNode.appendChild( menu );
		opener.setAttribute( 'aria-expanded', 'true' );
		picker = { node: menu, opener: opener };
		var first = menu.querySelector( 'button:not([disabled])' );
		if ( first ) {
			first.focus();
		}
	}

	document.addEventListener( 'click', function ( e ) {
		if ( picker && ! picker.node.contains( e.target ) && ! picker.opener.contains( e.target ) ) {
			closePicker( false );
		}
	} );

	// Settings drawer ------------------------------------------------------------
	var drawer = null;

	function closeDrawer() {
		if ( ! drawer ) {
			return;
		}
		var back = drawer.back;
		drawer.node.remove();
		drawer = null;
		render( back );
	}

	function field( id, def, value, onChange ) {
		var fid = 'hf-f-' + ( ++uid );
		var wrap = el( 'div', { class: 'hf-field hf-field--' + def.type } );
		var control;
		switch ( def.type ) {
			case 'checkbox':
				control = el( 'input', { type: 'checkbox', id: fid, onchange: function ( e ) {
					onChange( e.target.checked );
				} } );
				control.checked = !! value;
				wrap.appendChild( el( 'label', { for: fid }, [ control, ' ' + def.label ] ) );
				return wrap;
			case 'select':
				control = el( 'select', { id: fid, onchange: function ( e ) {
					onChange( e.target.value );
				} } );
				Object.keys( def.choices ).forEach( function ( k ) {
					var o = el( 'option', { value: k, text: def.choices[ k ] } );
					if ( String( value ) === k ) {
						o.selected = true;
					}
					control.appendChild( o );
				} );
				break;
			case 'html':
				control = el( 'textarea', { id: fid, rows: '4', oninput: function ( e ) {
					onChange( e.target.value );
				} } );
				control.value = value || '';
				break;
			case 'number':
				control = el( 'input', { type: 'number', id: fid, min: def.min, max: def.max, oninput: function ( e ) {
					onChange( e.target.value );
				} } );
				control.value = value;
				break;
			case 'color':
				var picker2 = el( 'input', { type: 'color', 'aria-hidden': 'true', tabindex: '-1', class: 'hf-color__swatch' } );
				control = el( 'input', { type: 'text', id: fid, class: 'hf-color__text', placeholder: '#1B2A4A', pattern: '#[0-9a-fA-F]{3,6}', oninput: function ( e ) {
					onChange( e.target.value );
					if ( /^#[0-9a-f]{6}$/i.test( e.target.value ) ) {
						picker2.value = e.target.value;
					}
				} } );
				control.value = value || '';
				picker2.value = /^#[0-9a-f]{6}$/i.test( value || '' ) ? value : '#ffffff';
				picker2.addEventListener( 'input', function () {
					control.value = picker2.value;
					onChange( picker2.value );
				} );
				wrap.appendChild( el( 'label', { for: fid, text: def.label } ) );
				wrap.appendChild( el( 'div', { class: 'hf-color' }, [ picker2, control ] ) );
				return wrap;
			case 'links':
				return linksField( def, value, onChange );
			case 'select_post':
				control = el( 'select', { id: fid, onchange: function ( e ) {
					onChange( e.target.value );
				} } );
				Object.keys( def.choices || {} ).forEach( function ( k ) {
					var o = el( 'option', { value: k, text: def.choices[ k ] } );
					if ( String( value ) === k ) {
						o.selected = true;
					}
					control.appendChild( o );
				} );
				break;
			default:
				control = el( 'input', { type: 'url' === def.type ? 'text' : 'text', id: fid, oninput: function ( e ) {
					onChange( e.target.value );
				} } );
				control.value = value || '';
		}
		wrap.appendChild( el( 'label', { for: fid, text: def.label } ) );
		wrap.appendChild( control );
		if ( def.help ) {
			wrap.appendChild( el( 'p', { class: 'description', text: def.help } ) );
		}
		unused( id );
		return wrap;
	}

	function linksField( def, value, onChange ) {
		var links = Array.isArray( value ) ? value : [];
		var wrap = el( 'fieldset', { class: 'hf-field hf-links' }, [ el( 'legend', { text: def.label } ) ] );
		var list = el( 'ol', { class: 'hf-links__list' } );
		function draw( focusLast ) {
			list.textContent = '';
			links.forEach( function ( link, i ) {
				var sid = 'hf-l-' + ( ++uid );
				var uidUrl = 'hf-l-' + ( ++uid );
				var sel = el( 'select', { id: sid, onchange: function ( e ) {
					link.network = e.target.value;
					onChange( links );
				} } );
				Object.keys( def.choices ).forEach( function ( k ) {
					var o = el( 'option', { value: k, text: def.choices[ k ] } );
					if ( link.network === k ) {
						o.selected = true;
					}
					sel.appendChild( o );
				} );
				var url = el( 'input', { type: 'text', id: uidUrl, oninput: function ( e ) {
					link.url = e.target.value;
					onChange( links );
				} } );
				url.value = link.url || '';
				list.appendChild( el( 'li', { class: 'hf-links__item' }, [
					el( 'label', { class: 'screen-reader-text', for: sid, text: t.network } ), sel,
					el( 'label', { class: 'screen-reader-text', for: uidUrl, text: t.url } ), url,
					el( 'button', { type: 'button', class: 'button-link hf-links__remove', 'aria-label': t.removeLink + ' ' + ( i + 1 ), onclick: function () {
						links.splice( i, 1 );
						onChange( links );
						draw( true );
					} }, [ el( 'span', { class: 'dashicons dashicons-trash', 'aria-hidden': 'true' } ) ] ),
				] ) );
			} );
			if ( focusLast ) {
				var all = list.querySelectorAll( 'select' );
				( all.length ? all[ all.length - 1 ] : addBtn ).focus();
			}
		}
		var addBtn = el( 'button', { type: 'button', class: 'button', text: t.addLink, onclick: function () {
			links.push( { network: Object.keys( def.choices )[ 0 ], url: '' } );
			onChange( links );
			draw( true );
		} } );
		draw( false );
		wrap.appendChild( list );
		wrap.appendChild( addBtn );
		return wrap;
	}

	function openDrawer( target, back ) {
		closePicker( false );
		if ( drawer ) {
			drawer.node.remove();
		}
		var title;
		var fields;
		var store;
		if ( 'row' === target.type ) {
			var key = state.area + '_' + target.row;
			data.rows[ key ] = data.rows[ key ] || {};
			store = data.rows[ key ];
			fields = cfg.rowFields[ state.area ];
			title = sprintf( t.rowSettings, t.rows[ target.row ] );
			Object.keys( fields ).forEach( function ( f ) {
				if ( undefined === store[ f ] ) {
					store[ f ] = fields[ f ][ 'default' ];
				}
			} );
		} else {
			var e = cfg.elements[ target.id ];
			store = settingsFor( target.id );
			fields = e.fields;
			title = sprintf( t.settingsFor, e.label );
		}
		var headingId = 'hf-drawer-title';
		var node = el( 'div', { class: 'hf-drawer', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': headingId } );
		var inner = el( 'div', { class: 'hf-drawer__inner' }, [
			el( 'div', { class: 'hf-drawer__head' }, [
				el( 'h2', { id: headingId, text: title } ),
				el( 'button', { type: 'button', class: 'hf-chip__icon', 'aria-label': t.close, onclick: closeDrawer }, [ el( 'span', { class: 'dashicons dashicons-no-alt', 'aria-hidden': 'true' } ) ] ),
			] ),
		] );
		if ( 'element' === target.type && cfg.elements[ target.id ].description ) {
			inner.appendChild( el( 'p', { class: 'description', text: cfg.elements[ target.id ].description } ) );
		}
		Object.keys( fields ).forEach( function ( f ) {
			inner.appendChild( field( f, fields[ f ], store[ f ], function ( v ) {
				store[ f ] = v;
				changed();
			} ) );
		} );
		inner.appendChild( el( 'p', {}, [ el( 'button', { type: 'button', class: 'button button-primary', text: t.done, onclick: closeDrawer } ) ] ) );
		node.appendChild( el( 'div', { class: 'hf-drawer__backdrop', onclick: closeDrawer } ) );
		node.appendChild( inner );
		node.addEventListener( 'keydown', function ( ev ) {
			if ( 'Escape' === ev.key ) {
				ev.preventDefault();
				closeDrawer();
				return;
			}
			if ( 'Tab' === ev.key ) {
				var f = Array.prototype.slice.call( inner.querySelectorAll( 'button, input, select, textarea' ) ).filter( function ( n ) {
					return ! n.disabled && -1 !== n.tabIndex;
				} );
				if ( ev.shiftKey && document.activeElement === f[ 0 ] ) {
					ev.preventDefault();
					f[ f.length - 1 ].focus();
				} else if ( ! ev.shiftKey && document.activeElement === f[ f.length - 1 ] ) {
					ev.preventDefault();
					f[ 0 ].focus();
				}
			}
		} );
		document.body.appendChild( node );
		drawer = { node: node, back: back };
		var first = inner.querySelector( 'input, select, textarea' ) || inner.querySelector( 'button' );
		first.focus();
	}

	// Form, unsaved warning, preview --------------------------------------------
	var form = document.getElementById( 'sanctoria-hf-form' );
	form.addEventListener( 'submit', function () {
		save();
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = t.unsaved;
		}
	} );
	document.querySelectorAll( '.sanctoria-hf-preview__sizes button' ).forEach( function ( b, i, all ) {
		b.addEventListener( 'click', function () {
			var frame = document.querySelector( '.sanctoria-hf-preview__frame iframe' );
			frame.style.width = b.getAttribute( 'data-width' );
			all.forEach( function ( o ) {
				o.setAttribute( 'aria-pressed', o === b ? 'true' : 'false' );
			} );
		} );
	} );
	var reset = document.querySelector( '.sanctoria-hf-reset button' );
	if ( reset ) {
		reset.addEventListener( 'click', function ( e ) {
			if ( ! window.confirm( reset.getAttribute( 'data-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	}

	save();
	render();
} )();
