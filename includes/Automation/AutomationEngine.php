<?php
/**
 * Scheduled Tasks and IndexNow Automation Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Automation
 */

namespace Gitysoft\SEO\Automation;

use Gitysoft\SEO\Core\Options;
use Gitysoft\SEO\Audit\SiteAuditEngine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AutomationEngine
 */
class AutomationEngine {

	/**
	 * Initialize automation hooks and cron handlers.
	 *
	 * @return void
	 */
	public static function init() {
		// Hook to ping IndexNow on post publish.
		add_action( 'publish_post', array( __CLASS__, 'notify_indexnow_on_publish' ), 10, 2 );
		add_action( 'publish_page', array( __CLASS__, 'notify_indexnow_on_publish' ), 10, 2 );

		// Scheduled cron actions.
		add_action( 'gseo_weekly_audit_cron', array( __CLASS__, 'execute_weekly_audit' ) );
		add_action( 'gseo_daily_maintenance_cron', array( __CLASS__, 'execute_daily_maintenance' ) );
	}

	/**
	 * Schedule periodic cron events.
	 *
	 * @return void
	 */
	public static function schedule_jobs() {
		if ( ! wp_next_scheduled( 'gseo_weekly_audit_cron' ) ) {
			wp_schedule_event( time(), 'weekly', 'gseo_weekly_audit_cron' );
		}
		if ( ! wp_next_scheduled( 'gseo_daily_maintenance_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'gseo_daily_maintenance_cron' );
		}
	}

	/**
	 * Clear scheduled cron events on deactivation.
	 *
	 * @return void
	 */
	public static function clear_jobs() {
		wp_clear_scheduled_hook( 'gseo_weekly_audit_cron' );
		wp_clear_scheduled_hook( 'gseo_daily_maintenance_cron' );
	}

	/**
	 * Trigger IndexNow submission when a post is published or updated.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public static function notify_indexnow_on_publish( $post_id, $post ) {
		$integrations = Options::get( 'integrations' );
		if ( empty( $integrations['indexnow_auto_submit'] ) || empty( $integrations['indexnow_key'] ) ) {
			return;
		}

		// Don't ping for revisions.
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status ) {
			return;
		}

		$url = get_permalink( $post_id );
		self::submit_to_indexnow( array( $url ) );
	}

	/**
	 * Submit URLs to IndexNow API (Bing / Yandex).
	 *
	 * @param array $urls List of URLs to submit.
	 * @return array
	 */
	public static function submit_to_indexnow( array $urls ) {
		$integrations = Options::get( 'integrations' );
		$api_key      = ! empty( $integrations['indexnow_key'] ) ? $integrations['indexnow_key'] : '';

		if ( empty( $api_key ) || empty( $urls ) ) {
			return array( 'success' => false, 'error' => __( 'Missing IndexNow Key or URLs.', 'gitysoft-seo-premium' ) );
		}

		$host = wp_parse_url( home_url(), PHP_URL_HOST );

		$body = array(
			'host'        => $host,
			'key'         => $api_key,
			'keyLocation' => home_url( "/{$api_key}.txt" ),
			'urlList'     => array_values( array_unique( $urls ) ),
		);

		$endpoint = 'https://api.indexnow.org/indexnow';

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
				'body'    => wp_json_encode( $body ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$code = wp_remote_retrieve_response_code( $response );

		return array(
			'success' => ( 200 === $code || 202 === $code ),
			'code'    => $code,
			'urls'    => count( $urls ),
		);
	}

	/**
	 * Execute scheduled weekly SEO audit.
	 *
	 * @return void
	 */
	public static function execute_weekly_audit() {
		SiteAuditEngine::run_audit();
	}

	/**
	 * Execute scheduled daily maintenance (clean 404 logs exceeding 5000).
	 *
	 * @return void
	 */
	public static function execute_daily_maintenance() {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'gseo_404_logs' );

		// Keep only latest 5000 404 logs.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$count = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$table}" );
		if ( $count > 5000 ) {
			$excess = (int) ( $count - 5000 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} ORDER BY last_occurred ASC LIMIT %d", $excess ) );
		}
	}
}
