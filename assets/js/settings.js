/*
 * WanYesea-UI · 设置页交互
 *
 * 纯原生 JS，不依赖 jQuery。
 *
 * 职责边界（预览面板已移除后剩下这些）：
 * - 宽度：滑块与数字输入框互相同步，提交仍走表单（这里不写任何数据）；
 * - 分组顺序：用 ↑ ↓ 搬 DOM 并给隐藏域重新编号；
 * - 归类表筛选：纯前端过滤，不涉及保存；
 * - 备份操作：提交前给恢复、删除与导入操作明确确认。
 *
 * 所有真实生效都靠表单提交，JS 只负责「让人改得顺手」。
 */
(function () {
	'use strict';

	var doc = document;
	var root = doc.querySelector('[data-wy-set]');

	if (!root) {
		return;
	}

	function $(sel, ctx) {
		return (ctx || doc).querySelector(sel);
	}

	function $$(sel, ctx) {
		return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel));
	}

	function on(el, type, fn) {
		if (el) {
			el.addEventListener(type, fn);
		}
	}

	/* ------------------------------------------------------------ 宽度 */

	var rangeEl = $('[data-wy-widthrange]', root);
	var numberEl = $('[data-wy-widthnum]', root);

	function clampWidth(value) {
		value = parseInt(value, 10);
		if (isNaN(value)) {
			value = 300;
		}
		return Math.max(240, Math.min(420, value));
	}

	// from 用来避免「滑块改数字输入框、数字输入框又反过来改滑块」的回环
	function setWidth(value, from) {
		value = clampWidth(value);

		if (rangeEl && from !== 'range') {
			rangeEl.value = String(value);
		}
		if (numberEl && from !== 'number') {
			numberEl.value = String(value);
		}
	}

	on(rangeEl, 'input', function () {
		setWidth(rangeEl.value, 'range');
	});

	// 数字输入框边打字边夹取会很难受（刚敲下 "3" 就被拉回 240），
	// 所以只在值合法时同步滑块，失焦或回车时才做最终夹取
	on(numberEl, 'input', function () {
		var value = parseInt(numberEl.value, 10);
		if (!isNaN(value) && value >= 240 && value <= 420) {
			setWidth(value, 'number');
		}
	});

	on(numberEl, 'change', function () {
		setWidth(numberEl.value);
	});

	/* ------------------------------------------------------------ 分组排序 */

	var sortList = $('[data-wy-sort]', root);

	/*
	 * 排序靠「移动 DOM + 重新编号隐藏域」实现：
	 * 提交时 PHP 的 sanitize 是按 $_POST 里 order 数组的**出现顺序**读取的，
	 * 而数组顺序就等于 DOM 顺序，所以只要把 name="wanyesea_ui[order][i]" 的下标重排即可。
	 */
	function reindexOrder() {
		if (!sortList) {
			return;
		}
		$$('input[type="hidden"]', sortList).forEach(function (input, index) {
			input.name = 'wanyesea_ui[order][' + index + ']';
		});
	}

	function syncSortButtons() {
		if (!sortList) {
			return;
		}
		var items = $$('[data-wy-sortitem]', sortList);

		items.forEach(function (item, index) {
			var up = $('[data-wy-up]', item);
			var down = $('[data-wy-down]', item);

			if (up) {
				up.disabled = index === 0;
			}
			if (down) {
				down.disabled = index === items.length - 1;
			}
		});
	}

	function moveItem(item, direction) {
		if (!sortList || !item) {
			return;
		}

		var sibling = direction < 0 ? item.previousElementSibling : item.nextElementSibling;
		if (!sibling) {
			return;
		}

		if (direction < 0) {
			sortList.insertBefore(item, sibling);
		} else {
			sortList.insertBefore(sibling, item);
		}

		reindexOrder();
		syncSortButtons();

		// 先摘掉再强制一次重排，动画才会在连点时重放
		item.classList.remove('is-moved');
		void item.offsetWidth;
		item.classList.add('is-moved');
	}

	on(sortList, 'click', function (event) {
		var target = event.target;
		if (!target || !target.closest) {
			return;
		}

		var up = target.closest('[data-wy-up]');
		var down = target.closest('[data-wy-down]');
		if (!up && !down) {
			return;
		}

		var item = (up || down).closest('[data-wy-sortitem]');
		if (!item) {
			return;
		}

		event.preventDefault();
		moveItem(item, up ? -1 : 1);
	});

	/* ------------------------------------------------------------ 归类表筛选 */

	var filterEl = $('[data-wy-filter]', root);
	var filterCnt = $('[data-wy-filtercount]', root);
	var filterEmp = $('[data-wy-filterempty]', root);
	var rows = $$('[data-wy-row]', root);

	function runFilter() {
		if (!filterEl) {
			return;
		}

		var query = filterEl.value.trim().toLowerCase();
		var visible = 0;

		rows.forEach(function (row) {
			var blob = row.getAttribute('data-wy-blob') || '';
			var hit = query === '' || blob.indexOf(query) !== -1;

			row.hidden = !hit;
			if (hit) {
				visible++;
			}
		});

		if (filterCnt) {
			filterCnt.textContent = '共 ' + visible + ' 项';
		}
		if (filterEmp) {
			filterEmp.hidden = visible !== 0;
		}
	}

	on(filterEl, 'input', runFilter);
	on(filterEl, 'search', runFilter);
	on(filterEl, 'keydown', function (event) {
		if (event.key === 'Escape') {
			filterEl.value = '';
			runFilter();
			filterEl.blur();
		}
	});

	/* ------------------------------------------------------------ 备份操作 */

	$$('form[data-wy-confirm]', root).forEach(function (backupForm) {
		on(backupForm, 'submit', function (event) {
			var message = backupForm.getAttribute('data-wy-confirm') || '确认继续吗？';
			if (!window.confirm(message)) {
				event.preventDefault();
			}
		});
	});

	/* ------------------------------------------------------------ 提交反馈 */

	/*
	 * 保存是「本页 POST + 302 回跳」，页面要整个重载一次。
	 * 在慢站点上从点按钮到白屏有几百毫秒到几秒的真空期，
	 * 原先这段时间按钮纹丝不动，用户唯一的反馈是浏览器标签页上的小圈 ——
	 * 于是最常见的反应是再点一次，等于提交两遍。
	 *
	 * 这里做两件事：
	 * 1. 给提交按钮加 .is-loading（转圈样式在 states.css），让「正在保存」看得见；
	 * 2. 顺手禁掉按钮，物理上挡住重复提交。
	 *
	 * 刻意**不** preventDefault —— 提交必须照常发生。
	 */
	var submitForms = $$('form:not([data-wy-confirm])', root);

	function markSaving(form, loading) {
		$$('button[type="submit"], input[type="submit"]', form).forEach(function (btn) {
			btn.classList.toggle('is-loading', !!loading);

			/*
			 * 带 name 的提交按钮，其 value 是要随表单一起提交的 ——
			 * 禁掉它会导致该字段丢失。这种按钮只转圈、不禁用。
			 */
			btn.disabled = !!loading && !btn.getAttribute('name');
		});
	}

	submitForms.forEach(function (form) {
		on(form, 'submit', function () {
			markSaving(form, true);

			/*
			 * 保险丝：某些浏览器（尤其是 bfcache 回退、或 POST 被中断）不会真的
			 * 离开当前页。等 8 秒还没跳转就恢复按钮，免得页面卡在「永远转圈」。
			 */
			window.setTimeout(function () {
				markSaving(form, false);
			}, 8000);
		});
	});

	// 从 bfcache 恢复时按钮可能仍停在 loading 态，回来就复位
	on(window, 'pageshow', function (event) {
		if (event.persisted) {
			submitForms.forEach(function (form) {
				markSaving(form, false);
			});
		}
	});

	/* ------------------------------------------------------------ 初始化 */

	setWidth(rangeEl ? rangeEl.value : 300);
	syncSortButtons();
	reindexOrder();
	runFilter();
})();
