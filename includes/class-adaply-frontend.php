<?php
/**
 * Frontend functionality for Adaply plugin
 */

class Adaply_Frontend {
    
    private $api;
    
    public function __construct() {
        $this->api = new Adaply_API();
        
        // Only load if connected
        if ($this->api->is_connected()) {
            add_action('wp_head', array($this, 'inject_sdk_script'), 1);
        }
    }
    
    /**
     * Inject Adaply SDK script into all pages
     */
    public function inject_sdk_script() {
        $site_key = $this->api->get_site_key();
        $sdk_url = $this->api->get_sdk_url();
        
        if (empty($site_key)) {
            return;
        }

        echo '<!-- Adaply SDK -->' . "\n";
        echo '<script>' . "\n";
        echo 'window.CampaignSDK = window.CampaignSDK || [];' . "\n";
        echo 'window.CampaignSDK.push([\'init\', \'' . esc_js($site_key) . '\']);' . "\n";
        echo '</script>' . "\n";
        echo '<script src="' . esc_url($sdk_url) . '" async></script>' . "\n";
        echo '<!-- End Adaply SDK -->' . "\n";
    }
}
