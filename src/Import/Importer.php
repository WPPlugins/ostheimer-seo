<?php
/**
 * Importer contract.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

/**
 * An importer copies SEO data from another plugin into Ostheimer SEO's storage.
 *
 * Rules every importer follows (ADR 0006): read the source, never modify or
 * delete it; be idempotent; work in batches so large sites finish.
 */
interface Importer {

	/**
	 * Machine name, e.g. `yoast`.
	 */
	public function slug(): string;

	/**
	 * Human name of the source plugin, e.g. `Yoast SEO`. Brand names are not translated.
	 */
	public function label(): string;

	/**
	 * Number of posts that carry source data.
	 */
	public function count(): int;

	/** Whether site-level source settings exist independently of post metadata. */
	public function has_site_settings(): bool;

	/**
	 * Whether the source plugin is currently active.
	 */
	public function is_source_active(): bool;

	/**
	 * Import one batch of posts.
	 *
	 * @param int  $offset    Number of posts already handled.
	 * @param int  $limit     Batch size.
	 * @param bool $overwrite Replace values Ostheimer SEO already has.
	 */
	public function run( int $offset, int $limit, bool $overwrite ): Batch_Result;
}
