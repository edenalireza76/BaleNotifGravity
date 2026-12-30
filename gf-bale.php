<?php
/**
 * Plugin Name: اعلان گرویتی فرم در بله
 * Description: ارسال خودکار پاسخ فرم‌های Gravity Forms به گروه بله، با انتخاب فرم و فیلد.
 * Version: 1.4.1
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Author: Alireza Moghimian
 * Author URI: https://alirezamoghimian.ir
 * Plugin URI: https://alirezamoghimian.ir
 * License: GPL-2.0-or-later
 */

defined('ABSPATH') || exit;

// اگر نسخه دیگری از همین افزونه در پوشه‌ای متفاوت فعال باشد، دوبار بارگذاری نشود.
if (defined('GFBALE_VERSION') || function_exists('gfbale_api')) {
    return;
}

define('GFBALE_VERSION', '1.4.1');
define('GFBALE_FILE', __FILE__);
define('GFBALE_DIR', plugin_dir_path(__FILE__));
define('GFBALE_URL', plugin_dir_url(__FILE__));

require_once GFBALE_DIR . 'includes/class-settings.php';
require_once GFBALE_DIR . 'includes/class-logger.php';
require_once GFBALE_DIR . 'includes/class-bale-api.php';
require_once GFBALE_DIR . 'includes/class-gravity-forms.php';
require_once GFBALE_DIR . 'includes/class-notifications.php';
require_once GFBALE_DIR . 'includes/class-admin.php';
require_once GFBALE_DIR . 'includes/class-plugin.php';

register_deactivation_hook(__FILE__, array('GFBale_Plugin', 'deactivate'));
GFBale_Plugin::init();
