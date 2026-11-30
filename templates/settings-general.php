<?php
/**
 * 常规设置子页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<form method="post" action="options.php" class="wy-set__form" id="wy-set-form">
    <?php settings_fields('wanyesea_ui_group'); ?>
    <input type="hidden" name="wanyesea_ui_section" value="general">

    <div class="wy-set__main">
        <section class="wy-set__card">
            <header class="wy-set__cardhead">
                <h2 class="wy-set__cardtitle">基础设置</h2>
                <p class="wy-set__carddesc">开关、配色与侧边栏尺寸。</p>
            </header>

            <div class="wy-set__cardbody">
                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">启用卡片式侧边栏</span>
                        <span class="wy-set__fdesc">用卡片式侧边栏替换 WordPress 原生左侧菜单。关闭后恢复原生菜单，本插件的其它能力仍可用。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <label class="wy-set__switch">
                            <input type="checkbox" name="wanyesea_ui[enabled]" value="1" <?php checked(!empty($opt['enabled'])); ?>>
                            <span class="wy-set__track" aria-hidden="true"></span>
                            <span class="screen-reader-text">启用卡片式侧边栏</span>
                        </label>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">配色</span>
                        <span class="wy-set__fdesc">「跟随」取个人资料的后台配色方案主色；也可固定浅色或深色底。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <div class="wy-set__seg">
                            <label><input type="radio" name="wanyesea_ui[theme]" value="auto" <?php checked($theme, 'auto'); ?>><span>跟随</span></label>
                            <label><input type="radio" name="wanyesea_ui[theme]" value="light" <?php checked($theme, 'light'); ?>><span>浅色</span></label>
                            <label><input type="radio" name="wanyesea_ui[theme]" value="dark" <?php checked($theme, 'dark'); ?>><span>深色</span></label>
                        </div>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">侧边栏宽度</span>
                        <span class="wy-set__fdesc">240 ~ 420 像素，保存后生效。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <div class="wy-set__range">
                            <input type="range" min="240" max="420" step="1" name="wanyesea_ui[width]" value="<?php echo esc_attr((string) $width); ?>" data-wy-widthrange aria-label="侧边栏宽度">
                            <input type="number" min="240" max="420" step="1" value="<?php echo esc_attr((string) $width); ?>" data-wy-widthnum aria-label="侧边栏宽度（像素）">
                            <span class="wy-set__rangeunit">px</span>
                        </div>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">品牌区副标题</span>
                        <span class="wy-set__fdesc">固定产品文案，不可修改。</span>
                    </div>
                    <div class="wy-set__fctrl"><span class="wy-set__static"><?php echo esc_html((string) $opt['brand_sub']); ?></span></div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">显示搜索框</span>
                        <span class="wy-set__fdesc">显示侧边栏顶部的菜单过滤框，快捷键 <code>/</code> 可聚焦。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <label class="wy-set__switch">
                            <input type="checkbox" name="wanyesea_ui[search]" value="1" <?php checked(!empty($opt['search'])); ?>>
                            <span class="wy-set__track" aria-hidden="true"></span><span class="screen-reader-text">显示搜索框</span>
                        </label>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">顶栏二级导航</span>
                        <span class="wy-set__fdesc">在顶部工具栏中间展示当前板块的二级菜单。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <label class="wy-set__switch">
                            <input type="checkbox" name="wanyesea_ui[subnav]" value="1" <?php checked(!empty($opt['subnav'])); ?>>
                            <span class="wy-set__track" aria-hidden="true"></span><span class="screen-reader-text">顶栏二级导航</span>
                        </label>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">顶栏消息中心</span>
                        <span class="wy-set__fdesc">将页面通知收进顶部工具栏右侧的消息按钮。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <label class="wy-set__switch">
                            <input type="checkbox" name="wanyesea_ui[notices]" value="1" <?php checked(!empty($opt['notices'])); ?>>
                            <span class="wy-set__track" aria-hidden="true"></span><span class="screen-reader-text">顶栏消息中心</span>
                        </label>
                    </div>
                </div>

                <div class="wy-set__field">
                    <div class="wy-set__fmeta">
                        <span class="wy-set__fname">显示「<?php echo esc_html($labels['system']); ?>」分组</span>
                        <span class="wy-set__fdesc">关掉后，WordPress 自带菜单不再出现在卡片式侧边栏中。</span>
                    </div>
                    <div class="wy-set__fctrl">
                        <label class="wy-set__switch">
                            <input type="checkbox" name="wanyesea_ui[show_system]" value="1" <?php checked(!empty($opt['show_system'])); ?>>
                            <span class="wy-set__track" aria-hidden="true"></span><span class="screen-reader-text">显示系统分组</span>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <section class="wy-set__card">
            <header class="wy-set__cardhead">
                <h2 class="wy-set__cardtitle">子插件如何接入</h2>
                <p class="wy-set__carddesc">可选，不做也能显示。侧边栏会按 slug 前缀自动识别 WanYesea 系列插件。</p>
            </header>
            <div class="wy-set__cardbody">
                <pre class="wy-set__code">add_action('after_setup_theme', function () {
    if (!function_exists('wanyesea_ui_register_plugin')) {
        return;
    }

    wanyesea_ui_register_plugin(array(
        'slug'        =&gt; 'wanyesea_api',
        'name'        =&gt; 'WanYesea API',
        'description' =&gt; '为微信小程序提供接口。',
        'version'     =&gt; WANYESEA_API_VERSION,
        'icon'        =&gt; 'dashicons-rest-api',
        'order'       =&gt; 20,
        'accent'      =&gt; '#ec4899',
    ));
});</pre>
            </div>
        </section>
    </div>

    <div class="wy-set__foot">
        <button type="submit" class="button button-primary button-hero">保存基础设置</button>
        <span class="wy-set__footnote">保存后立即生效，无需刷新缓存。</span>
    </div>
</form>
