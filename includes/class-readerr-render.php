<?php
defined( 'ABSPATH' ) || exit;

final class Readerr_Render {
	/**
	 * What the shortcode leaves in the content for place_player() to find. An
	 * HTML comment, so a stray one — should anything ever strip our filter —
	 * is invisible to the reader.
	 */
	private const MARKER = '<!--readerr-player-->';

	/** wp_enqueue_script() handle for the player loader. */
	private const HANDLE = 'readerr-player';

	/** §8.1, verbatim — the same sentence the ID3 COMM frame carries. */
	public const LABELS = array(
		'pl' => 'Audio generowane przez AI (Readerr) - może zawierać błędy',
		'de' => 'KI-generiertes Audio (Readerr) - kann Fehler enthalten',
		'fr' => 'Audio généré par IA (Readerr) - peut contenir des erreurs',
		'en' => 'AI-generated audio (Readerr) - may contain errors',
		'es' => 'Audio generado por IA (Readerr) - puede contener errores',
		'pt' => 'Áudio gerado por IA (Readerr) - pode conter erros',
		'it' => 'Audio generato dall\'IA (Readerr) - può contenere errori',
		'nl' => 'Door AI gegenereerde audio (Readerr) - kan fouten bevatten',
	);

	/**
	 * Spec §14: the stage and the label hold the card's exact height before the
	 * module runs, inline so they win over theme classes and need no stylesheet.
	 */
	private const STAGE_STYLE = 'box-sizing:border-box;height:128px;display:flex;align-items:center;padding:0 12px;border-radius:16px;background:rgba(128,128,128,.08)';
	private const LABEL_STYLE = 'margin:8px 0 0;font-size:13px;line-height:20px';

	/** Spec §12 and §16: the reader-facing "coming soon" text, in the article language. */
	public const PENDING = array(
		'pl' => 'Wersja audio w przygotowaniu',
		'de' => 'Audioversion in Vorbereitung',
		'fr' => 'Version audio en préparation',
		'en' => 'Audio version coming soon',
		'es' => 'Versión de audio en preparación',
		'pt' => 'Versão em áudio em preparação',
		'it' => 'Versione audio in preparazione',
		'nl' => 'Audioversie in voorbereiding',
	);

	/** Spec §12: an older placeholder is a promise nobody is keeping. */
	public const PENDING_MAX_AGE_S = 3600;

	private const HEADPHONES = '<svg aria-hidden="true" focusable="false" width="20" height="20" viewBox="0 0 24 24" style="flex:none"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3.5" y="14" width="4.5" height="6.5" rx="1.6"/><rect x="16" y="14" width="4.5" height="6.5" rx="1.6"/></g></svg>';

	public static function register(): void {
		// After wpautop (10) and shortcodes (11), so neither rewraps our markup —
		// and so the shortcode's marker is already in the content when we look.
		add_filter( 'the_content', array( self::class, 'place_player' ), 20 );
		add_shortcode( 'readerr_player', array( self::class, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_player' ) );
		add_action( 'init', array( self::class, 'register_block' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue_block_editor_script' ) );
		add_filter( 'wp_script_attributes', array( self::class, 'harden_script_tag' ) );
	}

	/**
	 * The Gutenberg block: dynamic, so its saved content is always empty
	 * (block-player.js's save() returns null) and shortcode() — the same
	 * method the [readerr_player] shortcode uses — decides at render time
	 * what the block leaves behind. do_blocks() runs at the_content priority
	 * 9, before place_player() at 20, so the block's marker is in the content
	 * exactly like the shortcode's by the time place_player() looks for it.
	 */
	public static function register_block(): void {
		self::register_block_script();
		register_block_type( __DIR__ . '/../blocks/player', array( 'render_callback' => array( self::class, 'shortcode' ) ) );
	}

	/**
	 * Split out from register_block() so it can be re-run on its own —
	 * wp_register_script() is safe to call repeatedly, but register_block_type()
	 * is not (a second call for the same name is a doing_it_wrong()).
	 */
	public static function register_block_script(): void {
		wp_register_script(
			'readerr-block-player',
			plugins_url( 'assets/block-player.js', READERR_FILE ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n', 'wp-data' ),
			READERR_VERSION,
			true
		);
		wp_set_script_translations( 'readerr-block-player', 'readerr' );
	}

	/**
	 * The block renders only on a single `post` (renders_here()), so it has
	 * no reason to appear in the inserter anywhere else — but gating that
	 * with allowed_block_types_all (tried first, docs/zalozenia.md #50) went
	 * too far: on any non-post context (a page, a CPT, the site editor, the
	 * widgets editor, where $context->post is null) it replaces WordPress's
	 * own `true` with an explicit list of every server-registered block,
	 * which also hides every JS-only third-party block that never registered
	 * server-side — and a `false` input from another plugin becomes `[false]`.
	 * Gating the editor script's enqueue instead (the same gate
	 * Readerr_Editor::enqueue() uses) hides the block from the inserter on a
	 * page without touching what any other editor is allowed to show — the
	 * server-side registration below still makes existing blocks in old
	 * content render correctly everywhere.
	 */
	public static function enqueue_block_editor_script(): void {
		if ( 'post' !== get_post_type() ) {
			return;
		}
		wp_enqueue_script( 'readerr-block-player' );
	}

	/** §10: one deferred script, only where a player will actually render. */
	public static function enqueue_player(): void {
		if ( ! is_singular( 'post' ) ) {
			return;
		}
		$post_id = get_queried_object_id();
		$path    = Readerr_Meta::sanitize_path( get_post_meta( $post_id, Readerr_Meta::PATH, true ) );
		if ( '' === $path || self::hidden( $post_id ) || self::password_protected( $post_id ) || 'lapsed' === Readerr_Access::state() ) {
			return;
		}
		// Under 'manual' only the shortcode or the block renders a player
		// (place_player()).
		if ( 'manual' === Readerr_Settings::get( 'position' )
			&& ! has_shortcode( (string) get_post_field( 'post_content', $post_id ), 'readerr_player' )
			&& ! has_block( 'readerr/player', $post_id ) ) {
			return;
		}
		self::enqueue_player_script();
	}

	/** The player loader under our handle, so harden_script_tag() reaches it (the settings preview too). */
	public static function enqueue_player_script(): void {
		wp_enqueue_script(
			self::HANDLE,
			(string) Readerr_Settings::get( 'player_url' ),
			array(),
			READERR_VERSION,
			array(
				'strategy' => 'defer',
				'in_footer' => false,
			)
		);
	}

	/**
	 * docs/todo.md, "Wygląd playera — nowy projekt", „Przy okazji z ich
	 * wtyczki…": Cloudflare Rocket Loader and JS-optimizing plugins rewrite
	 * <script> tags in the HTML response and break the type="module" our
	 * loader needs to import from a different origin (cdn.readerr.app) —
	 * these four attributes are each optimizer's own documented opt-out.
	 * wp_script_attributes is the filter WordPress actually applies while
	 * building the tag (wp-includes/class-wp-scripts.php, do_item() →
	 * wp_get_script_tag()); the older script_loader_tag string filter stopped
	 * reliably carrying the strategy API's own defer/async attribute in 6.4
	 * (make.wordpress.org, "Script loading changes in WordPress 6.4"), so it
	 * is the wrong place to add more attributes to a strategy-loaded script.
	 * The 'defer' entry the strategy API itself already put in $attributes is
	 * left untouched — only the optimizers are told to leave the tag alone,
	 * not the browser.
	 *
	 * data-cfasync must come *before* src in the rendered tag — Cloudflare's
	 * own Rocket Loader docs say so explicitly ("The data-cfasync attribute
	 * must be added before the src attribute") — so it is prepended, not
	 * merged in like the other three. wp_get_script_tag()/
	 * wp_sanitize_script_attributes() print attributes in array order on
	 * WordPress 6.8+, so `$attributes + array(...)` (old code) put every new
	 * attribute after the existing 'src'/'id' keys and silently missed the
	 * one optimizer that actually enforces ordering.
	 *
	 * No type hint on $attributes: this is a filter callback, and another
	 * plugin returning something other than an array here must not TypeError
	 * this one.
	 *
	 * @param array $attributes
	 * @return array
	 */
	public static function harden_script_tag( $attributes ) {
		if ( ( $attributes['id'] ?? '' ) !== self::HANDLE . '-js' ) {
			return $attributes;
		}
		return array( 'data-cfasync' => 'false' ) + $attributes + array(
			'data-no-optimize' => '1',
			'data-no-defer'    => '1',
			'data-no-minify'   => '1',
		);
	}

	/**
	 * Only the article itself, in its own page, gets a player. A related-posts
	 * block inside the loop sets up other posts; an excerpt built from
	 * the_content would carry the label text as its first words.
	 */
	private static function renders_here(): bool {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return false;
		}
		return get_the_ID() === get_queried_object_id() && ! doing_filter( 'get_the_excerpt' );
	}

	/**
	 * Only the editor's explicit 'no' hides an existing player. This is
	 * deliberately narrower than Readerr_Sync::enabled(), which also falls
	 * back to the portal's generate_by_default when the editor made no
	 * choice — reusing that here would drop players off the whole archive
	 * the moment an owner switches off default generation for future posts.
	 */
	private static function hidden( int $post_id ): bool {
		return 'no' === get_post_meta( $post_id, Readerr_Meta::ENABLED, true );
	}

	/**
	 * A password-protected post never gets a player, even for a reader who has
	 * entered the password: the audio is read from a public CDN address, so the
	 * post's text must not be spoken there (Readerr_Sync does not send it).
	 */
	private static function password_protected( int $post_id ): bool {
		return '' !== (string) get_post_field( 'post_password', $post_id );
	}

	/** [readerr_player]: marks the spot; place_player() decides what goes there. */
	public static function shortcode(): string {
		return self::renders_here() ? self::MARKER : '';
	}

	public static function place_player( $content ) {
		if ( ! self::renders_here() ) {
			return $content;
		}
		$post_id = get_the_ID();
		$path    = Readerr_Meta::sanitize_path( get_post_meta( $post_id, Readerr_Meta::PATH, true ) );
		$markup  = '';
		// Spec §6.1: lapsed access shows neither the player nor the "coming
		// soon" placeholder — not the shortcode, not the block either, since
		// both funnel through this same method via MARKER.
		if ( ! self::hidden( $post_id ) && ! self::password_protected( $post_id ) && 'lapsed' !== Readerr_Access::state() ) {
			if ( '' !== $path ) {
				$markup = self::markup( $post_id, $path );
			} elseif ( self::pending( $post_id ) ) {
				$markup = self::placeholder();
			}
		}

		// A shortcode in the post wins over the portal's position, and only its
		// first occurrence gets the player: one player per article.
		$at = strpos( $content, self::MARKER );
		if ( false !== $at ) {
			$rest = substr( $content, $at + strlen( self::MARKER ) );
			return substr( $content, 0, $at ) . $markup . str_replace( self::MARKER, '', $rest );
		}
		return '' === $markup ? $content : self::insert( $content, $markup );
	}

	private static function insert( string $content, string $markup ): string {
		switch ( Readerr_Settings::get( 'position' ) ) {
			case 'manual':
				return $content;
			case 'after':
				return $content . $markup;
			case 'after_paragraph':
				$offset = 0;
				for ( $i = max( 1, (int) Readerr_Settings::get( 'paragraph' ) ); $i > 0; $i-- ) {
					$end = stripos( $content, '</p>', $offset );
					// Fewer paragraphs than asked for: the end of the article,
					// never no player at all.
					if ( false === $end ) {
						return $content . $markup;
					}
					$offset = $end + strlen( '</p>' );
				}
				return substr( $content, 0, $offset ) . $markup . substr( $content, $offset );
			default:
				return $markup . $content;
		}
	}

	/**
	 * §10's baseline layer, v2 (spec §17.1): native audio in a stage of the
	 * card's height, and the §8.1 label slotted under it. preload and the label
	 * are fixed here — no setting reaches them (§2.1, §2.5). Title, thumbnail
	 * and site feed only the mini-player and the lock screen.
	 */
	/**
	 * The settings page's colour preview: the same v2 markup with a sample
	 * recording and no data-article, so playing it sends no beacon (the
	 * player's beacon needs an article id and a rendition path).
	 */
	public static function preview_markup( string $path, string $scheme, string $colour ): string {
		$lang = (string) Readerr_Settings::get( 'lang' );
		return sprintf(
			'<readerr-player data-v="2" data-lang="%1$s" data-path="%2$s" data-scheme="%3$s" data-colour="%4$s" style="display:block"><div class="readerr-stage" style="%5$s"><audio controls preload="none" src="%6$s" style="width:100%%"></audio></div><p class="readerr-label" lang="%1$s" slot="label" style="%7$s">%8$s</p></readerr-player>',
			esc_attr( $lang ),
			esc_attr( $path ),
			esc_attr( $scheme ),
			esc_attr( $colour ),
			self::STAGE_STYLE,
			esc_url( rtrim( (string) Readerr_Settings::get( 'cdn_base' ), '/' ) . $path ),
			self::LABEL_STYLE,
			esc_html( self::LABELS[ $lang ] ?? self::LABELS['en'] )
		);
	}

	public static function markup( int $post_id, string $path ): string {
		$lang  = (string) Readerr_Settings::get( 'lang' );
		$label = self::LABELS[ $lang ] ?? self::LABELS['en'];
		$src   = rtrim( (string) Readerr_Settings::get( 'cdn_base' ), '/' ) . $path;
		$attrs = array(
			'data-v'       => '2',
			'data-lang'    => $lang,
			'data-path'    => $path,
			'data-article' => (string) $post_id,
			'data-scheme'  => (string) Readerr_Settings::get( 'scheme' ),
			'data-colour'  => (string) Readerr_Settings::get( 'colour' ),
		);
		$duration = (int) get_post_meta( $post_id, Readerr_Meta::DURATION_MS, true );
		if ( $duration > 0 ) {
			$attrs['data-duration-ms'] = (string) $duration;
		}
		$title = self::plain( get_the_title( $post_id ) );
		if ( '' !== $title ) {
			$attrs['data-title'] = $title;
		}
		$thumb = get_the_post_thumbnail_url( $post_id, 'thumbnail' );
		if ( is_string( $thumb ) && '' !== $thumb ) {
			$attrs['data-thumb'] = esc_url_raw( $thumb );
		}
		$site = self::plain( (string) get_bloginfo( 'name' ) );
		if ( '' !== $site ) {
			$attrs['data-site'] = $site;
		}
		$html = '';
		foreach ( $attrs as $name => $value ) {
			$html .= sprintf( ' %s="%s"', $name, esc_attr( $value ) );
		}
		return sprintf(
			'<readerr-player%1$s style="display:block"><div class="readerr-stage" style="%2$s"><audio controls preload="none" src="%3$s" style="width:100%%"></audio></div><p class="readerr-label" lang="%4$s" slot="label" style="%5$s">%6$s</p></readerr-player>',
			$html,
			self::STAGE_STYLE,
			esc_url( $src ),
			esc_attr( $lang ),
			self::LABEL_STYLE,
			esc_html( $label )
		);
	}

	/** A title or site name as plain text: tags stripped, entities decoded (esc_attr re-encodes). */
	private static function plain( string $text ): string {
		return trim( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	private static function pending( int $post_id ): bool {
		// A file held for review is still on its way: released from the admin
		// panel, it reaches the post at the next poll.
		if ( ! in_array( get_post_meta( $post_id, Readerr_Meta::STATUS, true ), array( 'queued', 'needs_review' ), true ) ) {
			return false;
		}
		$queued_at = (int) get_post_meta( $post_id, Readerr_Meta::QUEUED_AT, true );
		return $queued_at > 0 && time() - $queued_at < self::PENDING_MAX_AGE_S;
	}

	/**
	 * Spec §12 (D16): static, no play button, no script, no <readerr-player> —
	 * so it can neither lead nowhere nor send `seen` and inflate M7's
	 * denominator. No AI label: there is no AI audio yet.
	 */
	public static function placeholder(): string {
		$lang = (string) Readerr_Settings::get( 'lang' );
		return sprintf(
			'<div class="readerr-pending" lang="%1$s" style="box-sizing:border-box;height:56px;display:flex;align-items:center;gap:10px;padding:0 16px;border-radius:16px;border:1px dashed;border-color:color-mix(in srgb,currentColor 35%%,transparent);font-size:14px;line-height:20px">%2$s%3$s</div>',
			esc_attr( $lang ),
			self::HEADPHONES,
			esc_html( self::PENDING[ $lang ] ?? self::PENDING['en'] )
		);
	}
}
