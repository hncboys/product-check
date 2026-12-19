<?php
/**
 * Installer class for plugin activation and database setup
 * @author SG
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AK_Installer {
	/**
	 * Install plugin - create tables and set default options
	 */
	public static function install() {
		self::create_tables();
		self::set_default_options();
	}

	/**
	 * Create database tables
	 */
	private static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		// Table 1: Serials
		$table_serials = "
		CREATE TABLE {$wpdb->prefix}ak_serials (
			id BIGINT unsigned NOT NULL AUTO_INCREMENT,
			serial VARCHAR(191) NOT NULL,
			is_blacklisted TINYINT(1) NOT NULL DEFAULT 0,
			query_count INT NOT NULL DEFAULT 0,
			last_checked_at DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			source_file_id BIGINT NULL,
			notes TEXT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY serial (serial),
			KEY idx_is_blacklisted (is_blacklisted),
			KEY idx_source_file_id (source_file_id)
		) $charset_collate;
		";

		dbDelta( $table_serials );

		// Table 2: Import Files
		$table_import_files = "
		CREATE TABLE {$wpdb->prefix}ak_import_files (
			id BIGINT unsigned NOT NULL AUTO_INCREMENT,
			original_name VARCHAR(255) NOT NULL,
			stored_name VARCHAR(255) NOT NULL,
			file_type VARCHAR(50) NOT NULL,
			uploaded_at DATETIME NOT NULL,
			uploaded_by BIGINT unsigned NULL,
			serials_count INT NOT NULL DEFAULT 0,
			PRIMARY KEY  (id)
		) $charset_collate;
		";

		dbDelta( $table_import_files );

		// Table 3: Reports
		$table_reports = "
		CREATE TABLE {$wpdb->prefix}ak_reports (
			id BIGINT unsigned NOT NULL AUTO_INCREMENT,
			mobile VARCHAR(30) NOT NULL,
			serial VARCHAR(191) NOT NULL,
			message TEXT NULL,
			image_url TEXT NULL,
			created_at DATETIME NOT NULL,
			ip VARCHAR(64) NULL,
			user_agent TEXT NULL,
			PRIMARY KEY  (id)
		) $charset_collate;
		";

		dbDelta( $table_reports );
	}

	/**
	 * Set default options
	 */
	private static function set_default_options() {
		$defaults = [
			'valid_message'       => __( 'کد معتبر است.', 'esalat-kala' ),
			'invalid_message'     => __( 'کد نامعتبر است.', 'esalat-kala' ),
			'blacklisted_message' => __( 'این کد در لیست سیاه قرار دارد.', 'esalat-kala' ),
			'auto_blacklist_after' => 0,
		];

		$current_settings = get_option( 'ak_settings', [] );

		// Only set defaults if option doesn't exist or is empty
		if ( empty( $current_settings ) ) {
			update_option( 'ak_settings', $defaults );
		} else {
			// Merge with existing settings to ensure all keys exist
			$merged = wp_parse_args( $current_settings, $defaults );
			if ( $merged !== $current_settings ) {
				update_option( 'ak_settings', $merged );
			}
		}
	}

	/**
	 * Uninstall plugin - clean up tables and options
	 */
	public static function uninstall() {
		global $wpdb;

		// Check if cleanup is enabled in settings
		$settings = get_option( 'ak_settings', [] );
		$cleanup_enabled = isset( $settings['cleanup_on_delete'] ) ? $settings['cleanup_on_delete'] : false;

		if ( ! $cleanup_enabled ) {
			return;
		}

		// Get all import file paths and delete them
		$files = $wpdb->get_results( "SELECT stored_name FROM {$wpdb->prefix}ak_import_files" );
		$upload_dir = wp_upload_dir();
		$ak_dir = $upload_dir['basedir'] . '/esalat-kala/';

		foreach ( $files as $file ) {
			$stored = (string) $file->stored_name;
			$file_path = $ak_dir . basename( $stored );
			if ( '' !== $stored && basename( $stored ) === $stored && is_file( $file_path ) ) {
				wp_delete_file( $file_path );
			}
		}

		// Get all report images and delete them
		$reports = $wpdb->get_results( "SELECT image_url FROM {$wpdb->prefix}ak_reports WHERE image_url IS NOT NULL" );
		foreach ( $reports as $report ) {
			$file_path = $ak_dir . basename( $report->image_url );
			if ( is_file( $file_path ) ) {
				wp_delete_file( $file_path );
			}
		}

		// Drop tables
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ak_reports" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ak_import_files" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}ak_serials" );

		// Delete option
		delete_option( 'ak_settings' );
	}
}
