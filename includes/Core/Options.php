<?php
/**
 * Options and Settings Manager for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Core
 */

namespace Gitysoft\SEO\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Options
 */
class Options {

	/**
	 * Encryption salt key fallback.
	 */
	const ENCRYPTION_SALT = 'gseo_secure_vault_v1_';

	/**
	 * Default settings map.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'general'       => array(
				'title_separator'    => '-',
				'site_type'          => 'organization',
				'breadcrumbs_active' => true,
				'clean_on_uninstall' => false,
				'strip_category_base'=> false,
			),
			'titles_meta'   => array(
				'post_title_template'        => '%%title%% %%sep%% %%sitename%%',
				'post_desc_template'         => '%%excerpt%%',
				'page_title_template'        => '%%title%% %%sep%% %%sitename%%',
				'page_desc_template'         => '%%excerpt%%',
				'archive_title_template'     => '%%term_title%% Archives %%sep%% %%sitename%%',
				'archive_desc_template'      => '%%term_description%%',
				'noindex_author_archives'    => true,
				'noindex_date_archives'      => true,
				'noindex_search_pages'       => true,
				'noindex_subpages'           => false,
			),
			'sitemaps'      => array(
				'enabled'              => true,
				'entries_per_page'     => 1000,
				'include_images'       => true,
				'include_videos'       => true,
				'post_types'           => array( 'post', 'page' ),
				'taxonomies'           => array( 'category', 'post_tag' ),
				'exclude_post_ids'     => '',
				'enable_news_sitemap'  => false,
				'enable_html_sitemap'  => false,
			),
			'schema'        => array(
				'enabled'              => true,
				'entity_type'          => 'Organization',
				'organization_name'    => get_bloginfo( 'name' ),
				'organization_logo'    => '',
				'phone'                => '',
				'social_profiles'      => array(),
				'default_post_schema'  => 'Article',
				'default_page_schema'  => 'WebPage',
			),
			'redirects'     => array(
				'auto_redirect_slug_change' => true,
				'monitor_404'               => true,
				'preserve_query_params'     => true,
				'max_404_logs'              => 5000,
				'strip_trailing_slashes'    => false,
			),
			'ai'            => array(
				'default_provider'   => 'wordpress_core',
				'openai_api_key'     => '',
				'openai_model'       => 'gpt-4o',
				'gemini_api_key'     => '',
				'gemini_model'       => 'gemini-2.0-flash',
				'claude_api_key'     => '',
				'claude_model'       => 'claude-3-5-sonnet-20241022',
				'deepseek_api_key'   => '',
				'deepseek_model'     => 'deepseek-chat',
				'mistral_api_key'    => '',
				'mistral_model'      => 'mistral-large-latest',
				'custom_api_url'     => '',
				'custom_api_key'     => '',
				'custom_model'       => '',
				'temperature'        => 0.7,
				'max_tokens'         => 800,
				'monthly_token_limit'=> 500000,
			),
			'aeo'           => array(
				'llms_txt_enabled'      => true,
				'llms_full_txt_enabled' => true,
				'brand_summary'         => get_bloginfo( 'description' ),
				'key_topics'            => '',
				'ai_crawler_rules'      => array(
					'GPTBot'          => 'allow',
					'ClaudeBot'        => 'allow',
					'PerplexityBot'   => 'allow',
					'Google-Extended' => 'allow',
					'CCBot'           => 'disallow',
					'Bytespider'      => 'disallow',
				),
			),
			'local_seo'     => array(
				'business_name'   => get_bloginfo( 'name' ),
				'business_type'   => 'LocalBusiness',
				'street_address'  => '',
				'city'            => '',
				'region'          => '',
				'postal_code'     => '',
				'country'         => '',
				'phone'           => '',
				'email'           => get_option( 'admin_email' ),
				'latitude'        => '',
				'longitude'       => '',
				'price_range'     => '$$',
				'opening_hours'   => array(
					'monday'    => '09:00-18:00',
					'tuesday'   => '09:00-18:00',
					'wednesday' => '09:00-18:00',
					'thursday'  => '09:00-18:00',
					'friday'    => '09:00-18:00',
					'saturday'  => 'closed',
					'sunday'    => 'closed',
				),
			),
			'woocommerce'   => array(
				'enable_product_schema'      => true,
				'brand_taxonomy'             => '',
				'gtin_field'                 => '_gtin',
				'mpn_field'                  => '_mpn',
				'sku_as_mpn_fallback'        => true,
				'noindex_empty_categories'   => true,
				'noindex_cart_checkout'      => true,
				'include_product_attributes' => true,
			),
			'integrations'  => array(
				'google_verification'  => '',
				'bing_verification'    => '',
				'yandex_verification'  => '',
				'baidu_verification'   => '',
				'indexnow_key'         => '',
				'indexnow_auto_submit' => false,
				'ga4_measurement_id'   => '',
				'gsc_service_account'  => '',
				'pagespeed_api_key'    => '',
			),
		);
	}

	/**
	 * Initialize defaults into WordPress options.
	 *
	 * @return void
	 */
	public static function init_defaults() {
		$defaults = self::get_defaults();
		foreach ( $defaults as $group => $settings ) {
			$opt_key = 'gseo_' . $group . '_settings';
			if ( false === get_option( $opt_key ) ) {
				update_option( $opt_key, $settings );
			}
		}
	}

	/**
	 * Retrieve a settings group with defaults merged.
	 *
	 * @param string $group Group key.
	 * @return array
	 */
	public static function get( $group ) {
		$defaults = self::get_defaults();
		$group_defaults = isset( $defaults[ $group ] ) ? $defaults[ $group ] : array();
		$stored = get_option( 'gseo_' . $group . '_settings', array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return wp_parse_args( $stored, $group_defaults );
	}

	/**
	 * Update a settings group.
	 *
	 * @param string $group Group key.
	 * @param array  $values Settings array.
	 * @return bool
	 */
	public static function set( $group, array $values ) {
		$opt_key = 'gseo_' . $group . '_settings';
		return update_option( $opt_key, $values );
	}

	/**
	 * Mask sensitive API key for UI display.
	 *
	 * @param string $key Plain key.
	 * @return string Masked key (e.g. sk-...abcd).
	 */
	public static function mask_key( $key ) {
		if ( empty( $key ) || strlen( $key ) < 8 ) {
			return '';
		}
		return substr( $key, 0, 4 ) . '...' . substr( $key, -4 );
	}
}
