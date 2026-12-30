<?php
defined('ABSPATH') || exit;

/** گزارش کوتاه رویدادها؛ بدون توکن، محتوای فرم یا اطلاعات شخصی. */
class GFBale_Logger {

    const OPTION = 'gfbale_log';
    const HOOK = 'gfbale_prune_log';
    const LIMIT = 100;
    const DAYS = 7;

    public static function init() {
        add_action(self::HOOK, array(__CLASS__, 'prune'));
        add_action('admin_init', function () {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::HOOK);
            }
        });
    }

    public static function add($event, $ok, array $data = array()) {
        $rows = self::all();
        array_unshift($rows, array(
            'time'  => time(),
            'event' => sanitize_key($event),
            'ok'    => $ok ? 1 : 0,
            'form'  => (int) ($data['form'] ?? 0),
            'entry' => (int) ($data['entry'] ?? 0),
            'ms'    => (int) ($data['ms'] ?? 0),
            'note'  => sanitize_text_field($data['note'] ?? ''),
        ));
        update_option(self::OPTION, array_slice($rows, 0, self::LIMIT), false);
    }

    public static function all() {
        $rows = get_option(self::OPTION, array());
        $since = time() - self::DAYS * DAY_IN_SECONDS;
        return array_values(array_filter(is_array($rows) ? $rows : array(), function ($row) use ($since) {
            return ($row['time'] ?? 0) >= $since;
        }));
    }

    public static function prune() {
        update_option(self::OPTION, self::all(), false);
    }

    public static function clear() {
        delete_option(self::OPTION);
    }

    public static function label($event) {
        $labels = array(
            'sent'    => 'ارسال اعلان',
            'failed'  => 'ارسال ناموفق',
            'retry'   => 'تلاش دوباره در صف',
            'unknown' => 'نتیجه نامشخص',
            'test'    => 'پیام آزمایشی',
            'queue'   => 'ثبت در صف',
        );
        return $labels[$event] ?? $event;
    }
}
