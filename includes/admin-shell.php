<?php
/**
 * WanYesea 子插件共用后台设置页外壳。
 *
 * 侧边栏 / 顶栏由 UI 插件管；这里管「设置页长什么样」—— 深色、强调色、
 * body class、公共资源加载。子插件只负责自己的字段 markup。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 强制深色模式下的页面强调色兜底值。
 *
 * 仅在没有可用强调色时（配色方案解析失败、子插件也没登记 accent）才用到；
 * 正常路径走 wanyesea_ui_dark_accent() 把当前强调色提亮一档。
 * 常量名保留 —— 子插件可能在读。
 */
define('WANYESEA_UI_ADMIN_DARK_ACCENT', '#6ea8fe');

/**
 * 设置页是否使用深色外观（跟随 UI 插件统一配色）。
 *
 * @return bool
 */
function wanyesea_ui_admin_is_dark()
{
    return 'dark' === (string) wanyesea_ui_opt('theme', 'auto');
}

/**
 * 解析后的页面强调色。
 *
 * @param bool|null $is_dark 传 null 时自动判断。
 * @param string    $slug    可选子插件 slug；有注册表 accent 时优先用。
 * @return string hex
 */
function wanyesea_ui_admin_accent_resolved($is_dark = null, $slug = '')
{
    if ($is_dark === null) {
        $is_dark = wanyesea_ui_admin_is_dark();
    }

    $brand = '';
    if ($slug !== '' && function_exists('wanyesea_ui_get_plugin')) {
        $reg = wanyesea_ui_get_plugin($slug);
        if ($reg && !empty($reg['accent'])) {
            $brand = (string) $reg['accent'];
        }
    }

    if ($brand !== '') {
        // 深色下提亮一档，保证白字 Tab / 主按钮可读
        return $is_dark ? wanyesea_ui_dark_accent($brand) : $brand;
    }

    if ($is_dark) {
        // 原先这里直接返回常量，等于无视用户在个人资料里选的后台配色方案。
        // 改为「先取方案色、再提亮」，深色下「跟随」才有意义。
        $scheme = wanyesea_ui_admin_accent();

        return $scheme !== '' ? wanyesea_ui_dark_accent($scheme) : WANYESEA_UI_ADMIN_DARK_ACCENT;
    }

    return wanyesea_ui_admin_accent();
}

/**
 * 由强调色派生卡片图标块用的 CSS 变量片段。
 *
 * @param string $accent 基色。
 * @return string
 */
function wanyesea_ui_admin_accent_vars($accent)
{
    /*
     * 原先这里自己算了五个衍生值，且深色比例停留在早期的 24% ——
     * 而 sidebar / panel 因为实测「24% 时某些色相下三级文字只剩 2.45:1」
     * 早已降到 16%。同一句「选中态」在两块界面上是两种观感。
     *
     * 现在统一走 helpers.php 的 wanyesea_ui_accent_vars()：同一个比例、
     * 同一份算法，并额外产出 `--wy-adm-a-ink`（压在实心色块上的文字色，
     * 自动选深 / 浅），省得每处再靠 body.wy-ui-dark 硬编码反色。
     *
     * 变量名前缀 `--wy-adm-a` 保持不变 —— 对外 API，子插件已在用。
     */
    if (!function_exists('wanyesea_ui_accent_vars')) {
        return '';
    }

    return wanyesea_ui_accent_vars($accent, 'wy-adm-a');
}

/* -------------------------------------------------------------------------
 * 设置页标签页：保存后原地停留在当前标签
 *
 * 背景：子插件设置页是「本页 POST + 302 回跳」的保存方式，回跳地址里
 * 只有 settings-updated=1，标签状态没有任何载体 —— 于是每次保存都会回到
 * 第一个标签页。调一个开关要切三次标签，连续保存时体验尤其糟。
 *
 * 载体统一用 URL 上的 wy_tab，配一个提交时注入的 _wy_tab 隐藏域：
 *
 *   点标签   → JS 切 DOM，同时 history.replaceState 写 ?wy_tab=xxx（不刷新）
 *   点保存   → JS 往表单塞 _wy_tab 隐藏域，把当前标签带进 POST
 *   PHP 保存 → wanyesea_ui_admin_saved_redirect() 把它回写到跳转地址
 *   页面渲染 → wanyesea_ui_admin_tab() 读 ?wy_tab=，服务端直接给正确标签
 *             打 is-active —— 首屏不闪，不靠 JS 事后纠正
 *
 * sessionStorage 只作兜底：万一某个子插件的 PHP 没跟着改，纯 JS 也能恢复标签。
 * ---------------------------------------------------------------------- */

/**
 * 设置页标签页的 URL 参数名。
 *
 * @return string
 */
function wanyesea_ui_admin_tab_key()
{
    /**
     * 过滤标签页参数名。
     *
     * @param string $key
     */
    return (string) apply_filters('wanyesea_ui_admin_tab_key', 'wy_tab');
}

/**
 * 解析当前标签页。
 *
 * 优先级：本次 POST 的 _wy_tab > URL 的 wy_tab > $default。
 * POST 优先是因为「保存那一刻所在标签」最可信 —— URL 上可能还留着上一次
 * 访问的旧值（点过标签写了 wy_tab，但没保存就跳走了）。
 *
 * @param string $default 取不到时的兜底（通常是第一个标签）。
 * @param array  $allowed 标签白名单；传了就只认白名单内的值，越界一律回落
 *                        到 $default。索引数组与关联数组都接受。
 * @return string
 */
function wanyesea_ui_admin_tab($default = '', $allowed = array())
{
    $key = wanyesea_ui_admin_tab_key();
    $tab = '';

    // phpcs:ignore WordPress.Security.NonceVerification.Missing
    if (isset($_POST['_wy_tab'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $tab = sanitize_key(wp_unslash($_POST['_wy_tab']));
    }

    if ($tab === '' && isset($_GET[$key])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tab = sanitize_key(wp_unslash($_GET[$key]));
    }

    if ($tab === '') {
        $tab = sanitize_key((string) $default);
    }

    if (!empty($allowed)) {
        $valid = array();
        foreach ((array) $allowed as $k => $v) {
            $valid[] = (string) (is_int($k) ? $v : $k);
        }

        if (!in_array($tab, $valid, true)) {
            $tab = sanitize_key((string) $default);
        }
    }

    return $tab;
}

/**
 * 模板里打激活态，用法：`class="wy-adm__tab" . wanyesea_ui_admin_tab_class($id, $active)`。
 *
 * 抽成函数而不是让每个子插件各写一遍三元，是为了保证标签与面板用**同一套**
 * 判定 —— 两边判据不一致时会出现「标签高亮在 A、内容停在 B」。
 *
 * @param string $id     当前标签 / 面板的 key。
 * @param string $active wanyesea_ui_admin_tab() 的返回值。
 * @return string ' is-active' 或 ''。
 */
function wanyesea_ui_admin_tab_class($id, $active)
{
    return (string) $id === (string) $active ? ' is-active' : '';
}

/**
 * 保存成功后的跳转地址：带「设置已保存」提示，并原地保留当前标签页。
 *
 * 子插件用法：
 *
 *     wp_safe_redirect(wanyesea_ui_admin_saved_redirect(admin_url('admin.php?page=xxx')));
 *     // 需要额外参数时
 *     wp_safe_redirect(wanyesea_ui_admin_saved_redirect(admin_url('admin.php'), array('page' => $slug)));
 *
 * @param string $base_url 基础地址（不含 settings-updated 与 wy_tab）。
 * @param array  $args     要一起带上的额外查询参数。
 * @return string
 */
function wanyesea_ui_admin_saved_redirect($base_url, $args = array())
{
    $args = is_array($args) ? $args : array();
    $key  = wanyesea_ui_admin_tab_key();

    $args['settings-updated'] = '1';

    // phpcs:ignore WordPress.Security.NonceVerification.Missing
    $tab = isset($_POST['_wy_tab']) ? sanitize_key(wp_unslash($_POST['_wy_tab'])) : '';

    if ($tab === '' && isset($_GET[$key])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tab = sanitize_key(wp_unslash($_GET[$key]));
    }

    if ($tab !== '') {
        $args[$key] = $tab;
    }

    return add_query_arg($args, $base_url);
}

/**
 * 子插件设置页通用上下文（模板变量）。
 *
 * @param array $args {
 *     @type string $slug        子插件 slug，用于读取注册表 accent。
 *     @type string $crumb_group 面包屑分组名，默认「WanYesea 插件」。
 *     @type string $title       当前页标题（也是大标题）。
 *     @type string $crumb_now   面包屑末级文字，默认同 title。
 *                               页面标题很长（例如带「晚夜深秋·」前缀）时，
 *                               用它给面包屑一个短名，避免末级与上级重复。
 *     @type string $version     版本号（可选）。
 *     @type string $default_tab 标签页兜底值（可选）。
 *     @type array  $tabs        标签白名单（可选）。
 * }
 * @return array
 */
function wanyesea_ui_admin_page_ctx($args)
{
    $args = is_array($args) ? $args : array();

    $is_dark = wanyesea_ui_admin_is_dark();
    $slug    = !empty($args['slug']) ? (string) $args['slug'] : '';
    $accent  = wanyesea_ui_admin_accent_resolved($is_dark, $slug);
    $title   = !empty($args['title']) ? (string) $args['title'] : '';

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $saved = isset($_GET['settings-updated']) && $_GET['settings-updated'];

    return array(
        'is_dark'     => $is_dark,
        'accent'      => $accent,
        'accent_vars' => wanyesea_ui_admin_accent_vars($accent),
        'saved'       => (bool) $saved,
        // 当前标签页：模板可直接用，省得每个子插件各自解析一遍
        'tab'         => wanyesea_ui_admin_tab(
            !empty($args['default_tab']) ? (string) $args['default_tab'] : '',
            !empty($args['tabs']) ? (array) $args['tabs'] : array()
        ),
        'crumb_group' => !empty($args['crumb_group']) ? (string) $args['crumb_group'] : 'WanYesea 插件',
        'title'       => $title,
        'crumb_now'   => !empty($args['crumb_now']) ? (string) $args['crumb_now'] : $title,
        'version'     => !empty($args['version']) ? (string) $args['version'] : '',
    );
}

/**
 * 加载子插件设置页公共资源。
 *
 * @param array $deps 额外 style 依赖。
 */
function wanyesea_ui_admin_enqueue($deps = array())
{
    if (!is_array($deps)) {
        $deps = array();
    }
    if (!in_array('dashicons', $deps, true)) {
        $deps[] = 'dashicons';
    }

    /*
     * 子插件设置页同样要吃统一令牌 —— 否则它会用自己的 --wy-adm-* 副本，
     * 与 UI 插件本体在色值上各走一遍，改色时必然出现深浅两套。
     * 顺序：tokens → admin-card → ui-kit → 子插件自有样式 → states。
     */
    if (function_exists('wanyesea_ui_enqueue_tokens')) {
        wanyesea_ui_enqueue_tokens();
        array_unshift($deps, 'wanyesea-ui-tokens');
    }

    // 资源版本按文件 mtime 取，改 CSS 后立即失效旧缓存，不牵连插件版本号。
    wp_enqueue_style(
        'wanyesea-ui-admin-card',
        WANYESEA_UI_URL . '/assets/css/admin-card.css',
        $deps,
        wanyesea_ui_asset_ver('assets/css/admin-card.css')
    );

    /*
     * 公共原子组件层。附属插件此前缺什么就自己造一遍（胶囊 5 套、表格 3 套、
     * 空态 4 套、步骤条 2 套…），且自有 CSS 几乎不引用令牌。这一层收编它们。
     * 排在 admin-card 之后、附属插件自有 admin.css 之前 —— 后者仍可覆写。
     */
    if (function_exists('wanyesea_ui_enqueue_kit')) {
        wanyesea_ui_enqueue_kit(array('wanyesea-ui-admin-card'));
    }

    /*
     * 与主体同样的五态口径（press / disabled / loading）。
     * 依赖由 wanyesea_ui_states_force_last() 在最后一刻按队列补齐 ——
     * 这里传 deps 是无效的，理由见该函数的注释。
     */
    if (function_exists('wanyesea_ui_enqueue_states')) {
        wanyesea_ui_enqueue_states();
    }

    wp_enqueue_media();

    wp_enqueue_script(
        'wanyesea-ui-admin-card',
        WANYESEA_UI_URL . '/assets/js/admin-card.js',
        array('jquery'),
        wanyesea_ui_asset_ver('assets/js/admin-card.js'),
        true
    );
}

/**
 * 注册子插件设置页的 body class（统一 wy-adm-page / wy-ui-dark）。
 *
 * @param callable $is_page 无参回调，返回 bool 表示是否当前页。
 */
function wanyesea_ui_admin_register_body_class($is_page)
{
    add_filter('admin_body_class', function ($classes) use ($is_page) {
        if (!is_callable($is_page) || !$is_page()) {
            return $classes;
        }

        $add = 'wy-adm-page';

        if (wanyesea_ui_admin_is_dark()) {
            $add .= ' wy-ui-dark';
        }

        return wanyesea_ui_body_class_append($classes, $add);
    });
}

/**
 * UI 插件是否已安装且可用。
 *
 * @return bool
 */
function wanyesea_ui_is_available()
{
    return function_exists('wanyesea_ui_opt') && function_exists('wanyesea_ui_register_plugin');
}
