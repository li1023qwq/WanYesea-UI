<?php
/**
 * 顶部导航栏二级菜单模板。
 *
 * 可复制到「主题目录/wanyesea-ui/subnav.php」覆盖。
 *
 * 这里输出的是工具栏节点**内部**的内容。外层还有两层是 WordPress 生成的，别在这里写：
 * - `<li id="wp-admin-bar-wanyesea-ui-subnav" class="wy-ab-subnav">`
 * - `<div class="ab-item ab-empty-item">` ← 由 CSS 做成中间那条导航轨
 *
 * 形态是「混合式」：前几个二级页面横排常驻，放不下的自动收进右侧「更多 ▾」下拉。
 * 具体收几个由 sidebar.js 按真实可用宽度量出来（CSS 算不了），量之前全部铺在
 * `.wy-sub__list` 里 —— 所以禁用 JS 时是「全部横排、放不下就换行」的降级形态，
 * 不会丢菜单。
 *
 * 三块结构，各自在不同断点下生效：
 * - `.wy-sub__board` + `.wy-sub__list` + `.wy-sub__more`  桌面（>782px）的一行横条；
 * - `.wy-sub__trigger`                                    ≤782px 的顶栏按钮；
 * - `.wy-subsheet`                                        ≤782px 点按钮弹出的浮层。
 *
 * 可用变量：
 * - $board array 当前板块的卡片数据（icon / title / raw_title / url / panel_url / accent / group）
 * - $subs  array 要展示的二级菜单项（slug / title / url / active / is_home / desc）
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

// 与侧边栏卡片、二级面板同一套取色，保证「点之前 / 点进来」是同一个颜色。
// 深色选中底也必须走统一出口，避免这里单独使用 24% 造成视觉与对比度分叉。
$accent = isset($board['accent']) ? (string) $board['accent'] : '';
$vars   = wanyesea_ui_accent_vars($accent);

// 板块标签的落点与侧边栏卡片完全一致：有二级页面就进面板，没有才跳原页
$board_url = !empty($board['panel_url']) ? $board['panel_url'] : $board['url'];

/*
 * 先把二级项归一化，横条、下拉、浮层三处共用同一份数据，文案不会各写各的。
 * 第一项通常就是父页面本身，叫「概览」比叫插件名更好懂（与二级面板一致）。
 */
$wy_items = array();

foreach ($subs as $wy_sub) {
    $wy_name = !empty($wy_sub['is_home']) ? '概览' : $wy_sub['title'];

    $wy_items[] = array(
        'name'   => $wy_name,
        'raw'    => isset($wy_sub['title']) ? (string) $wy_sub['title'] : '',
        'url'    => $wy_sub['url'],
        'active' => !empty($wy_sub['active']),
        'desc'   => isset($wy_sub['desc']) ? (string) $wy_sub['desc'] : '',
        'letter' => wanyesea_ui_first_letter($wy_name),
    );
}

$wy_count = count($wy_items);
$wy_label = $board['title'] . ' · 二级菜单';

// 分组名：让顶栏一眼能看出「我在哪一类」
$wy_group = '';
if (!empty($board['group']) && function_exists('wanyesea_ui_group_label')) {
    $wy_group = wanyesea_ui_group_label($board['group']);
}

// 当前激活项名称，给移动端触发按钮用
$wy_active_name = '';
foreach ($wy_items as $wy_item) {
    if (!empty($wy_item['active'])) {
        $wy_active_name = $wy_item['name'];
        break;
    }
}
?>
<div class="wy-sub" role="navigation" style="<?php echo esc_attr($vars); ?>"
     aria-label="<?php echo esc_attr($wy_label); ?>">

    <?php /* ---- 板块标签：方形图标 + 分组/板块名 ---- */ ?>
    <span class="wy-sub__board">
        <span class="wy-sub__tile" aria-hidden="true">
            <?php echo wanyesea_ui_icon_html($board['icon'], 'wy-sub__letter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>
        </span>
        <span class="wy-sub__boardmeta">
            <?php if ($wy_group !== '') : ?>
                <span class="wy-sub__group"><?php echo esc_html($wy_group); ?></span>
            <?php endif; ?>
            <a class="wy-sub__boardname" href="<?php echo esc_url($board_url); ?>"
               title="<?php echo esc_attr($board['raw_title']); ?>"><?php echo esc_html($board['title']); ?></a>
        </span>
    </span>

    <span class="wy-sub__div" aria-hidden="true"></span>

    <?php /* ---- 常驻项：JS 按可用宽度把放不下的移到「更多」面板 ---- */ ?>
    <ul class="wy-sub__list" data-wy-sub-list>
        <?php foreach ($wy_items as $wy_item) : ?>
            <li class="wy-sub__cell" data-wy-sub-cell>
                <a class="wy-sub__item<?php echo $wy_item['active'] ? ' is-active' : ''; ?>"
                   href="<?php echo esc_url($wy_item['url']); ?>"
                   title="<?php echo esc_attr($wy_item['raw'] !== '' ? $wy_item['raw'] : $wy_item['name']); ?>"
                   data-wy-sub-item
                   <?php if ($wy_item['active']) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html($wy_item['name']); ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php
    /*
     * 「更多 ▾」：默认 hidden，只有 JS 量出确实放不下才显示。
     * 右侧带溢出计数，一眼知道还藏了几项。
     */
    ?>
    <div class="wy-sub__more" data-wy-more hidden>
        <button type="button" class="wy-sub__morebtn" data-wy-more-btn
                aria-haspopup="true" aria-expanded="false">
            <span class="wy-sub__morelabel">更多</span>
            <span class="wy-sub__morecount" data-wy-more-count hidden></span>
            <span class="wy-sub__chev" aria-hidden="true"></span>
        </button>

        <div class="wy-sub__pop" data-wy-more-pop hidden>
            <div class="wy-sub__pophead">
                <span class="wy-sub__poptitle"><?php echo esc_html($board['title']); ?></span>
                <span class="wy-sub__pophint">其余子页面</span>
            </div>
            <?php
            /*
             * 不放 role="menu"：这里的每一项都是导航链接，WAI-ARIA 对导航列表的建议
             * 就是普通 list 语义（Tab 天然可达），套 role="menu" 反而要自己接管全部
             * 键盘行为，做不全会比不写更糟。方向键只作为增强（见 sidebar.js）。
             *
             * 内容由 JS 从 `.wy-sub__list` 里搬过来 —— 复用同一个 <a>，样式与
             * aria-current 都不用二次生成。
             */
            ?>
            <ul class="wy-sub__poplist" data-wy-more-list
                aria-label="<?php echo esc_attr($board['title']); ?> · 更多二级菜单"></ul>
        </div>
    </div>

    <?php
    /*
     * ≤782px 的触发按钮。这个断点下核心会隐藏 `#wp-toolbar > ul > li`，
     * 本节点由 CSS 显式放行并回到顶栏第一行，所以顶栏高度仍是 46px、不多占一条。
     */
    ?>
    <button type="button" class="wy-sub__trigger" data-wy-sub-trigger
            aria-haspopup="dialog" aria-expanded="false">
        <span class="wy-sub__ticon" aria-hidden="true"></span>
        <span class="wy-sub__tname"><?php echo esc_html($board['title']); ?></span>
        <span class="wy-sub__tlabel"><?php echo esc_html($wy_active_name !== '' ? $wy_active_name : '二级菜单'); ?></span>
        <span class="wy-sub__tcount"><?php echo esc_html((string) $wy_count); ?></span>
        <span class="wy-sub__chev" aria-hidden="true"></span>
    </button>
</div>

<?php
/*
 * ≤782px 的浮层。放在节点内部而不是 body 末尾 —— 它跟着顶栏一起被渲染和销毁，
 * 不用额外挂 DOM，也不会有「插件被停用了浮层还留在页面上」的残留。
 * position: fixed 相对视口定位，不受顶栏高度约束。
 *
 * 强调色变量得在这里再声明一遍：它只挂在 .wy-sub 上，而本浮层是它的**兄弟**，
 * 继承不到（CSS 变量只向下传递）。
 */
?>
<div class="wy-subsheet" data-wy-subsheet style="<?php echo esc_attr($vars); ?>" hidden aria-hidden="true">
    <div class="wy-subsheet__scrim" data-wy-subsheet-close aria-hidden="true"></div>

    <div class="wy-subsheet__panel" role="dialog" aria-modal="true"
         aria-labelledby="wy-subsheet-title">

        <header class="wy-subsheet__head">
            <span class="wy-subsheet__tile" aria-hidden="true">
                <?php echo wanyesea_ui_icon_html($board['icon'], 'wy-subsheet__letter'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 函数内部已转义 ?>
            </span>
            <span class="wy-subsheet__meta">
                <?php if ($wy_group !== '') : ?>
                    <span class="wy-subsheet__group"><?php echo esc_html($wy_group); ?></span>
                <?php endif; ?>
                <span class="wy-subsheet__title" id="wy-subsheet-title"><?php echo esc_html($board['title']); ?></span>
                <span class="wy-subsheet__count"><?php echo esc_html(sprintf('%d 个子页面', $wy_count)); ?></span>
            </span>
            <button type="button" class="wy-subsheet__close" data-wy-subsheet-close aria-label="关闭二级菜单">
                <span aria-hidden="true"></span>
            </button>
        </header>

        <ul class="wy-subsheet__list">
            <?php foreach ($wy_items as $wy_item) : ?>
                <li>
                    <a class="wy-subsheet__item<?php echo $wy_item['active'] ? ' is-active' : ''; ?>"
                       href="<?php echo esc_url($wy_item['url']); ?>"
                       title="<?php echo esc_attr($wy_item['raw'] !== '' ? $wy_item['raw'] : $wy_item['name']); ?>"
                       <?php if ($wy_item['active']) : ?>aria-current="page"<?php endif; ?>>
                        <span class="wy-subsheet__mark" aria-hidden="true"><?php echo esc_html($wy_item['letter']); ?></span>
                        <span class="wy-subsheet__text">
                            <span class="wy-subsheet__name"><?php echo esc_html($wy_item['name']); ?></span>
                            <?php if ($wy_item['desc'] !== '') : ?>
                                <span class="wy-subsheet__desc"><?php echo esc_html($wy_item['desc']); ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="wy-subsheet__go" aria-hidden="true"></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
