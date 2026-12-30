<?php
defined('ABSPATH') || exit;

/** ارتباط با API بازوی بله. آدرس درخواست شامل توکن است و هرگز نمایش یا لاگ نمی‌شود. */
class GFBale_API {

    const BASE = 'https://tapi.bale.ai/bot';

    /** سقف رسمی بله ۴۰۹۶ نویسه است؛ کمی حاشیه برای یونیکد نگه داشته شده. */
    const MAX_TEXT = 3500;

    /**
     * @return array|WP_Error داده خطا: temporary (قابل تلاش مجدد)، ambiguous (شاید ارسال شده).
     */
    public static function call($token, $method, array $body = array(), $timeout = 10) {
        $response = wp_remote_post(self::BASE . $token . '/' . $method, array(
            'body'        => $body,
            'timeout'     => $timeout,
            'redirection' => 0,
        ));

        if (is_wp_error($response)) {
            // متن اصلی خطا ممکن است آدرس حاوی توکن را داشته باشد؛ فقط تشخیص داده می‌شود.
            // «Operation timed out» یعنی درخواست رفته ولی پاسخی نیامده؛ تکرارش پیام تکراری می‌سازد.
            $raw = $response->get_error_message();
            $connected = stripos($raw, 'Operation timed out') !== false && !preg_match('/connection (timed out|timeout)/i', $raw);
            return new WP_Error(
                'network',
                $connected ? 'بله در زمان مقرر پاسخ نداد.' : 'هاست سایت نتوانست به بله وصل شود. دسترسی هاست به tapi.bale.ai را بررسی کنید.',
                array('temporary' => !$connected, 'ambiguous' => $connected)
            );
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true, 512, JSON_BIGINT_AS_STRING);

        if (is_array($data) && !empty($data['ok']) && isset($data['result'])) {
            return is_array($data['result']) ? $data['result'] : array('value' => $data['result']);
        }

        if (is_array($data) && isset($data['error_code'])) {
            $code = (int) $data['error_code'];
        }
        return new WP_Error('api', self::explain($code), array(
            'temporary' => $code === 429 || $code >= 500,
            'ambiguous' => false,
            'code'      => $code,
        ));
    }

    private static function explain($code) {
        switch (true) {
            case $code === 401 || $code === 404:
                return 'بله این درخواست را نشناخت؛ توکن بازو یا شناسه گروه درست نیست. (کد ' . $code . ')';
            case $code === 400:
                return 'بله گروه مقصد را پیدا نکرد؛ شناسه گروه را بررسی کنید. (کد ۴۰۰)';
            case $code === 403:
                return 'بازو اجازه ارسال در این گروه را ندارد؛ آن را عضو گروه کنید. (کد ۴۰۳)';
            case $code === 429:
                return 'تعداد درخواست‌ها از حد مجاز بله بیشتر شد؛ کمی بعد دوباره امتحان کنید.';
            case $code >= 500:
                return 'سرور بله موقتاً در دسترس نیست. (کد ' . $code . ')';
            default:
                return 'پاسخ بله معتبر نبود. (کد ' . $code . ')';
        }
    }

    /** گروه‌هایی که بازو اخیراً در آن‌ها پیام دیده است: [id => title] */
    public static function find_groups($token) {
        $updates = self::call($token, 'getUpdates', array('limit' => 100));
        if (is_wp_error($updates)) {
            return $updates;
        }
        // صف از قدیمی‌ترین شروع می‌شود؛ اگر پر بود، ۱۰۰ مورد آخر هم خوانده می‌شود.
        if (count($updates) >= 100) {
            $latest = self::call($token, 'getUpdates', array('limit' => 100, 'offset' => -100));
            if (!is_wp_error($latest)) {
                $updates = array_merge($updates, $latest);
            }
        }
        $groups = array();
        foreach ($updates as $update) {
            foreach (is_array($update) ? $update : array() as $part) {
                $chat = is_array($part) ? ($part['chat'] ?? ($part['message']['chat'] ?? null)) : null;
                if (is_array($chat) && isset($chat['id']) && in_array($chat['type'] ?? '', array('group', 'supergroup'), true)) {
                    $groups[(string) $chat['id']] = sanitize_text_field((string) ($chat['title'] ?? 'گروه بدون نام'));
                }
            }
        }
        return $groups;
    }

    /** بله متن را با نشانه‌گذاری شبیه Markdown نمایش می‌دهد؛ ورودی کاربر نباید لینک جعلی بسازد. */
    public static function plain($text) {
        $text = wp_check_invalid_utf8((string) $text, true);
        $gap = "\u{200B}";
        return str_replace(array('](', '```', '**'), array(']' . $gap . '(', "`{$gap}`{$gap}`", "*{$gap}*"), $text);
    }

    /** شکستن متن بلند، ترجیحاً در انتهای خط. */
    public static function split($text) {
        $parts = array();
        while (mb_strlen($text, 'UTF-8') > self::MAX_TEXT) {
            $chunk = mb_substr($text, 0, self::MAX_TEXT, 'UTF-8');
            $break = mb_strrpos($chunk, "\n", 0, 'UTF-8');
            $length = $break && $break > self::MAX_TEXT / 2 ? $break : self::MAX_TEXT;
            $parts[] = mb_substr($text, 0, $length, 'UTF-8');
            $text = ltrim(mb_substr($text, $length, null, 'UTF-8'), "\n");
        }
        if (trim($text) !== '') {
            $parts[] = $text;
        }
        return $parts;
    }
}
