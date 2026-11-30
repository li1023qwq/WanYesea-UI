<?php
/**
 * P2-11 跨插件契约自检：UI 插件作为「被依赖方」。
 *
 * API / IM / wallpaper 三个插件的后台外壳都建立在 UI 插件之上（卡片布局、
 * 标签、body class、保存后跳转…）。本脚本不引导 WordPress，纯静态交叉核对：
 *
 *   1. 若相邻插件存在，它们调用的每个 `wanyesea_ui_*` 函数必须在 UI 插件中定义；
 *   2. UI 插件本身是「被依赖方」，不得反向调用 API / IM / 壁纸的函数。
 * 独立检出本仓库时，相邻插件不存在，跨插件部分跳过，本插件断言照常运行。
 *
 * 用法：php tests/contract-self-check.php
 *
 * @package Wanyesea_UI
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

$failed = 0;

function assert_true($cond, $label)
{
    global $failed;
    if ($cond) {
        echo "OK  {$label}\n";
        return;
    }

    $failed++;
    echo "FAIL {$label}\n";
}

function read_php_tree($dir)
{
    $out = array();
    if (!is_dir($dir)) {
        return $out;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $out[$file->getPathname()] = (string) file_get_contents($file->getPathname());
        }
    }
    return $out;
}

function collect_defs($sources)
{
    $defs = array();
    foreach ($sources as $src) {
        if (preg_match_all('/function\s+([a-z0-9_]+)\s*\(/i', $src, $m)) {
            foreach ($m[1] as $name) {
                $defs[strtolower($name)] = true;
            }
        }
    }
    return $defs;
}

$self_dir = __DIR__;
$ui       = dirname($self_dir);
$plugins  = dirname($ui);

$ui_srcs = read_php_tree($ui . '/includes');
$ui_srcs[$ui . '/wanyesea-ui.php'] = (string) file_get_contents($ui . '/wanyesea-ui.php');
$ui_defs = collect_defs($ui_srcs);

assert_true(isset($ui_defs['wanyesea_ui_admin_enqueue']), 'UI 暴露了后台资源入口 wanyesea_ui_admin_enqueue');
assert_true(isset($ui_defs['wanyesea_ui_backup_create']), 'UI 提供配置备份入口');
assert_true(isset($ui_defs['wanyesea_ui_export_options']), 'UI 提供配置导出入口');
assert_true(isset($ui_defs['wanyesea_ui_changelog_html']), 'UI 提供安全的更新日志渲染入口');
assert_true(isset($ui_defs['wanyesea_ui_settings_pages']), 'UI 提供拆分设置子菜单定义');

// 消费方插件。
$consumers = array(
    'WanYesea-API'       => $plugins . '/WanYesea-API',
    'WanYesea-IM'        => $plugins . '/WanYesea-IM',
    'WanYesea-wallpaper' => $plugins . '/WanYesea-wallpaper',
);

$any_calls = false;
foreach ($consumers as $name => $dir) {
    if (!is_dir($dir)) {
        echo "SKIP {$name} 未安装，跳过跨插件检查\n";
        continue;
    }

    $srcs = read_php_tree($dir);
    $calls = array();
    foreach ($srcs as $src) {
        // 只认「函数调用」形态（后面紧跟括号的 4 参版本少，这里统一认裸名，
        // 但排除 __construct 之类的干扰由前缀 wanyesea_ui_ 保证）。
        if (preg_match_all('/\b(wanyesea_ui_[a-z0-9_]+)\s*\(/i', $src, $m)) {
            foreach ($m[1] as $fn) {
                $calls[strtolower($fn)] = true;
            }
        }
    }

    assert_true(count($calls) > 0, "{$name} 确实依赖 UI 插件函数");
    $any_calls = $any_calls || count($calls) > 0;

    foreach (array_keys($calls) as $fn) {
        assert_true(isset($ui_defs[$fn]), "{$name} 调用的 {$fn} —— UI 插件里有对应定义");
    }
}

if (!$any_calls) {
    echo "SKIP 无相邻消费方插件，跳过跨插件契约检查\n";
}

// 反向依赖：UI 插件不得调用其它三端插件的前缀函数。
$forbidden = array('wanyesea_api_', 'wanyesea_im_', 'wanyesea_wallpaper_');
$leaked    = array();
foreach ($ui_srcs as $src) {
    foreach ($forbidden as $prefix) {
        if (preg_match_all('/\b(' . preg_quote($prefix, '/') . '[a-z0-9_]+)\s*\(/i', $src, $m)) {
            foreach ($m[1] as $fn) {
                $leaked[strtolower($fn)] = true;
            }
        }
    }
}
assert_true(
    count($leaked) === 0,
    'UI 插件不反向依赖 API / IM / 壁纸（单向被依赖）' . ($leaked ? '：' . implode(', ', array_keys($leaked)) : '')
);

/*
 * 共享后台脚本必须自己兜住「原生校验静默拦下提交」。
 *
 * 各插件模板里的 `<input type="number" min max step>` 一旦不满足约束，浏览器会
 * 拒绝提交并去 focus 那个字段；字段若在别的标签页（display:none），用户看到的
 * 就是「点了保存没反应」。这类故障 PHP 侧测不出来，只有这一层能兜。
 *
 * 断言直接钉 JS 源码里的实现，避免哪天重构时把它悄悄删掉。
 */
$card_js_path = $ui . '/assets/js/admin-card.js';
$card_js      = is_file($card_js_path) ? (string) file_get_contents($card_js_path) : '';

assert_true(
    false !== strpos($card_js, "addEventListener('invalid'"),
    '共享后台脚本捕获 invalid 事件'
);
assert_true(
    false !== strpos($card_js, 'true);') && false !== strpos($card_js, 'data-wy-adm-panel'),
    'invalid 捕获在捕获阶段并定位到面板'
);
assert_true(
    false !== strpos($card_js, 'bindInvalidFocus(this)'),
    '每个 .wy-adm 都绑上了 invalid 捕获'
);

$maintenance_path = $ui . '/includes/maintenance.php';
$maintenance      = is_file($maintenance_path) ? (string) file_get_contents($maintenance_path) : '';
assert_true(
    false !== strpos($maintenance, "check_admin_referer('wanyesea_ui_backup')"),
    '备份写操作要求有效 nonce'
);
assert_true(
    false !== strpos($maintenance, "'format'      => 'wanyesea-ui-settings'")
        && false !== strpos($maintenance, "['format'] !== 'wanyesea-ui-settings'"),
    '导入导出使用 UI 专属格式标识'
);
assert_true(
    false !== strpos($maintenance, 'update_option(wanyesea_ui_backup_option_key(), $backups, false)'),
    '备份 option 禁用自动加载'
);

assert_true(
    false !== strpos($maintenance, 'wanyesea_ui_is_maintenance_page()')
        && false !== strpos($maintenance, "menu_page_url(WANYESEA_UI_MAINTENANCE_SLUG, false)"),
    '备份操作仅在维护子菜单处理并回跳到该页面'
);

$settings_path = $ui . '/includes/settings.php';
$settings      = is_file($settings_path) ? (string) file_get_contents($settings_path) : '';
assert_true(
    false !== strpos($settings, 'WANYESEA_UI_GROUPS_SLUG')
        && false !== strpos($settings, 'WANYESEA_UI_CLASSIFICATION_SLUG')
        && false !== strpos($settings, 'WANYESEA_UI_MAINTENANCE_SLUG')
        && false !== strpos($settings, 'WANYESEA_UI_UPDATE_SLUG'),
    '设置注册分组、归类、维护和更新子菜单'
);
assert_true(
    false !== strpos($settings, "'general'")
        && false !== strpos($settings, "'groups'")
        && false !== strpos($settings, "'classification'"),
    '拆分设置保存按页面字段处理'
);
assert_true(
    false !== strpos($settings, "\$out['_version']  = WANYESEA_UI_VERSION")
        && false !== strpos($settings, 'array_key_exists(\'order\', $input) || array_key_exists(\'overrides\', $input)'),
    '完整配置写入保留版本标记并优先于页面局部标记'
);

$updater_path = $ui . '/includes/github-updater.php';
$updater      = is_file($updater_path) ? (string) file_get_contents($updater_path) : '';
assert_true(
    false !== strpos($updater, "const REPO           = 'li1023qwq/WanYesea-UI'")
        && false !== strpos($updater, "const PACKAGE_NAME   = 'WanYesea-UI.zip'"),
    '更新器固定仓库与工作流安装包名称'
);
assert_true(
    false !== strpos($updater, "check_admin_referer('wanyesea_ui_check_github_update')")
        && false !== strpos($updater, "current_user_can('update_plugins')"),
    '手动更新检查要求更新权限和 nonce'
);
assert_true(
    false !== strpos($updater, "/releases/latest")
        && false === strpos($updater, 'zipball_url')
        && false === strpos($updater, 'source.zip'),
    '更新器仅采用正式 Release 指定资产，不回退源码压缩包'
);
assert_true(
    false !== strpos($updater, "\$host === 'github.com'")
        && false !== strpos($updater, "'/releases/download/'"),
    '更新包下载地址限定为固定 GitHub Release 路径'
);
assert_true(
    false !== strpos($updater, 'private static function rate_limit_ttl')
        && false !== strpos($updater, 'private static function set_failure($reason, $ttl = null)'),
    '更新器会在 GitHub 限流期间缓存失败状态'
);

echo $failed === 0 ? "\nALL PASSED\n" : "\n{$failed} FAILED\n";
exit($failed === 0 ? 0 : 1);
