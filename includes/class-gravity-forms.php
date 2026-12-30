<?php
defined('ABSPATH') || exit;

/** خواندن فرم، فیلد و مقدار از Gravity Forms. */
class GFBale_Gravity_Forms {

    /** این نوع‌ها هرگز ارسال نمی‌شوند: یا مقدار ندارند یا حساس‌اند. */
    const BLOCKED = array(
        'password', 'creditcard', 'stripe_creditcard', 'square_creditcard', 'paypal', 'mollie',
        'hidden', 'html', 'section', 'page', 'captcha', 'submit',
    );

    public static function is_active() {
        return class_exists('GFAPI');
    }

    public static function forms() {
        return self::is_active() ? (array) GFAPI::get_forms() : array();
    }

    /** یک قاعده مشترک برای پنل و ارسال، تا چیزی که دیده می‌شود همان باشد که می‌رود. */
    public static function sendable_fields($form) {
        return array_values(array_filter((array) ($form['fields'] ?? array()), function ($field) {
            if (!is_object($field)) {
                return false;
            }
            $visibility = $field->visibility ?? '';
            if (($visibility !== '' && $visibility !== 'visible') || !empty($field->adminOnly)) {
                return false;
            }
            $input = method_exists($field, 'get_input_type') ? $field->get_input_type() : $field->type;
            return !in_array($field->type, self::BLOCKED, true) && !in_array($input, self::BLOCKED, true);
        }));
    }

    public static function is_file($field) {
        return $field->type === 'fileupload' || $field->type === 'post_image' || $field->get_input_type() === 'fileupload';
    }

    public static function label($field) {
        $label = trim(wp_strip_all_tags((string) $field->label));
        return $label !== '' ? $label : 'فیلد ' . $field->id;
    }

    /** مقدار خوانای فیلد؛ فیلد خالی رشته خالی می‌دهد و در پیام حذف می‌شود. */
    public static function value($field, $entry) {
        $value = $field->get_value_export($entry, (string) $field->id, true);
        if (is_array($value)) {
            $flat = array();
            array_walk_recursive($value, function ($item) use (&$flat) {
                if (is_scalar($item) && trim((string) $item) !== '') {
                    $flat[] = trim((string) $item);
                }
            });
            $value = implode('، ', $flat);
        }
        if (!is_scalar($value)) {
            return '';
        }
        $value = preg_replace('#<br\s*/?>|</p>#i', "\n", (string) $value);
        return trim(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES, 'UTF-8'));
    }
}
