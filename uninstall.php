<?php
/**
 * ScriptsLab uninstall.
 *
 * Removes plugin options. Edited images, original images and their revision
 * history are user content and are intentionally kept.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$scriptslab_options = array(
  'scriptslab_version',
  'scriptslab_activated_on',
  'scriptslab_edit_count',
  'scriptslab_review_done',
  'scriptslab_review_later_time'
);

foreach ( $scriptslab_options as $scriptslab_option ) {
  delete_option( $scriptslab_option );
}
