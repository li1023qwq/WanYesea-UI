<?php
/**
 * GitHub Releases → WordPress 插件更新。
 *
 * 只接受本插件仓库的正式 Release，以及工作流生成的
 * WanYesea-UI.zip 安装包；实际下载和替换交给 WordPress 原生升级器。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

final class WanYesea_UI_Github_Updater
{
    const REPO           = 'li1023qwq/WanYesea-UI';
    const CACHE_KEY      = 'wanyesea_ui_github_release';
    const FAIL_CACHE_KEY = 'wanyesea_ui_github_release_failure';
    const CACHE_TTL      = 1800;
    const FAIL_CACHE_TTL = 300;
    const NOTICE_KEY     = 'wanyesea_ui_github_update_notice';
    const PACKAGE_NAME   = 'WanYesea-UI.zip';

    /**
     * 注册 GitHub 更新器。
     *
     * @return void
     */
    public static function boot()
    {
        add_filter('pre_set_site_transient_update_plugins', array(__CLASS__, 'filter_update_transient'));
        add_filter('plugins_api', array(__CLASS__, 'filter_plugin_information'), 10, 3);
        add_filter('plugin_action_links_' . plugin_basename(WANYESEA_UI_FILE), array(__CLASS__, 'plugin_action_links'));
        add_action('admin_post_wanyesea_ui_check_github_update', array(__CLASS__, 'handle_manual_check'));
        add_action('wp_ajax_wanyesea_ui_check_github_update', array(__CLASS__, 'handle_manual_check_ajax'));
        add_action('admin_notices', array(__CLASS__, 'render_notice'));
    }

    /**
     * 当前插件的 GitHub Releases 页面。
     *
     * @return string
     */
    public static function releases_url()
    {
        return 'https://github.com/' . self::REPO . '/releases';
    }

    /**
     * 返回新版本；没有更新或无法获取时返回 null。
     *
     * @return array|null
     */
    public static function get_available_update()
    {
        $release = self::get_release();

        if (!$release || version_compare($release['version'], WANYESEA_UI_VERSION, '<=')) {
            return null;
        }

        return $release;
    }

    /**
     * 清除缓存并立即重新拉取。
     *
     * @return array|null
     */
    public static function refresh_available_update()
    {
        self::clear_cache();

        return self::get_available_update();
    }

    /**
     * 删除 Release 缓存。
     *
     * @return void
     */
    public static function clear_cache()
    {
        delete_site_transient(self::CACHE_KEY);
        delete_site_transient(self::FAIL_CACHE_KEY);
    }

    /**
     * 更新页状态。
     *
     * @return array
     */
    public static function status()
    {
        $release = self::cached_release();
        $failure = (string) get_site_transient(self::FAIL_CACHE_KEY);

        if (!$release) {
            return array(
                'state'   => $failure === 'not_found' ? 'not-found' : ($failure === '' ? 'unknown' : 'unavailable'),
                'release' => null,
            );
        }

        return array(
            'state'   => version_compare($release['version'], WANYESEA_UI_VERSION, '>') ? 'available' : 'current',
            'release' => $release,
        );
    }

    /**
     * 检查更新链接。
     *
     * @return string
     */
    public static function manual_check_url()
    {
        return wp_nonce_url(
            admin_url('admin-post.php?action=wanyesea_ui_check_github_update'),
            'wanyesea_ui_check_github_update'
        );
    }

    /**
     * WordPress 插件更新瞬态过滤器。
     *
     * @param object $transient 更新瞬态。
     * @return object
     */
    public static function filter_update_transient($transient)
    {
        if (!is_object($transient)) {
            return $transient;
        }

        $release     = self::get_release();
        $plugin_file = plugin_basename(WANYESEA_UI_FILE);

        if (!$release || version_compare($release['version'], WANYESEA_UI_VERSION, '<=')) {
            if (!isset($transient->no_update) || !is_array($transient->no_update)) {
                $transient->no_update = array();
            }
            $transient->no_update[$plugin_file] = self::build_update_object($release ?: array());

            return $transient;
        }

        if (!isset($transient->response) || !is_array($transient->response)) {
            $transient->response = array();
        }
        $transient->response[$plugin_file] = self::build_update_object($release);

        return $transient;
    }

    /**
     * WordPress「查看详情」弹窗的内容。
     *
     * @param mixed  $result 现有结果。
     * @param string $action 请求操作。
     * @param object $args   请求参数。
     * @return mixed
     */
    public static function filter_plugin_information($result, $action, $args)
    {
        if ($action !== 'plugin_information' || !is_object($args) || empty($args->slug) || $args->slug !== self::slug()) {
            return $result;
        }

        $release = self::get_release();
        $info    = self::build_update_object($release ?: array());
        $info->sections = array(
            'description' => '为 WordPress 后台提供卡片式侧边栏、分组导航、通知面板和深色模式。',
            'changelog'   => self::format_changelog($release ? $release['body'] : ''),
        );

        return $info;
    }

    /**
     * 在插件列表增加检查更新入口。
     *
     * @param array $links 操作链接。
     * @return array
     */
    public static function plugin_action_links($links)
    {
        if (!current_user_can('update_plugins')) {
            return $links;
        }

        array_unshift(
            $links,
            '<a href="' . esc_url(self::manual_check_url()) . '">检查更新</a>',
            '<a href="' . esc_url(self::releases_url()) . '" target="_blank" rel="noopener noreferrer">GitHub</a>'
        );

        return $links;
    }

    /**
     * 手动检查请求。
     *
     * @return void
     */
    public static function handle_manual_check()
    {
        if (!current_user_can('update_plugins')) {
            wp_die(esc_html__('您没有权限执行此操作。', 'wanyesea-ui'), 403);
        }

        check_admin_referer('wanyesea_ui_check_github_update');

        $release = self::refresh_available_update();
        $status  = self::status();
        $notice  = array(
            'type'    => 'success',
            'message' => __('已检查 GitHub Releases，当前已是最新版本。', 'wanyesea-ui'),
        );

        if ($status['state'] === 'not-found') {
            $notice = array(
                'type'    => 'warning',
                'message' => __('已连接 GitHub 仓库，但尚未发布正式 Release。', 'wanyesea-ui'),
            );
        } elseif ($status['state'] === 'unavailable') {
            $notice = array(
                'type'    => 'error',
                'message' => __('暂时无法获取 GitHub Release 信息，请稍后重试。', 'wanyesea-ui'),
            );
        } elseif ($release) {
            $notice = array(
                'type'    => 'success',
                'message' => sprintf(
                    __('发现新版本 v%s，可前往「插件」页使用 WordPress 原生更新。', 'wanyesea-ui'),
                    $release['version']
                ),
            );
        }

        set_transient(self::NOTICE_KEY, $notice, MINUTE_IN_SECONDS);
        delete_site_transient('update_plugins');
        wp_update_plugins();

        wp_safe_redirect(menu_page_url(WANYESEA_UI_UPDATE_SLUG, false));
        exit;
    }

    /**
     * 异步手动检查请求。
     *
     * @return void
     */
    public static function handle_manual_check_ajax()
    {
        if (!current_user_can('update_plugins')) {
            wp_send_json_error(array('message' => __('您没有权限执行此操作。', 'wanyesea-ui')), 403);
        }

        check_ajax_referer('wanyesea_ui_check_github_update');

        self::refresh_available_update();
        delete_site_transient('update_plugins');
        wp_update_plugins();

        wp_send_json_success();
    }

    /**
     * 输出一次性操作结果通知。
     *
     * @return void
     */
    public static function render_notice()
    {
        if (!current_user_can('update_plugins')) {
            return;
        }

        $notice = get_transient(self::NOTICE_KEY);
        if (!is_array($notice) || empty($notice['message'])) {
            return;
        }

        delete_transient(self::NOTICE_KEY);
        $type = isset($notice['type']) ? sanitize_key($notice['type']) : 'info';
        $type = in_array($type, array('success', 'warning', 'error', 'info'), true) ? $type : 'info';

        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>'
            . esc_html($notice['message']) . '</p></div>';
    }

    /**
     * @param array $release Release 数据。
     * @return object
     */
    private static function build_update_object($release)
    {
        $release = is_array($release) ? $release : array();
        $object  = new stdClass();

        $object->id           = 'https://github.com/' . self::REPO;
        $object->slug         = self::slug();
        $object->plugin       = plugin_basename(WANYESEA_UI_FILE);
        $object->new_version       = isset($release['version']) ? (string) $release['version'] : WANYESEA_UI_VERSION;
        $object->version           = $object->new_version;
        $object->url               = isset($release['homepage']) ? (string) $release['homepage'] : self::releases_url();
        $object->package           = isset($release['package']) ? (string) $release['package'] : '';
        $object->download_link     = $object->package;
        $object->tested            = '6.7';
        $object->requires          = '5.4';
        $object->requires_php      = '7.0';
        $object->name              = '晚夜深秋·基础UI插件';
        $object->author            = '晚夜深秋';
        $object->homepage          = self::releases_url();
        $object->short_description = '为 WordPress 后台提供卡片式侧边栏、分组导航、通知面板和深色模式。';
        $object->last_updated      = isset($release['published_at']) ? (string) $release['published_at'] : '';

        return $object;
    }

    /**
     * @return array|null
     */
    private static function cached_release()
    {
        $cached = get_site_transient(self::CACHE_KEY);

        return is_array($cached) ? $cached : null;
    }

    /**
     * @return array|null
     */
    private static function get_release()
    {
        if (get_site_transient(self::FAIL_CACHE_KEY)) {
            return null;
        }

        $cached = self::cached_release();
        if ($cached) {
            return $cached;
        }

        $response = wp_remote_get('https://api.github.com/repos/' . self::REPO . '/releases/latest', array(
            'timeout' => 10,
            'headers'    => array(
                'Accept'     => 'application/vnd.github+json',
                'User-Agent' => 'wanyesea-ui/' . WANYESEA_UI_VERSION,
            ),
        ));

        if (is_wp_error($response)) {
            self::set_failure('network');

            return null;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $body = (string) wp_remote_retrieve_body($response);
        if ($code === 404) {
            self::set_failure('not_found');

            return null;
        }
        if (($code === 403 && stripos($body, 'rate limit') !== false) || $code === 429) {
            self::set_failure('rate_limit', self::rate_limit_ttl($response));

            return null;
        }
        if ($code < 200 || $code >= 300 || $body === '') {
            self::set_failure('invalid');

            return null;
        }

        $data = json_decode($body, true);
        if (!is_array($data) || !empty($data['draft']) || !empty($data['prerelease'])) {
            self::set_failure('invalid');

            return null;
        }

        $version = preg_replace('/^v/i', '', trim(isset($data['tag_name']) ? (string) $data['tag_name'] : ''));
        if ($version === '' || !preg_match('/^\d+(?:\.\d+){1,3}$/', $version)) {
            self::set_failure('invalid');

            return null;
        }

        $package = self::resolve_package($data);
        if ($package === '') {
            self::set_failure('missing_package');

            return null;
        }

        $release = array(
            'version'      => $version,
            'body'         => isset($data['body']) ? (string) $data['body'] : '',
            'homepage'     => self::release_page_url(isset($data['html_url']) ? (string) $data['html_url'] : ''),
            'package'      => $package,
            'published_at' => isset($data['published_at']) ? (string) $data['published_at'] : '',
        );

        set_site_transient(self::CACHE_KEY, $release, self::CACHE_TTL);

        return $release;
    }

    /**
     * 只采用发布工作流明确上传的安装包，拒绝 source zip 与任意资产。
     *
     * @param array $release GitHub API Release 数据。
     * @return string
     */
    private static function resolve_package($release)
    {
        $assets = isset($release['assets']) && is_array($release['assets']) ? $release['assets'] : array();
        foreach ($assets as $asset) {
            if (!is_array($asset) || empty($asset['name']) || empty($asset['browser_download_url'])) {
                continue;
            }
            if ((string) $asset['name'] !== self::PACKAGE_NAME) {
                continue;
            }

            $url = (string) $asset['browser_download_url'];
            if (self::is_github_download_url($url)) {
                return esc_url_raw($url);
            }
        }

        return '';
    }

    /**
     * 仅接受 GitHub 固定下载域名，避免被异常 API 数据引向任意远程安装包。
     *
     * @param string $url 下载地址。
     * @return bool
     */
    private static function is_github_download_url($url)
    {
        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $host = strtolower((string) $parts['host']);
        $path = isset($parts['path']) ? (string) $parts['path'] : '';

        return $parts['scheme'] === 'https'
            && $host === 'github.com'
            && strpos($path, '/' . self::REPO . '/releases/download/') === 0;
    }

    /**
     * 校验 Release 页面链接。
     *
     * @param string $url Release URL。
     * @return string
     */
    private static function release_page_url($url)
    {
        $prefix = 'https://github.com/' . self::REPO . '/releases/';

        return strpos($url, $prefix) === 0 ? esc_url_raw($url) : self::releases_url();
    }

    /**
     * 为失败状态写入缓存。
     *
     * @param string   $reason 失败原因。
     * @param int|null $ttl    缓存时长（秒）。
     * @return void
     */
    private static function set_failure($reason, $ttl = null)
    {
        $ttl = is_int($ttl) && $ttl > 0 ? $ttl : self::FAIL_CACHE_TTL;
        set_site_transient(self::FAIL_CACHE_KEY, sanitize_key($reason), $ttl);
    }

    /**
     * 根据 GitHub 限流响应计算下次允许检查的缓存时长。
     *
     * @param array|WP_Error $response HTTP 响应。
     * @return int
     */
    private static function rate_limit_ttl($response)
    {
        $headers = wp_remote_retrieve_headers($response);
        $reset   = is_array($headers) && isset($headers['x-ratelimit-reset'])
            ? absint($headers['x-ratelimit-reset'])
            : 0;

        if ($reset > time()) {
            return max(self::FAIL_CACHE_TTL, min(DAY_IN_SECONDS, $reset - time()));
        }

        return self::FAIL_CACHE_TTL;
    }

    /**
     * @param string $body 原始说明。
     * @return string
     */
    private static function format_changelog($body)
    {
        $body = trim((string) $body);

        return $body === ''
            ? esc_html__('暂无 GitHub Release 说明。', 'wanyesea-ui')
            : nl2br(esc_html($body));
    }

    /**
     * @return string
     */
    private static function slug()
    {
        return dirname(plugin_basename(WANYESEA_UI_FILE));
    }
}

add_action('plugins_loaded', array('WanYesea_UI_Github_Updater', 'boot'), 12);
