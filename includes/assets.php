<?php
/**
 * 后台资源加载。只在需要的页面上加载，不污染其它后台页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 注册设计令牌。
 *
 * 全系列样式的公共底座，必须**最先**加载：tokens.css 把全部取值
 * （配色 / 语义色 / 间距 / 圆角 / 阴影 / 动效 / 层级）声明在 :root 上，
 * 其余样式一律 var() 引用，不再各写一套字面量。
 *
 * 注意顺序是**依赖关系**而不是调用顺序：下面每个样式都把
 * `wanyesea-ui-tokens` 写进 deps，WordPress 就保证令牌排在它们前面。
 *
 * ⚠️ 这里**只注册 tokens**，不再顺手注册 states。
 * 原因见 wanyesea_ui_states_force_last()：WP_Dependencies::add() 对
 * 已注册的句柄直接 `return false`，deps 永远不会被更新。抢先注册一个
 * deps 为空的 states 句柄，等于把它后来的依赖链焊死 —— 这正是 1.6.2
 * 「states.css 压不住组件常态」的根因之一。
 *
 * @return void
 */
function wanyesea_ui_enqueue_tokens()
{
    wp_register_style(
        'wanyesea-ui-tokens',
        WANYESEA_UI_URL . '/assets/css/tokens.css',
        array(),
        wanyesea_ui_asset_ver('assets/css/tokens.css')
    );
}

/**
 * 加载公共原子组件层（ui-kit.css）。
 *
 * admin-card.css 只提供页面骨架（页头 / 字段行 / 漏斗 / 粘底条），而附属插件
 * 真正缺的原子件 —— 语义胶囊、等宽标签、表格、通知条、空态、步骤条、对话框、
 * 骨架屏 —— 公共层此前一个都没有，于是五家各自造了一遍（胶囊 5 套、表格 3 套、
 * 空态 4 套…），且三家 CSS 引用 --wy-c-* 的次数是 0，改主色 / 切深色时原地不动。
 * 这一层把它们收编，全部改走令牌，深色不写第二份副本。
 *
 * 位置：**页面自有样式之前**。附属插件自己的 admin.css 仍能覆写它，
 * 收编不等于夺权。
 *
 * @param array $deps 额外 style 依赖。
 * @return void
 */
function wanyesea_ui_enqueue_kit($deps = array())
{
    if (!is_array($deps)) {
        $deps = array();
    }

    $deps[] = 'wanyesea-ui-tokens';
    $deps   = array_values(array_unique($deps));

    wp_enqueue_style(
        'wanyesea-ui-kit',
        WANYESEA_UI_URL . '/assets/css/ui-kit.css',
        $deps,
        wanyesea_ui_asset_ver('assets/css/ui-kit.css')
    );
}

/**
 * 让 states.css 真的排在最后。
 *
 * 背景（1.6.3 修复）
 * ---------------------------------------------------------------------
 * 1.6.2 里两处都写成：
 *
 *     wp_enqueue_style( 'wanyesea-ui-states', '', $loaded, $ver );
 *
 * src 是空的。看 wp_enqueue_style() 的实现：
 *
 *     if ( $src ) { $wp_styles->add( $_handle[0], $src, $deps, $ver, $media ); }
 *     $wp_styles->enqueue( $handle );
 *
 * add() 根本不会被调用，**$deps 被静默丢弃**。而 WP_Dependencies::add()
 * 对已注册句柄是 `return false` —— 也就是说事后补上 src 也补不回依赖。
 * 结果 states.css 的位置只能靠「谁先入队」，附属插件在自己
 * admin_enqueue_scripts 里晚一步 enqueue 自己的 admin.css，就能盖掉五态。
 * 表现就是「改了 states.css 看不出效果」。
 *
 * 做法
 * ---------------------------------------------------------------------
 * states 在 queue 的末尾只保证「不早于此刻」，不保证「不早于之后入队的」。
 * 所以这里分两步：
 *   1. 入队时立刻把当前队列里所有已注册句柄登记为它的前置依赖；
 *   2. 再由下面那个**在插件启动时就注册好**的 9999 优先级回调复查一次，
 *      兜住「附属插件在自己的 admin_enqueue_scripts 回调里晚一步入队样式」。
 * 顺序从此由依赖图保证，与调用先后无关。
 *
 * ⚠️ 第 2 步为什么不能在函数里 `add_action`：
 * WP_Hook::apply_filters() 在循环开始前就把优先级列表**拷贝**了一份：
 *     $this->iterations[ $nesting_level ] = $this->priorities;   // 数组是值类型
 *     do { ... } while ( false !== next( $this->iterations[ $nesting_level ] ) );
 * 循环期间新加的优先级只进 $this->priorities，不进已拷贝的 iterations ——
 * **不会被访问到**。而本函数正是从优先级 10 的回调里被调用的，
 * 所以「在这里 add_action(9999)」等于注册了一个永不执行的回调。
 *
 * @return void
 */
function wanyesea_ui_enqueue_states()
{
    $handle = 'wanyesea-ui-states';

    if (!wp_style_is($handle, 'registered')) {
        wp_register_style(
            $handle,
            WANYESEA_UI_URL . '/assets/css/states.css',
            array(),
            wanyesea_ui_asset_ver('assets/css/states.css')
        );
    }

    wp_enqueue_style($handle);
    wanyesea_ui_states_force_last();
}

/**
 * 把此刻样式队列里除自身外、且**已注册**的句柄，全部登记为 states.css 的前置依赖。
 *
 * 直接改写 _WP_Dependency::$deps 是这里唯一可行的办法：
 * add() 不会更新已注册句柄，wp_enqueue_style() 又不接受 deps 增量，
 * 而依赖图恰恰是 WP 决定输出顺序的依据。
 *
 * @return void
 */
function wanyesea_ui_states_force_last()
{
    $handle = 'wanyesea-ui-states';
    $styles = wp_styles();

    // 本页没加载 states（不是本插件的页面）→ 直接退出，不做任何事
    if (empty($styles->registered[$handle])) {
        return;
    }

    $deps = array();

    foreach ((array) $styles->queue as $queued) {
        // 跳过自己（否则构成自依赖）；未注册的句柄不能当依赖，会让 do_items 落空
        if ($queued === $handle || !isset($styles->registered[$queued])) {
            continue;
        }
        $deps[] = $queued;
    }

    $deps = array_values(array_unique($deps));

    if ($deps !== (array) $styles->registered[$handle]->deps) {
        $styles->registered[$handle]->deps = $deps;
    }
}

/*
 * 必须在**文件加载时**注册，不能等入队时再 add_action —— 理由见
 * wanyesea_ui_enqueue_states() 的注释。这里 9999 优先级在
 * admin_enqueue_scripts 上跑得很晚，附属插件自己的入队基本都已发生。
 * 非本插件的页面会因句柄未注册而立刻返回，代价只有一次 isset。
 */
add_action('admin_enqueue_scripts', 'wanyesea_ui_states_force_last', 9999);

/**
 * 注册并加载后台样式脚本。
 *
 * 两类页面需要资源：
 * 1. 卡片式侧边栏生效时的任意后台页（侧边栏本体）；
 * 2. 二级菜单面板页 —— 即使侧边栏被临时关掉也要加载，它是本插件自己的页面，
 *    没有样式就是一张白底裸页。
 *
 * 设置页额外加载 settings.css + settings.js。它不再依赖 sidebar.css：
 * 侧边栏实时预览已移除，设置页不再复用 .wy-sb__* 组件类，配色变量由
 * tokens.css 统一供给。
 *
 * ui-kit.css（公共原子组件层）先于上面这些页面自有样式加载：
 * 附属插件缺的胶囊 / 标签 / 表格 / 通知条 / 空态 / 步骤条 / 对话框都收编在它里面，
 * 页面自有规则仍能覆写。
 *
 * states.css 排在**最后**：它统一了 hover / press / disabled / loading 五态，
 * 选择器基本都带状态伪类、优先级高于各组件的常态规则，放最后才能保证
 * 一套口径压过四个进度不一的界面，而不必到处写 !important。
 */
function wanyesea_ui_enqueue_assets()
{
    $base     = WANYESEA_UI_URL;
    $active   = wanyesea_ui_is_active();
    $panel    = wanyesea_ui_is_panel_page();
    $dash     = function_exists('wanyesea_ui_is_dashboard_page') && wanyesea_ui_is_dashboard_page();
    $settings = wanyesea_ui_is_settings_page();

    if (!$active && !$panel && !$dash && !$settings) {
        return;
    }

    wanyesea_ui_enqueue_tokens();

    // 公共原子组件层先于页面自有样式，页面自有规则仍可覆写它
    wanyesea_ui_enqueue_kit();

    // 侧边栏本体 / 面板页 / 仪表盘才需要 sidebar.css；设置页单独走 settings.css
    if ($active || $panel || $dash) {
        wp_enqueue_style(
            'wanyesea-ui-sidebar',
            $base . '/assets/css/sidebar.css',
            array('dashicons', 'wanyesea-ui-tokens'),
            wanyesea_ui_asset_ver('assets/css/sidebar.css')
        );
    }

    if ($dash) {
        wp_enqueue_style(
            'wanyesea-ui-dashboard',
            $base . '/assets/css/dashboard.css',
            array('dashicons', 'wanyesea-ui-sidebar'),
            wanyesea_ui_asset_ver('assets/css/dashboard.css')
        );
    }

    /*
     * 顶栏消息中心：按钮在顶栏、面板在 body 末尾，两段样式同一个文件。
     *
     * 依赖 tokens 但不依赖 sidebar.css —— 面板本身不引用 `.wy-sb__*` 那套组件，
     * 关掉卡片式侧边栏时它也该能独立工作。
     *
     * 这里**刻意不用** wanyesea_ui_notices_enabled()：那个判定含
     * `is_admin_bar_showing()`，而它在入队时与渲染时的取值不保证一致
     * （用户可以在个人资料里关掉工具栏，核心在 `_wp_admin_bar_init` 之前后各读一次）。
     * 一旦两边错开，就会出现「面板渲染了、样式没加载」的白板。
     * 多加载一个 css / 一个 js 的代价远小于白板，所以这里只判「开关」。
     *
     * 但仍要求外壳本身启用（`$active`）：外壳关掉时通知中心不渲染，
     * 没必要把样式和脚本也塞给页面。
     */
    if ($active && wanyesea_ui_opt_bool('notices')) {
        wp_enqueue_style(
            'wanyesea-ui-notices',
            $base . '/assets/css/notices.css',
            array('wanyesea-ui-tokens'),
            wanyesea_ui_asset_ver('assets/css/notices.css')
        );

        wp_enqueue_script(
            'wanyesea-ui-notices',
            $base . '/assets/js/notices.js',
            array(),
            wanyesea_ui_asset_ver('assets/js/notices.js'),
            true
        );
    }

    if ($settings) {
        wp_enqueue_style(
            'wanyesea-ui-settings',
            $base . '/assets/css/settings.css',
            array('wanyesea-ui-tokens'),
            wanyesea_ui_asset_ver('assets/css/settings.css')
        );

        wp_enqueue_script(
            'wanyesea-ui-settings',
            $base . '/assets/js/settings.js',
            array(),
            wanyesea_ui_asset_ver('assets/js/settings.js'),
            true
        );
    }

    // 统一交互状态：press / disabled / loading / 骨架屏
    // 依赖不在这里传 —— 见 wanyesea_ui_states_force_last() 的说明
    wanyesea_ui_enqueue_states();

    wp_enqueue_script(
        'wanyesea-ui-sidebar',
        $base . '/assets/js/sidebar.js',
        array(),
        wanyesea_ui_asset_ver('assets/js/sidebar.js'),
        true
    );

    wp_localize_script('wanyesea-ui-sidebar', 'WanYeseaUI', array(
        'width'    => max(240, min(420, (int) wanyesea_ui_opt('width', 300))),
        'collapsed'=> wanyesea_ui_opt_bool('collapsed') ? 1 : 0,
        'i18n'     => array(
            'fold'   => '折叠侧边栏',
            'unfold' => '展开侧边栏',
            'toggle' => '切换侧边栏',
            'close'  => '关闭',
        ),
    ));
}
add_action('admin_enqueue_scripts', 'wanyesea_ui_enqueue_assets');

/**
 * 深色内容区样式。
 *
 * 单独挂在这里而不是 wanyesea_ui_enqueue_assets() 里，是为了：
 * 1. 依赖 csf / csf_custom_css，保证在子比 CSF 自定义样式**之后**输出，
 *    否则 sortable-content、submessage 等白底规则会被主题 CSS 盖回去。
 * 2. 在 csf_enqueue 再挂一次 —— CSF 样式那时才注册，第二次 enqueue 会补上依赖。
 */
function wanyesea_ui_enqueue_dark()
{
    if (!wanyesea_ui_is_active() || wanyesea_ui_is_settings_page()) {
        return;
    }

    if ('dark' !== (string) wanyesea_ui_opt('theme', 'auto')) {
        return;
    }

    // 深色中的内容区原生组件也要跟着令牌走（表头底、代码块底、通知条都是同一套值）
    wanyesea_ui_enqueue_tokens();

    $deps = array('wanyesea-ui-tokens', 'wanyesea-ui-sidebar');

    if (wp_style_is('csf_custom_css', 'registered')) {
        $deps[] = 'csf_custom_css';
    } elseif (wp_style_is('csf', 'registered')) {
        $deps[] = 'csf';
    }

    wp_enqueue_style(
        'wanyesea-ui-dark',
        WANYESEA_UI_URL . '/assets/css/dark.css',
        $deps,
        wanyesea_ui_asset_ver('assets/css/dark.css')
    );
}
add_action('admin_enqueue_scripts', 'wanyesea_ui_enqueue_dark', 999);
add_action('csf_enqueue', 'wanyesea_ui_enqueue_dark', 99);

/**
 * 首屏前置脚本：在 <head> 里就把折叠状态挂到 <html> 上，避免侧边栏先宽后窄的闪动。
 */
function wanyesea_ui_print_fold_preload()
{
    if (!wanyesea_ui_is_active()) {
        return;
    }
    ?>
    <script id="wanyesea-ui-preload">
        (function () {
            try {
                if (window.localStorage.getItem('wanyesea-ui-folded') === '1') {
                    document.documentElement.classList.add('wy-sb-folded');
                }
            } catch (e) {}
        })();
    </script>
    <?php
}
add_action('admin_head', 'wanyesea_ui_print_fold_preload', 1);
