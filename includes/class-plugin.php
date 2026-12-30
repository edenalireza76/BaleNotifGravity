<?php
defined('ABSPATH') || exit;

/** راه‌اندازی افزونه و اتصال ماژول‌ها. */
class GFBale_Plugin {

    public static function init() {
        // اولویت ۲۰ تا Gravity Forms بارگذاری شده باشد.
        add_action('init', array('GFBale_Settings', 'maybe_migrate'), 20);
        GFBale_Notifications::init();
        GFBale_Logger::init();
        if (is_admin()) {
            GFBale_Admin::init();
        }
    }

    public static function deactivate() {
        wp_unschedule_hook(GFBale_Notifications::HOOK);
        wp_unschedule_hook(GFBale_Logger::HOOK);
    }
}
