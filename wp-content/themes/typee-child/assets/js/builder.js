/**
 * TYPEE Custom Builder – 4 Bước (Kit → Switch → Keycap → Kiểm tra) + Studio 3D Exploded Preview (tĩnh, tách lớp).
 * Bước: 01 Khung Kit → 02 Switch cơ học → 03 Keycap Profile → 04 Kiểm tra & Hoàn tất.
 * - Dữ liệu linh kiện: JSON do PHP sinh từ WooCommerce (#typee-builder-data)
 * - Tương thích: kiểm tra tức thì phía client + xác nhận bằng API typee-core /typee/v1/validate
 * - Preview 3D tách lớp tĩnh: tự cập nhật tên linh kiện & màu sắc mỗi khi khách tích chọn Kit / Switch / Keycap.
 */
(function ($) {
	'use strict';
	var root = document.querySelector('[data-typee-builder]');
	if (!root) { return; }
	var CFG = JSON.parse(document.getElementById('typee-builder-data').textContent);
	var CAT = CFG.catalog;
	var store = window.TYPEE_STORE || { get: function () { return []; }, set: function () {} };
	var $q = function (sel) { return root.querySelector(sel); };
	var PAGE = 12;

	var STEPS = [
		{ key: 'kit', title: 'Chọn Khung Kit', desc: 'Khung Kit quyết định layout, mạch PCB và kiểu mount. Các bước sau sẽ được kiểm tra tương thích theo Kit bạn chọn.' },
		{ key: 'switch', title: 'Chọn Switch cơ học', desc: 'Switch không khớp chân với mạch của Kit sẽ bị khóa. Số gói được tự tính theo layout.' },
		{ key: 'keycap', title: 'Chọn bộ Keycap', desc: 'Hệ thống chặn bộ keycap thiếu phím và cảnh báo nếu có thể thiếu phím cho layout của Kit.' },
		{ key: 'review', title: 'Kiểm tra & Hoàn tất', desc: 'Đối chiếu toàn bộ linh kiện, thông số tương thích EAV và ưu đãi Custom Bundle -5% trước khi thêm trọn bộ vào giỏ hàng.' }
	];

	var state = { step: 1, kit: null, kitVar: null, sw: null, swVar: null, packs: 0, keycap: null, keycapVar: null, buildId: '' };
	var ui = { filter: {}, search: '', shown: PAGE, loaded: null, view: 'exploded', photoFocus: 'kit' };
	var validation = { status: 'idle', errors: [], warnings: [], details: null };

	/* ---------- Tiện ích ---------- */
	function money(n) { return Math.round(n || 0).toLocaleString('vi-VN') + CFG.currency; }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function byId(list, id) { id = +id; for (var i = 0; i < list.length; i++) { if (list[i].id === id) { return list[i]; } } return null; }
	function varOf(item, vid) { return item && vid ? byId(item.vars, vid) : null; }
	function priceOf(item, vid) { var v = varOf(item, vid); return v ? v.price : (item ? item.price : 0); }
	function kitItem() { return byId(CAT.kit, state.kit); }
	function swItem() { return byId(CAT.switch, state.sw); }
	function kcItem() { return byId(CAT.keycap, state.keycap); }
	function kitLayout() { var k = kitItem(); return k ? (k.specs.layout || '') : ''; }
	function minSwitches() { var l = kitLayout(); return l ? (CFG.minSwitches[l] || CFG.minSwitches._default) : 0; }
	function packSize() { var v = varOf(swItem(), state.swVar); return v && v.pack ? v.pack : 35; }
	function minPacks() { var need = minSwitches(); return need ? Math.max(1, Math.ceil(need / packSize())) : 1; }
	function has(str, needle) { return String(str || '').toLowerCase().indexOf(needle) > -1; }
	function matchAny(str, words) { var s = String(str || '').toLowerCase(); for (var i = 0; i < words.length; i++) { if (s.indexOf(words[i]) > -1) { return true; } } return false; }
	function newId() { return 'TYP-' + Date.now().toString(36).toUpperCase().slice(-5) + Math.random().toString(36).slice(2, 4).toUpperCase(); }

	/* ---------- Tương thích phía client (đồng bộ với TYPEE_Rule_Engine) ---------- */
	function pinBlocked(pin) {
		var k = kitItem();
		return !!(k && has(k.specs.pcb, '3-pin') && has(pin, '5-pin') && !has(pin, '3-pin'));
	}
	// Số chân pin của switch nằm ở biến thể (so-chan-pin); cha thường để trống.
	function varPin(sw, v) { return (v && v.pin) || sw.specs.pin || ''; }
	function switchBlocked(sw, vid) {
		if (!kitItem() || !sw) { return ''; }
		var msg = 'Mạch Kit 3-pin không cắm vừa switch 5-pin';
		if (vid) { return pinBlocked(varPin(sw, byId(sw.vars, vid))) ? msg : ''; }
		if (sw.vars && sw.vars.length) {
			return sw.vars.every(function (v) { return pinBlocked(varPin(sw, v)); }) ? msg : '';
		}
		return pinBlocked(sw.specs.pin || '') ? msg : '';
	}
	function keycapBlocked(kc) {
		var l = kitLayout().toLowerCase(), sl = kc ? String(kc.specs.supported_layout || '').toLowerCase() : '';
		if (!kc || !l || !sl) { return ''; }
		var needs = ['75%', 'tkl', '96%', '98%', 'fullsize', 'alice'].indexOf(l) > -1;
		var compact = has(sl, '60%') || has(sl, '65%');
		var covers = ['full', 'all', '130', '135', '140', 'tkl', '75%', '96%', '98%', '104', '108', l].some(function (n) { return has(sl, n); });
		return (needs && compact && !covers) ? 'Bộ keycap (' + kc.specs.supported_layout + ') không đủ phím cho layout ' + kitLayout() : '';
	}
	function keycapWarning(kc) {
		var l = kitLayout().toLowerCase();
		if (!kc || !l || keycapBlocked(kc)) { return ''; }
		var sl = String(kc.specs.supported_layout || '').toLowerCase();
		if (['65%', '75%', '96%', '98%', 'alice'].indexOf(l) > -1 && has(sl, '104') && !has(sl, '130') && !has(sl, 'full')) { return 'Có thể thiếu Shift 1.75u / Alt-Fn 1u cho layout ' + kitLayout(); }
		return '';
	}

	/* ---------- Nhận diện tông màu 3D theo tên & biến thể sản phẩm ---------- */
	function detectCaseTheme(k, kv) {
		var txt = (k ? k.name + ' ' + (k.specs.color || '') : '') + ' ' + (kv ? kv.label : '');
		if (matchAny(txt, ['1989', 'retro', 'beige', 'cream', 'kem', 'sand', 'ivory', 'linen'])) {
			return { top: '#e7dfd0', topHi: '#f4eee2', side: '#bfb49f', border: 'rgba(255,255,255,.55)', text: '#4a4337', pcb: '#23201b', glow: 'rgba(245,158,11,.55)' };
		}
		if (matchAny(txt, ['white', 'trắng', 'e-white', 'milk', 'snow', 'pearl', 'bạch'])) {
			return { top: '#ebedf2', topHi: '#ffffff', side: '#c5cbd6', border: 'rgba(255,255,255,.75)', text: '#334155', pcb: '#181c26', glow: 'rgba(56,189,248,.55)' };
		}
		if (matchAny(txt, ['silver', 'bạc', 'raw', 'titanium', 'gray', 'grey', 'xám', 'gunmetal'])) {
			return { top: '#94a3b8', topHi: '#cbd5e1', side: '#64748b', border: 'rgba(255,255,255,.45)', text: '#0f172a', pcb: '#121620', glow: 'rgba(148,163,184,.55)' };
		}
		if (matchAny(txt, ['navy', 'blue', 'xanh dương', 'cobalt', 'ocean', 'ice', 'sky'])) {
			return { top: '#1e3a5f', topHi: '#2c5282', side: '#10233d', border: 'rgba(147,197,253,.32)', text: '#dbeafe', pcb: '#0b1526', glow: 'rgba(56,189,248,.7)' };
		}
		if (matchAny(txt, ['green', 'xanh lá', 'olive', 'forest', 'pine', 'matcha', 'emerald'])) {
			return { top: '#244034', topHi: '#325a49', side: '#15271f', border: 'rgba(167,243,208,.28)', text: '#d1fae5', pcb: '#0e1915', glow: 'rgba(16,185,129,.65)' };
		}
		if (matchAny(txt, ['red', 'đỏ', 'burgundy', 'crimson', 'wine', 'maroon'])) {
			return { top: '#6e1d26', topHi: '#932633', side: '#441016', border: 'rgba(254,202,202,.28)', text: '#fee2e2', pcb: '#190b0e', glow: 'rgba(239,68,68,.7)' };
		}
		if (matchAny(txt, ['pink', 'hồng', 'rose', 'sakura', 'blush', 'peach'])) {
			return { top: '#eab5c5', topHi: '#f8d0dc', side: '#c5899b', border: 'rgba(255,255,255,.55)', text: '#5c2638', pcb: '#241820', glow: 'rgba(244,114,182,.65)' };
		}
		if (matchAny(txt, ['purple', 'tím', 'lavender', 'lilac', 'violet', 'nebula'])) {
			return { top: '#433063', topHi: '#5b4185', side: '#291c3e', border: 'rgba(221,214,254,.3)', text: '#ede9fe', pcb: '#130e1f', glow: 'rgba(168,85,247,.7)' };
		}
		if (matchAny(txt, ['cu', 'copper', 'gold', 'brass', 'đồng', 'vàng'])) {
			return { top: '#8c6239', topHi: '#b88450', side: '#593c21', border: 'rgba(254,243,199,.38)', text: '#fef3c7', pcb: '#1c150f', glow: 'rgba(245,158,11,.7)' };
		}
		if (matchAny(txt, ['acrylic', 'clear', 'polycarbonate', 'frosted', 'trong'])) {
			return { top: 'rgba(226,232,240,.52)', topHi: 'rgba(255,255,255,.72)', side: 'rgba(148,163,184,.58)', border: 'rgba(255,255,255,.65)', text: '#f8fafc', pcb: '#121826', glow: 'rgba(99,102,241,.75)' };
		}
		return { top: '#252a38', topHi: '#343b4e', side: '#12151e', border: 'rgba(255,255,255,.16)', text: 'rgba(241,245,249,.75)', pcb: '#0e121a', glow: 'rgba(255,87,34,.68)' };
	}

	function detectSwitchTheme(sw) {
		if (!sw) { return { housing: 'rgba(255,255,255,.86)', stem: '#ff5722' }; }
		var txt = sw.name + ' ' + (sw.specs.switch_type || '');
		var stem = '#ff5722', housing = 'rgba(255,255,255,.9)';
		if (matchAny(txt, ['strawberry', 'rose', 'pink', 'sakura', 'hồng', 'peach', 'coral'])) { stem = '#fb7185'; housing = 'rgba(255,241,242,.92)'; }
		else if (matchAny(txt, ['red', 'đỏ', 'crimson', 'ruby', 'wine'])) { stem = '#ef4444'; }
		else if (matchAny(txt, ['yellow', 'vàng', 'banana', 'lemon', 'gold', 'honey', 'butter', 'cream'])) { stem = '#facc15'; housing = 'rgba(254,252,232,.92)'; }
		else if (matchAny(txt, ['green', 'matcha', 'mint', 'jade', 'emerald', 'xanh lá', 'kiwi', 'lime'])) { stem = '#22c55e'; housing = 'rgba(240,253,244,.9)'; }
		else if (matchAny(txt, ['blue', 'aqua', 'ice', 'sky', 'cyan', 'xanh dương', 'ocean', 'glacier'])) { stem = '#38bdf8'; housing = 'rgba(240,249,255,.9)'; }
		else if (matchAny(txt, ['purple', 'tím', 'grape', 'lavender', 'taro', 'violet', 'wisteria'])) { stem = '#a855f7'; housing = 'rgba(250,245,255,.9)'; }
		else if (matchAny(txt, ['brown', 'nâu', 'coffee', 'mocha', 'cocoa', 'panda'])) { stem = '#b45309'; housing = 'rgba(255,251,235,.92)'; }
		else if (matchAny(txt, ['black', 'ink', 'obsidian', 'dark', 'smoke', 'đen', 'oil'])) { stem = '#334155'; housing = 'rgba(71,85,105,.82)'; }
		else if (matchAny(txt, ['white', 'ivory', 'milk', 'snow', 'trắng'])) { stem = '#e2e8f0'; }
		else if (has(txt, 'tactile')) { stem = '#a855f7'; }
		else if (has(txt, 'clicky')) { stem = '#38bdf8'; }
		return { housing: housing, stem: stem };
	}

	function detectKeycapTheme(kc, kcv) {
		var txt = (kc ? kc.name + ' ' + (kc.specs.color || '') : '') + ' ' + (kcv ? kcv.label : '');
		if (matchAny(txt, ['retro', '1989', '9009', 'beige', 'classic', 'mac', 'apple', 'vintage'])) {
			return { alpha: '#ede7da', alphaSide: '#c6bdae', alphaText: '#33302b', mod: '#c8c1b4', modSide: '#9d9688', modText: '#2c2924', accent: '#d9532f', accentSide: '#9c3418', accentText: '#fff', space: '#ede7da', spaceSide: '#c6bdae' };
		}
		if (matchAny(txt, ['botanical', 'matcha', 'green', 'forest', 'olive', 'xanh lá', 'camping'])) {
			return { alpha: '#eef2eb', alphaSide: '#c5d0be', alphaText: '#23362a', mod: '#3b5b49', modSide: '#243a2e', modText: '#e6f4ea', accent: '#76a68a', accentSide: '#4d775f', accentText: '#0f1f16', space: '#3b5b49', spaceSide: '#243a2e' };
		}
		if (matchAny(txt, ['pink', 'sakura', 'peach', 'hồng', 'strawberry', 'rose', 'cute'])) {
			return { alpha: '#fff5f7', alphaSide: '#e4c2cb', alphaText: '#6b2c40', mod: '#f3b7c8', modSide: '#c78398', modText: '#581c30', accent: '#ec4899', accentSide: '#be185d', accentText: '#fff', space: '#f3b7c8', spaceSide: '#c78398' };
		}
		if (matchAny(txt, ['blue', 'ocean', 'striker', 'navy', 'ice', 'sky', 'xanh', 'sea', 'wave'])) {
			return { alpha: '#eff6ff', alphaSide: '#bfdbfe', alphaText: '#1e3a8a', mod: '#1d4ed8', modSide: '#1e3a8a', modText: '#eff6ff', accent: '#38bdf8', accentSide: '#0284c7', accentText: '#082f49', space: '#1d4ed8', spaceSide: '#1e3a8a' };
		}
		if (matchAny(txt, ['purple', 'tím', 'eva', 'mecha', 'taro', 'lavender', 'vapor', 'cyber'])) {
			return { alpha: '#f5f3ff', alphaSide: '#d6ccfa', alphaText: '#3b1d70', mod: '#4c1d95', modSide: '#2e1065', modText: '#ede9fe', accent: '#22c55e', accentSide: '#15803d', accentText: '#052e16', space: '#6d28d9', spaceSide: '#4c1d95' };
		}
		if (matchAny(txt, ['red', 'samurai', 'crimson', 'đỏ', 'darling', 'akko'])) {
			return { alpha: '#27272e', alphaSide: '#141418', alphaText: '#f5f5f7', mod: '#7f1d1d', modSide: '#450a0a', modText: '#fef2f2', accent: '#ef4444', accentSide: '#b91c1c', accentText: '#fff', space: '#7f1d1d', spaceSide: '#450a0a' };
		}
		if (matchAny(txt, ['white', 'bow', 'trắng', 'milk', 'minimal', 'snow', 'wooting'])) {
			return { alpha: '#f8fafc', alphaSide: '#cbd5e1', alphaText: '#1e293b', mod: '#e2e8f0', modSide: '#94a3b8', modText: '#334155', accent: '#ff5722', accentSide: '#c23a10', accentText: '#fff', space: '#f8fafc', spaceSide: '#cbd5e1' };
		}
		if (matchAny(txt, ['yellow', 'vàng', 'bee', 'honey', 'gold', 'bumble'])) {
			return { alpha: '#fefce8', alphaSide: '#dfd69c', alphaText: '#3f3406', mod: '#27272a', modSide: '#111114', modText: '#fef08a', accent: '#eab308', accentSide: '#a16207', accentText: '#18181b', space: '#eab308', spaceSide: '#a16207' };
		}
		return { alpha: '#2c3140', alphaSide: '#161923', alphaText: '#edf2f7', mod: '#1c202c', modSide: '#0e1118', modText: '#cbd5e1', accent: '#ff5722', accentSide: '#b83209', accentText: '#ffffff', space: '#2c3140', spaceSide: '#161923' };
	}

	/* ---------- Sơ đồ hàng phím chuẩn cho từng Layout ---------- */
	function rowsForLayout(layout) {
		var rNum = [
			{ l: 'ESC', t: 'accent' }, { l: '1' }, { l: '2' }, { l: '3' }, { l: '4' }, { l: '5' }, { l: '6' }, { l: '7' }, { l: '8' }, { l: '9' }, { l: '0' }, { l: '-' }, { l: '=' }, { l: 'BKSP', u: 2, t: 'mod' }
		];
		var rQ = [
			{ l: 'TAB', u: 1.5, t: 'mod' }, { l: 'Q' }, { l: 'W' }, { l: 'E' }, { l: 'R' }, { l: 'T' }, { l: 'Y' }, { l: 'U' }, { l: 'I' }, { l: 'O' }, { l: 'P' }, { l: '[' }, { l: ']' }, { l: '\\', u: 1.5, t: 'mod' }
		];
		var rA = [
			{ l: 'CAPS', u: 1.75, t: 'mod' }, { l: 'A' }, { l: 'S' }, { l: 'D' }, { l: 'F' }, { l: 'G' }, { l: 'H' }, { l: 'J' }, { l: 'K' }, { l: 'L' }, { l: ';' }, { l: "'" }, { l: 'ENTER', u: 2.25, t: 'accent' }
		];
		var rZ = [
			{ l: 'SHIFT', u: 2.25, t: 'mod' }, { l: 'Z' }, { l: 'X' }, { l: 'C' }, { l: 'V' }, { l: 'B' }, { l: 'N' }, { l: 'M' }, { l: ',' }, { l: '.' }, { l: '/' }, { l: 'SHIFT', u: 2.75, t: 'mod' }
		];
		var rBot = [
			{ l: 'CTRL', u: 1.25, t: 'mod' }, { l: 'WIN', u: 1.25, t: 'mod' }, { l: 'ALT', u: 1.25, t: 'mod' }, { l: '', u: 6.25, t: 'space' }, { l: 'ALT', u: 1.25, t: 'mod' }, { l: 'FN', u: 1.25, t: 'mod' }, { l: 'CTRL', u: 1.25, t: 'mod' }
		];
		var rFn = [
			{ l: 'ESC', t: 'accent' }, { l: 'F1', t: 'mod' }, { l: 'F2', t: 'mod' }, { l: 'F3', t: 'mod' }, { l: 'F4', t: 'mod' },
			{ l: 'F5' }, { l: 'F6' }, { l: 'F7' }, { l: 'F8' },
			{ l: 'F9', t: 'mod' }, { l: 'F10', t: 'mod' }, { l: 'F11', t: 'mod' }, { l: 'F12', t: 'mod' }, { l: 'DEL', t: 'mod' }
		];

		if (layout === '60%') {
			return [rNum, rQ, rA, rZ, rBot];
		}
		if (layout === '65%') {
			return [
				rNum.concat([{ l: 'DEL', t: 'mod' }]),
				rQ.concat([{ l: 'PGU', t: 'mod' }]),
				rA.concat([{ l: 'PGD', t: 'mod' }]),
				rZ.slice(0, -1).concat([{ l: 'SHFT', u: 1.75, t: 'mod' }, { l: '↑', t: 'accent' }, { l: 'END', t: 'mod' }]),
				[{ l: 'CTRL', u: 1.25, t: 'mod' }, { l: 'WIN', u: 1.25, t: 'mod' }, { l: 'ALT', u: 1.25, t: 'mod' }, { l: '', u: 6.25, t: 'space' }, { l: 'FN', t: 'mod' }, { l: '←', t: 'mod' }, { l: '↓', t: 'mod' }, { l: '→', t: 'mod' }]
			];
		}
		if (layout === 'TKL') {
			return [
				rFn.concat([{ l: 'PRT', t: 'mod' }, { l: 'SCR', t: 'mod' }, { l: 'PAU', t: 'mod' }]),
				[{ l: '`', t: 'mod' }].concat(rNum.slice(1), [{ l: 'INS', t: 'mod' }, { l: 'HM', t: 'mod' }, { l: 'PU', t: 'mod' }]),
				rQ.concat([{ l: 'DEL', t: 'mod' }, { l: 'END', t: 'mod' }, { l: 'PD', t: 'mod' }]),
				rA.concat([{ l: '', u: 1, t: 'mod' }, { l: '', u: 1, t: 'mod' }, { l: '', u: 1, t: 'mod' }]),
				rZ.concat([{ l: '', t: 'mod' }, { l: '↑', t: 'accent' }, { l: '', t: 'mod' }]),
				rBot.concat([{ l: '←', t: 'mod' }, { l: '↓', t: 'mod' }, { l: '→', t: 'mod' }])
			];
		}
		if (layout === '96%' || layout === '98%' || layout === 'Fullsize') {
			return [
				rFn.concat([{ l: 'HM', t: 'mod' }, { l: 'END', t: 'mod' }, { l: 'PU', t: 'mod' }, { l: 'PD', t: 'mod' }]),
				[{ l: '`', t: 'mod' }].concat(rNum.slice(1), [{ l: 'NM', t: 'mod' }, { l: '/', t: 'mod' }, { l: '*', t: 'mod' }, { l: '-', t: 'mod' }]),
				rQ.concat([{ l: '7' }, { l: '8' }, { l: '9' }, { l: '+', t: 'mod' }]),
				rA.concat([{ l: '4' }, { l: '5' }, { l: '6' }, { l: '+', t: 'mod' }]),
				rZ.slice(0, -1).concat([{ l: 'SHFT', u: 1.75, t: 'mod' }, { l: '↑', t: 'accent' }, { l: '1' }, { l: '2' }, { l: '3' }, { l: 'ENT', t: 'accent' }]),
				[{ l: 'CTRL', u: 1.25, t: 'mod' }, { l: 'WIN', u: 1.25, t: 'mod' }, { l: 'ALT', u: 1.25, t: 'mod' }, { l: '', u: 6.25, t: 'space' }, { l: '←', t: 'mod' }, { l: '↓', t: 'mod' }, { l: '→', t: 'mod' }, { l: '0', u: 2 }, { l: '.' }]
			];
		}
		return [
			rFn,
			[{ l: '`', t: 'mod' }].concat(rNum.slice(1), [{ l: 'HM', t: 'mod' }]),
			rQ.concat([{ l: 'PGU', t: 'mod' }]),
			rA.concat([{ l: 'PGD', t: 'mod' }]),
			rZ.slice(0, -1).concat([{ l: 'SHFT', u: 1.75, t: 'mod' }, { l: '↑', t: 'accent' }, { l: 'END', t: 'mod' }]),
			[{ l: 'CTRL', u: 1.25, t: 'mod' }, { l: 'WIN', u: 1.25, t: 'mod' }, { l: 'ALT', u: 1.25, t: 'mod' }, { l: '', u: 6.25, t: 'space' }, { l: 'FN', t: 'mod' }, { l: '←', t: 'mod' }, { l: '↓', t: 'mod' }, { l: '→', t: 'mod' }]
		];
	}

	/* ---------- Danh sách theo bước ---------- */
	function listFor(stepKey) {
		var list = stepKey === 'kit' ? CAT.kit : stepKey === 'switch' ? CAT.switch : stepKey === 'keycap' ? CAT.keycap : [];
		var f = ui.filter[stepKey] || {}, q = ui.search.trim().toLowerCase();
		return list.filter(function (it) {
			for (var k in f) { if (f[k] && (it.specs[k] || '').indexOf(f[k]) === -1) { return false; } }
			if (q && (it.name + ' ' + it.sku).toLowerCase().indexOf(q) === -1) { return false; }
			return true;
		});
	}
	var FILTER_KEYS = { kit: [['layout', 'Layout'], ['mount', 'Mounting']], switch: [['switch_type', 'Dạng switch'], ['pin', 'Số chân']], keycap: [['profile', 'Profile'], ['material', 'Chất liệu']] };

	function renderFilters(stepKey) {
		var box = $q('[data-b-filters]'), keys = FILTER_KEYS[stepKey];
		if (!keys) { box.innerHTML = ''; return; }
		var list = stepKey === 'kit' ? CAT.kit : stepKey === 'switch' ? CAT.switch : CAT.keycap;
		var f = ui.filter[stepKey] || {};
		box.innerHTML = keys.map(function (k) {
			var counts = {};
			list.forEach(function (it) { var v = it.specs[k[0]]; if (v) { counts[v] = (counts[v] || 0) + 1; } });
			var vals = Object.keys(counts).sort(function (a, b) { return counts[b] - counts[a]; }).slice(0, 8);
			if (!vals.length) { return ''; }
			return '<div class="ty-bfilter"><span class="ty-bfilter__label">' + esc(k[1]) + '</span><div class="ty-pills">' +
				'<button type="button" class="ty-pill" data-f="' + k[0] + '" data-v="" aria-pressed="' + (!f[k[0]]) + '">Tất cả</button>' +
				vals.map(function (v) { return '<button type="button" class="ty-pill" data-f="' + k[0] + '" data-v="' + esc(v) + '" aria-pressed="' + (f[k[0]] === v) + '">' + esc(v) + ' <small>' + counts[v] + '</small></button>'; }).join('') +
				'</div></div>';
		}).join('');
	}

	function itemCard(stepKey, it) {
		var selected = (stepKey === 'kit' && state.kit === it.id) || (stepKey === 'switch' && state.sw === it.id) || (stepKey === 'keycap' && state.keycap === it.id);
		var blocked = stepKey === 'switch' ? switchBlocked(it) : stepKey === 'keycap' ? keycapBlocked(it) : '';
		var warn = stepKey === 'keycap' ? keycapWarning(it) : '';
		var chips = Object.keys(it.specs).slice(0, 4).map(function (k) { return '<li>' + esc(it.specs[k]) + '</li>'; }).join('');
		var price = it.vars.length > 1 ? 'Từ ' + money(it.price) : money(it.price);
		if (stepKey === 'switch' && it.vars.length) { price = 'Từ ' + money(it.price) + ' <small>/ gói</small>'; }
		var extra = '';
		if (selected && it.vars.length) {
			var cur = stepKey === 'kit' ? state.kitVar : stepKey === 'switch' ? state.swVar : state.keycapVar;
			extra += '<label class="ty-bitem__varlabel">' + (stepKey === 'switch' ? 'Quy cách gói' : 'Phiên bản') +
				'<select class="ty-select" data-var="' + stepKey + '">' + it.vars.map(function (v) {
					var vb = stepKey === 'switch' && pinBlocked(varPin(it, v));
					return '<option value="' + v.id + '"' + (v.id === cur ? ' selected' : '') + (v.stock && !vb ? '' : ' disabled') + '>' + esc(v.label || ('#' + v.id)) + ' – ' + money(v.price) + (v.stock ? (vb ? ' (không tương thích)' : '') : ' (hết hàng)') + '</option>';
				}).join('') + '</select></label>';
		}
		if (selected && stepKey === 'switch') {
			extra += '<div class="ty-bitem__packs"><span>Số gói</span><div class="ty-qty"><button type="button" class="ty-qty__btn" data-pack="-1" aria-label="Bớt 1 gói"' + (state.packs <= minPacks() ? ' disabled' : '') + '>−</button><output>' + state.packs + '</output><button type="button" class="ty-qty__btn" data-pack="1" aria-label="Thêm 1 gói">+</button></div>' +
				'<span class="ty-help">' + (state.packs * packSize()) + ' switch' + (minSwitches() ? ' / cần ≥ ' + minSwitches() : '') + '</span></div>';
		}
		return '<article class="ty-bitem' + (selected ? ' is-selected' : '') + (blocked ? ' is-blocked' : '') + '" data-id="' + it.id + '">' +
			'<img class="ty-bitem__img" src="' + esc(it.img) + '" alt="" width="64" height="64" loading="lazy" decoding="async">' +
			'<div class="ty-bitem__body">' +
			'<div class="ty-bitem__meta"><span class="ty-mono">' + esc(it.sku) + '</span>' + (selected ? '<span class="ty-badge ty-badge--accent">✓ ĐÃ CHỌN</span>' : '') + (blocked ? '<span class="ty-badge ty-badge--danger">Không tương thích</span>' : '') + (warn ? '<span class="ty-badge ty-badge--warning">Cảnh báo</span>' : '') + '</div>' +
			'<h3 class="ty-bitem__name"><a href="' + esc(it.url) + '" target="_blank" rel="noopener">' + esc(it.name) + '</a></h3>' +
			'<div class="ty-bitem__price">' + price + '</div>' +
			(chips ? '<ul class="ty-card__specs ty-bitem__specs">' + chips + '</ul>' : '') +
			(blocked ? '<p class="ty-error">' + esc(blocked) + '</p>' : '') + (warn ? '<p class="ty-help">' + esc(warn) + '</p>' : '') +
			extra +
			'<div class="ty-bitem__actions">' + (selected
				? '<button type="button" class="ty-btn ty-btn--soft ty-bitem__btn" data-unpick="' + stepKey + '">Bỏ chọn</button>'
				: '<button type="button" class="ty-btn ty-btn--dark ty-bitem__btn" data-pick="' + it.id + '"' + (blocked || !it.stock ? ' disabled' : '') + '>' + (it.stock ? 'Chọn linh kiện này' : 'Hết hàng') + '</button>') +
			'</div></div></article>';
	}

	function reviewHtml() {
		var k = kitItem(), sw = swItem(), kc = kcItem(), t = totals();
		var kv = varOf(k, state.kitVar), sv = varOf(sw, state.swVar), cv = varOf(kc, state.keycapVar);
		function row(n, label, name, sub, price, step) {
			return '<article class="ty-bitem' + (name ? ' is-selected' : '') + '"><div class="ty-bitem__body">' +
				'<div class="ty-bitem__meta"><span class="ty-mono">' + n + ' · ' + label + '</span></div>' +
				'<h3 class="ty-bitem__name">' + (name ? esc(name) : 'Chưa chọn') + '</h3>' + (sub ? '<p class="ty-help">' + esc(sub) + '</p>' : '') +
				'<div class="ty-bitem__price">' + (name ? money(price) : '--') + '</div>' +
				'<div class="ty-bitem__actions"><button type="button" class="ty-btn ty-btn--soft ty-bitem__btn" data-goto="' + step + '">' + (name ? 'Đổi linh kiện' : 'Chọn ngay') + '</button></div></div></article>';
		}
		var st = validation.status, note;
		if (st === 'bad') { note = '<p class="ty-error">' + validation.errors.map(esc).join('<br>') + '</p>'; }
		else if (st === 'warn') { note = '<p class="ty-help">' + validation.warnings.map(esc).join('<br>') + '</p>'; }
		else if (st === 'ok') { note = '<p class="ty-help">✓ Tương thích hoàn hảo: chân switch, số lượng và layout keycap đều khớp.</p>'; }
		else if (st === 'checking') { note = '<p class="ty-help">Đang kiểm tra tương thích…</p>'; }
		else { note = '<p class="ty-help">Chọn đủ Kit, Switch và Keycap để hệ thống kiểm tra tương thích.</p>'; }
		return row('01', 'KHUNG KIT', k ? k.name : '', kv ? kv.label : '', t.kit, 1) +
			row('02', 'SWITCH × ' + state.packs + ' GÓI', sw ? sw.name : '', sw ? (sv && sv.label ? sv.label + ' · ' : '') + (state.packs * packSize()) + ' switch' : '', t.sw, 2) +
			row('03', 'BỘ KEYCAP', kc ? kc.name : '', cv ? cv.label : (kc ? kc.specs.profile : ''), t.kc, 3) + note;
	}

	function renderList() {
		var s = STEPS[state.step - 1], box = $q('[data-b-list]'), more = $q('[data-b-more]');
		var isReview = s.key === 'review';
		$q('[data-b-search]').hidden = isReview;
		$q('[data-b-filters]').hidden = isReview;
		if (isReview) {
			$q('[data-b-count]').textContent = 'Tổng kết BOM';
			box.innerHTML = reviewHtml();
			more.hidden = true;
			return;
		}
		var items = listFor(s.key);
		var selId = s.key === 'kit' ? state.kit : s.key === 'switch' ? state.sw : state.keycap;
		if (ui.freeze && ui.order) {
			// Đang chọn: giữ đúng thứ tự đang hiển thị để thẻ không nhảy chỗ.
			var pos = function (id) { var i = ui.order.indexOf(id); return i < 0 ? 1e9 : i; };
			items.sort(function (a, b) { return pos(a.id) - pos(b.id); });
		} else {
			items.sort(function (a, b) { return (b.id === selId) - (a.id === selId); });
		}
		ui.order = items.map(function (it) { return it.id; });
		$q('[data-b-count]').textContent = items.length + ' linh kiện';
		box.innerHTML = items.length ? items.slice(0, ui.shown).map(function (it) { return itemCard(s.key, it); }).join('')
			: '<div class="ty-empty"><strong>Không có linh kiện phù hợp bộ lọc.</strong><button type="button" class="ty-btn ty-btn--soft" data-clear>Xóa bộ lọc</button></div>';
		more.hidden = items.length <= ui.shown;
	}

	/* ---------- Tiêu đề bước hiện tại ---------- */
	function renderStepper() {
		var s = STEPS[state.step - 1];
		$q('[data-b-eyebrow]').textContent = 'CẤU HÌNH BƯỚC ' + ('0' + state.step).slice(-2);
		$q('[data-b-title]').textContent = s.title;
		$q('[data-b-desc]').textContent = s.desc;
	}

	/* ---------- Studio 3D Exploded Preview (tĩnh, tách lớp, đổi tên động) ---------- */
	var bannerTimer = null;
	function showStageBanner(msg, tone) {
		var el = $q('[data-b-stage-banner]');
		if (!el) { return; }
		el.textContent = msg;
		el.setAttribute('data-tone', tone || 'ok');
		el.hidden = false;
		clearTimeout(bannerTimer);
		bannerTimer = setTimeout(function () { el.hidden = true; }, 3200);
	}

	function triggerMountAnim(partKey) {
		var kb3d = $q('[data-b-kb3d]');
		if (!kb3d || !partKey) { return; }
		var cls = partKey === 'kit' ? 'is-anim-kit' : partKey === 'switch' ? 'is-anim-sw' : 'is-anim-kc';
		kb3d.classList.remove('is-anim-kit', 'is-anim-sw', 'is-anim-kc');
		void kb3d.offsetWidth;
		kb3d.classList.add(cls);
		setTimeout(function () { kb3d.classList.remove(cls); }, 600);
	}

	var lastRenderedLayout = '';
	function buildKb3dGeometry(layout) {
		if (layout === lastRenderedLayout) { return; }
		lastRenderedLayout = layout;
		var rows = rowsForLayout(layout);
		var pcbEl = $q('[data-b-pcb-grid]'), swEl = $q('[data-b-sw-grid]'), kcEl = $q('[data-b-kc-grid]');
		var pcbHtml = '', swHtml = '', kcHtml = '';
		rows.forEach(function (row) {
			var pRow = '', sRow = '', kRow = '';
			row.forEach(function (key) {
				var u = key.u || 1;
				var cls = key.t ? ' is-' + key.t : '';
				pRow += '<span class="ty-kb3d__socket" style="--u:' + u + '"></span>';
				sRow += '<span class="ty-kb3d__sw" style="--u:' + u + '"><span class="ty-kb3d__sw-body"><span class="ty-kb3d__sw-stem"></span></span></span>';
				kRow += '<span class="ty-kb3d__cap' + cls + '" style="--u:' + u + '">' + esc(key.l || '') + '</span>';
			});
			pcbHtml += '<div class="ty-kb3d__row">' + pRow + '</div>';
			swHtml += '<div class="ty-kb3d__row">' + sRow + '</div>';
			kcHtml += '<div class="ty-kb3d__row">' + kRow + '</div>';
		});
		if (pcbEl) { pcbEl.innerHTML = pcbHtml; }
		if (swEl) { swEl.innerHTML = swHtml; }
		if (kcEl) { kcEl.innerHTML = kcHtml; }
	}

	function renderDock() {
		var k = kitItem(), sw = swItem(), kc = kcItem();
		var slots = [
			{ step: 1, key: 'kit', num: '01', label: 'Khung Kit', item: k },
			{ step: 2, key: 'switch', num: '02', label: 'Switch', item: sw },
			{ step: 3, key: 'keycap', num: '03', label: 'Keycap', item: kc }
		];
		$q('[data-b-dock]').innerHTML = slots.map(function (s) {
			var mounted = !!s.item;
			var active = (ui.view === 'photo' ? ui.photoFocus === s.key : state.step === s.step);
			var thumb = mounted
				? '<img class="ty-dock-slot__thumb" src="' + esc(s.item.img) + '" alt="" width="34" height="34" loading="lazy">'
				: '<span class="ty-dock-slot__thumb">' + s.num + '</span>';
			return '<button type="button" class="ty-dock-slot' + (mounted ? ' is-mounted' : ' is-empty') + (active ? ' is-active' : '') + '" data-b-dock-slot="' + s.key + '" data-dock-step="' + s.step + '">' +
				thumb +
				'<span class="ty-dock-slot__info">' +
				'<span class="ty-dock-slot__kicker">' + (mounted ? '✓ ' : '') + s.num + ' · ' + s.label + '</span>' +
				'<span class="ty-dock-slot__name">' + (mounted ? esc(s.item.name) : 'Chưa lắp') + '</span>' +
				'</span></button>';
		}).join('');
	}

	function renderPreview() {
		var k = kitItem(), sw = swItem(), kc = kcItem();
		var kv = varOf(k, state.kitVar), kcv = varOf(kc, state.keycapVar);
		var layout = kitLayout() || '75%';
		var stage = $q('[data-b-stage]'), showcase = $q('[data-b-scene3d]'), photoView = $q('[data-b-photo-view]');
		var kb3d = $q('[data-b-kb3d]');

		$q('[data-b-layout-chip]').textContent = 'Layout: ' + (kitLayout() || '—');
		stage.setAttribute('data-view', ui.view);

		root.querySelectorAll('[data-b-view]').forEach(function (btn) {
			var on = btn.getAttribute('data-b-view') === ui.view;
			btn.classList.toggle('is-active', on);
			btn.setAttribute('aria-selected', on ? 'true' : 'false');
		});

		showcase.hidden = ui.view === 'photo';
		photoView.hidden = ui.view !== 'photo';

		buildKb3dGeometry(layout);
		kb3d.setAttribute('data-layout', layout);
		kb3d.setAttribute('data-has-kit', k ? '1' : '0');
		kb3d.setAttribute('data-has-sw', sw ? '1' : '0');
		kb3d.setAttribute('data-has-kc', kc ? '1' : '0');

		var ct = detectCaseTheme(k, kv);
		var st = detectSwitchTheme(sw);
		var kt = detectKeycapTheme(kc, kcv);

		kb3d.style.setProperty('--case-top', ct.top);
		kb3d.style.setProperty('--case-top-hi', ct.topHi);
		kb3d.style.setProperty('--case-side', ct.side);
		kb3d.style.setProperty('--case-border', ct.border);
		kb3d.style.setProperty('--case-text', ct.text);
		kb3d.style.setProperty('--pcb-bg', ct.pcb);
		kb3d.style.setProperty('--rgb-glow', ct.glow);
		kb3d.style.setProperty('--sw-housing', st.housing);
		kb3d.style.setProperty('--sw-stem', st.stem);
		kb3d.style.setProperty('--kc-alpha', kt.alpha);
		kb3d.style.setProperty('--kc-alpha-side', kt.alphaSide);
		kb3d.style.setProperty('--kc-alpha-text', kt.alphaText);
		kb3d.style.setProperty('--kc-mod', kt.mod);
		kb3d.style.setProperty('--kc-mod-side', kt.modSide);
		kb3d.style.setProperty('--kc-mod-text', kt.modText);
		kb3d.style.setProperty('--kc-accent', kt.accent);
		kb3d.style.setProperty('--kc-accent-side', kt.accentSide);
		kb3d.style.setProperty('--kc-accent-text', kt.accentText);
		kb3d.style.setProperty('--kc-space', kt.space);
		kb3d.style.setProperty('--kc-space-side', kt.spaceSide);

		$q('[data-b-kb-name]').textContent = k ? k.name : 'Chưa chọn Khung Kit';

		// Cập nhật 3 nhãn tên linh kiện tách lớp bên phải
		var tagKit = $q('[data-b-tag-kit]'), tagSw = $q('[data-b-tag-sw]'), tagKc = $q('[data-b-tag-kc]');
		tagKit.classList.toggle('is-mounted', !!k);
		$q('[data-b-tag-kit-kicker]').textContent = k ? ('✓ 01 · KIT ' + (k.specs.layout || '').toUpperCase()).trim() : '01 · KHUNG KIT';
		$q('[data-b-tag-kit-name]').textContent = k ? k.name : 'Chưa chọn Khung Kit';

		tagSw.classList.toggle('is-mounted', !!sw);
		$q('[data-b-tag-sw-kicker]').textContent = sw ? ('✓ 02 · ' + (sw.specs.switch_type || 'SWITCH').toUpperCase() + ' (' + (state.packs * packSize()) + ')') : '02 · SWITCH';
		$q('[data-b-tag-sw-name]').textContent = sw ? sw.name : 'Chưa chọn Switch';

		tagKc.classList.toggle('is-mounted', !!kc);
		$q('[data-b-tag-kc-kicker]').textContent = kc ? ('✓ 03 · ' + (kc.specs.profile || 'KEYCAP').toUpperCase()) : '03 · KEYCAP';
		$q('[data-b-tag-kc-name]').textContent = kc ? kc.name : 'Chưa chọn Keycap';

		// Ảnh thật + Footer caption theo linh kiện đang focus
		var focusItem = ui.photoFocus === 'switch' ? (sw || k || kc) : ui.photoFocus === 'keycap' ? (kc || k || sw) : (k || sw || kc);
		var img = $q('[data-b-preview-img]'), emptyPhoto = $q('[data-b-photo-empty]'), link = $q('[data-b-preview-link]');
		if (focusItem) {
			img.src = focusItem.large; img.alt = focusItem.name; img.hidden = false; emptyPhoto.hidden = true;
			link.href = focusItem.url; link.hidden = false;
			var activeVar = focusItem === k ? kv : focusItem === kc ? kcv : varOf(sw, state.swVar);
			$q('[data-b-preview-caption]').textContent = focusItem.name + (activeVar && activeVar.label ? ' · ' + activeVar.label : '');
		} else {
			img.hidden = true; emptyPhoto.hidden = false; link.hidden = true;
			$q('[data-b-preview-caption]').textContent = 'Chọn Khung Kit để xem cấu hình tách lớp 3D';
		}

		renderDock();
	}

	/* ---------- EAV, Tóm tắt & Trạng thái tương thích ---------- */
	function renderEav() {
		var k = kitItem(), sw = swItem(), kc = kcItem(), need = minSwitches(), have = state.packs * packSize();
		var rows = [
			['Layout Kit', k ? (k.specs.layout || '—') : '—', ''],
			['Mạch PCB', k ? (k.specs.pcb || '—') : '—', ''],
			['Kiểu mount', k ? (k.specs.mount || '—') : '—', ''],
			['Chân switch', sw ? (varPin(sw, varOf(sw, state.swVar)) || '—') : '—', sw ? (switchBlocked(sw, state.swVar) ? 'bad' : 'ok') : ''],
			['Số switch', sw && need ? have + ' / cần ≥ ' + need : (need ? 'cần ≥ ' + need : '—'), sw && need ? (have >= need ? 'ok' : 'bad') : ''],
			['Layout keycap', kc ? (kc.specs.supported_layout || kc.specs.profile || '—') : '—', kc ? (keycapWarning(kc) ? 'warn' : 'ok') : '']
		];
		$q('[data-b-eav]').innerHTML = rows.map(function (r) {
			return '<div class="ty-eav__row' + (r[2] ? ' is-' + r[2] : '') + '"><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>';
		}).join('');
	}

	function totals() {
		var kit = kitItem() ? priceOf(kitItem(), state.kitVar) : 0;
		var sw = swItem() ? priceOf(swItem(), state.swVar) * state.packs : 0;
		var kc = kcItem() ? priceOf(kcItem(), state.keycapVar) : 0;
		var sub = kit + sw + kc, full = !!(state.kit && state.sw && state.keycap);
		var bundle = full ? Math.round(sub * CFG.bundleRate) : 0;
		return { kit: kit, sw: sw, kc: kc, sub: sub, bundle: bundle, total: sub - bundle, full: full };
	}

	function renderSummary() {
		var t = totals(), k = kitItem(), sw = swItem(), kc = kcItem();
		var kv = varOf(k, state.kitVar);
		var rows = [
			[1, 'KHUNG KIT BAREBONE', k ? k.name : '', kv ? kv.label : (k ? k.sku : ''), k ? money(t.kit) : '--'],
			[2, 'SWITCH CƠ HỌC', sw ? sw.name : '', sw ? state.packs + ' gói × ' + packSize() + ' = ' + state.packs * packSize() + ' switch' : '', sw ? money(t.sw) : '--'],
			[3, 'BỘ KEYCAP', kc ? kc.name : '', kc ? (kc.specs.profile || kc.sku) : '', kc ? money(t.kc) : '--']
		];
		$q('[data-b-rows]').innerHTML = rows.map(function (r) {
			var active = r[0] === state.step;
			return '<li class="ty-sumrow' + (active ? ' is-active' : '') + (r[2] ? '' : ' is-empty') + '">' +
				'<button type="button" class="ty-sumrow__btn" data-goto="' + r[0] + '">' +
				'<span class="ty-sumrow__kicker">' + ('0' + r[0]).slice(-2) + '. ' + r[1] + (active ? ' (ĐANG CHỌN)' : '') + '</span>' +
				'<span class="ty-sumrow__name">' + (r[2] ? esc(r[2]) : '[Chưa chọn]') + '</span>' +
				(r[3] ? '<span class="ty-sumrow__sub">' + esc(r[3]) + '</span>' : '') +
				'</button><span class="ty-sumrow__price">' + r[4] + '</span></li>';
		}).join('');
		$q('[data-b-subtotal]').textContent = money(t.sub);
		$q('[data-b-bundle-row]').hidden = !t.full;
		$q('[data-b-bundle]').textContent = '-' + money(t.bundle);
		$q('[data-b-total]').textContent = money(t.total);
		$q('[data-b-build-id]').textContent = state.buildId ? 'Mã build: #' + state.buildId : '';
		var last = state.step === STEPS.length;
		var next = $q('[data-b-next]');
		next.hidden = last;
		if (!last) { next.innerHTML = 'Tiếp tục: Bước ' + ('0' + (state.step + 1)).slice(-2) + ' – ' + esc(STEPS[state.step].title.replace(/^Chọn /, '')) + ' →'; }
		var order = $q('[data-b-order]');
		order.hidden = !(last || t.full);
		order.disabled = !t.full || validation.status === 'bad' || validation.status === 'checking';
	}

	function renderCompat() {
		var box = $q('[data-b-compat]'), title = $q('[data-b-compat-title]'), msg = $q('[data-b-compat-msg]');
		var previewBox = $q('[data-b-preview-box]');
		var st = validation.status;
		box.setAttribute('data-state', st);
		if (previewBox) { previewBox.setAttribute('data-compat-state', st); }
		if (STEPS[state.step - 1].key === 'review') { renderList(); }
		if (st === 'idle') { title.textContent = 'Chưa đủ linh kiện để kiểm tra'; msg.textContent = 'Chọn Kit và Switch – hệ thống sẽ kiểm tra chân pin, số switch và layout keycap.'; }
		else if (st === 'checking') { title.textContent = 'Đang kiểm tra tương thích…'; msg.textContent = 'Đối chiếu thông số EAV với Rule Engine.'; }
		else if (st === 'bad') { title.textContent = 'Cấu hình chưa tương thích'; msg.innerHTML = validation.errors.map(esc).join('<br>'); }
		else if (st === 'warn') { title.textContent = 'Tương thích – có lưu ý'; msg.innerHTML = validation.warnings.map(esc).join('<br>'); }
		else if (st === 'error') { title.textContent = 'Không kết nối được Rule Engine'; msg.textContent = 'Kiểm tra phía trình duyệt vẫn hoạt động; hệ thống sẽ kiểm tra lại khi thêm vào giỏ.'; }
		else { title.textContent = 'Tương thích hoàn hảo (100%)'; msg.textContent = 'Chân switch, số lượng và layout keycap đều khớp với ' + (kitItem() ? kitItem().name : 'Kit') + '.'; }
	}

	function render() {
		renderStepper(); renderFilters(STEPS[state.step - 1].key); renderList(); renderPreview(); renderEav(); renderSummary(); renderCompat();
		saveDraft();
	}

	/* ---------- Gọi Rule Engine (typee-core) ---------- */
	var vTimer = null, vSeq = 0;
	function payload() {
		var sv = varOf(swItem(), state.swVar);
		return { kit_id: state.kit || 0, switch_id: state.sw || 0, keycap_id: state.keycap || 0, switch_pack_qty: state.packs || 0, switch_variation_id: state.swVar || 0, switches_per_pack: sv && sv.pack ? sv.pack : 0 };
	}
	function validate() {
		clearTimeout(vTimer);
		if (!state.kit || (!state.sw && !state.keycap)) { validation = { status: 'idle', errors: [], warnings: [] }; renderCompat(); renderSummary(); return; }
		validation.status = 'checking'; renderCompat(); renderSummary();
		vTimer = setTimeout(function () {
			var seq = ++vSeq;
			fetch(CFG.validateUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload()), credentials: 'omit' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (seq !== vSeq) { return; }
					var d = res && res.data ? res.data : null;
					if (!d) { throw new Error('bad'); }
					var errors = d.errors || [], warnings = d.warnings || [];
					validation = { status: d.is_valid ? (warnings.length ? 'warn' : 'ok') : 'bad', errors: errors, warnings: warnings, details: d.details || null };
					renderCompat(); renderSummary();
					if (validation.status === 'bad' && errors.length) {
						showStageBanner('⚠ ' + errors[0], 'bad');
					} else if (validation.status === 'warn' && warnings.length) {
						showStageBanner('ℹ ' + warnings[0], 'warn');
					}
				})
				.catch(function () { if (seq === vSeq) { validation = { status: 'error', errors: [], warnings: [] }; renderCompat(); renderSummary(); } });
		}, 350);
	}

	/* ---------- Chọn linh kiện ---------- */
	function defaultVar(it, isSw) { if (!it || !it.vars.length) { return null; } for (var i = 0; i < it.vars.length; i++) { if (it.vars[i].stock && !(isSw && pinBlocked(varPin(it, it.vars[i])))) { return it.vars[i].id; } } return it.vars[0].id; }
	function autoPacks() { state.packs = minPacks(); }
	function pick(stepKey, id) {
		var picked = null;
		if (stepKey === 'kit') {
			state.kit = id; state.kitVar = defaultVar(kitItem());
			if (state.sw) { var cs = swItem(); if (cs && cs.vars.length && switchBlocked(cs, state.swVar)) { state.swVar = defaultVar(cs, true) || state.swVar; } autoPacks(); }
			picked = kitItem();
			ui.photoFocus = 'kit';
		}
		if (stepKey === 'switch') {
			var it = byId(CAT.switch, id);
			state.sw = id;
			state.swVar = defaultVar(it, true);
			if (it && it.vars.length && minSwitches()) {
				var best = null;
				it.vars.forEach(function (v) { if (v.stock && !pinBlocked(varPin(it, v)) && v.pack && (!best || Math.abs(v.pack - minSwitches()) < Math.abs(best.pack - minSwitches()))) { best = v; } });
				if (best) { state.swVar = best.id; }
			}
			autoPacks();
			picked = it;
			ui.photoFocus = 'switch';
		}
		if (stepKey === 'keycap') {
			state.keycap = id; state.keycapVar = defaultVar(byId(CAT.keycap, id));
			picked = kcItem();
			ui.photoFocus = 'keycap';
		}
		holdOrder();
		render();
		triggerMountAnim(stepKey);
		if (picked) {
			var tone = (stepKey === 'keycap' && keycapWarning(picked)) ? 'warn' : 'ok';
			var prefix = stepKey === 'kit' ? 'Đã chọn Khung Kit: ' : stepKey === 'switch' ? 'Đã gắn Switch: ' : 'Đã gắn Keycap: ';
			showStageBanner('✓ ' + prefix + picked.name, tone);
		}
		validate();
	}
	function unpick(stepKey) {
		if (stepKey === 'kit') { state.kit = state.kitVar = null; }
		if (stepKey === 'switch') { state.sw = state.swVar = null; state.packs = 0; }
		if (stepKey === 'keycap') { state.keycap = state.keycapVar = null; }
		holdOrder(); render(); validate();
	}
	function go(step) {
		state.step = Math.max(1, Math.min(STEPS.length, step));
		var k = STEPS[state.step - 1].key;
		if (k === 'kit' || k === 'switch' || k === 'keycap') { ui.photoFocus = k; }
		ui.search = ''; ui.shown = PAGE; $q('[data-b-search]').value = '';
		ui.freeze = false;
		render();
		var cat = root.querySelector('.ty-builder__catalog'); if (cat) { cat.scrollTop = 0; }
		settle(function () {
			var top = root.querySelector('.ty-builder__grid').getBoundingClientRect().top + window.scrollY - 80;
			if (window.scrollY > top) { window.scrollTo({ top: top, behavior: 'smooth' }); }
		});
	}
	// Giữ nguyên thứ tự danh sách khi đang chọn; chỉ đưa món đã chọn lên đầu sau khi người dùng ngừng bấm.
	var settleTimer, settleFn;
	function settle(fn) { clearTimeout(settleTimer); settleFn = fn; settleTimer = setTimeout(function () { var f = settleFn; settleFn = null; f(); }, 1200); }
	function holdOrder() {
		ui.freeze = true;
		settle(function () {
			ui.freeze = false; renderList();
			var cat = root.querySelector('.ty-builder__catalog'); if (cat) { cat.scrollTo({ top: 0, behavior: 'smooth' }); }
		});
	}
	root.addEventListener('pointerdown', function () { if (settleFn) { settle(settleFn); } }, true);

	/* ---------- Lưu / nạp / chia sẻ (FR-05) ---------- */
	function snapshot() { return { kit: state.kit, kitVar: state.kitVar, sw: state.sw, swVar: state.swVar, packs: state.packs, keycap: state.keycap, keycapVar: state.keycapVar }; }
	function apply(s) {
		if (!s) { return; }
		['kit', 'kitVar', 'sw', 'swVar', 'packs', 'keycap', 'keycapVar'].forEach(function (k) { if (s[k] != null) { state[k] = s[k]; } });
		if (state.kit && !kitItem()) { state.kit = state.kitVar = null; }
		if (state.sw && !swItem()) { state.sw = state.swVar = null; state.packs = 0; }
		else if (state.sw) { state.packs = Math.max(minPacks(), state.packs || 0); }
		if (state.keycap && !kcItem()) { state.keycap = state.keycapVar = null; }
	}
	function saveDraft() { try { localStorage.setItem('typee_builder_draft', JSON.stringify({ s: snapshot(), step: state.step, id: state.buildId })); } catch (e) {} }
	function builds() { return store.get('typee_builds'); }
	function toast(msg) { var t = $q('[data-b-toast]'); t.textContent = msg; t.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { t.hidden = true; }, 4000); }
	function saveBuild(asNew, name, note) {
		var list = builds();
		if (!Array.isArray(list)) { list = []; }
		var t = totals(), now = new Date().toISOString();
		var entry = { id: asNew || !state.buildId ? newId() : state.buildId, name: name, note: note || '', state: snapshot(), total: t.total, subtotal: t.sub, created: now, updated: now,
			parts: { kit: kitItem() ? kitItem().name : '', sw: swItem() ? swItem().name : '', keycap: kcItem() ? kcItem().name : '' }, layout: kitLayout() };
		var idx = -1;
		list.forEach(function (b, i) { if (b.id === entry.id) { idx = i; } });
		if (idx > -1) { entry.created = list[idx].created; list[idx] = entry; } else { list.unshift(entry); }
		store.set('typee_builds', list);
		var T = window.TYPEE || {};
		if (T.currentUserId > 0 && T.accountNonce) {
			var sfd = new URLSearchParams();
			sfd.append('action', 'typee_account_sync_builds'); sfd.append('nonce', T.accountNonce); sfd.append('builds', JSON.stringify(list));
			fetch(T.ajaxUrl, { method: 'POST', body: sfd, credentials: 'same-origin' }).catch(function () {});
		}
		state.buildId = entry.id; ui.loaded = entry;
		render(); showLoaded();
		toast(idx > -1 ? 'Đã lưu đè bản build #' + entry.id : 'Đã lưu bản build #' + entry.id);
	}
	function shareUrl() {
		var s = snapshot(), enc = btoa(unescape(encodeURIComponent(JSON.stringify(s)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
		return CFG.builderUrl + '?b=' + enc;
	}
	function decodeShare(str) {
		try { str = str.replace(/-/g, '+').replace(/_/g, '/'); while (str.length % 4) { str += '='; } return JSON.parse(decodeURIComponent(escape(atob(str)))); } catch (e) { return null; }
	}
	function showLoaded() {
		var box = $q('[data-b-loaded]');
		if (!ui.loaded) { box.hidden = true; return; }
		box.hidden = false;
		$q('[data-b-loaded-name]').textContent = ui.loaded.name + ' (#' + ui.loaded.id + ')';
	}

	/* ---------- Đặt hàng trọn bộ ---------- */
	function order() {
		var btn = $q('[data-b-order]'), t = totals();
		if (!t.full) { toast('Cần chọn đủ Kit, Switch và Keycap.'); return; }
		btn.disabled = true; btn.classList.add('is-loading');
		var p = payload(), fd = new URLSearchParams();
		Object.keys(p).forEach(function (k) { fd.append(k, p[k]); });
		fd.append('kit_variation_id', state.kitVar || 0); fd.append('keycap_variation_id', state.keycapVar || 0);
		// 1 request duy nhất: server kiểm tra rồi thêm cả 3 dòng cùng mã gói, lỗi 1 dòng thì không thêm dòng nào.
		fetch(CFG.bundleAddUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (!res || !res.success) { throw new Error(res && res.data && res.data.message ? res.data.message : ''); }
				if (res.data.fragments) { $(document.body).trigger('added_to_cart', [res.data.fragments, res.data.cart_hash, $(btn)]); }
				if (window.TYPEE_CART && window.TYPEE_CART.open) { window.TYPEE_CART.open(); } else { window.location.href = CFG.cartUrl; }
			})
			.catch(function (e) { toast(e.message || 'Không thêm được trọn bộ vào giỏ – hệ thống đã chặn cấu hình chưa hợp lệ hoặc hết hàng.'); $(document.body).trigger('wc_fragment_refresh'); })
			.then(function () { btn.disabled = false; btn.classList.remove('is-loading'); });
	}

	/* ---------- Sự kiện chung ---------- */
	root.addEventListener('click', function (e) {
		var t = e.target.closest('button, a');
		if (!t || !root.contains(t)) { return; }
		if (t.hasAttribute('data-step')) { go(+t.getAttribute('data-step')); }
		else if (t.hasAttribute('data-goto')) { go(+t.getAttribute('data-goto')); }
		else if (t.hasAttribute('data-pick')) { pick(STEPS[state.step - 1].key, +t.getAttribute('data-pick')); }
		else if (t.hasAttribute('data-unpick')) { unpick(t.getAttribute('data-unpick')); }
		else if (t.hasAttribute('data-b-view')) { ui.view = t.getAttribute('data-b-view'); renderPreview(); }
		else if (t.hasAttribute('data-b-dock-slot')) {
			var slotKey = t.getAttribute('data-b-dock-slot');
			ui.photoFocus = slotKey;
			if (ui.view === 'photo') { renderPreview(); }
			else { go(+t.getAttribute('data-dock-step')); }
		}
		else if (t.hasAttribute('data-f')) { var k = STEPS[state.step - 1].key; ui.filter[k] = ui.filter[k] || {}; ui.filter[k][t.getAttribute('data-f')] = t.getAttribute('data-v'); ui.shown = PAGE; renderFilters(k); renderList(); }
		else if (t.hasAttribute('data-clear')) { ui.filter[STEPS[state.step - 1].key] = {}; ui.search = ''; $q('[data-b-search]').value = ''; render(); }
		else if (t.hasAttribute('data-pack')) { state.packs = Math.max(minPacks(), state.packs + +t.getAttribute('data-pack')); render(); validate(); }
		else if (t.hasAttribute('data-b-next')) { go(state.step + 1); }
		else if (t.hasAttribute('data-b-more')) { ui.shown += PAGE; renderList(); }
		else if (t.hasAttribute('data-b-order')) { order(); }
		else if (t.hasAttribute('data-b-share')) {
			var url = shareUrl();
			(navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { toast('Đã sao chép link chia sẻ bản build.'); }, function () { window.prompt('Sao chép link chia sẻ:', url); });
		}
		else if (t.hasAttribute('data-b-save-over')) { if (ui.loaded) { saveBuild(false, ui.loaded.name, ui.loaded.note); } }
		else if (t.hasAttribute('data-b-save-new')) {
			var saveModal = document.getElementById('b-save-modal');
			saveModal.setAttribute('data-new', '1');
			window.TYPEE_UI.open(saveModal, t);
		}
	});
	root.addEventListener('change', function (e) {
		var sel = e.target.closest('[data-var]');
		if (!sel) { return; }
		var k = sel.getAttribute('data-var'), v = +sel.value;
		if (k === 'kit') { state.kitVar = v; }
		if (k === 'switch') { state.swVar = v; autoPacks(); }
		if (k === 'keycap') { state.keycapVar = v; }
		holdOrder();
		render();
		triggerMountAnim(k);
		validate();
	});
	var sTimer;
	$q('[data-b-search]').addEventListener('input', function () { var el = this; clearTimeout(sTimer); sTimer = setTimeout(function () { ui.search = el.value; ui.shown = PAGE; renderList(); }, 200); });
	var form = document.querySelector('[data-b-save-form]'), modal = document.getElementById('b-save-modal');
	$(modal).on('typee:open', function () {
		var isCopy = modal.getAttribute('data-new') === '1' && ui.loaded;
		form.name.value = isCopy ? ui.loaded.name + ' (bản sao)' : '';
		form.note.value = isCopy ? ui.loaded.note : '';
	});
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!form.name.value.trim()) { form.name.focus(); return; }
		// Modal luôn tạo bản build mới; lưu đè chỉ xảy ra khi bấm nút "Lưu đè" trên banner.
		saveBuild(true, form.name.value.trim(), form.note.value.trim());
		modal.removeAttribute('data-new');
		window.TYPEE_UI.close();
	});

	/* ---------- Khởi tạo: ?new=1 › ?build_id= (màn 08) › ?b= (link chia sẻ) › bản nháp ---------- */
	var params = new URLSearchParams(window.location.search);
	var bid = params.get('build_id'), shared = params.get('b'), isNew = params.get('new') === '1';
	if (isNew) {
		try { localStorage.removeItem('typee_builder_draft'); } catch (e) {}
	} else if (bid) {
		var found = builds().concat(CFG.serverBuilds || []).filter(function (b) { return b.id === bid; })[0];
		if (found) { apply(found.state); state.buildId = found.id; ui.loaded = found; state.step = STEPS.length; }
		else { setTimeout(function () { toast('Không tìm thấy bản build #' + bid + ' trên trình duyệt này.'); }, 300); }
	} else if (shared) {
		apply(decodeShare(shared)); state.step = STEPS.length;
		setTimeout(function () { toast('Đã nạp cấu hình từ link chia sẻ.'); }, 300);
	} else {
		try {
			var d = JSON.parse(localStorage.getItem('typee_builder_draft') || 'null');
			if (d) {
				apply(d.s);
				state.step = Math.max(1, Math.min(STEPS.length, d.step || 1));
				state.buildId = d.id || '';
				if (state.buildId) { ui.loaded = builds().filter(function (b) { return b.id === state.buildId; })[0] || null; }
			}
		} catch (e) {}
	}
	render(); showLoaded(); validate();
})(jQuery);
