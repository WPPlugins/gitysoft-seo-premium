<?php
/**
 * Database Migration & Schema Manager for Gitysoft SEO.
 *
 * @package Gitysoft\SEO\Database
 */

namespace Gitysoft\SEO\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class MigrationManager
 */
class MigrationManager {

	/**
	 * Current Database Schema Version.
	 */
	const DB_VERSION = '1.0.0';

	/**
	 * Run migrations and install/update custom tables.
	 *
	 * @return void
	 */
	public static function migrate() {
		global $wpdb;

		$installed_ver = get_option( 'gseo_db_version', '0.0.0' );

		if ( version_compare( $installed_ver, self::DB_VERSION, '<' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';

			$charset_collate = $wpdb->get_charset_collate();

			// 1. Redirects table.
			$table_redirects = $wpdb->prefix . 'gseo_redirects';
			$sql_redirects   = "CREATE TABLE {$table_redirects} (
				id bigint(20) unsigned NOT NULL auto_increment,
				source_url varchar(1000) NOT NULL,
				target_url varchar(1000) NOT NULL,
				redirect_type smallint(5) NOT NULL DEFAULT 301,
				match_type varchar(20) NOT NULL DEFAULT 'exact',
				hits bigint(20) unsigned NOT NULL DEFAULT 0,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL,
				last_accessed datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY source_url (source_url(191)),
				KEY is_active (is_active)
			) {$charset_collate};";
			dbDelta( $sql_redirects );

			// 2. 404 Logs table.
			$table_404 = $wpdb->prefix . 'gseo_404_logs';
			$sql_404   = "CREATE TABLE {$table_404} (
				id bigint(20) unsigned NOT NULL auto_increment,
				url varchar(1000) NOT NULL,
				hits bigint(20) unsigned NOT NULL DEFAULT 1,
				referrer varchar(1000) DEFAULT NULL,
				user_agent varchar(255) DEFAULT NULL,
				resolved_to varchar(1000) DEFAULT NULL,
				created_at datetime NOT NULL,
				last_occurred datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY url (url(191)),
				KEY last_occurred (last_occurred)
			) {$charset_collate};";
			dbDelta( $sql_404 );

			// 3. Audits table.
			$table_audits = $wpdb->prefix . 'gseo_audits';
			$sql_audits   = "CREATE TABLE {$table_audits} (
				id bigint(20) unsigned NOT NULL auto_increment,
				overall_score int(11) NOT NULL DEFAULT 0,
				technical_score int(11) NOT NULL DEFAULT 0,
				content_score int(11) NOT NULL DEFAULT 0,
				schema_score int(11) NOT NULL DEFAULT 0,
				total_pages_scanned int(11) NOT NULL DEFAULT 0,
				issues_found longtext NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at)
			) {$charset_collate};";
			dbDelta( $sql_audits );

			// 4. Activity table.
			$table_activity = $wpdb->prefix . 'gseo_activity';
			$sql_activity   = "CREATE TABLE {$table_activity} (
				id bigint(20) unsigned NOT NULL auto_increment,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				action_type varchar(100) NOT NULL,
				details text NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY action_type (action_type(50)),
				KEY created_at (created_at)
			) {$charset_collate};";
			dbDelta( $sql_activity );

			// 5. Automation table.
			$table_automation = $wpdb->prefix . 'gseo_automation';
			$sql_automation   = "CREATE TABLE {$table_automation} (
				id bigint(20) unsigned NOT NULL auto_increment,
				job_key varchar(100) NOT NULL,
				job_name varchar(255) NOT NULL,
				frequency varchar(50) NOT NULL,
				last_run datetime DEFAULT NULL,
				next_run datetime DEFAULT NULL,
				status varchar(50) NOT NULL DEFAULT 'active',
				PRIMARY KEY  (id),
				UNIQUE KEY job_key (job_key(50))
			) {$charset_collate};";
			dbDelta( $sql_automation );

			// 6. Analytics table.
			$table_analytics = $wpdb->prefix . 'gseo_analytics';
			$sql_analytics   = "CREATE TABLE {$table_analytics} (
				id bigint(20) unsigned NOT NULL auto_increment,
				metric_date date NOT NULL,
				metric_type varchar(50) NOT NULL,
				metric_value float NOT NULL DEFAULT 0,
				extra_data text DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY metric_date (metric_date),
				KEY metric_type (metric_type(20))
			) {$charset_collate};";
			dbDelta( $sql_analytics );

			// 7. AI Usage table.
			$table_ai_usage = $wpdb->prefix . 'gseo_ai_usage';
			$sql_ai_usage   = "CREATE TABLE {$table_ai_usage} (
				id bigint(20) unsigned NOT NULL auto_increment,
				provider varchar(50) NOT NULL,
				model varchar(100) NOT NULL,
				action varchar(100) NOT NULL,
				prompt_tokens int(11) NOT NULL DEFAULT 0,
				completion_tokens int(11) NOT NULL DEFAULT 0,
				total_tokens int(11) NOT NULL DEFAULT 0,
				user_id bigint(20) unsigned NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY provider (provider(20)),
				KEY created_at (created_at)
			) {$charset_collate};";
			dbDelta( $sql_ai_usage );

			// 8. Schema Templates table.
			$table_schema = $wpdb->prefix . 'gseo_schema_templates';
			$sql_schema   = "CREATE TABLE {$table_schema} (
				id bigint(20) unsigned NOT NULL auto_increment,
				name varchar(255) NOT NULL,
				schema_type varchar(100) NOT NULL,
				conditions longtext NOT NULL,
				template_data longtext NOT NULL,
				is_active tinyint(1) NOT NULL DEFAULT 1,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY schema_type (schema_type(50)),
				KEY is_active (is_active)
			) {$charset_collate};";
			dbDelta( $sql_schema );

			update_option( 'gseo_db_version', self::DB_VERSION );
		}
	}
}
