<?php
/**
 * 顶栏消息面板模板。
 *
 * 可复制到「主题目录/wanyesea-ui/notices.php」覆盖。
 *
 * 可用变量：
 * - $html  string 捕获到的通知 HTML（原样，来自 admin_notices / all_admin_notices）
 * - $count int    通知条数
 * - $sig   string 通知指纹（纯文本 md5，用于判断「是否已读」）
 *
 * 面板由 `includes/notices.php` 在 `admin_footer` 输出，挂在 `<body>` 末尾，
 * 不在 `#wpadminbar` 内部 —— 原因见那里的注释（核心选择器污染 + 脚本执行时机）。
 * 按钮与面板之间靠 `data-wy-msg-btn` / `#wy-msg` 关联，交互全在 assets/js/notices.js。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 过滤最终输出的通知 HTML。改不动源头插件时，用它整体替换内容。
 *
 * 注意这里拿到的已经是补过 `.inline` 的版本（见 includes/notices.php 的
 * wanyesea_ui_notices_mark_inline）。自己替换内容时**记得也补上**，
 * 否则会被 common.js 搬回正文。
 *
 * @param string $html  通知 HTML。
 * @param int    $count 条数。
 */
$wy_notice_html = (string) apply_filters('wanyesea_ui_notices_panel_html', $html, $count);

$wy_has = ($wy_notice_html !== '');
?>
<div class="wy-msg" id="wy-msg" hidden
     data-wy-msg-count="<?php echo esc_attr((string) $count); ?>"
     data-wy-msg-sig="<?php echo esc_attr($sig); ?>">

    <div class="wy-msg__panel" role="dialog" aria-modal="false" aria-labelledby="wy-msg-title">

        <header class="wy-msg__head">
            <span class="wy-msg__tile" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                    <path d="M18 8a6 6 0 1 0-12 0c0 6-2 7-2 7h16s-2-1-2-7"/>
                    <path d="M10.3 20a2 2 0 0 0 3.4 0"/>
                </svg>
            </span>

            <span class="wy-msg__meta">
                <span class="wy-msg__title" id="wy-msg-title">消息中心</span>
                <span class="wy-msg__sub" data-wy-msg-sub>
                    <?php
                    if ($wy_has) {
                        echo esc_html(sprintf('%d 条通知', $count));
                    } else {
                        echo '暂无通知';
                    }
                    ?>
                </span>
            </span>

            <button type="button" class="wy-msg__close" data-wy-msg-close aria-label="关闭消息中心">
                <span aria-hidden="true"></span>
            </button>
        </header>

        <div class="wy-msg__body" data-wy-msg-list>
            <?php if ($wy_has) : ?>
                <?php
                /*
                 * 原样输出，不做转义：这段 HTML 本来就是服务端要打印到页面上的，
                 * 转义会把链接、按钮、表单全变成纯文本。它也不是新的信任边界 ——
                 * 能进这里的只有后台已登录且通过权限校验的代码。
                 */
                echo $wy_notice_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
            <?php else : ?>
                <p class="wy-msg__empty">暂时没有需要处理的通知。</p>
            <?php endif; ?>
        </div>

        <footer class="wy-msg__foot">
            <span class="wy-msg__hint">这些提示原本会显示在每个页面顶部</span>
            <button type="button" class="wy-msg__link" data-wy-msg-close>收起</button>
        </footer>
    </div>
</div>
