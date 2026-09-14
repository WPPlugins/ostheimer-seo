<?php
/**
 * Uninstall Ostheimer SEO.
 *
 * Deletes the option row and all `_native_seo_*` postmeta on every site.
 * Data of other plugins (for example Yoast SEO rows read by the importer)
 * is never touched.
 *
 * @package Native_SEO
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/src/Autoloader.php';

Native_SEO\Autoloader::register( 'Native_SEO\\', __DIR__ . '/src' );
Native_SEO\Uninstaller::run();
