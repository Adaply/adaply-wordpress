<?php
/**
 * Admin functionality for Adaply plugin
 */

class Adaply_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }
    
    /**
     * Add admin menu item
     */
    public function add_admin_menu() {
        add_menu_page(
            __('Adaply Settings', 'adaply'),
            'Adaply',
            'manage_options',
            'adaply-settings',
            array($this, 'render_admin_page'),
            'dashicons-admin-generic',
            30
        );
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting('adaply_settings', 'adaply_settings', array(
            'sanitize_callback' => array($this, 'sanitize_settings')
        ));
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ('toplevel_page_adaply-settings' !== $hook) {
            return;
        }
        
        wp_enqueue_style('adaply-admin', ADAPLY_PLUGIN_URL . 'assets/admin.css', array(), ADAPLY_VERSION);
        wp_enqueue_script('adaply-admin', ADAPLY_PLUGIN_URL . 'assets/admin.js', array('jquery'), ADAPLY_VERSION, true);
        wp_localize_script('adaply-admin', 'adaply_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('adaply_nonce'),
            'strings' => array(
                'connecting' => __('Connecting...', 'adaply'),
                'connected' => __('Connected successfully!', 'adaply'),
                'error' => __('Connection failed. Please try again.', 'adaply'),
                'invalid_key' => __('Please enter a valid site key.', 'adaply'),
                'disconnect_confirm' => __('Are you sure you want to disconnect from Adaply?', 'adaply'),
                'disconnecting' => __('Disconnecting...', 'adaply'),
                'validation_error' => __('Validation failed. Please check your input.', 'adaply')
            )
        ));
    }
    
    /**
     * Render admin page
     */
    public function render_admin_page() {
        $settings = get_option('adaply_settings', array());
        $site_key = isset($settings['site_key']) ? $settings['site_key'] : '';
        $connected = isset($settings['connected']) ? $settings['connected'] : false;
        $connected_at = isset($settings['connected_at']) ? $settings['connected_at'] : null;
        $domain = parse_url(get_site_url(), PHP_URL_HOST);
        ?>
        <div class="wrap">
            <h1><?php _e('Adaply Settings', 'adaply'); ?></h1>
            
            <div class="card">
                <h2><?php _e('Site Configuration', 'adaply'); ?></h2>
                
                <form method="post" action="options.php" id="adaply-settings-form">
                    <?php wp_nonce_field('adaply_settings-options'); ?>
                    <?php settings_fields('adaply_settings'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="adaply_site_key"><?php _e('Site Key', 'adaply'); ?></label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="adaply_site_key" 
                                       name="adaply_settings[site_key]" 
                                       value="<?php echo esc_attr($site_key); ?>" 
                                       class="regular-text"
                                       placeholder="<?php _e('Enter your Adaply site key', 'adaply'); ?>"
                                       <?php echo $connected ? 'readonly' : ''; ?>>
                                <p class="description">
                                    <?php _e('Enter your site key from the Adaply dashboard to connect your site.', 'adaply'); ?>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label><?php _e('Connection Status', 'adaply'); ?></label>
                            </th>
                            <td>
                                <div id="connection-status">
                                    <?php if ($connected): ?>
                                        <span class="status-connected">
                                            <span class="dashicons dashicons-yes-alt"></span>
                                            <?php _e('Connected', 'adaply'); ?>
                                        </span>
                                        <?php if ($connected_at): ?>
                                            <p class="description">
                                                <?php printf(
                                                    __('Connected on: %s', 'adaply'),
                                                    date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($connected_at))
                                                ); ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-disconnected">
                                            <span class="dashicons dashicons-no-alt"></span>
                                            <?php _e('Not Connected', 'adaply'); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label><?php _e('Domain', 'adaply'); ?></label>
                            </th>
                            <td>
                                <code><?php echo esc_html($domain); ?></code>
                                <p class="description">
                                    <?php _e('This domain will be used for site verification.', 'adaply'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <?php if (!$connected): ?>
                        <p class="submit">
                            <button type="button" id="connect-button" class="button button-primary">
                                <?php _e('Connect', 'adaply'); ?>
                            </button>
                        </p>
                    <?php else: ?>
                        <p class="submit">
                            <button type="button" id="disconnect-button" class="button">
                                <?php _e('Disconnect', 'adaply'); ?>
                            </button>
                        </p>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="card" style="margin-top: 20px;">
                <h2><?php _e('About Adaply', 'adaply'); ?></h2>
                <p>
                    <?php _e('Adaply helps you manage and optimize your website campaigns with advanced analytics and real-time editing capabilities.', 'adaply'); ?>
                </p>
                <p>
                    <a href="https://adaply.io" target="_blank" class="button button-secondary">
                        <?php _e('Visit Adaply Dashboard', 'adaply'); ?>
                    </a>
                </p>
            </div>
        </div>
        
        <style>
        .status-connected {
            color: #46b450;
            font-weight: bold;
        }
        .status-disconnected {
            color: #dc3232;
            font-weight: bold;
        }
        .card {
            background: #fff;
            border: 1px solid #ccd0d4;
            box-shadow: 0 1px 1px rgba(0,0,0,.04);
            padding: 20px;
            margin-bottom: 20px;
        }
        .card h2 {
            margin-top: 0;
            font-size: 1.3em;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        #connection-status .dashicons {
            vertical-align: middle;
            margin-right: 5px;
        }
        </style>
        <?php
    }
    
    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        if (isset($input['site_key'])) {
            $sanitized['site_key'] = sanitize_text_field($input['site_key']);
        }
        
        if (isset($input['connected'])) {
            $sanitized['connected'] = boolval($input['connected']);
        }
        
        if (isset($input['domain'])) {
            $sanitized['domain'] = esc_url_raw($input['domain']);
        }
        
        if (isset($input['connected_at'])) {
            $sanitized['connected_at'] = sanitize_text_field($input['connected_at']);
        }
        
        return $sanitized;
    }
}
