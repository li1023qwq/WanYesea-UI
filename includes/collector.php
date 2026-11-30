<?php
/**
 * 菜单采集与归类。
 *
 * 数据来源是 WordPress 已经构建好的 `$menu` / `$submenu`（在 in_admin_header
 * 触发时它们已经完成排序与权限过滤）。本模块把它们重组成三组卡片数据。
 *
 * 这样做的关键好处：**所有插件都不需要改代码**。原生菜单仍在，我们只是换了一种画法。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 一级分组的定义与归类规则。
 *
 * @return array
 */
function wanyesea_ui_rules()
{
    $rules = array(
        // WanYesea 插件：以 WanYesea 前缀为主，注册表登记的 slug 也算
        'plugins' => array(
            'prefixes' => array('wanyesea'),
            'slugs'    => array(),
        ),
        // 子比主题：slug 前缀 + 已知后台页 + 带 source=zibll 的文章类型
        'theme'   => array(
            'prefixes'         => array('zibll', 'zibpay'), // zibpay = 商城中心等付费模块
            'slugs'            => array(
                'zibll-options',   // 主题设置（CSF）
                'user-messags',    // 消息管理
                'invit-code',      // 邀请码管理
                'user-auth',       // 身份认证
                'user-ban',        // 举报&禁封申诉
            ),
            'post_type_source' => 'zibll',
        ),
        // 其他插件：没有前缀规则，靠「菜单 slug 是否命中已安装插件索引」判定，
        // 见 wanyesea_ui_classify() 第 5 步与 wanyesea_ui_plugin_key_of()
        'others'  => array(
            'prefixes' => array(),
            'slugs'    => array(),
        ),
    );

    // 注册表里显式声明 group=plugins 的也纳入
    foreach (wanyesea_ui_get_plugins() as $key => $plugin) {
        if (isset($plugin['group']) && $plugin['group'] === 'plugins') {
            $rules['plugins']['slugs'][] = $key;
        }
    }

    /**
     * 过滤归类规则。其它插件想把自己的菜单归到某一组，改这里即可。
     *
     * @param array $rules
     */
    return apply_filters('wanyesea_ui_rules', $rules);
}

/**
 * 该文章类型是否由子比主题注册。
 *
 * 子比主题给自己的文章类型打了 `'source' => 'zibll'` 标记，直接读它最可靠。
 *
 * @param string $post_type
 * @return bool
 */
function wanyesea_ui_is_zibll_post_type($post_type)
{
    if ($post_type === '') {
        return false;
    }

    $object = get_post_type_object($post_type);
    if (!$object) {
        return false;
    }

    // 主题自带标记
    if (isset($object->source) && $object->source === 'zibll') {
        return true;
    }

    // 兜底：按 slug 前缀
    return strpos(wanyesea_ui_norm_slug($post_type), 'zibll') === 0;
}

/**
 * 把一个菜单项归入 plugins / theme / others / system。
 *
 * 优先级：手工归类 > 核心菜单 > WanYesea 插件 > 子比主题 > 其他插件 > 系统（兜底）。
 *
 * @param string $slug       菜单 slug。
 * @param string $menu_title 菜单标题。
 * @return string
 */
function wanyesea_ui_classify($slug, $menu_title = '')
{
    $slug    = (string) $slug;
    $norm    = wanyesea_ui_norm_slug($slug);
    $post_ty = wanyesea_ui_post_type_of($slug);
    $rules   = wanyesea_ui_rules();

    // 1) 手工归类优先（后台「归类」表里设定的）
    //    同时认「原始 slug」与「归一化 slug」两种键，避免表单键里出现 ? # 等字符
    $overrides = wanyesea_ui_opt('overrides', array());
    if (is_array($overrides)) {
        if (isset($overrides[$slug]) && $overrides[$slug] !== '') {
            return sanitize_key($overrides[$slug]);
        }
        if (isset($overrides[$norm]) && $overrides[$norm] !== '') {
            return sanitize_key($overrides[$norm]);
        }
    }

    // 2) WordPress 核心菜单（仪表盘 / 文章 / 媒体…）
    //    插件主文件叫 index.php 时，「index」会进插件索引 —— 核心优先，别被抢走
    if (in_array($norm, wanyesea_ui_core_menu_slugs(), true)) {
        return 'system';
    }

    // 3) WanYesea 插件
    foreach ((array) $rules['plugins']['prefixes'] as $prefix) {
        if ($prefix !== '' && strpos($norm, $prefix) === 0) {
            return 'plugins';
        }
    }
    if (in_array($norm, (array) $rules['plugins']['slugs'], true)) {
        return 'plugins';
    }

    // 4) 子比主题
    if ($post_ty !== '' && wanyesea_ui_is_zibll_post_type($post_ty)) {
        return 'theme';
    }
    foreach ((array) $rules['theme']['prefixes'] as $prefix) {
        if ($prefix !== '' && strpos($norm, $prefix) === 0) {
            return 'theme';
        }
    }
    if (in_array($norm, (array) $rules['theme']['slugs'], true)) {
        return 'theme';
    }

    // 5) 其他插件：菜单 slug 命中「已安装插件」索引（目录名 / 主文件名）
    if (wanyesea_ui_plugin_key_of($norm) !== '') {
        return 'others';
    }

    // 6) 兜底：系统
    return 'system';
}

/**
 * 一级分组的显示定义。
 *
 * @return array
 */
function wanyesea_ui_group_defs()
{
    $labels = wanyesea_ui_opt('labels', array());
    $labels = is_array($labels) ? $labels : array();

    $defs = array(
        'plugins' => array(
            'key'   => 'plugins',
            'label' => !empty($labels['plugins']) ? $labels['plugins'] : 'WanYesea 插件',
            'hint'  => 'WanYesea 系列插件',
            'order' => 10,
        ),
        'theme'   => array(
            'key'   => 'theme',
            'label' => !empty($labels['theme']) ? $labels['theme'] : '子比主题',
            'hint'  => '主题自带功能',
            'order' => 20,
        ),
        'others'  => array(
            'key'   => 'others',
            'label' => !empty($labels['others']) ? $labels['others'] : '其他插件',
            'hint'  => '第三方插件',
            'order' => 30,
        ),
        'system'  => array(
            'key'   => 'system',
            'label' => !empty($labels['system']) ? $labels['system'] : '系统',
            'hint'  => 'WordPress 原生',
            'order' => 40,
        ),
    );

    /**
     * 过滤分组定义（可增删分组，但归类规则也要同步调整）。
     *
     * @param array $defs
     */
    return apply_filters('wanyesea_ui_group_defs', $defs);
}

/**
 * 全部分组键（固定顺序，用于补齐与校验）。
 *
 * @return array
 */
function wanyesea_ui_group_keys()
{
    return array('plugins', 'theme', 'others', 'system');
}

/**
 * 采集菜单并归类，返回可直接渲染的分组数据。
 *
 * @return array
 */
function wanyesea_ui_collect()
{
    // 顶部面包屑与侧边栏会各取一次，缓存住避免重复采集
    static $cached = null;

    if ($cached !== null) {
        return $cached;
    }

    global $menu, $submenu;

    if (!is_array($menu)) {
        $cached = array();
        return $cached;
    }

    $groups = wanyesea_ui_group_defs();
    $buckets = array();
    foreach ($groups as $key => $def) {
        $buckets[$key] = array();
    }
    // 兜底桶：归类规则若被 filter 改成不存在的分组，不让菜单项凭空消失
    $buckets['system'] = isset($buckets['system']) ? $buckets['system'] : array();

    foreach ($menu as $item) {
        if (!is_array($item) || count($item) < 4) {
            continue;
        }

        $title = isset($item[0]) ? trim(wp_strip_all_tags((string) $item[0])) : '';
        $cap   = isset($item[1]) ? (string) $item[1] : '';
        $slug  = isset($item[2]) ? (string) $item[2] : '';
        $icon  = isset($item[6]) ? (string) $item[6] : '';
        $class = isset($item[4]) ? (string) $item[4] : '';

        // 跳过分隔线与空标题
        if ($slug === '' || $title === '') {
            continue;
        }
        if (strpos($class, 'wp-menu-separator') !== false || strpos($slug, 'separator') === 0) {
            continue;
        }

        // 权限二次确认（$menu 理论上已过滤，双保险）
        if ($cap !== '' && !current_user_can($cap)) {
            continue;
        }

        $group = wanyesea_ui_classify($slug, $title);

        // 「系统」分组被关掉时，其菜单项交给 WordPress 原生菜单兜底显示（这里直接跳过）
        if ($group === 'system' && !wanyesea_ui_opt_bool('show_system')) {
            continue;
        }

        if (!isset($buckets[$group])) {
            $group = 'system';
            if (!isset($buckets[$group])) {
                continue;
            }
        }

        $buckets[$group][] = wanyesea_ui_build_item($item, $slug, $title, $icon);
    }

    // 组装：过滤空分组 + 按配置顺序排序
    $result = array();
    foreach (wanyesea_ui_group_order() as $key) {
        if (!isset($buckets[$key]) || !$buckets[$key]) {
            continue;
        }
        if (!isset($groups[$key])) {
            continue;
        }

        $items = $buckets[$key];

        // WanYesea 插件按「组内顺序」排，其余保持 WordPress 原生顺序
        if ($key === 'plugins') {
            usort($items, 'wanyesea_ui_sort_items');
        }

        $def = $groups[$key];
        $def['count'] = count($items);
        $def['items'] = $items;

        $result[$key] = $def;
    }

    /**
     * 过滤最终采集结果。
     *
     * @param array $result
     */
    $cached = apply_filters('wanyesea_ui_collected', $result);

    return $cached;
}

/**
 * 分组显示顺序。
 *
 * 配置里缺少的分组会自动补齐；「其他插件」是后加的分组，补齐时插到
 * 「系统」之前而不是一律追加到末尾，免得升级后顺序看起来很奇怪。
 *
 * @return array
 */
function wanyesea_ui_group_order()
{
    $keys  = wanyesea_ui_group_keys();
    $order = wanyesea_ui_opt('order', $keys);
    $order = is_array($order) ? array_values(array_filter(array_map('sanitize_key', $order))) : array();

    // 丢掉不再存在的分组键
    $order = array_values(array_intersect($order, $keys));

    foreach ($keys as $key) {
        if (in_array($key, $order, true)) {
            continue;
        }

        $pos = ($key === 'others') ? array_search('system', $order, true) : false;
        if ($pos === false) {
            $order[] = $key;
        } else {
            array_splice($order, (int) $pos, 0, array($key));
        }
    }

    return $order;
}

/**
 * 我的插件组内排序：先按 order，再按标题。
 *
 * @param array $a
 * @param array $b
 * @return int
 */
function wanyesea_ui_sort_items($a, $b)
{
    $oa = isset($a['order']) ? (int) $a['order'] : 50;
    $ob = isset($b['order']) ? (int) $b['order'] : 50;

    if ($oa === $ob) {
        return strcasecmp($a['title'], $b['title']);
    }

    return $oa < $ob ? -1 : 1;
}

/**
 * 把一条原生菜单项转成卡片数据。
 *
 * @param array  $item  原生菜单项。
 * @param string $slug  菜单 slug。
 * @param string $title 菜单标题。
 * @param string $icon  图标。
 * @return array
 */
function wanyesea_ui_build_item($item, $slug, $title, $icon)
{
    global $submenu;

    $norm  = wanyesea_ui_norm_slug($slug);
    $reg   = wanyesea_ui_get_plugin($norm);
    $meta  = wanyesea_ui_plugin_meta($slug);
    $group = $reg && !empty($reg['group']) ? $reg['group'] : wanyesea_ui_classify($slug, $title);

    // —— 标题 ——
    // 默认用菜单标题（人工精简过，适合密集列表），
    // 插件头部里的 Name 常带「子比主题 - 」前缀，太长，只留作兜底。
    $card_title = $title;
    if ($group === 'theme') {
        // 「zibll主题设置」→「主题设置」
        $stripped = trim((string) preg_replace('/^zibll\s*/i', '', $card_title));
        if ($stripped !== '') {
            $card_title = $stripped;
        }
    }
    if ($reg && !empty($reg['name'])) {
        $card_title = $reg['name'];
    }

    // —— 图标 ——
    $icon_value = $icon;
    if ($reg && !empty($reg['icon'])) {
        $icon_value = $reg['icon'];
    }
    // 菜单自己没带图标（或只带了个通用齿轮占位）时，才用主题自带图顶上。
    // 论坛 / 商城这些有自己图标的菜单不受影响，别一把全刷成主题 logo。
    if (wanyesea_ui_icon_is_placeholder($icon_value)) {
        $theme_icons = wanyesea_ui_theme_menu_icons();
        if (isset($theme_icons[$norm])) {
            $icon_value = $theme_icons[$norm];
        }
    }
    $icon_data = wanyesea_ui_resolve_icon($icon_value, $card_title);

    // —— 子菜单 ——
    $subs = array();

    if (isset($submenu[$slug]) && is_array($submenu[$slug])) {
        /*
         * 高亮只认一个子项。
         *
         * `$submenu_file` 是 WordPress 判定「当前是哪个子页面」的权威依据；
         * 而 `wanyesea_ui_is_current_sub()` 还会用 `$plugin_page` 兜底 ——
         * 问题在于带分区的子页面（`wanyesea-api&tab=stat`）访问时，
         * `$plugin_page` 仍是父页面 slug `wanyesea-api`，于是父页面那一项
         * 也一起被点亮，出现「概览 + 数据统计」双高亮。
         *
         * 侧边栏卡片上看不出来（二级菜单藏在面板里），但顶栏二级导航会把它们
         * 并排铺开，两个高亮一眼可见。所以这里先问一次：
         * `$submenu_file` 命中了某个子项 → 只认它；没命中任何子项 → 才回退兜底。
         */
        $submenu_file = isset($GLOBALS['submenu_file']) ? (string) $GLOBALS['submenu_file'] : '';
        $exact_hit    = false;

        if ($submenu_file !== '') {
            foreach ($submenu[$slug] as $sub) {
                if (is_array($sub) && isset($sub[2]) && (string) $sub[2] === $submenu_file) {
                    $exact_hit = true;
                    break;
                }
            }
        }

        foreach ($submenu[$slug] as $sub) {
            if (!is_array($sub) || count($sub) < 3) {
                continue;
            }
            $sub_title = isset($sub[0]) ? trim(wp_strip_all_tags((string) $sub[0])) : '';
            $sub_cap   = isset($sub[1]) ? (string) $sub[1] : '';
            $sub_slug  = isset($sub[2]) ? (string) $sub[2] : '';

            if ($sub_slug === '' || $sub_title === '') {
                continue;
            }
            if ($sub_cap !== '' && !current_user_can($sub_cap)) {
                continue;
            }

            $is_active = $exact_hit
                ? ($sub_slug === $submenu_file)
                : wanyesea_ui_is_current_sub($sub_slug);

            $subs[] = array(
                'slug'   => $sub_slug,
                'title'  => $sub_title,
                'url'    => wanyesea_ui_menu_url($sub_slug),
                'active' => $is_active,
                // 子菜单第一项通常就是父页面本身，单独标记以便改叫「概览」
                'is_home' => ($sub_slug === $slug),
                // 二级面板卡片上的副标题：说清这一页自己的标识，父页面本身 / 与标题重复时留空
                'desc'   => wanyesea_ui_sub_desc($sub_slug, $slug, $sub_title),
            );
        }
    }

    // 只有一个「父页面本身」的子项不值得进面板，直接丢掉，卡片点击即跳原页
    if (count($subs) === 1 && !empty($subs[0]['is_home'])) {
        $subs = array();
    }

    // —— 当前项高亮 ——
    // 面板页的 URL 是 page=wanyesea-panel，原生菜单判定不到任何菜单，
    // 所以这里改用面板目标来定位：谁是被点开的父菜单，谁就高亮。
    $active = wanyesea_ui_is_current($slug);
    $panel  = wanyesea_ui_panel_target();
    if ($panel !== '') {
        $active = ($norm === $panel);
    }

    // —— 描述 ——
    $desc = '';
    if ($reg && !empty($reg['description'])) {
        $desc = (string) $reg['description'];
    } elseif ($meta && !empty($meta['desc'])) {
        $desc = (string) $meta['desc'];
    }
    if ($desc === '') {
        $desc = wanyesea_ui_submenu_summary($subs, $slug, $card_title);
    }

    // —— 版本角标 ——
    $version = '';
    if ($reg && !empty($reg['version'])) {
        $version = (string) $reg['version'];
    } elseif ($meta && !empty($meta['version'])) {
        $version = (string) $meta['version'];
    }

    // —— 强调色 / 封面（注册表优先，否则色板哈希） ——
    $accent = wanyesea_ui_accent($norm, $group);
    if ($reg && !empty($reg['accent'])) {
        $accent = (string) $reg['accent'];
    }
    $cover = ($reg && !empty($reg['cover'])) ? (string) $reg['cover'] : '';

    // 悬停 / 右侧全称：注册表 full_name > 插件头部 Name > 菜单标题
    // （UI 自身菜单 slug 是 wanyesea，对不上目录 WanYesea-UI，必须靠 full_name）
    $raw_title = $title;
    if ($reg && !empty($reg['full_name'])) {
        $raw_title = (string) $reg['full_name'];
    } elseif ($meta && !empty($meta['name'])) {
        $raw_title = (string) $meta['name'];
    }

    return array(
        'slug'     => $slug,
        'norm'     => $norm,
        'title'    => $card_title,
        'raw_title'=> $raw_title,
        'desc'     => wp_html_excerpt($desc, 60, '…'),
        'version'  => $version,
        'icon'     => $icon_data,
        'url'      => wanyesea_ui_menu_url($slug),
        // 有二级页面时，卡片点击进面板（UI 插件代管）；没有则直接跳原页
        'panel_url'=> $subs ? wanyesea_ui_panel_url($slug) : '',
        'accent'   => $accent,
        'cover'    => $cover,
        'active'   => $active,
        'order'    => $reg && isset($reg['order']) ? (int) $reg['order'] : 50,
        'group'    => $group,
        'links'    => $reg && !empty($reg['links']) ? (array) $reg['links'] : array(),
        'subs'     => $subs,
        'badge'    => $version !== '' ? 'v' . ltrim($version, 'v') : '',
    );
}

/**
 * 在已采集的分组数据里按归一化 slug 找卡片。
 *
 * 与 toolbar.php 的 wanyesea_ui_find_item() 的区别：那个按原始 slug 找，
 * 这个按归一化 slug 找 —— 面板页 URL 里传的就是归一化值。
 *
 * @param array  $groups 已采集的分组数据。
 * @param string $norm   归一化 slug。
 * @return array|null
 */
function wanyesea_ui_find_item_norm($groups, $norm)
{
    $norm = (string) $norm;
    if ($norm === '') {
        return null;
    }

    foreach ((array) $groups as $group) {
        if (empty($group['items'])) {
            continue;
        }
        foreach ($group['items'] as $item) {
            if (isset($item['norm']) && $item['norm'] === $norm) {
                return $item;
            }
        }
    }

    return null;
}

/**
 * 取分组显示名。
 *
 * @param string $key 分组 key。
 * @return string
 */
function wanyesea_ui_group_label($key)
{
    $defs = wanyesea_ui_group_defs();

    return isset($defs[$key]['label']) ? (string) $defs[$key]['label'] : (string) $key;
}

/**
 * 用子菜单标题拼一句概要，作为没有描述时的兜底。
 *
 * 规则：
 * - 非父页面子项 ≥ 2 个 → 直接取前 3 个，例如「写文章 · 分类目录 · 标签」
 * - 非父页面子项 = 1 个，且父项名称与卡片标题不同 → 带上父项，例如「所有商品 · 添加商品」
 * - 只剩父页面本身（和卡片标题重复）→ 返回空，卡片不显示描述行
 *
 * @param array  $subs  子菜单数组。
 * @param string $slug  父 slug。
 * @param string $title 卡片标题。
 * @return string
 */
function wanyesea_ui_submenu_summary($subs, $slug, $title = '')
{
    if (!$subs) {
        return '';
    }

    $others = array();
    $home   = null;

    foreach ($subs as $sub) {
        if (!empty($sub['is_home'])) {
            $home = $sub;
            continue;
        }
        $others[] = $sub['title'];
    }

    if (count($others) >= 2) {
        $text = implode(' · ', array_slice($others, 0, 3));
        if (count($others) > 3) {
            $text .= ' …';
        }
        return $text;
    }

    if (count($others) === 1) {
        if ($home && $home['title'] !== $title) {
            return $home['title'] . ' · ' . $others[0];
        }
        return $others[0];
    }

    // 只有父页面本身，和卡片标题重复，不值得再占一行
    return '';
}

/**
 * 供后台「归类」表使用：列出所有一级菜单及其当前归类。
 *
 * @return array
 */
function wanyesea_ui_all_menu_items()
{
    global $menu;

    $rows = array();
    if (!is_array($menu)) {
        return $rows;
    }

    foreach ($menu as $item) {
        if (!is_array($item) || count($item) < 4) {
            continue;
        }
        $title = isset($item[0]) ? trim(wp_strip_all_tags((string) $item[0])) : '';
        $slug  = isset($item[2]) ? (string) $item[2] : '';
        $class = isset($item[4]) ? (string) $item[4] : '';

        if ($slug === '' || $title === '') {
            continue;
        }
        if (strpos($class, 'wp-menu-separator') !== false || strpos($slug, 'separator') === 0) {
            continue;
        }

        $rows[$slug] = array(
            'slug'   => $slug,
            'title'  => $title,
            'auto'   => wanyesea_ui_classify($slug, $title),
            'norm'   => wanyesea_ui_norm_slug($slug),
        );
    }

    return $rows;
}
