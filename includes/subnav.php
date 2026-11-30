<?php
/**
 * 顶部导航栏二级菜单：当前板块的二级菜单，挂在顶栏中间一行。
 *
 * 与二级面板（点卡片进内容区）不是替代关系，而是两条并行的入口：
 * - 面板：整页卡片式浏览，适合「我先看看这个板块有哪些页」；
 * - 顶栏：随手一跳，适合「我知道要去哪个子页」。
 *
 * **实现方式：注册一个真正的工具栏节点，与折叠按钮、个人菜单并排在同一行。**
 *
 * ```
 * <div id="wpadminbar">
 *   <div class="quicklinks" id="wp-toolbar">
 *     <ul id="wp-admin-bar-root-default">
 *       <li id="wp-admin-bar-wanyesea-ui-fold">    ← 折叠按钮（最左）
 *       <li id="wp-admin-bar-wanyesea-ui-subnav">  ← 二级菜单（中间，flex 吃满剩余宽度）
 *     <ul id="wp-admin-bar-top-secondary">
 *       <li id="wp-admin-bar-my-account">          ← 个人菜单（最右）
 * </div>
 * ```
 *
 * 节点由 `$bar->add_node()` 注册，所以它就是 `#wp-toolbar` 里的一个 flex item ——
 * 不脱出工具栏、不额外挂 DOM、跟着工具栏一起被渲染和销毁。
 *
 * 顶栏高度保持核心原本的 32px（≤782px 是 46px），不需要额外高度补偿。
 *
 * 三个必须守住的边界：
 * 1. 板块没有二级菜单 → **不注册节点**，顶栏高度保持原样（不是 display:none 占位，
 *    那样中间会空出一块怪缝）；
 * 2. 顶栏本身没显示（用户在个人资料里关了工具栏）→ 不注册；
 * 3. 区块编辑器类页面（文章 / 页面 / 小工具 / 站点编辑器）→ 不注册。这些页面的内容骨架
 *    `.interface-interface-skeleton` 是 position: fixed、top 走核心的 !important，
 *    要把它再往下推一截得跟核心抢优先级；而编辑器本身就是全屏工作区，顶上多一行导航只是干扰。
 *
 * ≤782px 时核心会把 `#wp-toolbar > ul > li` 全部隐藏、只按白名单放行少数几个，
 * 我们的节点由 CSS 显式放行并**回到顶栏第一行**，只显示一个「二级菜单」按钮，
 * 点开是底部浮层 —— 顶栏高度因此仍是 46px（见 sidebar.css）。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 二级导航条当前是否应该渲染。
 *
 * @return bool
 */
function wanyesea_ui_subnav_enabled()
{
    if (!wanyesea_ui_is_active()) {
        return false;
    }

    // 设置页的开关（默认开）
    if (!wanyesea_ui_opt_bool('subnav')) {
        return false;
    }

    if (!is_admin_bar_showing()) {
        return false;
    }

    if (wanyesea_ui_is_block_editor_page()) {
        return false;
    }

    /**
     * 过滤二级导航条的启用状态。某个页面想单独关掉，在这里按当前页判断即可。
     *
     * @param bool $enabled
     */
    return (bool) apply_filters('wanyesea_ui_subnav_enabled', true);
}

/**
 * 当前页是否属于「区块编辑器骨架」那一类页面。
 *
 * 用 `WP_Screen::is_block_editor()` 判定，一处覆盖四类页面（文章 / 页面编辑、小工具、
 * 站点编辑器）。
 *
 * 时机上没问题：本函数在 `admin_bar_menu` 里被调用，而工具栏是在
 * `wp_admin_bar_render()`（`in_admin_header` 优先级 0）里渲染的，
 * 那时 `set_current_screen()` 早已跑过。
 *
 * @return bool
 */
function wanyesea_ui_is_block_editor_page()
{
    if (!function_exists('get_current_screen')) {
        return false;
    }

    $screen = get_current_screen();

    return $screen && method_exists($screen, 'is_block_editor') && $screen->is_block_editor();
}

/**
 * 找出「当前板块」——当前页面所属的那张侧边栏卡片。
 *
 * 直接复用采集结果里的 `active` 标记，不另写一套判定：
 * - 普通页面：`wanyesea_ui_build_item()` 按 `$parent_file` / `$submenu_file` / `$pagenow` 判定；
 * - 面板页：URL 里没有原生菜单信息，那里改用 `wy_target` 定位（见 collector.php）。
 *
 * @param array $groups 已采集的分组数据。
 * @return array|null 命中的卡片数据；没有则为 null。
 */
function wanyesea_ui_current_board($groups)
{
    foreach ((array) $groups as $group) {
        if (empty($group['items'])) {
            continue;
        }

        foreach ($group['items'] as $item) {
            if (!empty($item['active'])) {
                return $item;
            }
        }
    }

    return null;
}

/**
 * 二级导航要用的数据（板块 + 它的二级菜单）。
 *
 * 采集有成本，而本函数在一次请求里只会被问一次（注册节点时），缓存住即可。
 *
 * 调用时机是 `admin_bar_menu` —— 也就是 `wp_admin_bar_render()` 内部，
 * `menu-header.php` 已经跑完、`$parent_file` / `$submenu_file` 都已落定之后。
 *
 * @return array ['board' => array, 'subs' => array]；不该显示时返回空数组。
 */
function wanyesea_ui_subnav_data()
{
    static $data = null;

    if ($data !== null) {
        return $data;
    }

    $data = array();

    if (!wanyesea_ui_subnav_enabled()) {
        return $data;
    }

    $groups = wanyesea_ui_collect();
    if (!$groups) {
        return $data;
    }

    $board = wanyesea_ui_current_board($groups);

    // 边界 1：当前板块没有二级菜单（含「只剩父页面本身」被 build_item 清空的情况）
    if (!$board || empty($board['subs'])) {
        return $data;
    }

    /**
     * 过滤二级导航里展示的菜单项。
     *
     * @param array $subs  二级菜单项。
     * @param array $board 所属板块的卡片数据。
     */
    $subs = apply_filters('wanyesea_ui_subnav_subs', $board['subs'], $board);

    if (!$subs) {
        return $data;
    }

    $data = array(
        'board' => $board,
        'subs'  => (array) $subs,
    );

    return $data;
}

/**
 * 拼出二级菜单节点的 HTML。
 *
 * 模板走和侧边栏、二级面板同一套「主题目录可覆盖」的约定：
 * 主题里放 `wanyesea-ui/subnav.php` 即可替换。模板可用变量：
 * - `$board` array 当前板块的卡片数据
 * - `$subs`  array 要展示的二级菜单项
 *
 * 模板输出的是节点**内部**的内容（一个 `.wy-sub` 容器），不含 `<li>` 与 `.ab-item`
 * —— 那两层由 WordPress 的工具栏渲染器生成，我们插不进去也不该插。
 *
 * @return string 节点标题 HTML；不该显示时返回空串。
 */
function wanyesea_ui_subnav_html()
{
    $data = wanyesea_ui_subnav_data();

    if (!$data) {
        return '';
    }

    $board = $data['board'];
    $subs  = $data['subs'];

    $template = locate_template(array('wanyesea-ui/subnav.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/subnav.php';
    }

    ob_start();
    include $template;
    $html = ob_get_clean();

    /**
     * 过滤二级菜单节点的 HTML。改不动模板文件时，用它整体替换。
     *
     * @param string $html  节点标题 HTML。
     * @param array  $board 当前板块的卡片数据。
     * @param array  $subs  二级菜单项。
     */
    return (string) apply_filters('wanyesea_ui_subnav_html', $html, $board, $subs);
}

/**
 * 把二级菜单注册成顶栏里的一个节点。
 *
 * 挂 `admin_bar_menu`：这个 action 是在 `wp_admin_bar_render()` 里触发的
 * （`in_admin_header` 优先级 0），时机恰到好处 ——
 * - 早于它：`$parent_file` / `$submenu_file` 还没落定，`get_current_screen()` 也可能为空；
 * - 晚于它：节点赶不上 `render()`，加进去也不会输出。
 *
 * 优先级取 1000，排在折叠按钮（节点 priority -9999）之后、用户菜单那一侧不受影响。
 * 注意必须同时登记进 toolbar.php 的保留名单：精简顶栏的钩子在同一 action 的
 * 优先级 9999 上，比这里晚跑，名单里没有就会被删掉。
 *
 * @param WP_Admin_Bar $bar
 */
function wanyesea_ui_render_subnav($bar)
{
    if (!is_object($bar) || !method_exists($bar, 'add_node')) {
        return;
    }

    $html = wanyesea_ui_subnav_html();

    // 边界 1：没有二级菜单 → 不注册节点
    if ($html === '') {
        return;
    }

    $bar->add_node(array(
        'id'       => 'wanyesea-ui-subnav',
        'title'    => $html,
        // href 留空 → 核心渲染成 <div class="ab-item ab-empty-item">，
        // 不是链接、不会获得焦点跳转，正好当容器用
        'href'     => false,
        'parent'   => 'root-default',
        'priority' => 1000,
        'meta'     => array(
            'class' => 'wy-ab-subnav',
        ),
    ));
}
add_action('admin_bar_menu', 'wanyesea_ui_render_subnav', 1000);
