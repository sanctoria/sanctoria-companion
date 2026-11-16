/**
 * Wishlist block (editor): a placeholder; the list is shown on the site.
 */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	wp.blocks.registerBlockType( 'sanctoria/wishlist', {
		edit: function () {
			return el(
				'div',
				wp.blockEditor.useBlockProps( { className: 'sc-wishlist-placeholder' } ),
				el( 'strong', null, __( 'Wishlist', 'sanctoria-companion' ) ),
				el( 'p', null, __( 'Visitors see the products they saved here, with add to cart and remove buttons.', 'sanctoria-companion' ) )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
