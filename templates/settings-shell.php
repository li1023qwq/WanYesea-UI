<?php
/**
 * WanYesea-UI 设置页公共外壳。
 *
 * 主题可覆盖本文件来自定义拆分后的设置页外壳。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap wy-set<?php echo $is_dark ? ' wy-set--dark' : ''; ?>"
     data-wy-set
     style="--wy-accent:<?php echo esc_attr($accent); ?>;<?php echo wanyesea_ui_accent_vars($accent); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>">

    <p class="wy-set__crumb">
        <span><?php echo esc_html($labels['plugins']); ?></span>
        <span class="wy-set__crumbsep" aria-hidden="true"></span>
        <span class="wy-set__crumbnow">晚夜深秋·基础UI插件</span>
    </p>

    <hr class="wp-header-end">

    <?php if ($saved) : ?>
        <div class="notice notice-success is-dismissible"><p>设置已保存。</p></div>
    <?php endif; ?>

    <header class="wy-set__head">
        <span class="wy-set__tile">
            <span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
        </span>

        <div class="wy-set__meta">
            <h1 class="wy-set__title">
                晚夜深秋·基础UI插件
                <span class="wy-set__ver">v<?php echo esc_html(WANYESEA_UI_VERSION); ?></span>
            </h1>
            <p class="wy-set__desc"><?php echo esc_html($page_description); ?></p>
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
        </div>
    </header>

    <nav class="wy-set__nav" aria-label="基础 UI 插件设置导航">
        <?php foreach (wanyesea_ui_settings_pages() as $slug => $page) : ?>
            <a class="wy-set__navitem<?php echo $slug === $current_page ? ' is-current' : ''; ?>"
               href="<?php echo esc_url(menu_page_url($slug, false)); ?>"
               <?php echo $slug === $current_page ? 'aria-current="page"' : ''; ?>>
                <span class="dashicons <?php echo esc_attr($page['icon']); ?>" aria-hidden="true"></span>
                <?php echo esc_html($page['menu_title']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php include $content_template; ?>
</div>
