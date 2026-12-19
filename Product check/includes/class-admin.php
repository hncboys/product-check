<?php
/**
 * Admin class for managing plugin settings, serials, and imports
 * @author SG
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AK_Admin {
	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'wp_ajax_ak_add_serial', [ $this, 'ajax_add_serial' ] );
		add_action( 'wp_ajax_ak_import_file', [ $this, 'ajax_import_file' ] );
		add_action( 'wp_ajax_ak_delete_import_file', [ $this, 'ajax_delete_import_file' ] );
		add_action( 'wp_ajax_ak_delete_serial', [ $this, 'ajax_delete_serial' ] );
		add_action( 'wp_ajax_ak_bulk_action', [ $this, 'ajax_bulk_action' ] );
		add_action( 'wp_ajax_ak_save_settings', [ $this, 'ajax_save_settings' ] );
		add_action( 'wp_ajax_ak_load_tab', [ $this, 'ajax_load_tab' ] );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'Product Authenticity', 'esalat-kala' ),
			__( 'Product Authenticity', 'esalat-kala' ),
			'manage_options',
			'esalat-kala',
			[ $this, 'render_admin_page' ],
			'dashicons-shield-alt',
			25
		);
	}

	/**
	 * Enqueue admin scripts
	 */
	public function enqueue_scripts( $hook ) {
		if ( strpos( $hook, 'esalat-kala' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'ak-admin-css',
			AK_ASSETS_URL . 'css/admin.css',
			[],
			AK_VERSION
		);

		wp_enqueue_script(
			'ak-admin-js',
			AK_ASSETS_URL . 'js/admin.js',
			[ 'jquery' ],
			AK_VERSION,
			true
		);

		$nonce = wp_create_nonce( 'ak_admin_nonce' );

		wp_localize_script(
			'ak-admin-js',
			'akAdmin',
			[
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => $nonce,
			]
		);
	}

	/**
	 * Render admin page
	 */
	public function render_admin_page() {
		$current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'serials';

		?>
		<div class="wrap ak-admin-wrap">
			<h1><?php esc_html_e( 'Product Authenticity', 'esalat-kala' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="?page=esalat-kala&tab=serials" class="nav-tab <?php echo 'serials' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Serials', 'esalat-kala' ); ?>
				</a>
				<a href="?page=esalat-kala&tab=settings" class="nav-tab <?php echo 'settings' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'esalat-kala' ); ?>
				</a>
				<a href="?page=esalat-kala&tab=reports" class="nav-tab <?php echo 'reports' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Reports', 'esalat-kala' ); ?>
				</a>
				<a href="?page=esalat-kala&tab=details" class="nav-tab <?php echo 'details' === $current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'جزئیات افزونه', 'esalat-kala' ); ?>
				</a>
			</nav>

			<div class="tab-content">
				<?php
				if ( 'settings' === $current_tab ) {
					$this->render_settings_tab();
				} elseif ( 'details' === $current_tab ) {
					$this->render_details_tab();
				} elseif ( 'reports' === $current_tab ) {
					$this->render_reports_tab();
				} else {
					$this->render_serials_tab();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render serials tab
	 */
	private function render_details_tab() {
		?>
		<section class="ak-form-card">
			<h2><?php esc_html_e( 'Product check | اصالت کالا', 'esalat-kala' ); ?></h2>
			<p><?php esc_html_e( 'برای استعلام سریال محصولات ثبت‌شده، مدیریت فهرست سیاه و دریافت گزارش کاربران.', 'esalat-kala' ); ?></p>
			<ul class="ul-disc">
				<li><?php esc_html_e( 'ثبت تکی و ورود گروهی از فایل TXT، CSV یا XLSX.', 'esalat-kala' ); ?></li>
				<li><?php esc_html_e( 'استعلام با شمارهٔ موبایل ایران و سریال، به‌همراه شمارش و زمان مراجعه.', 'esalat-kala' ); ?></li>
				<li><?php esc_html_e( 'ارسال داوطلبانهٔ گزارش با توضیح یا تصویر محصول.', 'esalat-kala' ); ?></li>
				<li><?php esc_html_e( 'نمایش فرم با بلوک شورت‌کد یا ابزارک «استعلام اصالت کالا» در المنتور.', 'esalat-kala' ); ?> <code>[esalat_kala]</code></li>
			</ul>
			<p><?php esc_html_e( 'نسخه:', 'esalat-kala' ); ?> <code><?php echo esc_html( AK_VERSION ); ?></code></p>
			<p><a href="<?php echo esc_url( AK_PRODUCT_URL ); ?>"><?php esc_html_e( 'دیدن خانهٔ افزونه', 'esalat-kala' ); ?></a>
			<?php esc_html_e( ' | توسعه‌دهنده:', 'esalat-kala' ); ?>
			<a href="https://saeedgholami.ir">SaeedGholami.ir</a></p>
		</section>
		<?php
	}

	private function render_serials_tab() {
		$page = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$per_page = 20;
		$blacklist_only = isset( $_GET['blacklist_only'] ) ? true : false;
		$search = isset( $_GET['search'] ) ? sanitize_text_field( wp_unslash( $_GET['search'] ) ) : '';

		$serials = AK_DB::get_serials( $page, $per_page, $blacklist_only, $search );
		$total = AK_DB::count_serials( $blacklist_only, $search );
		$total_pages = ceil( $total / $per_page );
		?>

		<div class="ak-serials-section">
			<h2><?php esc_html_e( 'مدیریت Serials', 'esalat-kala' ); ?></h2>

			<!-- Add Single Serial -->
			<div class="ak-card">
				<h3><?php esc_html_e( 'Add Serial', 'esalat-kala' ); ?></h3>
				<form id="ak-add-serial-form" class="ak-form">
					<div class="ak-form-group">
						<label for="ak-new-serial"><?php esc_html_e( 'Serial:', 'esalat-kala' ); ?></label>
						<input
							type="text"
							id="ak-new-serial"
							name="serial"
							class="ak-form-input"
							required
						/>
					</div>
					<div class="ak-form-group">
						<label for="ak-new-notes"><?php esc_html_e( 'Notes (Optional):', 'esalat-kala' ); ?></label>
						<textarea
							id="ak-new-notes"
							name="notes"
							class="ak-form-input"
							rows="3"
						></textarea>
					</div>
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'افزودن', 'esalat-kala' ); ?>
					</button>
					<span class="ak-form-message" id="ak-add-serial-message"></span>
				</form>
			</div>

			<!-- Import File -->
			<div class="ak-card">
				<h3><?php esc_html_e( 'Import from File', 'esalat-kala' ); ?></h3>
				<form id="ak-import-form" class="ak-form" enctype="multipart/form-data">
					<div class="ak-form-group">
						<label for="ak-import-file"><?php esc_html_e( 'File (txt, csv, xlsx):', 'esalat-kala' ); ?></label>
						<input
							type="file"
							id="ak-import-file"
							name="file"
							class="ak-form-input"
							accept=".txt,.csv,.xlsx"
							required
						/>
					</div>
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'ایمپورت', 'esalat-kala' ); ?>
					</button>
					<span class="ak-form-message" id="ak-import-message"></span>
				</form>
			</div>

			<!-- Import Files List -->
			<div class="ak-card">
				<h3><?php esc_html_e( 'Imported Files', 'esalat-kala' ); ?></h3>
				<?php $this->render_import_files_list(); ?>
			</div>

			<!-- Serials List -->
			<div class="ak-card">
				<h3><?php esc_html_e( 'لیست Serials', 'esalat-kala' ); ?></h3>

				<div class="ak-filters">
					<form method="get" action="">
						<input type="hidden" name="page" value="esalat-kala" />
						<input type="hidden" name="tab" value="serials" />

						<input
							type="text"
							name="search"
							value="<?php echo esc_attr( $search ); ?>"
							placeholder="<?php esc_attr_e( 'Search serials...', 'esalat-kala' ); ?>"
							class="ak-form-input"
						/>

						<label>
							<input type="checkbox" name="blacklist_only" <?php checked( $blacklist_only ); ?> />
							<?php esc_html_e( 'Blacklist Only', 'esalat-kala' ); ?>
						</label>

						<button type="submit" class="button">
							<?php esc_html_e( 'جستجو', 'esalat-kala' ); ?>
						</button>
					</form>
				</div>

				<?php if ( empty( $serials ) ) : ?>
					<p><?php esc_html_e( 'No serials found.', 'esalat-kala' ); ?></p>
				<?php else : ?>
					<form id="ak-serials-form" method="post">
						<div class="ak-bulk-actions">
							<select name="bulk_action" id="ak-bulk-action">
								<option value=""><?php esc_html_e( 'Bulk Action', 'esalat-kala' ); ?></option>
								<option value="delete"><?php esc_html_e( 'حذف', 'esalat-kala' ); ?></option>
								<option value="blacklist"><?php esc_html_e( 'Add to Blacklist', 'esalat-kala' ); ?></option>
								<option value="whitelist"><?php esc_html_e( 'Remove from Blacklist', 'esalat-kala' ); ?></option>
							</select>
							<button type="button" class="button" id="ak-apply-bulk">
								<?php esc_html_e( 'اعمال', 'esalat-kala' ); ?>
							</button>
						</div>

						<table class="wp-list-table widefat fixed striped">
							<thead>
								<tr>
									<th width="40"><input type="checkbox" id="ak-select-all" /></th>
									<th><?php esc_html_e( 'سریال', 'esalat-kala' ); ?></th>
									<th width="100"><?php esc_html_e( 'وضعیت', 'esalat-kala' ); ?></th>
									<th width="100"><?php esc_html_e( 'Query Count', 'esalat-kala' ); ?></th>
									<th width="150"><?php esc_html_e( 'Last Query', 'esalat-kala' ); ?></th>
									<th width="100"><?php esc_html_e( 'منبع', 'esalat-kala' ); ?></th>
									<th width="100"><?php esc_html_e( 'عملیات', 'esalat-kala' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $serials as $serial ) : ?>
									<tr class="<?php echo (int) $serial->query_count > 2 ? 'ak-warn-high-count' : ''; ?>">
										<td><input type="checkbox" class="ak-serial-check" value="<?php echo esc_attr( $serial->serial ); ?>" /></td>
										<td><strong><?php echo esc_html( $serial->serial ); ?></strong></td>
										<td>
											<?php
											if ( $serial->is_blacklisted ) {
												echo '<span class="ak-badge ak-badge-danger">' . esc_html__( 'Blacklist', 'esalat-kala' ) . '</span>';
											} else {
												echo '<span class="ak-badge ak-badge-success">' . esc_html__( 'Valid', 'esalat-kala' ) . '</span>';
											}
											?>
										</td>
										<td><?php echo esc_html( (int) $serial->query_count ); ?></td>
										<td>
											<?php
											if ( $serial->last_checked_at ) {
												echo esc_html( mysql2date( 'Y-m-d H:i', $serial->last_checked_at ) );
											} else {
												echo '-';
											}
											?>
										</td>
										<td>
											<?php
											if ( $serial->source_file_id ) {
												global $wpdb;
												$file = $wpdb->get_row( $wpdb->prepare( "SELECT original_name FROM {$wpdb->prefix}ak_import_files WHERE id = %d", $serial->source_file_id ) );
												echo esc_html( $file ? $file->original_name : '-' );
											} else {
												echo esc_html__( 'Manual', 'esalat-kala' );
											}
											?>
										</td>
										<td>
											<button type="button" class="button button-small ak-delete-serial" data-serial="<?php echo esc_attr( $serial->serial ); ?>">
												<?php esc_html_e( 'حذف', 'esalat-kala' ); ?>
											</button>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</form>

					<!-- Pagination -->
					<?php if ( $total_pages > 1 ) : ?>
						<div class="tablenav bottom">
							<div class="tablenav-pages">
								<?php
								$base = add_query_arg( [ 'paged' => '%#%' ] );
								echo wp_kses_post( paginate_links( [
									'base'    => $base,
									'format'  => '',
									'prev_text' => '&laquo;',
									'next_text' => '&raquo;',
									'total'   => $total_pages,
									'current' => $page,
								] ) );
								?>
							</div>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render import files list
	 */
	private function render_import_files_list() {
		$files = AK_DB::get_import_files();

		if ( empty( $files ) ) {
			echo '<p>' . esc_html__( 'No imported files exist.', 'esalat-kala' ) . '</p>';
			return;
		}

		?>
		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'File Name', 'esalat-kala' ); ?></th>
					<th width="100"><?php esc_html_e( 'نوع', 'esalat-kala' ); ?></th>
					<th width="100"><?php esc_html_e( 'Serial Count', 'esalat-kala' ); ?></th>
					<th width="150"><?php esc_html_e( 'Upload Date', 'esalat-kala' ); ?></th>
					<th width="100"><?php esc_html_e( 'عملیات', 'esalat-kala' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $files as $file ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $file->original_name ); ?></strong></td>
						<td><?php echo esc_html( strtoupper( $file->file_type ) ); ?></td>
						<td><?php echo esc_html( (int) $file->serials_count ); ?></td>
						<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $file->uploaded_at ) ); ?></td>
						<td>
							<button type="button" class="button button-small ak-delete-import-file" data-file-id="<?php echo esc_attr( (int) $file->id ); ?>">
								<?php esc_html_e( 'حذف', 'esalat-kala' ); ?>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render settings tab
	 */
	private function render_settings_tab() {
		$settings = get_option( 'ak_settings', [] );
		?>

		<div class="ak-settings-section">
			<h2><?php esc_html_e( 'Settings', 'esalat-kala' ); ?></h2>

			<div class="ak-card">
				<form id="ak-settings-form" class="ak-form">
					<div class="ak-form-group">
						<label for="ak-valid-message"><?php esc_html_e( 'پیام کد Valid:', 'esalat-kala' ); ?></label>
						<textarea
							id="ak-valid-message"
							name="valid_message"
							class="ak-form-input"
							rows="3"
						><?php echo isset( $settings['valid_message'] ) ? esc_textarea( $settings['valid_message'] ) : ''; ?></textarea>
					</div>

					<div class="ak-form-group">
						<label for="ak-invalid-message"><?php esc_html_e( 'پیام کد ناValid:', 'esalat-kala' ); ?></label>
						<textarea
							id="ak-invalid-message"
							name="invalid_message"
							class="ak-form-input"
							rows="3"
						><?php echo isset( $settings['invalid_message'] ) ? esc_textarea( $settings['invalid_message'] ) : ''; ?></textarea>
					</div>

					<div class="ak-form-group">
						<label for="ak-blacklist-message"><?php esc_html_e( 'پیام Blacklist:', 'esalat-kala' ); ?></label>
						<textarea
							id="ak-blacklist-message"
							name="blacklisted_message"
							class="ak-form-input"
							rows="3"
						><?php echo isset( $settings['blacklisted_message'] ) ? esc_textarea( $settings['blacklisted_message'] ) : ''; ?></textarea>
					</div>

					<div class="ak-form-group">
						<label for="ak-auto-blacklist"><?php esc_html_e( 'افزودن خودکار به Blacklist بعد از n استعلام (0 = غیرفعال):', 'esalat-kala' ); ?></label>
						<input
							type="number"
							id="ak-auto-blacklist"
							name="auto_blacklist_after"
							class="ak-form-input"
							value="<?php echo isset( $settings['auto_blacklist_after'] ) ? (int) $settings['auto_blacklist_after'] : '0'; ?>"
							min="0"
						/>
					</div>

					<div class="ak-form-group">
						<h4><?php esc_html_e( 'شورتکد', 'esalat-kala' ); ?></h4>
						<code>[esalat_kala]</code>
					</div>

					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'ذخیره Settings', 'esalat-kala' ); ?>
					</button>
					<span class="ak-form-message" id="ak-settings-message"></span>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Render reports tab
	 */
	private function render_reports_tab() {
		$page = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$per_page = 20;

		$reports = AK_DB::get_reports( $page, $per_page );
		$total = AK_DB::count_reports();
		$total_pages = ceil( $total / $per_page );
		?>

		<div class="ak-reports-section">
			<h2><?php esc_html_e( 'Reportsی کاربران', 'esalat-kala' ); ?></h2>

			<?php if ( empty( $reports ) ) : ?>
				<p><?php esc_html_e( 'No reports exist.', 'esalat-kala' ); ?></p>
			<?php else : ?>
				<div class="ak-card">
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Mobile Number', 'esalat-kala' ); ?></th>
								<th><?php esc_html_e( 'سریال', 'esalat-kala' ); ?></th>
								<th><?php esc_html_e( 'پیام', 'esalat-kala' ); ?></th>
								<th width="100"><?php esc_html_e( 'تصویر', 'esalat-kala' ); ?></th>
								<th width="150"><?php esc_html_e( 'تاریخ', 'esalat-kala' ); ?></th>
								<th width="100"><?php esc_html_e( 'IP', 'esalat-kala' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $reports as $report ) : ?>
								<tr>
									<td><?php echo esc_html( $report->mobile ); ?></td>
									<td><?php echo esc_html( $report->serial ); ?></td>
									<td><?php echo wp_kses_post( $report->message ); ?></td>
									<td>
										<?php
										if ( $report->image_url ) {
											$upload_dir = wp_upload_dir();
											$image_path = ltrim( $report->image_url, '/' );
											$image_url = $upload_dir['baseurl'] . '/' . $image_path;
											echo '<a href="' . esc_url( $image_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View', 'esalat-kala' ) . '</a>';
										} else {
											echo '-';
										}
										?>
									</td>
									<td><?php echo esc_html( mysql2date( 'Y-m-d H:i', $report->created_at ) ); ?></td>
									<td><?php echo esc_html( $report->ip ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<!-- Pagination -->
				<?php if ( $total_pages > 1 ) : ?>
					<div class="tablenav bottom">
						<div class="tablenav-pages">
							<?php
							// Build pagination base using the plugin admin page URL so links
							// are valid when this tab is loaded via AJAX (avoid admin-ajax.php bases)
							$base = add_query_arg(
								[ 'page' => 'esalat-kala', 'tab' => 'reports', 'paged' => '%#%' ],
								admin_url( 'admin.php' )
							);

							echo wp_kses_post( paginate_links( [
								'base'      => $base,
								'format'    => '',
								'prev_text' => '&laquo;',
								'next_text' => '&raquo;',
								'total'     => $total_pages,
								'current'   => $page,
							] ) );
							?>
						</div>
					</div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * AJAX: Add serial
	 */
	public function ajax_add_serial() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$serial = isset( $_POST['serial'] ) ? sanitize_text_field( wp_unslash( $_POST['serial'] ) ) : '';
		$notes = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( empty( $serial ) ) {
			wp_send_json_error( [ 'message' => __( 'Serial is empty.', 'esalat-kala' ) ] );
		}

		$result = AK_DB::add_serial( $serial, $notes );

		if ( $result['success'] ) {
			wp_send_json_success( [ 'message' => __( 'سریال با موفقیت افزوده شد.', 'esalat-kala' ) ] );
		} else {
			wp_send_json_error( [ 'message' => $result['error'] ] );
		}
	}

	/**
	 * AJAX: Import file
	 */
	public function ajax_import_file() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		if ( empty( $_FILES['file'] ) ) {
			wp_send_json_error( [ 'message' => __( 'فایلی انتخاب نشده است.', 'esalat-kala' ) ] );
		}

		$result = AK_Importer::import_file( $_FILES['file'] );

		if ( $result['success'] ) {
			$message = sprintf(
				__( 'ایمپورت موفق: %d سریال افزوده شد، %d تکراری، %d خطا', 'esalat-kala' ),
				$result['stats']['success'],
				$result['stats']['duplicate'],
				$result['stats']['error']
			);

			wp_send_json_success( [ 'message' => $message ] );
		} else {
			wp_send_json_error( [ 'message' => $result['error'] ] );
		}
	}

	/**
	 * AJAX: Delete import file
	 */
	public function ajax_delete_import_file() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$file_id = isset( $_POST['file_id'] ) ? (int) $_POST['file_id'] : 0;

		if ( $file_id <= 0 ) {
			wp_send_json_error( [ 'message' => __( 'شناسه فایل ناValid است.', 'esalat-kala' ) ] );
		}

		if ( AK_DB::delete_import_file( $file_id ) ) {
			wp_send_json_success( [ 'message' => __( 'فایل و Serialsی وابسته حذف شدند.', 'esalat-kala' ) ] );
		} else {
			wp_send_json_error( [ 'message' => __( 'Error deleting file.', 'esalat-kala' ) ] );
		}
	}

	/**
	 * AJAX: Delete serial
	 */
	public function ajax_delete_serial() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$serial = isset( $_POST['serial'] ) ? sanitize_text_field( wp_unslash( $_POST['serial'] ) ) : '';

		if ( empty( $serial ) ) {
			wp_send_json_error( [ 'message' => __( 'سریال ناValid است.', 'esalat-kala' ) ] );
		}

		if ( AK_DB::delete_serial( $serial ) ) {
			wp_send_json_success( [ 'message' => __( 'Serial deleted.', 'esalat-kala' ) ] );
		} else {
			wp_send_json_error( [ 'message' => __( 'Error deleting serial.', 'esalat-kala' ) ] );
		}
	}

	/**
	 * AJAX: Bulk action
	 */
	public function ajax_bulk_action() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$action = isset( $_POST['action_type'] ) ? sanitize_key( $_POST['action_type'] ) : '';
		$serials = isset( $_POST['serials'] ) ? (array) wp_unslash( $_POST['serials'] ) : [];

		if ( empty( $action ) || empty( $serials ) ) {
			wp_send_json_error( [ 'message' => __( 'داده‌های ناValid.', 'esalat-kala' ) ] );
		}

		// Sanitize serials
		$serials = array_map( 'sanitize_text_field', $serials );

		if ( 'delete' === $action ) {
			AK_DB::delete_serials( $serials );
			wp_send_json_success( [ 'message' => __( 'Serials حذف شدند.', 'esalat-kala' ) ] );
		} elseif ( 'blacklist' === $action ) {
			AK_DB::update_blacklist_status( $serials, true );
			wp_send_json_success( [ 'message' => __( 'Serials به Blacklist افزوده شدند.', 'esalat-kala' ) ] );
		} elseif ( 'whitelist' === $action ) {
			AK_DB::update_blacklist_status( $serials, false );
			wp_send_json_success( [ 'message' => __( 'Serials از Blacklist خارج شدند.', 'esalat-kala' ) ] );
		}

		wp_send_json_error( [ 'message' => __( 'عمل نامعلوم.', 'esalat-kala' ) ] );
	}

	/**
	 * AJAX: Save settings
	 */
	public function ajax_save_settings() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$settings = [
			'valid_message'       => isset( $_POST['valid_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['valid_message'] ) ) : '',
			'invalid_message'     => isset( $_POST['invalid_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['invalid_message'] ) ) : '',
			'blacklisted_message' => isset( $_POST['blacklisted_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['blacklisted_message'] ) ) : '',
			'auto_blacklist_after' => isset( $_POST['auto_blacklist_after'] ) ? max( 0, (int) $_POST['auto_blacklist_after'] ) : 0,
		];

		update_option( 'ak_settings', array_merge( (array) get_option( 'ak_settings', [] ), $settings ) );

		wp_send_json_success( [ 'message' => __( 'Settings ذخیره شدند.', 'esalat-kala' ) ] );
	}

	/**
	 * AJAX: Load admin tab content (used by AJAX tab switching and pagination)
	 */
	public function ajax_load_tab() {
		check_ajax_referer( 'ak_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( [ 'message' => __( 'Access denied.', 'esalat-kala' ) ], 403 );
		}

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'serials';
		// Allow AJAX caller to request a specific page
		if ( isset( $_POST['paged'] ) ) {
			$_GET['paged'] = max( 1, (int) $_POST['paged'] );
		}

		ob_start();
		switch ( $tab ) {
			case 'settings':
				$this->render_settings_tab();
				break;
			case 'details':
				$this->render_details_tab();
				break;
			case 'reports':
				$this->render_reports_tab();
				break;
			case 'serials':
			default:
				$this->render_serials_tab();
				break;
		}

		$html = ob_get_clean();

		wp_send_json_success( [ 'html' => $html ] );
	}
}

