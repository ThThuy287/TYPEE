/**
 * TYPEE – Trang Liên hệ & Hệ thống Showroom (Contact Us)
 * - Chuyển đổi bản đồ tương tác giữa Showroom TP.HCM và Showroom Đồng Nai
 * - Điều khiển phóng to/thu nhỏ (+/-) trên vector map
 * - Kiểm tra dữ liệu inline & gửi form qua admin-ajax.php (kèm wp_nonce)
 */
(function () {
	'use strict';

	const root = document.querySelector('.typee-contact-page');
	if (!root) {
		return;
	}

	// -------------------------------------------------------------------------
	// 1. Showroom Map Switcher & Zoom Controls
	// -------------------------------------------------------------------------
	const SHOWROOMS = {
		hcm: {
			title: 'Bản đồ Showroom Quận 3',
			gps: 'GPS: 10.7828° N, 106.6912° E',
			pin: 'TYPEE Studio & Mod Lab (188 NKKN)',
			roadV: 'NAM KỲ KHỞI NGHĨA',
			roadH1: 'ĐIỆN BIÊN PHỦ',
			roadH2: 'VÕ THỊ SÁU',
			openUrl: 'https://www.google.com/maps/search/?api=1&query=188+Nam+Ky+Khoi+Nghia,+Quan+3,+Ho+Chi+Minh',
			dirUrl: 'https://www.google.com/maps/dir/?api=1&destination=188+Nam+Ky+Khoi+Nghia,+Quan+3,+Ho+Chi+Minh',
		},
		dn: {
			title: 'Bản đồ Showroom Bình Long',
			gps: 'GPS: 11.6512° N, 106.6056° E',
			pin: 'TYPEE Studio & Mod Lab (113 Nguyễn Huệ)',
			roadV: 'NGUYỄN HUỆ',
			roadH1: 'TRẦN HƯNG ĐẠO',
			roadH2: 'LÊ QUÝ ĐÔN',
			openUrl: 'https://www.google.com/maps/search/?api=1&query=113+Nguyen+Hue,+Phu+Trung,+Binh+Long,+Dong+Nai',
			dirUrl: 'https://www.google.com/maps/dir/?api=1&destination=113+Nguyen+Hue,+Phu+Trung,+Binh+Long,+Dong+Nai',
		},
	};

	const showroomCards = Array.prototype.slice.call(root.querySelectorAll('[data-showroom-card]'));
	const mapTitle = root.querySelector('[data-map-title]');
	const mapGps = root.querySelector('[data-map-gps]');
	const mapPinLabel = root.querySelector('[data-map-pin-label]');
	const mapRoadV = root.querySelector('[data-map-road-v]');
	const mapRoadH1 = root.querySelector('[data-map-road-h1]');
	const mapRoadH2 = root.querySelector('[data-map-road-h2]');
	const mapOpenLink = root.querySelector('[data-map-open-link]');
	const mapDirLink = root.querySelector('[data-map-dir-link]');
	const mapViewport = root.querySelector('[data-map-viewport]');

	let currentZoom = 1;

	const applyZoom = function () {
		if (mapViewport) {
			mapViewport.style.transform = 'scale(' + currentZoom.toFixed(2) + ')';
		}
	};

	const selectShowroom = function (key) {
		const info = SHOWROOMS[key];
		if (!info) {
			return;
		}
		showroomCards.forEach(function (card) {
			const active = card.getAttribute('data-showroom-card') === key;
			card.classList.toggle('is-selected', active);
			card.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
		if (mapTitle) mapTitle.textContent = info.title;
		if (mapGps) mapGps.textContent = info.gps;
		if (mapPinLabel) mapPinLabel.textContent = info.pin;
		if (mapRoadV) mapRoadV.textContent = info.roadV;
		if (mapRoadH1) mapRoadH1.textContent = info.roadH1;
		if (mapRoadH2) mapRoadH2.textContent = info.roadH2;
		if (mapOpenLink) mapOpenLink.setAttribute('href', info.openUrl);
		if (mapDirLink) mapDirLink.setAttribute('href', info.dirUrl);
		currentZoom = 1;
		applyZoom();
	};

	showroomCards.forEach(function (card) {
		const key = card.getAttribute('data-showroom-card');
		card.addEventListener('click', function (e) {
			if (e.target && e.target.closest('a')) {
				return;
			}
			selectShowroom(key);
		});
		card.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' || e.key === ' ') {
				e.preventDefault();
				selectShowroom(key);
			}
		});
	});

	root.querySelectorAll('[data-map-zoom]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			const dir = btn.getAttribute('data-map-zoom');
			if (dir === 'in') {
				currentZoom = Math.min(1.45, currentZoom + 0.15);
			} else {
				currentZoom = Math.max(1.0, currentZoom - 0.15);
			}
			applyZoom();
		});
	});

	// -------------------------------------------------------------------------
	// 2. Contact Form Inline Validation + AJAX Submission
	// -------------------------------------------------------------------------
	const form = document.getElementById('typee-contact-form');
	const alertBox = document.getElementById('typee-contact-alert');
	const submitBtn = document.getElementById('typee-contact-submit-btn');
	const submitLabel = submitBtn ? submitBtn.querySelector('[data-submit-label]') : null;

	if (!form) {
		return;
	}

	const setAlert = function (type, message) {
		if (!alertBox) {
			return;
		}
		alertBox.className = 'typee-contact-alert typee-contact-alert--' + type;
		alertBox.textContent = message;
		alertBox.hidden = false;
	};

	const clearAlert = function () {
		if (!alertBox) {
			return;
		}
		alertBox.hidden = true;
		alertBox.textContent = '';
	};

	const setFieldError = function (fieldName, message) {
		const wrapper = form.querySelector('[data-field="' + fieldName + '"]');
		const errEl = form.querySelector('[data-error-for="' + fieldName + '"]');
		if (wrapper) {
			wrapper.classList.toggle('has-error', Boolean(message));
		}
		if (errEl) {
			errEl.textContent = message || '';
		}
	};

	const clearAllFieldErrors = function () {
		['full_name', 'email', 'phone', 'topic', 'message'].forEach(function (f) {
			setFieldError(f, '');
		});
	};

	const validateClient = function () {
		clearAllFieldErrors();
		const errors = {};

		const nameVal = (form.elements.full_name.value || '').trim();
		const emailVal = (form.elements.email.value || '').trim();
		const phoneRaw = (form.elements.phone.value || '').trim();
		const phoneClean = phoneRaw.replace(/[\s.\-()]+/g, '');
		const topicVal = (form.elements.topic.value || '').trim();
		const msgVal = (form.elements.message.value || '').trim();

		if (nameVal.length < 2) {
			errors.full_name = 'Vui lòng nhập họ và tên (tối thiểu 2 ký tự).';
		}
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
			errors.email = 'Địa chỉ email không đúng định dạng.';
		}
		if (!/^(0|\+84|84)[0-9]{8,10}$/.test(phoneClean)) {
			errors.phone = 'Số điện thoại không hợp lệ (ví dụ: 0918248899).';
		}
		if (!topicVal) {
			errors.topic = 'Vui lòng chọn chủ đề tư vấn.';
		}
		if (msgVal.length < 10) {
			errors.message = 'Vui lòng mô tả chi tiết yêu cầu (tối thiểu 10 ký tự).';
		}

		const keys = Object.keys(errors);
		keys.forEach(function (k) {
			setFieldError(k, errors[k]);
		});

		return keys.length === 0;
	};

	// Clear field error on input/change.
	['full_name', 'email', 'phone', 'topic', 'message'].forEach(function (fieldName) {
		const el = form.elements[fieldName];
		if (!el) {
			return;
		}
		const evt = el.tagName === 'SELECT' ? 'change' : 'input';
		el.addEventListener(evt, function () {
			setFieldError(fieldName, '');
		});
	});

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		clearAlert();

		if (!validateClient()) {
			setAlert('error', 'Vui lòng kiểm tra lại các thông tin bắt buộc được đánh dấu bên dưới.');
			const firstErr = form.querySelector('.has-error input, .has-error select, .has-error textarea');
			if (firstErr) {
				firstErr.focus();
			}
			return;
		}

		const cfg = window.TYPEE_CONTACT || {};
		const ajaxUrl = cfg.ajaxUrl || (window.TYPEE && window.TYPEE.ajaxUrl) || '/wp-admin/admin-ajax.php';
		const nonce = cfg.nonce || '';

		const body = new FormData(form);
		body.append('action', 'typee_contact_submit');
		body.append('nonce', nonce);

		if (submitBtn) {
			submitBtn.disabled = true;
		}
		if (submitLabel) {
			submitLabel.textContent = 'Đang gửi yêu cầu đến Kỹ thuật Lab...';
		}

		fetch(ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (payload) {
				if (payload && payload.success) {
					clearAllFieldErrors();
					setAlert('success', (payload.data && payload.data.message) || 'Đã gửi yêu cầu thành công!');
					form.reset();
				} else {
					const data = (payload && payload.data) || {};
					if (data.fields && typeof data.fields === 'object') {
						Object.keys(data.fields).forEach(function (k) {
							setFieldError(k, data.fields[k]);
						});
					}
					setAlert('error', data.message || 'Không thể gửi tin nhắn. Vui lòng thử lại.');
				}
			})
			.catch(function () {
				setAlert('error', 'Kết nối tạm thời bị gián đoạn. Vui lòng thử lại hoặc gọi Hotline 1900 8899.');
			})
			.finally(function () {
				if (submitBtn) {
					submitBtn.disabled = false;
				}
				if (submitLabel) {
					submitLabel.textContent = 'Gửi Tin Nhắn Cho Kỹ Thuật Viên';
				}
			});
	});
})();
