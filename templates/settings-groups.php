<?php
/**
 * 分组管理子页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<form method="post" action="options.php" class="wy-set__form" id="wy-set-form">
    <?php settings_fields('wanyesea_ui_group'); ?>
    <input type="hidden" name="wanyesea_ui_section" value="groups">

    <div class="wy-set__main">
        <section class="wy-set__card">
            <header class="wy-set__cardhead">
                <h2 class="wy-set__cardtitle">分组管理</h2>
                <p class="wy-set__carddesc">分组名称是固定产品文案，不能修改；可调整显示顺序。</p>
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
                        <span class="wy-set__fdesc">从上到下就是侧边栏内分组的先后。用 ↑ ↓ 调整后保存。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <ul class="wy-set__sort" data-wy-sort>
                            <?php foreach ($order as $wy_i => $wy_key) : ?>
                                <li class="wy-set__sortitem" data-wy-sortitem="<?php echo esc_attr($wy_key); ?>">
                                    <span class="wy-set__sortgrip" aria-hidden="true"></span>
                                    <span class="wy-set__sortname"><?php echo esc_html($labels[$wy_key]); ?></span>
                                    <span class="wy-set__sorthint"><?php echo esc_html(isset($group_defs[$wy_key]['hint']) ? $group_defs[$wy_key]['hint'] : ''); ?></span>
                                    <span class="wy-set__sortbtns">
                                        <button type="button" class="wy-set__sortbtn" data-wy-up aria-label="上移"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
                                        <button type="button" class="wy-set__sortbtn" data-wy-down aria-label="下移"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
                                    </span>
                                    <input type="hidden" name="wanyesea_ui[order][<?php echo (int) $wy_i; ?>]" value="<?php echo esc_attr($wy_key); ?>">
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <p class="wy-set__fnote">提示：以 WanYesea 系列插件为核心时，把「<?php echo esc_html($labels['plugins']); ?>」放在最前最顺手。</p>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="wy-set__foot">
        <button type="submit" class="button button-primary button-hero">保存分组顺序</button>
        <span class="wy-set__footnote">不会改动其它基础设置或菜单归类。</span>
    </div>
</form>
