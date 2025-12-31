<?php

defined('ABSPATH') or die;

/**
 * Handles shortcode processing for Community Support
 */
class CS_Shortcode_Handler {
    
    /**
     * Get Fluent Support portal shortcode content with styles and scripts
     */
    public function get_shortcode_content() {
        // Check if Fluent Support is active
        if (!class_exists('FluentSupport\App\Hooks\Handlers\CustomerPortalHandler')) {
            $message = '<div class="cs-notice cs-error"><p>' . 
                      __('Fluent Support plugin is required for this functionality.', 'community-support') . 
                      '</p></div>';
            return apply_filters('community_support_missing_plugin_message', $message);
        }

        try {
            // Execute the shortcode
            $shortcode = '[fluent_support_portal]';
            $raw_content = do_shortcode($shortcode);
            
            // Process the content to ensure all assets are loaded
            $processed_content = $this->process_shortcode_content($raw_content);
            
            // Allow filtering of final content
            return apply_filters('community_support_shortcode_content', $processed_content);
            
        } catch (Exception $e) {
            $error_message = '<div class="cs-notice cs-error"><p>' . 
                           __('Error loading support portal: ', 'community-support') . esc_html($e->getMessage()) . 
                           '</p></div>';
            return apply_filters('community_support_error_message', $error_message, $e);
        }
    }

    /**
     * Process shortcode content to handle assets and make it embed-ready
     */
    private function process_shortcode_content($content) {
        // Convert relative URLs to absolute URLs
        $site_url = get_site_url();
        
        // Convert relative URLs in src attributes
        $content = preg_replace('/src=["\']\/([^"\']*)["\']/', 'src="' . $site_url . '/$1"', $content);
        
        // Convert relative URLs in href attributes  
        $content = preg_replace('/href=["\']\/([^"\']*)["\']/', 'href="' . $site_url . '/$1"', $content);
        
        // Convert relative URLs in CSS url() functions
        $content = preg_replace('/url\(["\']?\/([^"\']*)["\']?\)/', 'url("' . $site_url . '/$1")', $content);
        
        return $content;
    }
    
    /**
     * Get Fluent Support CSS URLs
     */
    public function get_fluent_support_css_urls() {
        $css_urls = [];
        
        if (!defined('FLUENT_SUPPORT_VERSION')) {
            return $css_urls;
        }
        
        $app = \FluentSupport\App\App::getInstance();
        $assets = $app['url.assets'];
        
        $css_urls[] = $assets . 'portal/css/app.css';
        
        return $css_urls;
    }
    
    /**
     * Get Fluent Support JS URLs
     */
    public function get_fluent_support_js_urls() {
        $js_urls = [];
        
        if (!defined('FLUENT_SUPPORT_VERSION')) {
            return $js_urls;
        }
        
        $app = \FluentSupport\App\App::getInstance();
        $assets = $app['url.assets'];
        
        // Add DOMPurify first
        $js_urls[] = $assets . 'libs/purify/purify.min.js';
        // Add the main portal JS
        $js_urls[] = $assets . 'portal/js/app.js';
        
        return $js_urls;
    }
    
    /**
     * Get Fluent Support localization data
     */
    public function get_fluent_support_localize_data() {
        if (!class_exists('FluentSupport\App\App')) {
            return [];
        }
        
        $app = \FluentSupport\App\App::getInstance();
        $ns = $app->config->get('app.rest_namespace');
        $v = $app->config->get('app.rest_version');
        $slug = $app->config->get('app.slug');
        $assets = $app['url.assets'];

        $restInfo = [
            'base_url' => esc_url_raw(rest_url()),
            'url' => rest_url($ns . '/' . $v . '/customer-portal'),
            'nonce' => wp_create_nonce('wp_rest'),
            'namespace' => $ns,
            'version' => $v,
        ];

        $products = [];
        if (class_exists('FluentSupport\App\Models\Product')) {
            $products = \FluentSupport\App\Models\Product::select(['id', 'title'])->get()->toArray();
        }

        $i18ns = $this->get_i18n_strings();
        
        if (class_exists('FluentSupport\App\Services\Helper')) {
            $i18ns['allowed_files_and_size'] = \FluentSupport\App\Services\Helper::getFileUploadMessage();
        }

        $customer_status = true;
        if (class_exists('FluentSupport\App\Models\Customer')) {
            $user = get_current_user_id();
            if ($user) {
                $status = \FluentSupport\App\Models\Customer::where('user_id', $user)->select(['status'])->first();
                $customer_status = $status->status ?? $status ?? true;
            }
        }

        $max_file_upload = 3;
        $agent_feedback_rating = 'no';
        
        if (class_exists('FluentSupport\App\Services\Helper')) {
            $business_settings = \FluentSupport\App\Services\Helper::getBusinessSettings();
            $max_file_upload = isset($business_settings['max_file_upload']) ? $business_settings['max_file_upload'] : 3;
            $agent_feedback_rating = isset($business_settings['agent_feedback_rating']) ? $business_settings['agent_feedback_rating'] : 'no';
        }

        $data = [
            'rest' => $restInfo,
            'nonce' => wp_create_nonce($slug),
            'support_products' => $products,
            'product_field_required' => class_exists('FluentSupport\App\Services\Helper') ? \FluentSupport\App\Services\Helper::isProductRequired() : false,
            'customer_ticket_priorities' => class_exists('FluentSupport\App\Services\Helper') ? \FluentSupport\App\Services\Helper::customerTicketPriorities() : [],
            'view_tickets_url' => '#/',
            'i18n' => $i18ns,
            'fallback_image' => $assets . 'images/icons/file.svg',
            'has_file_upload' => class_exists('FluentSupport\App\Services\Helper') ? !!\FluentSupport\App\Services\Helper::ticketAcceptedFileMiles() : false,
            'has_rich_text_editor' => true,
            'customer_status' => $customer_status,
            'max_file_upload' => $max_file_upload,
            'agent_feedback_rating' => $agent_feedback_rating,
        ];

        return apply_filters('community_support/customer_portal_vars', $data);
    }
    
    /**
     * Get i18n strings for Fluent Support
     */
    private function get_i18n_strings() {
        return [
            'Conversation' => __('Conversation', 'fluent-support'),
            'Back to All Tickets' => __('Back to All Tickets', 'fluent-support'),
            'Click Here to Write a reply' => __('Click Here to Write a reply', 'fluent-support'),
            'All' => __('All', 'fluent-support'),
            'All Tickets' => __('All Tickets', 'fluent-support'),
            'Open' => __('Open', 'fluent-support'),
            'open' => __('open', 'fluent-support'),
            'Closed' => __('Closed', 'fluent-support'),
            'new' => __('new', 'fluent-support'),
            'Logout' => __('Logout', 'fluent-support'),
            'active' => __('active', 'fluent-support'),
            'on-hold' => __('on-hold', 'fluent-support'),
            'closed' => __('closed', 'fluent-support'),
            'Date' => __('Date', 'fluent-support'),
            'Status' => __('Status', 'fluent-support'),
            'Next' => __('Next', 'fluent-support'),
            'Prev' => __('Prev', 'fluent-support'),
            'Reply and Close' => __('Reply and Close', 'fluent-support'),
            'Refresh' => __('Refresh', 'fluent-support'),
            'agent_and_officials_can_see' => __('Only you and official support agents can view this conversation', 'fluent-support'),
            'reopen_ticket_instruction' => __('If you still have related issues. Please reopen this ticket and reply', 'fluent-support'),
            'ticket_closed' => __('This ticket was closed on', 'fluent-support'),
            'Close Ticket' => __('Close Ticket', 'fluent-support'),
            'not_to_share_private_info' => __('Please do not share any private information.', 'fluent-support'),
            'replied' => __('replied', 'fluent-support'),
            'conversation_started' => __('started the conversation', 'fluent-support'),
            'Click to upload' => __('Click to upload', 'fluent-support'),
            'This ticket is' => __('This ticket is', 'fluent-support'),
            'Private' => __('Private', 'fluent-support'),
            'Write a reply' => __('Write a reply', 'fluent-support'),
            'Additional info' => __('Additional info', 'fluent-support'),
            'Reply' => __('Reply', 'fluent-support'),
            'You' => __('You', 'fluent-support'),
            'no_open_support_tickets' => __('Looks like you did not open any support tickets yet', 'fluent-support'),
            'no_support_ticket_found' => __('No support tickets found for this filter', 'fluent-support'),
            'Delete Customer' => __('Delete Customer', 'fluent-support'),
            'Update Customer' => __('Update Customer', 'fluent-support'),
            'Create Customer' => __('Create Customer', 'fluent-support'),
            'Browse Files' => __('Browse Files', 'fluent-support'),
            'Add Attachment' => __('Add Attachment', 'fluent-support'),
            'btn_text' => __('Create Ticket', 'fluent-support'),
            'subject_placeholder' => __('What\'s this support ticket about?', 'fluent-support'),
            'service_placeholder' => __('Select related Product/Service', 'fluent-support'),
            'suggestion_loading' => __('Looking for similar articles...', 'fluent-support'),
            'articles_heading' => __('Suggested articles', 'fluent-support'),
            'priority_placeholder' => __('Select Priority', 'fluent-support'),
            'Page' => __('Page', 'fluent-support'),
            'page' => __('page', 'fluent-support'),
            'of' => __('of', 'fluent-support'),
            'subject' => __('Subject', 'fluent-support'),
            'ticket_details' => __('Ticket Details', 'fluent-support'),
            'details_help' => __('Please provide details about your problem', 'fluent-support'),
            'product_services' => __('Related Product/Service', 'fluent-support'),
            'priority' => __('Priority', 'fluent-support'),
            'Create Ticket' => __('Create Ticket', 'fluent-support'),
            'submit_heading' => __('Submit a Support Ticket', 'fluent-support'),
            'All Products' => __('All Products', 'fluent-support'),
            'Please input' => __('Please input', 'fluent-support'),
            'Search' => __('Search', 'fluent-support'),
            'No tickets found' => __('No tickets found', 'fluent-support'),
            'create_ticket_cta' => __('Create Ticket', 'fluent-support'),
            'Reopen This ticket' => __('Reopen This ticket', 'fluent-support'),
            'by' => __('by', 'fluent-support'),
            'Unknown error. Please reload this page' => __('Unknown error. Please reload this page', 'fluent-support'),
            'View Your Tickets' => __('View Your Tickets', 'fluent-support'),
            'View All' => __('View All', 'fluent-support'),
            'Support Staff' => __('Support Staff', 'fluent-support'),
            'Thread Starter' => __('Thread Starter', 'fluent-support'),
            'Thread Follower' => __('Thread Follower', 'fluent-support'),
            'Sort By' => __('Sort By', 'fluent-support'),
            'Ascending' => __('Ascending', 'fluent-support'),
            'Descending' => __('Descending', 'fluent-support'),
            'Apply' => __('Apply', 'fluent-support'),
            'Ticket ID' => __('Ticket ID', 'fluent-support'),
            'Title' => __('Title', 'fluent-support'),
            'Created at' => __('Created at', 'fluent-support'),
            'Subject' => __('Subject', 'fluent-support'),
            'Suggested Articles' => __('Suggested Articles', 'fluent-support'),
            'Log Out' => __('Log Out', 'fluent-support'),
            'Completed' => __('Completed', 'fluent-support'),
            'Processing' => __('Processing', 'fluent-support'),
            'Failed' => __('Failed', 'fluent-support'),
            'customer_inactive_message' => __('Your account is currently inactive. You cannot create new tickets or reply to existing ones. Please contact the site administrator for assistance.', 'fluent-support'),
        ];
    }
}
