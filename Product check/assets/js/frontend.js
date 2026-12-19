(function () {
	'use strict';
	const url = window.akFrontend && window.akFrontend.ajax_url;
	if (!url || !window.fetch) return;
	const pending = new WeakSet();
	const show = (box, text, state) => {
		const note = document.createElement('p');
		note.className = 'ak-result-title';
		note.textContent = text;
		box.className = 'ak-result ak-' + state;
		box.hidden = false;
		box.replaceChildren(note);
	};
	const element = (tag, text, parent) => {
		const node = document.createElement(tag);
		node.textContent = text;
		parent.append(node);
		return node;
	};
	const makeReport = (box, formData, id) => {
		const form = element('form', '', box);
		form.className = 'ak-report-form';
		element('h4', 'ارسال گزارش برای پشتیبانی', form);
		element('p', 'توضیح یا تصویر را اضافه کنید. اطلاعات شخصی را در تصویر نشان ندهید.', form);
		const labelText = element('label', 'توضیحات', form);
		const message = element('textarea', '', form);
		message.id = id + '-message'; labelText.htmlFor = message.id;
		message.name = 'message'; message.rows = 3; message.maxLength = 1000;
		message.className = 'ak-form-input';
		const labelImage = element('label', 'تصویر محصول (اختیاری، حداکثر ۲ مگابایت)', form);
		const image = element('input', '', form);
		image.id = id + '-image'; labelImage.htmlFor = image.id;
		image.name = 'image'; image.type = 'file'; image.accept = '.jpg,.jpeg,.png,.webp';
		image.className = 'ak-form-input';
		['mobile', 'serial', 'nonce'].forEach(key => {
			const field = element('input', '', form);
			field.type = 'hidden'; field.name = key; field.value = formData.get(key);
		});
		const feedback = element('p', '', form);
		feedback.className = 'ak-report-feedback';
		feedback.setAttribute('role', 'status');
		const btn = element('button', 'ثبت گزارش', form);
		btn.type = 'submit'; btn.className = 'ak-submit-btn ak-report-submit';
	};
	document.addEventListener('submit', async event => {
		const form = event.target;
		if (!form.matches || !form.matches('.ak-check-form,.ak-report-form')) return;
		const wrapper = form.closest('.ak-form-wrapper');
		const box = wrapper && wrapper.querySelector('.ak-result');
		if (!box) return;
		event.preventDefault();
		if (pending.has(form)) return;
		pending.add(form);
		const report = form.matches('.ak-report-form');
		const reportFeedback = report && form.querySelector('.ak-report-feedback');
		const button = form.querySelector('button[type="submit"]');
		const original = button.textContent;
		const data = new FormData(form);
		const controller = typeof AbortController === 'function' ? new AbortController() : null;
		let timer;
		button.disabled = true; button.textContent = report ? 'در حال ارسال…' : 'در حال استعلام…';
		form.setAttribute('aria-busy', 'true');
		if (reportFeedback) reportFeedback.textContent = '';
		else show(box, 'در حال استعلام…', 'loading');
		try {
			const image = report && data.get('image');
			if (image && image.size > 2 * 1024 * 1024) throw new Error('حجم تصویر بیشتر از ۲ مگابایت است.');
			data.set('action', report ? 'ak_submit_report' : 'ak_check_serial');
			const request = fetch(url, { method: 'POST', credentials: 'same-origin', cache: 'no-store', body: data, signal: controller ? controller.signal : undefined })
				.then(async response => ({ response, result: await response.json().catch(() => null) }));
			const { response, result } = await Promise.race([request, new Promise((_, reject) => {
				timer = setTimeout(() => { reject(new Error('پاسخ فروشگاه طول کشید. دوباره تلاش کنید.')); if (controller) controller.abort(); }, 15000);
			})]);
			const body = result && result.data;
			if (!response.ok || !result || !result.success || !body) throw new Error(body && body.message ? body.message : 'ارتباط با فروشگاه برقرار نشد.');
			if (report) show(box, body.message, 'success');
			else {
				const state = body.status === 'valid' ? 'success' : body.status === 'blacklisted' ? 'warning' : 'error';
				show(box, body.message, state);
				if (body.query_count !== undefined) element('p', 'تعداد استعلام: ' + body.query_count, box);
				if (body.last_checked_at) element('p', 'آخرین استعلام: ' + body.last_checked_at, box);
				if (body.show_report) makeReport(box, data, form.querySelector('[name="serial"]').id);
			}
			box.focus({ preventScroll: true });
		} catch (error) {
			if (reportFeedback) reportFeedback.textContent = error.message || 'ثبت گزارش انجام نشد.';
			else show(box, error.message || 'استعلام انجام نشد.', 'error');
		} finally {
			clearTimeout(timer);
			button.disabled = false; button.textContent = original;
			form.removeAttribute('aria-busy');
			pending.delete(form);
		}
	});
})();
