/**
 * Khung chọn phiên bản nhanh cho thẻ sản phẩm có biến thể (nút "Thêm vào giỏ" trên .ty-card).
 * Mở bằng [data-typee-quick-add], lấy HTML từ AJAX `typee_quick_options`, thêm giỏ qua
 * `typee_single_add_to_cart`. Không có JS hoặc gặp lỗi thì dẫn tới trang chi tiết sản phẩm.
 */
(function ($) {
	'use strict';
	if (!window.TYPEE || !window.TYPEE.singleCartNonce) { return; }

	var box = null;
	var body = null;
	var busy = false;

	function ensureBox() {
		if (box) { return box; }
		box = document.createElement('div');
		box.className = 'ty-modal ty-quick';
		box.id = 'ty-quick';
		box.setAttribute('role', 'dialog');
		box.setAttribute('aria-modal', 'true');
		box.setAttribute('aria-labelledby', 'ty-quick-title');
		box.setAttribute('aria-hidden', 'true');
		box.innerHTML =
			'<button type="button" class="ty-icon-btn ty-quick__close" data-typee-close aria-label="Đóng">' +
			'<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>' +
			'</button><div class="ty-quick__body"></div>';
		document.body.appendChild(box);
		body = box.querySelector('.ty-quick__body');
		return box;
	}

	function post(action, data) {
		var fd = new FormData();
		Object.keys(data).forEach(function (k) { fd.set(k, data[k]); });
		fd.set('action', action);
		fd.set('nonce', window.TYPEE.singleCartNonce);
		return fetch(window.TYPEE.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json(); });
	}

	/* Biến thể khớp lựa chọn: thuộc tính rỗng trong biến thể = "bất kỳ". */
	function matches(variation, sel, partial) {
		var attrs = variation.attrs || {};
		for (var key in attrs) {
			if (!Object.prototype.hasOwnProperty.call(attrs, key)) { continue; }
			if (partial && !sel[key]) { continue; }
			if (attrs[key] !== '' && attrs[key] !== sel[key]) { return false; }
		}
		return true;
	}

	function init(root) {
		var vars = [];
		try { vars = JSON.parse(root.getAttribute('data-variations') || '[]'); } catch (e) { vars = []; }

		var groups = root.querySelectorAll('[data-quick-attr]');
		var priceEl = root.querySelector('[data-quick-price]');
		var imgEl = root.querySelector('[data-quick-img]');
		var msgEl = root.querySelector('[data-quick-msg]');
		var submit = root.querySelector('[data-quick-submit]');
		var fromText = root.getAttribute('data-from') || '';
		var baseImg = imgEl ? imgEl.getAttribute('src') : '';
		var current = null;

		function showMsg(text) {
			if (!msgEl) { return; }
			msgEl.textContent = text || '';
			msgEl.hidden = !text;
		}

		function selection() {
			var sel = {};
			Array.prototype.forEach.call(groups, function (g) {
				var on = g.querySelector('.ty-quick__opt.is-selected');
				if (on) { sel[g.getAttribute('data-quick-attr')] = on.getAttribute('data-value'); }
			});
			return sel;
		}

		function refresh() {
			var sel = selection();
			var chosen = Object.keys(sel).length;

			/* Làm mờ lựa chọn không còn phiên bản còn hàng khi kết hợp với các lựa chọn khác. */
			Array.prototype.forEach.call(groups, function (g) {
				var key = g.getAttribute('data-quick-attr');
				Array.prototype.forEach.call(g.querySelectorAll('.ty-quick__opt'), function (btn) {
					var test = $.extend({}, sel);
					test[key] = btn.getAttribute('data-value');
					var ok = vars.some(function (v) { return v.inStock && matches(v, test, true); });
					btn.classList.toggle('is-unavailable', !ok);
				});
			});

			current = null;
			showMsg('');
			if (chosen === groups.length) {
				current = vars.filter(function (v) { return matches(v, sel, false); })[0] || null;
				if (!current) {
					showMsg('Phiên bản này hiện không có sẵn. Vui lòng chọn phiên bản khác.');
				} else if (!current.inStock) {
					showMsg('Phiên bản bạn chọn đã hết hàng.');
				}
			}

			if (priceEl) {
				if (current) {
					priceEl.innerHTML = '<span>' + current.price + '</span>' + (current.regular ? ' <del>' + current.regular + '</del>' : '');
				} else {
					priceEl.textContent = fromText;
				}
			}
			if (imgEl) {
				var next = current && current.image ? current.image : baseImg;
				if (next && imgEl.getAttribute('src') !== next) { imgEl.removeAttribute('srcset'); imgEl.setAttribute('src', next); }
			}
			if (submit) { submit.disabled = !(current && current.inStock); }
		}

		root.addEventListener('click', function (e) {
			var opt = e.target.closest ? e.target.closest('.ty-quick__opt') : null;
			if (!opt || !root.contains(opt)) { return; }
			var group = opt.parentNode;
			Array.prototype.forEach.call(group.querySelectorAll('.ty-quick__opt'), function (b) {
				var on = b === opt && !b.classList.contains('is-selected');
				b.classList.toggle('is-selected', on);
				b.setAttribute('aria-pressed', on ? 'true' : 'false');
			});
			refresh();
		});

		if (submit) {
			submit.addEventListener('click', function () {
				if (busy || !current || !current.inStock) { return; }
				var payload = { product_id: root.getAttribute('data-product-id'), variation_id: String(current.id), quantity: '1' };
				var sel = selection();
				Object.keys(sel).forEach(function (k) { payload[k] = sel[k]; });

				busy = true;
				submit.disabled = true;
				var label = submit.querySelector('span');
				var prev = label ? label.textContent : '';
				if (label) { label.textContent = 'Đang thêm…'; }

				post('typee_single_add_to_cart', payload).then(function (res) {
					if (!res || !res.success) {
						showMsg((res && res.data && res.data.message) ? res.data.message : 'Không thể thêm vào giỏ hàng.');
						return;
					}
					var fragments = res.data.fragments || {};
					Object.keys(fragments).forEach(function (selector) { $(selector).replaceWith(fragments[selector]); });
					$(document.body).trigger('wc_fragments_refreshed');
					if (window.TYPEE_UI && document.getElementById('ty-sidecart')) {
						/* main.js mở giỏ trượt khi nhận sự kiện này (và tự đóng khung chọn nhanh). */
						$(document.body).trigger('added_to_cart', [fragments, '']);
					} else {
						$(box).find('[data-typee-close]').first().trigger('click');
					}
				}).catch(function () {
					showMsg('Lỗi kết nối tới máy chủ. Vui lòng thử lại.');
				}).then(function () {
					busy = false;
					if (label) { label.textContent = prev; }
					refresh();
				});
			});
		}

		refresh();
	}

	$(document).on('click', '[data-typee-quick-add]', function (e) {
		var trigger = this;
		var fallback = trigger.getAttribute('href') || '';
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.which === 2) { return; } // mở tab mới như link thường
		e.preventDefault();
		if (busy || !window.TYPEE_UI) { if (fallback) { window.location.href = fallback; } return; }

		ensureBox();
		body.innerHTML = '<p class="ty-quick__loading">Đang tải tùy chọn…</p>';
		window.TYPEE_UI.open(box, trigger);

		post('typee_quick_options', { product_id: trigger.getAttribute('data-typee-quick-add') })
			.then(function (res) {
				if (!res || !res.success || !res.data || !res.data.html) {
					var url = (res && res.data && res.data.url) || fallback;
					if (url) { window.location.href = url; }
					return;
				}
				body.innerHTML = res.data.html;
				init(body.querySelector('.ty-quick__inner'));
				var first = body.querySelector('.ty-quick__opt, [data-quick-submit]');
				if (first) { first.focus(); }
			})
			.catch(function () { if (fallback) { window.location.href = fallback; } });
	});
})(jQuery);
