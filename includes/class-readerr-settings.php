<?php
defined( 'ABSPATH' ) || exit;

/**
 * Per-portal settings (§13.4) and the service key.
 *
 * The key lives in its own option with autoload off and is never registered
 * for REST, never echoed into a form and never localized into a script — it
 * leaves WordPress only as the Authorization header of a server-side request.
 */
final class Readerr_Settings {
	public const OPTIONS    = 'readerr_settings';
	public const KEY_OPTION = 'readerr_api_key';
	public const LANGS      = array( 'pl', 'de', 'fr', 'en', 'es', 'pt', 'it', 'nl' );

	/** Native names for the language select; names of languages are not translated. */
	public const LANG_NAMES = array(
		'pl' => 'Polski',
		'de' => 'Deutsch',
		'fr' => 'Français',
		'en' => 'English',
		'es' => 'Español',
		'pt' => 'Português',
		'it' => 'Italiano',
		'nl' => 'Nederlands',
	);
	// Where the player lands in the article. A post carrying the
	// [readerr_player] shortcode overrides this, and 'manual' leaves the
	// shortcode as the only way in.
	public const POSITIONS  = array( 'before', 'after_paragraph', 'after', 'manual' );
	// Spec D17: the portal's theme, not the reader's system, decides the card's scheme.
	public const SCHEMES    = array( 'light', 'dark', 'auto' );
	// What an update to a post with ready audio does when the editor does not
	// say (docs/specs/2026-09-30-readerr-plugin-keep-audio-on-update.md).
	public const ON_UPDATE  = array( 'keep', 'regenerate' );
	// docs/design/player-colours.html: the player's presets (data-colour), in
	// the order the settings page shows them. The values live in
	// brand/tokens.css (--brand-player-*); these are only the swatch dots.
	public const COLOURS    = array(
		'blue'   => '#2f48c9',
		'ink'    => '#1b1e2e',
		'green'  => '#146b47',
		'red'    => '#b3322b',
		'yellow' => '#ffe14d',
	);
	// The website's demo recording: no data-article, so the preview sends no beacon.
	private const PREVIEW_PATH = '/demo/news-f4-a8455be356b6.mp3';
	private const PANEL_URL    = 'https://readerr.app/app';
	private const HELP_URL     = 'https://readerr.app/help';
	private const PRIVACY_URL  = 'https://readerr.app/privacy';
	private const HELP_BASE    = 'https://readerr.app/help/';
	private const LOGO         = '<svg class="readerr-logo" viewBox="5 -74 370 87" role="img" aria-label="Readerr"><rect fill="#ffe14d" x="276" y="-34" width="95" height="46" rx="8" transform="matrix(1 0 -0.1405 1 -2 0)"/><path fill="#1b1e2e" d="m6 0v-53h17v12l-1-1q3-6 7-9q5-3 10-3q2 0 4 0q1 0 3 1l-1 14q-3-1-7-1q-2 0-5 1q-3 1-5 3q-2 2-3 6q-1 4-1 10v20zm70 1q-8 0-15-3q-6-3-10-10q-4-6-4-14q0-9 4-15q4-6 10-10q7-3 15-3q4 0 9 1q4 2 8 5q4 3 6 9q3 6 3 16h-44v-9h28l-1 2q0-4-2-7q-1-3-3-4q-2-2-5-2q-3 0-6 3q-2 2-3 5q-1 4-1 9q0 7 2 11q3 4 8 4q4 0 6-2q3-2 4-5l16 3q-2 6-6 10q-4 3-9 5q-5 1-10 1zm47 0q-5 0-10-1q-4-2-7-6q-3-3-3-9q0-6 4-10q3-4 10-6q6-2 15-2h7l-1 2v-3q0-5-2-7q-1-2-5-2q-4 0-6 2q-2 2-2 5l-17-2q1-5 4-8q3-4 8-6q6-2 14-2q7 0 12 2q5 2 8 7q3 6 3 15v15q0 2 0 2q1 1 2 1h2v12h-7q-7 0-10-3q-3-3-3-10v-2l3 2q-1 2-2 4q-1 3-3 5q-2 2-6 4q-3 1-8 1zm5-11q3 0 5-1q3-2 4-4q1-3 1-7v-1h-5q-5 0-7 1q-3 1-4 3q-1 2-1 3q0 1 0 3q1 1 2 2q2 1 5 1zm54 11q-6 0-11-3q-5-3-8-9q-2-7-2-15q0-9 2-15q3-7 8-10q5-3 12-3q6 0 10 3q5 2 8 9l-2 0v-31h17v73h-16v-10l0 0q-3 6-7 9q-5 2-11 2zm7-12q3 0 6-2q2-2 3-5q2-3 2-8q0-8-3-12q-3-3-8-3q-5 0-7 4q-3 4-3 11q0 7 3 11q2 4 7 4zm61 12q-8 0-14-3q-7-3-11-10q-3-6-3-14q0-9 3-15q4-6 10-10q7-3 15-3q4 0 9 1q5 2 8 5q4 3 7 9q2 6 2 16h-44v-9h29l-2 2q0-4-1-7q-2-3-4-4q-2-2-5-2q-3 0-5 3q-3 2-4 5q-1 4-1 9q0 7 3 11q2 4 8 4q3 0 6-2q2-2 4-5l15 3q-2 6-6 10q-4 3-9 5q-5 1-10 1z"/><path fill="#1b1e2e" d="m285 0v-53h17v12l-1-1q3-6 7-9q5-3 10-3q2 0 4 0q1 0 3 1l-1 14q-3-1-7-1q-2 0-5 1q-3 1-5 3q-2 2-3 6q-1 4-1 10v20zm45 0v-53h16v12l-1-1q3-6 8-9q4-3 10-3q1 0 3 0q1 0 3 1l-1 14q-3-1-6-1q-3 0-6 1q-2 1-5 3q-2 2-3 6q-1 4-1 10v20z"/></svg>';
	public const DEFAULTS   = array(
		'lang'                => 'pl',
		'generate_by_default' => true,
		'generate_scheduled'  => false,
		'min_length'          => 1500,
		'position'            => 'before',
		'paragraph'           => 1,
		'scheme'              => 'light',
		'on_update'           => 'keep',
		'colour'              => 'blue',
	);

	/**
	 * docs/todo.md, "Adresy infrastruktury nieedytowalne na produkcji": these
	 * three are our infrastructure, not a client choice. The portal option is
	 * never consulted for them — only a wp-config.php constant can move them,
	 * and the production value otherwise wins. Keeping the API key sendable to
	 * an address a portal admin can redirect is exactly the leak §2.4 exists
	 * to prevent.
	 */
	private const INFRA = array(
		'service_url' => array(
			'constant'   => 'READERR_SERVICE_URL',
			// [Δ] The design doc (§3.2) names the production host but never
			// pins a scheme+domain literal; docs/zalozenia.md #52 records this
			// default as an assumption pending the owner's confirmation.
			'production' => 'https://api.readerr.app',
		),
		'cdn_base'    => array(
			'constant'   => 'READERR_CDN_BASE',
			'production' => 'https://cdn.readerr.app',
		),
		'player_url'  => array(
			'constant'   => 'READERR_PLAYER_URL',
			'production' => 'https://cdn.readerr.app/player.js',
		),
	);

	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'register_settings' ) );
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_init', array( self::class, 'add_privacy_policy_content' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_page_assets' ) );
		// The activation hook misses a site restored from a backup or a plugin
		// copied in by hand; admin_init catches those without a query on every
		// front-end request.
		add_action( 'admin_init', array( self::class, 'activate' ) );
		// Task 6: the player's position (before/after/after a paragraph/
		// manual) sits in every article's cached HTML, so a changed setting
		// must drop every page a cache plugin holds, not just one.
		// update_option_{option} fires only when the saved value actually
		// changed — WordPress core skips it on a no-op save — so submitting
		// the form unchanged purges nothing.
		add_action( 'update_option_' . self::OPTIONS, array( self::class, 'purge_after_save' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( READERR_FILE ), array( self::class, 'action_links' ) );
	}

	/**
	 * "Settings" ahead of "Deactivate" on the Plugins screen.
	 *
	 * @param array<string, string> $links
	 * @return array<string, string>
	 */
	public static function action_links( array $links ): array {
		$settings = '<a href="' . esc_url( admin_url( 'options-general.php?page=readerr' ) ) . '">' . esc_html__( 'Settings', 'readerr' ) . '</a>';
		return array( 'settings' => $settings ) + $links;
	}

	/**
	 * Suggested text for Settings > Privacy > Policy Guide: what the plugin,
	 * the player and the listening statistics send, and to whom.
	 */
	public static function add_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Readerr makes audio versions of your posts with the Readerr service (readerr.app). This suggested text says what is sent and to whom. Check it against your own setup before you use it.', 'readerr' ) . '</p>';
		$text .= '<strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'readerr' ) . '</strong> ';
		$text .= '<p>' . esc_html__( 'Some articles on this site have an audio version made by the Readerr service. To make it, the title, text and address of the published article are sent to Readerr, which reads the text with an AI voice. The player shows that the audio is AI-generated.', 'readerr' ) . '</p>';
		$text .= '<p>' . esc_html__( 'When you open an article with a player, your browser loads the player from cdn.readerr.app, and the audio file from there when you press play. Readerr and its content network receive the usual request data, such as your IP address and browser details. The player sets no cookies and stores nothing in your browser.', 'readerr' ) . '</p>';
		$text .= '<p>' . esc_html__( 'When you press play, the player also sends anonymous listening events to beacon.readerr.app: that playing started and how far it got (25, 50, 75 and 95 percent), together with the audio file, the language, the article number and the address of this site. No identifier of you is sent or stored.', 'readerr' ) . '</p>';
		$text .= '<p>' . wp_kses(
			sprintf(
				/* translators: %s: link to the Readerr privacy policy */
				__( 'More: %s.', 'readerr' ),
				'<a href="' . esc_url( self::PRIVACY_URL ) . '">' . esc_html( self::PRIVACY_URL ) . '</a>'
			),
			array( 'a' => array( 'href' => true ) )
		) . '</p>';
		wp_add_privacy_policy_content( 'Readerr', $text );
	}

	/** Create the key option with autoload off, once; update_option keeps that flag. */
	public static function activate(): void {
		if ( false === get_option( self::KEY_OPTION, false ) ) {
			add_option( self::KEY_OPTION, '', '', false );
		}
	}

	public static function purge_after_save(): void {
		Readerr_Cache::purge_all();
	}

	public static function get( string $name ) {
		if ( isset( self::INFRA[ $name ] ) ) {
			$constant = self::INFRA[ $name ]['constant'];
			return defined( $constant ) ? constant( $constant ) : self::INFRA[ $name ]['production'];
		}
		$options = get_option( self::OPTIONS, array() );
		if ( is_array( $options ) && array_key_exists( $name, $options ) ) {
			return $options[ $name ];
		}
		return 'lang' === $name ? self::default_lang() : self::DEFAULTS[ $name ];
	}

	/**
	 * The article language a site gets until it saves one: the site locale's
	 * language when we support it, English otherwise. Only "xx" and "xx_YY..."
	 * count, so a three-letter locale such as "fur" never matches a two-letter code.
	 */
	public static function default_lang(): string {
		if ( ! preg_match( '/^([a-z]{2})(?:_|$)/i', (string) get_locale(), $match ) ) {
			return 'en';
		}
		$lang = strtolower( $match[1] );
		return in_array( $lang, self::LANGS, true ) ? $lang : 'en';
	}

	/** Whether $name (one of the INFRA keys) is overridden from wp-config.php. */
	public static function infra_constant( string $name ): ?string {
		return isset( self::INFRA[ $name ], self::INFRA[ $name ]['constant'] ) && defined( self::INFRA[ $name ]['constant'] )
			? self::INFRA[ $name ]['constant']
			: null;
	}

	/**
	 * Trimmed on the way out too: WP-CLI's `option update` bypasses the
	 * sanitizer, and a key piped from seed_client.py carries its newline into
	 * the Authorization header.
	 */
	public static function api_key(): string {
		return trim( (string) get_option( self::KEY_OPTION, '' ) );
	}

	public static function set_api_key( string $key ): void {
		self::activate();
		update_option( self::KEY_OPTION, trim( $key ), false );
	}

	public static function register_settings(): void {
		register_setting(
			'readerr',
			self::OPTIONS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'show_in_rest'      => false,
				// No 'lang': an unsaved language follows the site locale (default_lang()).
				'default'           => array_diff_key( self::DEFAULTS, array( 'lang' => 1 ) ),
			)
		);
		register_setting(
			'readerr',
			self::KEY_OPTION,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'sanitize_key' ),
				'show_in_rest'      => false,
			)
		);
	}

	/** An empty field means "unchanged": the form never shows the stored key. */
	public static function sanitize_key( $value ): string {
		$value = trim( (string) $value );
		return '' === $value ? self::api_key() : sanitize_text_field( $value );
	}

	/** service_url/cdn_base/player_url never land here — INFRA keys come only from get(). */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$lang     = $input['lang'] ?? self::get( 'lang' );
		$position = $input['position'] ?? self::get( 'position' );
		$scheme   = $input['scheme'] ?? self::get( 'scheme' );
		$update   = $input['on_update'] ?? self::get( 'on_update' );
		$colour   = $input['colour'] ?? self::get( 'colour' );
		// A crafted request can send an array here; isset() on an array key
		// of the wrong type would raise a fatal.
		$colour   = is_scalar( $colour ) ? (string) $colour : '';
		return array(
			'lang'                => in_array( $lang, self::LANGS, true ) ? $lang : self::get( 'lang' ),
			'generate_by_default' => ! empty( $input['generate_by_default'] ),
			'generate_scheduled'  => ! empty( $input['generate_scheduled'] ),
			'min_length'          => max( 0, (int) ( $input['min_length'] ?? 0 ) ),
			'position'            => in_array( $position, self::POSITIONS, true ) ? $position : self::get( 'position' ),
			// There is no paragraph zero: "before the content" is its own position.
			'paragraph'           => max( 1, (int) ( $input['paragraph'] ?? self::get( 'paragraph' ) ) ),
			'scheme'              => in_array( $scheme, self::SCHEMES, true ) ? $scheme : self::get( 'scheme' ),
			'on_update'           => in_array( $update, self::ON_UPDATE, true ) ? $update : self::get( 'on_update' ),
			'colour'              => isset( self::COLOURS[ $colour ] ) ? $colour : self::get( 'colour' ),
		);
	}

	public static function add_page(): void {
		add_options_page( 'Readerr', 'Readerr', 'manage_options', 'readerr', array( self::class, 'render_page' ) );
	}

	/** The real player for the colour preview, plus the page's few styles and its one script. */
	public static function enqueue_page_assets( string $hook ): void {
		if ( 'settings_page_readerr' !== $hook ) {
			return;
		}
		// Nothing is loaded from Readerr servers before an API key is saved: the
		// preview (and so the player script) waits for one.
		if ( '' !== self::api_key() ) {
			Readerr_Render::enqueue_player_script();
		}
		wp_register_style( 'readerr-settings', false, array(), READERR_VERSION );
		wp_enqueue_style( 'readerr-settings' );
		wp_add_inline_style(
			'readerr-settings',
			'.readerr-head{display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin:16px 0;padding:14px 16px;background:#fff;border:1px solid #c3c4c7;border-radius:6px}'
			. '.readerr-head h1{margin:0;padding:0;line-height:0}.readerr-logo{height:22px;width:auto}'
			. '.readerr-head .readerr-sub{color:#646970;border-left:1px solid #c3c4c7;padding-left:12px}'
			. '.readerr-head .readerr-links{margin-left:auto;display:flex;gap:14px}'
			. '.readerr-notice{margin:0 0 16px;overflow-wrap:anywhere}'
			. '.readerr-swatches{display:flex;flex-wrap:wrap;gap:10px;border:0;margin:0;padding:0}'
			// Core styles .form-table td fieldset label as inline-block; this selector outranks it.
			. '.form-table .readerr-swatches .readerr-swatch{display:inline-flex;align-items:center;gap:8px;padding:6px 12px 6px 6px;border:1px solid #c3c4c7;border-radius:999px;background:#fff;cursor:pointer}'
			. '.readerr-swatch input{position:absolute;opacity:0;width:1px;height:1px}'
			. '.readerr-swatch .readerr-dot{display:inline-block;flex:none;width:24px;height:24px;border-radius:50%;box-shadow:inset 0 0 0 1px rgba(0,0,0,.18)}'
			. '.readerr-swatch:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1}'
			. '.readerr-swatch:has(input:focus-visible){outline:2px solid #2271b1;outline-offset:2px}'
			. '.readerr-preview{margin-top:14px;padding:16px;max-width:560px;border:1px dashed #c3c4c7;border-radius:8px;background:#fff}'
			. '.readerr-preview[data-scheme="dark"]{background:#121418;border-color:#121418;color:#e8eaee}'
			. '.readerr-preview .readerr-cap{margin:0 0 8px;font-size:12px;color:inherit;opacity:.75}'
		);
		wp_register_script( 'readerr-settings', false, array(), READERR_VERSION, array( 'in_footer' => true ) );
		wp_enqueue_script( 'readerr-settings' );
		wp_add_inline_script(
			'readerr-settings',
			// The voice sample (scripts/site_demo/render_voices.py): fetched only on click.
			'document.addEventListener("click",function(e){var b=e.target.closest(".readerr-listen");if(!b)return;'
			. 'var a=b.readerrAudio||(b.readerrAudio=new Audio());if(!a.paused){a.pause();b.textContent=b.dataset.listen;return;}'
			. 'a.src=b.dataset.src;a.onended=function(){b.textContent=b.dataset.listen;};a.play().then(function(){b.textContent=b.dataset.stop;},function(){});});'
			. 'document.addEventListener("change",function(e){var b=document.querySelector(".readerr-preview"),p=b&&b.querySelector("readerr-player");if(!p)return;'
			. 'if(e.target.name==="' . self::OPTIONS . '[colour]")p.setAttribute("data-colour",e.target.value);'
			. 'if(e.target.id==="readerr-scheme"){p.setAttribute("data-scheme",e.target.value);b.setAttribute("data-scheme",e.target.value);}});'
		);
	}

	/** A link to one help-centre topic, escaped here; opens in a new tab so the form is not lost. */
	private static function render_help_link( string $slug, string $label ): void {
		?>
		<a href="<?php echo esc_url( self::HELP_BASE . $slug ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $label ); ?></a>
		<?php
	}

	/**
	 * $name is one of the INFRA keys: no field when there is no override, a
	 * read-only line naming wp-config.php when there is — never an editable
	 * input, so the portal admin cannot redirect where the API key goes.
	 */
	private static function render_infra_row( string $name, string $label ): void {
		$constant = self::infra_constant( $name );
		if ( null === $constant ) {
			return;
		}
		?>
		<tr><th><?php echo esc_html( $label ); ?></th>
			<td><code><?php echo esc_html( (string) self::get( $name ) ); ?></code>
				<p class="description">
					<?php
					printf(
						/* translators: %s: wp-config.php constant name, e.g. READERR_SERVICE_URL */
						esc_html__( 'Set in wp-config.php (%s), not editable here.', 'readerr' ),
						esc_html( $constant )
					);
					?>
				</p></td></tr>
		<?php
	}

	/** Spec §6.1: the grace-week nudge — the editor's side panel shows the same message. */
	private static function render_access_notice(): void {
		if ( 'grace' !== Readerr_Access::state() ) {
			return;
		}
		$ends_at = Readerr_Access::ends_at();
		$ts      = $ends_at ? strtotime( $ends_at ) : false;
		if ( false === $ts ) {
			return;
		}
		?>
		<div class="notice notice-warning inline readerr-notice">
			<p>
				<?php
				printf(
					/* translators: %s: formatted date the grace week ends */
					esc_html__( 'Trial ended - players keep playing until %s.', 'readerr' ),
					esc_html( date_i18n( get_option( 'date_format' ), $ts ) )
				);
				?>
				<a href="<?php echo esc_url( Readerr_Access::BILLING_URL ); ?>" target="_blank" rel="noreferrer"><?php esc_html_e( 'Choose a plan', 'readerr' ); ?></a>
			</p>
		</div>
		<?php
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$quota = null;
		$client = Readerr_Client::from_settings();
		if ( $client ) {
			$response = $client->quota();
			// Spec §6.1: the settings screen refreshes access on every visit,
			// off the very call already made here for the quota line below —
			// no second request to the service.
			Readerr_Access::apply_response( $response );
			$quota = 200 === $response['status'] ? $response['body'] : null;
		}
		$default_voice = $client ? Readerr_Editor::catalog( true )['default'] : null;
		$name          = self::OPTIONS;
		?>
		<div class="wrap">
			<div class="readerr-head">
				<h1><?php echo self::LOGO; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a fixed SVG constant ?></h1>
				<span class="readerr-sub"><?php esc_html_e( 'Audio versions of your posts', 'readerr' ); ?></span>
				<span class="readerr-links">
					<a href="<?php echo esc_url( self::PANEL_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Your Readerr panel', 'readerr' ); ?></a>
					<a href="<?php echo esc_url( self::HELP_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Help', 'readerr' ); ?></a>
				</span>
			</div>
			<?php /* Core's admin JS drops every notice after the first h1 (inside the header row) unless it finds this marker. */ ?>
			<hr class="wp-header-end">
			<?php self::render_access_notice(); ?>
			<?php if ( $quota ) : ?>
				<p class="readerr-quota">
					<?php
					echo esc_html(
						null === $quota['limit']
							? sprintf(
								/* translators: 1: characters used, 2: billing period */
								__( 'Used %1$s characters in %2$s (no limit).', 'readerr' ),
								number_format_i18n( $quota['used'] ),
								$quota['period']
							)
							: sprintf(
								/* translators: 1: characters used, 2: character limit, 3: billing period */
								__( 'Used %1$s of %2$s characters in %3$s.', 'readerr' ),
								number_format_i18n( $quota['used'] ),
								number_format_i18n( $quota['limit'] ),
								$quota['period']
							)
					);
					?>
					<?php self::render_help_link( 'characters-and-limits', __( 'How characters are counted', 'readerr' ) ); ?>
				</p>
			<?php endif; ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'readerr' ); ?>
				<table class="form-table" role="presentation">
					<?php self::render_infra_row( 'service_url', __( 'Service URL', 'readerr' ) ); ?>
					<tr><th><label for="readerr-key"><?php esc_html_e( 'API key', 'readerr' ); ?></label></th>
						<td><input id="readerr-key" class="regular-text" type="password" autocomplete="off" name="<?php echo esc_attr( self::KEY_OPTION ); ?>" value=""
							placeholder="<?php echo esc_attr( '' === self::api_key() ? __( 'not set', 'readerr' ) : __( 'set - leave empty to keep', 'readerr' ) ); ?>">
							<p class="description">
								<?php
								echo wp_kses(
									sprintf(
										/* translators: %s: link to the Readerr privacy policy */
										__( 'Saving a key connects this site to the Readerr service: from then on your published posts are sent to it to make the audio. See the %s.', 'readerr' ),
										'<a href="' . esc_url( self::PRIVACY_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Readerr privacy policy', 'readerr' ) . '</a>'
									),
									array(
										'a' => array(
											'href'   => true,
											'target' => true,
											'rel'    => true,
										),
									)
								);
								?>
							</p></td></tr>
					<?php self::render_infra_row( 'cdn_base', __( 'CDN base', 'readerr' ) ); ?>
					<?php self::render_infra_row( 'player_url', __( 'Player script URL', 'readerr' ) ); ?>
					<tr><th><label for="readerr-lang"><?php esc_html_e( 'Article language', 'readerr' ); ?></label></th>
						<td><select id="readerr-lang" name="<?php echo esc_attr( $name ); ?>[lang]">
							<?php foreach ( self::LANGS as $lang ) : ?>
								<option value="<?php echo esc_attr( $lang ); ?>" <?php selected( self::get( 'lang' ), $lang ); ?>><?php echo esc_html( self::LANG_NAMES[ $lang ] ); ?></option>
							<?php endforeach; ?>
						</select>
							<p class="description"><?php self::render_help_link( 'choose-voice-and-language', __( 'Choosing a voice and a language', 'readerr' ) ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'New posts', 'readerr' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[generate_by_default]" value="1" <?php checked( self::get( 'generate_by_default' ) ); ?>> <?php esc_html_e( 'Generate audio by default', 'readerr' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Scheduled posts', 'readerr' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[generate_scheduled]" value="1" <?php checked( self::get( 'generate_scheduled' ) ); ?>> <?php esc_html_e( 'Generate audio for scheduled posts before they publish', 'readerr' ); ?></label>
							<p class="description"><?php esc_html_e( 'Off by default, so updating the plugin never adds quota usage on its own. Every edit to a scheduled post before it publishes is a new synthesis and counts against quota - a burst of saves collapses into one job, but edits an hour apart do not. The audio file sits on the public CDN before the post is published, at an unguessable path; that is not access control. Quota is charged in the period the audio is generated, not the period the post is published.', 'readerr' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Published posts', 'readerr' ); ?></th>
						<td><fieldset>
							<?php
							$on_update = array(
								'keep'       => __( 'Keep current audio when a published post is updated', 'readerr' ),
								'regenerate' => __( 'Generate new audio when a published post is updated', 'readerr' ),
							);
							foreach ( $on_update as $value => $label ) :
								?>
								<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[on_update]" value="<?php echo esc_attr( $value ); ?>" <?php checked( self::get( 'on_update' ), $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
							<p class="description"><?php esc_html_e( 'New audio counts against your monthly characters. Editors can choose otherwise for a single update in the post editor. A new voice always generates new audio.', 'readerr' ); ?>
								<?php self::render_help_link( 'editing-a-published-post', __( 'What happens when you edit a published post', 'readerr' ) ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Default voice', 'readerr' ); ?></th>
						<td class="readerr-default-voice"><?php echo esc_html( $default_voice ?? '-' ); ?>
							<?php if ( null !== $default_voice ) : ?>
								<button type="button" class="button button-small readerr-listen"
									data-src="<?php echo esc_url( rtrim( (string) self::get( 'cdn_base' ), '/' ) . '/voices/' . rawurlencode( (string) self::get( 'lang' ) ) . '/' . rawurlencode( $default_voice ) . '.mp3' ); ?>"
									data-listen="<?php esc_attr_e( 'Listen', 'readerr' ); ?>" data-stop="<?php esc_attr_e( 'Stop', 'readerr' ); ?>"><?php esc_html_e( 'Listen', 'readerr' ); ?></button>
							<?php endif; ?>
							<p class="description">
								<?php
								if ( null === $client ) {
									esc_html_e( 'Save your API key to see the voice.', 'readerr' );
								} elseif ( null === $default_voice ) {
									esc_html_e( 'The service did not answer. Reload the page in a moment.', 'readerr' );
								} else {
									esc_html_e( 'Set for this site in your Readerr panel. Posts left on "Portal default" use it.', 'readerr' );
								}
								?>
								<?php self::render_help_link( 'choose-voice-and-language', __( 'Choosing a voice and a language', 'readerr' ) ); ?>
							</p></td></tr>
					<tr><th><label for="readerr-min"><?php esc_html_e( 'Minimum length', 'readerr' ); ?></label></th>
						<td><input id="readerr-min" type="number" min="0" name="<?php echo esc_attr( $name ); ?>[min_length]" value="<?php echo esc_attr( self::get( 'min_length' ) ); ?>"> <?php esc_html_e( 'characters', 'readerr' ); ?></td></tr>
					<tr><th><label for="readerr-position"><?php esc_html_e( 'Player position', 'readerr' ); ?></label></th>
						<td><select id="readerr-position" name="<?php echo esc_attr( $name ); ?>[position]">
							<?php
							$positions = array(
								'before'          => __( 'Before the content', 'readerr' ),
								'after_paragraph' => __( 'After a paragraph', 'readerr' ),
								'after'           => __( 'After the content', 'readerr' ),
								'manual'          => __( 'Only where the [readerr_player] shortcode is', 'readerr' ),
							);
							foreach ( $positions as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( self::get( 'position' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
							<p class="description"><?php esc_html_e( 'A post with the [readerr_player] shortcode shows the player there instead, once.', 'readerr' ); ?>
								<?php self::render_help_link( 'place-or-hide-the-player', __( 'How to place or hide the player', 'readerr' ) ); ?></p></td></tr>
					<tr><th><label for="readerr-paragraph"><?php esc_html_e( 'After paragraph', 'readerr' ); ?></label></th>
						<td><input id="readerr-paragraph" type="number" min="1" name="<?php echo esc_attr( $name ); ?>[paragraph]" value="<?php echo esc_attr( self::get( 'paragraph' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Used with "After a paragraph". A shorter post gets the player at its end.', 'readerr' ); ?></p></td></tr>
					<tr><th><label for="readerr-scheme"><?php esc_html_e( 'Player colour scheme', 'readerr' ); ?></label></th>
						<td><select id="readerr-scheme" name="<?php echo esc_attr( $name ); ?>[scheme]">
							<?php
							$schemes = array(
								'light' => __( 'Light', 'readerr' ),
								'dark'  => __( 'Dark', 'readerr' ),
								'auto'  => __( "Follow the reader's system setting", 'readerr' ),
							);
							foreach ( $schemes as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( self::get( 'scheme' ), $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
							<p class="description"><?php esc_html_e( "Match the theme: choose Dark only if the portal itself is dark, and the automatic option only if the theme switches with the reader's system setting.", 'readerr' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Player colour', 'readerr' ); ?></th>
						<td><fieldset class="readerr-swatches">
							<legend class="screen-reader-text"><?php esc_html_e( 'Player colour', 'readerr' ); ?></legend>
							<?php
							$colour_names = array(
								'blue'   => __( 'Blue', 'readerr' ),
								'ink'    => __( 'Ink', 'readerr' ),
								'green'  => __( 'Green', 'readerr' ),
								'red'    => __( 'Red', 'readerr' ),
								'yellow' => __( 'Yellow', 'readerr' ),
							);
							foreach ( self::COLOURS as $value => $hex ) :
								?>
								<label class="readerr-swatch"><input type="radio" name="<?php echo esc_attr( $name ); ?>[colour]" value="<?php echo esc_attr( $value ); ?>" <?php checked( self::get( 'colour' ), $value ); ?>><span class="readerr-dot" style="background:<?php echo esc_attr( $hex ); ?>"></span><?php echo esc_html( 'blue' === $value ? sprintf( /* translators: %s: colour name */ __( '%s (default)', 'readerr' ), $colour_names[ $value ] ) : $colour_names[ $value ] ); ?></label>
							<?php endforeach; ?>
						</fieldset>
							<p class="description"><?php esc_html_e( 'The play button and the progress bar. Every colour stays readable in both schemes.', 'readerr' ); ?></p>
							<?php if ( '' !== self::api_key() ) : ?>
							<div class="readerr-preview" data-scheme="<?php echo esc_attr( (string) self::get( 'scheme' ) ); ?>">
								<p class="readerr-cap"><?php esc_html_e( 'Preview (sample recording)', 'readerr' ); ?></p>
								<?php echo Readerr_Render::preview_markup( self::PREVIEW_PATH, (string) self::get( 'scheme' ), (string) self::get( 'colour' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr/esc_url/esc_html ?>
							</div>
							<?php else : ?>
							<p class="description"><?php esc_html_e( 'Save your API key to see a preview of the player.', 'readerr' ); ?></p>
							<?php endif; ?>
						</td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
