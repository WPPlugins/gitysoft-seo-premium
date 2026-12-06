<?php
/**
 * Advanced Redirect Manager and 404 Monitor for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Redirects
 */

namespace Gitysoft\SEO\Redirects;

use Gitysoft\SEO\Core\Options;
use Gitysoft\SEO\Core\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class RedirectManager
 */
class RedirectManager {

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Template redirect hook for executing redirects & logging 404.
		add_action( 'template_redirect', array( __CLASS__, 'process_request' ), 1 );

		// Slug change watcher to create auto-redirects.
		add_action( 'post_updated', array( __CLASS__, 'watch_slug_changes' ), 10, 3 );
	}

	/**
	 * Check requested URL against redirect table, or log 404 if not found.
	 *
	 * @return void
	 */
	public static function process_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path        = untrailingslashit( wp_parse_url( $request_uri, PHP_URL_PATH ) );

		// 1. Check for matching redirect rule.
		$matched_rule = self::match_redirect( $path, $request_uri );
		if ( $matched_rule ) {
			self::execute_redirect( $matched_rule, $request_uri );
			return;
		}

		// 2. If 404, log the occurrence.
		if ( is_404() ) {
			self::log_404( $request_uri );
		}
	}

	/**
	 * Match URL against redirects database.
	 *
	 * @param string $path Clean path without query string.
	 * @param string $full_uri Full URI including query string.
	 * @return object|null
	 */
	public static function match_redirect( $path, $full_uri ) {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'gseo_redirects' );

		// Query active rules.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$rules = $wpdb->get_results(
			'SELECT * FROM ' . $wpdb->prefix . 'gseo_redirects WHERE is_active = 1 ORDER BY match_type DESC, id ASC' // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		);

		if ( empty( $rules ) ) {
			return null;
		}

		foreach ( $rules as $rule ) {
			$source = untrailingslashit( trim( $rule->source_url ) );

			if ( 'exact' === $rule->match_type ) {
				if ( strcasecmp( $source, $path ) === 0 || strcasecmp( $source, $full_uri ) === 0 ) {
					return $rule;
				}
			} elseif ( 'regex' === $rule->match_type ) {
				$pattern = '#' . str_replace( '#', '\#', $rule->source_url ) . '#i';
				if ( @preg_match( $pattern, $path ) || @preg_match( $pattern, $full_uri ) ) {
					return $rule;
				}
			} elseif ( 'wildcard' === $rule->match_type ) {
				$wildcard_pat = str_replace( '\*', '.*', preg_quote( $source, '#' ) );
				if ( @preg_match( '#^' . $wildcard_pat . '#i', $path ) ) {
					return $rule;
				}
			}
		}

		return null;
	}

	/**
	 * Execute redirect response.
	 *
	 * @param object $rule Matched rule record.
	 * @param string $request_uri Original URI.
	 * @return void
	 */
	public static function execute_redirect( $rule, $request_uri ) {
		global $wpdb;

		// Increment hits asynchronously.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'gseo_redirects',
			array(
				'hits'          => $rule->hits + 1,
				'last_accessed' => current_time( 'mysql' ),
			),
			array( 'id' => $rule->id ),
			array( '%d', '%s' ),
			array( '%d' )
		);

		$status = Sanitizer::validate_redirect_code( $rule->redirect_type );

		// If 410 Gone or 451 Unavailable For Legal Reasons.
		if ( 410 === $status || 451 === $status ) {
			status_header( $status );
			nocache_headers();
			exit;
		}

		$target = $rule->target_url;

		// Regex replacement if regex rule.
		if ( 'regex' === $rule->match_type ) {
			$pattern = '#' . str_replace( '#', '\#', $rule->source_url ) . '#i';
			$target  = preg_replace( $pattern, $rule->target_url, $request_uri );
		}

		// Preserve query params if option is enabled.
		$opts = Options::get( 'redirects' );
		if ( ! empty( $opts['preserve_query_params'] ) ) {
			$parsed_query = wp_parse_url( $request_uri, PHP_URL_QUERY );
			if ( ! empty( $parsed_query ) && false === strpos( $target, '?' ) ) {
				$target .= '?' . $parsed_query;
			}
		}

		// Prevent redirect loop to same target.
		if ( untrailingslashit( $target ) === untrailingslashit( $request_uri ) ) {
			return;
		}

		wp_safe_redirect( $target, $status );
		exit;
	}

	/**
	 * Log a 404 error occurrence.
	 *
	 * @param string $request_uri Requested path.
	 * @return void
	 */
	public static function log_404( $request_uri ) {
		$opts = Options::get( 'redirects' );
		if ( empty( $opts['monitor_404'] ) ) {
			return;
		}

		global $wpdb;
		$table      = esc_sql( $wpdb->prefix . 'gseo_404_logs' );
		$clean_url  = sanitize_text_field( $request_uri );
		$referrer   = isset( $_SERVER['HTTP_REFERER'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';

		// Check if URL already logged.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row(
			$wpdb->prepare( 'SELECT id, hits FROM ' . $wpdb->prefix . 'gseo_404_logs WHERE url = %s LIMIT 1', $clean_url ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array(
					'hits'          => $existing->hits + 1,
					'last_occurred' => current_time( 'mysql' ),
					'referrer'      => $referrer,
				),
				array( 'id' => $existing->id ),
				array( '%d', '%s', '%s' ),
				array( '%d' )
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$table,
				array(
					'url'           => $clean_url,
					'hits'          => 1,
					'referrer'      => $referrer,
					'user_agent'    => $user_agent,
					'created_at'    => current_time( 'mysql' ),
					'last_occurred' => current_time( 'mysql' ),
				),
				array( '%s', '%d', '%s', '%s', '%s', '%s' )
			);
		}
	}

	/**
	 * Watch for slug changes on published posts and create automatic 301 redirects.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post_after Updated post.
	 * @param \WP_Post $post_before Pre-update post.
	 * @return void
	 */
	public static function watch_slug_changes( $post_id, $post_after, $post_before ) {
		$opts = Options::get( 'redirects' );
		if ( empty( $opts['auto_redirect_slug_change'] ) ) {
			return;
		}

		if ( 'publish' !== $post_before->post_status || 'publish' !== $post_after->post_status ) {
			return;
		}

		if ( $post_before->post_name !== $post_after->post_name ) {
			$old_link = get_permalink( $post_before );
			$new_link = get_permalink( $post_after );

			if ( ! empty( $old_link ) && ! empty( $new_link ) && $old_link !== $new_link ) {
				$old_path = wp_parse_url( $old_link, PHP_URL_PATH );
				$new_path = wp_parse_url( $new_link, PHP_URL_PATH );

				self::add_redirect( $old_path, $new_path, 301, 'exact' );
			}
		}
	}

	/**
	 * Add or update redirect rule.
	 *
	 * @param string $source Source URL.
	 * @param string $target Target URL.
	 * @param int    $code HTTP status code.
	 * @param string $match_type Match type (exact, regex, wildcard).
	 * @return int|false
	 */
	public static function add_redirect( $source, $target, $code = 301, $match_type = 'exact' ) {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'gseo_redirects' );

		$source = Sanitizer::clean_text( $source );
		$target = Sanitizer::clean_text( $target );
		$code   = Sanitizer::validate_redirect_code( $code );

		// Check if redirect already exists for this source.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM ' . $wpdb->prefix . 'gseo_redirects WHERE source_url = %s', $source ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array(
					'target_url'    => $target,
					'redirect_type' => $code,
					'match_type'    => $match_type,
					'is_active'     => 1,
				),
				array( 'id' => $existing ),
				array( '%s', '%d', '%s', '%d' ),
				array( '%d' )
			);
			return (int) $existing;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			$table,
			array(
				'source_url'    => $source,
				'target_url'    => $target,
				'redirect_type' => $code,
				'match_type'    => $match_type,
				'hits'          => 0,
				'is_active'     => 1,
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%s', '%d', '%d', '%s' )
		);

		return $inserted ? $wpdb->insert_id : false;
	}
}
