<?php
/**
 * 本插件的后台设置与独立子菜单。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 设置子页面定义。
 *
 * @return array
 */
function wanyesea_ui_settings_pages()
{
    return array(
        WANYESEA_UI_SLUG                => array(
            'menu_title' => '基础设置',
            'page_title' => '基础设置',
            'description' => '卡片式侧边栏、统一入口与后台视觉规范。',
            'template'   => 'settings-general.php',
            'icon'       => 'dashicons-admin-generic',
        ),
        WANYESEA_UI_GROUPS_SLUG         => array(
            'menu_title' => '分组管理',
            'page_title' => '分组管理',
            'description' => '调整侧边栏中各一级分组的显示顺序。',
            'template'   => 'settings-groups.php',
            'icon'       => 'dashicons-editor-ol',
        ),
        WANYESEA_UI_CLASSIFICATION_SLUG => array(
            'menu_title' => '菜单归类',
            'page_title' => '菜单归类',
            'description' => '为每个后台一级菜单指定显示分组，或恢复自动判定。',
            'template'   => 'settings-classification.php',
            'icon'       => 'dashicons-category',
        ),
        WANYESEA_UI_UPDATE_SLUG         => array(
            'menu_title' => '检查更新',
            'page_title' => 'GitHub 更新',
            'description' => '检查 GitHub Releases 中的 WanYesea-UI 正式版本。',
            'template'   => 'settings-update.php',
            'icon'       => 'dashicons-update',
        ),
        WANYESEA_UI_MAINTENANCE_SLUG    => array(
            'menu_title' => '备份与导入',
            'page_title' => '备份与导入',
            'description' => '管理设置备份、导入与导出。',
            'template'   => 'settings-maintenance.php',
            'icon'       => 'dashicons-backup',
        ),
    );
}

/**
 * 注册顶级菜单和设置子菜单。
 *
 * 第一个子菜单与父级同 slug，避免 WordPress 自动插入重复的父级链接。
 *
 * @return void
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

    foreach (wanyesea_ui_settings_pages() as $slug => $page) {
        add_submenu_page(
            WANYESEA_UI_SLUG,
            '晚夜深秋·基础UI插件 · ' . $page['page_title'],
            $page['menu_title'],
            WANYESEA_UI_CAP,
            $slug,
            'wanyesea_ui_settings_page'
        );
    }
}
add_action('admin_menu', 'wanyesea_ui_admin_menu', 9);

/**
 * 把自己也登记进注册表，卡片文案才可控。
 *
 * @return void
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
 *
 * @return void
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
 * 返回当前设置子页 slug；无效 page 一律回退基础设置。
 *
 * @return string
 */
function wanyesea_ui_settings_current_page()
{
    $page  = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : WANYESEA_UI_SLUG;
    $pages = wanyesea_ui_settings_pages();

    return isset($pages[$page]) ? $page : WANYESEA_UI_SLUG;
}

/**
 * 当前是否在本插件的任一设置子页。
 *
 * @return bool
 */
function wanyesea_ui_is_settings_page()
{
    if (!is_admin() || wp_doing_ajax()) {
        return false;
    }

    $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';

    return isset(wanyesea_ui_settings_pages()[$page]);
}

/**
 * 清洗设置提交。
 *
 * 拆页后只处理当前页面拥有的字段，不能让缺失复选框误清掉其它页面的配置。
 * 没有 section 标记时保留旧的全表单语义，兼容主题覆盖的旧模板。
 *
 * @param mixed $input 原始提交配置。
 * @return array
 */
function wanyesea_ui_sanitize_options($input)
{
    $existing = wanyesea_ui_option();
    $input    = is_array($input) ? $input : array();
    $section  = isset($_POST['wanyesea_ui_section'])
        ? sanitize_key(wp_unslash($_POST['wanyesea_ui_section']))
        : 'legacy';
    $defaults = wanyesea_ui_defaults();

    // 导入、恢复及旧版全表单会传入完整配置。此类调用不能受当前请求
    // 的 section 标记影响，否则会把完整配置错误当成某个拆分页的局部提交。
    $is_full_option_set = array_key_exists('order', $input) || array_key_exists('overrides', $input);
    $section            = $is_full_option_set ? 'legacy' : $section;
    $out                = $existing;

    if ($section === 'general' || $section === 'legacy') {
        foreach (array('enabled', 'search', 'subnav', 'notices', 'show_system') as $flag) {
            $out[$flag] = !empty($input[$flag]) ? 1 : 0;
        }

        $theme = isset($input['theme']) ? sanitize_key($input['theme']) : 'auto';
        $out['theme'] = in_array($theme, array('auto', 'light', 'dark'), true) ? $theme : 'auto';

        $width = isset($input['width']) ? absint($input['width']) : 300;
        $out['width'] = max(240, min(420, $width));
    }

    if ($section === 'groups' || $section === 'legacy') {
        $allowed = wanyesea_ui_group_keys();
        $order   = array();
        if (!empty($input['order']) && is_array($input['order'])) {
            foreach ($input['order'] as $key) {
                if (!is_string($key)) {
                    continue;
                }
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
    }

    if ($section === 'classification' || $section === 'legacy') {
        $allowed   = wanyesea_ui_group_keys();
        $overrides = array();
        if (!empty($input['overrides']) && is_array($input['overrides'])) {
            foreach ($input['overrides'] as $slug => $group) {
                if (!is_string($slug) || !is_string($group)) {
                    continue;
                }
                $group = sanitize_key($group);
                if ($group === '' || $group === 'auto' || !in_array($group, $allowed, true)) {
                    continue;
                }
                $key = wanyesea_ui_norm_slug($slug);
                if ($key !== '') {
                    $overrides[$key] = $group;
                }
            }
        }
        $out['overrides'] = $overrides;
    }

    $out['brand_sub'] = $defaults['brand_sub'];
    $out['labels']    = $defaults['labels'];
    $out['_version']  = WANYESEA_UI_VERSION;
    $GLOBALS['wanyesea_ui_options'] = $out;

    return $out;
}

/**
 * 给设置页的 body 加标记类。
 *
 * @param string $classes 现有 body class。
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

    return wanyesea_ui_body_class_append($classes, $add);
}
add_filter('admin_body_class', 'wanyesea_ui_settings_body_class');

/**
 * 渲染当前设置子页。
 *
 * @return void
 */
function wanyesea_ui_settings_page()
{
    if (!current_user_can(WANYESEA_UI_CAP)) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'));
    }

    $current_page = wanyesea_ui_settings_current_page();
    $pages        = wanyesea_ui_settings_pages();
    $page          = $pages[$current_page];
    $opt           = wanyesea_ui_option();
    $group_defs    = wanyesea_ui_group_defs();
    $order         = wanyesea_ui_group_order();
    $labels        = array();
    foreach ($group_defs as $key => $definition) {
        $labels[$key] = $definition['label'];
    }

    $collected   = wanyesea_ui_collect();
    $item_count  = 0;
    $group_count = 0;
    foreach ($collected as $group) {
        $count = isset($group['items']) ? count($group['items']) : 0;
        if ($count > 0) {
            $group_count++;
            $item_count += $count;
        }
    }

    $items = wanyesea_ui_all_menu_items();
    $theme = (string) wanyesea_ui_opt('theme', 'auto');
    $theme = in_array($theme, array('light', 'dark'), true) ? $theme : 'auto';
    $is_dark = $theme === 'dark';

    $accent_light = wanyesea_ui_admin_accent();
    $registered   = function_exists('wanyesea_ui_get_plugin') ? wanyesea_ui_get_plugin(WANYESEA_UI_SLUG) : null;
    if ($registered && !empty($registered['accent'])) {
        $accent_light = (string) $registered['accent'];
    }
    $accent_dark = wanyesea_ui_dark_accent($accent_light);
    $accent      = $is_dark ? $accent_dark : $accent_light;
    $width       = max(240, min(420, (int) wanyesea_ui_opt('width', 300)));
    $saved       = isset($_GET['settings-updated']) && $_GET['settings-updated']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    $off_url     = add_query_arg('wy_sidebar', 'off', wanyesea_ui_current_url());
    $on_url      = add_query_arg('wy_sidebar', 'on', wanyesea_ui_current_url());

    $changelog_html = function_exists('wanyesea_ui_changelog_html') ? wanyesea_ui_changelog_html(wanyesea_ui_changelog_raw()) : '';
    $backups        = function_exists('wanyesea_ui_backups') ? wanyesea_ui_backups() : array();
    $backup_notice  = isset($_GET['wy_backup_notice']) ? sanitize_key(wp_unslash($_GET['wy_backup_notice'])) : '';
    $export_url     = function_exists('wanyesea_ui_export_options')
        ? wp_nonce_url(add_query_arg('wy_export', '1', menu_page_url(WANYESEA_UI_MAINTENANCE_SLUG, false)), 'wanyesea_ui_export')
        : '';
    $page_description = $page['description'];
    $content_template = WANYESEA_UI_PATH . 'templates/' . $page['template'];

    if (!is_readable($content_template)) {
        wp_die(esc_html__('设置页面模板不可用。', 'wanyesea-ui'));
    }

    $shell_template = locate_template(array('wanyesea-ui/settings-shell.php'));
    if (!$shell_template) {
        $shell_template = WANYESEA_UI_PATH . 'templates/settings-shell.php';
    }

    include $shell_template;
}
