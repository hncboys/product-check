<?php
/** Import the first column only; do not retain uploaded source files. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AK_Importer {
	const MAX_ROWS = 10000;
	const MAX_XML_BYTES = 8 * 1024 * 1024;

	public static function import_file( $file ) {
		$validation = AK_Security::validate_file_upload( $file );
		if ( ! $validation['valid'] ) { return [ 'success' => false, 'error' => $validation['error'] ]; }

		$file_name = sanitize_file_name( $file['name'] );
		$ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		$serials = self::parse_file( $file['tmp_name'], $ext );
		if ( ! is_array( $serials ) ) { return [ 'success' => false, 'error' => $serials ]; }

		$file_id = AK_DB::add_import_file( $file_name, '', $ext, 0 );
		if ( ! $file_id ) { return [ 'success' => false, 'error' => __( 'ثبت سابقهٔ ورود فایل انجام نشد.', 'esalat-kala' ) ]; }
		$stats = [ 'success' => 0, 'duplicate' => 0, 'error' => 0 ];
		$seen = [];
		foreach ( $serials as $serial ) {
			$serial = AK_Security::sanitize_serial( $serial );
			if ( ! AK_Security::is_valid_serial( $serial ) ) { ++$stats['error']; continue; }
			$key = ':' . $serial;
			if ( isset( $seen[ $key ] ) ) { ++$stats['duplicate']; continue; }
			$result = AK_DB::add_serial( $serial, '', $file_id );
			if ( ! empty( $result['success'] ) ) { $seen[ $key ] = true; ++$stats['success']; }
			elseif ( 'duplicate' === ( $result['code'] ?? '' ) ) { $seen[ $key ] = true; ++$stats['duplicate']; }
			else { ++$stats['error']; }
		}
		AK_DB::set_import_file_count( $file_id, $stats['success'] );
		return [ 'success' => true, 'file_id' => $file_id, 'stats' => $stats ];
	}

	private static function parse_file( $path, $ext ) {
		if ( 'xlsx' === $ext ) {
			$rows = self::parse_xlsx( $path );
		} elseif ( in_array( $ext, [ 'txt', 'csv' ], true ) ) {
			$rows = self::parse_text( $path, 'csv' === $ext );
		} else {
			return __( 'فرمت فایل پشتیبانی نمی‌شود.', 'esalat-kala' );
		}
		if ( ! is_array( $rows ) ) { return $rows; }
		if ( count( $rows ) > self::MAX_ROWS ) { return __( 'حداکثر ۱۰٬۰۰۰ ردیف در هر فایل مجاز است.', 'esalat-kala' ); }
		$out = [];
		foreach ( $rows as $row ) {
			$serial = trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $row ) );
			if ( '' === $serial ) { continue; }
			if ( ! $out && in_array( strtolower( $serial ), [ 'serial', 'serial number', 'serial_number', 'سریال', 'شماره سریال' ], true ) ) { continue; }
			$out[] = $serial;
		}
		return $out ?: __( 'فایل خالی است یا سریالی در ستون اول یافت نشد.', 'esalat-kala' );
	}

	private static function parse_text( $path, $csv ) {
		$handle = fopen( $path, 'rb' );
		if ( false === $handle ) { return []; }
		try {
			$first = fgets( $handle );
			if ( false === $first ) { return []; }
			rewind( $handle );
			$separator = ',';
			if ( $csv ) {
				$width = 1;
				foreach ( [ ',', ';', "\t" ] as $candidate ) {
					$count = count( str_getcsv( $first, $candidate, '"', '' ) );
					if ( $count > $width ) { $separator = $candidate; $width = $count; }
				}
			}
			$rows = [];
			while ( count( $rows ) <= self::MAX_ROWS ) {
				$row = $csv ? fgetcsv( $handle, 0, $separator, '"', '' ) : fgets( $handle );
				if ( false === $row ) { break; }
				$rows[] = $csv ? ( $row[0] ?? '' ) : $row;
			}
			return $rows;
		} finally { fclose( $handle ); }
	}

	private static function xml_entry( ZipArchive $zip, $name ) {
		$entry = $zip->statName( $name );
		if ( false === $entry || $entry['size'] > self::MAX_XML_BYTES ) { return false; }
		$text = $zip->getFromName( $name, self::MAX_XML_BYTES );
		if ( ! is_string( $text ) || false !== stripos( $text, '<!DOCTYPE' ) || false !== stripos( $text, '<!ENTITY' ) ) { return false; }
		return simplexml_load_string( $text, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
	}

	private static function rich_text( SimpleXMLElement $node ) {
		$text = '';
		foreach ( $node->xpath( './*[local-name()="t"] | ./*[local-name()="r"]/*[local-name()="t"]' ) ?: [] as $part ) {
			$text .= (string) $part;
		}
		return $text;
	}

	private static function parse_xlsx( $path ) {
		if ( ! class_exists( 'ZipArchive' ) || ! function_exists( 'simplexml_load_string' ) ) {
			return __( 'برای خواندن اکسل، افزونه‌های PHP Zip و SimpleXML لازم‌اند. از CSV هم می‌توانید استفاده کنید.', 'esalat-kala' );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path, ZipArchive::CHECKCONS ) ) { return []; }
		try {
			$sheet = self::xml_entry( $zip, 'xl/worksheets/sheet1.xml' );
			if ( ! $sheet ) { return []; }
			$strings_xml = self::xml_entry( $zip, 'xl/sharedStrings.xml' );
			$strings = [];
			if ( $strings_xml ) {
				foreach ( $strings_xml->xpath( './*[local-name()="si"]' ) ?: [] as $si ) { $strings[] = self::rich_text( $si ); }
			}
			$rows = [];
			$cells = $sheet->xpath( '//*[local-name()="sheetData"]/*[local-name()="row"]/*[local-name()="c"]' ) ?: [];
			foreach ( $cells as $cell ) {
				if ( ! preg_match( '/^A[1-9][0-9]*$/D', (string) $cell['r'] ) ) { continue; }
				$type = (string) $cell['t'];
				$value = $cell->xpath( './*[local-name()="v"]' ) ?: [];
				$inline = $cell->xpath( './*[local-name()="is"]' ) ?: [];
				$raw = isset( $value[0] ) ? (string) $value[0] : '';
				$rows[] = 's' === $type ? ( ctype_digit( $raw ) ? ( $strings[ (int) $raw ] ?? '' ) : '' ) : ( 'inlineStr' === $type && isset( $inline[0] ) ? self::rich_text( $inline[0] ) : $raw );
				if ( count( $rows ) > self::MAX_ROWS ) { break; }
			}
			return $rows;
		} finally { $zip->close(); }
	}
}
