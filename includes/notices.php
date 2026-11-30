<?php
/**
 * 后台通知中心：把每个页面顶部的 `admin_notices` 收进顶栏的「消息」按钮。
 *
 * 为什么不用 JS 搬 DOM
 * ---------------------------------------------------------------------
 * 通知条是服务端直接 echo 到 `#wpbody-content` 里的。等 JS 再去搬，页面会先
 * 亮出一排提示条、再「啪」地消失（脚本在 footer，晚于首屏）。所以这里在
 * `admin_notices` 上开一层输出缓冲，把整段 HTML 截下来 —— 页面从此一条都不显示，
 * 改由顶栏的「消息」按钮统一呈现。
 *
 * 时机
 * ---------------------------------------------------------------------
 * 顶栏在 `in_admin_header`（优先级 0）就渲染完了，**早于** `admin_notices`。因此：
 * - 按钮在 `admin_bar_menu` 里无条件注册（那时还不知道有几条）；
 * - 面板与角标数字在 `admin_footer` 输出，那时缓冲早已关闭、条数已确定。
 *
 * 兜底
 * ---------------------------------------------------------------------
 * 缓冲一旦开着，最怕的是「忘了关」—— 整页都会被吞掉。所以：
 * - 正常关闭点：`all_admin_notices` 的 PHP_INT_MAX（核心在 admin-header.php 里
 *   紧接 `admin_notices` 之后无条件触发）；
 * - 保险丝：`admin_print_footer_scripts` 里再查一次，若还开着就关掉，
 *   **并把内容原样吐回页面** —— 宁可多一条提示条，也不能让提示凭空消失。
 *
 * 开关
 * ---------------------------------------------------------------------
 * 设置页「顶栏消息中心」关掉后，本文件所有钩子都直接返回，行为与原生完全一致。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 通知中心是否启用。
 *
 * 三个条件缺一不可：
 * 1. 外壳本身启用（`wanyesea_ui_is_active()` 已含总开关与 ajax 判定）；
 * 2. 设置页开着「顶栏消息中心」；
 * 3. 顶栏真的在显示 —— 用户在个人资料里关掉了工具栏时，收走通知等于让它消失。
 *
 * @return bool
 */
function wanyesea_ui_notices_enabled()
{
    if (!wanyesea_ui_is_active()) {
        return false;
    }

    if (!wanyesea_ui_opt_bool('notices')) {
        return false;
    }

    if (!is_admin_bar_showing()) {
        return false;
    }

    /**
     * 过滤通知中心的启用状态。某个页面想单独关掉，在这里按当前页判断即可。
     *
     * @param bool $enabled
     */
    return (bool) apply_filters('wanyesea_ui_notices_enabled', true);
}

/**
 * 开始捕获：在 `admin_notices` / `all_admin_notices` 的最前面开缓冲。
 *
 * 两个钩子都要挂，但只有第一次真正开缓冲（靠 `$GLOBALS` 里的层级标记判重）。
 * 核心在 admin-header.php 里是 `admin_notices` 紧接着 `all_admin_notices`，
 * 中间没有其它输出，所以一层缓冲就能把两边的内容一起收下。
 *
 * @return void
 */
function wanyesea_ui_notices_capture_start()
{
    if (!wanyesea_ui_notices_enabled()) {
        return;
    }

    if (isset($GLOBALS['wanyesea_ui_notice_level'])) {
        return;
    }

    // 记下开缓冲**之前**的层级：关闭时要精确弹回到这一层
    $GLOBALS['wanyesea_ui_notice_level'] = ob_get_level();
    ob_start();
}
add_action('admin_notices', 'wanyesea_ui_notices_capture_start', -9999);
add_action('all_admin_notices', 'wanyesea_ui_notices_capture_start', -9999);

/**
 * 结束捕获：把缓冲内容取出来存到 `$GLOBALS['wanyesea_ui_notice_html']`。
 *
 * 可以重复调用（第二次直接返回）。弹出缓冲时用 `while` 而不是只弹一层：
 * 万一某个插件在自己的通知回调里 `ob_start()` 了却没关，只弹一层会弹到它那层，
 * 我们的缓冲就永久留在栈里 —— 后续所有输出都被吞，页面变成空白。
 *
 * @return void
 */
function wanyesea_ui_notices_capture_end()
{
    if (!isset($GLOBALS['wanyesea_ui_notice_level'])) {
        return;
    }

    $level = (int) $GLOBALS['wanyesea_ui_notice_level'];
    unset($GLOBALS['wanyesea_ui_notice_level']);

    $html = '';

    // 内层缓冲（插件遗留的）先结束，内容拼在最前面，保持原始顺序
    while (ob_get_level() > $level) {
        $chunk = ob_get_clean();

        if (is_string($chunk)) {
            $html = $chunk . $html;
        }
    }

    $html = trim($html);

    if ($html !== '') {
        $GLOBALS['wanyesea_ui_notice_html'] = $html;
    }
}
add_action('all_admin_notices', 'wanyesea_ui_notices_capture_end', PHP_INT_MAX);

/**
 * 保险丝：跑完 footer 缓冲还开着，说明 `admin_footer` 没被触发
 * （非标准 admin 页面，面板没渲染）。这时把内容原样吐回页面 ——
 * 没有面板能承载它，就绝不能让提示消失。
 *
 * 正常路径下这里恒为空操作：面板渲染时已经关过缓冲。
 *
 * @return void
 */
function wanyesea_ui_notices_capture_fallback()
{
    if (!isset($GLOBALS['wanyesea_ui_notice_level'])) {
        return;
    }

    wanyesea_ui_notices_capture_end();

    if (!empty($GLOBALS['wanyesea_ui_notice_html'])) {
        echo $GLOBALS['wanyesea_ui_notice_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 原文回吐，内容本就要输出到页面
        unset($GLOBALS['wanyesea_ui_notice_html']);
    }
}
add_action('admin_print_footer_scripts', 'wanyesea_ui_notices_capture_fallback', -9999);

/**
 * 给每条通知的 class 补一个 `inline`。
 *
 * 这一条是整套方案能不能成立的关键。
 *
 * `wp-admin/js/common.js` 在 DOM ready 时有一句：
 *
 *     $( 'div.updated, div.error, div.notice' )
 *         .not( '.inline, .below-h2' )
 *         .insertAfter( $headerEnd );
 *
 * 也就是**所有通知都会被搬**到 `.wp-header-end` 后面（没有这个锚点时搬到
 * 内容区第一个 h1 / h2 后面）。我们的面板在 body 末尾，同样会被扫到 ——
 * 不处理的话，页面一加载完，面板里的通知就被搬回正文，面板空掉、
 * 页面上又冒出一排提示条，等于白做。
 *
 * `.inline` 正是核心给这个场景留的例外（`.below-h2` 是它的历史别名，
 * 核心注释里写明「不要再用」）。补上之后：
 * - 搬运逻辑跳过它；
 * - `makeNoticesDismissible()` 仍然认得 `.notice.is-dismissible`，原生关闭按钮照常可用。
 *
 * 只加在**面板里**那一份（`wanyesea_ui_notices_html()` 返回的原文不动），
 * 保险丝把内容吐回页面时行为与原生完全一致。
 *
 * @param string $html 通知 HTML。
 * @return string
 */
function wanyesea_ui_notices_mark_inline($html)
{
    if ($html === '') {
        return '';
    }

    $names = array('notice', 'updated', 'error', 'update-nag');

    $marked = preg_replace_callback(
        '/<div\b([^>]*?)class\s*=\s*(["\'])(.*?)\2([^>]*)>/is',
        static function ($m) use ($names) {
            $tokens = preg_split('/\s+/', trim($m[3]));

            // 不是通知元素，原样放回
            if (!$tokens || !array_intersect($tokens, $names)) {
                return $m[0];
            }

            // 已经是 inline 了，别重复加
            if (in_array('inline', $tokens, true)) {
                return $m[0];
            }

            return '<div' . $m[1] . 'class=' . $m[2] . trim($m[3] . ' inline') . $m[2] . $m[4] . '>';
        },
        $html
    );

    return (string) $marked;
}

/**
 * 已捕获的通知 HTML（没有则空串）。
 *
 * @return string
 */
function wanyesea_ui_notices_html()
{
    if (!isset($GLOBALS['wanyesea_ui_notice_html'])) {
        return '';
    }

    return (string) $GLOBALS['wanyesea_ui_notice_html'];
}

/**
 * 数一数有几条通知。
 *
 * 只认 class 属性里的**独立单词**：`notice-dismiss` 里虽然含 "notice"，
 * 但分词后是 `notice-dismiss`，不会被误计。
 *
 * 有内容却一条都认不出来（少数插件直接输出纯文本）时按 1 条算 ——
 * 角标少一个数字是小事，让用户以为「没有消息」是大事。
 *
 * @param string $html 捕获到的 HTML。
 * @return int
 */
function wanyesea_ui_notices_count($html)
{
    if ($html === '') {
        return 0;
    }

    $count = 0;
    $names = array('notice', 'updated', 'error', 'update-nag');

    if (preg_match_all('/\bclass\s*=\s*(["\'])(.*?)\1/is', $html, $matches)) {
        foreach ($matches[2] as $classes) {
            $tokens = preg_split('/\s+/', trim($classes));

            if ($tokens && array_intersect($tokens, $names)) {
                $count++;
            }
        }
    }

    return $count > 0 ? $count : 1;
}

/**
 * 通知指纹：用来判断「这批提示我是不是已经看过了」。
 *
 * 取**纯文本**而不是整段 HTML —— 通知里普遍带 nonce（dismiss 按钮、表单），
 * nonce 每次刷新都变，用 HTML 算指纹会导致角标永远亮着。
 * 文字变了（「2 个订单待发货」→「3 个」）才重新算未读，这正是想要的。
 *
 * @param string $html 捕获到的 HTML。
 * @return string
 */
function wanyesea_ui_notices_sig($html)
{
    if ($html === '') {
        return '';
    }

    $text = wp_strip_all_tags($html);
    $text = preg_replace('/\s+/u', ' ', $text);

    return md5(trim((string) $text));
}

/**
 * 顶栏「消息」按钮。
 *
 * 挂在 `top-secondary` 下、优先级 -1，排在个人菜单之前（个人菜单是 0）。
 * 节点必须同时登记进 toolbar.php 的保留名单，否则会被精简顶栏的钩子删掉。
 *
 * 图标用内联 SVG 而不是 dashicons：颜色天然跟随 currentColor，深浅两套
 * 不用各写一遍，也不用跟核心的 `#wpadminbar .ab-icon:before` 抢优先级。
 *
 * @param WP_Admin_Bar $bar
 * @return void
 */
function wanyesea_ui_render_notices_button($bar)
{
    if (!is_object($bar) || !method_exists($bar, 'add_node')) {
        return;
    }

    if (!wanyesea_ui_notices_enabled()) {
        return;
    }

    $bell = '<svg class="wy-msg__svg" viewBox="0 0 24 24" width="17" height="17" fill="none"'
        . ' stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"'
        . ' aria-hidden="true" focusable="false">'
        . '<path d="M18 8a6 6 0 1 0-12 0c0 6-2 7-2 7h16s-2-1-2-7"/>'
        . '<path d="M10.3 20a2 2 0 0 0 3.4 0"/>'
        . '</svg>';

    $title = '<button type="button" class="wy-msg__btn" data-wy-msg-btn'
        . ' aria-haspopup="true" aria-expanded="false" aria-controls="wy-msg">'
        . '<span class="wy-msg__ico" aria-hidden="true">' . $bell . '</span>'
        . '<span class="wy-msg__badge" data-wy-msg-badge hidden></span>'
        . '<span class="screen-reader-text">消息</span>'
        . '</button>';

    $bar->add_node(array(
        'id'       => 'wanyesea-ui-msg',
        'title'    => $title,
        // href 留空 → 核心渲染成 <div class="ab-item ab-empty-item">，
        // 不是链接、不会跳转，正好当按钮的容器
        'href'     => false,
        'parent'   => 'top-secondary',
        'priority' => -1,
        'meta'     => array(
            'class' => 'wy-ab-msg',
        ),
    ));
}
add_action('admin_bar_menu', 'wanyesea_ui_render_notices_button', 999);

/**
 * 通知面板：输出在 `admin_footer`，挂在 `<body>` 末尾。
 *
 * 为什么不塞进顶栏节点里
 * ---------------------------------------------------------------------
 * 1. `#wpadminbar` 下有一大堆带 id 的核心选择器（`#wpadminbar .ab-item`
 *    `#wpadminbar div` …），特异性压过普通类名，面板会被拆得七零八落；
 * 2. 通知 HTML 里可能带 `<script>`。塞进顶栏等于把它的执行时机提前到
 *    `in_admin_header` 之后 —— 那时 jQuery 还没加载，脚本必炸。放 footer
 *    与它原本的位置（`#wpbody-content`）时机基本一致，最安全；
 * 3. 面板里的 `.notice.is-dismissible` 仍能被 common.js 的 DOM ready 回调
 *    找到（footer 输出早于 ready），原生「关闭」按钮照常可用。
 *
 * @return void
 */
function wanyesea_ui_render_notices_panel()
{
    if (!wanyesea_ui_notices_enabled()) {
        return;
    }

    // 正常路径下这里已经是空操作（all_admin_notices 早就关过缓冲）；
    // 非标准页面上则是唯一能及时关掉缓冲的地方
    wanyesea_ui_notices_capture_end();

    $html  = wanyesea_ui_notices_html();
    $count = wanyesea_ui_notices_count($html);
    $sig   = wanyesea_ui_notices_sig($html);

    // 进面板的这一份必须带 .inline，否则会被 common.js 搬回正文（见函数注释）
    $html = wanyesea_ui_notices_mark_inline($html);

    // 与侧边栏 / 二级菜单同一套「主题目录可覆盖」约定
    $template = locate_template(array('wanyesea-ui/notices.php'));
    if (!$template) {
        $template = WANYESEA_UI_PATH . 'templates/notices.php';
    }

    include $template;
}
add_action('admin_footer', 'wanyesea_ui_render_notices_panel', 1);
