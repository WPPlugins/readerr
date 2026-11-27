/* Readerr panel in the post editor (§13.4). No build step: wp.* globals only. */
( function ( wp, config ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var registerPlugin = wp.plugins.registerPlugin;
	var PluginDocumentSettingPanel = ( wp.editor && wp.editor.PluginDocumentSettingPanel ) || wp.editPost.PluginDocumentSettingPanel;
	var useEntityProp = wp.coreData.useEntityProp;
	var useSelect = wp.data.useSelect;
	var CheckboxControl = wp.components.CheckboxControl;
	var SelectControl = wp.components.SelectControl;
	var Notice = wp.components.Notice;
	var Fragment = wp.element.Fragment;

	// Help-centre topics (https://readerr.app/help/<slug>); opened in a new tab so the editor keeps its state.
	var HELP_BASE = 'https://readerr.app/help/';

	// The panel's controls carry no bottom margin of their own (WordPress 7.1 and 7.2).
	var GAP = { marginBottom: '16px' };

	function helpLink( slug, label ) {
		return el( 'a', { href: HELP_BASE + slug, target: '_blank', rel: 'noopener' }, label );
	}

	var STATUS = {
		'': __( 'Not generated', 'readerr' ),
		queued: __( 'Queued', 'readerr' ),
		published: __( 'Generated', 'readerr' ),
		needs_review: __( 'Held for review', 'readerr' ),
		quota_exceeded: __( 'Character limit reached - no audio', 'readerr' ),
		text_too_long: __( 'Text too long - no audio', 'readerr' ),
		error: __( 'Error - check the Readerr settings', 'readerr' )
	};

	// The estimate counts what the service bills: a port of
	// readerr_service.extract.extract_text (service/src/readerr_service/extract.py).
	// Keep the two in step — an estimate above the bill tells an editor a post
	// will not fit when it will.
	var TEXT_BLOCKS = { paragraph: 1, heading: 1, list: 1, 'list-item': 1, quote: 1 };
	var LAYOUT_BLOCKS = { group: 1, columns: 1, column: 1 };
	var MARKER = /<!--\s*(\/)?wp:([a-z0-9\/-]+)(?:\s+\{[\s\S]*?\})?\s*(\/)?-->/g;
	var DROP_TAGS = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, NAV: 1, HEADER: 1, FOOTER: 1, ASIDE: 1, FORM: 1, IFRAME: 1, FIGURE: 1 };
	var BLOCK_TAGS = { P: 1, H1: 1, H2: 1, H3: 1, H4: 1, H5: 1, H6: 1, LI: 1, BLOCKQUOTE: 1 };
	var LANDMARK_ROLES = [ 'navigation', 'banner', 'contentinfo', 'complementary' ];
	var HINTS = [ 'related', 'newsletter', 'author-bio', 'gallery', 'advert', 'breadcrumb' ];
	var PICTOGRAPHS = /[\u{1F000}-\u{1FAFF}⌀-⏿☀-➿⬀-⯿︀-️‍⃣\u{E0020}-\u{E007F}]/gu;

	function keepTextBlocks( html ) {
		var kept = [];
		var stack = [];
		var pos = 0;
		var m;
		MARKER.lastIndex = 0;
		while ( ( m = MARKER.exec( html ) ) ) {
			if ( stack.every( function ( name ) { return TEXT_BLOCKS[ name ] || LAYOUT_BLOCKS[ name ]; } ) ) {
				kept.push( html.slice( pos, m.index ) );
			}
			pos = m.index + m[ 0 ].length;
			if ( m[ 3 ] ) {
				continue;
			}
			if ( m[ 1 ] ) {
				var at = stack.lastIndexOf( m[ 2 ] );
				if ( at >= 0 ) {
					stack.length = at;
				}
			} else {
				stack.push( m[ 2 ] );
			}
		}
		if ( ! stack.length ) {
			kept.push( html.slice( pos ) );
		}
		return kept.join( '' );
	}

	function isBoilerplate( node ) {
		if ( DROP_TAGS[ node.tagName ] || node.hasAttribute( 'data-readerr-skip' ) ) {
			return true;
		}
		if ( LANDMARK_ROLES.indexOf( ( node.getAttribute( 'role' ) || '' ).toLowerCase() ) >= 0 ) {
			return true;
		}
		if ( ( node.getAttribute( 'rel' ) || '' ).toLowerCase().split( /\s+/ ).indexOf( 'sponsored' ) >= 0 ) {
			return true;
		}
		var hint = ( ( node.getAttribute( 'class' ) || '' ) + ' ' + ( node.getAttribute( 'id' ) || '' ) ).toLowerCase();
		if ( hint.split( /\s+/ ).indexOf( 'readerr-skip' ) >= 0 || hint.split( /[\s_-]+/ ).indexOf( 'cta' ) >= 0 ) {
			return true;
		}
		return HINTS.some( function ( h ) { return hint.indexOf( h ) >= 0; } );
	}

	function clean( text ) {
		return text.replace( PICTOGRAPHS, '' ).replace( /\s+/g, ' ' ).trim();
	}

	function flush( blocks, buffer ) {
		var text = clean( buffer.join( '' ) );
		if ( text ) {
			blocks.push( text );
		}
		buffer.length = 0;
	}

	function walk( node, blocks, buffer ) {
		Array.prototype.forEach.call( node.childNodes, function ( child ) {
			if ( child.nodeType === 3 ) {
				buffer.push( child.data );
			} else if ( child.nodeType !== 1 ) {
				return;
			} else if ( child.tagName === 'BR' ) {
				buffer.push( ' ' );
			} else if ( BLOCK_TAGS[ child.tagName ] ) {
				flush( blocks, buffer );
				var own = [];
				walk( child, blocks, own );
				var text = clean( own.join( '' ) );
				if ( text ) {
					blocks.push( /^H[1-6]$/.test( child.tagName ) ? text + '.' : text );
				}
			} else {
				walk( child, blocks, buffer );
			}
		} );
	}

	function textLength( html ) {
		var body = new DOMParser().parseFromString( keepTextBlocks( html || '' ), 'text/html' ).body;
		Array.prototype.forEach.call( body.querySelectorAll( '*' ), function ( node ) {
			if ( node.isConnected && isBoilerplate( node ) ) {
				node.remove();
			}
		} );
		var blocks = [];
		var buffer = [];
		walk( body, blocks, buffer );
		flush( blocks, buffer );
		// Code points, as the service counts them (Python len()).
		return Array.from( blocks.join( '\n\n' ) ).length;
	}

	/**
	 * Spec §6.1: the same grace-week nudge the settings screen shows
	 * (Readerr_Settings::render_access_notice()). Silent when there is
	 * nothing to say — no state, no grace, or no end date to show.
	 */
	function graceNotice() {
		if ( ! config.access || config.access.state !== 'grace' || ! config.access.endsAt ) {
			return null;
		}
		var date = new Date( config.access.endsAt ).toLocaleDateString();
		return el(
			Notice,
			{ status: 'warning', isDismissible: false },
			el( 'p', null, sprintf(
				/* translators: %s: formatted date the grace week ends */
				__( 'Trial ended - players keep playing until %s.', 'readerr' ),
				date
			) ),
			el( 'a', { href: config.access.billingUrl, target: '_blank', rel: 'noreferrer' }, __( 'Choose a plan', 'readerr' ) )
		);
	}

	function ReaderrPanel() {
		var postType = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostType();
		}, [] );
		var content = useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostContent();
		}, [] );
		// From the saved post, not the edits: refreshed by every save (Readerr_Editor::register_rest_fields()).
		var stale = useSelect( function ( select ) {
			return select( 'core/editor' ).getCurrentPostAttribute( 'readerr_stale' );
		}, [] );
		// Unsaved title or content: a save would change the text the audio is made from.
		var textEdited = useSelect( function ( select ) {
			var edits = select( 'core/editor' ).getPostEdits();
			return 'title' in edits || 'content' in edits || 'blocks' in edits;
		}, [] );
		var entity = useEntityProp( 'postType', postType || 'post', 'meta' );
		var meta = entity[ 0 ] || {};
		var setMeta = entity[ 1 ];
		if ( postType !== 'post' ) {
			return null;
		}
		var choice = meta._readerr_enabled || '';
		var enabled = choice === 'yes' || ( choice !== 'no' && config.generateByDefault );
		var length = textLength( content );
		// The checkbox only shows where it can act: ready audio
		// (Readerr_Sync::keeps_audio()) and a text that differs from it, saved
		// or not; with the same text a save sends nothing either way. '' follows
		// the portal setting; the choice holds for one save, and the save's own
		// response brings back ''.
		var canKeep = meta._readerr_status === 'published' && !! meta._readerr_path && ( stale || textEdited );
		var onSave = meta._readerr_on_save || '';
		var keep = onSave ? onSave === 'keep' : config.onUpdate === 'keep';

		// Only the changed key: core-data merges meta edits. The service-owned
		// keys may still ride along in the save (the merge copies the whole
		// edited meta); the server drops them — see Readerr_Meta::drop_service_owned().
		function update( key, value ) {
			var edit = {};
			edit[ key ] = value;
			setMeta( edit );
		}

		var cost = config.maxLength && length > config.maxLength
			? sprintf(
				/* translators: 1: estimated character count, 2: maximum character count for audio */
				__( 'Estimated cost: ~%1$s characters (above the %2$s-character maximum - no audio)', 'readerr' ),
				length.toLocaleString(),
				config.maxLength.toLocaleString()
			)
			: length < config.minLength
			? sprintf(
				/* translators: 1: estimated character count, 2: minimum character count required for audio */
				__( 'Estimated cost: ~%1$s characters (below the %2$s-character minimum - no audio)', 'readerr' ),
				length.toLocaleString(),
				config.minLength
			)
			: sprintf(
				/* translators: %s: estimated character count */
				__( 'Estimated cost: ~%s characters', 'readerr' ),
				length.toLocaleString()
			);

		return el(
			PluginDocumentSettingPanel,
			{ name: 'readerr', title: __( 'Readerr audio', 'readerr' ) },
			graceNotice(),
			el( 'div', { style: GAP }, el( CheckboxControl, {
				label: __( 'Generate audio', 'readerr' ),
				checked: enabled,
				onChange: function ( value ) {
					update( '_readerr_enabled', value ? 'yes' : 'no' );
				}
			} ) ),
			el( 'div', { style: GAP }, el( SelectControl, {
				label: __( 'Voice', 'readerr' ),
				value: meta._readerr_voice || '',
				options: config.voices,
				onChange: function ( value ) {
					update( '_readerr_voice', value );
				}
			} ) ),
			stale ? el(
				Notice,
				{ status: 'info', isDismissible: false },
				el( 'p', null, __( 'Audio is from an earlier version of this post.', 'readerr' ) )
			) : null,
			canKeep ? el( 'div', { style: GAP }, el( CheckboxControl, {
				label: __( 'Keep current audio', 'readerr' ),
				help: el(
					Fragment,
					null,
					__( 'Uncheck and update to generate new audio. A new voice always generates new audio.', 'readerr' ),
					' ',
					helpLink( 'editing-a-published-post', __( 'What happens when you edit a published post', 'readerr' ) )
				),
				checked: keep,
				onChange: function ( value ) {
					var wanted = value ? 'keep' : 'regenerate';
					update( '_readerr_on_save', wanted === config.onUpdate ? '' : wanted );
				}
			} ) ) : null,
			el( 'p', null, cost, ' ', helpLink( 'characters-and-limits', __( 'How characters are counted', 'readerr' ) ) ),
			el( 'p', null, sprintf(
				/* translators: %s: status label, e.g. "Queued" */
				__( 'Status: %s', 'readerr' ),
				STATUS[ meta._readerr_status || '' ] || meta._readerr_status
			), ' ', helpLink( 'audio-status-in-the-editor', __( 'What the audio statuses mean', 'readerr' ) ) ),
			meta._readerr_status === 'quota_exceeded' && config.access && config.access.billingUrl ? el(
				'p',
				null,
				el( 'a', { href: config.access.billingUrl, target: '_blank', rel: 'noreferrer' }, __( 'Choose a plan', 'readerr' ) )
			) : null,
			meta._readerr_status === 'text_too_long' ? el(
				Notice,
				{ status: 'warning', isDismissible: false },
				el( 'p', null, sprintf(
					/* translators: %s: maximum character count for audio */
					__( 'Audio is made for posts up to %s characters. Shorten the post or split it into parts, then update it.', 'readerr' ),
					( config.maxLength || 0 ).toLocaleString()
				) )
			) : null
		);
	}

	registerPlugin( 'readerr-sidebar', { render: ReaderrPanel } );
} )( window.wp, window.readerrEditor || { voices: [], generateByDefault: true, minLength: 0, maxLength: 0, onUpdate: 'keep', access: null } );
