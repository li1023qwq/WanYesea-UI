<?php
/**
 * 子插件注册表。
 *
 * 目的：让 WanYesea 系列子插件可以「自我介绍」——声明自己的卡片文案、
 * 图标、版本与分组，而不需要自己写任何 HTML 或菜单。
 *
 * 重要：本表是**可选的增强**，不是必需的依赖。
 * 侧边栏会先从 `$menu` / `$submenu` 自动识别子插件（按 slug 前缀与插件头部），
 * 注册表只用于覆盖自动识别的结果。因此现有插件一行不改也能正常显示。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * 登记一个子插件。
 *
 * @param array $args {
 *     @type string $slug        唯一标识，通常等于菜单 slug 归一化结果。
 *     @type string $name        侧栏卡片短标题。
 *     @type string $full_name   悬停 / 右侧内容全称；空则回落到插件头部 Name。
 *     @type string $description 卡片描述（一句话）。
 *     @type string $version     版本角标。
 *     @type string $icon        dashicons 类名或图片 URL。
 *     @type string $group       一级分组：plugins / theme / system。
 *     @type int    $order       组内排序，越小越靠前。
 *     @type array  $links       额外按钮 [['label' => '文档', 'url' => '...']]。
 *     @type string $capability  访问权限，默认 manage_options。
 *     @type string $accent      可选强调色 hex（侧栏 / 仪表盘 / 设置页共用）。
 *     @type string $cover       可选封面图 URL（侧栏卡片与仪表盘大卡背景）。
 * }
 * @return bool
 */
function wanyesea_ui_register_plugin($args)
{
    $args = is_array($args) ? $args : array();

    if (empty($args['slug'])) {
        _doing_it_wrong(__FUNCTION__, '注册子插件必须提供 slug。', WANYESEA_UI_VERSION);
        return false;
    }

    $slug = (string) $args['slug'];
    $key  = wanyesea_ui_norm_slug($slug);

    if ($key === '') {
        _doing_it_wrong(__FUNCTION__, 'slug 归一化后为空，请使用字母 / 数字 / 连字符。', WANYESEA_UI_VERSION);
        return false;
    }

    if (!isset($GLOBALS['wanyesea_ui_registry']) || !is_array($GLOBALS['wanyesea_ui_registry'])) {
        $GLOBALS['wanyesea_ui_registry'] = array();
    }

    $defaults = array(
        'slug'        => $slug,
        'name'        => $slug,
        'full_name'   => '',
        'description' => '',
        'version'     => '',
        'icon'        => '',
        'group'       => 'plugins',
        'order'       => 50,
        'links'       => array(),
        'capability'  => WANYESEA_UI_CAP,
        'accent'      => '',
        'cover'       => '',
    );

    $merged = array_merge($defaults, $args, array('slug' => $slug));

    if (function_exists('wanyesea_ui_sanitize_hex')) {
        $merged['accent'] = wanyesea_ui_sanitize_hex(isset($merged['accent']) ? $merged['accent'] : '');
    } else {
        $merged['accent'] = '';
    }

    $cover = isset($merged['cover']) ? esc_url_raw((string) $merged['cover']) : '';
    $merged['cover'] = $cover;

    $GLOBALS['wanyesea_ui_registry'][$key] = $merged;

    return true;
}

/**
 * 全部已登记子插件。
 *
 * @return array
 */
function wanyesea_ui_get_plugins()
{
    if (!isset($GLOBALS['wanyesea_ui_registry']) || !is_array($GLOBALS['wanyesea_ui_registry'])) {
        return array();
    }

    /**
     * 过滤子插件注册表。
     *
     * @param array $registry
     */
    return apply_filters('wanyesea_ui_plugins', $GLOBALS['wanyesea_ui_registry']);
}

/**
 * 取单个已登记子插件。
 *
 * @param string $slug
 * @return array|null
 */
function wanyesea_ui_get_plugin($slug)
{
    $key      = wanyesea_ui_norm_slug($slug);
    $registry = wanyesea_ui_get_plugins();

    return isset($registry[$key]) ? $registry[$key] : null;
}
