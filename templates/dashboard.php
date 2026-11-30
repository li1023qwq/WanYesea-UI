<?php
/**
 * WanYesea 仪表盘模板。
 *
 * 可复制到「主题目录/wanyesea-ui/dashboard.php」覆盖。
 *
 * 可用变量：
 * - $cards   array  WanYesea 系列插件卡片
 * - $is_dark bool
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap wy-dash<?php echo $is_dark ? ' wy-dash--dark' : ''; ?>">
    <header class="wy-dash__head">
        <div class="wy-dash__brand">
            <span class="wy-dash__mark" aria-hidden="true">WY</span>
            <div class="wy-dash__titles">
                <h1 class="wy-dash__title">WanYesea 仪表盘</h1>
                <p class="wy-dash__sub">系列插件入口 · 封面与配色由各插件自带</p>
            </div>
        </div>
        <p class="wy-dash__meta">
            <a href="<?php echo esc_url(admin_url('index.php?wy_sys=1')); ?>">系统仪表盘</a>
            <span aria-hidden="true">·</span>
            <a href="<?php echo esc_url(wanyesea_ui_menu_url(WANYESEA_UI_SLUG)); ?>">外壳设置</a>
        </p>
    </header>

    <hr class="wp-header-end">

    <?php if (!$cards) : ?>
        <div class="wy-dash__empty">
            <p>还没有登记到 WanYesea 系列的插件。</p>
        </div>
    <?php else : ?>
        <div class="wy-dash__grid">
            <?php foreach ($cards as $item) :
                $has_subs  = !empty($item['subs']);
                $card_url  = $has_subs && !empty($item['panel_url']) ? $item['panel_url'] : $item['url'];
                $cover     = !empty($item['cover']) ? (string) $item['cover'] : '';

                /*
                 * 统一取色出口。之前这里只算了浅色那两个衍生值，
                 * 深色那份（-soft-d / -line-d / -ink）压根没给 ——
                 * 深色仪表盘里图标块与角标顶着「浅蓝白底」，和侧边栏不是同一套。
                 */
                $style = wanyesea_ui_accent_vars($item['accent']);
                if ($cover !== '') {
                    $style .= ';--wy-cover:url(' . esc_url($cover) . ')';
                }
                ?>
                <a class="wy-dash__card<?php echo $cover !== '' ? ' has-cover' : ''; ?>"
                   href="<?php echo esc_url($card_url); ?>"
                   style="<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 分段已转义 ?>">
                    <span class="wy-dash__cover" aria-hidden="true"></span>
                    <span class="wy-dash__body">
                        <span class="wy-dash__tile">
                            <?php echo wanyesea_ui_icon_html($item['icon'], 'wy-dash__letter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                        </span>
                        <span class="wy-dash__text">
                            <span class="wy-dash__line">
                                <span class="wy-dash__name"><?php echo esc_html($item['title']); ?></span>
                                <?php if (!empty($item['badge'])) : ?>
                                    <span class="wy-dash__badge"><?php echo esc_html($item['badge']); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php if ($item['desc'] !== '') : ?>
                                <span class="wy-dash__desc"><?php echo esc_html($item['desc']); ?></span>
                            <?php endif; ?>
                        </span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
