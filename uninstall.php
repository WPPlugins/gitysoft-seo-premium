<?php
/**
 * Gitysoft SEO Premium Uninstallation Handler.
 *
 * @package Gitysoft\SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Only drop tables and delete options if specifically enabled in settings.
$gseo_options = get_option( 'gseo_general_settings', array() );
if ( ! empty( $gseo_options['clean_on_uninstall'] ) ) {
	global $wpdb;

	// Drop custom tables.
	$gseo_tables = array(
		$wpdb->prefix . 'gseo_redirects',
		$wpdb->prefix . 'gseo_404_logs',
		$wpdb->prefix . 'gseo_audits',
		$wpdb->prefix . 'gseo_activity',
		$wpdb->prefix . 'gseo_automation',
		$wpdb->prefix . 'gseo_analytics',
		$wpdb->prefix . 'gseo_ai_usage',
		$wpdb->prefix . 'gseo_schema_templates',
	);

	foreach ( $gseo_tables as $gseo_table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "DROP TABLE IF EXISTS {$gseo_table}" );
	}

	// Delete all options.
	delete_option( 'gseo_general_settings' );
	delete_option( 'gseo_titles_meta_settings' );
	delete_option( 'gseo_sitemap_settings' );
	delete_option( 'gseo_schema_settings' );
	delete_option( 'gseo_redirect_settings' );
	delete_option( 'gseo_ai_settings' );
	delete_option( 'gseo_aeo_settings' );
	delete_option( 'gseo_local_seo_settings' );
	delete_option( 'gseo_woocommerce_settings' );
	delete_option( 'gseo_integrations_settings' );
	delete_option( 'gseo_db_version' );

	// Delete post meta.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
			'_gseo_%'
		)
	);
}
