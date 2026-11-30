(function ($) {
	'use strict';

	/* ---------------------------------------------------------------- 标签页 */

	var TAB_KEY = 'wy_tab';        // 与 wanyesea_ui_admin_tab_key() 一致
	var TAB_FIELD = '_wy_tab';     // 提交时带上的隐藏域名

	/**
	 * sessionStorage 的键：按后台页面区分，避免各插件设置页互相污染。
	 */
	function tabStoreKey() {
		var page = '';
		try {
			var m = /[?&]page=([^&#]*)/.exec(window.location.search);
			if (m) {
				page = decodeURIComponent(m[1]);
			}
		} catch (e) {}

		return 'wanyesea-ui-tab:' + (page || window.location.pathname);
	}

	function readStore() {
		try {
			return window.sessionStorage.getItem(tabStoreKey()) || '';
		} catch (e) {
			return '';
		}
	}

	function writeStore(id) {
		try {
			window.sessionStorage.setItem(tabStoreKey(), id);
		} catch (e) {}
	}

	function urlParam(name) {
		try {
			var m = new RegExp('[?&]' + name + '=([^&#]*)').exec(window.location.search);
			return m ? decodeURIComponent(m[1]) : '';
		} catch (e) {
			return '';
		}
	}

	/**
	 * 改地址栏但不触发跳转。
	 * keepTab=true 时把当前标签写进 URL，这样手动刷新 / 保存回跳后都能还原。
	 */
	function syncUrl(id, keepTab) {
		if (!window.history || !window.history.replaceState) {
			return;
		}

		var params = new URLSearchParams(window.location.search);
		var dirty = false;

		// settings-updated 只消费一次：落地后立刻抹掉，
		// 否则手滑按一下 F5 又会弹一遍「设置已保存」
		if (params.has('settings-updated')) {
			params.delete('settings-updated');
			dirty = true;
		}

		if (keepTab) {
			if (id) {
				if (params.get(TAB_KEY) !== id) {
					params.set(TAB_KEY, id);
					dirty = true;
				}
			} else if (params.has(TAB_KEY)) {
				params.delete(TAB_KEY);
				dirty = true;
			}
		}

		if (!dirty) {
			return;
		}

		var query = params.toString();
		window.history.replaceState(
			window.history.state,
			'',
			window.location.pathname + (query ? '?' + query : '') + window.location.hash
		);
	}

	function initTabs(root) {
		var $root = $(root);
		var $tabs = $root.find('[data-wy-adm-tab]');
		if (!$tabs.length) {
			return;
		}

		var $panels = $root.find('[data-wy-adm-panel]');

		/*
		 * 键盘与读屏语义。
		 *
		 * 标签页此前是「看起来像标签」的一排按钮：没有 role、没有 aria-selected、
		 * 也没有方向键 —— 键盘用户只能一路 Tab 过去，读屏则完全不知道
		 * 当前选中了哪一个、切走之后内容区变了。
		 *
		 * 这里全部由 JS 注入，不动子插件的模板 —— 否则 VIP / API 这些插件
		 * 都得跟着改一遍，而且以后新写的插件还得记得写。
		 *
		 * 只在元素自己没写 role 时才补，避免覆盖子插件有意声明的语义。
		 */
		var $list = $root.find('[data-wy-adm-tabs]').first();
		if (!$list.length) {
			$list = $tabs.parent();
		}
		if ($list.length && !$list.attr('role')) {
			$list.attr('role', 'tablist');
		}

		function tabId(id) {
			return 'wy-adm-tab-' + id;
		}

		function panelId(id) {
			return 'wy-adm-panel-' + id;
		}

		$tabs.each(function () {
			var id = String($(this).data('wy-adm-tab'));

			if (!$(this).attr('role')) {
				$(this).attr('role', 'tab');
			}
			if (!$(this).attr('id')) {
				$(this).attr('id', tabId(id));
			}
			if ($panels.filter('[data-wy-adm-panel="' + id + '"]').length) {
				$(this).attr('aria-controls', panelId(id));
			}
		});

		$panels.each(function () {
			var id = String($(this).data('wy-adm-panel'));

			if (!$(this).attr('role')) {
				$(this).attr('role', 'tabpanel');
			}
			if (!$(this).attr('id')) {
				$(this).attr('id', panelId(id));
			}
			if ($tabs.filter('[data-wy-adm-tab="' + id + '"]').length) {
				$(this).attr('aria-labelledby', tabId(id));
			}
		});

		function current() {
			var $on = $tabs.filter('.is-active').first();
			return $on.length ? String($on.data('wy-adm-tab')) : '';
		}

		/*
		 * 只同步 ARIA，不动 class。
		 *
		 * 单独抽出来是因为首屏有两种落地方式：
		 *   需要切换 → activate()（顺带同步 ARIA）
		 *   不需要切换 → 什么都不做，服务端已经把第一个渲染成 is-active
		 * 后者如果什么都不补，页面上就只有 class 没有 aria-selected，
		 * 读屏会认为「一个标签都没选中」。所以首屏无论走哪条路都要 syncAria()。
		 */
		function syncAria() {
			var on = current();

			$tabs.each(function () {
				var isOn = String($(this).data('wy-adm-tab')) === String(on);

				$(this).attr('aria-selected', isOn ? 'true' : 'false');
				// 方向键 + 单点停留：tablist 的既定模式
				$(this).attr('tabindex', isOn ? '0' : '-1');
			});
		}

		/*
		 * sync=true 时才改地址栏。
		 * 首屏没发生切换就别把默认标签写进 URL —— 那会让每次进页面
		 * 地址栏都多一个没有信息量的 wy_tab=basic。
		 */
		function activate(id, sync) {
			if (!id) {
				return;
			}

			$tabs.removeClass('is-active');
			$tabs.filter('[data-wy-adm-tab="' + id + '"]').addClass('is-active');
			$panels.removeClass('is-active');
			$panels.filter('[data-wy-adm-panel="' + id + '"]').addClass('is-active');

			syncAria();
			writeStore(id);

			if (sync) {
				syncUrl(id, true);
			}
		}

		/*
		 * 方向键在标签之间移动。
		 *
		 * 这是 WAI-ARIA 对 tablist 的约定：左右箭头切换、Home / End 跳首尾，
		 * 且选中即激活（本插件的标签切换是纯前端 DOM，没有加载成本，
		 * 用「自动激活」模式比「先移动焦点再按回车」更顺手）。
		 */
		$list.on('keydown', '[data-wy-adm-tab]', function (event) {
			var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];

			if ($.inArray(event.key, keys) === -1) {
				return;
			}

			var all = $tabs.toArray();
			var index = all.indexOf(this);

			if (index === -1) {
				return;
			}

			var next;

			if (event.key === 'Home') {
				next = 0;
			} else if (event.key === 'End') {
				next = all.length - 1;
			} else if (event.key === 'ArrowLeft') {
				next = index === 0 ? all.length - 1 : index - 1;   // 循环
			} else {
				next = index === all.length - 1 ? 0 : index + 1;
			}

			event.preventDefault();
			activate(String($(all[next]).data('wy-adm-tab')), true);
			all[next].focus();
		});

		$root.data('wy-adm-activate-tab', activate);

		$tabs.on('click', function () {
			activate($(this).data('wy-adm-tab'), true);
		});

		/*
		 * 首屏恢复：URL 显式指定了就听 URL 的，否则退回上次记住的标签。
		 * 两者都没有时**什么都不做** —— 服务端已经把第一个标签渲染成
		 * is-active，此时再动一次 DOM 只会造成一帧闪烁。
		 */
		var fromUrl = urlParam(TAB_KEY);
		var remembered = readStore();
		var restore = '';

		if (fromUrl && $tabs.filter('[data-wy-adm-tab="' + fromUrl + '"]').length) {
			restore = fromUrl;
		} else if (remembered && $tabs.filter('[data-wy-adm-tab="' + remembered + '"]').length) {
			restore = remembered;
		}

		if (restore && restore !== current()) {
			activate(restore, true);
		} else {
			// 没发生切换：只把 settings-updated 抹掉，不动 wy_tab
			syncUrl('', false);
			// 但 ARIA 还是要补 —— class 是服务端渲染的，aria 只有这里能写
			syncAria();
		}
	}

	/**
	 * 提交前把当前标签塞进表单，PHP 才能把它带回跳转地址。
	 *
	 * 顺带做提交去重：连点两次「保存设置」会真的发出两个 POST，
	 * 后一个带着同样的 nonce 覆盖前一个，用户完全看不出来发生过什么。
	 */
	function bindSaveTab(root) {
		var $root = $(root);

		$root.find('form').on('submit', function (event) {
			var $form = $(this);

			// 已在提交中：连根掐断。只 preventDefault 不够 —— 它不阻止
			// 同元素上的其它 handler 继续跑，那些 handler 里的副作用照旧发生
			if ($form.data('wy-saving')) {
				event.preventDefault();
				event.stopImmediatePropagation();
				return;
			}

			var id = '';
			if ($root.data('wy-adm-activate-tab')) {
				id = String($root.find('[data-wy-adm-tab].is-active').first().data('wy-adm-tab') || '');
			}

			if (id) {
				var $input = $form.find('input[name="' + TAB_FIELD + '"]');
				if (!$input.length) {
					$input = $('<input type="hidden">').attr('name', TAB_FIELD);
					$form.append($input);
				}
				$input.val(id);
				writeStore(id);
			}

			$form.data('wy-saving', true).addClass('is-saving');

			/*
			 * 给提交按钮也挂上 is-loading —— 与 UI 插件自己的设置页同一套视觉。
			 *
			 * 原先这里只给表单加 is-saving（CSS 里是 opacity .65 + pointer-events: none），
			 * 而设置页那边是转圈。同一个后台，两种「保存中」，用户以为其中一个卡住了。
			 */
			$form.find('button[type="submit"], input[type="submit"]').addClass('is-loading');

			// 兜底：网络 / 服务器异常导致页面没跳走时，别把按钮永久锁死
			window.setTimeout(function () {
				$form.removeData('wy-saving').removeClass('is-saving');
				$form.find('.is-loading').removeClass('is-loading');
			}, 15000);
		});
	}

	/**
	 * 原生校验拦下提交时，把出问题的字段所在的标签页切出来。
	 *
	 * 为什么需要这段：`<input type="number" min max step>` 一旦不满足约束，
	 * 浏览器会**拒绝提交**并去 focus 那个字段 —— 可它常常躺在 `display:none`
	 * 的非当前面板里（`.wy-adm__panel` 默认 display:none）。于是点「保存设置」
	 * 的观感就是「按钮按了没反应」：没有提交、没有提示、页面也不动。
	 *
	 * 数字框最容易踩：`step` 的基准是 **`min`** 而不是 0，`min="1" step="10"`
	 * 会把 2…10 全判成 stepMismatch，连默认值 60 都不合法。
	 *
	 * `invalid` 事件不冒泡，只能在捕获阶段监听。
	 */
	function bindInvalidFocus(root) {
		var $root = $(root);

		$root[0].addEventListener('invalid', function (event) {
			var field = event.target;
			if (!field || !field.closest) {
				return;
			}

			var panel = field.closest('[data-wy-adm-panel]');
			if (!panel || panel.classList.contains('is-active')) {
				return;
			}

			// 走标签按钮本身，别绕过它直接改 class —— 它还要同步
			// aria-selected、tabindex 和地址栏，自己改会漏掉这些。
			var id = panel.getAttribute('data-wy-adm-panel');
			$root.find('[data-wy-adm-tab="' + id + '"]').first().trigger('click');
		}, true);
	}

	/**
	 * 条件显隐：`data-wy-adm-show-if="a|b"` 表示 a、b 都有值才显示。
	 *
	 * 取值判定按控件类型分三种，之前只分了两种：
	 *   checkbox      看 :checked
	 *   radio 组      也看 :checked（**这是原先漏掉的一支**）
	 *   其余（text/select…）看 value 是否非空
	 *
	 * 漏掉 radio 会有什么后果：`$input.val()` 取的是**第一个** radio 的 value，
	 * 它是个非空字符串 —— 于是一组一个都没选中的 radio，也会被判为「有值」，
	 * 依赖它显隐的字段块就会错误地露出来。多选一的开关类字段常用 radio，
	 * 踩中的概率不低。
	 */
	function isFilled(root, name) {
		var $group = $(root).find('[name="' + name + '"]');
		if (!$group.length) {
			return false;
		}

		var type = String($group.first().attr('type') || '').toLowerCase();

		if (type === 'checkbox' || type === 'radio') {
			return $group.is(':checked');
		}

		// 用原生 trim 而不是 $.trim —— 后者在 jQuery 3.5 起已弃用
		return String($group.val() || '').trim() !== '';
	}

	function updateConditionals(root) {
		$(root).find('[data-wy-adm-show-if]').each(function () {
			var expr = $(this).data('wy-adm-show-if');
			if (!expr) {
				return;
			}

			var parts = String(expr).split('|');
			var show = true;

			for (var i = 0; i < parts.length; i++) {
				if (!isFilled(root, parts[i])) {
					show = false;
					break;
				}
			}

			$(this).toggleClass('is-hidden', !show);
		});
	}

	function bindConditionals(root) {
		$(root).on('change', 'input, select', function () {
			updateConditionals(root);
		});
		updateConditionals(root);
	}

	function initRepeaters(root) {
		$(root).find('[data-wy-adm-repeater]').each(function () {
			var $rep = $(this);
			var $list = $rep.find('[data-wy-adm-rep-list]');
			var $tpl = $rep.find('[data-wy-adm-rep-tpl]');
			var max = parseInt($rep.data('max'), 10) || 0;

			$rep.on('click', '[data-wy-adm-rep-add]', function (e) {
				e.preventDefault();
				if (!$tpl.length) {
					return;
				}
				if (max && $list.children().length >= max) {
					return;
				}
				var idx = $list.children().length;
				var html = $tpl.html().replace(/\{\{index\}\}/g, String(idx));
				$list.append(html);
				updateConditionals(root);
				reindexRepeater($list);
			});

			$rep.on('click', '[data-wy-adm-rep-remove]', function (e) {
				e.preventDefault();
				var min = parseInt($rep.data('min'), 10) || 0;
				if (min && $list.children().length <= min) {
					return;
				}
				$(this).closest('[data-wy-adm-rep-item]').remove();
				reindexRepeater($list);
				updateConditionals(root);
			});
		});
	}

	function reindexRepeater($list) {
		$list.children('[data-wy-adm-rep-item]').each(function (i) {
			$(this).find('[name]').each(function () {
				var name = $(this).attr('name');
				if (!name) {
					return;
				}
				$(this).attr('name', name.replace(/\[\d+\]/, '[' + i + ']'));
			});
			$(this).find('[data-wy-adm-rep-label]').each(function () {
				var tpl = $(this).data('wy-adm-rep-label');
				if (tpl) {
					$(this).text(String(tpl).replace('{{n}}', String(i + 1)));
				}
			});
		});
	}

	function initMedia(root) {
		$(root).on('click', '[data-wy-adm-media]', function (e) {
			e.preventDefault();

			/*
			 * wp.media 由 wp_enqueue_media() 提供。正常情况下一定在，
			 * 但只要有别的插件 dequeued 掉它、或它加载失败（CDN / 权限），
			 * 这里就会抛 TypeError，而症状是「点按钮毫无反应」——
			 * 排查时很难联想到是第三方的锅。给一句明确提示更省事。
			 */
			if (!window.wp || !window.wp.media) {
				window.alert('媒体库未加载，无法选择文件。请刷新页面后重试。');
				return;
			}

			var $btn = $(this);
			var type = $btn.data('wy-adm-media') || 'image';
			var $wrap = $btn.closest('[data-wy-adm-media-wrap]');
			var $input = $wrap.find('[data-wy-adm-media-url]');
			var $preview = $wrap.find('[data-wy-adm-media-preview]');

			var frame = wp.media({
				title: type === 'video' ? '选择视频' : '选择图片',
				button: { text: '使用此文件' },
				multiple: false,
				library: { type: type === 'video' ? 'video' : 'image' }
			});

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				$input.val(attachment.url || '').trigger('change');
				if ($preview.length && attachment.url && type !== 'video') {
					$preview.attr('src', attachment.url).show();
				}
			});

			frame.open();
		});

		$(root).on('click', '[data-wy-adm-media-clear]', function (e) {
			e.preventDefault();
			var $wrap = $(this).closest('[data-wy-adm-media-wrap]');
			$wrap.find('[data-wy-adm-media-url]').val('').trigger('change');
			$wrap.find('[data-wy-adm-media-preview]').attr('src', '').hide();
		});
	}

	$(function () {
		$('.wy-adm').each(function () {
			initTabs(this);
			bindSaveTab(this);
			bindInvalidFocus(this);
			bindConditionals(this);
			initRepeaters(this);
			initMedia(this);
		});
	});
})(jQuery);
