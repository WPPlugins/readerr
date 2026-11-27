<?php
/**
 * Plugin Name:       Readerr - Every article, read aloud
 * Plugin URI:        https://readerr.app/integrations
 * Description:       Let readers listen to your articles. Readerr turns your published posts (long enough, with audio switched on) into natural AI-read audio and adds a light, cookie-free player with a visible AI label.
 * Version:           0.8.1
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Author:            Readerr
 * Author URI:        https://readerr.app
 * Text Domain:       readerr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

defined( 'ABSPATH' ) || exit;

const READERR_VERSION = '0.8.1';
const READERR_FILE    = __FILE__;

// Action Scheduler is loaded through its own single-instance loader, not
// Composer's autoloader: if another active plugin bundles it too, only one
// copy initializes (upstream guidance, action-scheduler#463/#464).
require_once __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php';

require_once __DIR__ . '/includes/class-readerr-settings.php';
require_once __DIR__ . '/includes/class-readerr-client.php';
require_once __DIR__ . '/includes/class-readerr-cache.php';
require_once __DIR__ . '/includes/class-readerr-meta.php';
require_once __DIR__ . '/includes/class-readerr-access.php';
require_once __DIR__ . '/includes/class-readerr-render.php';
require_once __DIR__ . '/includes/class-readerr-editor.php';
require_once __DIR__ . '/includes/class-readerr-sync.php';

Readerr_Settings::register();
Readerr_Cache::register();
Readerr_Meta::register();
Readerr_Access::register();
Readerr_Sync::register();
Readerr_Render::register();
Readerr_Editor::register();

register_activation_hook( __FILE__, array( 'Readerr_Settings', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Readerr_Access', 'deactivate' ) );
