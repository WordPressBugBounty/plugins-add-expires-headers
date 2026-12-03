<?php

if (! defined('ABSPATH')) {
  die;
}

/*
* Declaring Class
*/

class AEH_Settings
{
  private static $instance = null;
  /**
   * Singleton instance accessor
   * 
   * @return AEH_Settings
   */
  public static function get_instance()
  {
    if (! self::$instance) {
      self::$instance = new self();
    }
    return self::$instance;
  }

  public $expires_headers_image_types = array(
    'gif' => true,
    'ico' => true,
    'jpeg' => true,
    'jpg' => true,
    'png' => true,
    'tiff' => true,
    'webp' => true,
  );
  public $expires_headers_audio_types = array(
    'dct' => true,
    'gsm' => true,
    'mp3' => true,
    'ogg' => true,
    'raw' => true,
    'vox' => true,
    'wav' => true,
  );
  public $expires_headers_minify_default_excludes = array(
    '/jquery-migrate.js',
    '/jquery-migrate.min.js',
    '/jquery.min.js',
    '/jquery.js',
  );
  public $expires_headers_minify_pb_keywords = array(
    'vc_action',
    'elementor',
    'customize_theme',
    'preview_id',
    'tve',
    'et_fb',
    'PageSpeed'
  );
  public $expires_headers_video_types = array(
    '3gp' => true,
    'avi' => true,
    'flv' => true,
    'mkv' => true,
    'mp4' => true,
    'webm' => true,
    'wmv' => true,
  );
  public $expires_headers_font_types = array(
    'otf' => true,
    'ttf' => true,
    'woff' => true,
    'woff2' => true,
  );
  public $expires_headers_text_types = array(
    'css' => true,
  );
  public $expires_headers_application_types = array(
    'js' => true,
    'javascript' => true,
    'x-javascript' => true,
  );
  public $expires_headers_general_settings = array(
    'image' => false,
    'audio' => false,
    'video' => false,
    'font' => false,
    'text' => false,
    'application' => false,
  );
  public $expires_headers_days_settings = array(
    'image' => 375,
    'audio' => 375,
    'video' => 375,
    'font' => 375,
    'text' => 375,
    'application' => 375,
  );
  public $expires_headers_clear_all_cache = array(
    'Breeze_PurgeCache' => array('Breeze_PurgeCache', 'breeze_cache_flush'),
    'cachify_flush_cache' => 'cachify_flush_cache',
    'comet_cache' => array('comet_cache', 'clear'),
    'just_test' => 'just_test',
    'rocket_clean_domain' => 'rocket_clean_domain',
    'sg_cachepress_purge_cache' => 'sg_cachepress_purge_cache',
    'Swift_Performance_Cache' => array('Swift_Performance_Cache', 'clear_all_cache'),
    'wp_cache_flush' => 'wp_cache_flush',
    'w3tc_pgcache_flush' => 'w3tc_pgcache_flush',
    'wp_cache_clear_cache' => 'wp_cache_clear_cache',
    'zencache' => array('zencache', 'clear'),
  );
  public $expires_headers_minify_settings = array(
    'process_css' => true,
    'min_css' => true,
    'inline_footer_css' => true,
    'async_css' => false,
    'min_html' => true,
    'inline_gfonts' => true,
    'escape_admin' => true,
  );

  public function init_minify_default()
  {
    $defaults = array(
      'process_css' => true,
      'min_css' => true,
      'inline_footer_css' => true,
      'async_css' => false,
      'min_html' => true,
      'inline_gfonts' => true,
      'escape_admin' => true,
    );
    return $defaults;
  }

  /**
   * Sanitize cache (expires headers) settings.
   *
   * SECURITY: only whitelisted groups and file types are kept. Array keys used to be
   * taken straight from $_POST and written into .htaccess (ExpiresByType group/key),
   * which allowed arbitrary .htaccess directives to be injected.
   *
   * @param mixed $settings Raw settings.
   * @return array
   */
  public function parse_expires_headers_settings($settings)
  {
    $settings = is_array($settings) ? $settings : array();
    $clean    = array(
      'general'      => array(),
      'expires_days' => array(),
    );
    foreach ($this->get_allowed_cache_types() as $group => $types) {
      $clean[$group] = array();
      if (! empty($settings['general'][$group])) {
        $clean['general'][$group] = true;
      }
      if (isset($settings[$group]) && is_array($settings[$group])) {
        foreach ($types as $type) {
          if (! empty($settings[$group][$type])) {
            $clean[$group][$type] = true;
          }
        }
      }
      $days = isset($settings['expires_days'][$group]) ? absint($settings['expires_days'][$group]) : 0;
      if ($days < 1) {
        $days = isset($this->expires_headers_days_settings[$group]) ? (int) $this->expires_headers_days_settings[$group] : 30;
      }
      $clean['expires_days'][$group] = min($days, 3650);
    }
    return $clean;
  }

  /**
   * Whitelist of cache groups => MIME sub-types that may be written to .htaccess.
   * Developers can extend it, but every value is still validated with a strict regex.
   *
   * @return array
   */
  public function get_allowed_cache_types()
  {
    $allowed = array();
    foreach (array_keys($this->expires_headers_general_settings) as $group) {
      $prop = 'expires_headers_' . $group . '_types';
      $allowed[$group] = isset($this->$prop) && is_array($this->$prop) ? array_keys($this->$prop) : array();
    }
    $allowed = apply_filters('add_expires_headers_allowed_cache_types', $allowed);
    $safe    = array();
    foreach ((array) $allowed as $group => $types) {
      if (! is_string($group) || ! preg_match('/^[a-z]+$/', $group)) {
        continue;
      }
      $safe[$group] = array();
      foreach ((array) $types as $type) {
        if (is_string($type) && preg_match('/^[a-z0-9][a-z0-9.+\-]*$/i', $type)) {
          $safe[$group][] = $type;
        }
      }
    }
    return $safe;
  }

  /**
   * Sanitize the "exclude from minification" list (comma separated file names/paths).
   *
   * @param mixed $str Raw value.
   * @return string
   */
  public function parse_expires_headers_minify_escape_settings($str)
  {
    if (! is_string($str)) {
      return '';
    }
    $items = array_filter(array_map('trim', explode(',', sanitize_textarea_field(wp_unslash($str)))));
    $items = array_map(function ($item) {
      return preg_replace('/[^A-Za-z0-9._\-\/:?=&%~*]/', '', $item);
    }, $items);
    return implode(', ', array_filter($items));
  }

  /**
   * Sanitize minify settings - only known boolean keys are kept.
   *
   * @param mixed $settings Raw settings.
   * @return array
   */
  public function parse_expires_headers_minify_settings($settings)
  {
    $settings = is_array($settings) ? $settings : array();
    $clean    = array();
    foreach (array_keys($this->init_minify_default()) as $key) {
      if (! empty($settings[$key]) && filter_var($settings[$key], FILTER_VALIDATE_BOOLEAN)) {
        $clean[$key] = true;
      }
    }
    return $clean;
  }

  public function parse_expires_headers_main_settings($settings)
  {
    $args = array(
      'expires_headers' => array(
        'filter' => FILTER_VALIDATE_BOOLEAN,
      ),
    );
    $settings = filter_var_array($settings, $args);
    return $settings;
  }

  public function init_general_defaults()
  {
    $defaults = array(
      'general' => array(
        'image' => true,
        'audio' => false,
        'video' => false,
        'font' => false,
        'text' => false,
        'application' => false,
      ),
      'image'   => array(
        'gif' => true,
        'ico' => true,
        'jpeg' => true,
        'jpg' => true,
        'png' => true,
        'tiff' => true,
        'webp' => true,
      ),
      'audio'       => array(
        'dct' => true,
        'gsm' => true,
        'mp3' => true,
        'ogg' => true,
        'raw' => true,
        'vox' => true,
        'wav' => true,
      ),
      'video'         => array(
        '3gp' => true,
        'avi' => true,
        'flv' => true,
        'mkv' => true,
        'mp4' => true,
        'webm' => true,
        'wmv' => true,
      ),
      'font' => array(
        'otf' => true,
        'ttf' => true,
        'woff' => true,
        'woff2' => true,
      ),
      'text'   => array(
        'css' => true,
      ),
      'application' => array(
        'js' => true,
        'javascript' => true,
        'x-javascript' => true,
      ),
      'expires_days' => array(
        'image' => 375,
        'audio' => 375,
        'video' => 375,
        'font' => 375,
        'text' => 375,
        'application' => 375,
      ),
    );
    return $defaults;
  }
  public $lazy_loading_settings = array(
    'enable' => true,
    'lazyload_images' => true,
    'lazyload_iframes' => true,
    'lazyload_videos' => true,
    'lazyload_backgrounds' => true,
    'lazyload_widgets' => false,
    'lazyload_shortcodes' => false,
    'exclude_selectors' => '',
    'support_srcset' => true,
    'animation_on_load' => 'fade-in',
    'placeholder_url' => '',
  );
  /**
   * Allowed values for the "animation on load" option.
   *
   * @return array
   */
  public static function get_allowed_animations()
  {
    return array('none', 'fade-in', 'slide-bottom', 'slide-right', 'slide-left');
  }

  /**
   * Sanitize lazy loading settings.
   *
   * SECURITY: previously text fields were stored with FILTER_UNSAFE_RAW and printed
   * unescaped (admin page and front-end class attributes).
   *
   * @param mixed $settings Raw settings (already unslashed).
   * @return array
   */
  public static function parse_lazy_loading_settings($settings)
  {
    $settings = is_array($settings) ? $settings : array();
    $clean    = array();
    foreach (array('enable', 'lazyload_images', 'lazyload_iframes', 'lazyload_videos', 'lazyload_backgrounds', 'lazyload_widgets', 'lazyload_shortcodes', 'support_srcset') as $key) {
      $clean[$key] = ! empty($settings[$key]) && filter_var($settings[$key], FILTER_VALIDATE_BOOLEAN);
    }

    $clean['shortcode_tags'] = array();
    if (! empty($settings['shortcode_tags']) && is_array($settings['shortcode_tags'])) {
      foreach ($settings['shortcode_tags'] as $row) {
        if (! is_array($row) || empty($row['shortcodeTag']) || ! is_string($row['shortcodeTag'])) {
          continue;
        }
        $tag = preg_replace('/["<>\\\\]/', '', sanitize_text_field($row['shortcodeTag']));
        if ('' !== $tag) {
          $clean['shortcode_tags'][] = array('shortcodeTag' => $tag);
        }
      }
    }

    $selectors = isset($settings['exclude_selectors']) && is_string($settings['exclude_selectors']) ? sanitize_text_field($settings['exclude_selectors']) : '';
    $clean['exclude_selectors'] = preg_replace('/[^A-Za-z0-9_\-.#,\s]/', '', $selectors);

    $animation = isset($settings['animation_on_load']) && is_string($settings['animation_on_load']) ? sanitize_key($settings['animation_on_load']) : 'none';
    $clean['animation_on_load'] = in_array($animation, self::get_allowed_animations(), true) ? $animation : 'none';

    $placeholder = isset($settings['placeholder_url']) && is_string($settings['placeholder_url']) ? esc_url_raw(trim($settings['placeholder_url']), array('http', 'https')) : '';
    $clean['placeholder_url'] = $placeholder;

    return $clean;
  }
}
