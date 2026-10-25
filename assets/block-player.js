/* Readerr player block (todo.md "Blok Gutenberga "Readerr player""). No build
 * step: wp.* globals only, same pattern as editor-sidebar.js. Dynamic block —
 * save() is null, the server (Readerr_Render::shortcode(), via block.json's
 * render_callback) decides what actually renders. */
( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var registerBlockType = wp.blocks.registerBlockType;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var useSelect = wp.data.useSelect;
	var useBlockProps = wp.blockEditor.useBlockProps;

	var STATUS = {
		'': __( 'Not generated', 'readerr' ),
		queued: __( 'Queued', 'readerr' ),
		published: __( 'Generated', 'readerr' ),
		needs_review: __( 'Held for review', 'readerr' ),
		quota_exceeded: __( 'Character limit reached - no audio', 'readerr' ),
		text_too_long: __( 'Text too long - no audio', 'readerr' ),
		error: __( 'Error - check the Readerr settings', 'readerr' )
	};

	function Edit() {
		var status = useSelect( function ( select ) {
			var meta = select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {};
			return meta._readerr_status || '';
		}, [] );

		// useBlockProps gives the wrapper the block's id, selection outline and
		// toolbar anchor (apiVersion 3); without it the block has no frame.
		var blockProps = useBlockProps( { className: 'readerr-player-placeholder' } );

		return el(
			'div',
			blockProps,
			el( 'p', null, __( 'The audio player will appear here', 'readerr' ) ),
			el( 'p', null, sprintf(
				/* translators: %s: status label, e.g. "Queued" */
				__( 'Status: %s', 'readerr' ),
				STATUS[ status ] || status
			) )
		);
	}

	registerBlockType( 'readerr/player', {
		edit: Edit,
		save: function () {
			return null;
		}
	} );
} )( window.wp );
