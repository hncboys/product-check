<?php
/**
 * Database operations class
 * @author SG
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AK_DB {
	/**
	 * Check if serial exists and is valid
	 */
	public static function check_serial( $serial ) {
		global $wpdb;

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, is_blacklisted, query_count, last_checked_at FROM {$wpdb->prefix}ak_serials WHERE serial = %s",
				$serial
			)
		);

		return $wpdb->last_error ? false : ( $result ? (array) $result : null );
	}

	/**
	 * Add a serial
	 */
	public static function add_serial( $serial, $notes = '', $source_file_id = null ) {
		global $wpdb;

		$serial = AK_Security::sanitize_serial( $serial );

		if ( ! AK_Security::is_valid_serial( $serial ) ) {
			return [ 'success' => false, 'error' => __( 'سریال نامعتبر است.', 'esalat-kala' ) ];
		}

		// Check if already exists
		$exists = $wpdb->get_var(
			$wpdb->prepare( "SELECT id FROM {$wpdb->prefix}ak_serials WHERE serial = %s", $serial )
		);

		if ( $exists ) {
			return [ 'success' => false, 'code' => 'duplicate', 'error' => __( 'این سریال قبلاً ثبت شده است.', 'esalat-kala' ) ];
		}

		$result = $wpdb->insert(
			"{$wpdb->prefix}ak_serials",
			[
				'serial'      => $serial,
				'notes'       => wp_kses_post( $notes ),
				'source_file_id' => $source_file_id,
				'created_at'  => current_time( 'mysql' ),
				'updated_at'  => current_time( 'mysql' ),
			],
			[ '%s', '%s', '%d', '%s', '%s' ]
		);

		if ( $result ) {
			return [ 'success' => true, 'id' => $wpdb->insert_id ];
		}

		return [ 'success' => false, 'error' => __( 'خطا در ثبت سریال.', 'esalat-kala' ) ];
	}

	/**
	 * Update serial query count and last checked time
	 */
	public static function update_serial_check( $serial ) {
		global $wpdb;

		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}ak_serials SET query_count = query_count + 1, last_checked_at = %s, updated_at = %s WHERE serial = %s",
				current_time( 'mysql' ),
				current_time( 'mysql' ),
				$serial
			)
		);

		// Check if we need to auto-blacklist
		$settings = get_option( 'ak_settings', [] );
		$auto_blacklist = isset( $settings['auto_blacklist_after'] ) ? (int) $settings['auto_blacklist_after'] : 0;

		if ( $auto_blacklist > 0 ) {
			$serial_data = self::check_serial( $serial );
			if ( $serial_data && (int) $serial_data['query_count'] >= $auto_blacklist ) {
				self::set_blacklist( $serial, true );
			}
		}

		return $result !== false;
	}

	/**
	 * Set serial blacklist status
	 */
	public static function set_blacklist( $serial, $blacklist = true ) {
		global $wpdb;

		$result = $wpdb->update(
			"{$wpdb->prefix}ak_serials",
			[
				'is_blacklisted' => $blacklist ? 1 : 0,
				'updated_at'     => current_time( 'mysql' ),
			],
			[ 'serial' => $serial ],
			[ '%d', '%s' ],
			[ '%s' ]
		);

		return $result !== false;
	}

	/**
	 * Get all serials with pagination
	 */
	public static function get_serials( $page = 1, $per_page = 20, $blacklist_only = false, $search = '' ) {
		global $wpdb;

		$offset = ( $page - 1 ) * $per_page;
		$query = "SELECT * FROM {$wpdb->prefix}ak_serials WHERE 1=1";

		if ( $blacklist_only ) {
			$query .= " AND is_blacklisted = 1";
		}

		if ( ! empty( $search ) ) {
			$query .= $wpdb->prepare( " AND serial LIKE %s", '%' . $wpdb->esc_like( $search ) . '%' );
		}

		$query .= " ORDER BY created_at DESC LIMIT %d OFFSET %d";

		return $wpdb->get_results( $wpdb->prepare( $query, $per_page, $offset ) );
	}

	/**
	 * Count total serials
	 */
	public static function count_serials( $blacklist_only = false, $search = '' ) {
		global $wpdb;

		$query = "SELECT COUNT(*) FROM {$wpdb->prefix}ak_serials WHERE 1=1";

		if ( $blacklist_only ) {
			$query .= " AND is_blacklisted = 1";
		}

		if ( ! empty( $search ) ) {
			$query .= $wpdb->prepare( " AND serial LIKE %s", '%' . $wpdb->esc_like( $search ) . '%' );
		}

		return (int) $wpdb->get_var( $query );
	}

	/**
	 * Delete serial
	 */
	public static function delete_serial( $serial ) {
		global $wpdb;

		$result = $wpdb->delete(
			"{$wpdb->prefix}ak_serials",
			[ 'serial' => $serial ],
			[ '%s' ]
		);

		return $result !== false;
	}

	/**
	 * Delete multiple serials
	 */
	public static function delete_serials( $serials ) {
		global $wpdb;

		if ( empty( $serials ) || ! is_array( $serials ) ) {
			return false;
		}

		foreach ( $serials as $serial ) {
			$wpdb->delete(
				"{$wpdb->prefix}ak_serials",
				[ 'serial' => $serial ],
				[ '%s' ]
			);
		}

		return true;
	}

	/**
	 * Update serial blacklist status for multiple serials
	 */
	public static function update_blacklist_status( $serials, $blacklist = true ) {
		global $wpdb;

		if ( empty( $serials ) || ! is_array( $serials ) ) {
			return false;
		}

		foreach ( $serials as $serial ) {
			$wpdb->update(
				"{$wpdb->prefix}ak_serials",
				[
					'is_blacklisted' => $blacklist ? 1 : 0,
					'updated_at'     => current_time( 'mysql' ),
				],
				[ 'serial' => $serial ],
				[ '%d', '%s' ],
				[ '%s' ]
			);
		}

		return true;
	}

	/**
	 * Add report
	 */
	public static function add_report( $mobile, $serial, $message = '', $image_url = '' ) {
		global $wpdb;

		$result = $wpdb->insert(
			"{$wpdb->prefix}ak_reports",
			[
				'mobile'     => AK_Security::sanitize_mobile( $mobile ),
				'serial'     => AK_Security::sanitize_serial( $serial ),
				'message'    => wp_kses_post( $message ),
				'image_url'  => sanitize_text_field( $image_url ),
				'created_at' => current_time( 'mysql' ),
				'ip'         => null,
				'user_agent' => null,
			],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);

		return $result ? $wpdb->insert_id : false;
	}

	/**
	 * Get all reports
	 */
	public static function get_reports( $page = 1, $per_page = 20 ) {
		global $wpdb;

		$offset = ( $page - 1 ) * $per_page;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}ak_reports ORDER BY created_at DESC LIMIT %d OFFSET %d",
				$per_page,
				$offset
			)
		);
	}

	/**
	 * Count total reports
	 */
	public static function count_reports() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}ak_reports" );
	}

	/**
	 * Add import file record
	 */
	public static function add_import_file( $original_name, $stored_name, $file_type, $serials_count = 0 ) {
		global $wpdb;

		$user_id = get_current_user_id();

		$result = $wpdb->insert(
			"{$wpdb->prefix}ak_import_files",
			[
				'original_name' => sanitize_file_name( $original_name ),
				'stored_name'   => sanitize_file_name( $stored_name ),
				'file_type'     => sanitize_key( $file_type ),
				'uploaded_at'   => current_time( 'mysql' ),
				'uploaded_by'   => $user_id > 0 ? $user_id : null,
				'serials_count' => (int) $serials_count,
			],
			[ '%s', '%s', '%s', '%s', '%d', '%d' ]
		);

		return $result ? $wpdb->insert_id : false;
	}

	public static function set_import_file_count( $file_id, $count ) {
		global $wpdb;
		return $wpdb->update( "{$wpdb->prefix}ak_import_files", [ 'serials_count' => (int) $count ], [ 'id' => (int) $file_id ], [ '%d' ], [ '%d' ] );
	}

	/**
	 * Get import files
	 */
	public static function get_import_files() {
		global $wpdb;

		return $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}ak_import_files ORDER BY uploaded_at DESC"
		);
	}

	/**
	 * Delete import file and associated serials
	 */
	public static function delete_import_file( $file_id ) {
		global $wpdb;

		// Get file info
		$file = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT stored_name FROM {$wpdb->prefix}ak_import_files WHERE id = %d",
				$file_id
			)
		);

		if ( ! $file ) {
			return false;
		}

		// Delete file from server
		$upload_dir = wp_upload_dir();
		$stored = (string) $file->stored_name;
		$file_path = $upload_dir['basedir'] . '/esalat-kala/' . basename( $stored );
		if ( '' !== $stored && basename( $stored ) === $stored && is_file( $file_path ) ) {
			wp_delete_file( $file_path );
		}

		// Delete serials associated with this file
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->prefix}ak_serials WHERE source_file_id = %d",
				$file_id
			)
		);

		// Delete file record
		$result = $wpdb->delete(
			"{$wpdb->prefix}ak_import_files",
			[ 'id' => $file_id ],
			[ '%d' ]
		);

		return $result !== false;
	}

	/**
	 * Get serials by import file
	 */
	public static function get_serials_by_file( $file_id ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}ak_serials WHERE source_file_id = %d",
				$file_id
			)
		);
	}
}

