/**
 * TYPEE – Trang Về chúng tôi & Câu chuyện thương hiệu (About Us)
 * - Cuộn mượt tới khu vực Quy trình chế tác Lab (#lab-process)
 * - Tương tác chọn bước trên timeline 4 công đoạn (click / keyboard)
 * - Modal thông tin hệ thống Showroom Đồng Nai & TP.HCM
 */
(function () {
	'use strict';

	const root = document.querySelector('.typee-about-page');
	if (!root) {
		return;
	}

	// 1. Smooth scroll anchor links inside About Us page.
	const scrollTriggers = root.querySelectorAll('[data-about-scroll]');
	scrollTriggers.forEach(function (trigger) {
		trigger.addEventListener('click', function (e) {
			const selector = trigger.getAttribute('data-about-scroll');
			if (!selector) {
				return;
			}
			const target = document.querySelector(selector);
			if (!target) {
				return;
			}
			e.preventDefault();
			target.scrollIntoView({ behavior: 'smooth', block: 'start' });
		});
	});

	// 2. Interactive active step state on 4-step Lab Process timeline.
	const stepCards = Array.prototype.slice.call(root.querySelectorAll('[data-about-step]'));
	if (stepCards.length > 0) {
		const setActiveStep = function (activeCard) {
			stepCards.forEach(function (card) {
				card.classList.toggle('is-active', card === activeCard);
			});
		};

		stepCards.forEach(function (card) {
			card.addEventListener('click', function () {
				setActiveStep(card);
			});
			card.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') {
					e.preventDefault();
					setActiveStep(card);
				}
			});
		});
	}

	// 3. Accessible Showroom modal dialog.
	const modal = document.getElementById('typee-about-showroom-modal');
	const openButtons = root.querySelectorAll('[data-about-open-showroom]');
	const closeButtons = modal ? modal.querySelectorAll('[data-about-close-showroom]') : [];
	let lastFocused = null;

	const openModal = function () {
		if (!modal) {
			return;
		}
		lastFocused = document.activeElement;
		modal.hidden = false;
		document.body.style.overflow = 'hidden';
		const closeBtn = modal.querySelector('.typee-about-modal__close');
		if (closeBtn) {
			closeBtn.focus();
		}
	};

	const closeModal = function () {
		if (!modal || modal.hidden) {
			return;
		}
		modal.hidden = true;
		document.body.style.overflow = '';
		if (lastFocused && typeof lastFocused.focus === 'function') {
			lastFocused.focus();
		}
	};

	openButtons.forEach(function (btn) {
		btn.addEventListener('click', openModal);
	});

	closeButtons.forEach(function (btn) {
		btn.addEventListener('click', closeModal);
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && modal && !modal.hidden) {
			closeModal();
		}
	});
})();
