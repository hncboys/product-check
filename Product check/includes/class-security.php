<?php
/** Input and upload safeguards. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AK_Security {
	const RATE_LIMIT_TRANSIENT_PREFIX = 'ak_rate_limit_';
	const RATE_LIMIT_REQUESTS = 10;
	const RATE_LIMIT_PERIOD = 60;
	const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;

	public static function sanitize_mobile( $mobile ) {
		if ( ! is_string( $mobile ) || strlen( $mobile ) > 256 ) { return ''; }
		$mobile = strtr( $mobile, [
			'۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
			'٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
		] );
		$mobile = preg_replace( '/[\s\p{Z}\x{200E}\x{200F}\x{061C}().-]+/u', '', $mobile ) ?? '';
		return preg_match( '/^(?:\+98|0098|98|0)?(9[0-9]{9})$/D', $mobile, $match ) ? '+98' . $match[1] : '';
	}

	public static function is_valid_mobile( $mobile ) {
		return is_string( $mobile ) && (bool) preg_match( '/^\+989[0-9]{9}$/D', $mobile );
	}

	public static function sanitize_serial( $serial ) {
		if ( ! is_string( $serial ) && ! is_int( $serial ) ) { return ''; }
		$serial = trim( (string) $serial );
		return self::is_valid_serial( $serial ) && sanitize_text_field( $serial ) === $serial ? $serial : '';
	}

	public static function is_valid_serial( $serial ) {
		return is_string( $serial ) && '' !== $serial && strlen( $serial ) <= 191 && '' !== wp_check_invalid_utf8( $serial ) && ! preg_match( '/[\x00-\x1F\x7F]/', $serial );
	}

	public static function check_rate_limit( $ip = null, $scope = 'check' ) {
		$ip = null === $ip ? self::get_client_ip() : $ip;
		$now = time();
		$retry = self::RATE_LIMIT_PERIOD - ( $now % self::RATE_LIMIT_PERIOD );
		$key = self::RATE_LIMIT_TRANSIENT_PREFIX . substr( wp_hash( $scope . ':' . $ip . ':' . intdiv( $now, self::RATE_LIMIT_PERIOD ) ), 0, 32 );
		$count = (int) get_transient( $key );
		if ( $count >= ( 'report' === $scope ? 4 : self::RATE_LIMIT_REQUESTS ) ) { return false; }
		set_transient( $key, $count + 1, $retry );
		return true;
	}

	public static function get_client_ip() {
		$address = $_SERVER['REMOTE_ADDR'] ?? '';
		return is_string( $address ) && filter_var( $address, FILTER_VALIDATE_IP ) ? $address : '0.0.0.0';
	}

	public static function get_user_agent() {
		$value = $_SERVER['HTTP_USER_AGENT'] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	public static function esc_output( $text, $type = 'html' ) {
		switch ( $type ) {
			case 'attr': return esc_attr( $text );
			case 'url': return esc_url( $text );
			case 'js': return esc_js( $text );
			default: return esc_html( $text );
		}
	}

	public static function validate_file_upload( $file, $allowed = [ 'txt', 'csv', 'xlsx' ] ) {
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return [ 'valid' => false, 'error' => __( 'بارگذاری فایل کامل نشد. دوباره فایل را انتخاب کنید.', 'esalat-kala' ) ];
		}
		$size = filesize( $file['tmp_name'] );
		if ( ! $size || $size > self::MAX_UPLOAD_BYTES ) { return [ 'valid' => false, 'error' => __( 'فایل باید غیرخالی و حداکثر ۲ مگابایت باشد.', 'esalat-kala' ) ]; }
		$ext = strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, $allowed, true ) ) { return [ 'valid' => false, 'error' => __( 'فرمت فایل مجاز نیست.', 'esalat-kala' ) ]; }
		return [ 'valid' => true, 'ext' => $ext ];
	}

	public static function validate_image_upload( $file ) {
		if ( is_array( $file ) && UPLOAD_ERR_NO_FILE === ( $file['error'] ?? null ) ) { return [ 'valid' => true, 'empty' => true ]; }
		$expected = [ 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'png'=>'image/png', 'webp'=>'image/webp' ];
		$result = self::validate_file_upload( $file, array_keys( $expected ) );
		if ( ! $result['valid'] ) { return $result; }
		$detected = wp_get_image_mime( $file['tmp_name'] );
		if ( $expected[ $result['ext'] ] !== $detected ) { return [ 'valid' => false, 'error' => __( 'محتوای فایل با فرمت تصویر مطابقت ندارد.', 'esalat-kala' ) ]; }
		return [ 'valid' => true, 'ext' => 'jpeg' === $result['ext'] ? 'jpg' : $result['ext'] ];
	}
}
