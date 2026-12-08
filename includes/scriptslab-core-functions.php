<?php
/**
 * ScriptsLab core functions.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Render an admin view from includes/admin/views.
 *
 * @param string $view View name without "html-" prefix and ".php" suffix.
 * @param array  $args Variables made available to the view.
 * @return void
 */
function scriptslab_render_view( $view, array $args = array() ) {
  $file = SCRIPTSLAB_ABSPATH . 'includes/admin/views/html-' . sanitize_key( $view ) . '.php';

  if ( ! is_readable( $file ) ) {
    return;
  }

  // Views read their data from $args only.
  include $file;
}

/**
 * URL of a file inside the plugin's assets folder.
 *
 * @param string $path Path relative to assets/.
 * @return string
 */
function scriptslab_asset_url( $path ) {
  return SCRIPTSLAB_PLUGIN_URL . '/assets/' . ltrim( $path, '/' );
}
