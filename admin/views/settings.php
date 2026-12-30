<?php defined('ABSPATH') || exit; ?>
<section class="gfb-panel" role="tabpanel" id="gfb-panel-connection" aria-labelledby="gfb-tab-connection"<?php echo $tab === 'connection' ? '' : ' hidden'; ?>>
    <label class="gfb-switchrow">
        <input type="checkbox" class="gfb-switch" name="enabled" value="1" <?php checked(!empty($config['enabled'])); ?>>
        <span><b>ارسال اعلان‌ها</b><small>با خاموش کردن، هیچ پاسخی به بله نمی‌رود و تنظیمات می‌ماند.</small></span>
    </label>

    <div class="gfb-field">
        <label for="gfb-token">توکن بازو</label>
        <div class="gfb-inline">
            <input id="gfb-token" dir="ltr" type="password" name="token" autocomplete="new-password" spellcheck="false" aria-describedby="gfb-token-help" placeholder="<?php echo $has_token ? '••••••••••••••••' : '123456789:AbCdEf…'; ?>">
            <?php if ($has_token) : ?><button type="button" class="gfb-btn is-danger" id="gfb-token-remove">حذف توکن</button><?php endif; ?>
        </div>
        <p id="gfb-token-help"><?php echo $has_token ? 'توکن ذخیره شده و نمایش داده نمی‌شود. فقط برای تعویض، توکن تازه را وارد کنید.' : 'توکنی که @botfather در بله هنگام ساخت بازو به شما می‌دهد.'; ?></p>
    </div>

    <div class="gfb-field">
        <label for="gfb-chat">شناسه گروه مقصد</label>
        <div class="gfb-inline">
            <input id="gfb-chat" dir="ltr" type="text" inputmode="numeric" name="chat" value="<?php echo esc_attr($config['chat']); ?>" autocomplete="off" aria-describedby="gfb-chat-help">
            <button type="button" class="gfb-btn" id="gfb-find">پیدا کردن گروه</button>
        </div>
        <div id="gfb-groups" class="gfb-groups" hidden></div>
        <p id="gfb-chat-help">بازو را عضو گروه کنید (اگر پیدا نشد، عضویت در گروه را در @botfather فعال کنید)، یک پیام در گروه بفرستید و «پیدا کردن گروه» را بزنید.</p>
    </div>

    <div class="gfb-field">
        <label for="gfb-title">عنوان پیام</label>
        <input id="gfb-title" type="text" name="title" maxlength="200" value="<?php echo esc_attr($config['title']); ?>">
        <p>خط اول هر اعلان. می‌تواند خالی باشد.</p>
    </div>

    <div class="gfb-test">
        <button type="button" class="gfb-btn" id="gfb-test">ارسال پیام آزمایشی</button>
        <span>اگر پیام برسد، همین توکن و گروه ذخیره می‌شوند.</span>
        <p class="gfb-msg" id="gfb-result" role="status" hidden></p>
    </div>
</section>
