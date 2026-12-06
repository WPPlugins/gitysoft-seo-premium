<?php
/**
 * Migration Center and Competitor Data Importer for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Migration
 */

namespace Gitysoft\SEO\Migration;

use Gitysoft\SEO\Redirects\RedirectManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MigrationEngine
 */
class MigrationEngine {

	/**
	 * Detect installed competitor SEO plugins and available metadata.
	 *
	 * @return array
	 */
	public static function detect_sources() {
		global $wpdb;

		$sources = array();

		// 1. Yoast SEO.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$yoast_count = $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ('_yoast_wpseo_title', '_yoast_wpseo_metadesc')"
		);
		$sources['yoast'] = array(
			'name'            => 'Yoast SEO / Yoast Premium',
			'post_meta_count' => (int) $yoast_count,
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			'has_redirects'   => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'yoast_seo_redirects' ) ),
		);

		// 2. Rank Math.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rm_count = $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ('rank_math_title', 'rank_math_description', '_rank_math_description')"
		);
		$sources['rank_math'] = array(
			'name'            => 'Rank Math SEO',
			'post_meta_count' => (int) $rm_count,
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			'has_redirects'   => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'rank_math_redirections' ) ),
		);

		// 3. All In One SEO.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$aioseo_meta_count = (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key LIKE '_aioseo_%' OR meta_key LIKE '_aioseop_%'"
		);
		$aioseo_posts_table = esc_sql( $wpdb->prefix . 'aioseo_posts' );
		$aioseo_table_count = 0;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $aioseo_posts_table ) ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$aioseo_table_count = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_id) FROM {$aioseo_posts_table}" );
		}
		$sources['aioseo'] = array(
			'name'            => 'All in One SEO (AIOSEO)',
			'post_meta_count' => max( $aioseo_meta_count, $aioseo_table_count ),
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			'has_redirects'   => (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->prefix . 'aioseo_redirects' ) ),
		);

		// 4. SEOPress.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$seopress_count = $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key IN ('_seopress_titles_title', '_seopress_titles_desc')"
		);
		$sources['seopress'] = array(
			'name'            => 'SEOPress',
			'post_meta_count' => (int) $seopress_count,
			'has_redirects'   => false,
		);

		return $sources;
	}

	/**
	 * Run migration import from specified provider.
	 *
	 * @param string $source Source plugin key (yoast, rank_math, aioseo, seopress).
	 * @return array Results count.
	 */
	public static function run_import( $source ) {
		global $wpdb;

		$imported_posts = 0;
		$imported_redirects = 0;

		switch ( $source ) {
			case 'yoast':
				// Import Titles, Descriptions, Canonicals.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results(
					"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} 
					WHERE meta_key IN ('_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_canonical', '_yoast_wpseo_focuskw', '_yoast_wpseo_meta-robots-noindex')"
				);

				$grouped = array();
				foreach ( $rows as $r ) {
					$grouped[ $r->post_id ][ $r->meta_key ] = $r->meta_value;
				}

				foreach ( $grouped as $post_id => $metas ) {
					if ( ! empty( $metas['_yoast_wpseo_title'] ) ) {
						update_post_meta( $post_id, '_gseo_title', sanitize_text_field( $metas['_yoast_wpseo_title'] ) );
					}
					if ( ! empty( $metas['_yoast_wpseo_metadesc'] ) ) {
						update_post_meta( $post_id, '_gseo_description', sanitize_textarea_field( $metas['_yoast_wpseo_metadesc'] ) );
					}
					if ( ! empty( $metas['_yoast_wpseo_canonical'] ) ) {
						update_post_meta( $post_id, '_gseo_canonical', esc_url_raw( $metas['_yoast_wpseo_canonical'] ) );
					}
					if ( ! empty( $metas['_yoast_wpseo_focuskw'] ) ) {
						update_post_meta( $post_id, '_gseo_focus_keywords', sanitize_text_field( $metas['_yoast_wpseo_focuskw'] ) );
					}
					if ( ! empty( $metas['_yoast_wpseo_meta-robots-noindex'] ) && '1' === (string) $metas['_yoast_wpseo_meta-robots-noindex'] ) {
						update_post_meta( $post_id, '_gseo_robots_noindex', true );
					}
					$imported_posts++;
				}

				// Import Redirects if Yoast table exists.
				$yoast_redirect_table = esc_sql( $wpdb->prefix . 'yoast_seo_redirects' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $yoast_redirect_table ) ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$redirects = $wpdb->get_results( "SELECT * FROM {$yoast_redirect_table}" );
					foreach ( $redirects as $red ) {
						$res = RedirectManager::add_redirect( $red->origin, $red->url, (int) $red->type, $red->format );
						if ( $res ) {
							$imported_redirects++;
						}
					}
				}
				break;

			case 'rank_math':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results(
					"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} 
					WHERE meta_key IN ('rank_math_title', 'rank_math_description', 'rank_math_canonical_url', 'rank_math_focus_keyword')"
				);

				$grouped = array();
				foreach ( $rows as $r ) {
					$grouped[ $r->post_id ][ $r->meta_key ] = $r->meta_value;
				}

				foreach ( $grouped as $post_id => $metas ) {
					if ( ! empty( $metas['rank_math_title'] ) ) {
						update_post_meta( $post_id, '_gseo_title', sanitize_text_field( $metas['rank_math_title'] ) );
					}
					if ( ! empty( $metas['rank_math_description'] ) ) {
						update_post_meta( $post_id, '_gseo_description', sanitize_textarea_field( $metas['rank_math_description'] ) );
					}
					if ( ! empty( $metas['rank_math_canonical_url'] ) ) {
						update_post_meta( $post_id, '_gseo_canonical', esc_url_raw( $metas['rank_math_canonical_url'] ) );
					}
					if ( ! empty( $metas['rank_math_focus_keyword'] ) ) {
						update_post_meta( $post_id, '_gseo_focus_keywords', sanitize_text_field( $metas['rank_math_focus_keyword'] ) );
					}
					$imported_posts++;
				}
				break;

			case 'aioseo':
				$aioseo_imported_ids = array();

				// 1. Import from AIOSEO v4+ custom posts table if present.
				$aioseo_posts_table = esc_sql( $wpdb->prefix . 'aioseo_posts' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $aioseo_posts_table ) ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$aioseo_rows = $wpdb->get_results( "SELECT post_id, title, description, canonical_url, keyphrases, robots_noindex, robots_nofollow FROM {$aioseo_posts_table}" );
					foreach ( $aioseo_rows as $ar ) {
						$pid = (int) $ar->post_id;
						if ( $pid <= 0 ) {
							continue;
						}
						if ( ! empty( $ar->title ) ) {
							update_post_meta( $pid, '_gseo_title', sanitize_text_field( $ar->title ) );
						}
						if ( ! empty( $ar->description ) ) {
							update_post_meta( $pid, '_gseo_description', sanitize_textarea_field( $ar->description ) );
						}
						if ( ! empty( $ar->canonical_url ) ) {
							update_post_meta( $pid, '_gseo_canonical', esc_url_raw( $ar->canonical_url ) );
						}
						if ( ! empty( $ar->keyphrases ) ) {
							$kp_data = json_decode( $ar->keyphrases, true );
							$kws     = array();
							if ( ! empty( $kp_data['focus']['keyphrase'] ) ) {
								$kws[] = sanitize_text_field( $kp_data['focus']['keyphrase'] );
							}
							if ( ! empty( $kp_data['additional'] ) && is_array( $kp_data['additional'] ) ) {
								foreach ( $kp_data['additional'] as $add_kw ) {
									if ( ! empty( $add_kw['keyphrase'] ) ) {
										$kws[] = sanitize_text_field( $add_kw['keyphrase'] );
									}
								}
							}
							if ( ! empty( $kws ) ) {
								update_post_meta( $pid, '_gseo_focus_keywords', implode( ', ', $kws ) );
							}
						}
						if ( ! empty( $ar->robots_noindex ) ) {
							update_post_meta( $pid, '_gseo_robots_noindex', 1 );
						}
						if ( ! empty( $ar->robots_nofollow ) ) {
							update_post_meta( $pid, '_gseo_robots_nofollow', 1 );
						}
						$aioseo_imported_ids[ $pid ] = true;
					}
				}

				// 2. Also import from AIOSEO postmeta keys (_aioseo_* and legacy _aioseop_*).
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results(
					"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta}
					WHERE meta_key IN ('_aioseo_title', '_aioseo_description', '_aioseo_canonical_url', '_aioseo_keywords', '_aioseop_title', '_aioseop_description', '_aioseop_keywords', '_aioseop_canonical_url')"
				);

				$grouped = array();
				foreach ( $rows as $r ) {
					$grouped[ $r->post_id ][ $r->meta_key ] = $r->meta_value;
				}

				foreach ( $grouped as $post_id => $metas ) {
					$title = ! empty( $metas['_aioseo_title'] ) ? $metas['_aioseo_title'] : ( ! empty( $metas['_aioseop_title'] ) ? $metas['_aioseop_title'] : '' );
					$desc  = ! empty( $metas['_aioseo_description'] ) ? $metas['_aioseo_description'] : ( ! empty( $metas['_aioseop_description'] ) ? $metas['_aioseop_description'] : '' );
					$canon = ! empty( $metas['_aioseo_canonical_url'] ) ? $metas['_aioseo_canonical_url'] : ( ! empty( $metas['_aioseop_canonical_url'] ) ? $metas['_aioseop_canonical_url'] : '' );
					$kw    = ! empty( $metas['_aioseo_keywords'] ) ? $metas['_aioseo_keywords'] : ( ! empty( $metas['_aioseop_keywords'] ) ? $metas['_aioseop_keywords'] : '' );

					if ( ! empty( $title ) ) {
						update_post_meta( $post_id, '_gseo_title', sanitize_text_field( $title ) );
					}
					if ( ! empty( $desc ) ) {
						update_post_meta( $post_id, '_gseo_description', sanitize_textarea_field( $desc ) );
					}
					if ( ! empty( $canon ) ) {
						update_post_meta( $post_id, '_gseo_canonical', esc_url_raw( $canon ) );
					}
					if ( ! empty( $kw ) ) {
						update_post_meta( $post_id, '_gseo_focus_keywords', sanitize_text_field( $kw ) );
					}
					$aioseo_imported_ids[ (int) $post_id ] = true;
				}
				$imported_posts = count( $aioseo_imported_ids );

				// 3. Import AIOSEO Redirects if table exists.
				$aioseo_redirect_table = esc_sql( $wpdb->prefix . 'aioseo_redirects' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $aioseo_redirect_table ) ) ) {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
					$redirects = $wpdb->get_results( "SELECT source_url, target_url, type FROM {$aioseo_redirect_table}" );
					foreach ( $redirects as $red ) {
						if ( ! empty( $red->source_url ) && ! empty( $red->target_url ) ) {
							$res = RedirectManager::add_redirect( $red->source_url, $red->target_url, (int) $red->type, 'exact' );
							if ( $res ) {
								$imported_redirects++;
							}
						}
					}
				}
				break;

			case 'seopress':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results(
					"SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta}
					WHERE meta_key IN ('_seopress_titles_title', '_seopress_titles_desc', '_seopress_robots_canonical', '_seopress_analysis_target_kw', '_seopress_robots_index', '_seopress_robots_follow')"
				);

				$grouped = array();
				foreach ( $rows as $r ) {
					$grouped[ $r->post_id ][ $r->meta_key ] = $r->meta_value;
				}

				foreach ( $grouped as $post_id => $metas ) {
					if ( ! empty( $metas['_seopress_titles_title'] ) ) {
						update_post_meta( $post_id, '_gseo_title', sanitize_text_field( $metas['_seopress_titles_title'] ) );
					}
					if ( ! empty( $metas['_seopress_titles_desc'] ) ) {
						update_post_meta( $post_id, '_gseo_description', sanitize_textarea_field( $metas['_seopress_titles_desc'] ) );
					}
					if ( ! empty( $metas['_seopress_robots_canonical'] ) ) {
						update_post_meta( $post_id, '_gseo_canonical', esc_url_raw( $metas['_seopress_robots_canonical'] ) );
					}
					if ( ! empty( $metas['_seopress_analysis_target_kw'] ) ) {
						update_post_meta( $post_id, '_gseo_focus_keywords', sanitize_text_field( $metas['_seopress_analysis_target_kw'] ) );
					}
					if ( ! empty( $metas['_seopress_robots_index'] ) && 'yes' === $metas['_seopress_robots_index'] ) {
						update_post_meta( $post_id, '_gseo_robots_noindex', 1 );
					}
					if ( ! empty( $metas['_seopress_robots_follow'] ) && 'yes' === $metas['_seopress_robots_follow'] ) {
						update_post_meta( $post_id, '_gseo_robots_nofollow', 1 );
					}
					$imported_posts++;
				}
				break;

			default:
				return array(
					'success'            => false,
					'source'             => $source,
					'imported_posts'     => 0,
					'imported_redirects' => 0,
				);
		}

		return array(
			'success'            => true,
			'source'             => $source,
			'imported_posts'     => $imported_posts,
			'imported_redirects' => $imported_redirects,
		);
	}
}
