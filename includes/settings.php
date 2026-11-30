<?php
/**
 * 本插件自己的后台设置页。
 *
 * 它本身也是「我的插件」组里的一张卡片 —— 保持一致，不自立门户。
 *
 * 页面结构在 templates/settings.php 里（可被主题覆盖），本文件只负责
 * 「注册菜单 / 注册设置 / 清洗数据 / 备齐模板要用的变量」。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 注册顶级菜单。
 *
 * 全系列唯一一个属于 WanYesea 的菜单项；其它子插件都不需要再建菜单，
 * 它们的原生菜单会被侧边栏自动识别并归入「我的插件」组。
 */
function wanyesea_ui_admin_menu()
{
    add_menu_page(
        '晚夜深秋·基础UI插件',
        '基础UI插件',
        WANYESEA_UI_CAP,
        WANYESEA_UI_SLUG,
        'wanyesea_ui_settings_page',
        'dashicons-screenoptions',
        3
    );
}
add_action('admin_menu', 'wanyesea_ui_admin_menu', 9);

/**
 * 把自己也登记进注册表，卡片文案才可控。
 */
function wanyesea_ui_self_register()
{
    wanyesea_ui_register_plugin(array(
        'slug'        => WANYESEA_UI_SLUG,
        'name'        => '基础UI插件',
        'full_name'   => '晚夜深秋·基础UI插件',
        'description' => '卡片式侧边栏、统一入口与后台视觉规范。',
        'version'     => WANYESEA_UI_VERSION,
        'icon'        => 'dashicons-screenoptions',
        'group'       => 'plugins',
        'order'       => 1,
        'accent'      => '#3b82f6',
        'cover'       => WANYESEA_UI_URL . '/assets/img/cover.svg',
    ));
}
add_action('admin_menu', 'wanyesea_ui_self_register', 8);

/**
 * 注册设置。
 */
function wanyesea_ui_register_settings()
{
    register_setting('wanyesea_ui_group', WANYESEA_UI_OPTION, array(
        'type'              => 'array',
        'sanitize_callback' => 'wanyesea_ui_sanitize_options',
        'default'           => wanyesea_ui_defaults(),
    ));
}
add_action('admin_init', 'wanyesea_ui_register_settings');

/**
 * 清洗提交的配置。
 *
 * @param mixed $input
 * @return array
 */
function wanyesea_ui_sanitize_options($input)
{
    $existing = wanyesea_ui_option();
    $input    = is_array($input) ? $input : array();
    $out      = $existing;

    // 开关
    foreach (array('enabled', 'search', 'subnav', 'notices', 'show_system') as $flag) {
        $out[$flag] = !empty($input[$flag]) ? 1 : 0;
    }

    // 配色
    $theme = isset($input['theme']) ? sanitize_key($input['theme']) : 'auto';
    $out['theme'] = in_array($theme, array('auto', 'light', 'dark'), true) ? $theme : 'auto';

    // 宽度
    $width = isset($input['width']) ? absint($input['width']) : 300;
    $out['width'] = max(240, min(420, $width));

    // 品牌副标题与分组名称是**固定文案**：表单里没有入口，这里也直接忽略提交值。
    // 文案定义在 wanyesea_ui_defaults()，读取时由 wanyesea_ui_normalize_options() 兜底钉死。
    $defaults         = wanyesea_ui_defaults();
    $out['brand_sub'] = $defaults['brand_sub'];
    $out['labels']    = $defaults['labels'];

    // 分组顺序（多选框，按提交顺序取）
    $allowed = wanyesea_ui_group_keys();
    $order   = array();
    if (!empty($input['order']) && is_array($input['order'])) {
        foreach ($input['order'] as $key) {
            $key = sanitize_key($key);
            if (in_array($key, $allowed, true) && !in_array($key, $order, true)) {
                $order[] = $key;
            }
        }
    }
    foreach ($allowed as $key) {
        if (!in_array($key, $order, true)) {
            $order[] = $key;
        }
    }
    $out['order'] = $order;

    // 归类覆盖：归一化 slug => 分组
    $overrides = array();
    if (!empty($input['overrides']) && is_array($input['overrides'])) {
        foreach ($input['overrides'] as $slug => $group) {
            $group = sanitize_key($group);
            if ($group === '' || $group === 'auto' || !in_array($group, $allowed, true)) {
                continue;
            }
            $key = wanyesea_ui_norm_slug($slug);
            if ($key === '') {
                continue;
            }
            $overrides[$key] = $group;
        }
    }
    $out['overrides'] = $overrides;

    // 写回时同步请求内缓存
    $GLOBALS['wanyesea_ui_options'] = $out;

    return $out;
}

/**
 * 当前是否在本插件的设置页。
 *
 * 资源加载与 body class 都要用，所以单独抽出来 —— 判断条件必须只有一处。
 *
 * @return bool
 */
function wanyesea_ui_is_settings_page()
{
    if (!is_admin() || wp_doing_ajax()) {
        return false;
    }

    return isset($_GET['page']) && $_GET['page'] === WANYESEA_UI_SLUG;
}

/**
 * 给设置页的 body 加标记类。
 *
 * `wy-set-page` 用于把深色底、页脚配色等页面级样式限定在这一页；
 * `wy-ui-dark` 跟随插件自己的配色设置 —— 选了深色就把整页也变深，
 * 所见即所得，不必等到保存后才在别处看到效果。
 *
 * 只挂这两个：设置页不再渲染侧边栏预览，也就不需要 sidebar.css 那套
 * body.wy-ui-dark 深色分支，多挂一个类只会让人误以为这里还依赖侧边栏样式。
 *
 * @param string $classes
 * @return string
 */
function wanyesea_ui_settings_body_class($classes)
{
    if (!wanyesea_ui_is_settings_page()) {
        return $classes;
    }

    $add = 'wy-set-page';

    if ((string) wanyesea_ui_opt('theme', 'auto') === 'dark') {
        $add .= ' wy-ui-dark';
    }

    // 同 wanyesea_ui_body_class()：尾空格不能省，否则会被 Codestar 框架粘住
    return wanyesea_ui_body_class_append($classes, $add);
}
add_filter('admin_body_class', 'wanyesea_ui_settings_body_class');

/**
 * 渲染设置页。
 *
 * 只负责备数据 + 选模板，实际标记全在 templates/settings.php，
 * 这样主题可以整页覆盖，和侧边栏 / 二级面板的处理方式一致。
 */
function wanyesea_ui_settings_page()
{
    if (!current_user_can(WANYESEA_UI_CAP)) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'));
    }

    $opt = wanyesea_ui_option();

    // 分组名与顺序直接取侧边栏那套定义，保证设置页和侧边栏叫法一致
    $group_defs = wanyesea_ui_group_defs();
    $order      = wanyesea_ui_group_order();

    $labels = array();
    foreach ($group_defs as $key => $def) {
        $labels[$key] = $def['label'];
    }

    // 概览计数：直接数采集结果，不必再铺一份预览骨架
    $collected   = wanyesea_ui_collect();
    $item_count  = 0;
    $group_count = 0;
    foreach ($collected as $group) {
        $n = isset($group['items']) ? count($group['items']) : 0;
        if ($n > 0) {
            $group_count++;
            $item_count += $n;
        }
    }

    $items = wanyesea_ui_all_menu_items();

    // 页面配色：auto 与 light 都按浅色底渲染（与侧边栏现有行为一致）
    $theme   = (string) wanyesea_ui_opt('theme', 'auto');
    $theme   = in_array($theme, array('light', 'dark'), true) ? $theme : 'auto';
    $is_dark = ($theme === 'dark');

    $accent_light = wanyesea_ui_admin_accent();
    $reg          = function_exists('wanyesea_ui_get_plugin') ? wanyesea_ui_get_plugin(WANYESEA_UI_SLUG) : null;
    if ($reg && !empty($reg['accent'])) {
        $accent_light = (string) $reg['accent'];
    }

    // 与 includes/sidebar.php、includes/admin-shell.php 共用同一套提亮算法
    $accent_dark = wanyesea_ui_dark_accent($accent_light);
    $accent = $is_dark ? $accent_dark : $accent_light;

    $width = max(240, min(420, (int) wanyesea_ui_opt('width', 300)));

    $saved   = isset($_GET['settings-updated']) && $_GET['settings-updated']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $off_url = add_query_arg('wy_sidebar', 'off', wanyesea_ui_current_url());
    $on_url  = add_query_arg('wy_sidebar', 'on', wanyesea_ui_current_url());

    $template = locate_template(array('wanyesea-ui/settings.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/settings.php';
    }

    include $template;
}
