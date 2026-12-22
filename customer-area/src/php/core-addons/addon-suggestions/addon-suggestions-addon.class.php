<?php
/*  Copyright 2013 Foobar Studio (contact@foobar.studio)

This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with this program; if not, write to the Free Software
Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA 02110-1301 USA
*/

require_once(CUAR_INCLUDES_DIR . '/core-classes/addon.class.php');

if ( !class_exists('CUAR_AddonSuggestionsAddOn')) :

    /**
     * Suggests the add-ons that match how the site uses WP Customer Area.
     *
     * - Administrators only, and only on WP Customer Area screens (never a site-wide notice).
     * - At most one hint per screen, each one can be hidden for good (user meta).
     * - An add-on found in the plugins list (active or not) is never suggested.
     * - Everything is computed on the site: no remote call, no data sent.
     */
    class CUAR_AddonSuggestionsAddOn extends CUAR_AddOn
    {
        const DISMISSED_META = 'cuar_addon_hints_dismissed';
        const NONCE_ACTION = 'cuar_dismiss_addon_hint';
        const FILES_LIST_MIN_FILES = 10;

        /** @var array|null Add-on ids found in the plugins list */
        private $installed = null;

        /** @var array|null Counters computed once per request */
        private $signals = null;

        public function __construct()
        {
            parent::__construct('addon-suggestions');
        }

        public function get_addon_name()
        {
            return __('Add-on suggestions', 'cuar');
        }

        public function run_addon($plugin)
        {
            if ( !is_admin()) return;

            add_action('admin_post_' . self::NONCE_ACTION, [&$this, 'handle_dismiss']);
            add_action('wp_ajax_' . self::NONCE_ACTION, [&$this, 'handle_dismiss']);

            add_action('cuar/core/ownership/after-owner-meta-box', [&$this, 'print_assignment_hint']);
            add_action('admin_notices', [&$this, 'print_published_hint']);
            add_action('cuar/core/admin/content-list-page/after-title?post_type=cuar_private_file', [&$this, 'print_files_list_hint']);
            add_action('cuar/private-content/files/after-upload-meta-box', [&$this, 'print_files_box_hint']);
            add_action('cuar/templates/settings/before-settings?tab=cuar_frontend', [&$this, 'print_settings_hint']);
        }

        /*------- CATALOG ------------------------------------------------------------------------------------------------*/

        /**
         * The add-ons we may suggest, most bought first (first orders 2023-2026). Detection uses the plugin folder and,
         * in case it was renamed, the plugin name.
         */
        public function get_catalog()
        {
            return [
                'additional-owner-types'  => [
                    'name'   => 'Additional Owner Types',
                    'slug'   => 'wpca-additional-owner-types',
                    'folder' => 'customer-area-extended-permissions',
                    'plugin' => 'WP Customer Area - Additional Owner Types',
                    'pitch'  => __('Assign a file or a page to a role, a group or several customers at once, instead of one customer at a time.', 'cuar'),
                ],
                'enhanced-files'          => [
                    'name'   => 'Enhanced Files',
                    'slug'   => 'wpca-enhanced-files',
                    'folder' => 'customer-area-enhanced-files',
                    'plugin' => 'WP Customer Area - Enhanced Files',
                    'pitch'  => __('Attach several files to the same item and see which customer downloaded what, and when.', 'cuar'),
                ],
                'notifications'           => [
                    'name'   => 'Notifications',
                    'slug'   => 'wpca-notifications',
                    'folder' => 'customer-area-notifications',
                    'plugin' => 'WP Customer Area - Notifications',
                    'pitch'  => __('Your customers are not told when you publish something for them. Email them automatically, with your own wording.', 'cuar'),
                ],
                'front-office-publishing' => [
                    'name'   => 'Front-office publishing',
                    'slug'   => 'wpca-front-office-publishing',
                    'folder' => 'customer-area-collaboration',
                    'plugin' => 'WP Customer Area - Front-office publishing',
                    'pitch'  => __('Let your customers send their own documents from their private area.', 'cuar'),
                ],
                'authentication-forms'    => [
                    'name'   => 'Authentication Forms',
                    'slug'   => 'wpca-authentication-forms',
                    'folder' => 'customer-area-login-form',
                    'plugin' => 'WP Customer Area - Authentication Forms',
                    'pitch'  => __('Login, registration and password forms inside your private area, in your theme design.', 'cuar'),
                ],
                'elementor-compatibility' => [
                    'name'   => 'Elementor compatibility',
                    'slug'   => 'wpca-elementor-compatibility',
                    'folder' => 'customer-area-compatibility-elementor',
                    'plugin' => 'WP Customer Area - Elementor compatibility',
                    'pitch'  => __('Design the private area pages with Elementor and keep their content protected.', 'cuar'),
                ],
                'divi-compatibility'      => [
                    'name'   => 'Divi compatibility',
                    'slug'   => 'wpca-divi-compatibility',
                    'folder' => 'customer-area-compatibility-divi',
                    'plugin' => 'WP Customer Area - DIVI theme compatibility',
                    'pitch'  => __('Display the private area nicely in the Divi theme and its builder.', 'cuar'),
                ],
            ];
        }

        /**
         * Add-ons of the Client Portal Essentials bundle
         */
        public function get_bundle_addons()
        {
            return ['additional-owner-types', 'enhanced-files', 'notifications', 'authentication-forms'];
        }

        /**
         * The whole catalog by family, for the Add-ons tab (names only)
         */
        public function get_catalog_groups()
        {
            return [
                __('Files & documents', 'cuar')      => ['Enhanced Files', 'Bulk Import', 'FTP Mass Import', 'Content Expiry', 'Unread Documents'],
                __('Customers & groups', 'cuar')     => ['Additional Owner Types', 'Managed Groups', 'Smart Groups', 'Owner Restriction', 'Switch Users'],
                __('Communication & work', 'cuar')   => ['Notifications', 'Conversations', 'Projects', 'Tasks', 'Front-office publishing'],
                __('Billing & integrations', 'cuar') => ['Invoicing', 'Stripe and PayPal gateways', 'Authentication Forms', 'Elementor and Divi', 'ACF Integration'],
            ];
        }

        /*------- DETECTION ----------------------------------------------------------------------------------------------*/

        /**
         * Is the add-on in the plugins list, active or not?
         *
         * @param string $id
         *
         * @return bool
         */
        public function is_installed($id)
        {
            if ($this->installed === null)
            {
                $this->installed = [];

                if ( !function_exists('get_plugins'))
                {
                    require_once(ABSPATH . 'wp-admin/includes/plugin.php');
                }

                $plugins = get_plugins();
                foreach ($this->get_catalog() as $addon_id => $addon)
                {
                    foreach ($plugins as $file => $data)
                    {
                        $folder = strtolower(dirname($file));
                        $name = isset($data['Name']) ? strtolower(trim($data['Name'])) : '';
                        if ($folder === $addon['folder'] || $name === strtolower($addon['plugin']))
                        {
                            $this->installed[$addon_id] = true;
                            break;
                        }
                    }
                }

                // Add-on ids treated as installed (never suggested)
                $this->installed = (array)apply_filters('cuar/core/addon-suggestions/installed', $this->installed);
            }

            return isset($this->installed[$id]);
        }

        public function is_builder_active($id)
        {
            switch ($id)
            {
                case 'elementor-compatibility':
                    return defined('ELEMENTOR_VERSION');
                case 'divi-compatibility':
                    $theme = wp_get_theme();

                    return 'Divi' === $theme->get_template() || defined('ET_BUILDER_PLUGIN_VERSION');
            }

            return false;
        }

        /**
         * Counters used to explain a suggestion. Cheap queries, computed once per request.
         */
        public function get_signals()
        {
            if ($this->signals !== null) return $this->signals;

            $files = 0;
            if (post_type_exists('cuar_private_file'))
            {
                $counts = wp_count_posts('cuar_private_file');
                $files = isset($counts->publish) ? (int)$counts->publish : 0;
            }

            $published = 0;
            foreach ($this->plugin->get_content_post_types() as $type)
            {
                if ( !post_type_exists($type)) continue;
                $counts = wp_count_posts($type);
                $published += isset($counts->publish) ? (int)$counts->publish : 0;
            }

            $this->signals = [
                'private_files' => $files,
                'published'     => $published,
            ];

            return $this->signals;
        }

        /**
         * Users other than administrators. count_users() is a heavy query on sites with many users: only the Add-ons
         * tab calls this, never the screens that show a hint.
         */
        public function get_customer_count()
        {
            $users = count_users();
            $admins = isset($users['avail_roles']['administrator']) ? (int)$users['avail_roles']['administrator'] : 0;

            return max(0, (int)$users['total_users'] - $admins);
        }

        /*------- WHAT TO SHOW -------------------------------------------------------------------------------------------*/

        public function can_show()
        {
            return current_user_can('manage_options')
                && apply_filters('cuar/core/addon-suggestions/enabled', true);
        }

        /**
         * Up to $max add-ons for the Add-ons tab, each with the reason shown on the card
         *
         * @param int $max
         *
         * @return array
         */
        public function get_recommendations($max = 3)
        {
            $signals = $this->get_signals();
            $catalog = $this->get_catalog();
            $out = [];

            foreach (['additional-owner-types', 'enhanced-files', 'notifications', 'front-office-publishing', 'authentication-forms'] as $id)
            {
                if ($this->is_installed($id)) continue;

                switch ($id)
                {
                    case 'additional-owner-types':
                        $customers = $this->get_customer_count();
                        $reason = $customers > 1
                            /* translators: %s: number of users who are not administrators */
                            ? sprintf(_n('%s customer', '%s customers', $customers, 'cuar'), number_format_i18n($customers))
                            : __('Share with several customers', 'cuar');
                        break;
                    case 'enhanced-files':
                        $reason = $signals['private_files'] > 0
                            /* translators: %s: number of published private files */
                            ? sprintf(_n('%s private file', '%s private files', $signals['private_files'], 'cuar'), number_format_i18n($signals['private_files']))
                            : __('Several files per item', 'cuar');
                        break;
                    case 'notifications':
                        $reason = $signals['published'] > 0 ? __('No notification sent', 'cuar') : __('Keep customers informed', 'cuar');
                        break;
                    case 'front-office-publishing':
                        $reason = __('Customer uploads', 'cuar');
                        break;
                    default:
                        $reason = __('Branded login page', 'cuar');
                }

                $out[$id] = array_merge($catalog[$id], [
                    'reason' => $reason,
                    'url'    => $this->get_addon_url($id, 'dashboard'),
                ]);

                if (count($out) >= $max) break;
            }

            return $out;
        }

        /**
         * The bundle when at least 3 of its 4 add-ons are missing
         *
         * @return array|null
         */
        public function get_bundle_suggestion()
        {
            $missing = array_filter($this->get_bundle_addons(), function ($id) {
                return !$this->is_installed($id);
            });

            if (count($missing) < 3) return null;

            return [
                'missing' => count($missing),
                'url'     => cuar_site_url('/bundles/client-portal-essentials', false, [
                    'utm_campaign' => 'a3-dashboard',
                    'utm_content'  => 'client-portal-essentials',
                ]),
            ];
        }

        /**
         * The page builder compatibility add-on, when the builder is active and the add-on missing
         *
         * @return array|null
         */
        public function get_builder_suggestion()
        {
            $catalog = $this->get_catalog();
            foreach (['elementor-compatibility', 'divi-compatibility'] as $id)
            {
                if ($this->is_builder_active($id) && !$this->is_installed($id))
                {
                    return array_merge($catalog[$id], [
                        'builder' => 'elementor-compatibility' === $id ? 'Elementor' : 'Divi',
                        'url'     => $this->get_addon_url($id, 'dashboard'),
                    ]);
                }
            }

            return null;
        }

        /**
         * @param string $id       Add-on id from the catalog
         * @param string $location Where the link is shown (utm_campaign = a3-<location>)
         *
         * @return string Escaped URL
         */
        public function get_addon_url($id, $location)
        {
            $catalog = $this->get_catalog();

            return cuar_site_url('/addons/' . $catalog[$id]['slug'], false, [
                'utm_campaign' => 'a3-' . $location,
                'utm_content'  => $id,
            ]);
        }

        /*------- HINTS --------------------------------------------------------------------------------------------------*/

        public function get_hint_ids()
        {
            return ['assignment', 'published', 'files-list', 'files-box', 'settings'];
        }

        public function is_dismissed($hint)
        {
            $dismissed = get_user_meta(get_current_user_id(), self::DISMISSED_META, true);

            return is_array($dismissed) && in_array($hint, $dismissed, true);
        }

        public function get_dismiss_url($hint)
        {
            return wp_nonce_url(add_query_arg([
                'action' => self::NONCE_ACTION,
                'hint'   => $hint,
            ], admin_url('admin-post.php')), self::NONCE_ACTION);
        }

        /**
         * Hide a hint for good, from a link (admin-post) or in the background (admin-ajax)
         */
        public function handle_dismiss()
        {
            $is_ajax = wp_doing_ajax();

            if ( !check_admin_referer(self::NONCE_ACTION) || !current_user_can('manage_options'))
            {
                wp_die(esc_html__('You are not allowed to do this.', 'cuar'), '', ['response' => 403]);
            }

            $hint = (isset($_REQUEST['hint']) && is_string($_REQUEST['hint'])) ? sanitize_key(wp_unslash($_REQUEST['hint'])) : '';
            if ( !in_array($hint, $this->get_hint_ids(), true))
            {
                wp_die(esc_html__('Unknown hint.', 'cuar'), '', ['response' => 400]);
            }

            $dismissed = get_user_meta(get_current_user_id(), self::DISMISSED_META, true);
            $dismissed = is_array($dismissed) ? $dismissed : [];
            if ( !in_array($hint, $dismissed, true))
            {
                $dismissed[] = $hint;
                update_user_meta(get_current_user_id(), self::DISMISSED_META, $dismissed);
            }

            if ($is_ajax)
            {
                wp_send_json_success();
            }

            wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url('admin.php?page=wpca'));
            exit;
        }

        /**
         * Is the screen the edit page shown right after publishing private content?
         */
        private function is_just_published_screen()
        {
            global $pagenow, $post;

            if ('post.php' !== $pagenow || empty($post)) return false;
            if ( !in_array($post->post_type, $this->plugin->get_content_post_types(), true)) return false;

            // Display only: the "published" message WordPress adds to the URL after publishing (no action taken)
            return isset($_GET['message']) && 6 === absint($_GET['message']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        }

        private function should_show_published_hint()
        {
            return $this->can_show()
                && $this->is_just_published_screen()
                && !$this->is_installed('notifications')
                && !$this->is_dismissed('published');
        }

        private function should_show_assignment_hint()
        {
            return $this->can_show()
                && !$this->is_installed('additional-owner-types')
                && !$this->is_dismissed('assignment')
                // One hint per screen: right after publishing, the Notifications hint takes the screen
                && !$this->should_show_published_hint();
        }

        /**
         * In the Assignment box: Additional Owner Types
         */
        public function print_assignment_hint()
        {
            if ( !$this->should_show_assignment_hint()) return;

            $this->print_hint('assignment', 'additional-owner-types',
                __('Sending this to more than one customer?', 'cuar'),
                __('With Additional Owner Types, assign it to a role, a group or several customers at once, instead of creating one copy per customer.', 'cuar')
            );
        }

        /**
         * On the edit page, right after publishing private content: Notifications
         */
        public function print_published_hint()
        {
            if ( !$this->should_show_published_hint()) return;

            $this->print_hint('published', 'notifications',
                __('Your customer has not been told about this content', 'cuar'),
                __('WP Customer Area does not email your customers when you publish something for them. Notifications sends them an email automatically, with your own wording.', 'cuar')
            );
        }

        /**
         * Above the private files list, once there are a few files: Front-office publishing
         */
        public function print_files_list_hint()
        {
            if ( !$this->can_show() || $this->is_installed('front-office-publishing') || $this->is_dismissed('files-list')) return;

            $signals = $this->get_signals();
            if ($signals['private_files'] < self::FILES_LIST_MIN_FILES) return;

            $this->print_hint('files-list', 'front-office-publishing',
                /* translators: %s: number of published private files */
                sprintf(__('You uploaded these %s files yourself.', 'cuar'), number_format_i18n($signals['private_files'])),
                __('With Front-office publishing, your customers send their own documents from their private area.', 'cuar')
            );
        }

        /**
         * Under the file upload box of a private file: Enhanced Files (the core allows one file per item)
         */
        public function print_files_box_hint()
        {
            if ( !$this->can_show() || $this->is_installed('enhanced-files') || $this->is_dismissed('files-box')) return;

            // One hint per screen: the Notifications and Assignment hints come first
            if ($this->should_show_published_hint() || $this->should_show_assignment_hint()) return;

            $this->print_hint('files-box', 'enhanced-files',
                __('One file per private file', 'cuar'),
                __('With Enhanced Files, attach several files to the same item and see which customer downloaded what, and when.', 'cuar')
            );
        }

        /**
         * On the Frontend settings tab: Authentication Forms
         */
        public function print_settings_hint()
        {
            if ( !$this->can_show() || $this->is_installed('authentication-forms') || $this->is_dismissed('settings')) return;

            $this->print_hint('settings', 'authentication-forms',
                __('Your customers log in on the standard WordPress login page', 'cuar'),
                __('With Authentication Forms, login, registration and password forms are part of your private area, in your theme design.', 'cuar')
            );
        }

        /**
         * @param string $hint     Hint id
         * @param string $addon_id Add-on id from the catalog
         * @param string $title    Plain text
         * @param string $text     Plain text
         */
        protected function print_hint($hint, $addon_id, $title, $text)
        {
            $catalog = $this->get_catalog();
            $addon = $catalog[$addon_id];
            $learn_more_url = $this->get_addon_url($addon_id, $hint);
            $dismiss_url = $this->get_dismiss_url($hint);
            $is_notice = 'published' === $hint;

            $this->print_assets();

            /** @noinspection PhpIncludeInspection */
            include($this->plugin->get_template_file_path(
                CUAR_INCLUDES_DIR . '/core-addons/addon-suggestions',
                'addon-suggestion-hint.template.php',
                'templates'));
        }

        /**
         * A few lines of CSS and JS, printed once, only on the screens that show a hint or the Add-ons tab
         */
        public function print_assets()
        {
            static $printed = false;
            if ($printed) return;
            $printed = true;
            ?>
            <style>
                .cuar-addon-hint{display:flex;gap:12px;align-items:flex-start;background:#f6f7f7;border:1px solid #dcdcde;padding:12px 14px;margin:12px 0 0}
                .notice.cuar-addon-hint{background:#fff;border-color:#c3c4c7;border-left-width:1px;margin:15px 0}
                .cuar-addon-hint .dashicons{color:#2271b1;flex:none;margin-top:1px}
                .cuar-addon-hint p{margin:0 0 6px;line-height:1.5}
                .cuar-addon-hint-actions a{margin-right:14px}
                .cuar-addon-hint-actions .cuar-addon-hint-dismiss{color:#50575e}
                .cuar-addon-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;margin:12px 0 20px}
                .cuar-addon-card{background:#fff;border:1px solid #c3c4c7;padding:18px;display:flex;flex-direction:column;gap:10px}
                .cuar-addon-card h3{margin:0;font-size:15px}
                .cuar-addon-card p{margin:0;color:#3c434a;line-height:1.5;flex:1}
                .cuar-addon-reason{align-self:flex-start;background:#f0f6fc;color:#135e96;border:1px solid #c5d9ed;padding:2px 8px;font-size:12px;font-weight:600}
                .cuar-addon-banner{background:#fff;border:1px solid #c3c4c7;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:16px;margin:0 0 16px}
                .cuar-addon-banner p{margin:4px 0 0;color:#50575e}
                .cuar-addon-groups{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin:12px 0 16px}
                .cuar-addon-group{background:#fff;border:1px solid #c3c4c7;padding:14px 16px}
                .cuar-addon-group ul{margin:6px 0 0;color:#3c434a}
            </style>
            <script>
                document.addEventListener('click', function (e) {
                    var link = e.target.closest ? e.target.closest('.cuar-addon-hint-dismiss') : null;
                    if (!link || !window.fetch) return;
                    e.preventDefault();
                    var url = new URL(link.href);
                    var body = new URLSearchParams();
                    body.append('action', url.searchParams.get('action'));
                    body.append('hint', url.searchParams.get('hint'));
                    body.append('_wpnonce', url.searchParams.get('_wpnonce'));
                    fetch(<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, {method: 'POST', credentials: 'same-origin', body: body});
                    var box = link.closest('.cuar-addon-hint');
                    if (box) box.parentNode.removeChild(box);
                });
            </script>
            <?php
        }
    }

    // Make sure the addon is loaded
    new CUAR_AddonSuggestionsAddOn();

endif; // if (!class_exists('CUAR_AddonSuggestionsAddOn'))
