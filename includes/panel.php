<?php
/**
 * 二级菜单面板：点卡片后由本插件接管，在右侧内容区把二级菜单卡片化。
 *
 * 为什么需要一个独立页面：
 * 侧边栏是「表现层」，它挂在所有后台页面上；而面板必须是一个**真实的 wp-admin 页面**，
 * 才能借用 WordPress 自己的页面外壳（页头 / 内容区 / 页脚），而不是往别人的页面里塞浮层。
 *
 * 为什么权限是 `read` 而不是 `manage_options`：
 * 侧边栏本身对登录用户开放（作者、编辑同样看得到），如果他们点卡片会撞上 403，
 * 那卡片式侧边栏对他们就是坏的。面板只做「列出一堆链接」，不写任何数据，
 * 所以用与侧边栏一致的 wanyesea_ui_cap()。真正的设置页仍然是 manage_options。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 注册隐藏面板页。
 *
 * `parent_slug` 传空串 = 不挂在任何菜单下：
 * - 它不会出现在 `$menu` 里，所以不会被侧边栏采集，也不会多出一张卡片；
 * - 也不污染 `$submenu` 的可见项（`wanyesea_ui_collect()` 只遍历 `$menu`）；
 * - 但 `$_registered_pages` 里注册了回调，`admin.php?page=wanyesea-panel` 照常可访问。
 *
 * 时机与 `wanyesea` 顶级菜单一致（priority 9），确保 `admin_menu` 之后注册表已冻结。
 */
function wanyesea_ui_register_panel_page()
{
    add_submenu_page(
        '',
        'WanYesea 面板',
        'WanYesea 面板',
        wanyesea_ui_cap(),
        WANYESEA_UI_PANEL_SLUG,
        'wanyesea_ui_render_panel_page'
    );
}
add_action('admin_menu', 'wanyesea_ui_register_panel_page', 9);

/**
 * 给面板页的 body 加标记类，供 CSS 把「站点级通知」和面板内容分开。
 *
 * @param string $classes
 * @return string
 */
function wanyesea_ui_panel_body_class($classes)
{
    if (wanyesea_ui_is_panel_page()) {
        return wanyesea_ui_body_class_append($classes, 'wy-panel-page');
    }

    return $classes;
}
add_filter('admin_body_class', 'wanyesea_ui_panel_body_class');

/**
 * 渲染面板页。
 */
function wanyesea_ui_render_panel_page()
{
    if (!current_user_can(wanyesea_ui_cap())) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'));
    }

    $target = wanyesea_ui_panel_target();
    $groups = wanyesea_ui_collect();
    $item   = ($target !== '') ? wanyesea_ui_find_item_norm($groups, $target) : null;

    // 没有二级页面时不必多一次点击 —— 直接去该菜单本身。
    // 目标不存在（插件被停用、菜单被权限过滤掉）也走这条路，只是会落到仪表盘。
    if ($item && empty($item['subs'])) {
        wp_safe_redirect($item['url']);
        exit;
    }

    /**
     * 过滤面板数据。
     *
     * @param array|null $item   目标卡片数据；未找到为 null。
     * @param string     $target 目标归一化 slug。
     */
    $item = apply_filters('wanyesea_ui_panel_item', $item, $target);

    // 变量供模板使用：$item / $groups / $target
    $template = locate_template(array('wanyesea-ui/panel.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/panel.php';
    }

    include $template;
}
