<?php
/**
 * Master REST API Server for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\API
 */

namespace Gitysoft\SEO\API;

use Gitysoft\SEO\Core\Options;
use Gitysoft\SEO\Core\Permissions;
use Gitysoft\SEO\Core\Sanitizer;
use Gitysoft\SEO\Redirects\RedirectManager;
use Gitysoft\SEO\Audit\SiteAuditEngine;
use Gitysoft\SEO\Image\ImageSEO;
use Gitysoft\SEO\Content\InternalLinkIntelligence;
use Gitysoft\SEO\AI\AIService;
use Gitysoft\SEO\Automation\AutomationEngine;
use Gitysoft\SEO\Migration\MigrationEngine;
use Gitysoft\SEO\Performance\PerformanceMonitor;
use Gitysoft\SEO\SEO\OffPageSEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class RestServer
 */
class RestServer {

	/**
	 * REST API Namespace.
	 */
	const REST_NAMESPACE = 'gseo/v1';

	/**
	 * Register REST routes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Register all API endpoints.
	 *
	 * @return void
	 */
	public static function register_routes() {
		// 1. Dashboard Overview.
		register_rest_route(
			self::REST_NAMESPACE,
			'/overview',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_overview' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 2. Settings.
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
			)
		);

		// 3. Redirects.
		register_rest_route(
			self::REST_NAMESPACE,
			'/redirects',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_redirects' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'add_redirect' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/redirects/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_redirect' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 4. 404 Error Monitor.
		register_rest_route(
			self::REST_NAMESPACE,
			'/404-logs',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_404_logs' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/404-logs/(?P<id>\d+)',
			array(
				'methods'             => \WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_404_log' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 5. Image Missing ALT Scanner.
		register_rest_route(
			self::REST_NAMESPACE,
			'/images/missing-alt',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_missing_alt_images' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/images/update-alt',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'update_image_alt' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 6. Orphaned Content.
		register_rest_route(
			self::REST_NAMESPACE,
			'/orphaned-posts',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_orphaned_posts' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 7. Site Audit.
		register_rest_route(
			self::REST_NAMESPACE,
			'/audit/latest',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_latest_audit' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/audit/run',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'run_audit' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 8. AI Generator.
		register_rest_route(
			self::REST_NAMESPACE,
			'/ai/generate',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'generate_ai' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 9. IndexNow Submit.
		register_rest_route(
			self::REST_NAMESPACE,
			'/indexnow/submit',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'submit_indexnow' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 10. Migration.
		register_rest_route(
			self::REST_NAMESPACE,
			'/migration/sources',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_migration_sources' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/migration/import',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'run_migration' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 11. PageSpeed Insights.
		register_rest_route(
			self::REST_NAMESPACE,
			'/pagespeed',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_pagespeed' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		// 12. Off-Page SEO.
		register_rest_route(
			self::REST_NAMESPACE,
			'/offpage/metrics',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_offpage_metrics' ),
				'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/offpage/disavow',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_disavow' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_disavow' ),
					'permission_callback' => array( Permissions::class, 'rest_admin_permission' ),
				),
			)
		);
	}

	/**
	 * Get Overview Data.
	 */
	public static function get_overview() {
		global $wpdb;

		$audit       = SiteAuditEngine::get_latest_audit();
		$post_count  = wp_count_posts( 'post' );
		$page_count  = wp_count_posts( 'page' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$redirects   = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$wpdb->prefix}gseo_redirects" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$four_o_four = (int) $wpdb->get_var( "SELECT COUNT(id) FROM {$wpdb->prefix}gseo_404_logs" );

		return rest_ensure_response(
			array(
				'success' => true,
				'data'    => array(
					'scores'             => array(
						'overall'   => $audit['overall_score'],
						'technical' => $audit['technical_score'],
						'content'   => $audit['content_score'],
						'schema'    => $audit['schema_score'],
					),
					'stats'              => array(
						'published_posts' => ! empty( $post_count->publish ) ? (int) $post_count->publish : 0,
						'published_pages' => ! empty( $page_count->publish ) ? (int) $page_count->publish : 0,
						'active_redirects'=> $redirects,
						'logged_404'      => $four_o_four,
					),
					'recent_issues'      => array_slice( $audit['issues'], 0, 5 ),
					'audit_last_run'     => $audit['created_at'],
				),
			)
		);
	}

	/**
	 * Get all Settings.
	 */
	public static function get_settings() {
		$groups = array( 'general', 'titles_meta', 'sitemaps', 'schema', 'redirects', 'ai', 'aeo', 'local_seo', 'woocommerce', 'integrations' );
		$data   = array();

		foreach ( $groups as $g ) {
			$vals = Options::get( $g );
			// Mask AI API keys.
			if ( 'ai' === $g ) {
				$vals['openai_api_key_masked']   = Options::mask_key( $vals['openai_api_key'] );
				$vals['gemini_api_key_masked']   = Options::mask_key( $vals['gemini_api_key'] );
				$vals['claude_api_key_masked']   = Options::mask_key( $vals['claude_api_key'] );
				$vals['deepseek_api_key_masked'] = Options::mask_key( $vals['deepseek_api_key'] );
				$vals['mistral_api_key_masked']  = Options::mask_key( $vals['mistral_api_key'] );
			}
			$data[ $g ] = $vals;
		}

		return rest_ensure_response( array( 'success' => true, 'data' => $data ) );
	}

	/**
	 * Save a settings group.
	 */
	public static function save_settings( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$group  = isset( $params['group'] ) ? sanitize_key( $params['group'] ) : '';
		$values = isset( $params['values'] ) && is_array( $params['values'] ) ? $params['values'] : array();

		if ( empty( $group ) ) {
			return new \WP_Error( 'missing_group', __( 'Invalid or missing settings group.', 'gitysoft-seo-premium' ), array( 'status' => 400 ) );
		}

		$current = Options::get( $group );

		// Preserve API keys if not altered (e.g. if passed as empty or masked).
		if ( 'ai' === $group ) {
			foreach ( array( 'openai_api_key', 'gemini_api_key', 'claude_api_key', 'deepseek_api_key', 'mistral_api_key', 'custom_api_key' ) as $key ) {
				if ( empty( $values[ $key ] ) && ! empty( $current[ $key ] ) ) {
					$values[ $key ] = $current[ $key ];
				}
			}
		}

		$clean = Sanitizer::clean_array_recursive( $values );
		Options::set( $group, $clean );

		return rest_ensure_response( array( 'success' => true, 'message' => __( 'Settings updated successfully.', 'gitysoft-seo-premium' ) ) );
	}

	/**
	 * Get redirects list.
	 */
	public static function get_redirects( \WP_REST_Request $request ) {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'gseo_redirects' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 100" );

		return rest_ensure_response( array( 'success' => true, 'data' => $rows ) );
	}

	/**
	 * Add redirect.
	 */
	public static function add_redirect( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$source = isset( $params['source'] ) ? $params['source'] : '';
		$target = isset( $params['target'] ) ? $params['target'] : '';
		$code   = isset( $params['code'] ) ? (int) $params['code'] : 301;
		$type   = isset( $params['type'] ) ? $params['type'] : 'exact';

		if ( empty( $source ) || empty( $target ) ) {
			return new \WP_Error( 'missing_fields', __( 'Source and target URLs are required.', 'gitysoft-seo-premium' ), array( 'status' => 400 ) );
		}

		$id = RedirectManager::add_redirect( $source, $target, $code, $type );

		return rest_ensure_response( array( 'success' => (bool) $id, 'id' => $id ) );
	}

	/**
	 * Delete redirect.
	 */
	public static function delete_redirect( \WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->prefix . 'gseo_redirects', array( 'id' => $id ), array( '%d' ) );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * Get 404 logs.
	 */
	public static function get_404_logs() {
		global $wpdb;
		$table = esc_sql( $wpdb->prefix . 'gseo_404_logs' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		$rows  = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY hits DESC, last_occurred DESC LIMIT 100" );

		return rest_ensure_response( array( 'success' => true, 'data' => $rows ) );
	}

	/**
	 * Delete 404 log.
	 */
	public static function delete_404_log( \WP_REST_Request $request ) {
		$id = (int) $request->get_param( 'id' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $wpdb->prefix . 'gseo_404_logs', array( 'id' => $id ), array( '%d' ) );

		return rest_ensure_response( array( 'success' => true ) );
	}

	/**
	 * Get missing ALT images.
	 */
	public static function get_missing_alt_images() {
		$images = ImageSEO::scan_missing_alt( 100 );
		return rest_ensure_response( array( 'success' => true, 'data' => $images ) );
	}

	/**
	 * Update image ALT.
	 */
	public static function update_image_alt( \WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$image_id = isset( $params['id'] ) ? (int) $params['id'] : 0;
		$alt_text = isset( $params['alt'] ) ? $params['alt'] : '';

		if ( empty( $image_id ) ) {
			return new \WP_Error( 'missing_id', __( 'Image ID is required.', 'gitysoft-seo-premium' ), array( 'status' => 400 ) );
		}

		$success = ImageSEO::update_alt( $image_id, $alt_text );

		return rest_ensure_response( array( 'success' => $success ) );
	}

	/**
	 * Get orphaned posts.
	 */
	public static function get_orphaned_posts() {
		$posts = InternalLinkIntelligence::get_orphaned_posts( 100 );
		return rest_ensure_response( array( 'success' => true, 'data' => $posts ) );
	}

	/**
	 * Run audit.
	 */
	public static function run_audit() {
		$result = SiteAuditEngine::run_audit();
		return rest_ensure_response( array( 'success' => true, 'data' => $result ) );
	}

	/**
	 * Get latest audit.
	 */
	public static function get_latest_audit() {
		$result = SiteAuditEngine::get_latest_audit();
		return rest_ensure_response( array( 'success' => true, 'data' => $result ) );
	}

	/**
	 * Run AI generation.
	 */
	public static function generate_ai( \WP_REST_Request $request ) {
		$params   = $request->get_json_params();
		$type     = isset( $params['type'] ) ? sanitize_text_field( $params['type'] ) : 'title';
		$topic    = isset( $params['topic'] ) ? sanitize_text_field( $params['topic'] ) : '';
		$provider = isset( $params['provider'] ) ? sanitize_key( $params['provider'] ) : null;

		$system = 'You are an elite SEO strategist and copywriter for Gitysoft SEO Premium. Respond with concise, high-CTR, search-optimized copy.';
		$user   = '';

		switch ( $type ) {
			case 'title':
				$user = "Generate 5 click-worthy, search-intent optimized SEO page titles (under 60 characters) for: '{$topic}'. Format as a numbered list.";
				break;
			case 'meta_desc':
				$user = "Write 3 compelling meta descriptions (140-155 characters) for: '{$topic}'. Include a clear call to action.";
				break;
			case 'keywords':
				$user = "Provide 10 high-intent primary and LSI semantic keywords for: '{$topic}'. Group them by search intent (Informational, Commercial, Transactional).";
				break;
			case 'faq':
				$user = "Generate 4 frequently asked questions with direct, concise answers for schema markup regarding: '{$topic}'.";
				break;
			case 'content_brief':
				$user = "Create a structured SEO content outline with H2 and H3 headings for the topic: '{$topic}'.";
				break;
			default:
				$user = "Analyze and suggest SEO recommendations for: '{$topic}'.";
				break;
		}

		$result = AIService::generate( $system, $user, $provider, $type );

		return rest_ensure_response( $result );
	}

	/**
	 * Submit IndexNow.
	 */
	public static function submit_indexnow( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$urls   = isset( $params['urls'] ) && is_array( $params['urls'] ) ? $params['urls'] : array( home_url( '/' ) );

		$res = AutomationEngine::submit_to_indexnow( $urls );
		return rest_ensure_response( $res );
	}

	/**
	 * Get migration sources.
	 */
	public static function get_migration_sources() {
		$sources = MigrationEngine::detect_sources();
		return rest_ensure_response( array( 'success' => true, 'data' => $sources ) );
	}

	/**
	 * Run migration.
	 */
	public static function run_migration( \WP_REST_Request $request ) {
		$params = $request->get_json_params();
		$source = isset( $params['source'] ) ? sanitize_key( $params['source'] ) : '';

		if ( empty( $source ) ) {
			return new \WP_Error( 'missing_source', __( 'Source plugin key is required.', 'gitysoft-seo-premium' ), array( 'status' => 400 ) );
		}

		$res = MigrationEngine::run_import( $source );
		return rest_ensure_response( $res );
	}

	/**
	 * Get PageSpeed stats.
	 */
	public static function get_pagespeed( \WP_REST_Request $request ) {
		$url = $request->get_param( 'url' );
		$res = PerformanceMonitor::check_pagespeed( $url );
		return rest_ensure_response( $res );
	}

	/**
	 * Get Off-Page SEO Metrics.
	 */
	public static function get_offpage_metrics() {
		$metrics = OffPageSEO::get_metrics();
		return rest_ensure_response( array( 'success' => true, 'data' => $metrics ) );
	}

	/**
	 * Get Disavow Links content.
	 */
	public static function get_disavow() {
		$content = OffPageSEO::get_disavow();
		return rest_ensure_response( array( 'success' => true, 'data' => $content ) );
	}

	/**
	 * Save Disavow Links content.
	 */
	public static function save_disavow( \WP_REST_Request $request ) {
		$params  = $request->get_json_params();
		$content = isset( $params['content'] ) ? $params['content'] : '';
		$res     = OffPageSEO::save_disavow( $content );
		return rest_ensure_response( array( 'success' => $res, 'message' => __( 'Disavow list updated.', 'gitysoft-seo-premium' ) ) );
	}
}
