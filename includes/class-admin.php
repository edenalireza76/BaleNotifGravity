<?php
defined('ABSPATH') || exit;

/** صفحه مدیریت، ذخیره تنظیمات و درخواست‌های AJAX. */
class GFBale_Admin {

    const PAGE = 'gf-bale';
    const NONCE = 'gfbale_admin';
    const TABS = array('connection', 'forms', 'log', 'guide');

    private static $hook = '';

    public static function init() {
        // بعد از Gravity Forms (اولویت ۱۰)؛ زیرمنویی که قبل از منوی مادر ثبت شود باز نمی‌شود.
        add_action('admin_menu', array(__CLASS__, 'menu'), 20);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('admin_post_gfbale_save', array(__CLASS__, 'save'));
        add_action('wp_ajax_gfbale_test', array(__CLASS__, 'ajax_test'));
        add_action('wp_ajax_gfbale_groups', array(__CLASS__, 'ajax_groups'));
        add_action('wp_ajax_gfbale_clear_log', array(__CLASS__, 'ajax_clear_log'));
        add_filter('plugin_action_links_' . plugin_basename(GFBALE_FILE), function ($links) {
            array_unshift($links, '<a href="' . esc_url(self::url()) . '">تنظیمات</a>');
            return $links;
        });
    }

    public static function url(array $args = array()) {
        return add_query_arg(array('page' => self::PAGE) + $args, admin_url('admin.php'));
    }

    public static function menu() {
        $render = array(__CLASS__, 'render');
        if (GFBale_Gravity_Forms::is_active()) {
            self::$hook = add_submenu_page('gf_edit_forms', 'اعلان فرم در بله', 'اعلان در بله', 'manage_options', self::PAGE, $render);
        } else {
            self::$hook = add_menu_page('اعلان فرم در بله', 'اعلان فرم در بله', 'manage_options', self::PAGE, $render, 'dashicons-email-alt', 58);
        }
    }

    public static function assets($hook) {
        if ($hook !== self::$hook) {
            return;
        }
        wp_enqueue_style('gfbale-admin', GFBALE_URL . 'admin/css/admin.css', array(), GFBALE_VERSION);
        wp_enqueue_script('gfbale-admin', GFBALE_URL . 'admin/js/admin.js', array(), GFBALE_VERSION, true);
        wp_localize_script('gfbale-admin', 'gfbaleAdmin', array(
            'ajax'  => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce(self::NONCE),
        ));
    }

    public static function render() {
        if (!current_user_can('manage_options')) {
            return;
        }
        $config = GFBale_Settings::get();
        $forms = GFBale_Gravity_Forms::forms();
        $has_gf = GFBale_Gravity_Forms::is_active();
        $log = GFBale_Logger::all();
        $notice = get_transient('gfbale_notice_' . get_current_user_id());
        delete_transient('gfbale_notice_' . get_current_user_id());
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فقط انتخاب تب.
        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key($_GET['tab']) : '';
        $tab = in_array($tab, self::TABS, true) ? $tab : 'connection';
        require GFBALE_DIR . 'admin/views/page.php';
    }

    public static function save() {
        if (!current_user_can('manage_options')) {
            wp_die('شما اجازه تغییر این تنظیمات را ندارید.', '', array('response' => 403));
        }
        check_admin_referer(self::NONCE);

        $config = GFBale_Settings::get();
        $errors = array();

        $config['enabled'] = isset($_POST['enabled']) ? 1 : 0;
        $config['title'] = mb_substr(sanitize_text_field(GFBale_Settings::post_text('title')), 0, 200, 'UTF-8');

        $token = GFBale_Settings::post_text('token');
        if (GFBale_Settings::post_text('remove_token') === '1') {
            $config['token'] = $config['bot'] = $config['group'] = '';
        } elseif ($token !== '' && !GFBale_Settings::is_token($token)) {
            $errors[] = 'توکن ذخیره نشد؛ قالب آن درست نیست. توکن بازو شبیه 123456789:AbCd… است.';
        } elseif ($token !== '') {
            $bot = GFBale_API::call($token, 'getMe');
            $config['group'] = $token === $config['token'] ? $config['group'] : '';
            $config['token'] = $token;
            $config['bot'] = is_wp_error($bot) ? '' : self::bot_name($bot);
            if (is_wp_error($bot)) {
                $errors[] = 'توکن ذخیره شد ولی تأیید نشد: ' . $bot->get_error_message();
            }
        }

        $chat = GFBale_Settings::latin_digits(GFBale_Settings::post_text('chat'));
        if ($chat !== '' && !GFBale_Settings::is_chat_id($chat)) {
            $errors[] = 'شناسه گروه ذخیره نشد؛ فقط عدد مجاز است.';
        } elseif ($chat !== $config['chat']) {
            $config['chat'] = $chat;
            $config['group'] = '';
        }

        // با غیرفعال بودن Gravity Forms فهرستی در صفحه نیست؛ انتخاب‌های قبلی نباید پاک شوند.
        if (GFBale_Gravity_Forms::is_active()) {
            $config = self::read_forms($config);
        }

        GFBale_Settings::save($config);
        set_transient('gfbale_notice_' . get_current_user_id(), array(
            'ok'   => !$errors,
            'text' => $errors ? implode(' ', $errors) : 'تنظیمات ذخیره شد.',
        ), MINUTE_IN_SECONDS);

        $tab = sanitize_key(GFBale_Settings::post_text('tab'));
        wp_safe_redirect(self::url(in_array($tab, self::TABS, true) ? array('tab' => $tab) : array()));
        exit;
    }

    private static function read_forms($config) {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- در save() بررسی شده.
        $on = isset($_POST['forms']) && is_array($_POST['forms']) ? array_map('absint', array_filter($_POST['forms'], 'is_scalar')) : array();
        $posted = isset($_POST['fields']) && is_array($_POST['fields']) ? wp_unslash($_POST['fields']) : array();
        // phpcs:enable
        $config['forms'] = array();
        foreach (GFBale_Gravity_Forms::forms() as $form) {
            $id = (int) $form['id'];
            if (in_array($id, $on, true)) {
                $config['forms'][] = $id;
            }
            if (isset($posted[$id]) && is_string($posted[$id])) {
                $allowed = array_map(function ($field) {
                    return (string) $field->id;
                }, GFBale_Gravity_Forms::sendable_fields($form));
                $config['fields'][$id] = array_values(array_intersect($allowed, explode(',', $posted[$id])));
            }
        }
        return $config;
    }

    private static function bot_name($bot) {
        return sanitize_text_field($bot['username'] ?? '') ?: sanitize_text_field($bot['first_name'] ?? 'بازو');
    }

    private static function guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error('شما اجازه این کار را ندارید.', 403);
        }
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
            wp_send_json_error('نشست شما منقضی شده؛ صفحه را تازه کنید.', 403);
        }
    }

    /** توکن تازه واردشده، یا توکن ذخیره‌شده. */
    private static function request_token($config) {
        $token = GFBale_Settings::post_text('token');
        if ($token === '') {
            $token = $config['token'];
        }
        if ($token === '') {
            wp_send_json_error('ابتدا توکن بازو را وارد کنید.');
        }
        if (!GFBale_Settings::is_token($token)) {
            wp_send_json_error('قالب توکن درست نیست. توکن بازو شبیه 123456789:AbCd… است.');
        }
        return $token;
    }

    public static function ajax_test() {
        self::guard();
        $config = GFBale_Settings::get();
        $token = self::request_token($config);
        $chat = GFBale_Settings::latin_digits(GFBale_Settings::post_text('chat'));
        if (!GFBale_Settings::is_chat_id($chat)) {
            wp_send_json_error('شناسه عددی گروه را وارد کنید یا «پیدا کردن گروه» را بزنید.');
        }
        $bot = GFBale_API::call($token, 'getMe');
        if (is_wp_error($bot)) {
            GFBale_Logger::add('test', false, array('note' => $bot->get_error_message()));
            wp_send_json_error($bot->get_error_message());
        }
        $title = sanitize_text_field(GFBale_Settings::post_text('title'));
        $start = microtime(true);
        $result = GFBale_API::call($token, 'sendMessage', array(
            'chat_id' => $chat,
            'text'    => GFBale_API::plain(($title !== '' ? $title . "\n\n" : '') . "این یک پیام آزمایشی است.\nاتصال سایت به این گروه درست کار می‌کند.\n\nمنبع: " . wp_parse_url(home_url(), PHP_URL_HOST)),
        ));
        if (is_wp_error($result)) {
            GFBale_Logger::add('test', false, array('note' => $result->get_error_message()));
            wp_send_json_error($result->get_error_message());
        }
        GFBale_Logger::add('test', true, array('ms' => round((microtime(true) - $start) * 1000)));

        $config['token'] = $token;
        $config['bot'] = self::bot_name($bot);
        $config['chat'] = $chat;
        // پاسخ sendMessage در بله نام گروه را ندارد؛ جداگانه پرسیده می‌شود.
        $info = GFBale_API::call($token, 'getChat', array('chat_id' => $chat));
        $name = is_wp_error($info) ? '' : sanitize_text_field($info['title'] ?? '');
        $config['group'] = $name !== '' ? $name : 'گروه ' . $chat;
        GFBale_Settings::save($config);
        wp_send_json_success(array('bot' => $config['bot'], 'group' => $config['group']));
    }

    public static function ajax_groups() {
        self::guard();
        $groups = GFBale_API::find_groups(self::request_token(GFBale_Settings::get()));
        if (is_wp_error($groups)) {
            wp_send_json_error($groups->get_error_message());
        }
        $list = array();
        foreach ($groups as $id => $title) {
            $list[] = array('id' => (string) $id, 'title' => $title);
        }
        wp_send_json_success($list);
    }

    public static function ajax_clear_log() {
        self::guard();
        GFBale_Logger::clear();
        wp_send_json_success();
    }
}
