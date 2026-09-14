<?php
/**
 * Removes everything the plugin stored.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Called from uninstall.php. Must not rely on the plugin being booted.
 */
final class Uninstaller {

	/**
	 * Clean every site of the installation.
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::clean_site();
			return;
		}

		foreach ( get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		) as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::clean_site();
			restore_current_blog();
		}
	}

	/**
	 * Remove the option row and every `_native_seo_*` postmeta row of the current site.
	 */
	private static function clean_site(): void {
		global $wpdb;

		delete_option( Options::OPTION_NAME );
		delete_option( AI\Generator::OPTION );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall removes only this plugin's per-user AI locks.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( '_native_seo_ai_lock_' ) . '%' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall: one DELETE beats one delete_post_meta_by_key() per key, and the cache is flushed below.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
				$wpdb->esc_like( Meta::PREFIX ) . '%'
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall removes only this plugin's term fields; source Yoast options remain untouched.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->termmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( Meta::PREFIX ) . '%' ) );

		wp_cache_flush();
	}
}
