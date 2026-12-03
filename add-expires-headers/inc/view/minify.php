<?php
/* controlling view of cache settings*/
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included from AEH_View::view(), so its variables are local to that method, not globals.
if (!defined('ABSPATH')) {
  die;
}
$errors = '';
if (!get_option('aeh_expires_headers_minify_settings')) {
  $aeh_expires_headers_minify_settings = $defaults;
  update_option('aeh_expires_headers_minify_settings', $defaults);
} else {
  $aeh_expires_headers_minify_settings = get_option('aeh_expires_headers_minify_settings');
}
$aeh_minify_nonce = isset($_POST['aeh_nonce_header']) ? sanitize_text_field(wp_unslash($_POST['aeh_nonce_header'])) : '';
if (isset($_POST['aeh_expires_headers_minify_settings']['aeh_expires_headers_minify_submit']) && wp_verify_nonce($aeh_minify_nonce, 'aeh_minify_submit')) {
  if (! current_user_can('manage_options')) {
    wp_die(esc_html__('You do not have permission to change these settings.', 'add-expires-headers'), 403);
  }
  $aeh_posted = is_array($_POST['aeh_expires_headers_minify_settings']) ? wp_unslash($_POST['aeh_expires_headers_minify_settings']) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the AEH_Settings parsers below.
  $aeh_settings_obj = AEH_Settings::get_instance();
  $aeh_expires_headers_minify_settings = $aeh_settings_obj->parse_expires_headers_minify_settings($aeh_posted);
  $aeh_escape = isset($aeh_posted['escape_minify']) ? $aeh_settings_obj->parse_expires_headers_minify_escape_settings($aeh_posted['escape_minify']) : '';
  if ('' !== $aeh_escape) {
    $aeh_expires_headers_minify_settings['escape_minify'] = $aeh_escape;
  }
  update_option('aeh_expires_headers_minify_settings', $aeh_expires_headers_minify_settings);
  echo "<script>jQuery(document).ready(function(){ M.toast({html: 'Setting Saved!', classes: 'rounded teal', displayLength:4000}); });</script>";
}
?>
<div id="test-2" class="col s12 aeh-options">
  <div class="col s12" style="margin-top:15px;vertical-align:bottom">
    <h5 class="left margin-zero" style="margin:0px">Minify Settings</h5>
    <a href="https://www.addexpiresheaders.com/pro-features/" target="_blank" style="margin-left:15px" class="waves-effect waves-light btn-small right"><i class="material-icons left">book</i>Guide</a>
  </div>
  <div class="clearfix" style="clear:both"></div>
  <div class="divider" style="margin-top:15px"></div>
  <form action="" method="POST">
    <div class="switch" style="margin-top:15px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[process_css]" <?php checked(isset($aeh_expires_headers_minify_settings['process_css']) && (!empty($aeh_expires_headers_minify_settings['process_css']))); ?>>
        <span class="lever"></span>
        <span>Enable CSS Settings</span>
      </label>
    </div>
    <div style="margin:15px 0px 0px 25px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[min_css]" <?php checked(isset($aeh_expires_headers_minify_settings['min_css']) && (!empty($aeh_expires_headers_minify_settings['min_css']))); ?>>
        <span>Enable CSS Minification</span>
      </label>
    </div>
    <div style="margin:15px 0px 0px 25px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[inline_footer_css]" <?php checked(isset($aeh_expires_headers_minify_settings['inline_footer_css']) && (!empty($aeh_expires_headers_minify_settings['inline_footer_css']))); ?>>
        <span>Inline Footer CSS</span>
      </label>
    </div>
    <div style="margin:15px 0px 0px 25px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[async_css]" <?php checked(isset($aeh_expires_headers_minify_settings['async_css']) && (!empty($aeh_expires_headers_minify_settings['async_css']))); ?>>
        <span>Async CSS Loading</span>
      </label>
    </div>
    <div class="divider" style="margin-top:15px"></div>
    <div class="switch" style="margin-top:15px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[min_html]" <?php checked(isset($aeh_expires_headers_minify_settings['min_html']) && (!empty($aeh_expires_headers_minify_settings['min_html']))); ?>>
        <span class="lever"></span>
        <span>Enable HTML Minification</span>
      </label>
    </div>
    <div class="switch" style="margin-top:15px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[inline_gfonts]" <?php checked(isset($aeh_expires_headers_minify_settings['inline_gfonts']) && (!empty($aeh_expires_headers_minify_settings['inline_gfonts']))); ?>>
        <span class="lever"></span>
        <span>Inline Google Fonts</span>
      </label>
    </div>
    <div class="divider" style="margin-top:15px"></div>
    <div class="switch" style="margin-top:15px">
      <label>
        <input type="checkbox" name="aeh_expires_headers_minify_settings[escape_admin]" <?php checked(isset($aeh_expires_headers_minify_settings['escape_admin']) && (!empty($aeh_expires_headers_minify_settings['escape_admin']))); ?>>
        <span class="lever"></span>
        <span>Escape Admin Users in Minification Process</span>
      </label>
    </div>
    <div class="input-field col s12" style="margin-top:30px">
      <textarea placeholder="for example:- dfg.css, someabc.css" name="aeh_expires_headers_minify_settings[escape_minify]" id="textarea1" class="materialize-textarea"><?php if (isset($aeh_expires_headers_minify_settings['escape_minify'])) {
                                                                                                                                                                          echo esc_textarea($aeh_expires_headers_minify_settings['escape_minify']);
                                                                                                                                                                        } ?></textarea>
      <label for="textarea1">Prevent these resources from processing during minification process</label>
    </div>
    <div class="row center-align">
      <button class="btn waves-effect waves-light" style="margin-top:15px" type="submit" name="aeh_expires_headers_minify_settings[aeh_expires_headers_minify_submit]">Submit</button>
    </div>
    <?php wp_nonce_field('aeh_minify_submit', 'aeh_nonce_header'); ?>
  </form>
  <div id="test-2" class="col s12 aeh-options">
    <div class="col s12" style="margin-top:15px;vertical-align:bottom">
      <h5 class="left margin-zero" style="margin:0px">Advance Minify Features</h5>
      <a class="waves-effect waves-light btn-small right" href="<?php echo esc_url(dd_aeh()->get_upgrade_url()); ?>"><i class="material-icons left">local_offer</i>Sign-up for Pro Version!</a>
    </div>
    <div class="clearfix" style="clear:both"></div>
    <div class="divider" style="margin-top:15px"></div>
    <div id="test-2" class="col s6">
      <ul class="row">
        <li class="valign-wrapper" style="margin-bottom:15px">
          <i class="material-icons teal-text">check_circle</i>
          <span style="margin-left:5px">Javascript files Merging</span>
        </li>
        <li class="valign-wrapper" style="margin-bottom:15px">
          <i class="material-icons teal-text">check_circle</i>
          <span style="margin-left:5px">Minification of Javascript Files</span>
        </li>
      </ul>
    </div>
    <div id="test-2" class="col s6">
      <ul class="row">
        <li class="valign-wrapper" style="margin-bottom:15px">
          <i class="material-icons teal-text">check_circle</i>
          <span style="margin-left:5px">Defering Processed Javascript Files</span>
        </li>
        <li class="valign-wrapper" style="margin-bottom:15px">
          <i class="material-icons teal-text">check_circle</i>
          <span style="margin-left:5px">Stop Defering jQuery Files</span>
        </li>
      </ul>
    </div>
    <div class="clearfix" style="clear:both"></div>
    <div class="divider"></div>
    <div class="row center-align">
      <a class="waves-effect waves-light btn-small top-mar-30" target="_blank" href="https://www.addexpiresheaders.com/pro-features/"><i class="material-icons left">list</i>Learn More About Pro Version!</a>
    </div>
  </div>
</div>