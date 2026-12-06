<?php
/**
 * Admin Panel Manager and Asset Enqueuer for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Admin
 */

namespace Gitysoft\SEO\Admin;

use Gitysoft\SEO\Core\Permissions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class AdminManager
 */
class AdminManager {

	/**
	 * Hook admin actions.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_block_editor_assets' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'register_post_metaboxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_post_metabox' ) );
	}

	/**
	 * Register Admin Menus.
	 *
	 * @return void
	 */
	public static function register_admin_menu() {
		if ( ! Permissions::can_manage() ) {
			return;
		}

		add_menu_page(
			__( 'Gitysoft SEO Premium', 'gitysoft-seo-premium' ),
			'Gitysoft SEO <span style="background: linear-gradient(135deg, #7039f9, #F59E0B); color:#fff; padding: 2px 6px; border-radius: 999px; font-size: 9px; font-weight: 800; letter-spacing: 0.5px;">★ PRO</span>',
			'manage_options',
			'gitysoft-seo-premium',
			array( __CLASS__, 'render_app' ),
			'dashicons-chart-area',
			80
		);

		$submenus = array(
			'overview'     => __( 'Overview', 'gitysoft-seo-premium' ),
			'analysis'     => __( 'SEO Analysis', 'gitysoft-seo-premium' ),
			'ai-seo'       => __( 'AI SEO Studio', 'gitysoft-seo-premium' ),
			'keywords'     => __( 'Keywords', 'gitysoft-seo-premium' ),
			'content'      => __( 'Content Optimization', 'gitysoft-seo-premium' ),
			'offpage'      => __( 'Off-Page SEO', 'gitysoft-seo-premium' ),
			'schema'       => __( 'Schema Graph', 'gitysoft-seo-premium' ),
			'sitemaps'     => __( 'XML Sitemaps', 'gitysoft-seo-premium' ),
			'links'        => __( 'Internal Links', 'gitysoft-seo-premium' ),
			'redirects'    => __( 'Redirects', 'gitysoft-seo-premium' ),
			'404-monitor'  => __( '404 Monitor', 'gitysoft-seo-premium' ),
			'images'       => __( 'Image SEO', 'gitysoft-seo-premium' ),
			'local'        => __( 'Local SEO', 'gitysoft-seo-premium' ),
			'woocommerce'  => __( 'WooCommerce', 'gitysoft-seo-premium' ),
			'aeo'          => __( 'AI Search (AEO)', 'gitysoft-seo-premium' ),
			'analytics'    => __( 'Analytics', 'gitysoft-seo-premium' ),
			'audit'        => __( 'Site Audit', 'gitysoft-seo-premium' ),
			'automation'   => __( 'Automation', 'gitysoft-seo-premium' ),
			'integrations' => __( 'Integrations', 'gitysoft-seo-premium' ),
			'migration'    => __( 'Migration Center', 'gitysoft-seo-premium' ),
			'settings'     => __( 'Settings', 'gitysoft-seo-premium' ),
		);

		foreach ( $submenus as $tab => $title ) {
			$slug = ( 'overview' === $tab ) ? 'gitysoft-seo-premium' : 'gitysoft-seo-' . $tab;
			add_submenu_page(
				'gitysoft-seo-premium',
				$title . ' - Gitysoft SEO',
				$title,
				'manage_options',
				$slug,
				array( __CLASS__, 'render_app' )
			);
		}
	}

	/**
	 * Enqueue Gutenberg Block Editor Assets.
	 *
	 * @return void
	 */
	public static function enqueue_block_editor_assets() {
		$gutenberg_js = GSEO_PATH . 'admin/assets/gutenberg.js';
		if ( file_exists( $gutenberg_js ) ) {
			wp_enqueue_script(
				'gseo-gutenberg-panel',
				GSEO_URL . 'admin/assets/gutenberg.js',
				array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data' ),
				GSEO_VERSION,
				true
			);
		}
	}

	/**
	 * Enqueue React App assets for dashboard.
	 *
	 * @param string $hook Admin page hook.
	 * @return void
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_style(
				'gseo-metabox-css',
				GSEO_URL . 'admin/assets/metabox.css',
				array(),
				GSEO_VERSION
			);
			wp_enqueue_script(
				'gseo-metabox-js',
				GSEO_URL . 'admin/assets/metabox.js',
				array(),
				GSEO_VERSION,
				true
			);
			global $post;
			$default_title = ( $post instanceof \WP_Post )
				? get_the_title( $post ) . ' - ' . get_bloginfo( 'name' )
				: get_bloginfo( 'name' );
			wp_localize_script(
				'gseo-metabox-js',
				'gseoMetaboxData',
				array(
					'defaultTitle' => $default_title,
				)
			);
			return;
		}

		if ( false === strpos( $hook, 'gitysoft-seo' ) ) {
			return;
		}

		$asset_file = GSEO_PATH . 'admin/build/assets/main.js';
		$css_file   = GSEO_PATH . 'admin/build/assets/main.css';

		wp_register_style( 'gseo-admin-inline', false, array(), GSEO_VERSION );
		wp_enqueue_style( 'gseo-admin-inline' );
		wp_add_inline_style(
			'gseo-admin-inline',
			'@keyframes gseo-spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } } #wpcontent { padding-left: 0 !important; }'
		);

		if ( file_exists( $asset_file ) ) {
			wp_enqueue_script(
				'gseo-admin-app',
				GSEO_URL . 'admin/build/assets/main.js',
				array( 'wp-element' ),
				GSEO_VERSION,
				true
			);

			if ( file_exists( $css_file ) ) {
				wp_enqueue_style(
					'gseo-admin-styles',
					GSEO_URL . 'admin/build/assets/main.css',
					array(),
					GSEO_VERSION
				);
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'gitysoft-seo-premium';
			$current_tab = str_replace( 'gitysoft-seo-', '', $page );
			if ( 'gitysoft-seo-premium' === $current_tab ) {
				$current_tab = 'overview';
			}

			wp_localize_script(
				'gseo-admin-app',
				'gseoData',
				array(
					'apiUrl'         => rest_url( 'gseo/v1' ),
					'nonce'          => wp_create_nonce( 'wp_rest' ),
					'adminUrl'       => admin_url(),
					'siteUrl'        => home_url(),
					'brandColor'     => '#7039f9',
					'secondaryColor' => '#8B5CF6',
					'pluginVersion'  => GSEO_VERSION,
					'currentTab'     => $current_tab,
				)
			);
		}
	}

	/**
	 * Render App Root.
	 *
	 * @return void
	 */
	public static function render_app() {
		?>
		<div class="wrap" style="margin: 0; padding: 0;">
			<div id="gseo-admin-root">
				<div style="padding: 3rem; text-align: center; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
					<div style="display: inline-block; width: 44px; height: 44px; border: 4px solid #E8E4F2; border-top-color: #7039f9; border-radius: 50%; animation: gseo-spin 1s linear infinite;"></div>
					<h3 style="margin-top: 1rem; color: #171329;"><?php esc_html_e( 'Loading Gitysoft SEO Premium...', 'gitysoft-seo-premium' ); ?></h3>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Register Post / Page SEO Metaboxes for all public post types.
	 *
	 * @return void
	 */
	public static function register_post_metaboxes() {
		$screens = get_post_types( array( 'public' => true ) );
		if ( empty( $screens ) ) {
			$screens = array( 'post', 'page', 'product' );
		}

		foreach ( $screens as $screen ) {
			add_meta_box(
				'gseo_post_seo_metabox',
				__( 'Gitysoft SEO Premium - Optimization & Snippet Preview', 'gitysoft-seo-premium' ),
				array( __CLASS__, 'render_metabox' ),
				$screen,
				'normal',
				'high'
			);

			add_meta_box(
				'gseo_post_seo_side_metabox',
				__( 'Gitysoft SEO Score', 'gitysoft-seo-premium' ),
				array( __CLASS__, 'render_side_metabox' ),
				$screen,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render Side Metabox HTML with Score and Traffic Lights.
	 *
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public static function render_side_metabox( $post ) {
		$title = get_post_meta( $post->ID, '_gseo_title', true );
		$desc  = get_post_meta( $post->ID, '_gseo_description', true );
		$kw    = get_post_meta( $post->ID, '_gseo_focus_keywords', true );

		$score = 40;
		if ( ! empty( $title ) && strlen( $title ) >= 35 && strlen( $title ) <= 65 ) {
			$score += 25;
		}
		if ( ! empty( $desc ) && strlen( $desc ) >= 120 && strlen( $desc ) <= 165 ) {
			$score += 25;
		}
		if ( ! empty( $kw ) ) {
			$score += 10;
		}
		$badge_color = ( $score >= 80 ) ? '#16A34A' : ( ( $score >= 60 ) ? '#F59E0B' : '#DC2626' );
		$status_text = ( $score >= 80 ) ? __( 'SEO: Good', 'gitysoft-seo-premium' ) : ( ( $score >= 60 ) ? __( 'SEO: OK', 'gitysoft-seo-premium' ) : __( 'SEO: Needs Improvement', 'gitysoft-seo-premium' ) );
		?>
		<div style="text-align: center; padding: 12px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<div style="display: inline-flex; align-items: center; justify-content: center; width: 68px; height: 68px; border-radius: 50%; border: 4px solid <?php echo esc_attr( $badge_color ); ?>; font-size: 20px; font-weight: 800; color: #171329; background: #FAFAFD;">
				<?php echo esc_html( $score ); ?>%
			</div>
			<div style="font-size: 13px; font-weight: 700; margin-top: 8px; color: <?php echo esc_attr( $badge_color ); ?>;">
				<?php echo esc_html( $status_text ); ?>
			</div>
			<div style="text-align: left; font-size: 12px; margin-top: 14px; background: #F8F7FC; border-radius: 6px; padding: 10px; border: 1px solid #E8E4F2;">
				<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
					<span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php echo ( ! empty( $kw ) ) ? '#16A34A' : '#DC2626'; ?>;"></span>
					<span><?php esc_html_e( 'Focus Keyphrase added', 'gitysoft-seo-premium' ); ?></span>
				</div>
				<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
					<span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php echo ( strlen( $title ) >= 35 && strlen( $title ) <= 65 ) ? '#16A34A' : '#F59E0B'; ?>;"></span>
					<span><?php esc_html_e( 'SEO Title optimal length', 'gitysoft-seo-premium' ); ?></span>
				</div>
				<div style="display: flex; align-items: center; gap: 8px;">
					<span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php echo ( strlen( $desc ) >= 120 && strlen( $desc ) <= 165 ) ? '#16A34A' : '#F59E0B'; ?>;"></span>
					<span><?php esc_html_e( 'Meta Description optimal length', 'gitysoft-seo-premium' ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Full Post/Page Metabox HTML with Tabs, Multiple Keywords, Google Preview & Character Bars.
	 *
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public static function render_metabox( $post ) {
		wp_nonce_field( 'gseo_save_metabox', 'gseo_metabox_nonce' );

		$title     = get_post_meta( $post->ID, '_gseo_title', true );
		$desc      = get_post_meta( $post->ID, '_gseo_description', true );
		$keywords  = get_post_meta( $post->ID, '_gseo_focus_keywords', true );
		$canonical = get_post_meta( $post->ID, '_gseo_canonical', true );
		$noindex   = get_post_meta( $post->ID, '_gseo_robots_noindex', true );
		$nofollow  = get_post_meta( $post->ID, '_gseo_robots_nofollow', true );
		$schema    = get_post_meta( $post->ID, '_gseo_schema_type', true );

		$social_title = get_post_meta( $post->ID, '_gseo_social_title', true );
		$social_desc  = get_post_meta( $post->ID, '_gseo_social_desc', true );
		$social_image = get_post_meta( $post->ID, '_gseo_social_image', true );

		$site_url = home_url();
		$permalink = get_permalink( $post->ID );
		$parsed_url = wp_parse_url( $permalink );
		$clean_path = isset( $parsed_url['path'] ) ? $parsed_url['path'] : '/';

		// Parse keywords into primary and secondary list
		$kw_list = array_filter( array_map( 'trim', explode( ',', (string) $keywords ) ) );
		$primary_kw = ! empty( $kw_list ) ? $kw_list[0] : '';
		$related_kws = array_slice( $kw_list, 1 );
		?>
		<div class="gseo-metabox-root" style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; color: #171329;">
			
			<!-- Nav Tabs -->
			<div class="gseo-tab-nav" style="display: flex; gap: 4px; border-bottom: 2px solid #E8E4F2; margin-bottom: 20px;">
				<button type="button" class="gseo-tab-btn active" data-tab="tab-seo" onclick="gseoSwitchTab('tab-seo', this)">
					<span class="gseo-traffic-dot" id="gseo-header-dot" style="background: #16A34A;"></span>
					<?php esc_html_e( 'SEO', 'gitysoft-seo-premium' ); ?>
				</button>
				<button type="button" class="gseo-tab-btn" data-tab="tab-social" onclick="gseoSwitchTab('tab-social', this)">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px; vertical-align: middle;"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
					<?php esc_html_e( 'Social Preview', 'gitysoft-seo-premium' ); ?>
				</button>
				<button type="button" class="gseo-tab-btn" data-tab="tab-schema" onclick="gseoSwitchTab('tab-schema', this)">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px; vertical-align: middle;"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>
					<?php esc_html_e( 'Schema', 'gitysoft-seo-premium' ); ?>
				</button>
				<button type="button" class="gseo-tab-btn" data-tab="tab-advanced" onclick="gseoSwitchTab('tab-advanced', this)">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px; vertical-align: middle;"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
					<?php esc_html_e( 'Advanced', 'gitysoft-seo-premium' ); ?>
				</button>
			</div>

			<!-- TAB 1: SEO -->
			<div id="tab-seo" class="gseo-tab-content active">
				
				<!-- Multiple Keywords Section (Yoast SEO Premium Style) -->
				<div style="background: #FFFFFF; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
						<label for="gseo_primary_kw" style="font-weight: 700; font-size: 14px; color: #171329;">
							<?php esc_html_e( 'Focus Keyphrase', 'gitysoft-seo-premium' ); ?>
						</label>
						<span style="font-size: 11px; font-weight: 700; background: #EDE9FE; color: #7039f9; padding: 2px 8px; border-radius: 4px; text-transform: uppercase;">
							<?php esc_html_e( 'Premium Feature: Multiple Keyphrases', 'gitysoft-seo-premium' ); ?>
						</span>
					</div>

					<input type="text" id="gseo_primary_kw" value="<?php echo esc_attr( $primary_kw ); ?>" class="large-text" placeholder="e.g. best wordpress seo plugin" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 12px; font-size: 14px;" oninput="gseoUpdateKeywords()" />
					<p class="description" style="color: #6B7280; margin-top: 4px;">
						<?php esc_html_e( 'The main search query you want this page to rank for on Google.', 'gitysoft-seo-premium' ); ?>
					</p>

					<!-- Additional Related Keyphrases -->
					<div style="margin-top: 14px; border-top: 1px dashed #E8E4F2; padding-top: 12px;">
						<label style="font-weight: 600; font-size: 13px; color: #4B5563; display: block; margin-bottom: 6px;">
							<?php esc_html_e( 'Additional Related Keyphrases / Synonyms', 'gitysoft-seo-premium' ); ?>
						</label>
						
						<div id="gseo-kw-chips" style="display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px;">
							<?php foreach ( $related_kws as $r_kw ) : ?>
								<span class="gseo-kw-chip">
									<span><?php echo esc_html( $r_kw ); ?></span>
									<button type="button" onclick="gseoRemoveKeywordChip(this)">&times;</button>
								</span>
							<?php endforeach; ?>
						</div>

						<div style="display: flex; gap: 8px;">
							<input type="text" id="gseo_new_related_kw" placeholder="Add related keyword (e.g. seo optimization tool)..." class="regular-text" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 6px 10px;" onkeydown="if(event.key === 'Enter'){ event.preventDefault(); gseoAddRelatedKeyword(); }" />
							<button type="button" class="button button-secondary" onclick="gseoAddRelatedKeyword()" style="border-radius: 6px; border-color: #7039f9; color: #7039f9; font-weight: 600;">
								+ <?php esc_html_e( 'Add Related Keyphrase', 'gitysoft-seo-premium' ); ?>
							</button>
						</div>
					</div>

					<input type="hidden" name="_gseo_focus_keywords" id="gseo_focus_keywords" value="<?php echo esc_attr( $keywords ); ?>" />
				</div>

				<!-- Google SERP Snippet Preview (Desktop & Mobile Switcher) -->
				<div style="background: #FFFFFF; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
						<div style="font-weight: 700; font-size: 14px; color: #171329;">
							<?php esc_html_e( 'Google Search Preview', 'gitysoft-seo-premium' ); ?>
						</div>
						<div class="gseo-preview-toggle" style="display: flex; border: 1px solid #E8E4F2; border-radius: 6px; overflow: hidden;">
							<button type="button" id="btn-preview-mobile" class="gseo-toggle-btn active" onclick="gseoSetPreviewMode('mobile')">
								📱 <?php esc_html_e( 'Mobile Result', 'gitysoft-seo-premium' ); ?>
							</button>
							<button type="button" id="btn-preview-desktop" class="gseo-toggle-btn" onclick="gseoSetPreviewMode('desktop')">
								🖥️ <?php esc_html_e( 'Desktop Result', 'gitysoft-seo-premium' ); ?>
							</button>
						</div>
					</div>

					<!-- Mobile Container Card -->
					<div id="gseo-preview-box" class="gseo-preview-mobile" style="background: #fff; border: 1px solid #DADCE0; border-radius: 12px; padding: 14px 16px; max-width: 600px; box-shadow: 0 1px 6px rgba(32,33,36,0.18);">
						<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">
							<div style="width: 24px; height: 24px; border-radius: 50%; background: #F1F3F4; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; color: #7039f9;">G</div>
							<div>
								<div style="font-size: 12px; color: #202124; font-weight: 500; line-height: 1.2;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></div>
								<div style="font-size: 11px; color: #4D5156; line-height: 1.2;"><?php echo esc_html( $site_url . $clean_path ); ?></div>
							</div>
						</div>
						<h3 id="gseo-live-title" style="color: #1a0dab; font-size: 18px; margin: 6px 0 4px 0; font-weight: 400; line-height: 1.35; cursor: pointer; text-decoration: none;">
							<?php echo esc_html( ! empty( $title ) ? $title : get_the_title( $post ) . ' - ' . get_bloginfo( 'name' ) ); ?>
						</h3>
						<p id="gseo-live-desc" style="color: #4D5156; font-size: 13px; margin: 0; line-height: 1.45;">
							<?php echo esc_html( ! empty( $desc ) ? $desc : wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 ) ); ?>
						</p>
					</div>
				</div>

				<!-- SEO Title Input with Dynamic Color Bar & Character Limit -->
				<div style="margin-bottom: 22px;">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
						<label for="gseo_title_input" style="font-weight: 700; font-size: 14px; color: #171329;">
							<?php esc_html_e( 'SEO Title', 'gitysoft-seo-premium' ); ?>
						</label>
						<span id="gseo-title-status-text" style="font-size: 12px; font-weight: 600; color: #6B7280;">
							<span id="gseo-title-count"><?php echo esc_html( strlen( $title ) ); ?></span> / 60 characters
						</span>
					</div>

					<input type="text" name="_gseo_title" id="gseo_title_input" value="<?php echo esc_attr( $title ); ?>" class="large-text" placeholder="%%title%% %%sep%% %%sitename%%" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 12px; font-size: 14px;" oninput="gseoUpdateTitle(this.value)" />

					<!-- Progress bar (Red / Orange / Green indicator) -->
					<div style="width: 100%; height: 6px; background: #E8E4F2; border-radius: 3px; margin-top: 6px; overflow: hidden;">
						<div id="gseo-title-progress" style="height: 100%; width: 0%; transition: width 0.2s ease, background 0.2s ease; border-radius: 3px;"></div>
					</div>

					<div style="display: flex; justify-content: space-between; font-size: 12px; margin-top: 4px;">
						<span style="color: #6B7280;"><?php /* translators: Template variable keywords. */
						esc_html_e( 'Supported Variables: %%title%%, %%sitename%%, %%sep%%, %%currentyear%%', 'gitysoft-seo-premium' ); ?></span>
						<span id="gseo-title-recommendation" style="font-weight: 600;"></span>
					</div>
				</div>

				<!-- Meta Description Input with Dynamic Color Bar & Character Limit -->
				<div style="margin-bottom: 24px;">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
						<label for="gseo_desc_input" style="font-weight: 700; font-size: 14px; color: #171329;">
							<?php esc_html_e( 'Meta Description', 'gitysoft-seo-premium' ); ?>
						</label>
						<span id="gseo-desc-status-text" style="font-size: 12px; font-weight: 600; color: #6B7280;">
							<span id="gseo-desc-count"><?php echo esc_html( strlen( $desc ) ); ?></span> / 160 characters
						</span>
					</div>

					<textarea name="_gseo_description" id="gseo_desc_input" rows="3" class="large-text" placeholder="Modify your meta description by editing it right here..." style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 10px 12px; font-size: 14px;" oninput="gseoUpdateDesc(this.value)"><?php echo esc_textarea( $desc ); ?></textarea>

					<!-- Progress bar (Red / Orange / Green indicator) -->
					<div style="width: 100%; height: 6px; background: #E8E4F2; border-radius: 3px; margin-top: 6px; overflow: hidden;">
						<div id="gseo-desc-progress" style="height: 100%; width: 0%; transition: width 0.2s ease, background 0.2s ease; border-radius: 3px;"></div>
					</div>

					<div style="display: flex; justify-content: space-between; font-size: 12px; margin-top: 4px;">
						<span style="color: #6B7280;"><?php esc_html_e( 'Optimal length: 140 to 160 characters for maximum search CTR.', 'gitysoft-seo-premium' ); ?></span>
						<span id="gseo-desc-recommendation" style="font-weight: 600;"></span>
					</div>
				</div>

				<!-- Real-Time SEO Analysis Checklist (Yoast Traffic Light Assessments) -->
				<div style="background: #FFFFFF; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-top: 24px;">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #E8E4F2; padding-bottom: 10px;">
						<div style="font-weight: 700; font-size: 15px; color: #171329;">
							<?php esc_html_e( 'SEO Analysis & Real-Time Content Checks', 'gitysoft-seo-premium' ); ?>
						</div>
						<div id="gseo-traffic-badge" style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #DCFCE7; color: #16A34A;">
							<span style="width: 8px; height: 8px; border-radius: 50%; background: #16A34A;"></span>
							<span id="gseo-score-text"><?php esc_html_e( 'Analysis Active', 'gitysoft-seo-premium' ); ?></span>
						</div>
					</div>

					<div id="gseo-analysis-items" style="display: flex; flex-direction: column; gap: 10px;">
						<!-- Injected via JavaScript -->
					</div>
				</div>

			</div>

			<!-- TAB 2: SOCIAL PREVIEWS (Facebook & Twitter) -->
			<div id="tab-social" class="gseo-tab-content">
				<div style="background: #F8F7FC; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
					<h4 style="margin: 0 0 8px 0; color: #171329;"><?php esc_html_e( 'Facebook & OpenGraph Card Preview', 'gitysoft-seo-premium' ); ?></h4>
					<p style="color: #6B7280; font-size: 13px; margin-bottom: 16px;">
						<?php esc_html_e( 'Customize how this page looks when shared on Facebook, WhatsApp, LinkedIn, and social networks.', 'gitysoft-seo-premium' ); ?>
					</p>

					<div style="margin-bottom: 14px;">
						<label style="font-weight: 600; display: block; margin-bottom: 4px;"><?php esc_html_e( 'Social Title', 'gitysoft-seo-premium' ); ?></label>
						<input type="text" name="_gseo_social_title" value="<?php echo esc_attr( $social_title ); ?>" class="large-text" placeholder="<?php echo esc_attr( get_the_title( $post ) ); ?>" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 10px;" />
					</div>

					<div style="margin-bottom: 14px;">
						<label style="font-weight: 600; display: block; margin-bottom: 4px;"><?php esc_html_e( 'Social Description', 'gitysoft-seo-premium' ); ?></label>
						<textarea name="_gseo_social_desc" rows="2" class="large-text" placeholder="Enter social card summary..." style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 10px;"><?php echo esc_textarea( $social_desc ); ?></textarea>
					</div>

					<div>
						<label style="font-weight: 600; display: block; margin-bottom: 4px;"><?php esc_html_e( 'Social Image URL', 'gitysoft-seo-premium' ); ?></label>
						<input type="url" name="_gseo_social_image" value="<?php echo esc_attr( $social_image ); ?>" class="large-text" placeholder="https://example.com/social-share.jpg" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 10px;" />
						<p class="description" style="color: #6B7280;"><?php esc_html_e( 'Recommended image size: 1200x630 pixels.', 'gitysoft-seo-premium' ); ?></p>
					</div>
				</div>
			</div>

			<!-- TAB 3: SCHEMA -->
			<div id="tab-schema" class="gseo-tab-content">
				<div style="background: #F8F7FC; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
					<h4 style="margin: 0 0 8px 0; color: #171329;"><?php esc_html_e( 'Schema.org Structured Data', 'gitysoft-seo-premium' ); ?></h4>
					<p style="color: #6B7280; font-size: 13px; margin-bottom: 16px;">
						<?php esc_html_e( 'Select the primary structured data type for this page to earn Google Rich Snippets.', 'gitysoft-seo-premium' ); ?>
					</p>

					<div style="margin-bottom: 16px;">
						<label style="font-weight: 600; display: block; margin-bottom: 6px;"><?php esc_html_e( 'Page / Article Schema Type', 'gitysoft-seo-premium' ); ?></label>
						<select name="_gseo_schema_type" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 12px; font-size: 14px; max-width: 350px; width: 100%;">
							<option value="WebPage" <?php selected( $schema, 'WebPage' ); ?>>WebPage (Default Page)</option>
							<option value="Article" <?php selected( $schema, 'Article' ); ?>>Article (General)</option>
							<option value="BlogPosting" <?php selected( $schema, 'BlogPosting' ); ?>>BlogPosting (Blog post)</option>
							<option value="NewsArticle" <?php selected( $schema, 'NewsArticle' ); ?>>NewsArticle (News story)</option>
							<option value="FAQPage" <?php selected( $schema, 'FAQPage' ); ?>>FAQPage (Frequently Asked Questions)</option>
							<option value="Recipe" <?php selected( $schema, 'Recipe' ); ?>>Recipe (Food recipe)</option>
							<option value="Product" <?php selected( $schema, 'Product' ); ?>>Product (eCommerce Item)</option>
						</select>
					</div>

					<div style="background: #FFFFFF; border: 1px solid #E8E4F2; border-radius: 6px; padding: 12px; font-size: 13px; color: #4B5563;">
						<strong><?php esc_html_e( 'Schema Output Status:', 'gitysoft-seo-premium' ); ?></strong>
						<span style="color: #16A34A; font-weight: 600;">✓ <?php esc_html_e( 'Automatically linked in JSON-LD @graph', 'gitysoft-seo-premium' ); ?></span>
					</div>
				</div>
			</div>

			<!-- TAB 4: ADVANCED -->
			<div id="tab-advanced" class="gseo-tab-content">
				<div style="background: #F8F7FC; border: 1px solid #E8E4F2; border-radius: 8px; padding: 18px; margin-bottom: 20px;">
					<h4 style="margin: 0 0 14px 0; color: #171329;"><?php esc_html_e( 'Advanced SEO & Robots Directives', 'gitysoft-seo-premium' ); ?></h4>

					<div style="margin-bottom: 16px;">
						<label style="font-weight: 600; display: block; margin-bottom: 4px;">
							<?php esc_html_e( 'Allow search engines to show this Page in search results?', 'gitysoft-seo-premium' ); ?>
						</label>
						<select name="_gseo_robots_noindex_select" onchange="document.getElementById('gseo_robots_noindex_val').value = (this.value === 'no') ? 1 : 0;" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 6px 12px;">
							<option value="yes" <?php selected( $noindex, 0 ); ?>><?php esc_html_e( 'Yes (Default - index)', 'gitysoft-seo-premium' ); ?></option>
							<option value="no" <?php selected( $noindex, 1 ); ?>><?php esc_html_e( 'No (noindex)', 'gitysoft-seo-premium' ); ?></option>
						</select>
						<input type="hidden" name="_gseo_robots_noindex" id="gseo_robots_noindex_val" value="<?php echo esc_attr( $noindex ? 1 : 0 ); ?>" />
					</div>

					<div style="margin-bottom: 16px;">
						<label style="font-weight: 600; display: block; margin-bottom: 4px;">
							<?php esc_html_e( 'Should search engines follow links on this Page?', 'gitysoft-seo-premium' ); ?>
						</label>
						<select name="_gseo_robots_nofollow_select" onchange="document.getElementById('gseo_robots_nofollow_val').value = (this.value === 'no') ? 1 : 0;" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 6px 12px;">
							<option value="yes" <?php selected( $nofollow, 0 ); ?>><?php esc_html_e( 'Yes (Default - follow)', 'gitysoft-seo-premium' ); ?></option>
							<option value="no" <?php selected( $nofollow, 1 ); ?>><?php esc_html_e( 'No (nofollow)', 'gitysoft-seo-premium' ); ?></option>
						</select>
						<input type="hidden" name="_gseo_robots_nofollow" id="gseo_robots_nofollow_val" value="<?php echo esc_attr( $nofollow ? 1 : 0 ); ?>" />
					</div>

					<div>
						<label style="font-weight: 600; display: block; margin-bottom: 4px;">
							<?php esc_html_e( 'Canonical URL', 'gitysoft-seo-premium' ); ?>
						</label>
						<input type="url" name="_gseo_canonical" value="<?php echo esc_attr( $canonical ); ?>" class="large-text" placeholder="<?php echo esc_attr( $permalink ); ?>" style="border: 1px solid #E8E4F2; border-radius: 6px; padding: 8px 10px;" />
						<p class="description" style="color: #6B7280;"><?php esc_html_e( 'The canonical URL that search engines should treat as authoritative. Leave blank to default to permalink.', 'gitysoft-seo-premium' ); ?></p>
					</div>
				</div>
			</div>

		</div>
		<?php
	}

	/**
	 * Save Metabox data.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public static function save_post_metabox( $post_id ) {
		if ( ! isset( $_POST['gseo_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['gseo_metabox_nonce'] ), 'gseo_save_metabox' ) ) {
			return;
		}

		if ( ! Permissions::can_edit_post( $post_id ) ) {
			return;
		}

		if ( isset( $_POST['_gseo_title'] ) ) {
			update_post_meta( $post_id, '_gseo_title', sanitize_text_field( wp_unslash( $_POST['_gseo_title'] ) ) );
		}
		if ( isset( $_POST['_gseo_description'] ) ) {
			update_post_meta( $post_id, '_gseo_description', sanitize_textarea_field( wp_unslash( $_POST['_gseo_description'] ) ) );
		}
		if ( isset( $_POST['_gseo_focus_keywords'] ) ) {
			update_post_meta( $post_id, '_gseo_focus_keywords', sanitize_text_field( wp_unslash( $_POST['_gseo_focus_keywords'] ) ) );
		}
		if ( isset( $_POST['_gseo_canonical'] ) ) {
			update_post_meta( $post_id, '_gseo_canonical', esc_url_raw( wp_unslash( $_POST['_gseo_canonical'] ) ) );
		}
		if ( isset( $_POST['_gseo_schema_type'] ) ) {
			update_post_meta( $post_id, '_gseo_schema_type', sanitize_text_field( wp_unslash( $_POST['_gseo_schema_type'] ) ) );
		}
		if ( isset( $_POST['_gseo_social_title'] ) ) {
			update_post_meta( $post_id, '_gseo_social_title', sanitize_text_field( wp_unslash( $_POST['_gseo_social_title'] ) ) );
		}
		if ( isset( $_POST['_gseo_social_desc'] ) ) {
			update_post_meta( $post_id, '_gseo_social_desc', sanitize_textarea_field( wp_unslash( $_POST['_gseo_social_desc'] ) ) );
		}
		if ( isset( $_POST['_gseo_social_image'] ) ) {
			update_post_meta( $post_id, '_gseo_social_image', esc_url_raw( wp_unslash( $_POST['_gseo_social_image'] ) ) );
		}

		update_post_meta( $post_id, '_gseo_robots_noindex', ! empty( $_POST['_gseo_robots_noindex'] ) ? 1 : 0 );
		update_post_meta( $post_id, '_gseo_robots_nofollow', ! empty( $_POST['_gseo_robots_nofollow'] ) ? 1 : 0 );
	}
}
