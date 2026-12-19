<?php
/** Public verification and user-initiated reports. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AK_Frontend {
	private static $instance = null;

	public static function get_instance() {
		return self::$instance ?? ( self::$instance = new self() );
	}

	public function __construct() {
		add_shortcode( 'esalat_kala', [ $this, 'render_form' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		foreach ( [ 'ak_check_serial' => 'ajax_check_serial', 'ak_submit_report' => 'ajax_submit_report' ] as $action => $handler ) {
			add_action( 'wp_ajax_' . $action, [ $this, $handler ] );
			add_action( 'wp_ajax_nopriv_' . $action, [ $this, $handler ] );
		}
	}

	public function enqueue_scripts() {
		wp_enqueue_style( 'ak-frontend-css', AK_ASSETS_URL . 'css/frontend.css', [], AK_VERSION );
		wp_enqueue_script( 'ak-frontend-js', AK_ASSETS_URL . 'js/frontend.js', [], AK_VERSION, true );
		wp_localize_script( 'ak-frontend-js', 'akFrontend', [ 'ajax_url' => admin_url( 'admin-ajax.php' ) ] );
	}

	public function render_form( $atts = [] ) {
		$id = wp_unique_id( 'ak-form-' );
		ob_start();
		?>
		<div class="ak-form-wrapper" dir="rtl">
			<form class="ak-check-form" method="post">
				<div class="ak-form-group">
					<label for="<?php echo esc_attr( $id . '-mobile' ); ?>"><?php esc_html_e( 'شماره موبایل', 'esalat-kala' ); ?></label>
					<input type="tel" id="<?php echo esc_attr( $id . '-mobile' ); ?>" name="mobile" class="ak-form-input" placeholder="0912…" autocomplete="tel" inputmode="tel" dir="ltr" maxlength="48" required>
				</div>
				<div class="ak-form-group">
					<label for="<?php echo esc_attr( $id . '-serial' ); ?>"><?php esc_html_e( 'سریال محصول', 'esalat-kala' ); ?></label>
					<input type="text" id="<?php echo esc_attr( $id . '-serial' ); ?>" name="serial" class="ak-form-input" dir="auto" autocapitalize="off" autocomplete="off" spellcheck="false" maxlength="191" required>
				</div>
				<p class="ak-form-hint"><?php esc_html_e( 'شماره موبایل فقط هنگام ارسال گزارش ذخیره می‌شود تا امکان پیگیری فراهم باشد.', 'esalat-kala' ); ?></p>
				<button type="submit" class="ak-submit-btn"><?php esc_html_e( 'استعلام اصالت', 'esalat-kala' ); ?></button>
				<?php wp_nonce_field( 'ak_frontend_nonce', 'nonce', false ); ?>
				<noscript><p><?php esc_html_e( 'برای استعلام، جاوااسکریپت مرورگر را فعال کنید.', 'esalat-kala' ); ?></p></noscript>
			</form>
			<div class="ak-result" aria-live="polite" aria-atomic="false" tabindex="-1" hidden></div>
		</div>
		<?php
		return ob_get_clean();
	}

	private function verify_request( $scope ) {
		nocache_headers();
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_send_json_error( [ 'message' => __( 'روش ارسال درخواست معتبر نیست.', 'esalat-kala' ) ], 405 );
		}
		$nonce = $this->input( 'nonce', 64 );
		if ( ! wp_verify_nonce( $nonce, 'ak_frontend_nonce' ) ) {
			wp_send_json_error( [ 'message' => __( 'اعتبار فرم تمام شده است. صفحه را تازه‌سازی کنید.', 'esalat-kala' ) ], 403 );
		}
		if ( ! AK_Security::check_rate_limit( null, $scope ) ) {
			if ( ! headers_sent() ) { header( 'Retry-After: 60' ); }
			wp_send_json_error( [ 'message' => __( 'تعداد درخواست‌ها زیاد است. یک دقیقه دیگر دوباره تلاش کنید.', 'esalat-kala' ) ], 429 );
		}
	}

	private function input( $key, $length ) {
		$v = $_POST[ $key ] ?? '';
		return is_string( $v ) && strlen( $v ) <= $length ? wp_unslash( $v ) : '';
	}

	private function get_fields() {
		$mobile = AK_Security::sanitize_mobile( $this->input( 'mobile', 256 ) );
		$serial = AK_Security::sanitize_serial( $this->input( 'serial', 768 ) );
		if ( ! AK_Security::is_valid_mobile( $mobile ) || ! AK_Security::is_valid_serial( $serial ) ) {
			wp_send_json_error( [ 'message' => __( 'شماره موبایل ایران و سریال روی محصول را به‌درستی وارد کنید.', 'esalat-kala' ) ], 400 );
		}
		return [ $mobile, $serial ];
	}

	public function ajax_check_serial() {
		$this->verify_request( 'check' );
		[ , $serial ] = $this->get_fields();
		$data = AK_DB::check_serial( $serial );
		$settings = (array) get_option( 'ak_settings', [] );
		if ( false === $data ) { $this->unavailable(); }
		if ( null === $data ) {
			wp_send_json_success( [
				'status' => 'invalid',
				'message' => $settings['invalid_message'] ?? __( 'این سریال در سامانه پیدا نشد.', 'esalat-kala' ),
				'show_report' => true,
			] );
		}
		if ( ! AK_DB::update_serial_check( $serial ) ) { $this->unavailable(); }
		$data = AK_DB::check_serial( $serial );
		if ( ! is_array( $data ) ) { $this->unavailable(); }
		$blacklisted = (bool) (int) $data['is_blacklisted'];
		$date = empty( $data['last_checked_at'] ) ? '-' : mysql2date( 'Y-m-d H:i:s', $data['last_checked_at'] );
		wp_send_json_success( [
			'status' => $blacklisted ? 'blacklisted' : 'valid',
			'message' => $blacklisted
				? ( $settings['blacklisted_message'] ?? __( 'برای بررسی این سریال با پشتیبانی تماس بگیرید.', 'esalat-kala' ) )
				: ( $settings['valid_message'] ?? __( 'این سریال معتبر است.', 'esalat-kala' ) ),
			'query_count' => (int) $data['query_count'],
			'last_checked_at' => $date,
		] );
	}

	public function ajax_submit_report() {
		$this->verify_request( 'report' );
		[ $mobile, $serial ] = $this->get_fields();
		$message = sanitize_textarea_field( $this->input( 'message', 4096 ) );
		$relative = '';
		if ( isset( $_FILES['image'] ) ) {
			$file = $_FILES['image'];
			$validation = AK_Security::validate_image_upload( $file );
			if ( ! $validation['valid'] ) { wp_send_json_error( [ 'message' => $validation['error'] ], 400 ); }
			if ( empty( $validation['empty'] ) ) {
				$relative = $this->save_report_image( $file, $validation['ext'] );
				if ( ! $relative ) { $this->unavailable(); }
			}
		}
		if ( '' === $message && '' === $relative ) {
			wp_send_json_error( [ 'message' => __( 'برای ثبت گزارش، توضیح یا تصویر محصول را اضافه کنید.', 'esalat-kala' ) ], 400 );
		}
		if ( ! AK_DB::add_report( $mobile, $serial, $message, $relative ) ) {
			if ( $relative ) { $upload = wp_upload_dir(); wp_delete_file( trailingslashit( $upload['basedir'] ) . $relative ); }
			$this->unavailable();
		}
		wp_send_json_success( [ 'message' => __( 'گزارش شما ثبت شد.', 'esalat-kala' ) ] );
	}

	private function unavailable() {
		wp_send_json_error( [ 'message' => __( 'انجام درخواست ممکن نشد. کمی بعد دوباره امتحان کنید.', 'esalat-kala' ) ], 503 );
	}

	private function save_report_image( $file, $ext ) {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) { return ''; }
		$dir = trailingslashit( $upload['basedir'] ) . 'esalat-kala/';
		if ( ! wp_mkdir_p( $dir ) ) { return ''; }
		$name = 'report-' . wp_generate_uuid4() . '.' . $ext;
		// Cap pixel dimensions before decoding; re-encode so file contents are an image.
		$size = wp_getimagesize( $file['tmp_name'] );
		if ( ! $size || $size[0] * $size[1] > 16000000 ) { return ''; }
		$editor = wp_get_image_editor( $file['tmp_name'] );
		if ( is_wp_error( $editor ) ) { return ''; }
		$editor->maybe_exif_rotate();
		if ( max( $size[0], $size[1] ) > 1600 ) {
			$resized = $editor->resize( 1600, 1600, false );
			if ( is_wp_error( $resized ) ) { return ''; }
		}
		$mime = [ 'jpg'=>'image/jpeg', 'png'=>'image/png', 'webp'=>'image/webp' ][ $ext ];
		$saved = $editor->save( $dir . $name, $mime );
		return is_wp_error( $saved ) ? '' : 'esalat-kala/' . $name;
	}
}
