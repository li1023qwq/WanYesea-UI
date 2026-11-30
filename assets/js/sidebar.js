/*
 * WanYesea-UI · 卡片式侧边栏交互
 * 纯原生 JS，不依赖 jQuery。所有状态存 localStorage，失败一律静默降级。
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.documentElement;
	var LS_FOLD = 'wanyesea-ui-folded';
	var LS_GROUPS = 'wanyesea-ui-groups';

	/*
	 * 顶栏二级菜单先跑 —— 它和侧边栏是两套独立的东西：
	 * 侧边栏被临时关掉（?wy_sidebar=off）时二级条也不会渲染，但反过来
	 * 「采集失败导致侧边栏没输出」这类情况下，二级条同样不会渲染。
	 * 放在下面那个 return 之前，纯粹是为了不让一个 return 顺手废掉顶栏的交互。
	 */
	initSubnav();

	var sidebar = doc.getElementById('wy-sidebar');
	if (!sidebar) {
		return;
	}

	var i18n = (window.WanYeseaUI && window.WanYeseaUI.i18n) || {};

	function $(sel, ctx) {
		return (ctx || doc).querySelector(sel);
	}

	function $$(sel, ctx) {
		return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
	}

	function lsGet(key) {
		try {
			return window.localStorage.getItem(key);
		} catch (e) {
			return null;
		}
	}

	function lsSet(key, value) {
		try {
			window.localStorage.setItem(key, value);
		} catch (e) {
			/* 隐私模式下写不进去，忽略 */
		}
	}

	/* ------------------------------------------------------------ 折叠 / 展开 */

	// 顶栏最左的折叠按钮（服务端渲染，缺了也不影响品牌区那条入口）
	var barFold = doc.getElementById('wp-admin-bar-wanyesea-ui-fold');
	var barFoldLink = barFold ? (barFold.querySelector('a') || barFold) : null;

	var mq = window.matchMedia('(max-width: 960px)');

	function isDrawerMode() {
		return mq.matches;
	}

	function foldLabel() {
		if (isDrawerMode()) {
			return i18n.toggle || '切换侧边栏';
		}
		return root.classList.contains('wy-sb-folded')
			? (i18n.unfold || '展开侧边栏')
			: (i18n.fold || '折叠侧边栏');
	}

	/*
	 * 按钮文案与 aria-expanded 都随「状态 + 断点」变化。
	 *
	 * 注意 aria-expanded 要分两种模式取值 —— 这一个按钮管两件事：
	 *   桌面（>960）：折叠 / 展开侧边栏，看的是 <html> 上的 wy-sb-folded
	 *   窄屏（≤960）：开关抽屉，看的是 <body> 上的 wy-sb-open
	 * 之前两种模式都读 wy-sb-folded，于是窄屏下把抽屉打开，
	 * 读屏得到的仍是 aria-expanded="true"（因为抽屉与折叠是两套状态，
	 * 折叠标记没变）—— 状态与宣告对不上。
	 */
	function syncFoldButton() {
		if (!barFoldLink) {
			return;
		}

		var label = foldLabel();
		var expanded;

		if (isDrawerMode()) {
			expanded = doc.body.classList.contains('wy-sb-open');
		} else {
			expanded = !root.classList.contains('wy-sb-folded');
		}

		barFoldLink.setAttribute('title', label);
		barFoldLink.setAttribute('aria-label', label);
		barFoldLink.setAttribute('aria-expanded', expanded ? 'true' : 'false');
	}

	function setFolded(folded) {
		root.classList.toggle('wy-sb-folded', !!folded);
		lsSet(LS_FOLD, folded ? '1' : '0');
		syncFoldButton();
	}

	// 品牌区现在是链接（回本插件设置页），不参与折叠 —— 折叠只有顶栏那一个入口

	/* ------------------------------------------------------------ 分组折叠 */

	var collapsedGroups = {};
	try {
		collapsedGroups = JSON.parse(lsGet(LS_GROUPS) || '{}') || {};
	} catch (e) {
		collapsedGroups = {};
	}

	function saveGroups() {
		lsSet(LS_GROUPS, JSON.stringify(collapsedGroups));
	}

	$$('.wy-sb__group', sidebar).forEach(function (group) {
		var key = group.getAttribute('data-group');
		if (key && collapsedGroups[key]) {
			group.classList.add('is-collapsed');
			var head = $('.wy-sb__ghead', group);
			if (head) {
				head.setAttribute('aria-expanded', 'false');
			}
		}
	});

	$$('[data-wy-group]', sidebar).forEach(function (head) {
		head.addEventListener('click', function () {
			var group = head.closest('.wy-sb__group');
			if (!group) {
				return;
			}

			var collapsed = group.classList.toggle('is-collapsed');

			// 与搜索路径共用同一处同步，避免两条路径各写一遍（曾经就漏了一条）
			syncGroupAria(group, collapsed);

			var key = group.getAttribute('data-group');
			if (key) {
				collapsedGroups[key] = collapsed;
				saveGroups();
			}
		});
	});

	/* ------------------------------------------------------------ 搜索过滤 */

	var search = $('[data-wy-search]', sidebar);
	var emptyTip = $('[data-wy-empty]', sidebar);

	/*
	 * 把「视觉上的折叠状态」同步回 aria-expanded。
	 *
	 * 分组折叠有两处会改动 is-collapsed：点分组标题、以及搜索时的强制展开 /
	 * 清空搜索后的还原。原先只有点击那条路径写了 aria-expanded，
	 * 搜索那条路径只动 class —— 结果是搜完之后读屏仍报告「已折叠」，
	 * 而屏幕上是展开的。
	 */
	function syncGroupAria(group, collapsed) {
		var head = $('.wy-sb__ghead', group);

		if (head) {
			head.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		}
	}

	function runFilter() {
		if (!search) {
			return;
		}

		var query = (search.value || '').trim().toLowerCase();
		var visibleTotal = 0;

		$$('.wy-sb__group', sidebar).forEach(function (group) {
			var visible = 0;

			$$('[data-wy-item]', group).forEach(function (item) {
				var haystack = item.getAttribute('data-search') || '';
				var match = query === '' || haystack.indexOf(query) !== -1;

				item.hidden = !match;
				if (match) {
					visible++;
				}
			});

			group.hidden = visible === 0;
			visibleTotal += visible;

			// 搜索时强制展开分组，否则结果藏在折叠里会让人以为搜不到
			var key = group.getAttribute('data-group');
			var collapsed;

			if (query !== '') {
				collapsed = false;
			} else {
				collapsed = !!(key && collapsedGroups[key]);
			}

			group.classList.toggle('is-collapsed', collapsed);
			syncGroupAria(group, collapsed);
		});

		if (emptyTip) {
			emptyTip.hidden = visibleTotal !== 0;
		}
	}

	if (search) {
		search.addEventListener('input', runFilter);
		search.addEventListener('search', runFilter);

		// Esc 清空
		search.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				search.value = '';
				runFilter();
				search.blur();
			}
		});
	}

	/* ------------------------------------------------------------ 快捷键 "/" */

	doc.addEventListener('keydown', function (event) {
		if (!search) {
			return;
		}
		if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
			return;
		}

		var active = doc.activeElement;
		var tag = active ? active.tagName : '';
		if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (active && active.isContentEditable)) {
			return;
		}

		event.preventDefault();
		search.focus();
		search.select();
	});

	/* ------------------------------------------------------------ 移动端抽屉 */

	var scrim = $('[data-wy-scrim]');

	function setDrawer(open) {
		open = !!open;
		doc.body.classList.toggle('wy-sb-open', open);
		if (scrim) {
			// hidden 会被窄屏 CSS 的 display:block 覆盖，改用 aria + pointer-events
			// 作为同一份可访问性与交互状态来源。
			scrim.setAttribute('aria-hidden', open ? 'false' : 'true');
		}
		syncFoldButton();
	}

	// 顶栏最左那一个按钮：窄屏当抽屉开关，桌面当折叠开关
	if (barFoldLink) {
		barFoldLink.addEventListener('click', function (event) {
			event.preventDefault();

			if (isDrawerMode()) {
				setDrawer(!doc.body.classList.contains('wy-sb-open'));
				return;
			}

			setFolded(!root.classList.contains('wy-sb-folded'));
		});
	}

	syncFoldButton();

	if (scrim) {
		scrim.addEventListener('click', function () {
			setDrawer(false);
		});
	}

	// 点击卡片 / 品牌链接后自动收起抽屉，避免移动端「点了没反应」的错觉
	$$('.wy-sb__card, .wy-sb__brand', sidebar).forEach(function (link) {
		link.addEventListener('click', function () {
			if (isDrawerMode()) {
				setDrawer(false);
			}
		});
	});

	doc.addEventListener('keydown', function (event) {
		if (event.key === 'Escape' && doc.body.classList.contains('wy-sb-open')) {
			setDrawer(false);
		}
	});

	// 视口从移动端切回桌面时，清掉抽屉状态
	function onViewportChange() {
		if (!isDrawerMode()) {
			setDrawer(false);
		}
		// 断点切换后按钮语义变了（折叠 ↔ 抽屉），文案跟着换
		syncFoldButton();
	}

	if (typeof mq.addEventListener === 'function') {
		mq.addEventListener('change', onViewportChange);
	} else if (typeof mq.addListener === 'function') {
		mq.addListener(onViewportChange);
	}

	/* ============================================================ 顶栏二级菜单 */

	/*
	 * 二级菜单是顶栏里的一个节点（#wp-admin-bar-wanyesea-ui-subnav），
	 * 和折叠按钮、用户菜单并排在同一行。形态是「混合式」：
	 * 前几项横排常驻，放不下的收进「更多 ▾」下拉；≤782px 收成一个按钮 + 底部浮层。
	 *
	 * 这里干三件事：
	 * 1. 按真实可用宽度决定哪些项留在横条上（CSS 算不了，只能量）；
	 * 2. 「更多」下拉的悬停延迟 / 点击 / Esc / 外部点击 / 方向键；
	 * 3. ≤782px 浮层的开合。
	 *
	 * 不需要再回写任何高度：二级菜单就在顶栏那一行里，顶栏高度就是核心原本的
	 * 32px（≤782px 是 46px）。早先那套 --wy-subnav-h + 覆盖
	 * --wp-admin--admin-bar--height 的链路已经整段删掉了。
	 */
	function initSubnav() {
		var node = doc.getElementById('wp-admin-bar-wanyesea-ui-subnav');

		if (!node) {
			return;
		}

		var sub = node.querySelector('.wy-sub');

		if (!sub) {
			return;
		}

		var list      = sub.querySelector('[data-wy-sub-list]');
		var more      = sub.querySelector('[data-wy-more]');
		var moreBtn   = sub.querySelector('[data-wy-more-btn]');
		var moreCount = sub.querySelector('[data-wy-more-count]');
		var pop       = sub.querySelector('[data-wy-more-pop]');
		var popList   = sub.querySelector('[data-wy-more-list]');
		var trigger   = sub.querySelector('[data-wy-sub-trigger]');
		var sheet     = node.querySelector('[data-wy-subsheet]');

		if (!list || !more || !moreBtn || !pop || !popList) {
			return;
		}

		function syncMoreCount() {
			if (!moreCount) {
				return;
			}

			var n = popList.children.length;

			if (n > 0) {
				moreCount.textContent = String(n);
				moreCount.hidden = false;
			} else {
				moreCount.textContent = '';
				moreCount.hidden = true;
			}
		}

		var OPEN_DELAY  = 110;   // 悬停多久才展开：够短不迟钝，够长不会「路过就弹」
		var CLOSE_DELAY = 220;   // 移开后多久收起：要能撑过按钮与面板之间那 8px 缝隙

		var hoverTimer = null;
		var closeTimer = null;
		var sheetTimer = null;
		var sheetLastFocus = null;
		var resizeTimer = null;

		var mq = window.matchMedia('(max-width: 782px)');

		function isNarrow() {
			return mq.matches;
		}

		/* ---------------------------------------------- 溢出：哪些项留在横条上 */

		/*
		 * 初始所有项都在 .wy-sub__list 里 —— 禁用 JS 时就是这个形态：放不下就换行。
		 * 每次重排都先「全部还原」再重新算，比维护增量简单得多，项数也就十几个。
		 *
		 * 查询范围必须是整个 .wy-sub 而不是 .wy-sub__list：上一次重排可能已经把
		 * 若干项搬进了下拉面板，只查 list 的话这些项会被下面的清空循环直接删掉，
		 * 窗口一缩放菜单就少几项。
		 */
		function relayout() {
			var cells = $$('[data-wy-sub-cell]', sub);

			cells.forEach(function (cell) {
				list.appendChild(cell);
			});

			more.hidden = true;

			while (popList.firstChild) {
				popList.removeChild(popList.firstChild);
			}

			syncMoreCount();
			closePop();

			if (isNarrow() || !cells.length) {
				return;
			}

			// 装得下：收工，「更多」保持隐藏
			if (list.scrollWidth <= list.clientWidth) {
				return;
			}

			// 装不下：先让「更多」占位（list 会跟着变窄），再把尾部项逐个移进面板
			more.hidden = false;

			var guard = cells.length;

			while (guard-- > 0 && list.children.length > 1 && list.scrollWidth > list.clientWidth) {
				var last = list.lastElementChild;

				// 从后往前取、插到面板最前 → 面板里仍是原始顺序
				popList.insertBefore(last, popList.firstChild);
			}

			syncMoreCount();
		}

		/* ---------------------------------------------- 「更多」下拉 */

		function isPopOpen() {
			return pop.classList.contains('is-open');
		}

		function openPop() {
			window.clearTimeout(hoverTimer);
			window.clearTimeout(closeTimer);

			if (isPopOpen()) {
				return;
			}

			pop.classList.add('is-open');
			moreBtn.setAttribute('aria-expanded', 'true');
		}

		function closePop() {
			window.clearTimeout(hoverTimer);
			window.clearTimeout(closeTimer);

			pop.classList.remove('is-open');
			moreBtn.setAttribute('aria-expanded', 'false');
		}

		function scheduleOpen() {
			window.clearTimeout(closeTimer);

			if (isPopOpen()) {
				return;
			}

			window.clearTimeout(hoverTimer);
			hoverTimer = window.setTimeout(openPop, OPEN_DELAY);
		}

		function scheduleClose() {
			window.clearTimeout(hoverTimer);
			window.clearTimeout(closeTimer);
			closeTimer = window.setTimeout(closePop, CLOSE_DELAY);
		}

		more.addEventListener('mouseenter', scheduleOpen);
		more.addEventListener('mouseleave', scheduleClose);

		// 焦点移出整块（Tab 走）才关，按钮↔面板之间挪动不算离开
		more.addEventListener('focusout', function (event) {
			if (more.contains(event.relatedTarget)) {
				return;
			}

			scheduleClose();
		});

		moreBtn.addEventListener('click', function (event) {
			event.preventDefault();

			if (isPopOpen()) {
				closePop();
			} else {
				openPop();
			}
		});

		// 方向键增强：Tab 本来就能走，这里只是补上菜单的肌肉记忆
		more.addEventListener('keydown', function (event) {
			var items = $$('.wy-sub__item', popList);

			if (!items.length) {
				return;
			}

			var current = items.indexOf(doc.activeElement);

			if (event.key === 'ArrowDown') {
				event.preventDefault();
				openPop();
				items[current < 0 ? 0 : Math.min(current + 1, items.length - 1)].focus();
			} else if (event.key === 'ArrowUp') {
				event.preventDefault();

				if (current <= 0) {
					moreBtn.focus();
					return;
				}

				items[current - 1].focus();
			} else if (event.key === 'Home') {
				event.preventDefault();
				items[0].focus();
			} else if (event.key === 'End') {
				event.preventDefault();
				items[items.length - 1].focus();
			}
		});

		doc.addEventListener('click', function (event) {
			if (!isPopOpen() || more.contains(event.target)) {
				return;
			}

			closePop();
		});

		/* ---------------------------------------------- 移动端浮层 */

		/*
		 * 把浮层挪到 <body> 末尾。
		 *
		 * 它本来渲染在 #wpadminbar 内部 —— 好处是跟着顶栏一起生成、一起销毁，不用额外挂 DOM。
		 * 但 #wpadminbar 里有一大堆核心的 `#wpadminbar ...` 选择器，它们带 id、特异性压过
		 * 我们这些普通类名，浮层会被拆得七零八落：头部横向散开、列表项挤成一行、
		 * 面板不贴底、遮罩不出。
		 *
		 * 挪到 body 下就干净了。CSS 变量照样继承 —— --wy-card-bg / --wy-text 这些都声明在
		 * body.wy-sidebar-active 上，--wy-a 系列则跟着浮层自己的行内样式走。
		 */
		if (sheet && sheet.parentNode && sheet.parentNode !== doc.body) {
			doc.body.appendChild(sheet);
		}

		function sheetFocusables() {
			if (!sheet) {
				return [];
			}

			return $$('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])', sheet)
				.filter(function (el) {
					return !el.hidden && el.getAttribute('aria-hidden') !== 'true';
				});
		}

		function openSheet() {
			if (!sheet || !trigger) {
				return;
			}

			window.clearTimeout(sheetTimer);
			sheetLastFocus = doc.activeElement;
			sheet.hidden = false;
			sheet.setAttribute('aria-hidden', 'false');

			// 强制一次回流：否则「display: none → 可见」与「加 is-open」会被合并成一步，
			// transition 根本不会播
			void sheet.offsetHeight;

			sheet.classList.add('is-open');
			trigger.setAttribute('aria-expanded', 'true');
			doc.body.classList.add('wy-subsheet-open');

			// 把焦点送进浮层，避免键盘用户打开后仍在背景顶栏里游走。
			var focusables = sheetFocusables();
			if (focusables.length) {
				focusables[0].focus();
			}
		}

		function closeSheet(restoreFocus) {
			if (!sheet || !trigger) {
				return;
			}

			if (typeof restoreFocus === 'undefined') {
				restoreFocus = true;
			}

			sheet.classList.remove('is-open');
			sheet.setAttribute('aria-hidden', 'true');
			trigger.setAttribute('aria-expanded', 'false');
			doc.body.classList.remove('wy-subsheet-open');

			// 等滑出动画播完再 display: none，不然会「啪」地消失
			window.clearTimeout(sheetTimer);
			sheetTimer = window.setTimeout(function () {
				sheet.hidden = true;
			}, 300);

			if (restoreFocus) {
				var previous = sheetLastFocus;
				var canRestore = previous
					&& previous !== doc.body
					&& previous !== doc.documentElement
					&& doc.documentElement.contains(previous)
					&& typeof previous.focus === 'function';
				var target = canRestore ? previous : trigger;

				if (target && typeof target.focus === 'function') {
					target.focus();
				}
			}
			sheetLastFocus = null;
		}

		if (trigger && sheet) {
			trigger.addEventListener('click', function (event) {
				event.preventDefault();

				if (sheet.classList.contains('is-open')) {
					closeSheet();
				} else {
					openSheet();
				}
			});

			$$('[data-wy-subsheet-close]', sheet).forEach(function (el) {
				el.addEventListener('click', function () {
					closeSheet(true);
				});
			});
		}

		doc.addEventListener('keydown', function (event) {
			if (sheet && sheet.classList.contains('is-open') && event.key === 'Tab') {
				var focusables = sheetFocusables();
				if (focusables.length) {
					var first = focusables[0];
					var last = focusables[focusables.length - 1];

					if (event.shiftKey && doc.activeElement === first) {
						event.preventDefault();
						last.focus();
					} else if (!event.shiftKey && doc.activeElement === last) {
						event.preventDefault();
						first.focus();
					}
				}
				return;
			}

			if (event.key !== 'Escape') {
				return;
			}

			if (isPopOpen()) {
				closePop();
				moreBtn.focus();
				return;
			}

			if (sheet && sheet.classList.contains('is-open')) {
				closeSheet(true);
			}
		});

		/* ---------------------------------------------- 尺寸变化 */

		/*
		 * 窗口宽度一变就重排 —— 「装得下几项」完全取决于可用宽度。
		 * 防抖 80ms：拖窗口时不会每一帧都重排一遍。
		 */
		function onResize() {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(relayout, 80);
		}

		window.addEventListener('resize', onResize);

		// 断点切换：从窄变宽时把浮层收掉，否则它会僵在桌面视图上
		function onBreakpoint() {
			if (!isNarrow() && sheet && sheet.classList.contains('is-open')) {
				closeSheet(false);
			}

			onResize();
		}

		if (typeof mq.addEventListener === 'function') {
			mq.addEventListener('change', onBreakpoint);
		} else if (typeof mq.addListener === 'function') {
			mq.addListener(onBreakpoint);
		}

		/* ---------------------------------------------- 初始化 */

		/*
		 * 摘掉下拉的 hidden 属性，交给 CSS 的 visibility + opacity 管开合。
		 * 留着 hidden（display: none）的话，展开时元素是「从无到有」，
		 * transition 没有中间态可插，动画根本不会播。
		 * 摘掉之后默认仍是 visibility: hidden，不会误显示。
		 */
		pop.hidden = false;

		relayout();

		// 中文字体加载完成后字宽会变，可能多放得下 / 放不下一两项，重排一次
		if (doc.fonts && doc.fonts.ready && typeof doc.fonts.ready.then === 'function') {
			doc.fonts.ready.then(relayout);
		}
	}
})();
