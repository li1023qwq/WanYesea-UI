<?php
/**
 * 菜单归类子页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

$wy_dots = array(
    'plugins' => '#3b82f6',
    'theme'   => '#10b981',
    'others'  => '#8b5cf6',
    'system'  => '#8a8a82',
);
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
<form method="post" action="options.php" class="wy-set__form" id="wy-set-form">
    <?php settings_fields('wanyesea_ui_group'); ?>
    <input type="hidden" name="wanyesea_ui_section" value="classification">

    <div class="wy-set__main">
        <section class="wy-set__card">
            <header class="wy-set__cardhead">
                <h2 class="wy-set__cardtitle">菜单归类</h2>
                <p class="wy-set__carddesc">
                    列出当前后台全部一级菜单及归类结果。<b>选择“自动”即清除手动指定。</b>
                    自动规则会识别 WanYesea、子比主题、已安装第三方插件与 WordPress 系统菜单。
                </p>
            </header>

            <div class="wy-set__cardbody wy-set__cardbody--flush">
                <div class="wy-set__filterbar">
                    <span class="wy-set__filtericon" aria-hidden="true"></span>
                    <input type="search" data-wy-filter placeholder="筛选菜单或 slug…" autocomplete="off" aria-label="筛选菜单">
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
                                    <tr data-wy-row data-wy-norm="<?php echo esc_attr($wy_norm); ?>" data-wy-blob="<?php echo esc_attr(function_exists('mb_strtolower') ? mb_strtolower($wy_blob, 'UTF-8') : strtolower($wy_blob)); ?>">
                                        <td class="wy-set__td-menu"><b><?php echo esc_html($wy_row['title']); ?></b></td>
                                        <td class="wy-set__td-slug"><code><?php echo esc_html($wy_row['slug']); ?></code></td>
                                        <td class="wy-set__td-auto"><span class="wy-set__tag" style="--wy-tag:<?php echo esc_attr($wy_dot); ?>"><?php echo esc_html(isset($labels[$wy_auto]) ? $labels[$wy_auto] : $wy_auto); ?></span></td>
                                        <td class="wy-set__td-set">
                                            <select class="wy-set__select" name="wanyesea_ui[overrides][<?php echo esc_attr($wy_norm); ?>]" aria-label="<?php echo esc_attr($wy_row['title']); ?> 的分组">
                                                <option value="">自动</option>
                                                <?php foreach ($order as $wy_key) : ?>
                                                    <option value="<?php echo esc_attr($wy_key); ?>" <?php selected($wy_current, $wy_key); ?>><?php echo esc_html($labels[$wy_key]); ?></option>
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
    </div>

    <div class="wy-set__foot">
        <button type="submit" class="button button-primary button-hero">保存菜单归类</button>
        <span class="wy-set__footnote">未指定的菜单会继续按自动规则归类。</span>
    </div>
</form>
