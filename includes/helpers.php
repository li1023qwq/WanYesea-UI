<?php
/**
 * 通用工具：配置读写、slug 归一化、菜单地址、图标解析、配色。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/* -------------------------------------------------------------------------
 * 配置
 * ---------------------------------------------------------------------- */

/**
 * 默认配置。
 *
 * 注意：`brand_sub`（品牌区副标题）与 `labels`（分组名称）是**固定文案**，
 * 后台不提供修改入口，读取时也会被 wanyesea_ui_normalize_options() 钉死。
 * 改文案请直接改这里的默认值 —— 这是唯一的一处真相来源。
 *
 * @return array
 */
function wanyesea_ui_defaults()
{
    return array(
        // 总开关：关闭后恢复 WordPress 原生左侧菜单
        'enabled'     => 1,
        // 卸载时是否顺手清掉各用户的「临时关闭侧边栏」偏好，默认关
        'purge_on_uninstall' => 0,
        // 配色：auto 跟随后台配色方案 / light / dark
        'theme'       => 'light',
        // 侧边栏宽度（px）
        'width'       => 240,
        // 是否显示搜索框
        'search'      => 1,
        // 是否在顶栏中间展示当前板块的二级菜单
        'subnav'      => 1,
        // 是否把各页面顶部的通知条收进顶栏「消息」按钮
        'notices'     => 1,
        // 是否显示「系统」分组
        'show_system' => 1,
        // 一级分组顺序
        'order'       => array('plugins', 'theme', 'others', 'system'),
        // 一级分组名称（固定，不可修改）
        'labels'      => array(
            'plugins' => 'WanYesea 插件',
            'theme'   => '子比主题',
            'others'  => '其他插件',
            'system'  => '系统',
        ),
        // 手工归类：菜单 slug => 分组 key
        'overrides'   => array(),
        // 品牌区副标题（固定，不可修改）
        'brand_sub'   => '晚夜深秋 · 统一后台',
    );
}

/**
 * 归一化配置：补齐默认值，并把固定文案钉死。
 *
 * 品牌副标题与分组名称属于产品固定文案 —— 后台既没有修改入口，
 * 也不允许通过改库 / 历史遗留值绕过。所有读路径都走这里，
 * 因此界面上永远看到的是默认值里那一份。
 *
 * @param mixed $options 原始配置（可能不完整）。
 * @return array
 */
function wanyesea_ui_normalize_options($options)
{
    $defaults = wanyesea_ui_defaults();
    $options  = array_merge($defaults, is_array($options) ? $options : array());

    $options['brand_sub'] = $defaults['brand_sub'];
    $options['labels']    = $defaults['labels'];

    return $options;
}

/**
 * 读配置（请求内缓存，避免反复查库）。
 *
 * @param string $key     配置键；空字符串返回全部。
 * @param mixed  $default 默认值。
 * @return mixed
 */
function wanyesea_ui_option($key = '', $default = null)
{
    if (!isset($GLOBALS['wanyesea_ui_options']) || !is_array($GLOBALS['wanyesea_ui_options'])) {
        $GLOBALS['wanyesea_ui_options'] = wanyesea_ui_normalize_options(get_option(WANYESEA_UI_OPTION));
    }

    $options = $GLOBALS['wanyesea_ui_options'];

    if ($key === '') {
        return $options;
    }

    return array_key_exists($key, $options) ? $options[$key] : $default;
}

/**
 * 写配置（同步刷新请求内缓存，避免保存后同一次请求读到旧值）。
 *
 * @param array $options 完整配置数组。
 * @return bool
 */
function wanyesea_ui_update_options($options)
{
    $options              = wanyesea_ui_normalize_options($options);
    $options['_version']  = WANYESEA_UI_VERSION;

    $GLOBALS['wanyesea_ui_options'] = $options;

    return update_option(WANYESEA_UI_OPTION, $options);
}

/**
 * 读取配置的辅助函数（缺省取默认值）。
 *
 * @param string $key
 * @param mixed  $default
 * @return mixed
 */
function wanyesea_ui_opt($key, $default = null)
{
    $all = wanyesea_ui_option();
    if (array_key_exists($key, $all)) {
        $value = $all[$key];
        // 空字符串视为未配置
        if ($value === '' || $value === null) {
            return $default;
        }
        return $value;
    }
    return $default;
}

/**
 * 布尔配置。
 *
 * @param string $key
 * @return bool
 */
function wanyesea_ui_opt_bool($key)
{
    return (int) wanyesea_ui_opt($key, 0) === 1;
}

/**
 * 取静态资源版本号。
 *
 * 代码更新后必须立刻失效旧缓存；插件版本号不参与这个职责，避免每次
 * 改 CSS / JS 都被迫升版本。文件不存在时回落到插件版本，保证发布包
 * 缺文件或主题覆盖异常时仍能正常 enqueue。
 *
 * @param string $relative 相对插件目录的资源路径。
 * @return string
 */
function wanyesea_ui_asset_ver($relative)
{
    static $cache = array();

    $relative = ltrim(str_replace('\\', '/', (string) $relative), '/');
    if ($relative === '') {
        return WANYESEA_UI_VERSION;
    }

    if (isset($cache[$relative])) {
        return $cache[$relative];
    }

    $path = WANYESEA_UI_PATH . $relative;
    $mtime = is_file($path) ? filemtime($path) : false;

    $cache[$relative] = ($mtime !== false) ? (string) $mtime : WANYESEA_UI_VERSION;

    return $cache[$relative];
}

/* -------------------------------------------------------------------------
 * slug 处理
 * ---------------------------------------------------------------------- */

/**
 * 归一化菜单 slug，用于匹配与归类。
 *
 * 规则：
 * - `edit.php?post_type=plate` → `plate`
 * - `admin.php?page=wanyesea_api` → `wanyesea-api`
 * - `options-general.php` → `options-general`
 * - `wanyesea_wallpaper` → `wanyesea-wallpaper`
 * - `wanyesea_api&tab=rank` → `wanyesea-api`（查询串直接拼在页面名后面）
 *
 * @param string $slug 原始 slug。
 * @return string
 */
function wanyesea_ui_norm_slug($slug)
{
    $slug = (string) $slug;
    if ($slug === '') {
        return '';
    }

    // 去掉 CSF 分区锚点：zibll_options#tab=basic → zibll_options
    if (strpos($slug, '#') !== false) {
        $slug = (string) strtok($slug, '#');
    }

    if (strpos($slug, '?') !== false) {
        $query = array();
        parse_str((string) substr($slug, strpos($slug, '?') + 1), $query);
        if (!empty($query['post_type'])) {
            $slug = $query['post_type'];
        } elseif (!empty($query['page'])) {
            $slug = $query['page'];
        } else {
            $slug = (string) strtok($slug, '?');
        }
    }

    // 查询串直接拼在页面名后面（`wanyesea_api&tab=rank`）时，同样只留页面名。
    // 少了这一步，`&tab=rank` 会被后面的过滤压成 `tabrank`，归一化结果就废了。
    if (strpos($slug, '&') !== false) {
        $slug = (string) substr($slug, 0, strpos($slug, '&'));
    }

    $slug = (string) preg_replace('/\.php$/', '', $slug);
    $slug = strtolower(str_replace('_', '-', $slug));

    return (string) preg_replace('/[^a-z0-9\-]/', '', $slug);
}
/**
 * 从菜单 slug 中取出 post_type。
 *
 * @param string $slug
 * @return string
 */
function wanyesea_ui_post_type_of($slug)
{
    if (strpos($slug, 'post_type=') === false) {
        return '';
    }
    $query = array();
    parse_str((string) substr($slug, strpos($slug, '?') + 1), $query);
    return isset($query['post_type']) ? (string) $query['post_type'] : '';
}

/**
 * 菜单 slug → 后台 URL（与 WordPress 自身规则一致）。
 *
 * 特殊处理 CSF 的分区伪链接：`zibll_options#tab=basic`
 * → `admin.php?page=zibll_options#tab=basic`
 *
 * @param string $slug
 * @return string
 */
function wanyesea_ui_menu_url($slug)
{
    $slug = (string) $slug;

    if ($slug === '') {
        return admin_url();
    }

    // 拆出锚点（CSF 用它把主题设置的分区挂成子菜单）
    $hash = '';
    if (strpos($slug, '#') !== false) {
        $parts = explode('#', $slug, 2);
        $slug  = $parts[0];
        $hash  = '#' . $parts[1];
    }

    // 不含 .php 的 slug 走 admin.php?page=
    if (strpos($slug, '.php') === false) {
        return admin_url('admin.php?page=' . $slug) . $hash;
    }

    // 系统仪表盘：加 wy_sys=1，避开「默认进 WanYesea 仪表盘」的重定向
    if ($slug === 'index.php' || strpos($slug, 'index.php?') === 0) {
        $url = admin_url($slug);
        $url = add_query_arg('wy_sys', '1', $url);

        return $url . $hash;
    }

    return admin_url($slug) . $hash;
}

/**
 * 判断某个菜单项是否为当前页面。
 *
 * @param string $slug
 * @return bool
 */
function wanyesea_ui_is_current($slug)
{
    global $parent_file, $submenu_file, $pagenow, $plugin_page, $typenow;

    $slug = (string) $slug;
    if ($slug === '') {
        return false;
    }

    // 文章类型列表页：edit.php?post_type=xxx
    $post_type = wanyesea_ui_post_type_of($slug);
    if ($post_type !== '') {
        return isset($typenow) && $typenow === $post_type;
    }

    if (isset($plugin_page) && $plugin_page && $plugin_page === $slug) {
        return true;
    }
    if (isset($parent_file) && $parent_file && $parent_file === $slug) {
        return true;
    }
    if (isset($submenu_file) && $submenu_file && $submenu_file === $slug) {
        return true;
    }
    if (isset($pagenow) && $pagenow && $pagenow === $slug) {
        return true;
    }

    return false;
}

/**
 * 判断某个子菜单项是否为当前页面。
 *
 * @param string $slug
 * @return bool
 */
function wanyesea_ui_is_current_sub($slug)
{
    global $submenu_file, $pagenow, $plugin_page;

    $slug = (string) $slug;
    if ($slug === '') {
        return false;
    }

    if (isset($submenu_file) && $submenu_file && $submenu_file === $slug) {
        return true;
    }
    if (isset($plugin_page) && $plugin_page && $plugin_page === $slug) {
        return true;
    }
    if (isset($pagenow) && $pagenow && $pagenow === $slug) {
        return true;
    }

    return false;
}

/* -------------------------------------------------------------------------
 * 图标
 * ---------------------------------------------------------------------- */

/**
 * 主题自带图标的地址（当前主题 `img/icon.png`）。
 *
 * 子比主题在 `img/` 下自带一套品牌图，`icon.png` 就是它的方形图标 —— 直接取用，
 * 比任何 dashicons 都更像「它自己」，也不用另外传一张图到媒体库。
 *
 * 先子主题后父主题：子主题覆盖了同名文件就用子主题的。
 * **文件不存在就返回空串**，调用方各自兜底 —— 绝不输出一个 404 的图片地址，
 * 所以在非子比主题的站点上这个功能会安静地不生效。
 *
 * @return string 图片 URL；取不到返回 ''。
 */
function wanyesea_ui_theme_icon()
{
    static $url = null;

    if ($url !== null) {
        return $url;
    }

    $url   = '';
    $pairs = array(
        array(get_stylesheet_directory(), get_stylesheet_directory_uri()),
        array(get_template_directory(), get_template_directory_uri()),
    );

    foreach ($pairs as $pair) {
        $dir = isset($pair[0]) ? (string) $pair[0] : '';
        $uri = isset($pair[1]) ? (string) $pair[1] : '';

        if ($dir === '' || $uri === '') {
            continue;
        }
        if (file_exists($dir . '/img/icon.png')) {
            $url = rtrim($uri, '/') . '/img/icon.png';
            break;
        }
    }

    /**
     * 过滤主题图标地址。换主题、或主题把图标放在别处时改这里，不必动插件。
     *
     * @param string $url 图片 URL，可能为空串。
     */
    $url = (string) apply_filters('wanyesea_ui_theme_icon', $url);

    return $url;
}

/**
 * 菜单图标是不是「作者没给」的占位符。
 *
 * WordPress 的 `add_menu_page()` 收到空 `$icon_url` 时会自己塞一个
 * `dashicons-admin-generic` —— 它表示「没指定图标」，不是真的图标。
 * 子比主题的「主题设置」走 CSF，正是这种情况（CSF 默认 `menu_icon = null`），
 * 于是侧边栏只能画一个通用齿轮。识别出来才有机会换成更贴切的主题图标。
 *
 * @param mixed $icon 菜单第 7 项。
 * @return bool
 */
function wanyesea_ui_icon_is_placeholder($icon)
{
    $icon = is_string($icon) ? trim($icon) : '';

    if ($icon === '') {
        return true;
    }

    return strpos($icon, 'dashicons-admin-generic') !== false;
}

/**
 * 主题自带后台页的图标覆盖（归一化 slug => 图片 URL）。
 *
 * 只列「代表主题本身」的入口 —— 论坛 / 商城 / 消息这些子菜单各自有图标，
 * 保持原样更能区分功能，不要一把全刷成主题 logo。
 *
 * @return array
 */
function wanyesea_ui_theme_menu_icons()
{
    $icon = wanyesea_ui_theme_icon();
    if ($icon === '') {
        return array();
    }

    /**
     * 过滤主题菜单的图标覆盖。
     *
     * @param array $icons 归一化 slug => 图片 URL。
     */
    return (array) apply_filters('wanyesea_ui_theme_menu_icons', array(
        'zibll-options' => $icon, // 主题设置（CSF 的 zibll_options）
    ));
}

/**
 * 一级分组小标题的图标（已停用）。
 *
 * 1.5.0 起分组标题只保留文字；卡片图标仍走菜单 / 注册表。
 * 函数保留为空实现，避免旧 filter / 主题覆盖报错。
 *
 * @param string $key 分组 key（plugins / theme / others / system）。
 * @return string 恒为 ''。
 */
function wanyesea_ui_group_icon($key)
{
    unset($key);

    /**
     * 过滤分组图标（1.5.0 起侧边栏不再渲染，保留钩子以免旧代码报错）。
     *
     * @param array $icons 分组 key => 图片 URL。
     */
    apply_filters('wanyesea_ui_group_icons', array());

    return '';
}

/**
 * 清洗可选的强调色 hex（#rgb / #rrggbb）。
 *
 * @param string $hex
 * @return string 合法 hex（小写、带 #）；非法返回 ''。
 */
function wanyesea_ui_sanitize_hex($hex)
{
    $hex = trim((string) $hex);
    if (!preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex)) {
        return '';
    }

    $hex = strtolower($hex);
    if (strlen($hex) === 4) {
        $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
    }

    return $hex;
}

/**
 * 解析菜单图标，返回渲染用的描述数组。
 *
 * @param string $icon 菜单第 7 项（dashicons 类名 / URL / data URI）。
 * @param string $slug 菜单 slug，用于兜底。
 * @return array ['type' => 'dashicon'|'image'|'letter', 'value' => string]
 */
function wanyesea_ui_resolve_icon($icon, $slug = '')
{
    $icon = is_string($icon) ? trim($icon) : '';

    // base64 SVG（子比主题部分菜单用它）
    if (strpos($icon, 'data:image') === 0) {
        return array('type' => 'image', 'value' => $icon);
    }

    // 远程 / 本地图片
    if (preg_match('#^https?://#i', $icon) || strpos($icon, '/') === 0) {
        return array('type' => 'image', 'value' => $icon);
    }

    // dashicons 类名
    if (strpos($icon, 'dashicons-') !== false) {
        // 可能带多个类，只取 dashicons- 开头那个
        $parts = preg_split('/\s+/', $icon);
        foreach ((array) $parts as $part) {
            if (strpos($part, 'dashicons-') === 0) {
                return array('type' => 'dashicon', 'value' => $part);
            }
        }
    }

    // 兜底：用名称首字做字母图标
    return array(
        'type'  => 'letter',
        'value' => wanyesea_ui_first_letter($slug),
    );
}

/**
 * 取首个字符（中文取首字，英文取首字母大写）。
 *
 * 三级兜底，任何一级都能正确处理多字节：
 * 1. `mb_substr()` —— 最准，但 PHP 未启用 mbstring 时不存在；
 * 2. PCRE 的 `u` 修饰符 —— 不依赖 mbstring，同样按字符而不是字节切；
 * 3. `substr()` —— 最后兜底，对中文会截出半个字节，所以只在 1、2 都不可用时才走。
 *
 * @param string $text
 * @return string
 */
function wanyesea_ui_first_letter($text)
{
    $text = trim((string) $text);
    if ($text === '') {
        return '·';
    }

    if (function_exists('mb_substr')) {
        $first = mb_substr($text, 0, 1, 'UTF-8');
    } elseif (preg_match('/^./us', $text, $matches)) {
        $first = $matches[0];
    } else {
        $first = substr($text, 0, 1);
    }

    if ($first === '' || $first === false) {
        return '·';
    }

    return strtoupper($first);
}

/**
 * 二级卡片上的副标题：尽量说清「这个页面自己是谁」，而不是甩一整串 slug。
 *
 * 规则（自上而下，先命中先返回）：
 * - 父页面本身（子项 slug == 父菜单 slug）→ 空。标题已经说明了，不重复占一行
 * - 父 slug 之后只剩一个 `key=value` 参数
 *   （`wanyesea_api&tab=basic`、`edit.php?post_type=plate`）
 *   → 只显示参数值；值被 urlencode 过时先解码
 * - 该参数值跟子菜单标题其实是同一个词（`tab=基础设置` ↔ 标题「基础设置」）
 *   → 空。副标题没有任何新信息，纯粹是噪音
 * - 其余 → 归一化 slug（`edit.php?post_type=plate` → `plate`）
 *
 * @param string $sub_slug    子项 slug。
 * @param string $parent_slug 父菜单 slug。
 * @param string $sub_title   子项标题，用来判断副标题是不是只是把标题又说了一遍。
 * @return string
 */
function wanyesea_ui_sub_desc($sub_slug, $parent_slug = '', $sub_title = '')
{
    $sub_slug    = (string) $sub_slug;
    $parent_slug = (string) $parent_slug;
    $sub_title   = trim(wp_strip_all_tags((string) $sub_title));

    if ($sub_slug === '' || $sub_slug === $parent_slug) {
        return '';
    }

    // 父 slug 之后剩下的部分就是这一页自己的标识；父 slug 不是前缀时退回归一化值
    if ($parent_slug !== '' && strpos($sub_slug, $parent_slug) === 0) {
        $rest = substr($sub_slug, strlen($parent_slug));
        $rest = ltrim($rest, '-_&#?/');
    } else {
        $rest = wanyesea_ui_norm_slug($sub_slug);
    }

    if ($rest === '') {
        return '';
    }

    // $submenu 里的 slug 常被 urlencode 过 —— 中文分区名会变成 %E5%9F%BA%E7%A1%80...
    // 不解码的话，卡片副标题就是一串乱码。
    $rest = urldecode($rest);

    // 单个 `key=value` 参数：显示值比显示 `key=value` 干净
    if (strpos($rest, '&') === false && preg_match('/^[a-z_]+=(.*)$/i', $rest, $m)) {
        $value = trim($m[1]);

        // 值为空、或跟标题是同一个词 → 没有新信息，不显示
        if ($value === '' || wanyesea_ui_same_text($value, $sub_title)) {
            return '';
        }

        return $value;
    }

    // 子页 slug 形如 `父级-upload`：剥完只剩短尾巴时，保留完整 slug，
    // 避免面板卡片上只剩 `-upload` / `-settings`，和同插件其它项对不上。
    if ($parent_slug !== ''
        && (strpos($sub_slug, $parent_slug . '-') === 0 || strpos($sub_slug, $parent_slug . '_') === 0)
    ) {
        return $sub_slug;
    }

    return $rest;
}

/**
 * 两段文案是否只是写法不同（忽略大小写、空格、`-` 与 `_`）。
 *
 * 用于判断「副标题」有没有说出标题之外的信息。
 *
 * @param string $a
 * @param string $b
 * @return bool
 */
function wanyesea_ui_same_text($a, $b)
{
    $flat = static function ($text) {
        $text = strtolower(trim((string) $text));

        return (string) preg_replace('/[\s\-_]+/', '', $text);
    };

    $a = $flat($a);
    $b = $flat($b);

    return $a !== '' && $a === $b;
}

/* -------------------------------------------------------------------------
 * 配色
 * ---------------------------------------------------------------------- */

/**
 * 卡片强调色板。
 *
 * @return array
 */
function wanyesea_ui_palette()
{
    return array(
        '#3b82f6', // 蓝
        '#8b5cf6', // 紫
        '#ec4899', // 品红
        '#f59e0b', // 琥珀
        '#10b981', // 翠绿
        '#06b6d4', // 青
        '#ef4444', // 红
        '#6366f1', // 靛
        '#14b8a6', // 蓝绿
        '#d946ef', // 洋红
    );
}

/**
 * 按 slug 稳定取色（同一插件每次都是同一个色）。
 *
 * 分层配色，制造视觉层次：
 * - WanYesea 插件：满饱和度，最跳，符合「以插件为核心」
 * - 子比主题 / 其他插件：向中性灰降饱和约 42%，存在感次之
 * - 系统：统一中性灰，退到背景
 *
 * @param string $slug  菜单 slug。
 * @param string $group 分组 key。
 * @return string hex
 */
function wanyesea_ui_accent($slug, $group = 'plugins')
{
    if ($group === 'system') {
        return '#8a8a82';
    }

    $palette = wanyesea_ui_palette();
    $hash    = crc32('wanyesea-ui:' . wanyesea_ui_norm_slug($slug));
    $base    = $palette[$hash % count($palette)];

    // 主题与第三方插件都不是主角，统一降饱和 —— 饱和度留给 WanYesea 系列
    if ($group === 'theme' || $group === 'others') {
        return wanyesea_ui_mix($base, '#7a7a75', 0.42);
    }

    return $base;
}

/**
 * 两色混合（用于生成浅色底与描边，避免依赖 color-mix()）。
 *
 * @param string $hex   前景色。
 * @param string $base  背景色。
 * @param float  $ratio 0~1，前景色占比。
 * @return string hex
 */
function wanyesea_ui_mix($hex, $base, $ratio)
{
    $ratio = max(0.0, min(1.0, (float) $ratio));
    $a     = wanyesea_ui_hex_rgb($hex);
    $b     = wanyesea_ui_hex_rgb($base);

    $out = array();
    foreach (array('r', 'g', 'b') as $i => $channel) {
        $out[$channel] = (int) round($a[$channel] * $ratio + $b[$channel] * (1 - $ratio));
    }

    return sprintf('#%02x%02x%02x', $out['r'], $out['g'], $out['b']);
}

/**
 * hex → rgb 数组。
 *
 * @param string $hex
 * @return array
 */
function wanyesea_ui_hex_rgb($hex)
{
    $hex = ltrim((string) $hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) {
        $hex = '888888';
    }

    return array(
        'r' => hexdec(substr($hex, 0, 2)),
        'g' => hexdec(substr($hex, 2, 2)),
        'b' => hexdec(substr($hex, 4, 2)),
    );
}

/**
 * 相对亮度（WCAG 2.1 定义）。
 *
 * 用来决定「压在某个底色上的文字该用深色还是浅色」——
 * 之前这份判断散落在各处硬编码（品牌方块深模式下写死 #1b1b1d、
 * 仪表盘方块写死 #fff），强调色一换就会有一处失配。
 *
 * @param string $hex
 * @return float 0（黑）~ 1（白）
 */
function wanyesea_ui_luminance($hex)
{
    $rgb = wanyesea_ui_hex_rgb($hex);

    $out = array();
    foreach (array('r', 'g', 'b') as $channel) {
        $c    = $rgb[$channel] / 255;
        $c    = ($c <= 0.03928) ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
        $out[] = $c;
    }

    return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
}

/**
 * 深色环境下的强调色：把给定强调色提亮一档。
 *
 * 收敛三处硬编码。此前 sidebar.php、settings.php、admin-shell.php 各写了一份
 * `'#6ea8fe'`（或其等价物），副作用是——**深色模式下「跟随配色方案」根本不跟随**：
 * 无论用户在个人资料里选了 fresh / coffee / sunrise 哪一种，`--wy-accent`
 * 一律被覆盖成同一支蓝。而 admin-shell.php 对注册表强调色用的又是另一套算法
 * （混白 42%），于是同一支品牌色在两块界面上深浅还不一样。
 *
 * 现在统一为「把当前强调色混白 42%」：既保留配色方案的差异，
 * 也与 admin-shell.php 既有的算法对齐。
 *
 * @param string $accent 浅色环境下的强调色。
 * @return string hex
 */
function wanyesea_ui_dark_accent($accent)
{
    $accent = wanyesea_ui_sanitize_hex($accent);

    if ($accent === '') {
        $accent = wanyesea_ui_palette();
        $accent = $accent[0];
    }

    /**
     * 过滤深色环境下的提亮幅度（混白比例）。
     *
     * @param float  $ratio  白色占比 0~1。
     * @param string $accent 浅色强调色。
     */
    $ratio = (float) apply_filters('wanyesea_ui_dark_accent_ratio', 0.42, $accent);
    $ratio = max(0.0, min(1.0, $ratio));

    return wanyesea_ui_mix($accent, '#ffffff', $ratio);
}

/**
 * 压在某个底色上的前景文字色（自动深 / 浅）。
 *
 * 阈值取 0.42：低于它用白字、高于它用深字。比 0.5 略偏，
 * 因为中文字重在视觉上比拉丁字母更实，稍微提前切到深字更稳。
 *
 * @param string $hex 底色。
 * @return string hex
 */
function wanyesea_ui_ink_on($hex)
{
    $lum = wanyesea_ui_luminance($hex);

    return $lum > 0.42 ? '#1b1b1d' : '#ffffff';
}

/**
 * 强调色的衍生 CSS 变量片段 —— 全插件唯一的取色出口。
 *
 * 之前侧边栏、二级面板、仪表盘、设置页各自手算一遍 `--wy-a-soft` 等五个值，
 * 已经出现过分叉：sidebar 与 panel 用 16% 混深底（注释里写得清楚，
 * 24% 会让深色下的三级文字掉到 2.45:1），而 settings.php 与 admin-shell.php
 * 仍停留在早期的 24%。统一到这里之后，改一处即全局生效。
 *
 * 刻意不用 CSS color-mix()：后台要兼容的浏览器版本参差不齐，
 * 衍生值一律由服务端算好写进行内样式。
 *
 * 产出的变量（$prefix 默认 `wy-a`）：
 * - --{p}          强调色本身
 * - --{p}-soft     浅色环境下的淡淡底（混白 13%）
 * - --{p}-line     浅色环境下的描边（混白 34%）
 * - --{p}-soft-d   深色环境下的选中底（混深底 16%，再高就压不住三级文字）
 * - --{p}-line-d   深色环境下的描边（混深底 58%）
 * - --{p}-ink      压在强调色实心块上的文字色（自动深 / 浅）
 *
 * @param string $accent 强调色 hex；非法值回落到品牌色。
 * @param string $prefix 变量名前缀（`wy-a` / `wy-adm-a`）。
 * @return string 可直接写进 style="" 的片段，各段已转义。
 */
function wanyesea_ui_accent_vars($accent, $prefix = 'wy-a')
{
    $accent = wanyesea_ui_sanitize_hex($accent);

    if ($accent === '') {
        $palette = wanyesea_ui_palette();
        $accent  = $palette[0];
    }

    $prefix = preg_replace('/[^a-z0-9\-]/', '', strtolower((string) $prefix));
    if ($prefix === '') {
        $prefix = 'wy-a';
    }

    /**
     * 过滤深色环境下的强调色混合比例。
     *
     * 0.16 是实测值：24% 时某些色相（橙系 #dd823b）会和深底混出中等亮度的
     * 棕橙，二级文字只剩 3.96:1；16% 回到 4.98:1。提高会让对比度掉出 AA。
     *
     * @param float  $ratio  前景色占比 0~1。
     * @param string $accent 强调色。
     */
    $dark = (float) apply_filters('wanyesea_ui_accent_dark_ratio', 0.16, $accent);
    $dark = max(0.0, min(1.0, $dark));

    $parts = array(
        ''        => $accent,
        '-soft'   => wanyesea_ui_mix($accent, '#ffffff', 0.13),
        '-line'   => wanyesea_ui_mix($accent, '#ffffff', 0.34),
        '-soft-d' => wanyesea_ui_mix($accent, '#26262a', $dark),
        '-line-d' => wanyesea_ui_mix($accent, '#26262a', 0.58),
        '-ink'    => wanyesea_ui_ink_on($accent),
    );

    $out = array();
    foreach ($parts as $suffix => $value) {
        $out[] = '--' . $prefix . $suffix . ':' . esc_attr($value);
    }

    return implode(';', $out);
}

/* -------------------------------------------------------------------------
 * 插件元数据（从插件头部读取，用于卡片副标题与版本角标）
 * ---------------------------------------------------------------------- */

/**
 * WordPress 核心菜单的保留 slug（归一化后）。
 *
 * 这些键归 wp-admin 自带页面所有，不允许被插件索引占用 ——
 * 插件主文件若叫 `index.php`（如 `WanYesea-AI/index.php`），
 * 「index」就会被登记进插件索引，而核心「仪表盘」的菜单 slug
 * 恰好是 `index.php`，精确命中后被判进「其他插件」分组。
 * 冲突时让核心优先：插件仍可通过**目录名**键（wanyesea-ai）被识别。
 *
 * @return array
 */
function wanyesea_ui_core_menu_slugs()
{
    return array(
        'index',           // 仪表盘
        'edit',            // 文章
        'post-new',        // 写文章
        'upload',          // 媒体
        'edit-comments',   // 评论
        'themes',          // 外观
        'plugins',         // 插件
        'users',           // 用户
        'tools',           // 工具
        'options-general', // 设置
    );
}

/**
 * 建立「归一化 slug => 插件头部信息」索引。
 *
 * 例如 `WanYesea-API/wanyesea-api.php` 会同时以
 * `wanyesea-api`（目录名）与 `wanyesea-api`（文件名）入索引。
 * 与核心菜单 slug 撞名的键跳过，见 wanyesea_ui_core_menu_slugs()。
 *
 * @return array
 */
function wanyesea_ui_plugin_index()
{
    static $index = null;

    if ($index !== null) {
        return $index;
    }

    $index = array();

    if (!function_exists('get_plugins')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $plugins = get_plugins();
    if (!is_array($plugins)) {
        return $index;
    }

    foreach ($plugins as $file => $data) {
        $dir  = str_replace('\\', '/', dirname((string) $file));
        $base = basename((string) $file, '.php');

        $keys = array();
        if ($dir !== '.' && $dir !== '') {
            $keys[] = $dir;
        }
        $keys[] = $base;

        foreach ($keys as $key) {
            $norm = wanyesea_ui_norm_slug($key);
            if ($norm === '') {
                continue;
            }
            // 核心菜单 slug 让位给 WordPress 自己，避免「仪表盘」这类被误判成插件
            if (in_array($norm, wanyesea_ui_core_menu_slugs(), true)) {
                continue;
            }
            $index[$norm] = array(
                'file'    => $file,
                'name'    => isset($data['Name']) ? $data['Name'] : '',
                'version' => isset($data['Version']) ? $data['Version'] : '',
                'desc'    => isset($data['Description']) ? wp_strip_all_tags($data['Description']) : '',
                'uri'     => isset($data['PluginURI']) ? $data['PluginURI'] : '',
            );
        }
    }

    return $index;
}

/**
 * 按菜单 slug 查插件元数据。
 *
 * @param string $slug
 * @return array|null
 */
function wanyesea_ui_plugin_meta($slug)
{
    $index = wanyesea_ui_plugin_index();
    $key   = wanyesea_ui_norm_slug($slug);

    return isset($index[$key]) ? $index[$key] : null;
}

/**
 * 判断某个菜单是否属于「已安装的插件」，返回命中的插件索引键。
 *
 * 这是「其他插件」分组的判定依据 —— 不去猜插件名字，只认客观事实：
 * 该菜单 slug 能不能在 `get_plugins()` 的目录名 / 主文件名里找到对应项。
 *
 * 两级匹配：
 * 1. **精确**：`akismet` → `akismet`（目录名与菜单 slug 一致）
 * 2. **前缀**：`akismet-key-config` → `akismet`（插件的设置页常带后缀）
 *    前缀匹配要求插件键至少 4 个字符，避免 `wp` 这类过短的键把一堆菜单误吞。
 *
 * 匹配不上的一律返回空串，交给调用方归入「系统」—— 宁可漏判，不可错判。
 *
 * @param string $slug 菜单 slug（原始或归一化均可）。
 * @return string 命中的插件索引键；未命中返回空串。
 */
function wanyesea_ui_plugin_key_of($slug)
{
    static $cache = array();

    $norm = wanyesea_ui_norm_slug($slug);
    if ($norm === '') {
        return '';
    }

    if (array_key_exists($norm, $cache)) {
        return $cache[$norm];
    }

    $index = wanyesea_ui_plugin_index();
    $hit   = '';

    if (isset($index[$norm])) {
        $hit = $norm;
    } else {
        foreach (array_keys($index) as $key) {
            if (strlen($key) < 4) {
                continue;
            }
            if (strpos($norm, $key) === 0 && strlen($key) > strlen($hit)) {
                $hit = $key;
            }
        }
    }

    $cache[$norm] = $hit;

    return $hit;
}

/* -------------------------------------------------------------------------
 * 二级面板（UI 插件代管）
 * ---------------------------------------------------------------------- */

/**
 * 当前是否在二级面板页。
 *
 * @return bool
 */
function wanyesea_ui_is_panel_page()
{
    if (!is_admin() || wp_doing_ajax()) {
        return false;
    }

    return isset($_GET['page']) && $_GET['page'] === WANYESEA_UI_PANEL_SLUG;
}

/**
 * 当前是否在 WanYesea 仪表盘页。
 *
 * @return bool
 */
function wanyesea_ui_is_dashboard_page()
{
    if (!is_admin() || wp_doing_ajax()) {
        return false;
    }

    return isset($_GET['page']) && $_GET['page'] === WANYESEA_UI_DASHBOARD_SLUG;
}

/**
 * WanYesea 仪表盘 URL。
 *
 * @return string
 */
function wanyesea_ui_dashboard_url()
{
    return add_query_arg(
        array('page' => WANYESEA_UI_DASHBOARD_SLUG),
        admin_url('admin.php')
    );
}

/**
 * 当前面板要展示哪个菜单（归一化 slug）。
 *
 * @return string 空串表示不在面板页 / 未指定目标。
 */
function wanyesea_ui_panel_target()
{
    static $target = null;

    if ($target !== null) {
        return $target;
    }

    $target = '';

    if (!wanyesea_ui_is_panel_page() || !isset($_GET['wy_target'])) {
        return $target;
    }

    $target = sanitize_key(wp_unslash($_GET['wy_target']));

    return $target;
}

/**
 * 某个菜单的二级面板地址。
 *
 * @param string $slug 菜单 slug。
 * @return string
 */
function wanyesea_ui_panel_url($slug)
{
    return add_query_arg(
        array(
            'page'      => WANYESEA_UI_PANEL_SLUG,
            'wy_target' => wanyesea_ui_norm_slug($slug),
        ),
        admin_url('admin.php')
    );
}

/* -------------------------------------------------------------------------
 * 图标渲染
 * ---------------------------------------------------------------------- */

/**
 * 渲染图标 HTML（侧边栏卡片与二级面板共用）。
 *
 * @param array  $icon         wanyesea_ui_resolve_icon() 的返回值。
 * @param string $letter_class 字母兜底图标的类名。
 * @return string 已转义的 HTML。
 */
function wanyesea_ui_icon_html($icon, $letter_class = 'wy-letter')
{
    if (empty($icon['type'])) {
        return '';
    }

    if ($icon['type'] === 'image') {
        return '<img src="' . esc_url($icon['value']) . '" alt="" width="20" height="20">';
    }

    if ($icon['type'] === 'dashicon') {
        return '<span class="dashicons ' . esc_attr($icon['value']) . '" aria-hidden="true"></span>';
    }

    return '<span class="' . esc_attr($letter_class) . '">' . esc_html($icon['value']) . '</span>';
}

/* -------------------------------------------------------------------------
 * 安全开关
 * ---------------------------------------------------------------------- */

/**
 * 当前用户是否关闭了卡片式侧边栏。
 *
 * 逃生通道：访问任意后台页面时带 `?wy_sidebar=off` 即可关闭，
 * 带 `?wy_sidebar=on` 恢复。状态存在用户元数据里，因此即使
 * 侧边栏渲染出错也一定能回到原生菜单。
 *
 * @return bool
 */
function wanyesea_ui_user_disabled()
{
    if (!is_user_logged_in()) {
        return false;
    }

    // 处理开关请求
    if (isset($_GET['wy_sidebar'])) {
        $flag = sanitize_key(wp_unslash($_GET['wy_sidebar']));
        if ($flag === 'off') {
            update_user_meta(get_current_user_id(), WANYESEA_UI_USERMETA_OFF, 1);
        } elseif ($flag === 'on') {
            delete_user_meta(get_current_user_id(), WANYESEA_UI_USERMETA_OFF);
        }
    }

    return (int) get_user_meta(get_current_user_id(), WANYESEA_UI_USERMETA_OFF, true) === 1;
}

/**
 * 侧边栏的可见权限。
 *
 * 它是「表现层」，谁进得了后台就该看到同一套导航 —— 所以默认只要 `read`
 * （登录用户的最低门槛），而不是管理员的 `manage_options`。
 * 作者、编辑同样能看到卡片式侧边栏，只是里面的菜单按各自权限过滤。
 *
 * 注意：本插件的**设置页**仍然要求 `manage_options`，两者是分开的。
 *
 * @return string
 */
function wanyesea_ui_cap()
{
    /**
     * 过滤侧边栏可见权限。
     *
     * @param string $cap
     */
    return (string) apply_filters('wanyesea_ui_sidebar_capability', 'read');
}

/**
 * 卡片式侧边栏当前是否应该生效。
 *
 * @return bool
 */
function wanyesea_ui_is_active()
{
    if (!is_admin() || wp_doing_ajax()) {
        return false;
    }
    if (!wanyesea_ui_opt_bool('enabled')) {
        return false;
    }
    if (!current_user_can(wanyesea_ui_cap())) {
        return false;
    }
    if (wanyesea_ui_user_disabled()) {
        return false;
    }

    global $pagenow;
    // 自定义器有自己的左侧面板，不叠加
    if (isset($pagenow) && $pagenow === 'customize.php') {
        return false;
    }

    return (bool) apply_filters('wanyesea_ui_is_active', true);
}

/**
 * 往 `admin_body_class` 里追加类名。
 *
 * **末尾那个空格是必需的，不是格式洁癖。**
 *
 * 子比主题自带的 Codestar 框架在同一 filter 上追加类名，写法是
 * `$classes .= 'csf-fa5-shims'` —— **没有前导空格**；而它注册在 `init`
 * （priority 1000），比我们晚，所以永远排在我们后面。WP 把各 filter 的
 * 返回值直接拼进 `<body class="...">`，不做分隔。
 *
 * 少了这个尾空格，我们最后那个类会被粘住：
 *
 *     wy-sidebar-active wy-ui-dark + csf-fa5-shims
 *   → wy-sidebar-active wy-ui-darkcsf-fa5-shims
 *
 * `wy-ui-dark` 这个类**根本不存在了**，于是
 * `body.wy-sidebar-active.wy-ui-dark` 开头的整份 dark.css、
 * 以及 sidebar.css 里的深色变量全部静默失配 —— 表现为「选了深色，
 * 侧边栏和内容区还是浅的」，而且控制台一声不响。
 *
 * 这里统一补尾空格，顺便 rtrim 掉上游可能留下的尾巴，保证拼接处干净。
 *
 * @param string $classes 上游传入的类名串。
 * @param string $add     要追加的类名（空格分隔）。
 * @return string
 */
function wanyesea_ui_body_class_append($classes, $add)
{
    $add = trim((string) $add);

    if ($add === '') {
        return $classes;
    }

    return rtrim((string) $classes) . ' ' . $add . ' ';
}
