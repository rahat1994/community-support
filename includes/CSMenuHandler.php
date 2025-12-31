<?php

defined('ABSPATH') or die;

/**
 * Handles menu integration for Community Support
 */
class CS_Menu_Handler {
    
    /**
     * Add menu items to topbar
     */
    public function add_topbar_menu_items($items, $scope) {
        // Only add to header scope (topbar)
        if ($scope !== 'header') {
            return $items;
        }

        $settings_permalink = CSHelper::generate_portal_url('/support');
        $page_title = apply_filters('community_support/page_title', __('Support', 'community-support'));

        // Add Support menu item to topbar
        $items[] = [
            'title' => $page_title,
            'permalink' => $settings_permalink,
            'link_classes' => 'cs_support_topbar',
            'svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>',
            'has_permission' => is_user_logged_in()
        ];

        return $items;
    }

    /**
     * Check if we're in the Fluent Community portal
     */
    public function is_fluent_community_portal() {
        // Check if we're in the portal by looking for FC-specific indicators
        if (class_exists('\FluentCommunity\App\Services\Helper')) {
            return true;
        }
        
        // Fallback check for portal page
        global $wp_query;
        if (isset($wp_query->query_vars['fluent_community_portal'])) {
            return true;
        }
        
        return false;
    }
}
