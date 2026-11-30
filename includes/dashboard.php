<?php
/**
 * WanYesea 仪表盘：系列插件大卡片入口。
 *
 * 与 WordPress 系统仪表盘（index.php）并存：本页是默认落地页，系统仪表盘仍在「系统」分组。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 注册隐藏仪表盘页（不进 $menu，避免多出一张侧栏卡片）。
 */
function wanyesea_ui_register_dashboard_page()
{
    add_submenu_page(
        '',
        'WanYesea 仪表盘',
        'WanYesea 仪表盘',
        wanyesea_ui_cap(),
        WANYESEA_UI_DASHBOARD_SLUG,
        'wanyesea_ui_render_dashboard_page'
    );
}
add_action('admin_menu', 'wanyesea_ui_register_dashboard_page', 9);

/**
 * 仪表盘页 body class。
 *
 * @param string $classes
 * @return string
 */
function wanyesea_ui_dashboard_body_class($classes)
{
    if (wanyesea_ui_is_dashboard_page()) {
        return wanyesea_ui_body_class_append($classes, 'wy-dash-page');
    }

    return $classes;
}
add_filter('admin_body_class', 'wanyesea_ui_dashboard_body_class');

/**
 * 访问系统仪表盘时跳到 WanYesea 仪表盘。
 */
function wanyesea_ui_redirect_wp_dashboard()
{
    if (!is_admin() || wp_doing_ajax() || wp_doing_cron()) {
        return;
    }

    if (!wanyesea_ui_is_active() || !current_user_can(wanyesea_ui_cap())) {
        return;
    }

    global $pagenow;
    if ($pagenow !== 'index.php') {
        return;
    }

    // 带 page= 的不是 WP 首页仪表盘；wy_sys=1 为「系统仪表盘」显式入口
    if (isset($_GET['page'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    if (!empty($_GET['wy_sys'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }

    wp_safe_redirect(wanyesea_ui_dashboard_url());
    exit;
}
add_action('admin_init', 'wanyesea_ui_redirect_wp_dashboard', 1);

/**
 * 渲染仪表盘。
 */
function wanyesea_ui_render_dashboard_page()
{
    if (!current_user_can(wanyesea_ui_cap())) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'));
    }

    $groups = wanyesea_ui_collect();
    $cards  = array();

    foreach ($groups as $group) {
        if (empty($group['key']) || $group['key'] !== 'plugins' || empty($group['items'])) {
            continue;
        }
        foreach ($group['items'] as $item) {
            $cards[] = $item;
        }
    }

    usort($cards, 'wanyesea_ui_sort_items');

    $theme   = (string) wanyesea_ui_opt('theme', 'auto');
    $is_dark = ($theme === 'dark');

    $template = locate_template(array('wanyesea-ui/dashboard.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/dashboard.php';
    }

    include $template;
}
