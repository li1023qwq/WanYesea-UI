<?php
/**
 * 顶部工具栏改造：折叠按钮（左）· 二级菜单（中）· 个人菜单（右）。
 *
 * 做法是**改造原生 `#wpadminbar`，而不是替换它**：
 * - 保留 WordPress 的工具栏机制（`is_admin_bar_showing()`、节点 API、用户菜单下拉全部照常）；
 * - 移除其余节点，只留折叠按钮、二级菜单与用户菜单；
 * - 用 CSS 把它从「整屏宽」改成「从侧边栏右侧开始」，这样侧边栏可以占满整个左侧高度。
 *
 * 布局由 sidebar.css 的 flex 排：左 `wanyesea-ui-fold`、中 `wanyesea-ui-subnav`、
 * 右 `top-secondary › my-account`。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 精简工具栏：只保留折叠按钮、二级菜单与用户菜单。
 *
 * 注意这里的保留逻辑分两层，缺一不可：
 * - `$keep`      —— 只保节点**自身**（容器节点用，子项该删还是要删）；
 * - `$keep_tree` —— 保节点**及其整棵子树**（用户菜单用）。
 *
 * 早期版本只有 `$keep`，把 `my-account` 列进去就以为完事了。但 WordPress 的
 * 用户菜单是三层结构：`my-account` › `user-actions` › `user-info` / `edit-profile`
 * / `logout`，子节点 id 各不相同、全都不在名单里，于是被逐个 `remove_node()` 删掉 ——
 * 顶栏上头像和昵称还在，鼠标悬停时下拉却是空的。
 *
 * @param WP_Admin_Bar $bar
 */
function wanyesea_ui_trim_admin_bar($bar)
{
    if (!wanyesea_ui_is_active()) {
        return;
    }

    /**
     * 需要保留的工具栏节点（只保自身）。
     *
     * 默认只留用户菜单、折叠按钮与二级菜单。某个插件确实需要它的工具栏入口时，
     * 用这个 filter 把节点 id 加回来，不要改插件本体。
     *
     * @param array $keep
     */
    $keep = apply_filters('wanyesea_ui_adminbar_keep', array(
        'root-default',
        'top-secondary',
        'my-account',
        // 顶栏最左的折叠 / 抽屉按钮（sidebar.php 创建）
        'wanyesea-ui-fold',
        // 顶栏中间的二级菜单（subnav.php 创建）。它注册在优先级 1000、
        // 比这里的 9999 早，所以名单里必须有它，否则刚注册就被删掉。
        'wanyesea-ui-subnav',
        // 顶栏右侧的「消息」按钮（notices.php 创建）。同样注册得更早（999）。
        'wanyesea-ui-msg',
    ));

    /**
     * 需要连同整棵子树一起保留的节点。
     *
     * `my-account` 的「个人信息 / 退出登录」等选项是它的后代节点，
     * 只保父节点的话悬停下拉就是空的，所以这里按子树保留。
     *
     * @param array $keep_tree
     */
    $keep_tree = apply_filters('wanyesea_ui_adminbar_keep_tree', array('my-account'));

    $nodes   = (array) $bar->get_nodes();
    $parents = array();

    foreach ($nodes as $id => $node) {
        $parents[$id] = isset($node->parent) ? $node->parent : false;
    }

    foreach ($nodes as $id => $node) {
        if (in_array($id, $keep, true)) {
            continue;
        }

        if (wanyesea_ui_adminbar_in_kept_tree($id, $parents, $keep_tree)) {
            continue;
        }

        $bar->remove_node($id);
    }

    // 去掉「你好，」前缀，包一层芯片结构，并补上个人菜单快捷项
    wanyesea_ui_polish_account_menu($bar);
}
add_action('admin_bar_menu', 'wanyesea_ui_trim_admin_bar', 9999);

/**
 * 判断某个工具栏节点是否挂在「整棵子树保留」的节点之下。
 *
 * 沿父链逐级向上找，只要祖先里出现 `$keep_tree` 中的 id 就算命中。
 *
 * @param string $id
 * @param array  $parents   ['子节点 id' => '父节点 id']
 * @param array  $keep_tree
 * @return bool
 */
function wanyesea_ui_adminbar_in_kept_tree($id, $parents, $keep_tree)
{
    $parent = isset($parents[$id]) ? $parents[$id] : false;

    // 带上次数上限的防御性写法：万一父链成环也不会死循环
    for ($i = 0; $parent && $i < 100; $i++) {
        if (in_array($parent, $keep_tree, true)) {
            return true;
        }

        $parent = isset($parents[$parent]) ? $parents[$parent] : false;
    }

    return false;
}

/**
 * 打磨个人菜单：去问候语、芯片外壳、下拉补「仪表盘 / 查看站点」。
 *
 * `WP_Admin_Bar::get_node()` 返回的是节点**副本**（核心内部 `return clone $node`），
 * 所以不能拿到对象直接改 `->title` —— 改了也只是改副本，页面上没有任何变化。
 * 必须用 `add_node()` 同名覆盖：`add_node()` 对已存在的 id 会保留未提供的字段，
 * 因此标题只传 `id` 与 `title`，`href`、`meta`、`parent` 都原样留着。
 *
 * @param WP_Admin_Bar $bar
 */
function wanyesea_ui_polish_account_menu($bar)
{
    $account = $bar->get_node('my-account');

    if (!$account || empty($account->title)) {
        return;
    }

    $title = wanyesea_ui_strip_howdy($account->title);

    // 包一层芯片结构，方便 CSS 排成「头像 + 昵称 + 小箭头」
    if (strpos($title, 'wy-account') === false) {
        $title = '<span class="wy-account">' . $title
            . '<span class="wy-account__chev" aria-hidden="true"></span></span>';
    }

    $bar->add_node(array(
        'id'    => 'my-account',
        'title' => $title,
    ));

    // 顶栏只留个人菜单入口后，把「仪表盘 / 查看站点」补进下拉，避免少常用入口
    wanyesea_ui_enrich_account_dropdown($bar);
}

/**
 * 在个人菜单下拉里补「仪表盘」「查看站点」，并保证它们排在「退出」之前。
 *
 * @param WP_Admin_Bar $bar
 */
function wanyesea_ui_enrich_account_dropdown($bar)
{
    if (!is_object($bar) || !method_exists($bar, 'add_node')) {
        return;
    }

    // 没有 user-actions 分组就别硬挂 —— 极少数环境可能改过用户菜单结构
    if (!$bar->get_node('user-actions')) {
        return;
    }

    $logout = $bar->get_node('logout');
    if ($logout) {
        $bar->remove_node('logout');
    }

    if (!$bar->get_node('wanyesea-ui-dashboard')) {
        $bar->add_node(array(
            'id'     => 'wanyesea-ui-dashboard',
            'parent' => 'user-actions',
            'title'  => '仪表盘',
            'href'   => function_exists('wanyesea_ui_dashboard_url') ? wanyesea_ui_dashboard_url() : admin_url(),
            'meta'   => array(
                'class' => 'wy-ab-quick',
            ),
        ));
    }

    if (!$bar->get_node('wanyesea-ui-view-site')) {
        $bar->add_node(array(
            'id'     => 'wanyesea-ui-view-site',
            'parent' => 'user-actions',
            'title'  => '查看站点',
            'href'   => home_url('/'),
            'meta'   => array(
                'class'  => 'wy-ab-quick',
                'target' => '_blank',
                'rel'    => 'noopener noreferrer',
            ),
        ));
    }

    if ($logout) {
        $bar->add_node(array(
            'id'     => $logout->id,
            'title'  => $logout->title,
            'parent' => $logout->parent,
            'href'   => $logout->href,
            'meta'   => isset($logout->meta) ? (array) $logout->meta : array(),
        ));
    }
}

/**
 * 去掉用户菜单标题里的问候语前缀。
 *
 * WordPress 原文是 `Howdy, %s`，中文包是「你好，%s」。
 *
 * @param string $title
 * @return string
 */
function wanyesea_ui_strip_howdy($title)
{
    $stripped = preg_replace(
        '/^\s*(?:Howdy|你好|您好|嗨|Hi)\s*[，,、:：]?\s*/u',
        '',
        (string) $title
    );

    return $stripped !== '' ? $stripped : (string) $title;
}
