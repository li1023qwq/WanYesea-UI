<?php
/**
 * 前台样式层。
 *
 * 背景
 * ---------------------------------------------------------------------
 * 本插件此前只有后台外壳（admin-shell / sidebar / settings），前台一行样式都没有。
 * 而 WanYesea 系列的前台页面（抽奖大厅、活动看板、授权商城、壁纸板块）全部
 * 建立在子比主题的 CSS 变量与工具类之上；换成 WordPress 默认主题时，那些
 * 变量不存在、工具类也没人定义，页面会散架。
 *
 * 于是每个插件各自带一份 `assets/css/base.css` 做降级兜底。本文件提供的是
 * **装了本插件之后的那一层**：同一批组件，走设计令牌，几何与状态成体系 ——
 * 也就是「有 UI 插件时更佳」的那个「更佳」。
 *
 * 两边怎么共存（不靠猜，靠机制）
 * ---------------------------------------------------------------------
 * 1. 各插件的 base.css 全部规则挂在 `body.wanyesea-fallback` 之下（(0,2,1)）；
 * 2. 本层全部规则挂在 `body.wanyesea-fallback.wanyesea-ui-front` 之下（(0,3,1)）；
 * 3. 入队顺序：front-tokens → front → base → 插件自有样式。
 *
 * 特异性高一档 + 排在后面 = **UI 层必胜**，且不必写 !important。
 * 而 `wanyesea-fallback` 由各插件按「主题有没有设计系统」自行决定，
 * 本插件不去猜、也不重复判定 —— 判定只有一处，就不会出现两个来源打架。
 *
 * 谁调用
 * ---------------------------------------------------------------------
 * 各插件在自己「确定要用前台资源」的那个回调里调 wanyesea_ui_front_enqueue()。
 * 本插件**不**做页面探测：什么算「我们的页面」只有各插件自己知道，
 * 放在这里判断必然漏。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 前台样式层是否可用。
 *
 * 判据是**文件在不在**，不是「插件激活了没」——
 * 半个安装包（assets 没传上去）时应当老实回落，而不是引用 404 的样式表。
 *
 * @return bool
 */
function wanyesea_ui_front_available()
{
    static $available = null;

    if (null !== $available) {
        return $available;
    }

    $available = file_exists(WANYESEA_UI_PATH . 'assets/css/front.css')
        && file_exists(WANYESEA_UI_PATH . 'assets/css/front-tokens.css');

    /**
     * 允许站点关掉前台层，退回各插件自带的降级基线。
     *
     * @param bool $available
     */
    $available = (bool) apply_filters('wanyesea_ui_front_available', $available);

    return $available;
}

/**
 * 本页是否已经加载了前台层。
 *
 * body_class 要靠它决定挂不挂 `wanyesea-ui-front` ——
 * 只有样式真的入队了才挂类，否则会出现「类挂了但没有对应样式」的悬空状态。
 *
 * @return bool
 */
function wanyesea_ui_front_is_loaded()
{
    return wp_style_is('wanyesea-ui-front', 'enqueued');
}

/**
 * 注册并加载前台样式层。
 *
 * 可重复调用：第二次起是 no-op。
 *
 * @param array $deps 本层自身的前置依赖句柄（一般留空）。
 * @return bool 是否可用；false 表示前台层不在，调用方应老实走自己的降级基线。
 */
function wanyesea_ui_front_enqueue($deps = array())
{
    if (!wanyesea_ui_front_available()) {
        return false;
    }

    if (!is_array($deps)) {
        $deps = array();
    }

    if (!wp_style_is('wanyesea-ui-front-tokens', 'registered')) {
        wp_register_style(
            'wanyesea-ui-front-tokens',
            WANYESEA_UI_URL . '/assets/css/front-tokens.css',
            array(),
            wanyesea_ui_asset_ver('assets/css/front-tokens.css')
        );
    }

    if (!wp_style_is('wanyesea-ui-front', 'registered')) {
        wp_register_style(
            'wanyesea-ui-front',
            WANYESEA_UI_URL . '/assets/css/front.css',
            array_merge(array('wanyesea-ui-front-tokens'), $deps),
            wanyesea_ui_asset_ver('assets/css/front.css')
        );
    }

    wp_enqueue_style('wanyesea-ui-front-tokens');
    wp_enqueue_style('wanyesea-ui-front');

    return true;
}

/**
 * 前台样式层生效时给 <body> 挂一个类。
 *
 * 前台层自己的规则全部以它为前缀 —— 见文件头「两边怎么共存」。
 *
 * @param array $classes
 * @return array
 */
function wanyesea_ui_front_body_class($classes)
{
    if (wanyesea_ui_front_is_loaded() && !in_array('wanyesea-ui-front', $classes, true)) {
        $classes[] = 'wanyesea-ui-front';
    }

    return $classes;
}
add_filter('body_class', 'wanyesea_ui_front_body_class');

/**
 * 允许站点覆盖前台令牌取值。
 *
 * front-tokens.css 只给亮色一套 —— 默认主题默认就是浅色，而
 * `prefers-color-scheme` 代表的是操作系统，不是站点配色；系统暗、站点浅时
 * 跟着系统走会得到「深卡片压在白底上」，比不跟随更糟。所以深色不做自动分支，
 * 改由这里显式覆盖：
 *
 *     add_filter('wanyesea_ui_front_vars', function ($vars) {
 *         $vars['surface'] = '#26262a';
 *         $vars['text']    = '#f0f0ee';
 *         return $vars;
 *     });
 *
 * 键名 = front-tokens.css 里 `--wy-f-<键名>` 去掉前缀。白名单校验，
 * 不认识的键直接丢 —— 这里会把值拼进 <style>，不做白名单等于开一个注入口。
 *
 * @return array
 */
function wanyesea_ui_front_var_overrides()
{
    $allowed = array(
        'bg', 'surface', 'surface-alt', 'sunken', 'sunken-2',
        'text', 'text-2', 'text-3',
        'border', 'border-strong',
        'accent', 'accent-ink', 'accent-soft',
        'ok', 'ok-soft', 'warn', 'warn-soft', 'err', 'err-soft', 'info', 'info-soft',
        'r-sm', 'r-md', 'r-lg', 'r-xl', 'r-full',
        'sh-1', 'sh-2', 'sh-pop',
        'max-width',
    );

    $raw = apply_filters('wanyesea_ui_front_vars', array());
    if (!is_array($raw)) {
        return array();
    }

    $out = array();
    foreach ($raw as $key => $value) {
        $key = strtolower((string) $key);
        if (!in_array($key, $allowed, true)) {
            continue;
        }
        // 去掉分号 / 花括号 / 反斜杠，避免从变量值里逃逸出新的 CSS 规则
        $value = trim(str_replace(array(';', '{', '}', '\\', '<', '>'), '', (string) $value));
        if ('' === $value) {
            continue;
        }
        $out[$key] = $value;
    }

    return $out;
}

/**
 * 把覆盖值以内联样式输出，紧跟 front-tokens.css。
 *
 * 挂在 99 优先级：此时各插件的入队（默认 10）都已发生，
 * wanyesea_ui_front_is_loaded() 才判得准。
 *
 * @return void
 */
function wanyesea_ui_front_print_vars()
{
    if (!wanyesea_ui_front_is_loaded()) {
        return;
    }

    $vars = wanyesea_ui_front_var_overrides();
    if (!$vars) {
        return;
    }

    $css = '';
    foreach ($vars as $key => $value) {
        $css .= '--wy-f-' . $key . ':' . $value . ';';
    }

    // 选择器与 front-tokens.css 的垫片完全一致，靠「后出现」取胜
    wp_add_inline_style(
        'wanyesea-ui-front-tokens',
        'body.wanyesea-fallback.wanyesea-ui-front{' . $css . '}'
    );
}
add_action('wp_enqueue_scripts', 'wanyesea_ui_front_print_vars', 99);
