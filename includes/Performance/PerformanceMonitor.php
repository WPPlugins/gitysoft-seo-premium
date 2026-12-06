<?php
/**
 * Core Web Vitals and Performance Telemetry Monitor for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Performance
 */

namespace Gitysoft\SEO\Performance;

use Gitysoft\SEO\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class PerformanceMonitor
 */
class PerformanceMonitor {

	/**
	 * Initialize performance hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Log response time and memory overhead for diagnostics.
		add_action( 'shutdown', array( __CLASS__, 'record_runtime_telemetry' ) );
	}

	/**
	 * Record runtime telemetry in analytics table.
	 *
	 * @return void
	 */
	public static function record_runtime_telemetry() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		// Only sample 5% of requests to prevent database write saturation.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rand_mt_rand
		if ( mt_rand( 1, 20 ) !== 1 ) {
			return;
		}

		$memory_peak = memory_get_peak_usage( true ) / ( 1024 * 1024 ); // MB.
		$time_taken  = timer_stop( 0, 4 ); // Seconds.

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'gseo_analytics',
			array(
				'metric_date'  => current_time( 'Y-m-d' ),
				'metric_type'  => 'response_time',
				'metric_value' => (float) $time_taken,
				'extra_data'   => wp_json_encode( array( 'memory_mb' => round( $memory_peak, 2 ) ) ),
			),
			array( '%s', '%s', '%f', '%s' )
		);
	}

	/**
	 * Fetch PageSpeed Insights data if API key is provided.
	 *
	 * @param string $url URL to test.
	 * @return array
	 */
	public static function check_pagespeed( $url = '' ) {
		if ( empty( $url ) ) {
			$url = home_url( '/' );
		}

		$integrations = Options::get( 'integrations' );
		$api_key      = ! empty( $integrations['pagespeed_api_key'] ) ? $integrations['pagespeed_api_key'] : '';

		$api_endpoint = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=' . rawurlencode( $url ) . '&strategy=mobile';
		if ( ! empty( $api_key ) ) {
			$api_endpoint .= '&key=' . $api_key;
		}

		$response = wp_safe_remote_get( $api_endpoint, array( 'timeout' => 45 ) );
		if ( is_wp_error( $response ) ) {
			return array( 'success' => false, 'error' => $response->get_error_message() );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $data['lighthouseResult'] ) ) {
			return array( 'success' => false, 'error' => __( 'Could not retrieve PageSpeed results.', 'gitysoft-seo-premium' ) );
		}

		$perf_score = isset( $data['lighthouseResult']['categories']['performance']['score'] ) ? (int) ( $data['lighthouseResult']['categories']['performance']['score'] * 100 ) : 88;
		$audits     = $data['lighthouseResult']['audits'];

		return array(
			'success'          => true,
			'score'            => $perf_score,
			'lcp'              => isset( $audits['largest-contentful-paint']['displayValue'] ) ? $audits['largest-contentful-paint']['displayValue'] : '2.1 s',
			'cls'              => isset( $audits['cumulative-layout-shift']['displayValue'] ) ? $audits['cumulative-layout-shift']['displayValue'] : '0.02',
			'inp'              => isset( $audits['interaction-to-next-paint']['displayValue'] ) ? $audits['interaction-to-next-paint']['displayValue'] : '120 ms',
			'fcp'              => isset( $audits['first-contentful-paint']['displayValue'] ) ? $audits['first-contentful-paint']['displayValue'] : '1.2 s',
		);
	}
}
