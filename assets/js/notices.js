/*
 * WanYesea-UI · 顶栏消息中心
 *
 * 按钮由 PHP 注册成工具栏节点（#wp-admin-bar-wanyesea-ui-msg），
 * 面板由 PHP 输出在 <body> 末尾（#wy-msg）。两者靠 id 关联，本文件只负责交互：
 *
 * 1. 开合（点击 / 外部点击 / Esc），开合状态同步到 aria-expanded；
 * 2. 角标：未读显示数字，看过之后退成一个静默圆点；
 * 3. 通知被原生「关闭」按钮删掉后，重算条数并同步页头文案。
 *
 * 全部原生 JS，不依赖 jQuery。localStorage 不可用（隐私模式）时一律降级为
 * 「每次都算未读」，不报错、不影响开合。
 */
(function () {
	'use strict';

	var doc = document;
	var panel = doc.getElementById('wy-msg');
	var host = doc.getElementById('wp-admin-bar-wanyesea-ui-msg');

	if (!panel || !host) {
		return;
	}

	var btn = host.querySelector('[data-wy-msg-btn]');

	if (!btn) {
		return;
	}

	var badge = btn.querySelector('[data-wy-msg-badge]');
	var list = panel.querySelector('[data-wy-msg-list]');
	var sub = panel.querySelector('[data-wy-msg-sub]');
	var SEEN_KEY = 'wanyesea-ui-msg-seen';

	/*
	 * 核心给「无链接」的工具栏节点会包一层 `<div class="ab-item ab-empty-item" tabindex="0">`。
	 * 我们里面放的是真按钮，外层那个 tabindex 会多出一个什么都做不了的 Tab 停靠点，
	 * 摘掉它，键盘顺序里只留按钮本身。
	 */
	var wrap = host.querySelector('.ab-item');
	if (wrap) {
		wrap.removeAttribute('tabindex');
	}

	var sig = panel.getAttribute('data-wy-msg-sig') || '';
	var count = parseInt(panel.getAttribute('data-wy-msg-count') || '0', 10);

	if (isNaN(count) || count < 0) {
		count = 0;
	}

	var closeTimer = null;
	var lastFocus = null;

	/* ------------------------------------------------------------ 已读记录 */

	function readSeen() {
		try {
			return window.localStorage.getItem(SEEN_KEY) || '';
		} catch (e) {
			return '';
		}
	}

	function writeSeen(value) {
		try {
			window.localStorage.setItem(SEEN_KEY, value);
		} catch (e) {
			/* 隐私模式写不进去，忽略：角标会一直显示未读，不影响功能 */
		}
	}

	/* ------------------------------------------------------------ 角标 */

	/*
	 * 三种状态：
	 * - 有未读 → 红色数字角标 + 铃铛摇一下；
	 * - 看过但仍有通知 → 灰点（提醒「那里还有东西」，但不喧哗）；
	 * - 一条都没有 → 不显示。
	 *
	 * 为什么看过还要留个点：通知是每页都重新渲染的，如果看过就彻底不显示，
	 * 用户下次想回看会以为入口没了。
	 */
	function paintBadge() {
		if (!badge) {
			return;
		}

		if (count <= 0) {
			badge.hidden = true;
			badge.textContent = '';
			badge.classList.remove('is-quiet');
			btn.classList.remove('is-unread');
			// 通知全被关掉后，标签要回到中性文案，否则读屏还念着「2 条未读」
			btn.removeAttribute('aria-label');
			return;
		}

		var seen = readSeen() === sig && sig !== '';

		badge.hidden = false;
		badge.classList.toggle('is-quiet', seen);
		badge.textContent = seen ? '' : (count > 99 ? '99+' : String(count));
		btn.classList.toggle('is-unread', !seen);

		if (!seen) {
			btn.setAttribute('aria-label', '消息（' + count + ' 条未读）');
		} else {
			btn.setAttribute('aria-label', '消息（' + count + ' 条）');
		}
	}

	function paintSub() {
		if (!sub) {
			return;
		}

		sub.textContent = count > 0 ? count + ' 条通知' : '暂无通知';
	}

	/* ------------------------------------------------------------ 开合 */

	function isOpen() {
		return panel.classList.contains('is-open');
	}

	function open() {
		if (isOpen()) {
			return;
		}

		window.clearTimeout(closeTimer);
		lastFocus = doc.activeElement;

		panel.hidden = false;

		// 强制一次回流：否则「display:none → 可见」与「加 is-open」会被合并成一步，
		// transition 根本不会播（与二级菜单浮层同一个坑）
		void panel.offsetHeight;

		panel.classList.add('is-open');
		host.classList.add('is-open');
		btn.setAttribute('aria-expanded', 'true');

		// 打开即视为已读：角标退成静默点
		if (sig !== '') {
			writeSeen(sig);
		}
		paintBadge();
	}

	function close(restoreFocus) {
		if (!isOpen()) {
			return;
		}

		panel.classList.remove('is-open');
		host.classList.remove('is-open');
		btn.setAttribute('aria-expanded', 'false');

		// 等淡出播完再 display:none，不然会「啪」地消失
		window.clearTimeout(closeTimer);
		closeTimer = window.setTimeout(function () {
			if (!isOpen()) {
				panel.hidden = true;
			}
		}, 200);

		if (restoreFocus !== false) {
			var target = (lastFocus && doc.documentElement.contains(lastFocus)) ? lastFocus : btn;

			if (target && typeof target.focus === 'function') {
				target.focus();
			}
		}

		lastFocus = null;
	}

	btn.addEventListener('click', function (event) {
		event.preventDefault();
		event.stopPropagation();

		if (isOpen()) {
			close();
		} else {
			open();
		}
	});

	panel.addEventListener('click', function (event) {
		if (event.target.closest('[data-wy-msg-close]')) {
			event.preventDefault();
			close();
		}
	});

	// 点面板内部不该关（链接、按钮、关闭叉自己处理）。
	// 这里不用 stopPropagation —— 面板里的通知可能带着自己的 mousedown 逻辑
	// （媒体库、拖拽之类），拦一层会把它们弄坏。
	doc.addEventListener('mousedown', function (event) {
		if (!isOpen()) {
			return;
		}

		if (panel.contains(event.target) || host.contains(event.target)) {
			return;
		}

		close(false);
	});

	doc.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape' || !isOpen()) {
			return;
		}

		event.preventDefault();
		close();
	});

	/* ------------------------------------------------------------ 条数重算 */

	/*
	 * 面板里的「关闭」按钮是核心 common.js 绑的，点完它会把那条 notice 从 DOM 里删掉。
	 * 我们不拦它，只跟着把角标和页头文案改对 —— 否则用户关掉最后一条，
	 * 角标还挂着个数字，会以为没关掉。
	 */
	function recount() {
		if (!list) {
			return;
		}

		var items = list.querySelectorAll('.notice, .updated, .error, .update-nag');
		var next = items.length;

		if (next === count) {
			return;
		}

		count = next;
		panel.setAttribute('data-wy-msg-count', String(count));
		paintSub();
		paintBadge();

		if (count === 0 && !list.querySelector('.wy-msg__empty')) {
			var empty = doc.createElement('p');
			empty.className = 'wy-msg__empty';
			empty.textContent = '暂时没有需要处理的通知。';
			list.appendChild(empty);
		}
	}

	if (list && window.MutationObserver) {
		var observer = new MutationObserver(recount);
		observer.observe(list, { childList: true });
	}

	/* ------------------------------------------------------------ 初始化 */

	btn.setAttribute('aria-controls', 'wy-msg');
	btn.setAttribute('aria-expanded', 'false');
	paintBadge();
})();
