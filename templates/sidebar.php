<?php
/**
 * 卡片式侧边栏模板。
 *
 * 可复制到「主题目录/wanyesea-ui/sidebar.php」覆盖。
 *
 * 可用变量：
 * - $groups   array  采集好的分组数据
 * - $theme    string light | dark | auto
 * - $show_srch bool  是否显示搜索框
 * - $sub      string 品牌区副标题
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

// 每张卡片的强调色衍生值（浅色底 / 深色底）在下面循环里按 slug 现算，见 wanyesea_ui_mix()
?>
<div class="wy-sb__scrim" data-wy-scrim aria-hidden="true"></div>

<aside id="wy-sidebar" class="wy-sb" data-wy-theme="<?php echo esc_attr($theme); ?>" aria-label="后台导航">

    <?php // 品牌区是链接：回本插件设置页。折叠只由顶栏左侧那个箭头按钮控制。 ?>
    <a class="wy-sb__brand" href="<?php echo esc_url(wanyesea_ui_menu_url(WANYESEA_UI_SLUG)); ?>"
       title="WanYesea 统一后台设置">
        <span class="wy-sb__mark" aria-hidden="true">WY</span>
        <span class="wy-sb__brandtext">
            <span class="wy-sb__brandline">
                <b>WanYesea</b>
                <span class="wy-sb__brandver">v<?php echo esc_html(WANYESEA_UI_VERSION); ?></span>
            </span>
            <i><?php echo esc_html($sub); ?></i>
        </span>
    </a>

    <?php if ($show_srch) : ?>
        <div class="wy-sb__search">
            <span class="wy-sb__searchicon" aria-hidden="true"></span>
            <input type="search" data-wy-search placeholder="搜索插件或功能…" autocomplete="off" aria-label="搜索插件或功能">
            <kbd>/</kbd>
        </div>
    <?php endif; ?>

    <nav class="wy-sb__nav" data-wy-nav>
        <?php
        $dash_active = function_exists('wanyesea_ui_is_dashboard_page') && wanyesea_ui_is_dashboard_page();
        $dash_url    = function_exists('wanyesea_ui_dashboard_url') ? wanyesea_ui_dashboard_url() : admin_url();
        ?>
        <div class="wy-sb__pin<?php echo $dash_active ? ' is-active' : ''; ?>" data-wy-item data-search="仪表盘 dashboard wanyesea">
            <a class="wy-sb__card wy-sb__card--pin" href="<?php echo esc_url($dash_url); ?>" title="WanYesea 仪表盘"
               style="<?php echo esc_attr(wanyesea_ui_accent_vars('#3b82f6')); ?>">
                <span class="wy-sb__tile">
                    <span class="dashicons dashicons-dashboard" aria-hidden="true"></span>
                </span>
                <span class="wy-sb__text">
                    <span class="wy-sb__line">
                        <span class="wy-sb__title">仪表盘</span>
                    </span>
                    <span class="wy-sb__desc">WanYesea 系列入口</span>
                </span>
            </a>
        </div>

        <?php foreach ($groups as $group) : ?>
            <?php
            $gkey  = $group['key'];
            $gname = $group['label'];
            $gcnt  = isset($group['count']) ? (int) $group['count'] : 0;
            ?>
            <section class="wy-sb__group" data-group="<?php echo esc_attr($gkey); ?>">
                <button type="button" class="wy-sb__ghead" data-wy-group="<?php echo esc_attr($gkey); ?>" aria-expanded="true">
                    <span class="wy-sb__gname"><?php echo esc_html($gname); ?></span>
                    <span class="wy-sb__gcount"><?php echo esc_html((string) $gcnt); ?></span>
                    <span class="wy-sb__gchev" aria-hidden="true"></span>
                </button>

                <div class="wy-sb__list">
                    <?php foreach ($group['items'] as $item) : ?>
                        <?php
                        $has_subs = !empty($item['subs']);

                        // 有二级页面 → 点卡片进面板（本插件代管，右侧内容区卡片化）；
                        // 没有 → 直接跳原页，不白白多一次点击
                        $card_url = $has_subs && !empty($item['panel_url']) ? $item['panel_url'] : $item['url'];

                        // 子项标题也进搜索池：二级菜单现在藏在面板里，得让父卡片能被搜到
                        $sub_titles = '';
                        foreach ($item['subs'] as $wy_sub) {
                            $sub_titles .= ' ' . $wy_sub['title'];
                        }

                        $search_blob = $item['title'] . ' ' . $item['desc'] . ' ' . $item['norm'] . ' ' . $gname . $sub_titles;
                        $accent      = $item['accent'];

                        /*
                         * 强调色的六个衍生值统一由 wanyesea_ui_accent_vars() 产出。
                         *
                         * 之前这里逐个手算，与 panel / dashboard / settings 三处各写一份，
                         * 容易产生深浅分叉。现在只有这一个出口，所有页面共用同一套比例。
                         */
                        $cover       = !empty($item['cover']) ? (string) $item['cover'] : '';
                        $card_style  = wanyesea_ui_accent_vars($accent);
                        if ($cover !== '') {
                            $card_style .= ';--wy-cover:url(' . esc_url($cover) . ')';
                        }
                        ?>
                        <div class="wy-sb__item<?php echo $item['active'] ? ' is-active' : ''; ?><?php echo $cover !== '' ? ' has-cover' : ''; ?>"
                             data-wy-item
                             data-search="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower($search_blob, 'UTF-8') : strtolower($search_blob)); ?>">

                            <a class="wy-sb__card" href="<?php echo esc_url($card_url); ?>"
                               title="<?php echo esc_attr($item['raw_title']); ?>"
                               style="<?php echo $card_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 分段已转义 ?>">

                                <span class="wy-sb__tile">
                                    <?php echo wanyesea_ui_icon_html($item['icon'], 'wy-sb__letter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>
                                </span>

                                <span class="wy-sb__text">
                                    <span class="wy-sb__line">
                                        <span class="wy-sb__title"><?php echo esc_html($item['title']); ?></span>
                                        <?php if (!empty($item['badge'])) : ?>
                                            <span class="wy-sb__badge"><?php echo esc_html($item['badge']); ?></span>
                                        <?php elseif ($has_subs) : ?>
                                            <span class="wy-sb__badge"><?php echo esc_html((string) count($item['subs'])); ?></span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($item['desc'] !== '') : ?>
                                        <span class="wy-sb__desc"><?php echo esc_html($item['desc']); ?></span>
                                    <?php endif; ?>
                                </span>

                                <?php if ($has_subs) : ?>
                                    <span class="wy-sb__go" aria-hidden="true"></span>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <p class="wy-sb__empty" data-wy-empty hidden>没有匹配的项目</p>
    </nav>
</aside>
