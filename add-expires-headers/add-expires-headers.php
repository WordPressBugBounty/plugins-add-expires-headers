<?php

/*
Plugin Name: AEH Speed Optimization: Browser Cache, Optimized Minify, Lazy Loading & Image Optimization
Plugin URI: http://www.addexpiresheaders.com/
Description: AEH Speed Optimization boosts site speed with caching, minification, lazy loading, and image optimization to improve performance and SEO.
Author: Passionate Brains
Version: 4.0.0
Author URI: http://www.addexpiresheaders.com/
Requires at least: 4.7
Requires PHP: 7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: add-expires-headers
*/
/* initiating freemius */
if (!defined('ABSPATH')) {
    exit;
}
if (function_exists('dd_aeh')) {
    dd_aeh()->set_basename(false, __FILE__);
} else {
    if (!function_exists('dd_aeh')) {
        // Create a helper function for easy SDK access.
        function dd_aeh() // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Freemius SDK accessor; the name is part of the Freemius integration and used by the Pro build.
        {
            global $dd_aeh; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Freemius SDK instance (see dd_aeh()).
            if (!isset($dd_aeh)) {
                // Include Freemius SDK.
                require_once dirname(__FILE__) . '/vendor/freemius/start.php';
                $dd_aeh = fs_dynamic_init(array(
                    'id'              => '5598',
                    'slug'            => 'add-expires-headers',
                    'premium_slug'    => 'AddExpiresHeaders-premium',
                    'type'            => 'plugin',
                    'public_key'      => 'pk_ba20d9daf118a0e03f28dbbc805e3',
                    'is_premium'      => false,
                    'premium_suffix'  => 'Pro',
                    'has_addons'      => false,
                    'has_paid_plans'  => true,
                    'trial'           => array(
                        'days'               => 3,
                        'is_require_payment' => false,
                    ),
                    'has_affiliation' => 'all',
                    'menu'            => array(
                        'slug'       => 'aeh_pro_plugin_options',
                        'first-path' => 'admin.php?page=aeh_pro_plugin_options',
                        'support'    => false,
                    ),
                    'is_live'         => true,
                ));
            }
            return $dd_aeh;
        }

        // Init Freemius.
        dd_aeh();
        // Signal that SDK was initiated.
        do_action('dd_aeh_loaded'); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- standard Freemius "loaded" hook name, kept for compatibility.
    }
    /* Defining some of constant which will be helpful throughout */
    if (!defined('AEH_BASENAME')) {
        define('AEH_BASENAME', plugin_basename(__FILE__));
    }
    if (!defined('AEH_DIR')) {
        define('AEH_DIR', plugin_dir_path(__FILE__));
    }
    if (!defined('AEH_URL')) {
        define('AEH_URL', plugin_dir_url(__FILE__));
    }
    if (!defined('AEH_SITE_URL')) {
        define('AEH_SITE_URL', site_url());
    }
    if (!defined('AEH_SITE_DOMAIN')) {
        define('AEH_SITE_DOMAIN', trim(str_ireplace(array('http://', 'https://'), '', trim(AEH_SITE_URL, '/'))));
    }
    if (!defined('AEH_PREFIX')) {
        define('AEH_PREFIX', 'AEH_');
    }
    if (!defined('AEH_VERSION')) {
        define('AEH_VERSION', '4.0.0');
    }
    /* Definining main class */
    if (!class_exists('AEH_Pro')) {
        class AEH_Pro
        {
            private static $instance = null;

            public $main = null;

            public $admin = null;

            public $minify = null;

            public $lazy_loading = null;

            public $image_optimize = null;

            public $external_cache = null;

            public static function get_instance()
            {
                if (!self::$instance) {
                    self::$instance = new self();
                }
                return self::$instance;
            }

            private function __construct()
            {
                if ($this->aeh_compat_checker()) {
                    $this->includes();
                    $this->maybe_upgrade();
                    $this->init();
                }
            }

            /*loads other support classes*/
            private function includes()
            {
                require_once AEH_DIR . 'main/class-aeh-minify.php';
                require_once AEH_DIR . 'main/class-aeh-settings.php';
                require_once AEH_DIR . 'main/class-aeh-main.php';
                require_once AEH_DIR . 'main/class-aeh-admin.php';
                require_once AEH_DIR . 'main/class-aeh-lazy-loading.php';
            }

            /* init support classes*/
            private function init()
            {
                $this->main = new AEH_Main();
                $this->admin = new AEH_Admin();
                $this->minify = new AEH_Minify();
                $this->lazy_loading = new AEH_Lazy_Loading();
            }

            /**
             * One-time upgrade routine.
             * 4.0.0: enable "Escape Admin Users" so logged-in editors/admins are never
             * served minified HTML (hardening for CVE-2026-136533). Users can turn it off.
             */
            private function maybe_upgrade()
            {
                $db_version = get_option('aeh_db_version', '0');
                if (version_compare($db_version, '4.0.0', '<')) {
                    $minify = get_option('aeh_expires_headers_minify_settings');
                    if (is_array($minify)) {
                        $minify['escape_admin'] = true;
                        update_option('aeh_expires_headers_minify_settings', $minify);
                    }
                    if (function_exists('wp_upload_dir')) {
                        $uploads = wp_upload_dir();
                        $root    = trailingslashit($uploads['basedir']) . 'aeh-cache';
                        if (is_dir($root) && !file_exists($root . '/index.php')) {
                            @file_put_contents($root . '/index.php', "<?php\n// Silence is golden.\n");
                        }
                    }
                    update_option('aeh_db_version', '4.0.0');
                }
            }

            /* returning main class object */
            public function main()
            {
                return $this->main;
            }

            /* returning admin class object */
            public function admin()
            {
                return $this->admin;
            }

            public function minify()
            {
                return $this->minify;
            }

            public function external_cache()
            {
                return $this->external_cache;
            }

            public static function dd_aeh_uninstall_cleanup()
            {
                AEH_Pro::get_instance()->main()->remove_settings();
                AEH_Pro::get_instance()->minify()->aeh_purge_all_uninstall();
            }

            /* checking compatibility for plugin to get activated and working */
            public function aeh_compat_checker()
            {
                global $wp_version;
                $error = '';
                if (version_compare(PHP_VERSION, '7.0', '<')) {
                    $error = 'AEH Speed Optimization requires PHP 7.0 or higher. You’re still on ' . PHP_VERSION;
                }
                if (version_compare($GLOBALS['wp_version'], '4.7', '<')) {
                    $error = 'AEH Speed Optimization requires WP 4.7 or higher. You’re still on ' . $GLOBALS['wp_version'];
                }
                if (is_plugin_active(plugin_basename(__FILE__)) && !empty($error) || !empty($error)) {
                    if (isset($_GET['activate'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                        unset($_GET['activate']);
                    }
                    add_action('admin_notices', function () use ($error) {
                        echo '<div class="notice notice-error is-dismissible"><p><b>' . esc_html($error) . '</b></p></div>';
                    });
                    return false;
                } else {
                    return true;
                }
            }
        }
    }
    add_action('plugins_loaded', array('AEH_Pro', 'get_instance'));
    dd_aeh()->add_action('after_uninstall', array('AEH_Pro', 'dd_aeh_uninstall_cleanup'));
    register_uninstall_hook(__FILE__, array('AEH_Pro', 'dd_aeh_uninstall_cleanup'));
}
