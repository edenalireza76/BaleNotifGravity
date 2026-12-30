<?php
defined('WP_UNINSTALL_PLUGIN') || exit;

global $wpdb;
delete_option('gfbale_config');
delete_option('gfbale_log');
wp_unschedule_hook('gfbale_deliver');
wp_unschedule_hook('gfbale_prune_log');
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('gfbale_lock_') . '%'));
