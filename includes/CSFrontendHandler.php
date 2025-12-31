<?php

defined('ABSPATH') or die;

/**
 * Handles frontend output for Community Support
 */
class CS_Frontend_Handler {
    
    private $shortcode_handler;
    
    public function __construct() {
        $this->shortcode_handler = new CS_Shortcode_Handler();
    }
    
    /**
     * Inject custom routes and Vue components for Fluent Support portal
     */
    public function inject_routes_and_components() {
        // Get the shortcode content from Fluent Support
        $shortcode_content = $this->shortcode_handler->get_shortcode_content();
        
        // Get the CSS and JS URLs
        $css_urls = $this->shortcode_handler->get_fluent_support_css_urls();
        $js_urls = $this->shortcode_handler->get_fluent_support_js_urls();
        
        // Get display settings
        $page_title = apply_filters('community_support/page_title', __('Support', 'community-support'));
        
        $this->render_styles($css_urls);
        $this->render_javascript($shortcode_content, $page_title, $js_urls);
    }
    
    /**
     * Render CSS styles
     */
    private function render_styles($css_urls) {
        ?>
        <style>
        /* Community Support Notice Styles */
        .cs-notice {
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            border-left: 4px solid #0073aa;
            background: #f0f6fc;
        }
        
        .cs-notice.cs-error {
            border-left-color: #dc3232;
            background: #fef7f7;
        }
        
        .cs-notice p {
            margin: 0 0 10px 0;
        }
        
        .cs-notice p:last-child {
            margin-bottom: 0;
        }
        
        .cs-notice a {
            color: #0073aa;
            text-decoration: none;
        }
        
        .cs-notice a:hover {
            text-decoration: underline;
        }
        
        /* Fluent Support portal container styles */
        .cs-support-container {
            width: 100%;
            max-width: 100%;
            padding: 20px;
        }
        
        .cs-support-container #fluent_support_client_app {
            width: 100%;
        }
        
        /* Better integration with Fluent Community theme */
        .cs-support-page {
            background: var(--fcom-card-bg, #fff);
            color: var(--fcom-primary-text, #333);
        }

        /* Override Fluent Support styles for better integration */
        .cs-support-container .fs_ticket_wrapper {
            background: var(--fcom-card-bg, #fff);
        }
        
        .cs-support-container .fs_ticket_item {
            background: var(--fcom-card-bg, #fff);
            border-color: var(--fcom-border-color, #e5e5e5);
        }
        
        /* Ensure responsiveness */
        .cs-support-container img {
            max-width: 100%;
            height: auto;
        }
        
        /* Override any conflicting styles */
        .cs-support-container * {
            box-sizing: border-box;
        }
        
        /* Fluent Support Login Form Styles */
        .cs-support-container .fst_login_form_auth_wrapper {
            max-width: 400px;
            margin: 0 auto;
        }
        
        .cs-support-container .hide {
            display: none !important;
        }
        
        .cs-support-container .fst_login_wrapper,
        .cs-support-container .fst_registration_wrapper,
        .cs-support-container .fst_reset_pass_wrapper {
            padding: 20px;
            background: var(--fcom-card-bg, #fff);
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .cs-support-container .fst_field_group {
            margin-bottom: 15px;
        }
        
        .cs-support-container .fst_field_label {
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .cs-support-container .fst_field_label.is-required label:after {
            content: " *";
            color: #dc3232;
        }
        
        .cs-support-container input[type="text"],
        .cs-support-container input[type="email"],
        .cs-support-container input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--fcom-border-color, #ddd);
            border-radius: 4px;
            font-size: 14px;
        }
        
        .cs-support-container .login-submit input[type="submit"],
        .cs-support-container button[type="submit"] {
            width: 100%;
            padding: 12px 20px;
            background: var(--fcom-primary, #0073aa);
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }
        
        .cs-support-container .login-submit input[type="submit"]:hover,
        .cs-support-container button[type="submit"]:hover {
            background: var(--fcom-primary-dark, #005a87);
        }
        
        .cs-support-container p {
            margin: 10px 0;
        }
        
        .cs-support-container .login-username,
        .cs-support-container .login-password,
        .cs-support-container .login-remember {
            margin-bottom: 15px;
        }
        
        .cs-support-container .login-username label,
        .cs-support-container .login-password label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .cs-support-container .login-username input,
        .cs-support-container .login-password input {
            width: 100%;
        }
        </style>
        <?php
        
        // Load Fluent Support CSS files
        foreach ($css_urls as $url) {
            ?>
            <link rel="stylesheet" href="<?php echo esc_url($url); ?>" />
            <?php
        }
    }
    
    /**
     * Render JavaScript
     */
    private function render_javascript($shortcode_content, $page_title, $js_urls) {
        $localize_data = $this->shortcode_handler->get_fluent_support_localize_data();
        ?>
        <script type="text/javascript">
        (function() {
            // Store shortcode content and settings in global variables
            window.csSupportShortcodeContent = <?php echo json_encode($shortcode_content); ?>;
            window.csSupportPageTitle = <?php echo json_encode($page_title); ?>;
            
            // Fluent Support JS URLs to load dynamically
            window.csSupportJsUrls = <?php echo json_encode($js_urls); ?>;
            
            // Fluent Support localization data
            window.csSupportLocalizeData = <?php echo json_encode($localize_data); ?>;
            
            // Track if Fluent Support app has been initialized
            window.csSupportAppInitialized = false;
            
            // Function to load Fluent Support JS files sequentially
            function loadFSScripts() {
                return new Promise((resolve, reject) => {
                    if (!window.csSupportJsUrls || window.csSupportJsUrls.length === 0) {
                        resolve();
                        return;
                    }
                    
                    // Set localization data BEFORE loading scripts
                    if (window.csSupportLocalizeData && typeof window.csSupportLocalizeData === 'object') {
                        window.fs_customer_portal = window.csSupportLocalizeData;
                    }
                    
                    const totalScripts = window.csSupportJsUrls.length;
                    
                    // Load scripts sequentially to maintain dependencies
                    function loadScript(index) {
                        if (index >= totalScripts) {
                            resolve();
                            return;
                        }
                        
                        const url = window.csSupportJsUrls[index];
                        
                        // Check if script is already loaded
                        const existingScript = document.querySelector('script[src="' + url + '"]');
                        if (existingScript) {
                            loadScript(index + 1);
                            return;
                        }
                        
                        const script = document.createElement('script');
                        script.src = url;
                        script.onload = () => {
                            console.log('Community Support: Loaded script', url);
                            loadScript(index + 1);
                        };
                        script.onerror = () => {
                            console.warn('Community Support: Failed to load script:', url);
                            loadScript(index + 1);
                        };
                        document.body.appendChild(script);
                    }
                    
                    loadScript(0);
                });
            }
            
            // Define the Support Vue component that renders Fluent Support portal
            const CsSupportComponent = {
                template: `
                    <div class="fcom_single_layout fcom_max_layout cs-support-page">
                        <div>
                            <div class="feeds_main">
                                <div class="fhr_content_layout">
                                    <div class="fcom_scrollbar_wrapper" style="height: calc(100vh - var(--fcom-header-height, 60px)); overflow-y: auto;">
                                        <div class="fhr_content_layout_header">
                                            <h1 class="fhr_page_title">{{ pageTitle }}</h1>
                                        </div>
                                        <div class="fhr_content_layout_body">
                                            <div class="space_members fcom_dir_layout">
                                                <div class="cs-support-container" ref="supportContainer">
                                                    <div v-if="loading" class="cs-loading">
                                                        <h3>Loading Support Portal...</h3>
                                                    </div>
                                                    <div v-show="!loading" v-html="portalContent"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `,
                data() {
                    return {
                        loading: true,
                        pageTitle: window.csSupportPageTitle || 'Support',
                        portalContent: ''
                    };
                },
                created() {
                    // Change document title
                    this.changeTitle(this.pageTitle);
                },
                async mounted() {
                    try {
                        // First, set the HTML content (which includes #fluent_support_client_app)
                        this.portalContent = window.csSupportShortcodeContent || '';
                        this.loading = false;
                        
                        // Wait for DOM to update
                        await this.$nextTick();
                        
                        // Small delay to ensure DOM is ready
                        await new Promise(resolve => setTimeout(resolve, 100));
                        
                        // Check if Fluent Support app container exists
                        const appContainer = document.getElementById('fluent_support_client_app');
                        
                        if (appContainer && !window.csSupportAppInitialized) {
                            console.log('Community Support: Found app container, loading scripts...');
                            
                            // Load the scripts - they will auto-initialize when they find the container
                            await loadFSScripts();
                            window.csSupportAppInitialized = true;
                            
                            console.log('Community Support: Fluent Support scripts loaded');
                        } else if (!appContainer) {
                            console.log('Community Support: No app container found, displaying message content');
                        } else {
                            console.log('Community Support: App already initialized');
                        }
                    } catch (error) {
                        console.error('Community Support: Error initializing portal:', error);
                        this.loading = false;
                    }
                },
                beforeUnmount() {
                    // Reset initialization flag when leaving the page
                    // so it can reinitialize if user comes back
                    window.csSupportAppInitialized = false;
                }
            };

            // --- Register Routes ---
            document.addEventListener("fluentCommunityUtilReady", function () {
                if (!window.FluentCommunityUtil || !window.FluentCommunityUtil.hooks) {
                    console.error('Community Support: FluentCommunityUtil not found.');
                    return;
                }
                
                console.log('Community Support: Initializing routes.');
                
                window.FluentCommunityUtil.hooks.addFilter("fluent_com_portal_routes", "community_support_routes", function (routes) {
                    if (!Array.isArray(routes)) {
                        console.error('Community Support: Expected routes to be an array.');
                        return routes; 
                    }
                    
                    // Add Support route
                    routes.push({
                        path: "/support", 
                        name: "community_support",
                        component: CsSupportComponent,
                        meta: { 
                            active_menu: 'support',
                            title: window.csSupportPageTitle || 'Support'
                        }
                    });

                    console.log('Community Support: Custom routes successfully added.');
                    return routes; 
                });
            });
        })();
        </script>
        <?php
    }
}
