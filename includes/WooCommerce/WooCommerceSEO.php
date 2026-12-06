<?php
/**
 * WooCommerce SEO Optimization Engine for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\WooCommerce
 */

namespace Gitysoft\SEO\WooCommerce;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WooCommerceSEO
 */
class WooCommerceSEO {

	/**
	 * Initialize WooCommerce hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Clean WooCommerce default schema if Gitysoft handles it.
		$wc_opts = Options::get( 'woocommerce' );
		if ( ! empty( $wc_opts['enable_product_schema'] ) ) {
			add_filter( 'woocommerce_structured_data_product', '__return_empty_array', 99 );
		}

		// Handle out-of-stock product noindex.
		add_filter( 'gseo_robots_directives', array( __CLASS__, 'filter_stock_robots' ) );

		// Custom fields for GTIN and MPN in WooCommerce admin.
		add_action( 'woocommerce_product_options_inventory_product_data', array( __CLASS__, 'render_inventory_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_inventory_fields' ) );
	}

	/**
	 * Filter robots directives for out-of-stock products if configured.
	 *
	 * @param array $directives Directives list.
	 * @return array
	 */
	public static function filter_stock_robots( $directives ) {
		if ( function_exists( 'is_product' ) && is_product() ) {
			$product = wc_get_product( get_the_ID() );
			$wc_opts = Options::get( 'woocommerce' );
			if ( $product && ! $product->is_in_stock() && ! empty( $wc_opts['noindex_out_of_stock'] ) ) {
				$directives[] = 'noindex';
			}
		}
		return $directives;
	}

	/**
	 * Render GTIN & MPN inputs in WooCommerce inventory tab.
	 *
	 * @return void
	 */
	public static function render_inventory_fields() {
		echo '<div class="options_group">';

		woocommerce_wp_text_input(
			array(
				'id'          => '_gseo_gtin',
				'label'       => __( 'GTIN / EAN / Barcode', 'gitysoft-seo-premium' ),
				'desc_tip'    => true,
				'description' => __( 'Global Trade Item Number for Google Shopping and Product Schema.', 'gitysoft-seo-premium' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_gseo_mpn',
				'label'       => __( 'MPN (Manufacturer Part Number)', 'gitysoft-seo-premium' ),
				'desc_tip'    => true,
				'description' => __( 'Manufacturer Part Number for exact match search.', 'gitysoft-seo-premium' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => '_gseo_brand',
				'label'       => __( 'Brand Name', 'gitysoft-seo-premium' ),
				'desc_tip'    => true,
				'description' => __( 'Product Brand Name.', 'gitysoft-seo-premium' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Save GTIN & MPN inputs.
	 *
	 * @param int $post_id Product post ID.
	 * @return void
	 */
	public static function save_inventory_fields( $post_id ) {
		// Verify WooCommerce product edit nonce.
		if ( ! isset( $_POST['woocommerce_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['woocommerce_meta_nonce'] ), 'woocommerce_save_data' ) ) {
			return;
		}

		if ( isset( $_POST['_gseo_gtin'] ) ) {
			update_post_meta( $post_id, '_gseo_gtin', sanitize_text_field( wp_unslash( $_POST['_gseo_gtin'] ) ) );
		}
		if ( isset( $_POST['_gseo_mpn'] ) ) {
			update_post_meta( $post_id, '_gseo_mpn', sanitize_text_field( wp_unslash( $_POST['_gseo_mpn'] ) ) );
		}
		if ( isset( $_POST['_gseo_brand'] ) ) {
			update_post_meta( $post_id, '_gseo_brand', sanitize_text_field( wp_unslash( $_POST['_gseo_brand'] ) ) );
		}
	}
}
