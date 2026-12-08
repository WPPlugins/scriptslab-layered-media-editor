<?php
/**
 * Installation related functions.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Install class.
 */
class ScriptsLab_Install {

  /**
   * Run on plugin activation.
   *
   * @param string $version Current plugin version.
   * @return void
   */
  public static function activate( $version ) {
    if ( ! get_option( 'scriptslab_activated_on' ) ) {
      update_option( 'scriptslab_activated_on', time(), false );
    }
    update_option( 'scriptslab_version', $version, false );
  }

  /**
   * Record the version when the plugin was updated without re-activation.
   *
   * @param string $version Current plugin version.
   * @return void
   */
  public static function maybe_update( $version ) {
    if ( get_option( 'scriptslab_version' ) !== $version ) {
      self::activate( $version );
    }
  }
}
