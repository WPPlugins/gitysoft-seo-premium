<?php
/**
 * JSON-LD Schema Graph Builder for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Schema
 */

namespace Gitysoft\SEO\Schema;

use Gitysoft\SEO\Core\Options;
use Gitysoft\SEO\SEO\MetaEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SchemaGraphBuilder
 */
class SchemaGraphBuilder {

	/**
	 * Initialize schema rendering hook.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'render_schema_graph' ), 20 );
	}

	/**
	 * Output JSON-LD @graph in wp_head.
	 *
	 * @return void
	 */
	public static function render_schema_graph() {
		$schema_opts = Options::get( 'schema' );
		if ( empty( $schema_opts['enabled'] ) ) {
			return;
		}

		$graph = self::generate_graph();
		if ( empty( $graph ) ) {
			return;
		}

		$json_data = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		$json_output = wp_json_encode(
			$json_data,
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
		);

		echo "\n<!-- JSON-LD Structured Data - Gitysoft SEO Premium -->\n";
		if ( ! empty( $json_output ) ) {
			wp_print_inline_script_tag(
				"\n" . $json_output . "\n",
				array(
					'type'  => 'application/ld+json',
					'class' => 'gitysoft-schema-graph',
				)
			);
		}
		echo "<!-- / JSON-LD Structured Data -->\n\n";
	}

	/**
	 * Build unified Schema @graph.
	 *
	 * @return array
	 */
	public static function generate_graph() {
		$graph = array();

		// 1. Organization or Person (Publisher).
		$graph[] = self::build_organization();

		// 2. WebSite entity.
		$graph[] = self::build_website();

		// 3. WebPage entity.
		$webpage = self::build_webpage();
		if ( ! empty( $webpage ) ) {
			$graph[] = $webpage;
		}

		// 4. BreadcrumbList.
		$breadcrumbs = self::build_breadcrumbs();
		if ( ! empty( $breadcrumbs ) ) {
			$graph[] = $breadcrumbs;
		}

		// 5. Singular Content (Article, Product, Recipe, Event, etc.).
		if ( is_singular() ) {
			$post_id     = get_the_ID();
			$schema_type = get_post_meta( $post_id, '_gseo_schema_type', true );
			if ( empty( $schema_type ) ) {
				$schema_type = is_page() ? 'WebPage' : 'Article';
			}

			// If WooCommerce product, build Product schema.
			if ( function_exists( 'is_product' ) && is_product() ) {
				$product_schema = self::build_woocommerce_product( $post_id );
				if ( ! empty( $product_schema ) ) {
					$graph[] = $product_schema;
				}
			} elseif ( in_array( $schema_type, array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) ) {
				$graph[] = self::build_article( $post_id, $schema_type );
			}
		}

		// 6. LocalBusiness Schema if enabled.
		$local_opts = Options::get( 'local_seo' );
		if ( ! empty( $local_opts['street_address'] ) && ( is_front_page() || is_home() ) ) {
			$graph[] = self::build_local_business();
		}

		/**
		 * Filter the generated schema graph before output.
		 *
		 * @param array $graph Schema items array.
		 */
		return apply_filters( 'gseo_schema_graph', array_values( array_filter( $graph ) ) );
	}

	/**
	 * Build Organization schema entity.
	 *
	 * @return array
	 */
	public static function build_organization() {
		$schema_opts = Options::get( 'schema' );
		$site_url    = trailingslashit( home_url() );

		$org = array(
			'@type' => ! empty( $schema_opts['entity_type'] ) ? $schema_opts['entity_type'] : 'Organization',
			'@id'   => $site_url . '#organization',
			'name'  => ! empty( $schema_opts['organization_name'] ) ? $schema_opts['organization_name'] : get_bloginfo( 'name' ),
			'url'   => $site_url,
		);

		if ( ! empty( $schema_opts['organization_logo'] ) ) {
			$org['logo'] = array(
				'@type'   => 'ImageObject',
				'@id'     => $site_url . '#logo',
				'url'     => esc_url_raw( $schema_opts['organization_logo'] ),
				'caption' => $org['name'],
			);
			$org['image'] = array( '@id' => $site_url . '#logo' );
		}

		if ( ! empty( $schema_opts['phone'] ) ) {
			$org['telephone'] = $schema_opts['phone'];
		}

		if ( ! empty( $schema_opts['social_profiles'] ) && is_array( $schema_opts['social_profiles'] ) ) {
			$org['sameAs'] = array_values( array_filter( array_map( 'esc_url_raw', $schema_opts['social_profiles'] ) ) );
		}

		return $org;
	}

	/**
	 * Build WebSite schema entity.
	 *
	 * @return array
	 */
	public static function build_website() {
		$site_url = trailingslashit( home_url() );

		return array(
			'@type'           => 'WebSite',
			'@id'             => $site_url . '#website',
			'url'             => $site_url,
			'name'            => get_bloginfo( 'name' ),
			'description'     => get_bloginfo( 'description' ),
			'publisher'       => array( '@id' => $site_url . '#organization' ),
			'potentialAction' => array(
				array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => $site_url . '?s={search_term_string}',
					),
					'query-input' => 'required name=search_term_string',
				),
			),
		);
	}

	/**
	 * Build WebPage schema entity.
	 *
	 * @return array
	 */
	public static function build_webpage() {
		$site_url = trailingslashit( home_url() );
		$url      = is_singular() ? get_permalink() : ( is_front_page() ? $site_url : ( home_url( add_query_arg( array(), '' ) ) ) );

		$webpage = array(
			'@type'      => 'WebPage',
			'@id'        => $url . '#webpage',
			'url'        => $url,
			'name'       => MetaEngine::filter_title( '' ),
			'isPartOf'   => array( '@id' => $site_url . '#website' ),
			'breadcrumb' => array( '@id' => $url . '#breadcrumb' ),
		);

		if ( is_singular() ) {
			$post = get_post();
			if ( $post ) {
				$webpage['datePublished'] = get_the_date( 'c', $post );
				$webpage['dateModified']  = get_the_modified_date( 'c', $post );
			}
		}

		return $webpage;
	}

	/**
	 * Build BreadcrumbList schema entity.
	 *
	 * @return array|null
	 */
	public static function build_breadcrumbs() {
		$general = Options::get( 'general' );
		if ( empty( $general['breadcrumbs_active'] ) ) {
			return null;
		}

		$current_url = is_singular() ? get_permalink() : home_url( '/' );
		$list = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Home', 'gitysoft-seo-premium' ),
				'item'     => home_url( '/' ),
			),
		);

		if ( is_singular() ) {
			$post = get_post();
			$categories = get_the_category( $post->ID );
			$pos = 2;
			if ( ! empty( $categories ) ) {
				$cat = $categories[0];
				$list[] = array(
					'@type'    => 'ListItem',
					'position' => $pos++,
					'name'     => $cat->name,
					'item'     => get_category_link( $cat->term_id ),
				);
			}

			$list[] = array(
				'@type'    => 'ListItem',
				'position' => $pos,
				'name'     => get_the_title( $post->ID ),
				'item'     => get_permalink( $post->ID ),
			);
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $current_url . '#breadcrumb',
			'itemListElement' => $list,
		);
	}

	/**
	 * Build Article schema entity.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type Article type.
	 * @return array
	 */
	public static function build_article( $post_id, $type = 'Article' ) {
		$post     = get_post( $post_id );
		$site_url = trailingslashit( home_url() );
		$post_url = get_permalink( $post_id );

		$article = array(
			'@type'            => $type,
			'@id'              => $post_url . '#article',
			'isPartOf'         => array( '@id' => $post_url . '#webpage' ),
			'headline'         => get_the_title( $post_id ),
			'datePublished'    => get_the_date( 'c', $post ),
			'dateModified'     => get_the_modified_date( 'c', $post ),
			'mainEntityOfPage' => array( '@id' => $post_url . '#webpage' ),
			'publisher'        => array( '@id' => $site_url . '#organization' ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $post->post_author ),
				'url'   => get_author_posts_url( $post->post_author ),
			),
		);

		if ( has_post_thumbnail( $post_id ) ) {
			$article['image'] = array(
				'@type' => 'ImageObject',
				'url'   => get_the_post_thumbnail_url( $post_id, 'full' ),
			);
		}

		$article['description'] = MetaEngine::get_meta_description();

		return $article;
	}

	/**
	 * Build WooCommerce Product schema.
	 *
	 * @param int $post_id Product post ID.
	 * @return array|null
	 */
	public static function build_woocommerce_product( $post_id ) {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return null;
		}

		$product = wc_get_product( $post_id );
		if ( ! $product ) {
			return null;
		}

		$prod_url = get_permalink( $post_id );
		$schema = array(
			'@type'       => 'Product',
			'@id'         => $prod_url . '#product',
			'name'        => $product->get_name(),
			'url'         => $prod_url,
			'description' => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
			'sku'         => $product->get_sku(),
		);

		if ( has_post_thumbnail( $post_id ) ) {
			$schema['image'] = get_the_post_thumbnail_url( $post_id, 'full' );
		}

		// Offers.
		$schema['offers'] = array(
			'@type'         => 'Offer',
			'price'         => $product->get_price(),
			'priceCurrency' => get_woocommerce_currency(),
			'availability'  => $product->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
			'url'           => $prod_url,
		);

		// Reviews & Ratings.
		if ( $product->get_rating_count() > 0 ) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $product->get_average_rating(),
				'reviewCount' => $product->get_review_count(),
			);
		}

		return $schema;
	}

	/**
	 * Build LocalBusiness Schema.
	 *
	 * @return array
	 */
	public static function build_local_business() {
		$opts = Options::get( 'local_seo' );
		$site_url = trailingslashit( home_url() );

		return array(
			'@type'       => ! empty( $opts['business_type'] ) ? $opts['business_type'] : 'LocalBusiness',
			'@id'         => $site_url . '#localbusiness',
			'name'        => ! empty( $opts['business_name'] ) ? $opts['business_name'] : get_bloginfo( 'name' ),
			'url'         => $site_url,
			'telephone'   => $opts['phone'],
			'priceRange'  => $opts['price_range'],
			'address'     => array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $opts['street_address'],
				'addressLocality' => $opts['city'],
				'addressRegion'   => $opts['region'],
				'postalCode'      => $opts['postal_code'],
				'addressCountry'  => $opts['country'],
			),
			'geo'         => array(
				'@type'     => 'GeoCoordinates',
				'latitude'  => $opts['latitude'],
				'longitude' => $opts['longitude'],
			),
		);
	}
}
