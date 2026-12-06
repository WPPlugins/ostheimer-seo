<?php
/**
 * Plugin Name:       Ostheimer SEO – Lightweight SEO, Schema & AI Visibility
 * Plugin URI:        https://www.ostheimer.at/leistungen/wordpress-plugins/ostheimer-seo
 * Description:       Lightweight SEO & AI visibility. Runs natively in WordPress: no cloud dependency, no account. Optional IndexNow notifications.
 * Version:           1.7.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Andreas Ostheimer
 * Author URI:        https://ostheimer.at/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ostheimer-seo
 *
 * @package Native_SEO
 */

defined( 'ABSPATH' ) || exit;

/*
 * Ostheimer SEO was distributed as Native SEO before the directory review
 * (ADR 0019, ADR 0020). The internal identity — namespace, constants,
 * prefixes, options, meta keys — is deliberately unchanged, so an update that
 * arrives as a new directory keeps every existing value. During that switch
 * both directories can be present and active at once, and WordPress sorts
 * `active_plugins`, so `native-seo/native-seo.php` is included before
 * `ostheimer-seo/ostheimer-seo.php`. Without this guard the
 * second copy defines the constants again: activation fails with "The plugin
 * generated unexpected output" and every request prints three
 * "Constant NATIVE_SEO_* already defined" warnings. With it, whichever copy
 * loads first owns the output and the other stays dormant until it is
 * deactivated. See docs/migration-ostheimer-seo.md.
 */
if ( defined( 'NATIVE_SEO_VERSION' ) ) {
	return;
}

define( 'NATIVE_SEO_VERSION', '1.7.0' );
define( 'NATIVE_SEO_FILE', __FILE__ );
define( 'NATIVE_SEO_PATH', plugin_dir_path( __FILE__ ) );

require_once NATIVE_SEO_PATH . 'src/Autoloader.php';
require_once NATIVE_SEO_PATH . 'src/functions.php';

Native_SEO\Autoloader::register( 'Native_SEO\\', NATIVE_SEO_PATH . 'src' );

add_action( 'plugins_loaded', array( Native_SEO\Plugin::class, 'boot' ) );

// Rebuild the stored rewrite rules once on activation: an SEO suite
// deactivated earlier may have left its sitemap rules behind (ADR 0030).
register_activation_hook( __FILE__, array( Native_SEO\Compatibility\Legacy_Sitemaps::class, 'rebuild_rewrite_rules' ) );
