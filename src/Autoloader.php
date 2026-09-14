<?php
/**
 * Minimal PSR-4 autoloader.
 *
 * The plugin ships without a Composer runtime: this class maps one namespace
 * prefix onto one directory and nothing more. Composer is used for development
 * tooling only (see composer.json), never at runtime.
 *
 * @package Native_SEO
 */

namespace Native_SEO;

/**
 * Registers a PSR-4 namespace prefix with spl_autoload_register().
 */
final class Autoloader {

	/**
	 * Map a namespace prefix onto a base directory.
	 *
	 * File names follow PSR-4: the class `Native_SEO\Admin\Settings_Page` lives
	 * in `<base_dir>/Admin/Settings_Page.php`. See ADR 0003.
	 *
	 * @param string $prefix   Namespace prefix, with or without trailing backslash.
	 * @param string $base_dir Absolute directory that holds the prefix's classes.
	 */
	public static function register( string $prefix, string $base_dir ): void {
		$prefix   = rtrim( $prefix, '\\' ) . '\\';
		$base_dir = rtrim( $base_dir, '/\\' ) . '/';

		spl_autoload_register(
			static function ( string $class_name ) use ( $prefix, $base_dir ): void {
				if ( ! str_starts_with( $class_name, $prefix ) ) {
					return;
				}

				$relative = substr( $class_name, strlen( $prefix ) );
				$file     = $base_dir . str_replace( '\\', '/', $relative ) . '.php';

				if ( is_file( $file ) ) {
					require $file;
				}
			}
		);
	}
}
