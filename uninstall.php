<?php
/**
 * 卸载清理：删选项、清缓存、按需清 usermeta。
 *
 * 本插件不建自定义表，所以这里没有「DROP TABLE」那一档；「删不删用户侧痕迹」
 * 由选项中的 `purge_on_uninstall` 控制（当前设置页没有开关），默认关：
 * 别人卸载插件时，不该顺手把每个用户「临时关闭侧边栏」的偏好抹掉。
 * 选项与缓存条目无论开关如何都会删 —— 它们本来就该跟着插件走。
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

// 自给自足：不再 require 插件入口（那会把整条 bootstrap 链拉进来）。
// 这里只依赖两个键名，重复声明一次 hop 比在卸载期加载全套 includes 稳。
if (!defined('WANYESEA_UI_OPTION')) {
    define('WANYESEA_UI_OPTION', 'wanyesea_ui');
}
if (!defined('WANYESEA_UI_BACKUP_OPTION')) {
    define('WANYESEA_UI_BACKUP_OPTION', WANYESEA_UI_OPTION . '_backups');
}
if (!defined('WANYESEA_UI_USERMETA_OFF')) {
    define('WANYESEA_UI_USERMETA_OFF', 'wanyesea_ui_sidebar_off');
}

$options = get_option(WANYESEA_UI_OPTION, array());
$purge   = is_array($options) && !empty($options['purge_on_uninstall']);

delete_option(WANYESEA_UI_OPTION);
delete_option(WANYESEA_UI_BACKUP_OPTION);

$transient_like = $wpdb->esc_like('_transient_wanyesea_ui_') . '%';
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $transient_like,
        $wpdb->esc_like('_transient_timeout_wanyesea_ui_') . '%'
    )
);

$site_transient_like = $wpdb->esc_like('_site_transient_wanyesea_ui_') . '%';
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
        $site_transient_like,
        $wpdb->esc_like('_site_transient_timeout_wanyesea_ui_') . '%'
    )
);

if ($purge) {
    delete_metadata('user', 0, WANYESEA_UI_USERMETA_OFF, '', true);
}

unset($options, $purge, $transient_like, $site_transient_like);
