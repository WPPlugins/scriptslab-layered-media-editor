<?php
/**
 * Plugin Name:       ScriptsLab Layered Media Editor
 * Description:       Browser based image editor for WordPress media. Edit attachments with layers, crop, resize, rotate, flip, text, shapes, filters and more, and restore the original at any time.
 * Version:           1.0.0
 * Author:            WP Scripts
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Text Domain:       scriptslab-layered-media-editor
 * Domain Path:       /i18n/languages/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package ScriptsLab
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'SCRIPTSLAB_PLUGIN_FILE' ) ) {
  define( 'SCRIPTSLAB_PLUGIN_FILE', __FILE__ );
}

require_once __DIR__ . '/includes/class-scriptslab.php';

register_activation_hook( SCRIPTSLAB_PLUGIN_FILE, array( 'ScriptsLab', 'activate' ) );

add_action(
  'plugins_loaded',
  static function () {
    $scriptslab = new ScriptsLab( SCRIPTSLAB_PLUGIN_FILE );
    $scriptslab->init();
  }
);
