<?php
/**
 * In-Depth Site SEO Audit and Scoring Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Audit
 */

namespace Gitysoft\SEO\Audit;

use Gitysoft\SEO\Core\Options;
use Gitysoft\SEO\Image\ImageSEO;
use Gitysoft\SEO\Content\InternalLinkIntelligence;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SiteAuditEngine
 */
class SiteAuditEngine {

	/**
	 * Run full site SEO audit scan.
	 *
	 * @return array Audit results and scores.
	 */
	public static function run_audit() {
		global $wpdb;

		$issues = array();

		// 1. Scan Posts & Pages for Metadata, H1, Thin Content.
		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'posts_per_page' => 150,
			)
		);

		$total_scanned    = count( $posts );
		$missing_titles   = 0;
		$missing_desc     = 0;
		$thin_content     = 0;
		$missing_h1       = 0;
		$duplicate_titles = array();
		$all_titles       = array();

		foreach ( $posts as $post ) {
			$title = get_the_title( $post );
			$desc  = get_post_meta( $post->ID, '_gseo_description', true );

			if ( empty( $title ) ) {
				$missing_titles++;
				$issues[] = array(
					'severity' => 'critical',
					'category' => 'on_page',
					/* translators: %d: Post ID. */
					'message'  => sprintf( __( 'Post ID %d has an empty title.', 'gitysoft-seo-premium' ), $post->ID ),
					'item_id'  => $post->ID,
				);
			} else {
				if ( in_array( $title, $all_titles, true ) ) {
					$duplicate_titles[] = $title;
				} else {
					$all_titles[] = $title;
				}
			}

			if ( empty( $desc ) && empty( $post->post_excerpt ) ) {
				$missing_desc++;
				$issues[] = array(
					'severity' => 'warning',
					'category' => 'on_page',
					/* translators: %s: Page title. */
					'message'  => sprintf( __( 'Page "%s" is missing a meta description.', 'gitysoft-seo-premium' ), esc_html( $title ) ),
					'item_id'  => $post->ID,
				);
			}

			// Check word count.
			$word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );
			if ( $word_count < 250 ) {
				$thin_content++;
				$issues[] = array(
					'severity' => 'warning',
					'category' => 'content',
					/* translators: 1: Page title, 2: Word count. */
					'message'  => sprintf( __( 'Page "%1$s" has thin content (%2$d words).', 'gitysoft-seo-premium' ), esc_html( $title ), (int) $word_count ),
					'item_id'  => $post->ID,
				);
			}

			// Check for H1 in content (if theme doesn't render it).
			if ( false === stripos( $post->post_content, '<h1' ) ) {
				$missing_h1++;
			}
		}

		if ( ! empty( $duplicate_titles ) ) {
			$issues[] = array(
				'severity' => 'critical',
				'category' => 'on_page',
				/* translators: %d: Number of duplicate titles. */
				'message'  => sprintf( __( 'Found %d duplicate page titles across the site.', 'gitysoft-seo-premium' ), count( $duplicate_titles ) ),
				'item_id'  => 0,
			);
		}

		// 2. Scan Missing Image ALT tags.
		$missing_alt_images = ImageSEO::scan_missing_alt( 50 );
		$missing_alt_count  = count( $missing_alt_images );
		if ( $missing_alt_count > 0 ) {
			$issues[] = array(
				'severity' => 'warning',
				'category' => 'technical',
				/* translators: %d: Number of images missing ALT text. */
				'message'  => sprintf( __( '%d images in Media Library are missing ALT text.', 'gitysoft-seo-premium' ), $missing_alt_count ),
				'item_id'  => 0,
			);
		}

		// 3. Scan Orphaned Pages.
		$orphans = InternalLinkIntelligence::get_orphaned_posts( 50 );
		$orphaned_count = count( $orphans );
		if ( $orphaned_count > 0 ) {
			$issues[] = array(
				'severity' => 'info',
				'category' => 'content',
				/* translators: %d: Number of orphaned posts. */
				'message'  => sprintf( __( '%d published posts have no internal incoming links (Orphan Content).', 'gitysoft-seo-premium' ), $orphaned_count ),
				'item_id'  => 0,
			);
		}

		// 4. Technical HTTPS & Sitemaps Checks.
		$is_ssl = is_ssl();
		if ( ! $is_ssl ) {
			$issues[] = array(
				'severity' => 'critical',
				'category' => 'technical',
				'message'  => __( 'Site is not using HTTPS. Search engines strongly favor secure connections.', 'gitysoft-seo-premium' ),
				'item_id'  => 0,
			);
		}

		// Calculate realistic scores based on detected issues.
		$technical_score = $is_ssl ? 92 : 65;
		if ( $missing_alt_count > 10 ) {
			$technical_score -= 8;
		}

		$content_score = 95;
		if ( $missing_desc > 0 ) {
			$content_score -= min( 20, $missing_desc * 3 );
		}
		if ( $thin_content > 0 ) {
			$content_score -= min( 15, $thin_content * 2 );
		}

		$schema_opts = Options::get( 'schema' );
		$schema_score = ! empty( $schema_opts['enabled'] ) ? 96 : 40;

		$overall_score = (int) round( ( $technical_score * 0.35 ) + ( $content_score * 0.45 ) + ( $schema_score * 0.20 ) );

		$result = array(
			'overall_score'       => max( 10, min( 100, $overall_score ) ),
			'technical_score'     => max( 10, min( 100, $technical_score ) ),
			'content_score'       => max( 10, min( 100, $content_score ) ),
			'schema_score'        => max( 10, min( 100, $schema_score ) ),
			'total_pages_scanned' => $total_scanned,
			'missing_titles'      => $missing_titles,
			'missing_desc'        => $missing_desc,
			'thin_content'        => $thin_content,
			'missing_alt_count'   => $missing_alt_count,
			'orphaned_count'      => $orphaned_count,
			'issues'              => $issues,
			'created_at'          => current_time( 'mysql' ),
		);

		// Save to database.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'gseo_audits',
			array(
				'overall_score'       => $result['overall_score'],
				'technical_score'     => $result['technical_score'],
				'content_score'       => $result['content_score'],
				'schema_score'        => $result['schema_score'],
				'total_pages_scanned' => $result['total_pages_scanned'],
				'issues_found'        => wp_json_encode( $issues ),
				'created_at'          => $result['created_at'],
			),
			array( '%d', '%d', '%d', '%d', '%d', '%s', '%s' )
		);

		return $result;
	}

	/**
	 * Retrieve latest audit results.
	 *
	 * @return array
	 */
	public static function get_latest_audit() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			"SELECT * FROM {$wpdb->prefix}gseo_audits ORDER BY id DESC LIMIT 1"
		);

		if ( ! $row ) {
			return self::run_audit();
		}

		return array(
			'overall_score'       => (int) $row->overall_score,
			'technical_score'     => (int) $row->technical_score,
			'content_score'       => (int) $row->content_score,
			'schema_score'        => (int) $row->schema_score,
			'total_pages_scanned' => (int) $row->total_pages_scanned,
			'issues'              => json_decode( $row->issues_found, true ),
			'created_at'          => $row->created_at,
		);
	}
}
