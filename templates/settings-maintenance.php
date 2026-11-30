<?php
/**
 * 备份与导入子页面。
 *
 * @package Wanyesea_UI
 */

if (!defined('ABSPATH')) {
    exit;
}

$wy_backup_messages = array(
    'created'        => array('success', '已创建当前配置的备份。'),
    'restored'       => array('success', '已恢复所选备份；恢复前的当前配置已自动备份。'),
    'deleted'        => array('success', '备份已删除。'),
    'imported'       => array('success', '配置已导入；导入前的当前配置已自动备份。'),
    'missing'        => array('error', '找不到所选备份，可能已被删除。'),
    'invalid-backup' => array('error', '所选备份内容无效，未进行恢复。'),
    'invalid-import' => array('error', '导入文件无效。请选择由本插件导出的 JSON 配置文件。'),
    'invalid-action' => array('error', '无法识别该备份操作。'),
);
?>
<?php if ($backup_notice !== '' && isset($wy_backup_messages[$backup_notice])) : ?>
    <div class="notice notice-<?php echo esc_attr($wy_backup_messages[$backup_notice][0]); ?> is-dismissible">
        <p><?php echo esc_html($wy_backup_messages[$backup_notice][1]); ?></p>
    </div>
<?php endif; ?>

<div class="wy-set__main">
    <section class="wy-set__card wy-set__maintenance">
        <header class="wy-set__cardhead">
            <h2 class="wy-set__cardtitle">备份、导入与导出</h2>
            <p class="wy-set__carddesc">备份只保存本插件的设置。恢复或导入前会自动备份当前配置，最多保留最近 20 份。</p>
        </header>

        <div class="wy-set__cardbody">
            <div class="wy-set__maintenance-actions">
                <form method="post" class="wy-set__inlineform">
                    <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                    <input type="hidden" name="wanyesea_ui_backup_action" value="create">
                    <button type="submit" class="button">备份当前配置</button>
                </form>
                <?php if ($export_url !== '') : ?>
                    <a href="<?php echo esc_url($export_url); ?>" class="button">导出当前配置</a>
                <?php endif; ?>
            </div>

            <p class="wy-set__fnote">导出的 JSON 含站点界面偏好与菜单归类，请妥善保管；它仅适用于 WanYesea-UI。</p>

            <div class="wy-set__backup-list">
                <?php if (!$backups) : ?>
                    <p class="wy-set__empty">暂无备份。需要时可先创建一份当前配置的备份。</p>
                <?php else : ?>
                    <?php foreach ($backups as $wy_backup) : ?>
                        <div class="wy-set__backup-row">
                            <div class="wy-set__backup-meta">
                                <b><?php echo esc_html(isset($wy_backup['reason']) ? $wy_backup['reason'] : '配置备份'); ?></b>
                                <span><?php echo esc_html(isset($wy_backup['created_at']) ? $wy_backup['created_at'] : ''); ?> · v<?php echo esc_html(isset($wy_backup['version']) ? $wy_backup['version'] : ''); ?></span>
                            </div>
                            <div class="wy-set__backup-actions">
                                <form method="post" class="wy-set__inlineform" data-wy-confirm="确认恢复此备份吗？恢复前会自动备份当前配置。">
                                    <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                                    <input type="hidden" name="wanyesea_ui_backup_action" value="restore">
                                    <input type="hidden" name="backup_id" value="<?php echo esc_attr($wy_backup['id']); ?>">
                                    <button type="submit" class="button">恢复</button>
                                </form>
                                <form method="post" class="wy-set__inlineform" data-wy-confirm="确认删除此备份吗？删除后不可恢复。">
                                    <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                                    <input type="hidden" name="wanyesea_ui_backup_action" value="delete">
                                    <input type="hidden" name="backup_id" value="<?php echo esc_attr($wy_backup['id']); ?>">
                                    <button type="submit" class="button-link-delete">删除</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="wy-set__import">
                <div class="wy-set__fmeta">
                    <span class="wy-set__fname">导入配置</span>
                    <span class="wy-set__fdesc">粘贴由「导出当前配置」生成的完整 JSON。导入会替换现有 UI 设置。</span>
                </div>
                <form method="post" class="wy-set__importform" data-wy-confirm="确认导入此配置吗？现有配置会被替换，导入前会自动备份。">
                    <?php wp_nonce_field('wanyesea_ui_backup'); ?>
                    <input type="hidden" name="wanyesea_ui_backup_action" value="import">
                    <textarea name="import_data" class="large-text code" rows="7" maxlength="262144" placeholder="粘贴 WanYesea-UI 导出的 JSON 配置" required></textarea>
                    <p><button type="submit" class="button button-secondary">导入配置</button></p>
                </form>
            </div>
        </div>
    </section>
</div>
