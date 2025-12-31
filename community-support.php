<?php
/*
Plugin Name: Community Support
Description: Integrates Fluent Support portal into Fluent Community
Version: 1.0.0
Author: Rahat Baksh
Author URI: github.com/rahat1994
Text Domain: community-support
*/

defined('ABSPATH') or die;

// Include helper classes
include_once plugin_dir_path(__FILE__) . 'includes/CSHelper.php';
include_once plugin_dir_path(__FILE__) . 'includes/CSShortcodeHandler.php';
include_once plugin_dir_path(__FILE__) . 'includes/CSMenuHandler.php';
include_once plugin_dir_path(__FILE__) . 'includes/CSFrontendHandler.php';

class Community_Support {
    private static $instance = null;
    private $menu_handler;
    private $frontend_handler;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Initialize handlers
        $this->menu_handler = new CS_Menu_Handler();
        $this->frontend_handler = new CS_Frontend_Handler();
        
        // Add custom routes to Fluent Community router
        add_action('fluent_community/portal_head', [$this->frontend_handler, 'inject_routes_and_components']);
        
        // Add to Fluent Community topbar menu
        add_filter('fluent_community/main_menu_items', [$this->menu_handler, 'add_topbar_menu_items'], 10, 2);
    }

} // End class Community_Support

/**
 * Initialize the Community_Support plugin
 */
function community_support_init() {
    // Check if Fluent Support is active
    if (!class_exists('FluentSupport\App\Hooks\Handlers\CustomerPortalHandler')) {
        return;
    }
    
    Community_Support::instance();
}
add_action('plugins_loaded', 'community_support_init', 20);
