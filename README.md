# WanYesea-UI · 基础 UI 插件

**[English](README.en.md)** · 版本 **1.8.0** · [GPLv2 或更高版本](LICENSE)

为 WordPress 后台提供卡片式导航和统一的管理界面，并为 WanYesea 系列插件提供可选的界面组件。不需要修改 WordPress 核心、主题或已有插件；**单独安装即可使用**。插件基于「子比主题」的管理页做了额外适配，但不强制依赖子比主题。

> 本仓库独立于 [WanYesea-AI](https://github.com/li1023qwq/WanYesea-AI)；它不包含 AI 插件或其他系列插件，也不为其他仓库自动授予许可证。

## 功能

- 以「WanYesea 插件 / 子比主题 / 其他插件 / 系统」分组展示后台菜单，支持菜单搜索、手动归类与排序。
- 在卡片面板中展示二级菜单；顶部工具栏展示当前板块的二级导航，屏幕较窄时折叠为浮层。
- 将后台顶部通知集中到工具栏「消息」面板（可关闭）。
- 跟随 WordPress 后台配色，或强制浅色 / 深色；深色模式也适配常见原生后台组件与子比主题的 CSF 设置页。
- 提供仪表盘卡片、子插件注册接口和可选的前台组件/设计令牌层；前台层由调用方按需入队。
- 随时从设置页或后台 URL `?wy_sidebar=off` 临时切回 WordPress 原生菜单，`?wy_sidebar=on` 恢复（只影响当前用户）。

## 安装与配置

要求：**WordPress 5.4+、PHP 7.0+**。本插件没有 Composer/npm 运行时依赖；普通后台无需安装其他 WanYesea 插件。版本下限来自插件声明，尚未在全部最低版本组合上做实机验证。

1. 从 [Releases](https://github.com/li1023qwq/WanYesea-UI/releases) 下载 `WanYesea-UI.zip`，在 WordPress「插件 → 安装插件 → 上传插件」安装并启用。尚未发布首版时，也可以将**本仓库目录**复制到 `wp-content/plugins/WanYesea-UI/` 后在后台启用。
2. 打开「基础UI插件」设置页，调整启用状态、配色、侧边栏宽度、导航、通知和菜单分组。
3. 如果当前主题并非子比主题，依然可以使用后台外壳；「子比主题」分组只在对应管理菜单出现时有内容。

**恢复原生菜单：**在任意后台 URL 后附加 `?wy_sidebar=off`（已有查询参数时用 `&wy_sidebar=off`），或者停用本插件。关闭开关不会删除站点设置；重新启用后可恢复。

**卸载行为：**卸载时删除插件选项和自身缓存；用户级「关闭侧边栏」偏好默认保留，仅当选项中的 `purge_on_uninstall` 为真时清理（目前设置页没有此开关）；不会删除其他插件的数据。参见 [`uninstall.php`](uninstall.php)。

## 子插件接入（可选）

已有插件会根据后台菜单自动归类，无需修改。需要自定义卡片文案时，在管理菜单构建前登记：

```php
add_action('after_setup_theme', function () {
    if (!function_exists('wanyesea_ui_register_plugin')) {
        return; // UI 插件未启用，业务照常运行
    }

    wanyesea_ui_register_plugin(array(
        'slug'        => 'wanyesea_example',
        'name'        => '示例插件',
        'description' => '示例卡片描述',
        'version'     => '1.0.0',
        'icon'        => 'dashicons-admin-generic',
        'group'       => 'plugins',
        'order'       => 20,
    ));
});
```

前台页面如需启用通用组件层，先检测函数，再调用 `wanyesea_ui_front_enqueue()`；本插件不会主动探测页面。样式只在调用方添加 `wanyesea-fallback` body class 且本层成功入队时生效。具体机制参见 [`includes/front.php`](includes/front.php)。内部历史设计文档保留在本地，不纳入公开仓库或安装包。

## 开发与发布

- PHP 语法检查：`git ls-files -z '*.php' | xargs -0 -n1 php -l`（本地首次未提交时，可用 `php -l wanyesea-ui.php` 等逐文件检查）。
- 契约检查：`php tests/contract-self-check.php`；单独检出仓库时跨插件检查标为 `SKIP`，本插件的检查仍会运行。运行时建议在真实 WordPress 后台手工确认启停、菜单切换、深色模式和移动端布局。
- 推送 `vX.Y.Z` 标签前，同步插件头部 `Version`、`WANYESEA_UI_VERSION` 和 [`CHANGELOG.md`](CHANGELOG.md) 中的 `## vX.Y.Z` 段。标签会在 PHP 语法与契约检查通过后，按 [`.distignore`](.distignore) 打包 `WanYesea-UI.zip` 并创建 GitHub Release。仅推送源码不会发布版本。
- 不要将当前包含内部文档的本地开发目录直接压缩成公开安装包；发布时使用工作流生成的 ZIP，它会排除 `tests/` 等开发文件。

## 许可

Copyright © 2026 晚夜深秋。WanYesea-UI 以 **GNU GPL 第 2 版或更高版本**授权；参见 [LICENSE](LICENSE)。WordPress、子比主题及其他插件各自遵循其自身许可，本仓库不打包它们的源码。
