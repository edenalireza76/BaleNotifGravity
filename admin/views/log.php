<?php defined('ABSPATH') || exit; ?>
<section class="gfb-panel gfb-wide" role="tabpanel" id="gfb-panel-log" aria-labelledby="gfb-tab-log"<?php echo $tab === 'log' ? '' : ' hidden'; ?>>
    <?php if (!$log) : ?>
        <div class="gfb-empty"><b>هنوز ارسالی ثبت نشده</b><p>بعد از اولین پیام آزمایشی یا ثبت فرم، نتیجه اینجا می‌آید.</p></div>
    <?php else : ?>
        <div class="gfb-logbar"><p>۱۰۰ رویداد آخر، حداکثر تا ۷ روز. متن پاسخ‌ها و توکن اینجا ذخیره نمی‌شود.</p><button type="button" class="gfb-btn" id="gfb-log-clear">پاک کردن گزارش</button></div>
        <div class="gfb-tablewrap"><table class="gfb-table">
            <thead><tr><th>زمان</th><th>رویداد</th><th>فرم</th><th>شماره ثبت</th><th>مدت</th><th>توضیح</th></tr></thead>
            <tbody>
            <?php foreach ($log as $row) : ?>
                <tr>
                    <td><?php echo esc_html(wp_date('Y/m/d H:i', $row['time'])); ?></td>
                    <td><span class="gfb-tag <?php echo $row['ok'] ? 'is-ok' : ($row['event'] === 'retry' ? 'is-warn' : 'is-bad'); ?>"><?php echo esc_html(GFBale_Logger::label($row['event'])); ?></span></td>
                    <td><?php echo $row['form'] ? esc_html($row['form']) : '—'; ?></td>
                    <td><?php if ($row['entry']) : ?><a href="<?php echo esc_url(admin_url('admin.php?page=gf_entries&view=entry&id=' . $row['form'] . '&lid=' . $row['entry'])); ?>"><?php echo esc_html($row['entry']); ?></a><?php else : ?>—<?php endif; ?></td>
                    <td><?php echo $row['ms'] ? esc_html(number_format_i18n($row['ms'] / 1000, 1) . ' ثانیه') : '—'; ?></td>
                    <td><?php echo esc_html($row['note']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
