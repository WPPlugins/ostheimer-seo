<?php
/**
 * Theme template helpers.
 *
 * @package Native_SEO
 */

defined( 'ABSPATH' ) || exit;

/** Print the accessible breadcrumb trail in a theme template. */
function native_seo_breadcrumbs(): void {
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shared renderer escapes names, URLs and attributes before applying its markup filter.
	echo Native_SEO\Frontend\Breadcrumb_Output::render();
}
