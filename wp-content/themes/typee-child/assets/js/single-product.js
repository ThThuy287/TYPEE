/**
 * TYPEE – Trang Chi Tiết Sản Phẩm (Single Product) – Figma 32:2
 *
 * Phạm vi: gallery + lightbox, swatch biến thể (đồng bộ select WooCommerce), số lượng,
 * AJAX thêm giỏ / mua ngay / bundle, tab đánh giá, thanh mua nhanh mobile.
 * KHÔNG xử lý lại: chuyển tab, wishlist, compare (đã có trong main.js).
 */
(function ($) {
	'use strict';

	var root = document.querySelector('[data-pdp-root]');
	if (!root) { return; }

	var form = root.querySelector('[data-pdp-form]');
	var $form = form ? $(form) : $();
	var isVariable = !!form && form.getAttribute('data-pdp-form') === 'variable';

	var qtyInput = root.querySelector('[data-qty-input]');
	var addBtn = root.querySelector('[data-pdp-add]');
	var addBtnText = root.querySelector('[data-pdp-add-text]');
	var buyNowBtn = root.querySelector('[data-pdp-buynow]');
	var alertBox = root.querySelector('[data-pdp-alert]');
	var moddingInput = root.querySelector('[data-pdp-modding-input]');

	var priceBox = root.querySelector('[data-pdp-price-html]');
	var savingsEl = root.querySelector('[data-pdp-savings]');
	var discountChip = root.querySelector('[data-pdp-discount-chip]');
	var stockBox = root.querySelector('[data-pdp-stock]');
	var stockText = root.querySelector('[data-pdp-stock-text]');
	var skuEl = root.querySelector('[data-pdp-sku]');
	var stickyPrice = root.querySelector('[data-pdp-sticky-price]');
	var stickyBar = root.querySelector('[data-pdp-sticky]');

	var defaultPriceHtml = priceBox ? priceBox.innerHTML : '';
	var defaultStickyPrice = stickyPrice ? stickyPrice.textContent : '';
	var defaultStockText = stockText ? stockText.getAttribute('data-default-stock') : '';
	var defaultStockClass = stockBox ? stockBox.className : '';
	var defaultSku = skuEl ? skuEl.getAttribute('data-default-sku') : '';

	/* ---------- Tiện ích ---------- */
	function formatVnd(num) {
		var cur = (window.TYPEE && window.TYPEE.currency) ? window.TYPEE.currency : '₫';
		return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + cur;
	}

	function showAlert(msg, type) {
		if (!alertBox) { return; }
		if (!msg) { alertBox.hidden = true; alertBox.textContent = ''; return; }
		alertBox.className = 'ty-pdp-alert ' + (type === 'success' ? 'is-success' : 'is-error');
		alertBox.textContent = msg;
		alertBox.hidden = false;
	}

	function applyFragments(fragments) {
		if (!fragments) { return; }
		Object.keys(fragments).forEach(function (selector) {
			$(selector).replaceWith(fragments[selector]);
		});
		$(document.body).trigger('wc_fragments_refreshed');
	}

	function openSideCart() {
		var drawer = document.getElementById('ty-sidecart');
		if (drawer && window.TYPEE_UI) { window.TYPEE_UI.open(drawer); }
	}

	/* ---------- 1. Gallery & Lightbox ---------- */
	var mainImg = root.querySelector('[data-pdp-main-img]');
	var thumbs = Array.prototype.slice.call(root.querySelectorAll('[data-pdp-thumb]'));
	var currentIndex = 0;
	var swapSeq = 0;

	function setMainImage(src, full, alt) {
		if (!mainImg || !src) { return; }
		mainImg.setAttribute('data-full', full || src);
		if (alt) { mainImg.alt = alt; }
		if (mainImg.getAttribute('src') === src) { return; }
		var seq = ++swapSeq;
		mainImg.classList.add('is-swapping');
		var pre = new Image();
		var done = function () {
			if (seq !== swapSeq) { return; }
			mainImg.src = src;
			mainImg.removeAttribute('srcset');
			mainImg.removeAttribute('sizes');
			mainImg.classList.remove('is-swapping');
		};
		pre.onload = done;
		pre.onerror = done;
		pre.src = src;
	}

	function activateThumb(idx) {
		if (!thumbs.length) { return; }
		idx = (idx + thumbs.length) % thumbs.length;
		currentIndex = idx;
		thumbs.forEach(function (t, i) {
			var on = i === idx;
			t.classList.toggle('is-active', on);
			t.setAttribute('aria-current', on ? 'true' : 'false');
		});
		var t = thumbs[idx];
		var im = t.querySelector('img');
		setMainImage(t.getAttribute('data-large'), t.getAttribute('data-full'), im ? im.alt : '');
	}

	thumbs.forEach(function (t, i) {
		t.addEventListener('click', function () { activateThumb(i); });
	});

	var prevBtn = root.querySelector('[data-pdp-prev]');
	var nextBtn = root.querySelector('[data-pdp-next]');
	if (prevBtn) { prevBtn.addEventListener('click', function () { activateThumb(currentIndex - 1); }); }
	if (nextBtn) { nextBtn.addEventListener('click', function () { activateThumb(currentIndex + 1); }); }

	var lightbox = document.getElementById('ty-pdp-lightbox');
	var lbImg = lightbox ? lightbox.querySelector('[data-lb-img]') : null;
	var lbCaption = lightbox ? lightbox.querySelector('[data-lb-caption]') : null;
	var lbReturnFocus = null;

	function lbSource() {
		if (!mainImg) { return { src: '', alt: '' }; }
		return { src: mainImg.getAttribute('data-full') || mainImg.getAttribute('src'), alt: mainImg.alt || '' };
	}

	function lbRender() {
		if (!lbImg) { return; }
		var s = lbSource();
		lbImg.src = s.src;
		lbImg.alt = s.alt;
		if (lbCaption) {
			lbCaption.textContent = thumbs.length > 1 ? (currentIndex + 1) + ' / ' + thumbs.length : '';
		}
	}

	function lbOpen() {
		if (!lightbox) { return; }
		lbReturnFocus = document.activeElement;
		lbRender();
		lightbox.hidden = false;
		document.body.classList.add('ty-pdp-lb-open');
		var closeBtn = lightbox.querySelector('[data-lb-close]');
		if (closeBtn) { closeBtn.focus(); }
	}

	function lbClose() {
		if (!lightbox || lightbox.hidden) { return; }
		lightbox.hidden = true;
		document.body.classList.remove('ty-pdp-lb-open');
		if (lbReturnFocus && lbReturnFocus.focus) { lbReturnFocus.focus(); }
	}

	function lbStep(dir) {
		if (thumbs.length < 2) { return; }
		activateThumb(currentIndex + dir);
		lbRender();
	}

	if (mainImg) { mainImg.addEventListener('click', lbOpen); }
	var zoomBtn = root.querySelector('[data-pdp-zoom]');
	if (zoomBtn) { zoomBtn.addEventListener('click', lbOpen); }

	if (lightbox) {
		lightbox.addEventListener('click', function (e) {
			if (e.target === lightbox || e.target.closest('[data-lb-close]')) { lbClose(); return; }
			if (e.target.closest('[data-lb-prev]')) { lbStep(-1); return; }
			if (e.target.closest('[data-lb-next]')) { lbStep(1); }
		});
	}

	document.addEventListener('keydown', function (e) {
		if (!lightbox || lightbox.hidden) { return; }
		if (e.key === 'Escape') { lbClose(); }
		else if (e.key === 'ArrowLeft') { lbStep(-1); }
		else if (e.key === 'ArrowRight') { lbStep(1); }
	});

	/* Chia sẻ */
	var shareBtn = root.querySelector('[data-pdp-share]');
	if (shareBtn) {
		shareBtn.addEventListener('click', function () {
			var url = location.href.split('#')[0];
			var title = document.title;
			if (navigator.share) {
				navigator.share({ title: title, url: url }).catch(function () {});
				return;
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(url).then(function () {
					showAlert('Đã sao chép liên kết sản phẩm.', 'success');
					setTimeout(function () { showAlert(''); }, 2500);
				}).catch(function () {});
			}
		});
	}

	/* ---------- 2. Số lượng ---------- */
	function qtyBounds() {
		var min = parseInt(qtyInput && qtyInput.getAttribute('min'), 10);
		var max = parseInt(qtyInput && qtyInput.getAttribute('max'), 10);
		return { min: isNaN(min) || min < 1 ? 1 : min, max: isNaN(max) || max < 1 ? Infinity : max };
	}

	function clampQty(v) {
		var b = qtyBounds();
		var n = parseInt(v, 10);
		if (isNaN(n)) { n = b.min; }
		return Math.min(b.max, Math.max(b.min, n));
	}

	if (qtyInput) {
		var decBtn = root.querySelector('[data-qty-dec]');
		var incBtn = root.querySelector('[data-qty-inc]');
		if (decBtn) { decBtn.addEventListener('click', function () { qtyInput.value = clampQty((parseInt(qtyInput.value, 10) || 1) - 1); }); }
		if (incBtn) { incBtn.addEventListener('click', function () { qtyInput.value = clampQty((parseInt(qtyInput.value, 10) || 1) + 1); }); }
		qtyInput.addEventListener('change', function () { qtyInput.value = clampQty(qtyInput.value); });
		qtyInput.addEventListener('blur', function () { qtyInput.value = clampQty(qtyInput.value); });
	}

	/* ---------- 3. Biến thể (swatch ⇄ select WooCommerce) ---------- */
	function setDisabled(on) {
		[addBtn, buyNowBtn].forEach(function (b) { if (b) { b.disabled = on; } });
		if (stickyBar) {
			stickyBar.querySelectorAll('button').forEach(function (b) { b.disabled = on; });
		}
	}

	function stockClassFor(variation) {
		if (!variation.is_in_stock) { return 'is-out'; }
		if (variation.backorders_allowed && variation.max_qty === '') { return 'is-backorder'; }
		if (variation.max_qty !== '' && parseInt(variation.max_qty, 10) > 0 && parseInt(variation.max_qty, 10) <= 5) { return 'is-low'; }
		return 'is-in';
	}

	function stockTextFor(variation) {
		if (!variation.is_in_stock) { return 'Hết hàng'; }
		if (variation.max_qty !== '' && parseInt(variation.max_qty, 10) > 0) {
			var n = parseInt(variation.max_qty, 10);
			return n <= 5 ? 'Chỉ còn ' + n + ' sản phẩm' : 'Còn hàng';
		}
		return 'Còn hàng';
	}

	function syncSwatches() {
		root.querySelectorAll('.ty-pdp-vgroup').forEach(function (group) {
			var sel = group.querySelector('select');
			var label = group.querySelector('[data-vgroup-selected]');
			if (!sel) { return; }
			var val = sel.value;
			var shown = 'Chưa chọn';
			group.querySelectorAll('[data-vopt-val]').forEach(function (btn) {
				var v = btn.getAttribute('data-vopt-val');
				var on = val !== '' && v === val;
				btn.classList.toggle('is-active', on);
				btn.setAttribute('aria-pressed', on ? 'true' : 'false');
				if (on) { shown = btn.getAttribute('data-vopt-label') || v; }
				// Tùy chọn không còn khả dụng theo lựa chọn hiện tại (WooCommerce tự gỡ option)
				var opt = Array.prototype.find.call(sel.options, function (o) { return o.value === v; });
				btn.classList.toggle('is-disabled', !opt || opt.disabled);
			});
			if (label) { label.textContent = shown; }
		});
	}

	function resetVariationUI() {
		if (priceBox) { priceBox.innerHTML = defaultPriceHtml; }
		if (savingsEl) { savingsEl.hidden = false; }
		if (discountChip) { discountChip.hidden = false; }
		if (stickyPrice) { stickyPrice.textContent = defaultStickyPrice; }
		if (stockBox) {
			stockBox.className = defaultStockClass;
			if (stockText) { stockText.textContent = defaultStockText; }
		}
		if (skuEl) { skuEl.textContent = defaultSku; }
		if (mainImg) {
			var ds = mainImg.getAttribute('data-default-src');
			if (ds) { setMainImage(ds, mainImg.getAttribute('data-default-full'), ''); }
		}
		if (qtyInput) { qtyInput.removeAttribute('max'); }
		setDisabled(false);
	}

	if (isVariable) {
		root.addEventListener('click', function (e) {
			var btn = e.target.closest('[data-vopt-val]');
			if (!btn) { return; }
			var group = btn.closest('.ty-pdp-vgroup');
			var sel = group ? group.querySelector('select') : null;
			if (!sel) { return; }
			var v = btn.getAttribute('data-vopt-val');
			// Bấm lại tùy chọn đang chọn → bỏ chọn
			sel.value = (sel.value === v) ? '' : v;
			$(sel).trigger('change');
			syncSwatches();
		});

		$form.on('found_variation', function (e, v) {
			syncSwatches();
			showAlert('');
			var vIn = !!v.is_in_stock;
			var price = parseFloat(v.display_price);
			var reg = parseFloat(v.display_regular_price);

			if (priceBox && !isNaN(price)) {
				var html = '<span class="ty-pdp-price__now">' + formatVnd(price) + '</span>';
				if (reg > price) { html += '<del class="ty-pdp-price__was">' + formatVnd(reg) + '</del>'; }
				priceBox.innerHTML = html;
			}
			if (savingsEl) {
				if (reg > price) {
					var pct = Math.round((1 - price / reg) * 100);
					savingsEl.textContent = 'Tiết kiệm ' + formatVnd(reg - price) + ' (-' + pct + '%)';
					savingsEl.hidden = false;
				} else {
					savingsEl.hidden = true;
				}
			}
			if (discountChip) {
				if (reg > price) {
					discountChip.lastChild.textContent = ' HOT DEAL -' + Math.round((1 - price / reg) * 100) + '%';
					discountChip.hidden = false;
				} else {
					discountChip.hidden = true;
				}
			}
			if (stickyPrice && !isNaN(price)) { stickyPrice.textContent = formatVnd(price); }
			if (stockBox) {
				stockBox.className = 'ty-pdp-stockline ' + stockClassFor(v);
				if (stockText) { stockText.textContent = stockTextFor(v); }
			}
			if (skuEl && v.sku) { skuEl.textContent = v.sku; }
			if (v.image && (v.image.full_src || v.image.src)) {
				var vFull = v.image.full_src || v.image.src;
				setMainImage(vFull, vFull, v.image.alt || '');
			}
			if (qtyInput) {
				if (v.max_qty !== '' && parseInt(v.max_qty, 10) > 0) { qtyInput.setAttribute('max', v.max_qty); }
				else { qtyInput.removeAttribute('max'); }
				qtyInput.value = clampQty(qtyInput.value);
			}
			setDisabled(!vIn);
		});

		$form.on('reset_data hide_variation', function () {
			syncSwatches();
			resetVariationUI();
		});

		$form.on('woocommerce_update_variation_values', syncSwatches);
		setTimeout(syncSwatches, 50);
	}

	/* ---------- 4. AJAX thêm giỏ / Mua ngay ---------- */
	function postCart(data, onDone) {
		var fd = new FormData();
		Object.keys(data).forEach(function (k) { fd.set(k, data[k]); });
		fd.set('action', 'typee_single_add_to_cart');
		fd.set('nonce', window.TYPEE.singleCartNonce);
		return fetch(window.TYPEE.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
			.then(function (r) { return r.json(); })
			.then(onDone);
	}

	var busy = false;

	function submitSingleCart(isBuyNow) {
		if (busy || !form || !window.TYPEE || !window.TYPEE.singleCartNonce) { return; }
		showAlert('');

		var varInput = form.querySelector('input.variation_id');
		if (isVariable && (!varInput || !parseInt(varInput.value, 10))) {
			showAlert('Vui lòng chọn đầy đủ phiên bản / thuộc tính sản phẩm trước khi thêm vào giỏ.', 'error');
			var firstV = root.querySelector('.ty-pdp-variants');
			if (firstV) { firstV.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
			return;
		}

		var payload = {
			product_id: form.getAttribute('data-product_id') || '',
			quantity: String(qtyInput ? clampQty(qtyInput.value) : 1)
		};
		if (isVariable) {
			payload.variation_id = varInput.value;
			form.querySelectorAll('select[name^="attribute_"]').forEach(function (s) { payload[s.name] = s.value; });
		}
		if (moddingInput && moddingInput.checked) { payload.typee_modding = '1'; }
		if (isBuyNow) { payload.buy_now = '1'; }

		busy = true;
		if (addBtn) { addBtn.classList.add('is-loading'); }
		if (buyNowBtn) { buyNowBtn.disabled = true; }
		var prevTxt = addBtnText ? addBtnText.textContent : '';
		if (addBtnText && !isBuyNow) { addBtnText.textContent = 'ĐANG THÊM…'; }

		postCart(payload, function (res) {
			if (!res || !res.success) {
				showAlert((res && res.data && res.data.message) ? res.data.message : 'Không thể thêm vào giỏ hàng.', 'error');
				return;
			}
			applyFragments(res.data.fragments);
			if (isBuyNow && res.data.redirectUrl) {
				location.href = res.data.redirectUrl;
				return;
			}
			showAlert(res.data.message || 'Đã thêm sản phẩm vào giỏ hàng!', 'success');
			openSideCart();
		})
			.catch(function () { showAlert('Lỗi kết nối tới máy chủ. Vui lòng thử lại.', 'error'); })
			.finally(function () {
				busy = false;
				if (addBtn) { addBtn.classList.remove('is-loading'); }
				if (addBtnText && !isBuyNow) { addBtnText.textContent = prevTxt; }
				if (buyNowBtn) { buyNowBtn.disabled = addBtn ? addBtn.disabled : false; }
			});
	}

	if (form) {
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			submitSingleCart(false);
		});
	}
	if (buyNowBtn) { buyNowBtn.addEventListener('click', function () { submitSingleCart(true); }); }

	var stickyAdd = root.querySelector('[data-pdp-sticky-add]');
	var stickyBuy = root.querySelector('[data-pdp-sticky-buy]');
	if (stickyAdd) { stickyAdd.addEventListener('click', function () { submitSingleCart(false); }); }
	if (stickyBuy) { stickyBuy.addEventListener('click', function () { submitSingleCart(true); }); }

	/* Bundle "Thêm trọn bộ": thêm lần lượt từng sản phẩm Simple */
	var bundleBtn = root.querySelector('[data-pdp-bundle-add]');
	if (bundleBtn) {
		bundleBtn.addEventListener('click', function () {
			if (busy || !window.TYPEE || !window.TYPEE.singleCartNonce) { return; }
			var ids = (bundleBtn.getAttribute('data-ids') || '').split(',').filter(Boolean);
			if (!ids.length) { return; }
			var label = bundleBtn.querySelector('span');
			var prev = label ? label.textContent : '';
			busy = true;
			bundleBtn.classList.add('is-loading');
			if (label) { label.textContent = 'ĐANG THÊM…'; }

			var failed = '';
			var lastFragments = null;
			var chain = Promise.resolve();
			ids.forEach(function (id) {
				chain = chain.then(function () {
					if (failed) { return null; }
					return postCart({ product_id: id, quantity: '1' }, function (res) {
						if (!res || !res.success) {
							failed = (res && res.data && res.data.message) ? res.data.message : 'Không thể thêm toàn bộ combo vào giỏ.';
						} else {
							lastFragments = res.data.fragments;
						}
					});
				});
			});
			chain
				.then(function () {
					applyFragments(lastFragments);
					if (failed) { showAlert(failed, 'error'); }
					else { openSideCart(); }
				})
				.catch(function () { showAlert('Lỗi kết nối tới máy chủ. Vui lòng thử lại.', 'error'); })
				.finally(function () {
					busy = false;
					bundleBtn.classList.remove('is-loading');
					if (label) { label.textContent = prev; }
				});
		});
	}

	/* ---------- 5. Đánh giá ---------- */
	function openReviewsTab(scroll) {
		var tab = document.getElementById('tab-btn-reviews');
		if (!tab) { return; }
		if (tab.getAttribute('aria-selected') !== 'true') { tab.click(); }
		if (scroll) {
			var target = document.getElementById('pdp-details') || tab;
			target.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	}

	root.querySelectorAll('[data-pdp-goto-reviews]').forEach(function (a) {
		a.addEventListener('click', function (e) {
			e.preventDefault();
			openReviewsTab(true);
		});
	});

	var writeBtn = root.querySelector('[data-pdp-write]');
	var reviewForm = document.getElementById('ty-pdp-review-form');
	if (writeBtn && reviewForm) {
		writeBtn.addEventListener('click', function () {
			var open = reviewForm.hidden;
			reviewForm.hidden = !open;
			writeBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { reviewForm.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
		});
	}

	var sortSel = root.querySelector('[data-pdp-rsort]');
	if (sortSel) {
		sortSel.addEventListener('change', function () {
			var base = sortSel.getAttribute('data-base') || location.href.split('#')[0];
			var sep = base.indexOf('?') === -1 ? '?' : '&';
			location.href = base + sep + 'pdp_rs=' + encodeURIComponent(sortSel.value) + '&pdp_rp=1#tab-reviews';
		});
	}

	// Mở tab đánh giá khi: URL có #tab-reviews / #reviews / #comment-xx, hoặc đang lọc/sắp xếp/phân trang.
	if (root.hasAttribute('data-open-reviews') || /^#(tab-reviews|reviews|comment-\d+)/.test(location.hash)) {
		setTimeout(function () { openReviewsTab(true); }, 60);
	}

	/* ---------- 6. Thanh mua nhanh mobile: chỉ hiện khi vùng nút chính đã khuất ---------- */
	if (stickyBar && 'IntersectionObserver' in window && addBtn) {
		stickyBar.style.transition = 'transform 0.2s ease';
		var mq = window.matchMedia('(max-width: 767px)');
		var setSticky = function (visible) {
			stickyBar.style.transform = (mq.matches && !visible) ? 'translateY(110%)' : '';
		};
		setSticky(false);
		new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { setSticky(!en.isIntersecting); });
		}).observe(addBtn);
	}
})(jQuery);
