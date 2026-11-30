<?php
/**
 * 二级菜单面板模板。
 *
 * 可复制到「主题目录/wanyesea-ui/panel.php」覆盖。
 *
 * 可用变量：
 * - $item    array|null  目标菜单的卡片数据（含 subs 二级菜单）
 * - $groups  array       已采集的全部分组数据
 * - $target  string      目标归一化 slug
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ---------------------------------------------------------------- 空状态 */

if (!$item) :
    ?>
    <div class="wrap wy-panel">
        <h1>未找到该菜单</h1>
        <div class="wy-panel__empty">
            <p>它可能已被停用，或者当前账号没有访问权限。</p>
            <p>
                <a class="button button-primary" href="<?php echo esc_url(function_exists('wanyesea_ui_dashboard_url') ? wanyesea_ui_dashboard_url() : admin_url()); ?>">返回仪表盘</a>
                <a class="button" href="<?php echo esc_url(wanyesea_ui_menu_url(WANYESEA_UI_SLUG)); ?>">打开外壳设置</a>
            </p>
        </div>
    </div>
    <?php
    return;
endif;

/* ---------------------------------------------------------------- 取色 */

// 与侧边栏卡片同一套取色规则，保证「点进来」和「点之前」是同一个颜色。
//
// 衍生值统一走 wanyesea_ui_accent_vars()：深浅两套一次配齐，
// 其中深色那份的 16% 比例与 sidebar / dashboard / settings 共用同一处定义
// （见 helpers.php），不再各自抄一份。
$group_label = wanyesea_ui_group_label($item['group']);

$vars = wanyesea_ui_accent_vars($item['accent']);

// 右侧内容区用全称（插件头部 Name / raw_title）；侧栏卡片仍用短名 $item['title']
$wy_head_title = !empty($item['raw_title']) ? $item['raw_title'] : $item['title'];
?>
<div class="wrap wy-panel" style="<?php echo esc_attr($vars); ?>">

    <p class="wy-panel__crumb">
        <span><?php echo esc_html($group_label); ?></span>
        <span class="wy-panel__crumbsep" aria-hidden="true"></span>
        <span class="wy-panel__crumbnow"><?php echo esc_html($wy_head_title); ?></span>
    </p>

    <?php
    /*
     * 站点级通知的落点锚点 —— 不是装饰，删掉它通知就会钻回卡片里。
     *
     * wp-admin/js/common.js 会把 `div.updated / div.error / div.notice` 统一插到
     * 页面里第一个 `.wp-header-end` 之后；只有找不到这个锚点时，才退回到
     * 「内容区第一个 `.wrap h1` 或 `.wrap h2`」。
     *
     * 我们的页头卡片里恰好有一个 <h1 class="wy-panel__title">，于是子比主题
     * 「欢迎使用 Zibll」这类 admin_notices 提示条会被插进卡片内部（夹在图标与
     * 标题之间），看起来像面板页头的一部分。
     *
     * 这里补一个官方锚点 —— `.wp-header-end` 是核心自带的隐藏 <hr>
     * （`wp-admin/css/common.css`：`visibility: hidden`），不占视觉空间。
     * 有了它，通知就落在面包屑与页头卡片之间，独立成块。
     */
    ?>
    <hr class="wp-header-end">

    <header class="wy-panel__head">
        <span class="wy-panel__tile">
            <?php echo wanyesea_ui_icon_html($item['icon'], 'wy-letter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>
        </span>

        <div class="wy-panel__meta">
            <h1 class="wy-panel__title">
                <?php echo esc_html($wy_head_title); ?>
                <?php if (!empty($item['badge'])) : ?>
                    <span class="wy-panel__ver"><?php echo esc_html($item['badge']); ?></span>
                <?php endif; ?>
            </h1>
            <?php if ($item['desc'] !== '') : ?>
                <p class="wy-panel__desc"><?php echo esc_html($item['desc']); ?></p>
            <?php endif; ?>
        </div>

        <div class="wy-panel__actions">
            <a class="button" href="<?php echo esc_url($item['url']); ?>">打开原始页面</a>
        </div>
    </header>

    <div class="wy-panel__grid">
        <?php foreach ($item['subs'] as $wy_sub) : ?>
            <?php
            // 子菜单第一项通常就是父页面本身，叫「概览」比叫插件名更好懂
            $sub_title = !empty($wy_sub['is_home']) ? '概览' : $wy_sub['title'];
            ?>
            <a class="wy-panel__card<?php echo !empty($wy_sub['active']) ? ' is-active' : ''; ?>"
               href="<?php echo esc_url($wy_sub['url']); ?>"
               title="<?php echo esc_attr($wy_sub['title']); ?>">
                <span class="wy-panel__ctile" aria-hidden="true"><?php echo esc_html(wanyesea_ui_first_letter($sub_title)); ?></span>
                <span class="wy-panel__ctext">
                    <span class="wy-panel__cname"><?php echo esc_html($sub_title); ?></span>
                    <?php if (!empty($wy_sub['desc'])) : ?>
                        <span class="wy-panel__cdesc"><?php echo esc_html($wy_sub['desc']); ?></span>
                    <?php endif; ?>
                </span>
                <span class="wy-panel__cgo" aria-hidden="true"></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
