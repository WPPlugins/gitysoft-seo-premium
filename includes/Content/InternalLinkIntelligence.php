<?php
/**
 * Internal Link Intelligence and Orphan Content Detector for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Content
 */

namespace Gitysoft\SEO\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class InternalLinkIntelligence
 */
class InternalLinkIntelligence {

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'analyze_post_links' ), 20, 2 );
	}

	/**
	 * Analyze outgoing internal links on save.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public static function analyze_post_links( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( 'publish' !== $post->post_status ) {
			return;
		}

		$content  = $post->post_content;
		$site_url = home_url();

		// Find all links in content.
		preg_match_all( '/<a\s+[^>]*href=[\'"]([^\'"]+)[\'"][^>]*>(.*?)<\/a>/i', $content, $matches, PREG_SET_ORDER );

		$outgoing_count = 0;
		$internal_targets = array();

		foreach ( $matches as $match ) {
			$url  = $match[1];
			$text = wp_strip_all_tags( $match[2] );

			// Check if link is internal.
			if ( 0 === strpos( $url, $site_url ) || 0 === strpos( $url, '/' ) ) {
				$outgoing_count++;
				$target_id = url_to_postid( $url );
				if ( $target_id && $target_id !== $post_id ) {
					$internal_targets[] = $target_id;
				}
			}
		}

		// Store count of outgoing links for this post.
		update_post_meta( $post_id, '_gseo_outgoing_links_count', $outgoing_count );

		// Update incoming links counts on target posts.
		self::recalculate_incoming_links( array_unique( $internal_targets ) );
	}

	/**
	 * Recalculate incoming link counts for given target posts.
	 *
	 * @param array $target_ids Array of target post IDs.
	 * @return void
	 */
	public static function recalculate_incoming_links( array $target_ids ) {
		global $wpdb;

		foreach ( $target_ids as $tid ) {
			$permalink = get_permalink( $tid );
			if ( empty( $permalink ) ) {
				continue;
			}

			// Count occurrences where this permalink appears in published post contents.
			$path = wp_parse_url( $permalink, PHP_URL_PATH );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$count = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('post', 'page') AND (post_content LIKE %s OR post_content LIKE %s)",
					'%' . $wpdb->esc_like( $permalink ) . '%',
					'%' . $wpdb->esc_like( $path ) . '%'
				)
			);

			update_post_meta( $tid, '_gseo_incoming_links_count', (int) $count );
		}
	}

	/**
	 * Retrieve orphaned published posts (incoming links = 0).
	 *
	 * @param int $limit Max records.
	 * @return array
	 */
	public static function get_orphaned_posts( $limit = 50 ) {
		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'meta_query'     => array(
					'relation' => 'OR',
					array(
						'key'     => '_gseo_incoming_links_count',
						'value'   => 0,
						'compare' => '=',
					),
					array(
						'key'     => '_gseo_incoming_links_count',
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);

		$result = array();
		foreach ( $posts as $p ) {
			$result[] = array(
				'id'        => $p->ID,
				'title'     => get_the_title( $p ),
				'url'       => get_permalink( $p ),
				'date'      => get_the_date( 'Y-m-d', $p ),
				'post_type' => $p->post_type,
			);
		}

		return $result;
	}

	/**
	 * Get contextual link suggestions for a post based on shared categories and tags.
	 *
	 * @param int $post_id Post ID.
	 * @param int $limit Number of suggestions.
	 * @return array
	 */
	public static function get_suggestions( $post_id, $limit = 5 ) {
		$categories = wp_get_post_categories( $post_id );
		if ( empty( $categories ) ) {
			return array();
		}

		$related = get_posts(
			array(
				'category__in'   => $categories,
				'post__not_in'   => array( $post_id ),
				'posts_per_page' => $limit,
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$suggestions = array();
		foreach ( $related as $r ) {
			$suggestions[] = array(
				'id'             => $r->ID,
				'title'          => get_the_title( $r ),
				'url'            => get_permalink( $r ),
				'incoming_links' => (int) get_post_meta( $r->ID, '_gseo_incoming_links_count', true ),
			);
		}

		return $suggestions;
	}
}
