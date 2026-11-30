<?php
/**
 * 本插件设置页模板。
 *
 * 旧版兼容模板：仅在主题目录存在同路径覆盖文件，且访问「基础设置」子页时使用。
 * 新版请复制 `settings-shell.php` 覆盖公共外壳；内置页面拆分为独立模板。
 *
 * 设计取向：本插件的职责是「统一后台视觉」，那么它自己的设置页就不该是一张
 * 原生 form-table —— 这里沿用侧边栏 / 二级面板那套卡片语言（圆角卡片、细描边、
 * 方形图标块、按分组稳定的强调色）。
 *
 * 关于「实时预览」：预览面板已整体移除。所有改动一律保存后生效，
 * 设置页不再维护一套需要与真侧边栏逐项同步的镜像逻辑 —— 少一处可能失真的副本。
 *
 * 关于「固定文案」：品牌区副标题与分组名称属于产品固定文案，由
 * wanyesea_ui_defaults() 定义，页面只做展示，不提供修改入口。
 *
 * 可用变量：
 * - $opt           array  当前配置
 * - $theme         string light | dark（auto 已按现有行为解析为 light）
 * - $is_dark       bool
 * - $accent        string 页面强调色（已按配色解析）
 * - $accent_light  string 「跟随配色方案」时的强调色
 * - $accent_dark   string 「强制深色」时的强调色
 * - $width         int    侧边栏宽度
 * - $labels        array  分组 key => 显示名
 * - $order         array  分组顺序
 * - $group_defs    array  分组定义（含 hint）
 * - $items         array  全部一级菜单（归类表用）
 * - $item_count    int    一级菜单总数
 * - $group_count   int    有内容的分组数
 * - $off_url       string 临时切回原生菜单的地址
 * - $on_url        string 恢复卡片式侧边栏的地址
 * - $saved         bool   刚保存过
 * - $changelog_html string 安全渲染后的本地更新日志
 * - $backups        array  当前配置备份（由新到旧）
 * - $backup_notice  string 备份操作结果标识
 * - $export_url     string 当前配置 JSON 下载地址
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 由强调色派生出卡片需要的衍生值。
 *
 * 1.6.0 起统一走 wanyesea_ui_accent_vars()。
 *
 * 这里保留闭包只是为了兼容主题覆盖模板时可能的调用；实际渲染统一
 * 由 wanyesea_ui_accent_vars() 生成，设置页、侧边栏、面板与顶栏不再各算一份。
 *
 * @param string $accent 基色。
 * @return string CSS 自定义属性片段。
 */
$wy_vars = function ($accent) {
    return wanyesea_ui_accent_vars($accent);
};

// 归类表里的分组圆点色：一组一个固定色，比按条目取色更利于扫读
$wy_dots = array(
    'plugins' => '#3b82f6',
    'theme'   => '#10b981',
    'others'  => '#8b5cf6',
    'system'  => '#8a8a82',
);

// 归一化 slug 去重：两个菜单归一化到同一个键时，覆盖项本来就是同一个，留第一条
$wy_seen = array();
$wy_rows = array();
foreach ($items as $wy_row) {
    $wy_norm = $wy_row['norm'];
    if ($wy_norm === '' || isset($wy_seen[$wy_norm])) {
        continue;
    }
    $wy_seen[$wy_norm] = true;
    $wy_rows[] = $wy_row;
}
?>
<div class="wrap wy-set<?php echo $is_dark ? ' wy-set--dark' : ''; ?>"
     data-wy-set
     style="--wy-accent:<?php echo esc_attr($accent); ?>;<?php echo wanyesea_ui_accent_vars($accent); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>">

    <?php // 面包屑：与二级面板同一套写法，让人一眼知道自己在哪 ?>
    <p class="wy-set__crumb">
        <span><?php echo esc_html($labels['plugins']); ?></span>
        <span class="wy-set__crumbsep" aria-hidden="true"></span>
        <span class="wy-set__crumbnow">晚夜深秋·基础UI插件</span>
    </p>

    <?php
    /*
     * 站点级通知的落点锚点 —— 与 templates/panel.php 同理，删掉它
     * wp-admin/js/common.js 就会把 admin_notices 塞进下面那张页头卡片里。
     */
    ?>
    <hr class="wp-header-end">

    <?php if ($saved) : ?>
        <div class="notice notice-success is-dismissible"><p>设置已保存。</p></div>
    <?php endif; ?>

    <?php
    $wy_backup_messages = array(
        'created'        => array('success', '已创建当前配置的备份。'),
        'restored'       => array('success', '已恢复所选备份；恢复前的当前配置已自动备份。'),
        'deleted'        => array('success', '备份已删除。'),
        'imported'       => array('success', '配置已导入；导入前的当前配置已自动备份。'),
        'missing'        => array('error', '找不到所选备份，可能已被删除。'),
        'invalid-backup' => array('error', '所选备份内容无效，未进行恢复。'),
        'invalid-import' => array('error', '导入文件无效。请选择由本插件导出的 JSON 配置文件。'),
        'invalid-action' => array('error', '无法识别该备份操作。'),
    );
    ?>
    <?php if ($backup_notice !== '' && isset($wy_backup_messages[$backup_notice])) : ?>
        <div class="notice notice-<?php echo esc_attr($wy_backup_messages[$backup_notice][0]); ?> is-dismissible">
            <p><?php echo esc_html($wy_backup_messages[$backup_notice][1]); ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="options.php" class="wy-set__form" id="wy-set-form">
        <?php settings_fields('wanyesea_ui_group'); ?>

        <?php /* ---------------------------------------------------------- 页头 */ ?>

        <header class="wy-set__head">
            <span class="wy-set__tile">
                <span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
            </span>

            <div class="wy-set__meta">
                <h1 class="wy-set__title">
                    晚夜深秋·基础UI插件
                    <span class="wy-set__ver">v<?php echo esc_html(WANYESEA_UI_VERSION); ?></span>
                </h1>
                <p class="wy-set__desc">卡片式侧边栏、统一入口与后台视觉规范。</p>
                <p class="wy-set__stats">
                    <span class="wy-set__stat<?php echo wanyesea_ui_is_active() ? ' is-on' : ' is-off'; ?>">
                        <?php echo wanyesea_ui_is_active() ? '侧边栏已启用' : '侧边栏已关闭'; ?>
                    </span>
                    <span class="wy-set__stat"><?php echo (int) $group_count; ?> 个分组</span>
                    <span class="wy-set__stat"><?php echo (int) $item_count; ?> 个菜单</span>
                    <span class="wy-set__stat">作者：晚夜深秋</span>
                </p>
            </div>

            <div class="wy-set__actions">
                <?php if (wanyesea_ui_is_active()) : ?>
                    <a class="button" href="<?php echo esc_url($off_url); ?>">临时切回原生菜单</a>
                <?php else : ?>
                    <a class="button" href="<?php echo esc_url($on_url); ?>">恢复卡片式侧边栏</a>
                <?php endif; ?>
                <button type="submit" class="button button-primary">保存设置</button>
            </div>
        </header>

        <div class="wy-set__main">

            <?php /* ------------------------------------------ 卡片：基础设置 */ ?>

            <section class="wy-set__card">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">基础设置</h2>
                    <p class="wy-set__carddesc">开关、配色与侧边栏尺寸。</p>
                </header>

                <div class="wy-set__cardbody">

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">启用卡片式侧边栏</span>
                            <span class="wy-set__fdesc">用卡片式侧边栏替换 WordPress 原生左侧菜单。关闭后恢复原生菜单，本插件的其它能力（子插件注册表）仍可用。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <label class="wy-set__switch">
                                <input type="checkbox" name="wanyesea_ui[enabled]" value="1"
                                       <?php checked(!empty($opt['enabled'])); ?>>
                                <span class="wy-set__track" aria-hidden="true"></span>
                                <span class="screen-reader-text">启用卡片式侧边栏</span>
                            </label>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">配色</span>
                            <span class="wy-set__fdesc">「跟随」取你在「用户 → 个人资料」里选的后台配色方案的主色作为强调色；「强制」则固定浅色或深色底。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <div class="wy-set__seg">
                                <label>
                                    <input type="radio" name="wanyesea_ui[theme]" value="auto" <?php checked($theme, 'auto'); ?>>
                                    <span>跟随</span>
                                </label>
                                <label>
                                    <input type="radio" name="wanyesea_ui[theme]" value="light" <?php checked($theme, 'light'); ?>>
                                    <span>浅色</span>
                                </label>
                                <label>
                                    <input type="radio" name="wanyesea_ui[theme]" value="dark" <?php checked($theme, 'dark'); ?>>
                                    <span>深色</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">侧边栏宽度</span>
                            <span class="wy-set__fdesc">240 ~ 420，保存后生效。卡片要放下「图标 + 标题 + 描述 + 角标」，低于 260 会开始截断。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <div class="wy-set__range">
                                <input type="range" min="240" max="420" step="1"
                                       name="wanyesea_ui[width]"
                                       value="<?php echo esc_attr((string) $width); ?>"
                                       data-wy-widthrange aria-label="侧边栏宽度">
                                <input type="number" min="240" max="420" step="1"
                                       value="<?php echo esc_attr((string) $width); ?>"
                                       data-wy-widthnum aria-label="侧边栏宽度（像素）">
                                <span class="wy-set__rangeunit">px</span>
                            </div>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">品牌区副标题</span>
                            <span class="wy-set__fdesc">侧边栏左上角品牌名下面那一行小字。<b>固定文案，不可修改。</b></span>
                        </div>
                        <div class="wy-set__fctrl">
                            <span class="wy-set__static"><?php echo esc_html((string) $opt['brand_sub']); ?></span>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">显示搜索框</span>
                            <span class="wy-set__fdesc">侧边栏顶部的过滤框，快捷键 <code>/</code> 可聚焦。菜单多的时候很好用。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <label class="wy-set__switch">
                                <input type="checkbox" name="wanyesea_ui[search]" value="1"
                                       <?php checked(!empty($opt['search'])); ?>>
                                <span class="wy-set__track" aria-hidden="true"></span>
                                <span class="screen-reader-text">显示搜索框</span>
                            </label>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">顶栏二级导航</span>
                            <span class="wy-set__fdesc">在顶部工具栏中间展示当前板块的二级菜单（左折叠 · 中二级 · 右个人）。放得下的横排常驻，放不下的收进「更多」；板块没有二级菜单时不占位置。文章 / 页面编辑器等全屏编辑页不显示。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <label class="wy-set__switch">
                                <input type="checkbox" name="wanyesea_ui[subnav]" value="1"
                                       <?php checked(!empty($opt['subnav'])); ?>>
                                <span class="wy-set__track" aria-hidden="true"></span>
                                <span class="screen-reader-text">顶栏二级导航</span>
                            </label>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">顶栏消息中心</span>
                            <span class="wy-set__fdesc">把各页面顶部的通知条（「订单待处理」「欢迎使用 Zibll」这类）收进顶栏右侧的「消息」按钮，页面上不再逐条占位。有新通知时按钮亮数字角标，点开即视为已读。关掉后恢复 WordPress 原生显示。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <label class="wy-set__switch">
                                <input type="checkbox" name="wanyesea_ui[notices]" value="1"
                                       <?php checked(!empty($opt['notices'])); ?>>
                                <span class="wy-set__track" aria-hidden="true"></span>
                                <span class="screen-reader-text">顶栏消息中心</span>
                            </label>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">显示「<?php echo esc_html($labels['system']); ?>」分组</span>
                            <span class="wy-set__fdesc">关掉后，WordPress 自带菜单（仪表盘 / 文章 / 媒体…）不再出现在侧边栏里。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <label class="wy-set__switch">
                                <input type="checkbox" name="wanyesea_ui[show_system]" value="1"
                                       <?php checked(!empty($opt['show_system'])); ?>>
                                <span class="wy-set__track" aria-hidden="true"></span>
                                <span class="screen-reader-text">显示系统分组</span>
                            </label>
                        </div>
                    </div>

                </div>
            </section>

            <?php /* ---------------------------------------------- 卡片：分组 */ ?>

            <section class="wy-set__card">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">分组</h2>
                    <p class="wy-set__carddesc">一级分类的名称与先后顺序。<b>名称固定不可修改</b>，只能调整先后。</p>
                </header>

                <div class="wy-set__cardbody">

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">分组名称</span>
                            <span class="wy-set__fdesc">固定文案，不可修改。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <div class="wy-set__grid2">
                                <?php foreach ($order as $wy_key) : ?>
                                    <div class="wy-set__inline">
                                        <span class="wy-set__inlinekey"><?php echo esc_html($wy_key); ?></span>
                                        <span class="wy-set__static"><?php echo esc_html($labels[$wy_key]); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="wy-set__field">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">显示顺序</span>
                            <span class="wy-set__fdesc">从上到下就是侧边栏里分组的先后。用 ↑ ↓ 调整，保存后生效。</span>
                        </div>
                        <div class="wy-set__fctrl">
                            <ul class="wy-set__sort" data-wy-sort>
                                <?php foreach ($order as $wy_i => $wy_key) : ?>
                                    <li class="wy-set__sortitem" data-wy-sortitem="<?php echo esc_attr($wy_key); ?>">
                                        <span class="wy-set__sortgrip" aria-hidden="true"></span>
                                        <span class="wy-set__sortname"><?php echo esc_html($labels[$wy_key]); ?></span>
                                        <span class="wy-set__sorthint"><?php echo esc_html(isset($group_defs[$wy_key]['hint']) ? $group_defs[$wy_key]['hint'] : ''); ?></span>
                                        <span class="wy-set__sortbtns">
                                            <button type="button" class="wy-set__sortbtn" data-wy-up aria-label="上移">
                                                <span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span>
                                            </button>
                                            <button type="button" class="wy-set__sortbtn" data-wy-down aria-label="下移">
                                                <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
                                            </button>
                                        </span>
                                        <input type="hidden" name="wanyesea_ui[order][<?php echo (int) $wy_i; ?>]"
                                               value="<?php echo esc_attr($wy_key); ?>">
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p class="wy-set__fnote">提示：以插件为核心时，把「<?php echo esc_html($labels['plugins']); ?>」放在最前最顺手。</p>
                        </div>
                    </div>

                </div>
            </section>

            <?php /* ---------------------------------------------- 卡片：归类 */ ?>

            <section class="wy-set__card">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">归类</h2>
                    <p class="wy-set__carddesc">
                        下面列出当前后台的全部一级菜单及其归类结果。<b>留空 = 自动判定</b>。
                        自动规则：slug 含 <code>wanyesea</code> → <?php echo esc_html($labels['plugins']); ?>；
                        含 <code>zibll</code> / <code>zibpay</code> 或文章类型带 <code>source=zibll</code> 标记 → <?php echo esc_html($labels['theme']); ?>；
                        命中已安装插件的目录名 / 主文件名 → <?php echo esc_html($labels['others']); ?>；
                        其余归入 <?php echo esc_html($labels['system']); ?>。
                    </p>
                </header>

                <div class="wy-set__cardbody wy-set__cardbody--flush">

                    <div class="wy-set__filterbar">
                        <span class="wy-set__filtericon" aria-hidden="true"></span>
                        <input type="search" data-wy-filter placeholder="筛选菜单或 slug…" autocomplete="off"
                               aria-label="筛选菜单">
                        <span class="wy-set__filtercount" data-wy-filtercount>共 <?php echo count($wy_rows); ?> 项</span>
                    </div>

                    <?php if (!$wy_rows) : ?>
                        <p class="wy-set__empty">未读取到菜单。请确认当前账号有管理权限。</p>
                    <?php else : ?>
                        <div class="wy-set__tablewrap">
                            <table class="wy-set__table">
                                <thead>
                                    <tr>
                                        <th class="wy-set__th-menu">菜单</th>
                                        <th class="wy-set__th-slug">slug</th>
                                        <th class="wy-set__th-auto">自动判定</th>
                                        <th class="wy-set__th-set">指定分组</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($wy_rows as $wy_row) : ?>
                                        <?php
                                        $wy_norm    = $wy_row['norm'];
                                        $wy_auto    = $wy_row['auto'];
                                        $wy_current = isset($opt['overrides'][$wy_norm]) ? $opt['overrides'][$wy_norm] : '';
                                        $wy_dot     = isset($wy_dots[$wy_auto]) ? $wy_dots[$wy_auto] : $accent;
                                        $wy_blob    = $wy_row['title'] . ' ' . $wy_row['slug'] . ' ' . $wy_norm . ' ' . $labels[$wy_auto];
                                        ?>
                                        <tr data-wy-row
                                            data-wy-norm="<?php echo esc_attr($wy_norm); ?>"
                                            data-wy-blob="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower($wy_blob, 'UTF-8') : strtolower($wy_blob)); ?>">
                                            <td class="wy-set__td-menu"><b><?php echo esc_html($wy_row['title']); ?></b></td>
                                            <td class="wy-set__td-slug"><code><?php echo esc_html($wy_row['slug']); ?></code></td>
                                            <td class="wy-set__td-auto">
                                                <span class="wy-set__tag" style="--wy-tag:<?php echo esc_attr($wy_dot); ?>">
                                                    <?php echo esc_html(isset($labels[$wy_auto]) ? $labels[$wy_auto] : $wy_auto); ?>
                                                </span>
                                            </td>
                                            <td class="wy-set__td-set">
                                                <select class="wy-set__select"
                                                        name="wanyesea_ui[overrides][<?php echo esc_attr($wy_norm); ?>]"
                                                        aria-label="<?php echo esc_attr($wy_row['title']); ?> 的分组">
                                                    <option value="">自动</option>
                                                    <?php foreach ($order as $wy_key) : ?>
                                                        <option value="<?php echo esc_attr($wy_key); ?>" <?php selected($wy_current, $wy_key); ?>>
                                                            <?php echo esc_html($labels[$wy_key]); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="wy-set__empty" data-wy-filterempty hidden>没有匹配的菜单。</p>
                    <?php endif; ?>

                </div>
            </section>

            <?php /* ----------------------------------------- 卡片：备份与导入 */ ?>

            <section class="wy-set__card wy-set__maintenance">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">备份、导入与导出</h2>
                    <p class="wy-set__carddesc">备份只保存本插件的设置。恢复或导入前会自动备份当前配置，最多保留最近 20 份。</p>
                </header>

                <div class="wy-set__cardbody">
                    <div class="wy-set__maintenance-actions">
                        <form method="post" class="wy-set__inlineform">
                            <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                            <input type="hidden" name="wanyesea_ui_backup_action" value="create">
                            <button type="submit" class="button">备份当前配置</button>
                        </form>
                        <?php if ($export_url !== '') : ?>
                            <a href="<?php echo esc_url($export_url); ?>" class="button">导出当前配置</a>
                        <?php endif; ?>
                    </div>

                    <p class="wy-set__fnote">导出的 JSON 含站点的界面偏好与菜单归类，请妥善保管；它仅适用于 WanYesea-UI。</p>

                    <div class="wy-set__backup-list">
                        <?php if (!$backups) : ?>
                            <p class="wy-set__empty">暂无备份。需要时可先创建一份当前配置的备份。</p>
                        <?php else : ?>
                            <?php foreach ($backups as $wy_backup) : ?>
                                <div class="wy-set__backup-row">
                                    <div class="wy-set__backup-meta">
                                        <b><?php echo esc_html(isset($wy_backup['reason']) ? $wy_backup['reason'] : '配置备份'); ?></b>
                                        <span><?php echo esc_html(isset($wy_backup['created_at']) ? $wy_backup['created_at'] : ''); ?> · v<?php echo esc_html(isset($wy_backup['version']) ? $wy_backup['version'] : ''); ?></span>
                                    </div>
                                    <div class="wy-set__backup-actions">
                                        <form method="post" class="wy-set__inlineform" data-wy-confirm="确认恢复此备份吗？恢复前会自动备份当前配置。">
                                            <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                                            <input type="hidden" name="wanyesea_ui_backup_action" value="restore">
                                            <input type="hidden" name="backup_id" value="<?php echo esc_attr($wy_backup['id']); ?>">
                                            <button type="submit" class="button">恢复</button>
                                        </form>
                                        <form method="post" class="wy-set__inlineform" data-wy-confirm="确认删除此备份吗？删除后不可恢复。">
                                            <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                                            <input type="hidden" name="wanyesea_ui_backup_action" value="delete">
                                            <input type="hidden" name="backup_id" value="<?php echo esc_attr($wy_backup['id']); ?>">
                                            <button type="submit" class="button-link-delete">删除</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="wy-set__import">
                        <div class="wy-set__fmeta">
                            <span class="wy-set__fname">导入配置</span>
                            <span class="wy-set__fdesc">粘贴由「导出当前配置」生成的完整 JSON。导入会替换现有的 UI 设置。</span>
                        </div>
                        <form method="post" class="wy-set__importform" data-wy-confirm="确认导入此配置吗？现有配置会被替换，导入前会自动备份。">
                            <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                            <input type="hidden" name="wanyesea_ui_backup_action" value="import">
                            <textarea name="import_data" class="large-text code" rows="7" maxlength="262144" placeholder="粘贴 WanYesea-UI 导出的 JSON 配置" required></textarea>
                            <p><button type="submit" class="button button-secondary">导入配置</button></p>
                        </form>
                    </div>
                </div>
            </section>

            <?php /* ------------------------------------------- 卡片：更新日志 */ ?>

            <section class="wy-set__card wy-set__changelog-card">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">更新日志</h2>
                    <p class="wy-set__carddesc">当前版本 v<?php echo esc_html(WANYESEA_UI_VERSION); ?>。日志随插件一同发布，可在 <a href="https://github.com/li1023qwq/WanYesea-UI/releases" target="_blank" rel="noopener noreferrer">GitHub Releases</a> 查看发布版本。</p>
                </header>
                <div class="wy-set__cardbody">
                    <?php if ($changelog_html !== '') : ?>
                        <div class="wy-set__changelog"><?php echo wp_kses_post($changelog_html); ?></div>
                    <?php else : ?>
                        <p class="wy-set__empty">未找到更新日志文件。</p>
                    <?php endif; ?>
                </div>
            </section>

            <?php /* ------------------------------------------ 卡片：接入说明 */ ?>

            <section class="wy-set__card">
                <header class="wy-set__cardhead">
                    <h2 class="wy-set__cardtitle">子插件如何接入</h2>
                    <p class="wy-set__carddesc">
                        可选，不做也能显示。侧边栏会按 slug 前缀自动识别 WanYesea 系列插件，
                        并从插件头部读取名称、版本与描述；想让卡片文案更精确时再登记。
                    </p>
                </header>

                <div class="wy-set__cardbody">
                    <pre class="wy-set__code">add_action('after_setup_theme', function () {
    if (!function_exists('wanyesea_ui_register_plugin')) {
        return; // 外壳插件未启用，跳过即可，业务不受影响
    }

    wanyesea_ui_register_plugin(array(
        'slug'        =&gt; 'wanyesea_api',      // 与菜单 slug 一致
        'name'        =&gt; 'WanYesea API',
        'description' =&gt; '为微信小程序提供接口。',
        'version'     =&gt; WANYESEA_API_VERSION,
        'icon'        =&gt; 'dashicons-rest-api',
        'order'       =&gt; 20,                   // 组内排序
        'accent'      =&gt; '#ec4899',            // 可选：侧栏 / 仪表盘 / 设置页强调色
        'cover'       =&gt; plugins_url('assets/img/cover.svg', __FILE__), // 可选封面
    ));
});</pre>
                    <p class="wy-set__fnote">
                        同时请注意：<b>不要</b>再调用 <code>add_menu_page()</code> 之外的独立顶级菜单 ——
                        子插件原有的菜单会被自动收进「<?php echo esc_html($labels['plugins']); ?>」分组，无需改代码。
                    </p>
                </div>
            </section>

        </div>

        <div class="wy-set__foot">
            <button type="submit" class="button button-primary button-hero">保存设置</button>
            <span class="wy-set__footnote">保存后立即生效，无需刷新缓存。</span>
        </div>

    </form>
</div>
