# WanYesea-UI · WordPress Admin UI

**[简体中文](README.md)** · Version **1.8.0** · [GPLv2 or later](LICENSE)

WanYesea-UI provides a card-style WordPress admin navigation shell and shared UI components for optional WanYesea companion plugins. It works on its own, without changes to WordPress core, the theme, or other plugins. Some admin pages have additional styling for the Zibll theme, but Zibll is **not required**.

> This repository is separate from [WanYesea-AI](https://github.com/li1023qwq/WanYesea-AI). It does not contain or license that plugin or other WanYesea plugins.

## Features

- Group admin menus into WanYesea plugins, Zibll theme, other plugins, and system. Search, reorder and manually classify items.
- Show submenus in a card panel and the top toolbar, with a compact layout on smaller screens.
- Collect admin notices in an optional toolbar notification panel.
- Follow the WordPress admin color scheme, or choose light/dark mode. The dark style also covers common admin components and Zibll CSF settings screens.
- Offer dashboard cards, an optional companion-plugin registry, and an opt-in front-end component/token layer.
- Switch back to the native WordPress sidebar for the current user with `?wy_sidebar=off`; restore it with `?wy_sidebar=on`.
- Split settings into native WordPress submenus for general settings, group ordering, menu classification, update checks/changelog, and backups/imports. Saving one section preserves the settings owned by the others.
- Check the fixed GitHub Releases repository for updates through WordPress's native upgrader. Only the workflow-built `WanYesea-UI.zip` asset from a formal release is eligible; drafts, prereleases, source archives, and arbitrary download URLs are rejected.
- Display the bundled changelog alongside update checks; create, restore, and delete UI-setting snapshots, or import/export marked JSON settings. Imports and restores automatically snapshot the current configuration first, with the newest 20 backups retained.

## Install and configure

Requires **WordPress 5.4+ and PHP 7.0+**. No Composer/npm runtime packages or other WanYesea plugins are required. The minimum-version combinations have not all been verified on a live site.

1. Download `WanYesea-UI.zip` from [Releases](https://github.com/li1023qwq/WanYesea-UI/releases). Upload it via **Plugins → Add New → Upload Plugin** and activate. Before the first release, you can instead place the source directory at `wp-content/plugins/WanYesea-UI/` and activate it.
2. Open **基础UI插件** and use its General Settings, Group Management, Menu Classification, Check Updates & Changelog, and Backups & Imports submenus. When a newer release is found, install it with WordPress's native **Update now** action on the Plugins page.
3. To recover the native menu, append `?wy_sidebar=off` to an admin URL (or `&wy_sidebar=off` if it already has query parameters), or deactivate the plugin.

On uninstall, plugin settings, configuration backups, and cache entries are removed. Per-user sidebar preferences are retained by default unless the `purge_on_uninstall` option is set to true (there is currently no settings-page control for this option); other plugins' data is not removed. See [`uninstall.php`](uninstall.php).

## Optional integrations

Companion plugins are identified automatically from admin menus. To supply a custom card label, register a plugin before the admin menu is built:

```php
add_action('after_setup_theme', function () {
    if (!function_exists('wanyesea_ui_register_plugin')) {
        return;
    }

    wanyesea_ui_register_plugin(array(
        'slug'        => 'wanyesea_example',
        'name'        => 'Example Plugin',
        'description' => 'A short card description.',
        'version'     => '1.0.0',
        'icon'        => 'dashicons-admin-generic',
        'group'       => 'plugins',
        'order'       => 20,
    ));
});
```

For front-end pages, call `wanyesea_ui_front_enqueue()` when available. The styles take effect only when the calling plugin adds the `wanyesea-fallback` body class and the UI layer has been enqueued. See [`includes/front.php`](includes/front.php). Internal historical design notes remain local and are not part of the public repository or installable ZIP.

## Development and releases

- Lint tracked PHP files: `git ls-files -z '*.php' | xargs -0 -n1 php -l`. Before the initial commit, lint the untracked files individually (for example, `php -l wanyesea-ui.php`).
- Check contracts: `php tests/contract-self-check.php`. Checks involving other WanYesea plugins are skipped if those plugins aren't installed; UI's own checks still run. Manually verify activation, navigation, color schemes, and mobile layout on a live WordPress site.
- Before pushing a `vX.Y.Z` tag, align the plugin-header version, `WANYESEA_UI_VERSION`, and the `## vX.Y.Z` section in [`CHANGELOG.md`](CHANGELOG.md). The release workflow checks PHP syntax and contracts, excludes development files via [`.distignore`](.distignore), then builds a `WanYesea-UI.zip` GitHub Release. A source push alone does not publish a release.
- Do not publish a ZIP made directly from the local development folder, which contains internal notes. Use the workflow-built archive; it excludes development files such as `tests/`.

## License

Copyright © 2026 晚夜深秋. WanYesea-UI is licensed under the **GNU GPL version 2 or any later version**; see [LICENSE](LICENSE). WordPress, the Zibll theme and other plugins have separate licenses and are not bundled here.
