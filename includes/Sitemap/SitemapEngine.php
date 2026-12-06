<?php
/**
 * Advanced XML and HTML Sitemap Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Sitemap
 */

namespace Gitysoft\SEO\Sitemap;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SitemapEngine
 */
class SitemapEngine {

	/**
	 * Initialize rewrite rules and query vars for sitemaps.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrites' ) );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render_sitemap' ) );
	}

	/**
	 * Register sitemap rewrite rules.
	 *
	 * @return void
	 */
	public static function register_rewrites() {
		$opts = Options::get( 'sitemaps' );
		if ( empty( $opts['enabled'] ) ) {
			return;
		}

		// Sitemap Index: sitemap_index.xml
		add_rewrite_rule(
			'^sitemap_index\.xml$',
			'index.php?gseo_sitemap=index',
			'top'
		);

		// Individual Type Sitemaps: (post|page|category|...)-sitemap([0-9]+)?\.xml
		add_rewrite_rule(
			'^([a-z0-9_-]+)-sitemap([0-9]+)?\.xml$',
			'index.php?gseo_sitemap=$matches[1]&gseo_page=$matches[2]',
			'top'
		);
	}

	/**
	 * Register query variables.
	 *
	 * @param array $vars Public query vars.
	 * @return array
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'gseo_sitemap';
		$vars[] = 'gseo_page';
		return $vars;
	}

	/**
	 * Intercept template request and render appropriate XML sitemap.
	 *
	 * @return void
	 */
	public static function render_sitemap() {
		$sitemap = get_query_var( 'gseo_sitemap' );
		if ( empty( $sitemap ) ) {
			return;
		}

		// Ensure headers are sent cleanly.
		if ( ! headers_sent() ) {
			header( 'HTTP/1.1 200 OK' );
			header( 'Content-Type: application/xml; charset=utf-8' );
			header( 'X-Robots-Tag: noindex, follow', true );
		}

		if ( 'index' === $sitemap ) {
			self::render_index_sitemap();
		} else {
			self::render_sub_sitemap( $sitemap );
		}
		exit;
	}

	/**
	 * Render XML Sitemap Index.
	 *
	 * @return void
	 */
	public static function render_index_sitemap() {
		$opts = Options::get( 'sitemaps' );
		$post_types = ! empty( $opts['post_types'] ) ? (array) $opts['post_types'] : array( 'post', 'page' );
		$taxonomies = ! empty( $opts['taxonomies'] ) ? (array) $opts['taxonomies'] : array( 'category' );

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

		// Post type sitemaps.
		foreach ( $post_types as $pt ) {
			$counts = wp_count_posts( $pt );
			if ( ! empty( $counts->publish ) && $counts->publish > 0 ) {
				$last_mod = get_lastpostmodified( 'gmt', $pt );
				$mod_iso  = $last_mod ? gmdate( 'c', strtotime( $last_mod ) ) : gmdate( 'c' );
				echo "\t<sitemap>\n";
				echo "\t\t<loc>" . esc_url( home_url( "/{$pt}-sitemap.xml" ) ) . "</loc>\n";
				echo "\t\t<lastmod>" . esc_html( $mod_iso ) . "</lastmod>\n";
				echo "\t</sitemap>\n";
			}
		}

		// Taxonomy sitemaps.
		foreach ( $taxonomies as $tax ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => true, 'fields' => 'ids' ) );
			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				echo "\t<sitemap>\n";
				echo "\t\t<loc>" . esc_url( home_url( "/{$tax}-sitemap.xml" ) ) . "</loc>\n";
				echo "\t\t<lastmod>" . esc_html( gmdate( 'c' ) ) . "</lastmod>\n";
				echo "\t</sitemap>\n";
			}
		}

		echo '</sitemapindex>';
	}

	/**
	 * Render Individual Type or Taxonomy Sitemap.
	 *
	 * @param string $type Post type or taxonomy slug.
	 * @return void
	 */
	public static function render_sub_sitemap( $type ) {
		$opts = Options::get( 'sitemaps' );
		$entries_limit = ! empty( $opts['entries_per_page'] ) ? min( 1000, (int) $opts['entries_per_page'] ) : 1000;

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

		if ( post_type_exists( $type ) ) {
			$posts = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'publish',
					'posts_per_page' => $entries_limit,
					'orderby'        => 'modified',
					'order'          => 'DESC',
				)
			);

			foreach ( $posts as $post ) {
				// Skip if marked noindex.
				$noindex = get_post_meta( $post->ID, '_gseo_robots_noindex', true );
				if ( $noindex ) {
					continue;
				}

				echo "\t<url>\n";
				echo "\t\t<loc>" . esc_url( get_permalink( $post->ID ) ) . "</loc>\n";
				echo "\t\t<lastmod>" . esc_html( get_the_modified_date( 'c', $post ) ) . "</lastmod>\n";

				// Image attachment or featured image.
				if ( ! empty( $opts['include_images'] ) && has_post_thumbnail( $post->ID ) ) {
					$img_url = get_the_post_thumbnail_url( $post->ID, 'full' );
					if ( $img_url ) {
						echo "\t\t<image:image>\n";
						echo "\t\t\t<image:loc>" . esc_url( $img_url ) . "</image:loc>\n";
						echo "\t\t\t<image:title>" . esc_html( get_the_title( $post->ID ) ) . "</image:title>\n";
						echo "\t\t</image:image>\n";
					}
				}

				echo "\t</url>\n";
			}
		} elseif ( taxonomy_exists( $type ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $type,
					'hide_empty' => true,
					'number'     => $entries_limit,
				)
			);

			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					echo "\t<url>\n";
					echo "\t\t<loc>" . esc_url( get_term_link( $term ) ) . "</loc>\n";
					echo "\t\t<changefreq>weekly</changefreq>\n";
					echo "\t</url>\n";
				}
			}
		}

		echo '</urlset>';
	}
}
