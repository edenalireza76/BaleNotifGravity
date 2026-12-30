<?php
defined('ABSPATH') || exit;

/** خواندن، اعتبارسنجی و ذخیره تنظیمات. */
class GFBale_Settings {

    const OPTION = 'gfbale_config';
    const SCHEMA = 2;

    public static function defaults() {
        return array(
            'schema'  => self::SCHEMA,
            'token'   => '',
            'bot'     => '',
            'chat'    => '',
            'group'   => '',
            'enabled' => 1,
            'title'   => 'ثبت فرم جدید',
            'forms'   => array(),
            'fields'  => array(),
        );
    }

    public static function get() {
        $saved = get_option(self::OPTION);
        $config = array_merge(self::defaults(), is_array($saved) ? $saved : array());
        $config['forms'] = array_map('intval', (array) $config['forms']);
        $config['fields'] = is_array($config['fields']) ? $config['fields'] : array();
        return $config;
    }

    public static function save(array $config) {
        // تا وقتی Gravity Forms غیرفعال است مهاجرت فیلدهای نسخه قبل ممکن نیست؛ نشانه‌اش حفظ شود.
        $old = get_option(self::OPTION);
        $pending = is_array($old) && (int) ($old['schema'] ?? 1) < self::SCHEMA && !GFBale_Gravity_Forms::is_active();
        $config['schema'] = $pending ? 1 : self::SCHEMA;
        update_option(self::OPTION, array_intersect_key($config, self::defaults()), false);
    }

    /**
     * در نسخه 1.2 «هیچ فیلدی انتخاب نشده» یعنی «همه فیلدها». حالا فقط فیلدهای
     * انتخاب‌شده ارسال می‌شوند، پس همان رفتار قبلی به فهرست صریح تبدیل می‌شود.
     */
    public static function maybe_migrate() {
        $saved = get_option(self::OPTION);
        if (!is_array($saved) || (int) ($saved['schema'] ?? 1) >= self::SCHEMA || !GFBale_Gravity_Forms::is_active()) {
            return;
        }
        $config = self::get();
        foreach ($config['forms'] as $form_id) {
            if (isset($config['fields'][$form_id])) {
                continue;
            }
            $form = GFAPI::get_form($form_id);
            if ($form) {
                $config['fields'][$form_id] = array_map(function ($field) {
                    return (string) $field->id;
                }, GFBale_Gravity_Forms::sendable_fields($form));
            }
        }
        self::save($config);
    }

    /** خواندن امن یک مقدار متنی از POST؛ آرایه به‌جای متن خطای بحرانی نمی‌سازد. */
    public static function post_text($key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce در فراخواننده بررسی می‌شود.
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim(wp_unslash($value)) : '';
    }

    /** تبدیل ارقام فارسی و عربی به لاتین. */
    public static function latin_digits($text) {
        return str_replace(
            array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩','−'),
            array('0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9','-'),
            $text
        );
    }

    public static function is_token($token) {
        return (bool) preg_match('/^[0-9]{3,20}:[A-Za-z0-9_-]{10,200}$/D', $token);
    }

    public static function is_chat_id($chat) {
        return (bool) preg_match('/^-?[0-9]{1,20}$/D', $chat);
    }
}
