<?php
if (! defined('ABSPATH')) {
  die;
}

/*
* Declaring Class
*/
class AEH_Admin
{
  public $pages;
  public function __construct()
  {
    $this->includes();
    add_action('admin_enqueue_scripts', array($this, 'aeh_enqueue_scripts'));
    add_action('wp_enqueue_scripts', array($this, 'aeh_enqueue_frontend_scripts'));
    add_action('admin_menu', array($this, 'add_menu_pages'));
    add_filter('plugin_action_links_' . AEH_BASENAME, array($this, 'settings_link'));
  }

  public function aeh_enqueue_frontend_scripts()
  {
    wp_register_style(
      'aeh_frontend_css',
      AEH_URL . 'assests/css/aeh-frontend.css',
      array(),
      AEH_VERSION,
      'all'
    );
    wp_enqueue_style('aeh_frontend_css');
  }
  /*  enqueue scripts */
  public function aeh_enqueue_scripts()
  {
    $this->register_scripts();
    if (isset($_GET['page']) && ('aeh_pro_plugin_options' === sanitize_key(wp_unslash($_GET['page'])))) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
      wp_enqueue_style('aeh_material_css');
      wp_enqueue_style('aeh_css');
      wp_enqueue_script('aeh_material_js');
      wp_enqueue_style('aeh_icons');
      wp_enqueue_script('aeh_js');
      wp_enqueue_media(); // Enqueue media uploader for all admin pages
      wp_enqueue_script('aeh_media_uploader'); // Enqueue our media uploader script

    }

    // Only load the AJAX helper (and its nonces) for users who can use it.
    if (current_user_can('manage_options')) {
      wp_enqueue_script('aeh_ajax_js');
    }
  }

  /* registering scripts */
  private function register_scripts()
  {
    wp_register_style('aeh_material_css', AEH_URL . 'assests/css/materialize.min.css', array(), AEH_VERSION);
    wp_register_style('aeh_css', AEH_URL . 'assests/css/aeh.css', array(), AEH_VERSION);
    wp_register_style('aeh_icons', 'https://fonts.googleapis.com/icon?family=Material+Icons', array(), null); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- remote Google Fonts stylesheet; a version query string would break its caching.
    wp_register_script('aeh_material_js', AEH_URL . 'assests/js/materialize.min.js', array('jquery'), AEH_VERSION, true);
    wp_register_script('aeh_js', AEH_URL . 'assests/js/aeh.js', array('jquery'), AEH_VERSION, true);
    wp_register_script('aeh_ajax_js', AEH_URL . 'assests/js/aeh-ajax.js', array('jquery'), AEH_VERSION, true);
    wp_localize_script('aeh_ajax_js', 'ajax_object', array('ajax_url' => admin_url('admin-ajax.php'), 'purge_cache_nonce' => wp_create_nonce('purge-cache-nonce'), 'maybelater_nonce' => wp_create_nonce('maybelater-nonce'), 'alreadydid_nonce' => wp_create_nonce('alreadydid-nonce'),));
    wp_localize_script('aeh_ajax_js', 'BulkManager', [
      'ajax_url' => admin_url('admin-ajax.php'),
      'nonce'    => wp_create_nonce('bulk_manager_nonce'),
    ]);
    wp_register_script('aeh_media_uploader', AEH_URL . 'assests/js/media-uploader.js', array('jquery'), AEH_VERSION, true);
  }

  /* plugins settings link creation */
  public function settings_link($links, $url_only = false, $networkwide = false)
  {
    $settings_page = is_multisite() && is_network_admin() ? network_admin_url('admin.php?page=aeh_pro_plugin_options') : menu_page_url('aeh_pro_plugin_options', false);
    $settings_page = $url_only && $networkwide && is_multisite() ? network_admin_url('admin.php?page=aeh_pro_plugin_options') : $settings_page;
    $settings      = '<a href="' . esc_url($settings_page) . '">' . esc_html__('Settings', 'add-expires-headers') . '</a>';
    if ($url_only) {
      return $settings_page;
    }
    if (! empty($links)) {
      array_unshift($links, $settings);
    } else {
      $links = array($settings);
    }
    return $links;
  }

  /* adding views to plugin settings */
  private function includes()
  {
    include_once AEH_DIR . 'inc/abstract-aeh-view.php';
    include_once AEH_DIR . 'inc/class-aeh-admin-view.php';
  }

  /* adding menu link to admin menu */
  public function add_menu_pages()
  {
    $title = "AEH Speed Optimization";
    $this->pages['aeh'] = new AEH_Admin_View($title, 'aeh_pro_plugin_options');
  }
}
