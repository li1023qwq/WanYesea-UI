<?php
/**
 * 卡片式侧边栏渲染。
 *
 * 渲染时机选 `in_admin_header`：此时 WordPress 已完成菜单排序与权限过滤，
 * `$menu` / `$submenu` 就是最终状态；同时它位于 `<body>` 内、`#wpwrap` 之中，
 * 输出位置正确。原生 `#adminmenumain` 只是被 CSS 隐藏，功能完全保留。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 当前后台配色方案 → 强调色。
 *
 * @return string hex
 */
function wanyesea_ui_admin_accent()
{
    $scheme = get_user_option('admin_color');
    $map    = array(
        'fresh'     => '#2271b1',
        'light'     => '#04a4cc',
        'modern'    => '#3858e9',
        'blue'      => '#096484',
        'coffee'    => '#46403c',
        'ectoplasm' => '#523f6d',
        'midnight'  => '#363b3f',
        'ocean'     => '#627c66',
        'sunrise'   => '#dd823b',
    );

    if (is_string($scheme) && isset($map[$scheme])) {
        return $map[$scheme];
    }

    return '#2271b1';
}

/**
 * 在 <head> 输出动态样式变量（宽度、主题色）。
 *
 * 挂在 `admin_head` —— 此时后台样式表（含 sidebar.css）已经打印完毕，
 * 同优先级的 :root 声明按源码顺序比较，本行内样式在后，因此能覆盖
 * sidebar.css 里的兜底宽度。sidebar.css 的兜底值也刻意只写在 :root 上，
 * 不在 body 上重复声明，否则继承链会被截断、宽度设置永远不生效。
 */
function wanyesea_ui_print_head_style()
{
    if (!wanyesea_ui_is_active()) {
        return;
    }

    $width  = max(240, min(420, (int) wanyesea_ui_opt('width', 300)));
    $theme  = (string) wanyesea_ui_opt('theme', 'auto');
    $accent = wanyesea_ui_admin_accent();

    /*
     * 深色下把强调色提亮一档。
     *
     * 原先这里写死 '#6ea8fe'，等于把「跟随配色方案」在深色模式下整个废掉 ——
     * 无论用户选了哪种后台配色，深色下永远是同一支蓝。
     * 现在走 wanyesea_ui_dark_accent()，与设置页、子插件设置页同一套算法。
     */
    if ($theme === 'dark') {
        $accent = wanyesea_ui_dark_accent($accent);
    }

    printf(
        '<style id="wanyesea-ui-vars">:root{--wy-sb-w:%1$dpx;--wy-accent:%2$s;}html.wp-toolbar{--wp-admin--admin-bar--height:var(--wy-bar-h);}</style>' . "\n",
        $width,
        esc_attr($accent)
    );
}
add_action('admin_head', 'wanyesea_ui_print_head_style');

/**
 * 给 body 加标记类，便于 CSS 定位。
 *
 * 必须走 wanyesea_ui_body_class_append()：尾空格一旦漏掉，子比主题的
 * Codestar 框架会把 `csf-fa5-shims` 粘到 `wy-ui-dark` 后面，
 * 整份深色样式静默失效。详见该函数的注释。
 *
 * @param string $classes
 * @return string
 */
function wanyesea_ui_body_class($classes)
{
    if (!wanyesea_ui_is_active()) {
        return $classes;
    }

    $theme = (string) wanyesea_ui_opt('theme', 'auto');
    $theme = in_array($theme, array('light', 'dark'), true) ? $theme : 'auto';

    /*
     * 深色开关统一叫 `wy-ui-dark`（页面级就这一个，见 tokens.css 深色分支）。
     *
     * 以前这里按主题名拼出三个不同的类名（侧栏一套、设置页一套、子插件
     * 后台页一套，前缀各不相同），于是 tokens.css 里得列三条选择器，
     * 以后每加一个页面还得记着再加一条。现在只挂类、不拼后缀：
     * 浅色 / auto 一律不挂，深色才挂，CSS 那边一行都不用跟着改。
     * （旧前缀不在注释里留档：留了就会被「前缀是否已清零」的校验扫出来，
     * 而那道校验应该恒为 0，不该有例外。）
     *
     * 顺带一提：auto 目前仍是「当浅色处理」（CSS 里没有 prefers-color-scheme
     * 分支），跟改之前的行为一致，没有顺手改语义。
     */
    $add = 'wy-sidebar-active';
    if ($theme === 'dark') {
        $add .= ' wy-ui-dark';
    }

    return wanyesea_ui_body_class_append($classes, $add);
}
add_filter('admin_body_class', 'wanyesea_ui_body_class');

/**
 * 输出侧边栏。
 */
function wanyesea_ui_render_sidebar()
{
    if (!wanyesea_ui_is_active()) {
        return;
    }

    $groups = wanyesea_ui_collect();

    if (!$groups) {
        return;
    }

    $theme    = (string) wanyesea_ui_opt('theme', 'auto');
    $theme    = in_array($theme, array('light', 'dark'), true) ? $theme : 'auto';
    $show_srch = wanyesea_ui_opt_bool('search');
    $sub      = (string) wanyesea_ui_opt('brand_sub', '晚夜深秋 · 统一后台');

    // 面板内容渲染到模板里，便于主题覆盖
    $template = locate_template(array('wanyesea-ui/sidebar.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/sidebar.php';
    }

    /**
     * 过滤侧边栏分组数据（渲染前最后一站）。
     *
     * @param array $groups
     */
    $groups = apply_filters('wanyesea_ui_sidebar_groups', $groups);

    include $template;
}
add_action('in_admin_header', 'wanyesea_ui_render_sidebar', 5);

/**
 * 顶栏最左的「折叠 / 展开」按钮。
 *
 * 挂在 `#wp-admin-bar-root-default` 下、priority 取极小值，保证它是顶栏的第一个元素。
 * 位置**固定在顶栏左端**，不随侧边栏宽度变化 —— 侧边栏收起时按钮不会跟着跳到
 * 64px 处，鼠标不用追着跑。
 *
 * 一个按钮管两种形态，由 CSS 按断点换图标、JS 按断点换行为：
 * - 桌面：折叠 / 展开侧边栏（左右箭头）
 * - ≤960px：打开 / 关闭抽屉（汉堡图标）
 *
 * 注意：这个节点必须出现在 toolbar.php 的保留名单里，否则会被精简掉。
 *
 * @param WP_Admin_Bar $bar
 */
function wanyesea_ui_admin_bar_menu($bar)
{
    if (!wanyesea_ui_is_active()) {
        return;
    }

    $bar->add_node(array(
        'id'       => 'wanyesea-ui-fold',
        'title'    => '<span class="wy-foldicon" aria-hidden="true"></span>'
            . '<span class="screen-reader-text">折叠 / 展开侧边栏</span>',
        'href'     => '#',
        'parent'   => false,
        'priority' => -9999,
        'meta'     => array(
            'title' => '折叠 / 展开侧边栏',
            'class' => 'wy-ab-fold',
        ),
    ));
}
add_action('admin_bar_menu', 'wanyesea_ui_admin_bar_menu', 999);

/**
 * 逃生提示：当用户用 ?wy_sidebar=off 关掉侧边栏时，给个明显的恢复入口。
 */
function wanyesea_ui_disabled_notice()
{
    if (!is_admin() || wp_doing_ajax() || !current_user_can(wanyesea_ui_cap())) {
        return;
    }
    if (!wanyesea_ui_user_disabled()) {
        return;
    }

    $url = add_query_arg('wy_sidebar', 'on', wanyesea_ui_current_url());

    echo '<div class="notice notice-warning"><p>';
    echo '<b>WanYesea 卡片式侧边栏已关闭</b>，当前显示的是 WordPress 原生菜单。';
    echo ' <a href="' . esc_url($url) . '">点此恢复卡片式侧边栏</a>';
    echo '</p></div>';
}
add_action('admin_notices', 'wanyesea_ui_disabled_notice');

/**
 * 当前后台 URL。
 *
 * @return string
 */
function wanyesea_ui_current_url()
{
    global $pagenow;

    $query = $_GET; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 仅用于回跳
    unset($query['wy_sidebar']);

    $base = isset($pagenow) ? $pagenow : 'index.php';

    return add_query_arg(array_map('wp_unslash', $query), admin_url($base));
}
