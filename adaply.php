<?php
/**
 * Plugin Name: Adaply
 * Plugin URI: https://adaply.io
 * Description: Connect your WordPress site to Adaply for advanced campaign management and analytics.
 * Version: 1.0.0
 * Author: Adaply Team
 * License: GPL v2 or later
 * Text Domain: adaply
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ADAPLY_VERSION', '1.0.0');
define('ADAPLY_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ADAPLY_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once ADAPLY_PLUGIN_DIR . 'includes/class-adaply-admin.php';
require_once ADAPLY_PLUGIN_DIR . 'includes/class-adaply-api.php';
require_once ADAPLY_PLUGIN_DIR . 'includes/class-adaply-frontend.php';

// Initialize plugin
function adaply_init() {
    new Adaply_Admin();
    new Adaply_API();
    new Adaply_Frontend();
}
add_action('plugins_loaded', 'adaply_init');

// Activation hook
register_activation_hook(__FILE__, 'adaply_activate');
function adaply_activate() {
    if (!get_option('adaply_settings')) {
        add_option('adaply_settings', array(
            'site_key' => '',
            'connected' => false,
            'domain' => get_site_url(),
            'connected_at' => null
        ));
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'adaply_deactivate');
function adaply_deactivate() {
    //
}

// Uninstall hook
register_uninstall_hook(__FILE__, 'adaply_uninstall');
function adaply_uninstall() {
    $settings = get_option('adaply_settings', array());
    $site_key = isset($settings['site_key']) ? $settings['site_key'] : '';

    if (!empty($site_key) && isset($settings['connected']) && $settings['connected'] === true) {
        $api_base_url = defined('ADAPLY_API_URL') ? ADAPLY_API_URL : 'https://adaply.io/api';
        $domain = parse_url(get_site_url(), PHP_URL_HOST);
        
        $payload = array(
            'site_key' => $site_key,
            'domain' => $domain,
        );

        wp_remote_post($api_base_url . '/plugin/disconnect', array(
            'method' => 'POST',
            'timeout' => 10,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Adaply-WordPress-Plugin/' . ADAPLY_VERSION
            ),
            'body' => wp_json_encode($payload),
        ));
    }

    delete_option('adaply_settings');
}
