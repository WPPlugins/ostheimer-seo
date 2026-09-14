<?php
/**
 * JSON-LD graph container.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Schema;

/**
 * Holds the nodes of one connected `@graph`, keyed by `@id`.
 *
 * Adding a node with an `@id` that already exists merges the new properties
 * into the existing node, so several producers can enrich the same entity
 * without creating duplicates (ADR 0005).
 */
final class Graph {

	/**
	 * Nodes keyed by `@id`. Nodes without an `@id` are keyed by a counter.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $nodes = array();

	/**
	 * Add or merge a node.
	 *
	 * @param array<string, mixed> $node A schema.org node with `@type` and, ideally, `@id`.
	 */
	public function add( array $node ): void {
		if ( empty( $node['@type'] ) ) {
			return;
		}

		$key = isset( $node['@id'] ) && is_string( $node['@id'] ) ? $node['@id'] : '#anonymous-' . count( $this->nodes );

		$this->nodes[ $key ] = isset( $this->nodes[ $key ] )
			? array_merge( $this->nodes[ $key ], $node )
			: $node;
	}

	/**
	 * Whether a node with the given `@id` exists.
	 *
	 * @param string $id Node `@id`.
	 */
	public function has( string $id ): bool {
		return isset( $this->nodes[ $id ] );
	}

	/**
	 * The nodes as a list, in insertion order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function nodes(): array {
		return array_values( $this->nodes );
	}

	/**
	 * Reference to a node by `@id`, for use inside other nodes.
	 *
	 * @param string $id Node `@id`.
	 * @return array{"@id": string}
	 */
	public static function ref( string $id ): array {
		return array( '@id' => $id );
	}
}
