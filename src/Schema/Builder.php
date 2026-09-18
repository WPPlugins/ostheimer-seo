<?php
/**
 * Builds the JSON-LD graph for the current request.
 *
 * @package Native_SEO
 */

namespace Native_SEO\Schema;

use Native_SEO\Breadcrumbs;
use Native_SEO\Context;
use Native_SEO\Images;
use Native_SEO\Options;
use Native_SEO\Text;

/**
 * Assembles Organization/LocalBusiness/Person, WebSite, WebPage, Article,
 * ImageObject, author Person and BreadcrumbList into one connected graph.
 *
 * `@id` conventions (ADR 0005):
 *
 * - site entity:  `{home}/#organization` or `{home}/#person`
 * - site logo:    `{home}/#logo`
 * - website:      `{home}/#website`
 * - web page:     the page URL itself
 * - article:      `{url}#article`
 * - main image:   `{url}#primaryimage`
 * - breadcrumb:   `{url}#breadcrumb`
 * - author:       `{home}/#/schema/person/{hash}`
 */
final class Builder {

	/**
	 * URL of the current request.
	 *
	 * @var string
	 */
	private string $url;

	/**
	 * BCP 47 language tag of the site.
	 *
	 * @var string
	 */
	private string $language;

	/**
	 * `@id` of the site entity (Organization, LocalBusiness or Person).
	 *
	 * @var string
	 */
	private string $site_entity_id;

	/**
	 * Build the graph.
	 */
	public function build(): Graph {
		$graph = new Graph();

		$this->url            = Context::current_url();
		$this->language       = (string) get_bloginfo( 'language' );
		$this->site_entity_id = home_url( Options::ENTITY_PERSON === Options::get( 'entity_type' ) ? '/#person' : '/#organization' );

		$this->add_site_entity( $graph );
		$this->add_website( $graph );
		$this->add_webpage( $graph );
		$this->add_breadcrumbs( $graph );

		return $graph;
	}

	/**
	 * The Organization, LocalBusiness or Person that runs the site.
	 *
	 * @param Graph $graph The graph.
	 */
	private function add_site_entity( Graph $graph ): void {
		$entity_type       = Options::get( 'entity_type' );
		$is_person         = Options::ENTITY_PERSON === $entity_type;
		$is_local_business = Options::ENTITY_LOCAL_BUSINESS === $entity_type;
		$schema_type       = $is_person ? 'Person' : 'Organization';

		if ( $is_local_business ) {
			$local       = Options::get( 'local_business' );
			$local       = is_array( $local ) ? $local : array();
			$stored_type = is_string( $local['type'] ?? null ) ? $local['type'] : '';
			$schema_type = in_array( $stored_type, Options::local_business_types(), true ) ? $stored_type : 'LocalBusiness';
		}

		$node = array(
			'@type' => $schema_type,
			'@id'   => $this->site_entity_id,
			'name'  => Options::entity_name(),
			'url'   => home_url( '/' ),
		);

		if ( $is_local_business ) {
			$node = array_merge( $node, $this->local_business_properties( $local ) );
		}

		$logo = $this->site_logo();
		if ( null !== $logo ) {
			$logo_node = array_merge(
				array(
					'@type' => 'ImageObject',
					'@id'   => home_url( '/#logo' ),
				),
				$logo,
				array( 'caption' => Options::entity_name() )
			);
			$graph->add( $logo_node );

			$node['image'] = Graph::ref( $logo_node['@id'] );
			if ( ! $is_person ) {
				$node['logo'] = Graph::ref( $logo_node['@id'] );
			}
		}

		$same_as = Options::get( 'same_as' );
		if ( is_array( $same_as ) && ! empty( $same_as ) ) {
			$node['sameAs'] = array_values( $same_as );
		}

		$graph->add( $this->filter_node( $node, 'site_entity' ) );
	}

	/**
	 * Non-empty LocalBusiness contact, address, service-area and opening-hours properties.
	 *
	 * @param array<string, mixed> $settings Sanitized local-business settings.
	 * @return array<string, mixed>
	 */
	private function local_business_properties( array $settings ): array {
		$properties = array();

		foreach ( array( 'telephone', 'email' ) as $key ) {
			if ( is_string( $settings[ $key ] ?? null ) && '' !== $settings[ $key ] ) {
				$properties[ $key ] = $settings[ $key ];
			}
		}

		$address = array( '@type' => 'PostalAddress' );
		foreach ( array(
			'street_address'   => 'streetAddress',
			'address_locality' => 'addressLocality',
			'address_region'   => 'addressRegion',
			'postal_code'      => 'postalCode',
			'address_country'  => 'addressCountry',
		) as $setting => $property ) {
			if ( is_string( $settings[ $setting ] ?? null ) && '' !== $settings[ $setting ] ) {
				$address[ $property ] = $settings[ $setting ];
			}
		}
		if ( count( $address ) > 1 ) {
			$properties['address'] = $address;
		}

		if ( is_string( $settings['area_served'] ?? null ) && '' !== $settings['area_served'] ) {
			$properties['areaServed'] = $settings['area_served'];
		}

		$hours = Opening_Hours::specification( $settings['opening_hours'] ?? null );
		if ( ! empty( $hours ) ) {
			$properties['openingHoursSpecification'] = $hours;
		}

		return $properties;
	}

	/**
	 * The WebSite node with its search action.
	 *
	 * @param Graph $graph The graph.
	 */
	private function add_website( Graph $graph ): void {
		$node = array(
			'@type'      => 'WebSite',
			'@id'        => home_url( '/#website' ),
			'url'        => home_url( '/' ),
			'name'       => Text::plain( (string) get_bloginfo( 'name' ) ),
			'publisher'  => Graph::ref( $this->site_entity_id ),
			'inLanguage' => $this->language,
		);

		$tagline = Text::plain( (string) get_bloginfo( 'description' ) );
		if ( '' !== $tagline ) {
			$node['description'] = $tagline;
		}

		$node['potentialAction'] = array(
			array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);

		$graph->add( $this->filter_node( $node, 'website' ) );
	}

	/**
	 * The WebPage node for the current request, plus Article, image and
	 * author nodes when the request is a single post.
	 *
	 * @param Graph $graph The graph.
	 */
	private function add_webpage( Graph $graph ): void {
		$node = array(
			'@type'      => $this->webpage_type(),
			'@id'        => $this->url,
			'url'        => $this->url,
			'name'       => Context::title(),
			'isPartOf'   => Graph::ref( home_url( '/#website' ) ),
			'inLanguage' => $this->language,
			'breadcrumb' => Graph::ref( $this->url . '#breadcrumb' ),
		);

		$description = Context::description();
		if ( '' !== $description ) {
			$node['description'] = $description;
		}

		if ( is_front_page() ) {
			$node['about'] = Graph::ref( $this->site_entity_id );
		}

		if ( is_author() ) {
			$author = get_userdata( get_queried_object_id() );
			if ( $author instanceof \WP_User ) {
				$node['mainEntity'] = Graph::ref( $this->add_author( $graph, $author ) );
			}
		}

		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof \WP_Post ) {
			$node['datePublished'] = get_the_date( DATE_W3C, $post );
			$node['dateModified']  = get_the_modified_date( DATE_W3C, $post );

			$image_id = $this->add_primary_image( $graph, $post );
			if ( null !== $image_id ) {
				$node['primaryImageOfPage'] = Graph::ref( $image_id );
			}

			if ( $this->is_article( $post ) ) {
				$this->add_article( $graph, $post, $image_id );
			}
		}

		$graph->add( $this->filter_node( $node, 'webpage' ) );
	}

	/**
	 * The Article node for a single post.
	 *
	 * @param Graph       $graph    The graph.
	 * @param \WP_Post    $post     The post.
	 * @param string|null $image_id `@id` of the primary image node, if any.
	 */
	private function add_article( Graph $graph, \WP_Post $post, ?string $image_id ): void {
		$node = array(
			'@type'            => 'Article',
			'@id'              => $this->url . '#article',
			'isPartOf'         => Graph::ref( $this->url ),
			'mainEntityOfPage' => Graph::ref( $this->url ),
			'headline'         => Text::plain( get_the_title( $post ) ),
			'publisher'        => Graph::ref( $this->site_entity_id ),
			'datePublished'    => get_the_date( DATE_W3C, $post ),
			'dateModified'     => get_the_modified_date( DATE_W3C, $post ),
			'inLanguage'       => $this->language,
		);

		$author = get_userdata( (int) $post->post_author );
		if ( $author instanceof \WP_User ) {
			$node['author'] = Graph::ref( $this->add_author( $graph, $author ) );
		}

		if ( null !== $image_id ) {
			$node['image'] = Graph::ref( $image_id );
		}

		$categories = get_the_terms( $post, 'category' );
		if ( is_array( $categories ) && ! empty( $categories ) ) {
			$node['articleSection'] = array_values( array_map( static fn( \WP_Term $term ): string => Text::plain( $term->name ), $categories ) );
		}

		$tags = get_the_terms( $post, 'post_tag' );
		if ( is_array( $tags ) && ! empty( $tags ) ) {
			$node['keywords'] = array_values( array_map( static fn( \WP_Term $term ): string => Text::plain( $term->name ), $tags ) );
		}

		$word_count = Text::word_count( $post );
		if ( $word_count > 0 ) {
			$node['wordCount'] = $word_count;
		}

		$graph->add( $this->filter_node( $node, 'article' ) );
	}

	/**
	 * The BreadcrumbList for the current request.
	 *
	 * @param Graph $graph The graph.
	 */
	private function add_breadcrumbs( Graph $graph ): void {
		$trail = Breadcrumbs::trail();
		if ( empty( $trail ) ) {
			return;
		}

		$elements = array();
		$last     = count( $trail ) - 1;

		foreach ( array_values( $trail ) as $index => $crumb ) {
			$element = array(
				'@type'    => 'ListItem',
				'position' => $index + 1,
				'name'     => (string) $crumb['name'],
			);
			// Google recommends omitting `item` on the last element; it is the current page.
			if ( $index < $last && '' !== (string) $crumb['url'] ) {
				$element['item'] = (string) $crumb['url'];
			}
			$elements[] = $element;
		}

		$graph->add(
			$this->filter_node(
				array(
					'@type'           => 'BreadcrumbList',
					'@id'             => $this->url . '#breadcrumb',
					'itemListElement' => $elements,
				),
				'breadcrumb'
			)
		);
	}

	/**
	 * Add the post's featured image as an ImageObject.
	 *
	 * @param Graph    $graph The graph.
	 * @param \WP_Post $post  The post.
	 * @return string|null The node's `@id`, or null when there is no featured image.
	 */
	private function add_primary_image( Graph $graph, \WP_Post $post ): ?string {
		$attachment_id = (int) get_post_thumbnail_id( $post );
		if ( $attachment_id <= 0 ) {
			return null;
		}

		$image = $this->image_object( $attachment_id );
		if ( null === $image ) {
			return null;
		}

		$id  = $this->url . '#primaryimage';
		$alt = Text::plain( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );

		$node = array_merge(
			array(
				'@type' => 'ImageObject',
				'@id'   => $id,
			),
			$image
		);
		if ( '' !== $alt ) {
			$node['caption'] = $alt;
		}

		$graph->add( $this->filter_node( $node, 'primary_image' ) );

		return $id;
	}

	/**
	 * Add (or reuse) the Person node for a user.
	 *
	 * @param Graph    $graph The graph.
	 * @param \WP_User $user  The user.
	 * @return string The node's `@id`.
	 */
	private function add_author( Graph $graph, \WP_User $user ): string {
		$id = home_url( '/#/schema/person/' . wp_hash( (string) $user->ID ) );

		if ( $graph->has( $id ) ) {
			return $id;
		}

		$node = array(
			'@type' => 'Person',
			'@id'   => $id,
			'name'  => Text::plain( $user->display_name ),
			'url'   => get_author_posts_url( $user->ID ),
		);

		$bio = Text::plain( (string) $user->description );
		if ( '' !== $bio ) {
			$node['description'] = $bio;
		}

		$website = esc_url_raw( (string) $user->user_url, array( 'http', 'https' ) );
		if ( '' !== $website ) {
			$node['sameAs'] = array( $website );
		}

		$graph->add( $this->filter_node( $node, 'author' ) );

		return $id;
	}

	/**
	 * Which WebPage subtype describes the current request.
	 */
	private function webpage_type(): string {
		if ( is_search() ) {
			return 'SearchResultsPage';
		}
		if ( is_author() ) {
			return 'ProfilePage';
		}
		if ( is_archive() || is_home() ) {
			return 'CollectionPage';
		}

		return 'WebPage';
	}

	/**
	 * Whether a post gets an Article node in addition to its WebPage.
	 *
	 * @param \WP_Post $post The post.
	 */
	private function is_article( \WP_Post $post ): bool {
		/**
		 * Filters which post types are described as schema.org Article.
		 *
		 * @since 0.1.0
		 *
		 * @param string[] $post_types Post type slugs. Default `array( 'post' )`.
		 */
		$post_types = (array) apply_filters( 'native_seo_schema_article_post_types', array( 'post' ) );

		return in_array( $post->post_type, $post_types, true );
	}

	/**
	 * Logo of the site entity: the theme's site logo, else the site icon.
	 *
	 * Both come from Appearance → Customize → Site Identity, so the plugin
	 * needs no media picker of its own (ADR 0005). The lookup itself lives in
	 * {@see Images}, shared with the Open Graph image (ADR 0013).
	 *
	 * @return array<string, mixed>|null ImageObject properties without `@type`/`@id`.
	 */
	private function site_logo(): ?array {
		return $this->image_object( (int) Options::get( 'schema_logo' ) ) ?? $this->image_object( Images::site_logo_id() );
	}

	/**
	 * URL and dimensions of an attachment's full-size file, in the shape this
	 * class has always used. {@see Images::attachment()} does the lookup.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, mixed>|null ImageObject properties without `@type`/`@id`.
	 */
	private function image_object( int $attachment_id ): ?array {
		$image = Images::attachment( $attachment_id );
		if ( null === $image ) {
			return null;
		}

		$object = array(
			'url'        => $image['url'],
			'contentUrl' => $image['url'],
		);

		if ( isset( $image['width'], $image['height'] ) ) {
			$object['width']  = $image['width'];
			$object['height'] = $image['height'];
		}

		return $object;
	}

	/**
	 * Let extensions adjust a node before it enters the graph.
	 *
	 * @param array<string, mixed> $node    The node.
	 * @param string               $context Short name of the producer, e.g. `article`.
	 * @return array<string, mixed>
	 */
	private function filter_node( array $node, string $context ): array {
		/**
		 * Filters one node of the JSON-LD graph before it is added.
		 *
		 * Return an empty array to drop the node.
		 *
		 * @since 0.1.0
		 *
		 * @param array<string, mixed> $node    The node.
		 * @param string               $context Producer: site_entity, website, webpage, article,
		 *                                      primary_image, author or breadcrumb.
		 */
		return (array) apply_filters( 'native_seo_schema_node', $node, $context );
	}
}
