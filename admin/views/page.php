<?php
/**
 * @var array $config
 * @var array $forms
 * @var bool $has_gf
 * @var array $log
 * @var mixed $notice
 * @var string $tab
 */
defined('ABSPATH') || exit;

$has_token = $config['token'] !== '';
$active_count = count(array_intersect($config['forms'], array_map(function ($form) {
    return (int) $form['id'];
}, $forms)));
$tabs = array('connection' => 'اتصال و تنظیمات', 'forms' => 'فرم‌ها و فیلدها', 'log' => 'گزارش ارسال', 'guide' => 'راهنما و درباره');
?>
<div class="wrap gfb" dir="rtl">
    <h1 class="screen-reader-text">اعلان گرویتی فرم در بله</h1>
    <hr class="wp-header-end">

    <header class="gfb-head">
        <div class="gfb-head__title">
            <strong>اعلان گرویتی فرم در بله</strong>
            <span>پاسخ فرم‌های سایت، همان لحظه در گروه بله شما</span>
        </div>
        <ol class="gfb-route" aria-label="وضعیت اتصال">
            <li id="gfb-step-bot" class="<?php echo $config['bot'] !== '' ? 'is-ok' : ($has_token ? 'is-wait' : ''); ?>">
                <b>بازو</b><span><?php echo esc_html($config['bot'] !== '' ? $config['bot'] : ($has_token ? 'هنوز آزمایش نشده' : 'توکن وارد نشده')); ?></span>
            </li>
            <li id="gfb-step-group" class="<?php echo $config['group'] !== '' ? 'is-ok' : ($config['chat'] !== '' ? 'is-wait' : ''); ?>">
                <b>گروه مقصد</b><span><?php echo esc_html($config['group'] !== '' ? $config['group'] : ($config['chat'] !== '' ? 'هنوز آزمایش نشده' : 'مشخص نشده')); ?></span>
            </li>
            <li id="gfb-step-forms" class="<?php echo $active_count ? 'is-ok' : ''; ?>">
                <b>فرم‌ها</b><span><?php echo $active_count ? esc_html(number_format_i18n($active_count) . ' فرم فعال') : 'فرمی انتخاب نشده'; ?></span>
            </li>
        </ol>
    </header>

    <?php if (!$has_gf) : ?>
        <p class="gfb-msg is-warn">افزونه Gravity Forms فعال نیست. برای ارسال اعلان، آن را نصب و فعال کنید. تنظیمات فعلی شما حفظ می‌شود.</p>
    <?php endif; ?>
    <?php if (is_array($notice)) : ?>
        <p class="gfb-msg <?php echo $notice['ok'] ? 'is-ok' : 'is-bad'; ?>" role="status"><?php echo esc_html($notice['text']); ?></p>
    <?php endif; ?>

    <div class="gfb-tabs" role="tablist" aria-label="بخش‌های تنظیمات">
        <?php foreach ($tabs as $key => $name) : ?>
            <button type="button" role="tab" id="gfb-tab-<?php echo esc_attr($key); ?>" aria-controls="gfb-panel-<?php echo esc_attr($key); ?>" data-tab="<?php echo esc_attr($key); ?>" aria-selected="<?php echo $tab === $key ? 'true' : 'false'; ?>" tabindex="<?php echo $tab === $key ? '0' : '-1'; ?>"><?php echo esc_html($name); ?></button>
        <?php endforeach; ?>
    </div>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="gfb-form">
        <input type="hidden" name="action" value="gfbale_save">
        <input type="hidden" name="tab" id="gfb-current-tab" value="<?php echo esc_attr($tab); ?>">
        <input type="hidden" name="remove_token" id="gfb-remove-token" value="">
        <?php wp_nonce_field(GFBale_Admin::NONCE); ?>

        <div class="gfb-work" id="gfb-work"<?php echo in_array($tab, array('log', 'guide'), true) ? ' hidden' : ''; ?>>
            <div class="gfb-main">
                <?php
                require GFBALE_DIR . 'admin/views/settings.php';
                require GFBALE_DIR . 'admin/views/forms-fields.php';
                ?>
                <div class="gfb-save">
                    <button type="submit" class="gfb-btn is-primary">ذخیره تنظیمات</button>
                    <span id="gfb-dirty" hidden>تغییرات هنوز ذخیره نشده‌اند.</span>
                </div>
            </div>

            <aside class="gfb-preview" aria-label="پیش‌نمایش پیام">
                <div class="gfb-chat">
                    <div class="gfb-chat__bar">
                        <b id="gfb-pv-group"><?php echo esc_html($config['group'] !== '' ? $config['group'] : 'گروه شما در بله'); ?></b>
                    </div>
                    <div class="gfb-chat__body">
                        <div class="gfb-bubble">
                            <span class="gfb-bubble__from" id="gfb-pv-bot"><?php echo esc_html($config['bot'] !== '' ? $config['bot'] : 'بازوی شما'); ?></span>
                            <div id="gfb-pv-text"></div>
                        </div>
                    </div>
                </div>
                <p>پیش‌نمایش با مقدارهای نمونه. فیلدهای خالی در پیام نمی‌آیند.</p>
            </aside>
        </div>
    </form>

    <?php
    require GFBALE_DIR . 'admin/views/log.php';
    require GFBALE_DIR . 'admin/views/help-about.php';
    ?>
</div>
