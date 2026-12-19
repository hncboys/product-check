/**
 * Admin JavaScript for Asalat Kala Plugin
 * Improved with AJAX tab switching without page refresh
 */

jQuery(document).ready(function ($) {
	// ============ TAB SWITCHING WITH AJAX ============
	$(document).on('click', '.nav-tab', function (e) {
		e.preventDefault();

		const $tab = $(this);
		const url = $tab.attr('href');

		// Extract tab name from URL
		const tab = new URLSearchParams(new URL(url, window.location.origin).search).get('tab') || 'serials';

		// Update active tab UI
		$('.nav-tab').removeClass('nav-tab-active');
		$tab.addClass('nav-tab-active');

		// Show loading state
		$('.tab-content').html('<div class="ak-loading"><p>درحال بارگذاری...</p></div>');

		// Load tab content via AJAX
		$.ajax({
			url: akAdmin.ajax_url,
			type: 'POST',
			dataType: 'json',
			data: {
				action: 'ak_load_tab',
				nonce: akAdmin.nonce,
				tab: tab,
			},
			success: function (response) {
				if (response.success) {
					$('.tab-content').html(response.data.html);
					// Update browser history without reload
					window.history.pushState({ tab: tab }, '', url);
					// Re-bind event handlers for new content
					rebindEventHandlers();
				} else {
					showMessage($('.tab-content'), response.data.message || 'خطا در بارگذاری', 'error');
				}
			},
			error: function () {
				$('.tab-content').html('<div class="ak-error"><p>خطا در ارتباط با سرور</p></div>');
			},
		});
	});

	// ============ RE-BIND EVENT HANDLERS ============
	function rebindEventHandlers() {
		// Re-bind form submissions
		bindAddSerialForm();
		bindImportForm();
		bindDeleteButtons();
		bindBulkActions();
		bindSettingsForm();
		bindPagination();
	}

	// ============ AJAX PAGINATION ============
	function bindPagination() {
		// Intercept pagination links inside tab-content
		$(document).off('click', '.tab-content .tablenav a').on('click', '.tab-content .tablenav a', function (e) {
			e.preventDefault();
			const href = $(this).attr('href');
			if (!href) return;

			let paged = 1;
			try {
				const url = new URL(href, window.location.origin);
				paged = url.searchParams.get('paged') || url.searchParams.get('page') || 1;
			} catch (err) {
				return;
			}

			// Determine current tab from active nav or URL
			let tab = 'serials';
			const $active = $('.nav-tab.nav-tab-active');
			if ($active.length) {
				const aHref = $active.attr('href');
				try {
					const u = new URL(aHref, window.location.origin);
					tab = new URLSearchParams(u.search).get('tab') || tab;
				} catch (e) {}
			}

			$('.tab-content').html('<div class="ak-loading"><p>درحال بارگذاری...</p></div>');

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_load_tab',
					nonce: akAdmin.nonce,
					tab: tab,
					paged: paged,
				},
				success: function (response) {
					if (response.success) {
						$('.tab-content').html(response.data.html);
						// Update browser history to the clicked link
						try { window.history.pushState({}, '', href); } catch (e) {}
						rebindEventHandlers();
					} else {
						showMessage($('.tab-content'), response.data.message || 'خطا در بارگذاری', 'error');
					}
				},
				error: function () {
					$('.tab-content').html('<div class="ak-error"><p>خطا در ارتباط با سرور</p></div>');
				},
			});
		});
	}

	// ============ ADD SERIAL FORM ============
	function bindAddSerialForm() {
		$('#ak-add-serial-form').off('submit').on('submit', function (e) {
			e.preventDefault();

			const $form = $(this);
			const $button = $form.find('button[type="submit"]');
			const $message = $('#ak-add-serial-message');

			$button.prop('disabled', true);

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_add_serial',
					nonce: akAdmin.nonce,
					serial: $form.find('input[name="serial"]').val(),
					notes: $form.find('textarea[name="notes"]').val(),
				},
				success: function (response) {
					if (response.success) {
						showMessage($message, response.data.message, 'success');
						$form[0].reset();
						// Reload serials list after 1 second
						setTimeout(() => {
							$('.nav-tab[href*="tab=serials"]').click();
						}, 1000);
					} else {
						showMessage($message, response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($message, 'خطا در ارتباط با سرور.', 'error');
				},
				complete: function () {
					$button.prop('disabled', false);
				},
			});
		});
	}

	// ============ IMPORT FILE FORM ============
	function bindImportForm() {
		$('#ak-import-form').off('submit').on('submit', function (e) {
			e.preventDefault();

			const $form = $(this);
			const $button = $form.find('button[type="submit"]');
			const $message = $('#ak-import-message');
			const formData = new FormData(this);

			formData.append('action', 'ak_import_file');
			formData.append('nonce', akAdmin.nonce);

			$button.prop('disabled', true).text('درحال ایمپورت...');

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				processData: false,
				contentType: false,
				data: formData,
				success: function (response) {
					if (response.success) {
						showMessage($message, response.data.message, 'success');
						$form[0].reset();
						// Reload tab after 1 second
						setTimeout(() => {
							$('.nav-tab[href*="tab=serials"]').click();
						}, 1000);
					} else {
						showMessage($message, response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($message, 'خطا در ارتباط با سرور.', 'error');
				},
				complete: function () {
					$button.prop('disabled', false).text('ایمپورت');
				},
			});
		});
	}

	// ============ DELETE BUTTONS ============
	function bindDeleteButtons() {
		// Delete import file
		$(document).off('click', '.ak-delete-import-file').on('click', '.ak-delete-import-file', function () {
			if (!confirm('آیا مطمئن هستید؟ این عمل تمام سریال‌های وابسته را نیز حذف می‌کند.')) {
				return;
			}

			const $button = $(this);
			const fileId = $button.data('file-id');

			$button.prop('disabled', true);

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_delete_import_file',
					nonce: akAdmin.nonce,
					file_id: fileId,
				},
				success: function (response) {
					if (response.success) {
						showMessage($('.tab-content'), response.data.message, 'success');
						// Reload tab after 1 second
						setTimeout(() => {
							$('.nav-tab[href*="tab=serials"]').click();
						}, 1000);
					} else {
						showMessage($('.tab-content'), response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($('.tab-content'), 'خطا در ارتباط با سرور.', 'error');
				},
				complete: function () {
					$button.prop('disabled', false);
				},
			});
		});

		// Delete serial
		$(document).off('click', '.ak-delete-serial').on('click', '.ak-delete-serial', function () {
			if (!confirm('آیا مطمئن هستید؟')) {
				return;
			}

			const $button = $(this);
			const serial = $button.data('serial');

			$button.prop('disabled', true);

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_delete_serial',
					nonce: akAdmin.nonce,
					serial: serial,
				},
				success: function (response) {
					if (response.success) {
						$button.closest('tr').fadeOut(300, function () {
							$(this).remove();
						});
					} else {
						showMessage($('.tab-content'), response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($('.tab-content'), 'خطا در ارتباط با سرور.', 'error');
				},
				complete: function () {
					$button.prop('disabled', false);
				},
			});
		});
	}

	// ============ BULK ACTIONS ============
	function bindBulkActions() {
		$('#ak-select-all').off('change').on('change', function () {
			const isChecked = $(this).is(':checked');
			$('.ak-serial-check').prop('checked', isChecked);
		});

		$('#ak-apply-bulk').off('click').on('click', function () {
			const action = $('#ak-bulk-action').val();
			const $checkedBoxes = $('.ak-serial-check:checked');

			if (!action) {
				alert('لطفاً یک عمل انتخاب کنید.');
				return;
			}

			if ($checkedBoxes.length === 0) {
				alert('لطفاً حداقل یک سریال انتخاب کنید.');
				return;
			}

			if (!confirm('آیا مطمئن هستید؟')) {
				return;
			}

			const serials = [];
			$checkedBoxes.each(function () {
				serials.push($(this).val());
			});

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_bulk_action',
					nonce: akAdmin.nonce,
					action_type: action,
					serials: serials,
				},
				success: function (response) {
					if (response.success) {
						showMessage($('.tab-content'), response.data.message, 'success');
						// Reload tab after 1 second
						setTimeout(() => {
							$('.nav-tab[href*="tab=serials"]').click();
						}, 1000);
					} else {
						showMessage($('.tab-content'), response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($('.tab-content'), 'خطا در ارتباط با سرور.', 'error');
				},
			});
		});
	}

	// ============ SETTINGS FORM ============
	function bindSettingsForm() {
		$('#ak-settings-form').off('submit').on('submit', function (e) {
			e.preventDefault();

			const $form = $(this);
			const $button = $form.find('button[type="submit"]');
			const $message = $('#ak-settings-message');

			$button.prop('disabled', true);

			$.ajax({
				url: akAdmin.ajax_url,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'ak_save_settings',
					nonce: akAdmin.nonce,
					valid_message: $form.find('textarea[name="valid_message"]').val(),
					invalid_message: $form.find('textarea[name="invalid_message"]').val(),
					blacklisted_message: $form.find('textarea[name="blacklisted_message"]').val(),
					auto_blacklist_after: $form.find('input[name="auto_blacklist_after"]').val(),
				},
				success: function (response) {
					if (response.success) {
						showMessage($message, response.data.message, 'success');
					} else {
						showMessage($message, response.data.message, 'error');
					}
				},
				error: function () {
					showMessage($message, 'خطا در ارتباط با سرور.', 'error');
				},
				complete: function () {
					$button.prop('disabled', false);
				},
			});
		});
	}

	// ============ HELPER FUNCTION: SHOW MESSAGE ============
	function showMessage($element, message, type) {
		const $msg = typeof $element === 'string' ? $($element) : $element;
		$msg
			.removeClass('error success')
			.addClass(type)
			.text(message)
			.fadeIn()
			.delay(4000)
			.fadeOut();
	}

	// ============ INITIAL BINDING ============
	bindAddSerialForm();
	bindImportForm();
	bindDeleteButtons();
	bindBulkActions();
	// Ensure pagination handler is bound on initial page load
	bindPagination();
	bindSettingsForm();
});
