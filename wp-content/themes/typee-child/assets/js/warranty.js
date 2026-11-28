/**
 * TYPEE Child – Tương tác Trang Chính sách Bảo hành & Đổi trả e-RMA.
 *
 * - Cuộn mượt tới đúng đề mục khi bấm Sticky Table of Contents & cập nhật trạng thái active (Scroll Spy).
 * - Đóng / mở mượt khối Câu hỏi thường gặp (FAQ Accordion).
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-typee-warranty-root]');
	if (!root) {
		return;
	}

	/* ---------- 1. Sticky TOC Smooth Scroll & Scroll Spy ---------- */
	var tocLinks = Array.prototype.slice.call(root.querySelectorAll('[data-typee-warranty-toc-link]'));
	var sections = Array.prototype.slice.call(root.querySelectorAll('[data-typee-warranty-section]'));

	var setActiveToc = function (id) {
		if (!id) {
			return;
		}
		tocLinks.forEach(function (link) {
			var isMatch = link.getAttribute('data-typee-warranty-toc-link') === id;
			link.classList.toggle('is-active', isMatch);
			if (isMatch) {
				link.setAttribute('aria-current', 'location');
			} else {
				link.removeAttribute('aria-current');
			}
		});
	};

	tocLinks.forEach(function (link) {
		link.addEventListener('click', function (e) {
			var targetId = link.getAttribute('data-typee-warranty-toc-link');
			var targetEl = targetId ? document.getElementById(targetId) : null;
			if (!targetEl) {
				return;
			}
			e.preventDefault();
			setActiveToc(targetId);
			targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
			if (window.history && window.history.replaceState) {
				window.history.replaceState(null, '', '#' + targetId);
			}
		});
	});

	if (sections.length && 'IntersectionObserver' in window) {
		var observer = new window.IntersectionObserver(
			function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						var secId = entry.target.getAttribute('data-typee-warranty-section');
						if (secId) {
							setActiveToc(secId);
						}
					}
				});
			},
			{
				rootMargin: '-15% 0px -65% 0px',
				threshold: 0
			}
		);

		sections.forEach(function (sec) {
			observer.observe(sec);
		});
	}

	/* ---------- 2. FAQ Accordion ---------- */
	var faqTriggers = Array.prototype.slice.call(root.querySelectorAll('[data-typee-faq-trigger]'));
	faqTriggers.forEach(function (btn) {
		btn.addEventListener('click', function () {
			var item = btn.closest('.typee-warranty-faq__item');
			var panelId = btn.getAttribute('aria-controls');
			var panel = panelId ? document.getElementById(panelId) : null;
			if (!item || !panel) {
				return;
			}
			var willOpen = btn.getAttribute('aria-expanded') !== 'true';
			btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			item.classList.toggle('is-open', willOpen);
			panel.hidden = !willOpen;
		});
	});
})();
