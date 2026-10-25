<?php
defined( 'ABSPATH' ) || exit;

/**
 * docs/todo.md, "Wygląd playera — nowy projekt", „Przy okazji z ich
 * wtyczki…": the player's markup lives in the article's own cached HTML, so
 * a page cache plugin must drop that one page (a new/changed audio file, or
 * the editor's switch) or every page (a portal-wide setting, e.g. player
 * position) for the change to reach a reader with a cached copy.
 *
 * Every plugin below is called through its own official, documented purge
 * API — cited above each call — and only when that plugin is actually active
 * (function_exists()/has_action(), never assumed installed). do_action(
 * 'readerr_purge_post'|'readerr_purge_all' ) always fires last, so a portal
 * can wire in a cache this class does not know about (a CDN, a reverse
 * proxy) without touching this file.
 */
final class Readerr_Cache {
	/** Plan R10: bump whenever Readerr_Render prints different player markup. */
	public const MARKUP_VERSION = '2';
	public const MARKUP_OPTION  = 'readerr_markup_version';

	public static function register(): void {
		add_action( 'init', array( self::class, 'purge_after_markup_change' ) );
	}

	/**
	 * Spec §17.2 pt 6: after an update, cached article HTML still carries the
	 * previous markup. Compared on init, not on upgrader_process_complete, so a
	 * plugin copied in by hand or restored from a backup is caught too. One
	 * autoloaded option read per request.
	 */
	public static function purge_after_markup_change(): void {
		if ( self::MARKUP_VERSION === get_option( self::MARKUP_OPTION ) ) {
			return;
		}
		update_option( self::MARKUP_OPTION, self::MARKUP_VERSION, true );
		self::purge_all();
	}

	public static function purge_post( int $post_id ): void {
		// WP Rocket: https://docs.wp-rocket.me/article/93-rocketcleanpost —
		// purges the post's own cache file and its dependent archives.
		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $post_id );
		}
		// LiteSpeed Cache: https://docs.litespeedtech.com/lscache/lscwp/api/ —
		// the plugin itself listens on this action; has_action() tells us
		// whether anything (LiteSpeed, or a portal's own code) is listening,
		// the same presence check function_exists() gives for the others.
		if ( has_action( 'litespeed_purge_post' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- third-party hook (LiteSpeed Cache).
			do_action( 'litespeed_purge_post', $post_id );
		}
		// W3 Total Cache: w3tc_flush_post( $post_id, $force = false, $extras = null )
		// https://github.com/BoldGrid/w3-total-cache/blob/master/w3-total-cache-api.php
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $post_id );
		}
		// WP Super Cache: wp_cache_post_change( $post_id ) — the same function
		// core itself hooks to 'edit_post'.
		// https://github.com/Automattic/wp-super-cache/blob/master/wp-cache-phase2.php
		if ( function_exists( 'wp_cache_post_change' ) ) {
			wp_cache_post_change( $post_id );
		}
		// SiteGround Optimizer: sg_cachepress_purge_cache( $url ) purges one
		// URL; only a post with a real permalink is worth asking for.
		// https://www.siteground.com/tutorials/wordpress/speed-optimizer/custom-filters
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			$url = get_permalink( $post_id );
			if ( $url ) {
				sg_cachepress_purge_cache( $url );
			}
		}
		do_action( 'readerr_purge_post', $post_id );
	}

	public static function purge_all(): void {
		// https://docs.wp-rocket.me/article/92-rocketcleandomain
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		// https://docs.litespeedtech.com/lscache/lscwp/api/
		if ( has_action( 'litespeed_purge_all' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- third-party hook (LiteSpeed Cache).
			do_action( 'litespeed_purge_all' );
		}
		// w3tc_flush_all( $extras = null )
		// https://github.com/BoldGrid/w3-total-cache/blob/master/w3-total-cache-api.php
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		// wp_cache_clear_cache( $blog_id = 0 )
		// https://github.com/Automattic/wp-super-cache/blob/master/wp-cache-phase2.php
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		// sg_cachepress_purge_cache() with no argument purges the whole cache.
		// https://www.siteground.com/tutorials/wordpress/speed-optimizer/custom-filters
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		do_action( 'readerr_purge_all' );
	}
}
