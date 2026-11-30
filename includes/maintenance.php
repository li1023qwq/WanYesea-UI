<?php
/**
 * 更新日志与配置备份 / 导入导出。
 *
 * 所有写操作只影响本插件自己的 option；导入和恢复前都会留下当前配置副本。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 更新日志文件相对路径。
 */
function wanyesea_ui_changelog_file()
{
    return WANYESEA_UI_PATH . 'CHANGELOG.md';
}

/**
 * 读取更新日志原文。
 *
 * @return string
 */
function wanyesea_ui_changelog_raw()
{
    $file = wanyesea_ui_changelog_file();
    if (!is_readable($file)) {
        return '';
    }

    $content = file_get_contents($file);

    return $content === false ? '' : (string) $content;
}

/**
 * 将受控的更新日志 Markdown 转为后台展示用 HTML。
 *
 * 日志与插件一同发布而非用户输入，仍然先转义文本，再只输出有限的安全标签。
 *
 * @param string $markdown Markdown 文本。
 * @return string
 */
function wanyesea_ui_changelog_html($markdown)
{
    $markdown = trim((string) $markdown);
    if ($markdown === '') {
        return '';
    }

    $out     = array();
    $in_list = false;
    $lines   = preg_split('/\r\n|\r|\n/', $markdown);

    foreach ((array) $lines as $line) {
        $line = trim($line);
        if ($line === '') {
            if ($in_list) {
                $out[]   = '</ul>';
                $in_list = false;
            }
            continue;
        }

        if (preg_match('/^##\s+(.+)$/', $line, $matches)) {
            if ($in_list) {
                $out[]   = '</ul>';
                $in_list = false;
            }
            $out[] = '<h3>' . esc_html($matches[1]) . '</h3>';
            continue;
        }

        if (preg_match('/^#\s+(.+)$/', $line, $matches)) {
            if ($in_list) {
                $out[]   = '</ul>';
                $in_list = false;
            }
            $out[] = '<h2>' . esc_html($matches[1]) . '</h2>';
            continue;
        }

        if (preg_match('/^(?:[-*]|\d+\.)\s+(.+)$/', $line, $matches)) {
            if (!$in_list) {
                $out[]   = '<ul>';
                $in_list = true;
            }
            $out[] = '<li>' . wanyesea_ui_changelog_inline_html($matches[1]) . '</li>';
            continue;
        }

        if ($in_list) {
            $out[]   = '</ul>';
            $in_list = false;
        }
        $out[] = '<p>' . wanyesea_ui_changelog_inline_html($line) . '</p>';
    }

    if ($in_list) {
        $out[] = '</ul>';
    }

    return implode("\n", $out);
}

/**
 * 转义一行日志并处理有限的行内 Markdown。
 *
 * @param string $text 文本。
 * @return string
 */
function wanyesea_ui_changelog_inline_html($text)
{
    $text = esc_html((string) $text);
    $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text);

    return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
}

/**
 * 备份 option 键。
 *
 * @return string
 */
function wanyesea_ui_backup_option_key()
{
    return WANYESEA_UI_OPTION . '_backups';
}

/**
 * 返回合规的备份列表，按时间从新到旧排列。
 *
 * @return array
 */
function wanyesea_ui_backups()
{
    $backups = get_option(wanyesea_ui_backup_option_key(), array());
    $backups = is_array($backups) ? $backups : array();

    foreach ($backups as $key => $backup) {
        if (!is_array($backup) || empty($backup['id']) || !is_string($backup['id'])
            || !isset($backup['options']) || !is_array($backup['options'])) {
            unset($backups[$key]);
        }
    }

    uasort($backups, 'wanyesea_ui_backup_sort_desc');

    return $backups;
}

/**
 * @param array $a 左侧条目。
 * @param array $b 右侧条目。
 * @return int
 */
function wanyesea_ui_backup_sort_desc($a, $b)
{
    return strcmp(isset($b['created_at']) ? (string) $b['created_at'] : '', isset($a['created_at']) ? (string) $a['created_at'] : '');
}

/**
 * 创建备份，并保留最新二十份。
 *
 * @param string $reason 展示用原因。
 * @param array|null $options 指定配置；空值读取当前配置。
 * @return array 新建备份。
 */
function wanyesea_ui_backup_create($reason, $options = null)
{
    $backups = wanyesea_ui_backups();
    $options = is_array($options) ? $options : wanyesea_ui_option();
    $options = wanyesea_ui_sanitize_import_options($options);
    if ($options === false) {
        $options = wanyesea_ui_sanitize_options(wanyesea_ui_defaults());
    }
    $time    = current_time('mysql');
    $id      = wp_generate_uuid4();

    $backups[$id] = array(
        'id'         => $id,
        'created_at' => $time,
        'reason'     => sanitize_text_field($reason),
        'version'    => WANYESEA_UI_VERSION,
        'options'    => $options,
    );

    uasort($backups, 'wanyesea_ui_backup_sort_desc');
    $backups = array_slice($backups, 0, 20, true);

    update_option(wanyesea_ui_backup_option_key(), $backups, false);

    return isset($backups[$id]) ? $backups[$id] : array();
}

/**
 * 清洗导入配置，只接受本插件定义的设置键。
 *
 * @param mixed $input 导入的原始配置。
 * @return array
 */
function wanyesea_ui_sanitize_import_options($input)
{
    $input = is_array($input) ? $input : array();
    if ($input === array()) {
        return false;
    }

    $allowed = array(
        'enabled',
        'theme',
        'width',
        'search',
        'subnav',
        'notices',
        'show_system',
        'order',
        'overrides',
    );
    $input = array_intersect_key($input, array_flip($allowed));

    if ($input === array()) {
        return false;
    }

    $input = array_merge(wanyesea_ui_defaults(), $input);

    return wanyesea_ui_sanitize_options($input);
}

/**
 * 统一校验备份管理请求。
 *
 * @return void
 */
function wanyesea_ui_backup_guard()
{
    if (!current_user_can(WANYESEA_UI_CAP)) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'), 403);
    }

    check_admin_referer('wanyesea_ui_backup');
}

function wanyesea_ui_is_maintenance_page()
{
    return wanyesea_ui_is_settings_page()
        && wanyesea_ui_settings_current_page() === WANYESEA_UI_MAINTENANCE_SLUG;
}

/**
 * 处理创建、恢复、删除和导入请求。
 *
 * @return void
 */
function wanyesea_ui_handle_backup_actions()
{
    if (!wanyesea_ui_is_maintenance_page() || empty($_POST['wanyesea_ui_backup_action'])) {
        return;
    }

    wanyesea_ui_backup_guard();

    $action   = sanitize_key(wp_unslash($_POST['wanyesea_ui_backup_action']));
    $redirect = menu_page_url(WANYESEA_UI_MAINTENANCE_SLUG, false);

    if ($action === 'create') {
        wanyesea_ui_backup_create('手动备份');
        $redirect = add_query_arg('wy_backup_notice', 'created', $redirect);
    } elseif ($action === 'restore' || $action === 'delete') {
        $id      = isset($_POST['backup_id']) ? sanitize_text_field(wp_unslash($_POST['backup_id'])) : '';
        $backups = wanyesea_ui_backups();

        if ($id === '' || !isset($backups[$id])) {
            $redirect = add_query_arg('wy_backup_notice', 'missing', $redirect);
        } elseif ($action === 'restore') {
            $restore_options = wanyesea_ui_sanitize_import_options($backups[$id]['options']);
            if ($restore_options === false) {
                $redirect = add_query_arg('wy_backup_notice', 'invalid-backup', $redirect);
            } else {
                wanyesea_ui_backup_create('恢复前自动备份');
                wanyesea_ui_update_options($restore_options);
                $redirect = add_query_arg('wy_backup_notice', 'restored', $redirect);
            }
        } else {
            unset($backups[$id]);
            update_option(wanyesea_ui_backup_option_key(), $backups, false);
            $redirect = add_query_arg('wy_backup_notice', 'deleted', $redirect);
        }
    } elseif ($action === 'import') {
        $raw = isset($_POST['import_data']) ? trim(wp_unslash($_POST['import_data'])) : '';

        if ($raw === '' || strlen($raw) > 262144) {
            $redirect = add_query_arg('wy_backup_notice', 'invalid-import', $redirect);
        } else {
            $data = json_decode($raw, true);
            if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE
                || empty($data['format']) || $data['format'] !== 'wanyesea-ui-settings'
                || !isset($data['options']) || !is_array($data['options'])) {
                $redirect = add_query_arg('wy_backup_notice', 'invalid-import', $redirect);
            } else {
                $import_options = wanyesea_ui_sanitize_import_options($data['options']);
                if ($import_options === false) {
                    $redirect = add_query_arg('wy_backup_notice', 'invalid-import', $redirect);
                } else {
                    wanyesea_ui_backup_create('导入前自动备份');
                    wanyesea_ui_update_options($import_options);
                    $redirect = add_query_arg('wy_backup_notice', 'imported', $redirect);
                }
            }
        }
    } else {
        $redirect = add_query_arg('wy_backup_notice', 'invalid-action', $redirect);
    }

    wp_safe_redirect($redirect);
    exit;
}
add_action('admin_init', 'wanyesea_ui_handle_backup_actions', 20);

/**
 * 导出当前配置为 JSON 下载。
 *
 * @return void
 */
function wanyesea_ui_export_options()
{
    if (!wanyesea_ui_is_maintenance_page() || !isset($_GET['wy_export'])) {
        return;
    }

    if (!current_user_can(WANYESEA_UI_CAP)) {
        wp_die(esc_html__('权限不足。', 'wanyesea-ui'), 403);
    }

    check_admin_referer('wanyesea_ui_export');

    $payload = array(
        'format'      => 'wanyesea-ui-settings',
        'version'     => WANYESEA_UI_VERSION,
        'exported_at' => current_time('mysql'),
        'options'     => wanyesea_ui_sanitize_import_options(wanyesea_ui_option()),
    );
    $json = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        wp_die(esc_html__('无法生成配置导出文件。', 'wanyesea-ui'));
    }

    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="wanyesea-ui-settings-' . gmdate('Ymd-His') . '.json"');
    echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded above.
    exit;
}
add_action('admin_init', 'wanyesea_ui_export_options', 21);
