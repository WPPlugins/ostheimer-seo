<?php
/**
 * Result of one import batch.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Import;

/**
 * What one call to {@see Importer::run()} did.
 */
final class Batch_Result {

	/**
	 * Constructor.
	 *
	 * @param int  $posts  Posts handled in this batch.
	 * @param int  $values Meta values written in this batch.
	 * @param bool $done   Whether there is nothing left after this batch.
	 */
	public function __construct(
		public readonly int $posts,
		public readonly int $values,
		public readonly bool $done
	) {
	}
}
