<?php
/**
 * Master Bootstrap Singleton for Gitysoft SEO.
 *
 * @package Gitysoft\SEO
 */

namespace Gitysoft\SEO;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Plugin
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get active singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor: Bootstraps all subsystems.
	 */
	private function __construct() {
		$this->init_subsystems();
	}

	/**
	 * Initialize all modules.
	 *
	 * @return void
	 */
	private function init_subsystems() {
		// Ensure database schema and default options are always present.
		if ( get_option( 'gseo_db_version' ) !== Database\MigrationManager::DB_VERSION ) {
			Database\MigrationManager::migrate();
			Core\Options::init_defaults();
		}

		// Initialize REST API routes.
		API\RestServer::init();

		// Frontend SEO rendering engines (Titles, Descriptions, Robots, Canonicals, OpenGraph).
		SEO\MetaEngine::init();
		SEO\OpenGraphEngine::init();

		// Schema JSON-LD Graph Engine.
		Schema\SchemaGraphBuilder::init();

		// XML & Index Sitemaps.
		Sitemap\SitemapEngine::init();

		// High-performance Redirect Interceptor & 404 Monitor.
		Redirects\RedirectManager::init();

		// AEO / GEO Engine (llms.txt and AI Crawler rules).
		AEO\AEOService::init();

		// Image SEO (Missing alt scanner & metadata).
		Image\ImageSEO::init();

		// Internal Link Intelligence.
		Content\InternalLinkIntelligence::init();

		// Off-Page SEO Engine (RSS protection, backlinks, disavow).
		SEO\OffPageSEO::init();

		// WooCommerce Integration.
		if ( class_exists( 'WooCommerce' ) ) {
			WooCommerce\WooCommerceSEO::init();
		}

		// Local SEO.
		LocalSEO\LocalSEOService::init();

		// Performance Monitoring (Core Web Vitals).
		Performance\PerformanceMonitor::init();

		// Automation and Cron Tasks.
		Automation\AutomationEngine::init();

		// Admin & Dashboard Manager.
		if ( is_admin() ) {
			Admin\AdminManager::init();
		}
	}
}
