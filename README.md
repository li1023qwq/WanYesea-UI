<div align="center">

# WanYesea-UI

**为 WordPress 后台打造卡片式导航与统一界面体验**

[![WordPress](https://img.shields.io/badge/WordPress-%3E%3D%205.4-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D%207.0-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL--2.0--or--later-4CAF50)](LICENSE)
[![GitHub release](https://img.shields.io/github/v/release/li1023qwq/WanYesea--UI?display_name=tag&sort=semver&label=Release)](https://github.com/li1023qwq/WanYesea-UI/releases)
[![GitHub stars](https://img.shields.io/github/stars/li1023qwq/WanYesea-UI?style=flat&label=Stars)](https://github.com/li1023qwq/WanYesea-UI/stargazers)

[English](README.en.md) · [更新记录](CHANGELOG.md) · [下载 Release](https://github.com/li1023qwq/WanYesea-UI/releases) · [反馈问题](https://github.com/li1023qwq/WanYesea-UI/issues)

</div>

> [!TIP]
> **WanYesea-UI** 可独立安装使用：无需修改 WordPress 核心、主题或已有插件。它为后台提供卡片式导航、统一管理界面和可选的公共 UI 组件；同时对「子比主题」管理页做了额外适配，但**不强制依赖**子比主题。

> [!NOTE]
> 本仓库独立于 [WanYesea-AI](https://github.com/li1023qwq/WanYesea-AI)，不包含 AI 插件或其他 WanYesea 插件，也不为其他仓库自动授予许可证。

## 🧩 核心能力

| 模块 | 能力 |
| --- | --- |
| **卡片式导航** | 按「WanYesea 插件 / 子比主题 / 其他插件 / 系统」组织后台菜单，支持搜索、手动归类与排序。 |
| **上下文导航** | 卡片面板展示二级菜单；顶部工具栏提供当前板块的二级导航，小屏幕自动折叠。 |
| **通知中心** | 可将后台顶部通知收纳到工具栏「消息」面板，减少页面干扰。 |
| **主题与适配** | 跟随 WordPress 后台配色，或强制浅色 / 深色；深色模式覆盖常见原生组件与子比主题 CSF 设置页。 |
| **插件生态** | 提供仪表盘卡片、子插件注册接口及按需入队的前台组件 / 设计令牌层。 |
| **安全维护** | 固定 GitHub Releases 更新源；支持带格式标识的配置备份、恢复、导入与导出。 |

### 后台菜单

| 子菜单 | 用途 |
| --- | --- |
| **基础设置** | 管理侧边栏开关、主题模式、宽度、搜索、二级导航与通知中心。 |
| **分组管理** | 调整侧边栏中分组的显示顺序。 |
| **菜单归类** | 为后台一级菜单指定分组，或恢复自动判定。 |
| **检查更新** | 检查固定 GitHub Releases、查看 Release 说明与插件内置更新日志。 |
| **备份与导入** | 创建、恢复、删除配置快照，并导入 / 导出 JSON 配置。 |

## 🚀 安装与配置

### 环境要求

| 项目 | 要求 |
| --- | --- |
| WordPress | 5.4 或更高版本 |
| PHP | 7.0 或更高版本 |
| 运行时依赖 | 无 Composer / npm 运行时依赖；无需安装其他 WanYesea 插件 |
| 主题 | 可独立使用；子比主题为可选增强适配 |

> [!IMPORTANT]
> 上述最低版本来自插件声明，尚未在所有最低版本组合的真实站点上完成验证。

### 安装步骤

1. 从 [Releases](https://github.com/li1023qwq/WanYesea-UI/releases) 下载 `WanYesea-UI.zip`，在 WordPress「插件 → 安装插件 → 上传插件」安装并启用。尚未发布首版时，也可以将**本仓库目录**复制到 `wp-content/plugins/WanYesea-UI/` 后在后台启用。
2. 打开「基础UI插件」的「基础设置 / 分组管理 / 菜单归类 / 检查更新 / 备份与导入」子菜单，分别调整外壳、菜单分组、更新日志与更新状态、备份导入。
3. 发现新版本后，请在「插件」页使用 WordPress 原生的「现在更新」。当前更新器只接受正式 Release 中由工作流构建的 `WanYesea-UI.zip`。
4. 如果当前主题并非子比主题，仍可使用后台外壳；「子比主题」分组只在对应管理菜单出现时有内容。

## ❓ 常见问题

<details>
<summary><strong>如何临时恢复 WordPress 原生左侧菜单？</strong></summary>

在任意后台 URL 后追加 `?wy_sidebar=off`；若 URL 已有查询参数则使用 `&wy_sidebar=off`。追加 `?wy_sidebar=on` 即可恢复卡片式侧边栏。该选择仅影响当前用户。

</details>

<details>
<summary><strong>为什么不能用任意 ZIP 包更新？</strong></summary>

更新器仅信任固定 GitHub 仓库的正式 Release，并且只接受工作流上传的 `WanYesea-UI.zip`。草稿、预发布版本、源码压缩包及任意第三方下载地址均会被拒绝，以避免把未经验证的远程包交给 WordPress 升级器。

</details>

<details>
<summary><strong>卸载后哪些数据会被删除？</strong></summary>

插件选项、配置备份和自身缓存会被删除。用户级「关闭侧边栏」偏好默认保留；仅当 `purge_on_uninstall` 为真时才会清除。不会删除 WordPress、主题或其他插件的数据。详见 [`uninstall.php`](uninstall.php)。

</details>

## 🛠️ 开发与发布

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
