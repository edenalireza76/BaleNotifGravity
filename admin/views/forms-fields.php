<?php defined('ABSPATH') || exit; ?>
<section class="gfb-panel" role="tabpanel" id="gfb-panel-forms" aria-labelledby="gfb-tab-forms"<?php echo $tab === 'forms' ? '' : ' hidden'; ?>>
    <?php if (!$forms) : ?>
        <div class="gfb-empty">
            <b><?php echo $has_gf ? 'هنوز فرمی نساخته‌اید' : 'Gravity Forms فعال نیست'; ?></b>
            <p><?php echo $has_gf ? 'بعد از ساختن اولین فرم، اینجا انتخابش کنید.' : 'بعد از فعال کردن آن، فرم‌ها اینجا دیده می‌شوند.'; ?></p>
            <?php if ($has_gf) : ?><a class="gfb-btn" href="<?php echo esc_url(admin_url('admin.php?page=gf_new_form')); ?>">ساخت فرم</a><?php endif; ?>
        </div>
    <?php else : ?>
        <p class="gfb-lead">هر فرم را روشن کنید و فیلدهایی را که باید در پیام بیایند انتخاب کنید. فیلدهای رمز عبور، پرداخت و پنهان هرگز ارسال نمی‌شوند.</p>
        <?php foreach ($forms as $form) :
            $form_id = (int) $form['id'];
            $on = in_array($form_id, $config['forms'], true);
            $fields = GFBale_Gravity_Forms::sendable_fields($form);
            $known = isset($config['fields'][$form_id]);
            $chosen = array();
            foreach ($fields as $field) {
                // فرم تازه: همه فیلدها پیشنهاد می‌شوند، جز فایل که لینک عمومی دارد.
                if ($known ? in_array((string) $field->id, array_map('strval', (array) $config['fields'][$form_id]), true) : !GFBale_Gravity_Forms::is_file($field)) {
                    $chosen[] = (string) $field->id;
                }
            }
            ?>
            <div class="gfb-formbox<?php echo $on ? ' is-on' : ''; ?>" data-title="<?php echo esc_attr($form['title']); ?>">
                <div class="gfb-formbox__head">
                    <label>
                        <input type="checkbox" class="gfb-switch" name="forms[]" value="<?php echo esc_attr($form_id); ?>" <?php checked($on); ?>>
                        <b><?php echo esc_html($form['title']); ?></b>
                    </label>
                    <span class="gfb-count"></span>
                </div>
                <input type="hidden" class="gfb-fieldlist" name="fields[<?php echo esc_attr($form_id); ?>]" value="<?php echo esc_attr(implode(',', $chosen)); ?>">
                <div class="gfb-formbox__body"<?php echo $on ? '' : ' hidden'; ?>>
                    <?php if ($fields) : ?>
                        <div class="gfb-chips">
                            <?php foreach ($fields as $field) :
                                $is_file = GFBale_Gravity_Forms::is_file($field); ?>
                                <label class="gfb-chip"><input type="checkbox" data-type="<?php echo esc_attr($field->type); ?>" data-label="<?php echo esc_attr(GFBale_Gravity_Forms::label($field)); ?>" value="<?php echo esc_attr($field->id); ?>" <?php checked(in_array((string) $field->id, $chosen, true)); ?>><span><?php echo esc_html(GFBale_Gravity_Forms::label($field)); ?><?php if ($is_file) : ?> <em>لینک فایل</em><?php endif; ?></span></label>
                            <?php endforeach; ?>
                        </div>
                        <div class="gfb-bulk"><button type="button" data-all="1">انتخاب همه</button><button type="button" data-all="0">پاک کردن انتخاب‌ها</button></div>
                        <p class="gfb-none" hidden>فیلدی انتخاب نشده؛ اعلان فقط عنوان، نام فرم و شماره ثبت را دارد.</p>
                    <?php else : ?>
                        <p>این فرم فیلد قابل‌ارسالی ندارد.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <p class="gfb-lead">فیلدی که بعداً به فرم اضافه کنید تا زمانی که اینجا انتخابش نکنید ارسال نمی‌شود.</p>
    <?php endif; ?>
</section>
