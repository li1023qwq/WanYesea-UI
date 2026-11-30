<?php
/**
 * GitHub 更新子页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

$wy_status  = WanYesea_UI_Github_Updater::status();
$wy_release = $wy_status['release'];
?>
<div class="wy-set__main">
    <section class="wy-set__card wy-set__update">
        <header class="wy-set__cardhead">
            <h2 class="wy-set__cardtitle">GitHub 更新</h2>
            <p class="wy-set__carddesc">从本插件的 GitHub 正式 Release 检查更新。自动更新仅使用发布流程生成的 <code>WanYesea-UI.zip</code>。</p>
        </header>

        <div class="wy-set__cardbody">
            <div class="wy-set__field">
                <div class="wy-set__fmeta">
                    <span class="wy-set__fname">当前安装版本</span>
                    <span class="wy-set__fdesc">v<?php echo esc_html(WANYESEA_UI_VERSION); ?></span>
                </div>
                <div class="wy-set__fctrl"><code>v<?php echo esc_html(WANYESEA_UI_VERSION); ?></code></div>
            </div>

            <div class="wy-set__field">
                <div class="wy-set__fmeta">
                    <span class="wy-set__fname">发布仓库</span>
                    <span class="wy-set__fdesc">只读取正式 Release，不使用草稿、预发布版本或源码压缩包。</span>
                </div>
                <div class="wy-set__fctrl">
                    <a class="button" href="<?php echo esc_url(WanYesea_UI_Github_Updater::releases_url()); ?>" target="_blank" rel="noopener noreferrer">打开 GitHub Releases</a>
                </div>
            </div>

            <div class="wy-set__update-status">
                <?php if ($wy_status['state'] === 'available') : ?>
                    <span class="wy-set__tag wy-set__tag--warn">有新版本</span>
                    <p>GitHub 最新正式版本为 <strong>v<?php echo esc_html($wy_release['version']); ?></strong>，当前安装的是 <strong>v<?php echo esc_html(WANYESEA_UI_VERSION); ?></strong>。</p>
                    <p class="wy-set__fnote">已将更新交给 WordPress 原生升级器。请前往 <a href="<?php echo esc_url(admin_url('plugins.php')); ?>">插件</a> 页面，使用「现在更新」完成安装。</p>
                    <?php if (!empty($wy_release['body'])) : ?>
                        <details class="wy-set__release-notes">
                            <summary>查看本次 Release 说明</summary>
                            <div><?php echo wp_kses_post(nl2br(esc_html($wy_release['body']))); ?></div>
                        </details>
                    <?php endif; ?>
                <?php elseif ($wy_status['state'] === 'current') : ?>
                    <span class="wy-set__tag wy-set__tag--ok">已是最新</span>
                    <p>当前 v<?php echo esc_html(WANYESEA_UI_VERSION); ?> 与 GitHub 最新正式 Release 一致。</p>
                <?php elseif ($wy_status['state'] === 'not-found') : ?>
                    <span class="wy-set__tag">尚无 Release</span>
                    <p>仓库已连接，但还没有可用的正式 Release。</p>
                <?php elseif ($wy_status['state'] === 'unknown') : ?>
                    <span class="wy-set__tag">尚未检查</span>
                    <p>尚未获取 GitHub Release 信息。点击下方按钮即可立即检查。</p>
                <?php else : ?>
                    <span class="wy-set__tag">暂不可用</span>
                    <p>暂时无法获取 GitHub Release 信息。网络恢复后可重新检查。</p>
                <?php endif; ?>
            </div>

            <p>
                <button
                    class="button button-primary"
                    type="button"
                    id="wanyesea-ui-check-github-update"
                    data-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('wanyesea_ui_check_github_update')); ?>"
                >检查 GitHub 更新</button>
            </p>
            <script>
                (function () {
                    var button = document.getElementById('wanyesea-ui-check-github-update');
                    if (!button) {
                        return;
                    }

                    button.addEventListener('click', async function () {
                        var originalText = button.textContent;
                        button.disabled = true;
                        button.textContent = '正在检查…';

                        try {
                            var response = await fetch(button.dataset.url, {
                                method: 'POST',
                                credentials: 'same-origin',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                                body: new URLSearchParams({
                                    action: 'wanyesea_ui_check_github_update',
                                    _ajax_nonce: button.dataset.nonce
                                })
                            });
                            var result = await response.json();

                            if (!response.ok || !result.success) {
                                throw new Error(result.data && result.data.message ? result.data.message : '检查更新失败，请稍后重试。');
                            }

                            window.location.reload();
                        } catch (error) {
                            button.disabled = false;
                            button.textContent = originalText;
                            window.alert(error.message || '检查更新失败，请稍后重试。');
                        }
                    });
                }());
            </script>
        </div>
    </section>

    <section class="wy-set__card wy-set__changelog-card">
        <header class="wy-set__cardhead">
            <h2 class="wy-set__cardtitle">更新日志</h2>
            <p class="wy-set__carddesc">当前版本 v<?php echo esc_html(WANYESEA_UI_VERSION); ?>。日志随插件一同发布，也可在 <a href="<?php echo esc_url(WanYesea_UI_Github_Updater::releases_url()); ?>" target="_blank" rel="noopener noreferrer">GitHub Releases</a> 查看。</p>
        </header>
        <div class="wy-set__cardbody">
            <?php if ($changelog_html !== '') : ?>
                <div class="wy-set__changelog"><?php echo wp_kses_post($changelog_html); ?></div>
            <?php else : ?>
                <p class="wy-set__empty">未找到更新日志文件。</p>
            <?php endif; ?>
        </div>
    </section>
</div>
