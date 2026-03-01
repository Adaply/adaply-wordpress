<?php
/**
 * API functionality for Adaply plugin
 */

class Adaply_API {
    
    private $api_base_url;
    
    public function __construct() {
        $this->api_base_url = $this->get_api_base_url();
        add_action('wp_ajax_adaply_connect', array($this, 'handle_connect'));
        add_action('wp_ajax_adaply_disconnect', array($this, 'handle_disconnect'));
    }
    
    /**
     * Get API base URL
     */
    private function get_api_base_url() {
        if (defined('ADAPLY_API_URL')) {
            return ADAPLY_API_URL;
        }

        return 'https://adaply.io/api';
    }

    /**
     * Get SDK URL
     */
    public function get_sdk_url() {
        if (defined('ADAPLY_SDK_URL')) {
            return ADAPLY_SDK_URL;
        }

        return 'https://js.adaply.io/tag.js';
    }

    /**
     * Check if site is connected
     */
    public function is_connected() {
        $settings = get_option('adaply_settings', array());
        return isset($settings['connected']) && $settings['connected'] === true;
    }

    /**
     * Get site key
     */
    public function get_site_key() {
        $settings = get_option('adaply_settings', array());
        return isset($settings['site_key']) ? $settings['site_key'] : '';
    }
    
    /**
     * Handle AJAX connect request
     */
    public function handle_connect() {
        if (!wp_verify_nonce($_POST['nonce'], 'adaply_nonce')) {
            wp_die(__('Security check failed', 'adaply'));
        }

        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions', 'adaply'));
        }
        
        $site_key = sanitize_text_field($_POST['site_key']);
        
        if (empty($site_key)) {
            wp_send_json_error(array('message' => __('Site key is required', 'adaply')));
        }

        $result = $this->connect_site($site_key);
        
        if ($result['success']) {
            $settings = get_option('adaply_settings', array());
            $settings['site_key'] = $site_key;
            $settings['connected'] = true;
            $settings['connected_at'] = current_time('mysql');
            $settings['domain'] = get_site_url();
            
            update_option('adaply_settings', $settings);
            
            wp_send_json_success(array(
                'message' => __('Site connected successfully!', 'adaply'),
                'connected_at' => $settings['connected_at']
            ));
        } else {
            if (isset($result['status_code']) && $result['status_code'] === 422 && isset($result['errors'])) {
                status_header(422);

                $message = __('Validation failed', 'adaply');
                if (isset($result['message'])) {
                    $message = $result['message'];
                }

                wp_send_json_error(array(
                    'message' => $message,
                    'errors' => $result['errors']
                ));
            } else {
                wp_send_json_error(array('message' => $result['message']));
            }
        }
    }
    
    /**
     * Handle AJAX disconnect request
     */
    public function handle_disconnect() {
        if (!wp_verify_nonce($_POST['nonce'], 'adaply_nonce')) {
            wp_die(__('Security check failed', 'adaply'));
        }
        
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have sufficient permissions', 'adaply'));
        }
        
        $settings = get_option('adaply_settings', array());
        $site_key = isset($settings['site_key']) ? $settings['site_key'] : '';
        
        // Call disconnect API if we have a site key
        if (!empty($site_key)) {
            $result = $this->disconnect_site($site_key);
            
            if (!$result['success']) {
                wp_send_json_error(array(
                    'message' => $result['message']
                ));
            }
        }
        
        // Clear local settings regardless of API call result
        $settings['connected'] = false;
        $settings['connected_at'] = null;
        $settings['site_key'] = '';
        
        update_option('adaply_settings', $settings);
        
        wp_send_json_success(array(
            'message' => isset($result['message']) ? $result['message'] : __('Site disconnected successfully', 'adaply')
        ));
    }
    
    /**
     * Connect site to Adaply API
     */
    private function connect_site($site_key) {
        $domain = parse_url(get_site_url(), PHP_URL_HOST);
        
        $payload = array(
            'site_key' => $site_key,
            'domain' => $domain,
            'cms' => 'wordpress',
            'plugin_version' => ADAPLY_VERSION,
        );

        $response = wp_remote_post($this->api_base_url . '/plugin/handshake', array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Adaply-WordPress-Plugin/' . ADAPLY_VERSION
            ),
            'body' => wp_json_encode($payload),
        ));
        
        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            return array(
                'success' => false,
                'message' => __('Unable to connect to Adaply: ', 'adaply') . $error_message
            );
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        $data = json_decode($body, true);
        
        if ($response_code !== 200) {
            if ($response_code === 422 && isset($data['errors'])) {
                // Validation errors
                return array(
                    'success' => false,
                    'status_code' => 422,
                    'errors' => $data['errors']
                );
            } else {
                $message = isset($data['message']) ? $data['message'] : __('Request failed', 'adaply');
                return array(
                    'success' => false,
                    'message' => $message
                );
            }
        }
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'message' => __('Invalid API response', 'adaply')
            );
        }
        
        if (!isset($data['success']) || !$data['success']) {
            $message = isset($data['message']) ? $data['message'] : __('Verification failed', 'adaply');
            return array(
                'success' => false,
                'message' => $message
            );
        }
        
        return array(
            'success' => true,
            'message' => isset($data['message']) ? $data['message'] : __('Connection successful', 'adaply')
        );
    }

    /**
     * Disconnect site from Adaply API
     */
    private function disconnect_site($site_key) {
        $domain = parse_url(get_site_url(), PHP_URL_HOST);

        $payload = array(
            'site_key' => $site_key,
            'domain' => $domain,
        );

        $response = wp_remote_post($this->api_base_url . '/plugin/disconnect', array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'Adaply-WordPress-Plugin/' . ADAPLY_VERSION
            ),
            'body' => wp_json_encode($payload),
        ));

        if (is_wp_error($response)) {
            $error_message = $response->get_error_message();
            return array(
                'success' => false,
                'message' => __('Unable to disconnect from Adaply: ', 'adaply') . $error_message
            );
        }

        $response_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        $data = json_decode($body, true);

        if ($response_code !== 200) {
            $message = isset($data['message']) ? $data['message'] : __('Disconnect failed', 'adaply');
            return array(
                'success' => false,
                'message' => $message
            );
        }

        if (json_last_error() !== JSON_ERROR_NONE) {
            return array(
                'success' => false,
                'message' => __('Invalid API response', 'adaply')
            );
        }

        return array(
            'success' => isset($data['success']) ? $data['success'] : false,
            'message' => isset($data['message']) ? $data['message'] : __('Disconnected successfully', 'adaply')
        );
    }
}
