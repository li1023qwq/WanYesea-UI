<?php
/**
 * Plugin Name: 晚夜深秋·基础UI插件
 * Plugin URI: https://github.com/li1023qwq/WanYesea-UI
 * Description: 为 WordPress 后台提供卡片式侧边栏、分组导航、通知面板和深色模式，并为 WanYesea 系列插件提供可选的前台组件样式。
 * Version: 1.8.0
 * Requires at least: 5.4
 * Requires PHP: 7.0
 * Author: 晚夜深秋
 * Author URI: https://li1023.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wanyesea-ui
 *
 * 晚夜深秋 · 不改父主题、不改其它插件；后台只做外壳、前台只做兜底。
 * 后台：原生菜单仍保留在 DOM 中（仅隐藏），因此任何插件都不需要为它改一行代码。
 * 前台：front.css 全部规则挂在 `body.wanyesea-fallback.wanyesea-ui-front` 之下，
 * 只在「主题没有设计系统」且本层已入队时生效，子比主题下 0 行生效。
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WANYESEA_UI_VERSION', '1.8.0');
define('WANYESEA_UI_FILE', __FILE__);
define('WANYESEA_UI_PATH', plugin_dir_path(__FILE__));
define('WANYESEA_UI_URL', plugins_url('', __FILE__));
define('WANYESEA_UI_SLUG', 'wanyesea');
define('WANYESEA_UI_GROUPS_SLUG', 'wanyesea-groups');
define('WANYESEA_UI_CLASSIFICATION_SLUG', 'wanyesea-classification');
define('WANYESEA_UI_MAINTENANCE_SLUG', 'wanyesea-maintenance');
define('WANYESEA_UI_UPDATE_SLUG', 'wanyesea-update');
/** 二级面板页 slug：不挂在任何菜单下，只在点卡片时被访问 */
define('WANYESEA_UI_PANEL_SLUG', 'wanyesea-panel');
/** WanYesea 仪表盘（默认落地；系统仪表盘仍为 index.php） */
define('WANYESEA_UI_DASHBOARD_SLUG', 'wanyesea-dashboard');
define('WANYESEA_UI_OPTION', 'wanyesea_ui');
define('WANYESEA_UI_CAP', 'manage_options');
/** 用户级「临时关闭卡片侧边栏」开关的 usermeta 键 */
define('WANYESEA_UI_USERMETA_OFF', 'wanyesea_ui_sidebar_off');

/**
 * 引入插件文件。
 */
function wanyesea_ui_bootstrap()
{
    $files = array(
        'includes/helpers.php',
        'includes/admin-shell.php',
        'includes/registry.php',
        'includes/collector.php',
        'includes/sidebar.php',
        'includes/panel.php',
        'includes/dashboard.php',
        'includes/toolbar.php',
        'includes/subnav.php',
        'includes/notices.php',
        'includes/settings.php',
        'includes/maintenance.php',
        'includes/github-updater.php',
        'includes/assets.php',
        'includes/front.php',
    );

    foreach ($files as $file) {
        $path = WANYESEA_UI_PATH . $file;
        if (file_exists($path)) {
            require_once $path;
        }
    }
}
wanyesea_ui_bootstrap();

/**
 * 激活：写入默认配置（保留旧值，仅补缺）。
 */
function wanyesea_ui_activate()
{
    $existing = get_option(WANYESEA_UI_OPTION);
    $defaults = wanyesea_ui_defaults();
    $defaults['_version'] = WANYESEA_UI_VERSION;

    if (!is_array($existing)) {
        add_option(WANYESEA_UI_OPTION, $defaults);
    } else {
        update_option(WANYESEA_UI_OPTION, array_merge($defaults, $existing));
    }
}
register_activation_hook(__FILE__, 'wanyesea_ui_activate');

/**
 * 停用：甩掉请求内缓存并刷新 rewrite 规则。
 *
 * 面板 / 仪表盘页是挂了 query var 的虚拟页，规则由本插件注册；停用后必须重刷，
 * 否则这些地址会留成 404，直到用户下次保存固定链接。
 * 这里刻意不删 `wanyesea_ui` 选项 —— 停用不是卸载，重新启用要能接回原设置。
 */
function wanyesea_ui_deactivate()
{
    unset($GLOBALS['wanyesea_ui_options']);
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'wanyesea_ui_deactivate');

/**
 * 版本升级：补齐新增配置键、迁移旧默认值。
 *
 * 挂在 admin_init，靠 `_version` 判断，只在版本变化时执行一次。
 * 直接升级插件文件（不重新启用）也会走到这里。
 *
 * 品牌副标题与分组名称从 1.2.1 起是固定文案，不在这里处理 ——
 * wanyesea_ui_update_options() 会通过 wanyesea_ui_normalize_options()
 * 把它们钉回默认值，历史遗留的自定义值顺手就被清掉了。
 */
function wanyesea_ui_maybe_upgrade()
{
    $stored = get_option(WANYESEA_UI_OPTION);
    if (!is_array($stored)) {
        return;
    }

    $current = isset($stored['_version']) ? (string) $stored['_version'] : '0';
    if (version_compare($current, WANYESEA_UI_VERSION, '>=')) {
        return;
    }

    // 1.1.0：新增「其他插件」分组，顺序里补上 others，插到「系统」之前，
    // 避免升级后它跑到最后
    $order = isset($stored['order']) && is_array($stored['order'])
        ? array_values($stored['order'])
        : array();
    if (!in_array('others', $order, true)) {
        $pos = array_search('system', $order, true);
        if ($pos === false) {
            $order[] = 'others';
        } else {
            array_splice($order, (int) $pos, 0, array('others'));
        }
        $stored['order'] = $order;
    }

    $stored['_version'] = WANYESEA_UI_VERSION;

    wanyesea_ui_update_options($stored);
}
add_action('admin_init', 'wanyesea_ui_maybe_upgrade');
