/**
 * TYPEE Child – Tương tác Trang Cẩm nang Modding & Chi tiết bài viết (`single.php`).
 *
 * - Tự động gửi form khi đổi bộ lọc sắp xếp (giữ nguyên trang `/modding-guides/`).
 * - Lưu bài viết đọc sau (`localStorage.typee_saved_guides`).
 * - Đánh giá hữu ích bài viết (`localStorage.typee_helpful_guides`).
 * - Chia sẻ (Web Share API / fallback clipboard) & Sao chép liên kết.
 * - Tự động sinh Mục lục bài viết (TOC) từ h2/h3 + Cuộn mượt + Scroll Spy + Reading Progress Bar.
 * - Phản hồi đăng ký Newsletter Lab.
 */
(function () {
	'use strict';

	var readArr = function (key) {
		try {
			var raw = window.localStorage.getItem(key);
			var arr = raw ? JSON.parse(raw) : [];
			return Array.isArray(arr) ? arr.map(String) : [];
		} catch (e) {
			return [];
		}
	};

	var writeArr = function (key, list) {
		try {
			window.localStorage.setItem(key, JSON.stringify(list));
		} catch (e) {
			/* bỏ qua nếu trình duyệt chặn localStorage */
		}
	};

	/* ---------- 1. Auto-submit bộ lọc sắp xếp ---------- */
	document.querySelectorAll('[data-typee-guides-autosubmit]').forEach(function (select) {
		select.addEventListener('change', function () {
			var form = select.closest('form');
			if (form) {
				form.submit();
			}
		});
	});

	/* ---------- 2. Lưu bài viết đọc sau (Bookmark) ---------- */
	var bookmarkBtns = Array.prototype.slice.call(document.querySelectorAll('[data-typee-guide-bookmark]'));
	if (bookmarkBtns.length) {
		var syncBookmarks = function () {
			var saved = readArr('typee_saved_guides');
			bookmarkBtns.forEach(function (btn) {
				var id = String(btn.getAttribute('data-typee-guide-bookmark') || '');
				var isSaved = saved.indexOf(id) !== -1;
				btn.classList.toggle('is-saved', isSaved);
				btn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
				var label = btn.querySelector('[data-typee-bookmark-label]');
				if (label) {
					label.textContent = isSaved ? 'Đã lưu' : 'Lưu lại';
				}
			});
		};

		bookmarkBtns.forEach(function (btn) {
			btn.addEventListener('click', function () {
				var id = String(btn.getAttribute('data-typee-guide-bookmark') || '');
				if (!id) {
					return;
				}
				var saved = readArr('typee_saved_guides');
				var idx = saved.indexOf(id);
				if (idx !== -1) {
					saved.splice(idx, 1);
				} else {
					saved.push(id);
				}
				writeArr('typee_saved_guides', saved);
				syncBookmarks();
			});
		});

		syncBookmarks();
	}

	/* ---------- 3. Đánh giá bài viết Hữu ích ---------- */
	document.querySelectorAll('[data-typee-guide-helpful]').forEach(function (btn) {
		var id = String(btn.getAttribute('data-typee-guide-helpful') || '');
		var baseCount = parseInt(btn.getAttribute('data-base-count') || '0', 10) || 0;
		var label = btn.querySelector('[data-typee-helpful-label]');

		var syncHelpful = function () {
			var voted = readArr('typee_helpful_guides').indexOf(id) !== -1;
			btn.classList.toggle('is-voted', voted);
			btn.setAttribute('aria-pressed', voted ? 'true' : 'false');
			if (label) {
				label.textContent = (voted ? 'Đã thích' : 'Hữu ích') + ' (' + (baseCount + (voted ? 1 : 0)) + ')';
			}
		};

		btn.addEventListener('click', function () {
			var list = readArr('typee_helpful_guides');
			var idx = list.indexOf(id);
			if (idx !== -1) {
				list.splice(idx, 1);
			} else {
				list.push(id);
			}
			writeArr('typee_helpful_guides', list);
			syncHelpful();
		});

		syncHelpful();
	});

	/* ---------- 4. Chia sẻ & Sao chép liên kết ---------- */
	var copyText = function (text, onDone) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(onDone).catch(onDone);
		} else {
			onDone();
		}
	};

	document.querySelectorAll('[data-typee-guide-copy]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-typee-guide-copy') || window.location.href;
			var label = btn.querySelector('[data-typee-copy-label]');
			copyText(url, function () {
				if (!label) {
					return;
				}
				var orig = label.textContent;
				label.textContent = 'Đã sao chép';
				window.setTimeout(function () {
					label.textContent = orig;
				}, 2200);
			});
		});
	});

	document.querySelectorAll('[data-typee-guide-share]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var url = btn.getAttribute('data-typee-guide-share') || window.location.href;
			var title = btn.getAttribute('data-typee-guide-title') || document.title;
			var label = btn.querySelector('[data-typee-share-label]');
			if (navigator.share) {
				navigator.share({ title: title, url: url }).catch(function () {});
			} else {
				copyText(url, function () {
					if (!label) {
						return;
					}
					var orig = label.textContent;
					label.textContent = 'Đã chép link';
					window.setTimeout(function () {
						label.textContent = orig;
					}, 2200);
				});
			}
		});
	});

	/* ---------- 5. Mục lục tự động (TOC) + Scroll Spy + Thanh tiến độ đọc ---------- */
	var prose = document.querySelector('[data-typee-guide-prose]');
	var tocCard = document.querySelector('[data-typee-guide-toc]');
	var tocList = document.querySelector('[data-typee-guide-toc-list]');
	var tocCount = document.querySelector('[data-typee-guide-toc-count]');
	var progressFill = document.querySelector('[data-typee-guide-progress]');

	if (prose && tocCard && tocList) {
		var headings = Array.prototype.slice.call(prose.querySelectorAll('h2, h3')).filter(function (h) {
			return (h.textContent || '').trim().length > 0;
		});

		if (headings.length >= 2) {
			var tocLinks = [];
			var frag = document.createDocumentFragment();

			headings.forEach(function (h, i) {
				if (!h.id) {
					h.id = 'guide-section-' + (i + 1);
				}
				var li = document.createElement('li');
				li.className = 'typee-guide-detail-toc__item' + (h.tagName === 'H3' ? ' typee-guide-detail-toc__item--sub' : '');
				var a = document.createElement('a');
				a.className = 'typee-guide-detail-toc__link' + (i === 0 ? ' is-active' : '');
				a.href = '#' + h.id;
				a.setAttribute('data-toc-target', h.id);
				a.textContent = (h.textContent || '').trim();
				li.appendChild(a);
				frag.appendChild(li);
				tocLinks.push(a);
			});

			tocList.appendChild(frag);
			if (tocCount) {
				tocCount.textContent = headings.length + ' Mục';
			}
			tocCard.hidden = false;

			var setActive = function (id) {
				tocLinks.forEach(function (link) {
					var match = link.getAttribute('data-toc-target') === id;
					link.classList.toggle('is-active', match);
					if (match) {
						link.setAttribute('aria-current', 'location');
					} else {
						link.removeAttribute('aria-current');
					}
				});
			};

			tocLinks.forEach(function (link) {
				link.addEventListener('click', function (e) {
					var targetId = link.getAttribute('data-toc-target');
					var target = targetId ? document.getElementById(targetId) : null;
					if (!target) {
						return;
					}
					e.preventDefault();
					setActive(targetId);
					target.scrollIntoView({ behavior: 'smooth', block: 'start' });
				});
			});

			if ('IntersectionObserver' in window) {
				var observer = new window.IntersectionObserver(
					function (entries) {
						entries.forEach(function (entry) {
							if (entry.isIntersecting && entry.target.id) {
								setActive(entry.target.id);
							}
						});
					},
					{
						rootMargin: '-15% 0px -65% 0px',
						threshold: 0
					}
				);
				headings.forEach(function (h) {
					observer.observe(h);
				});
			}
		}

		if (progressFill) {
			var updateProgress = function () {
				var rect = prose.getBoundingClientRect();
				var total = Math.max(1, prose.offsetHeight - window.innerHeight * 0.5);
				var passed = Math.max(0, -rect.top + window.innerHeight * 0.25);
				var pct = Math.min(100, Math.round((passed / total) * 100));
				progressFill.style.width = pct + '%';
			};
			window.addEventListener('scroll', updateProgress, { passive: true });
			updateProgress();
		}
	}

	/* ---------- 6. Form đăng ký Newsletter Lab ---------- */
	document.querySelectorAll('[data-typee-guide-newsletter]').forEach(function (form) {
		var input = form.querySelector('input[type="email"]');
		var msg = form.querySelector('[data-typee-newsletter-msg]');
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!input || !msg) {
				return;
			}
			var val = (input.value || '').trim();
			if (!val || val.indexOf('@') === -1) {
				msg.textContent = 'Vui lòng nhập địa chỉ email hợp lệ.';
				msg.hidden = false;
				input.focus();
				return;
			}
			msg.textContent = 'Cảm ơn bạn đã đăng ký nhận cẩm nang modding từ TYPEE Lab!';
			msg.hidden = false;
			input.value = '';
		});
	});
})();
