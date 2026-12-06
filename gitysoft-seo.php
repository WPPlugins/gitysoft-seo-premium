<?php
/**
 * Plugin Name:       Gitysoft SEO Premium
 * Plugin URI:        https://gitysoft.com/
 * Description:       Lightweight WordPress SEO platform featuring real-time on-page guidance, visual JSON-LD schema builder, high-speed redirect manager, XML sitemaps, and AI-assisted optimization.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            gitysoft
 * Author URI:        https://gitysoft.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gitysoft-seo-premium
 * Domain Path:       /languages
 *
 * @package Gitysoft\SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'GSEO_VERSION', '1.0.0' );
define( 'GSEO_FILE', __FILE__ );
define( 'GSEO_PATH', plugin_dir_path( __FILE__ ) );
define( 'GSEO_URL', plugin_dir_url( __FILE__ ) );
define( 'GSEO_BASENAME', plugin_basename( __FILE__ ) );
define( 'GSEO_PREFIX', 'gseo_' );

// Minimum PHP requirement check.
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			?>
			<div class="notice notice-error">
				<p><?php esc_html_e( 'Gitysoft SEO Premium requires PHP version 7.4 or higher to function properly.', 'gitysoft-seo-premium' ); ?></p>
			</div>
			<?php
		}
	);
	return;
}

// Autoloader.
require_once GSEO_PATH . 'includes/Core/Autoloader.php';
\Gitysoft\SEO\Core\Autoloader::register();

/**
 * Plugin activation handler.
 */
function gseo_activate() {
	\Gitysoft\SEO\Database\MigrationManager::migrate();
	\Gitysoft\SEO\Core\Options::init_defaults();
	\Gitysoft\SEO\Automation\AutomationEngine::schedule_jobs();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gseo_activate' );

/**
 * Plugin deactivation handler.
 */
function gseo_deactivate() {
	\Gitysoft\SEO\Automation\AutomationEngine::clear_jobs();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'gseo_deactivate' );

/**
 * Initialize Gitysoft SEO Plugin.
 *
 * @return \Gitysoft\SEO\Plugin
 */
function gseo() {
	return \Gitysoft\SEO\Plugin::instance();
}

// Bootstrap plugin when plugins are loaded.
add_action( 'plugins_loaded', 'gseo', 10 );

/**
 * Add Plugin Row Meta.
 */
add_filter(
	'plugin_row_meta',
	function ( $plugin_meta, $plugin_file ) {
		if ( false !== strpos( $plugin_file, 'gitysoft-seo.php' ) ) {
			$plugin_meta[] = '<span style="background: linear-gradient(135deg, #7039f9, #8B5CF6); color: #fff; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 800; display: inline-block;">★ PREMIUM</span>';
			$plugin_meta[] = '<a href="https://gitysoft.com" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Documentation', 'gitysoft-seo-premium' ) . '</a>';
		}
		return $plugin_meta;
	},
	10,
	2
);

/**
 * Add Settings and Documentation Action Links.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=gitysoft-seo-premium' ) ) . '" style="color: #7039f9; font-weight: 700;">' . esc_html__( 'SEO Dashboard', 'gitysoft-seo-premium' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * Enqueue plugin list styling in plugins.php table.
 */
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'plugins.php' === $hook ) {
			wp_enqueue_style(
				'gseo-plugins-page',
				GSEO_URL . 'admin/assets/plugins-page.css',
				array(),
				GSEO_VERSION
			);
		}
	}
);
