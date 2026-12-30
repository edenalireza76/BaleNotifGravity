<?php
defined('ABSPATH') || exit;

/** تصمیم درباره زمان و محتوای اعلان، صف، تلاش مجدد و جلوگیری از تکرار. */
class GFBale_Notifications {

    const HOOK = 'gfbale_deliver';
    const META = 'gfbale_state';

    /** فاصله تلاش‌های مجدد به ثانیه؛ بعد از آن ارسال متوقف می‌شود. */
    const RETRY = array(60, 300, 1800);

    const BACKUP_DELAY = 120;
    const OVERDUE_AFTER = 60;

    private static $now = array();
    private static $timeout = 10;

    public static function init() {
        add_action('gform_after_submission', array(__CLASS__, 'queue'), 10, 2);
        add_action(self::HOOK, array(__CLASS__, 'deliver'), 10, 1);
        add_action('shutdown', array(__CLASS__, 'on_shutdown'), 999);
    }

    public static function queue($entry, $form) {
        $config = GFBale_Settings::get();
        if (!self::should_send($config, $entry, $form)) {
            return;
        }
        // ارسال اصلی در پایان همین درخواست انجام می‌شود، چون بعضی هاست‌ها wp-cron.php را
        // مسدود یا محدود می‌کنند. رویداد زمان‌بندی‌شده فقط پشتیبان است.
        $entry_id = (int) $entry['id'];
        $done = wp_schedule_single_event(time() + self::BACKUP_DELAY, self::HOOK, array($entry_id), true);
        if (is_wp_error($done) && $done->get_error_code() !== 'duplicate_event') {
            GFBale_Logger::add('queue', false, array('form' => $form['id'], 'entry' => $entry_id));
        }
        self::$now[] = $entry_id;
    }

    /** پایان درخواست: اول پاسخ کاربر بسته می‌شود، بعد اعلان ارسال می‌شود. */
    public static function on_shutdown() {
        $ids = array_unique(self::$now);
        self::$now = array();
        $overdue = $ids || wp_doing_cron() ? array() : self::overdue();
        if (!$ids && !$overdue) {
            return;
        }
        self::release_visitor();
        foreach ($ids as $entry_id) {
            self::deliver($entry_id);
        }
        foreach ($overdue as $event) {
            // مثل خود وردپرس، رویداد پیش از اجرا از صف برداشته می‌شود.
            if (wp_unschedule_event($event['time'], self::HOOK, $event['args'])) {
                self::deliver($event['args'][0] ?? 0);
            }
        }
    }

    /** اگر کرون هاست کار نکند، ارسال‌های عقب‌افتاده (حداکثر ۲ مورد) با بازدید بعدی انجام می‌شوند. */
    private static function overdue() {
        $found = array();
        $crons = function_exists('_get_cron_array') ? _get_cron_array() : array();
        foreach (is_array($crons) ? $crons : array() as $time => $hooks) {
            if ($time > time() - self::OVERDUE_AFTER || count($found) >= 2) {
                break;
            }
            foreach ($hooks[self::HOOK] ?? array() as $event) {
                if (count($found) < 2) {
                    $found[] = array('time' => $time, 'args' => $event['args']);
                }
            }
        }
        return $found;
    }

    private static function release_visitor() {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        } else {
            // پاسخ را نمی‌شود زودتر بست؛ انتظار کاربر کوتاه نگه داشته می‌شود.
            self::$timeout = 5;
        }
    }

    private static function should_send($config, $entry, $form) {
        return !empty($config['enabled']) && $config['token'] !== '' && $config['chat'] !== ''
            && ($entry['status'] ?? '') === 'active'
            && in_array((int) ($form['id'] ?? 0), $config['forms'], true);
    }

    public static function deliver($entry_id) {
        $entry_id = (int) $entry_id;
        if (!GFBale_Gravity_Forms::is_active()) {
            return;
        }
        $entry = GFAPI::get_entry($entry_id);
        if (is_wp_error($entry)) {
            return;
        }
        $form = GFAPI::get_form($entry['form_id']);
        $config = GFBale_Settings::get();
        if (!$form || !self::should_send($config, $entry, $form)) {
            return;
        }

        $state = gform_get_meta($entry_id, self::META);
        $state = array_merge(array('done' => 0, 'part' => 0, 'tries' => 0), is_array($state) ? $state : array());
        if ($state['done']) {
            return;
        }
        // قفل اتمی: add_option برای نامی که وجود دارد false می‌دهد.
        $lock = 'gfbale_lock_' . $entry_id;
        if (!add_option($lock, time(), '', false)) {
            if (time() - (int) get_option($lock) < 5 * MINUTE_IN_SECONDS) {
                return;
            }
            update_option($lock, time(), false);
        }

        $log = array('form' => $form['id'], 'entry' => $entry_id);
        $start = microtime(true);
        $parts = GFBale_API::split(self::message($config, $form, $entry));
        for ($i = (int) $state['part']; $i < count($parts); $i++) {
            $result = GFBale_API::call($config['token'], 'sendMessage', array('chat_id' => $config['chat'], 'text' => $parts[$i]), self::$timeout);
            if (is_wp_error($result)) {
                $state['part'] = $i;
                self::handle_error($entry_id, $state, $result, $log);
                self::unlock($entry_id);
                return;
            }
            $state['part'] = $i + 1;
            gform_update_meta($entry_id, self::META, $state);
        }
        $state['done'] = 1;
        gform_update_meta($entry_id, self::META, $state);
        self::unlock($entry_id);
        $log['ms'] = round((microtime(true) - $start) * 1000);
        GFBale_Logger::add('sent', true, $log);
        self::note($entry_id, 'اعلان به گروه بله ارسال شد.');
    }

    private static function unlock($entry_id) {
        delete_option('gfbale_lock_' . $entry_id);
        wp_clear_scheduled_hook(self::HOOK, array($entry_id)); // رویداد پشتیبان دیگر لازم نیست.
    }

    private static function handle_error($entry_id, $state, $error, $log) {
        $info = (array) $error->get_error_data();
        $log['note'] = $error->get_error_message();

        if (!empty($info['ambiguous'])) {
            // شاید پیام رسیده باشد؛ برای جلوگیری از پیام تکراری دوباره ارسال نمی‌شود.
            $state['done'] = 1;
            gform_update_meta($entry_id, self::META, $state);
            GFBale_Logger::add('unknown', false, $log);
            self::note($entry_id, 'بله پاسخی نداد؛ معلوم نیست اعلان رسیده باشد. گروه را بررسی کنید.');
            return;
        }

        if (!empty($info['temporary']) && isset(self::RETRY[$state['tries']])) {
            $delay = self::RETRY[$state['tries']];
            $state['tries']++;
            gform_update_meta($entry_id, self::META, $state);
            // آرگومان دوم، رویداد را از رویداد اول متمایز می‌کند تا وردپرس آن را تکراری نداند.
            wp_schedule_single_event(time() + $delay, self::HOOK, array($entry_id, $state['tries']));
            GFBale_Logger::add('retry', false, $log);
            return;
        }

        gform_update_meta($entry_id, self::META, $state);
        GFBale_Logger::add('failed', false, $log);
        self::note($entry_id, 'اعلان بله ارسال نشد: ' . $error->get_error_message());
    }

    public static function message($config, $form, $entry) {
        $lines = array();
        if (trim($config['title']) !== '') {
            $lines[] = trim($config['title']);
            $lines[] = '';
        }
        $chosen = array_map('strval', (array) ($config['fields'][(int) $form['id']] ?? array()));
        foreach (GFBale_Gravity_Forms::sendable_fields($form) as $field) {
            if (!in_array((string) $field->id, $chosen, true)) {
                continue;
            }
            $value = GFBale_Gravity_Forms::value($field, $entry);
            if ($value !== '') {
                $lines[] = GFBale_Gravity_Forms::label($field) . ': ' . $value;
            }
        }
        $lines[] = '';
        $lines[] = 'منبع: ' . wp_strip_all_tags($form['title']);
        $lines[] = 'شماره ثبت: ' . (int) $entry['id'];
        return GFBale_API::plain(implode("\n", $lines));
    }

    private static function note($entry_id, $message) {
        GFAPI::add_note($entry_id, 0, 'اعلان بله', $message);
    }
}
