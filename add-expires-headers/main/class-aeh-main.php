<?php
if (! defined('ABSPATH')) {
	die;
}

/*
* Declaring Class
*/

class AEH_Main
{
	public $settings;
	public $external_settings;
	public $external_cache_root_dir = null;
	public $external_cache_root_url = null;
	public function __construct()
	{
		$this->settings = AEH_Settings::get_instance();
		add_action('admin_notices', array($this, 'add_review_request'));
		add_action('wp_ajax_hide_review_notice', array($this, 'hide_review_request'));
		//add_action('wp_ajax_nopriv_hide_review_notice', array($this, 'hide_review_request'));
		add_action('refresh_cache', array($this, 'refresh_browser_cache'));
		add_action('wp_ajax_purge_cache', array($this, 'click_refresh_browser_cache'));
		//add_action('wp_ajax_nopriv_purge_cache', array($this, 'refresh_browser_cache'));
	}
	
	public function click_refresh_browser_cache()
	{
		check_ajax_referer('purge-cache-nonce', 'security');
		if (! current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Unauthorized'), 403);
		}
		$this->refresh_browser_cache();
		wp_send_json_success();
	}
	public function refresh_browser_cache()
	{
		update_option('aeh_expires_headers_last_modified_time', gmdate(DATE_RFC822));
		$this->write_to_htaccess();
	}
	public function add_review_request()
	{
		if (! current_user_can('manage_options')) {
			return;
		}
		$review_request_time = get_option('review_request_time');
		if ($review_request_time) {
			$current_time = time();
			if ($current_time > $review_request_time) {
				echo '<div class="notice notice-success is-dismissible">
				<p>
					<img style="float:left;margin-right:27px;width: 50px;padding: 0.25em;" src="' . esc_url(AEH_URL . 'assests/images/AddExpiresHeaders.png') . '" alt="">
					<strong>
						Hi there! You\'ve been using AEH Speed Optimization: Browser Cache, Optimized Minify, Lazy Loading & Image Optimization Plugin. We hope it\'s been helpful. Would you mind rating it 5-stars to help spread the word?
					</strong>	
				</p>
				<p>
					<a class="button button-primary" target="_blank" href="https://wordpress.org/support/plugin/add-expires-headers/reviews/?rate=5#rate-response" rel="noopener noreferrer" data-reason="am_now">
						<strong>Ok, you deserve it</strong>
					</a>
					<a class="button-secondary aeh-dismiss-maybelater" data-reason="maybe_later">
						Nope, maybe later
					</a>
					<a class="button-secondary aeh-dismiss-alreadydid" data-reason="already_did">
						I already did
					</a>
				</p>
			</div>';
			}
		} else {
			update_option('review_request_time', time() + 720 * HOUR_IN_SECONDS);
		}
	}

	public function hide_review_request()
	{
		if (! current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'Unauthorized'), 403);
		}
		$nonce = isset($_REQUEST['security']) ? sanitize_text_field(wp_unslash($_REQUEST['security'])) : '';
		if (wp_verify_nonce($nonce, 'maybelater-nonce')) {
			update_option('review_request_time', time() + 720 * HOUR_IN_SECONDS);
			wp_send_json_success();
		}
		if (wp_verify_nonce($nonce, 'alreadydid-nonce')) {
			update_option('review_request_time', time() + 7200 * HOUR_IN_SECONDS);
			wp_send_json_success();
		}
		wp_send_json_error(array('message' => 'Invalid nonce'), 403);
	}

	public function remove_settings()
	{
		$this->delete_from_htaccess();
		if (get_option('aeh_scanned_urls')) {
			delete_option('aeh_scanned_urls');
		}
		if (get_option('aeh_extracted_urls')) {
			delete_option('aeh_extracted_urls');
		}
		if (get_option('aeh_expires_headers_external_cache_settings')) {
			delete_option('aeh_expires_headers_external_cache_settings');
		}
		if (get_option('aeh_expires_headers_advance_settings')) {
			delete_option('aeh_expires_headers_advance_settings');
		}
		if (get_option('aeh_expires_headers_minify_settings')) {
			delete_option('aeh_expires_headers_minify_settings');
		}
		if (get_option('aeh_expires_headers_settings')) {
			delete_option('aeh_expires_headers_settings');
		}
		delete_option('aeh_lazy_loading_settings');
		delete_option('aeh_db_version');
		if (! empty($this->external_cache_root_dir) && is_dir($this->external_cache_root_dir)) {
			AEH_Pro::get_instance()->minify()->aeh_rrmdir($this->external_cache_root_dir);
		}
	}

	/**
	 * Path of the site's .htaccess file.
	 *
	 * @return string
	 */
	private function htaccess_path()
	{
		if (!function_exists('get_home_path')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		return get_home_path() . '.htaccess';
	}

	/**
	 * Make WordPress core's insert_with_markers() available (also on the front end / WP-Cron).
	 */
	private function load_htaccess_helpers()
	{
		if (!function_exists('insert_with_markers')) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}
		if (!function_exists('get_home_path')) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
	}

	/* remove plugin lines from .htaccess (uses WordPress core's marker API) */
	private function delete_from_htaccess($section = 'AEH: Speed Optimization Plugin')
	{
		$this->load_htaccess_helpers();
		$htaccess = $this->htaccess_path();
		if (!file_exists($htaccess)) {
			return 1;
		}
		return insert_with_markers($htaccess, $section, array()) ? 1 : -1;
	}

	/* main function which updates lines to .htaccess file according to plugin settings */
	public function write_to_htaccess()
	{
		$rules = $this->getrules();
		if ($rules == -1) {
			return -1;
		}
		$this->load_htaccess_helpers();
		$htaccess = $this->htaccess_path();
		// insert_with_markers() wraps the lines in "# BEGIN/# END AEH: Speed Optimization Plugin",
		// replacing any block written by earlier versions of the plugin.
		$lines = array_values(array_filter(array_map('rtrim', explode(PHP_EOL, $rules)), 'strlen'));
		return insert_with_markers($htaccess, 'AEH: Speed Optimization Plugin', $lines) ? 1 : -1;
	}

	/* getting lines to be added in .htaccess files base on settings */
	private function getrules()
	{
		$server_software = isset($_SERVER['SERVER_SOFTWARE']) ? strtolower(sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']))) : '';
		if (strstr($server_software, 'apache')) {
			$aiowps_server = 'apache';
		} else if (strstr($server_software, 'nginx')) {
			$aiowps_server = 'nginx';
		} else if (strstr($server_software, 'litespeed')) {
			$aiowps_server = 'litespeed';
		} else {
			return -1;
		}
		$rules = '';
		// SECURITY: re-sanitize stored settings and only emit whitelisted MIME types,
		// so nothing user-controlled can ever reach .htaccess as a raw directive.
		$aeh_expires_headers_settings = $this->settings->parse_expires_headers_settings(get_option('aeh_expires_headers_settings', array()));
		$allowed_types = $this->settings->get_allowed_cache_types();
		$rules .= '<IfModule mod_expires.c>' . PHP_EOL;
		$rules .= 'ExpiresActive on' . PHP_EOL;
		foreach ($allowed_types as $key => $types) {
			$rules .= '#' . $key . PHP_EOL;
			if (empty($aeh_expires_headers_settings['general'][$key])) {
				continue;
			}
			$expiry_days = ! empty($aeh_expires_headers_settings['expires_days'][$key]) ? (int) $aeh_expires_headers_settings['expires_days'][$key] : 30;
			foreach ($types as $type) {
				if (! empty($aeh_expires_headers_settings[$key][$type])) {
					$rules .= 'ExpiresByType ' . $key . '/' . $type . ' A' . ($expiry_days * 86400) . PHP_EOL;
				}
			}
		}
		$rules .= '</IfModule>' . PHP_EOL;
		return $rules;
	}
}
