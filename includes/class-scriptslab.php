<?php
/**
 * ScriptsLab setup.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main ScriptsLab class.
 *
 * Defines constants, loads files and wires the plugin services together.
 * Services receive their dependencies through their constructors.
 */
final class ScriptsLab {

  /**
   * Plugin version.
   *
   * @var string
   */
  const VERSION = '1.0.0';

  /**
   * Absolute path to the main plugin file.
   *
   * @var string
   */
  private $plugin_file;

  /**
   * Constructor.
   *
   * @param string $plugin_file Absolute path to the main plugin file.
   */
  public function __construct( $plugin_file ) {
    $this->plugin_file = $plugin_file;
    $this->define_constants();
    $this->includes();
  }

  /**
   * Activation callback.
   *
   * @return void
   */
  public static function activate() {
    require_once __DIR__ . '/class-scriptslab-install.php';
    ScriptsLab_Install::activate( self::VERSION );
  }

  /**
   * Boot the plugin services.
   *
   * @return void
   */
  public function init() {
    ScriptsLab_Install::maybe_update( self::VERSION );

    add_action( 'init', array( $this, 'load_textdomain' ) );

    $settings    = new ScriptsLab_Settings();
    $image_store = new ScriptsLab_Image_Store();

    $ajax = new ScriptsLab_Ajax( $settings, $image_store );
    $ajax->register();

    if ( is_admin() ) {
      $admin = new ScriptsLab_Admin( $settings, $image_store );
      $admin->register();
    }

    /**
     * Fires after ScriptsLab has been loaded.
     *
     * @param ScriptsLab_Settings    $settings    Settings service.
     * @param ScriptsLab_Image_Store $image_store Image store service.
     */
    do_action( 'scriptslab_loaded', $settings, $image_store );
  }

  /**
   * Load translations from the plugin's languages folder.
   *
   * Translations in wp-content/languages/plugins take precedence.
   *
   * @return void
   */
  public function load_textdomain() {
    load_plugin_textdomain( 'scriptslab-layered-media-editor', false, dirname( plugin_basename( $this->plugin_file ) ) . '/i18n/languages' );
  }

  /**
   * Define plugin constants.
   *
   * @return void
   */
  private function define_constants() {
    if ( ! defined( 'SCRIPTSLAB_VERSION' ) ) {
      define( 'SCRIPTSLAB_VERSION', self::VERSION );
    }
    if ( ! defined( 'SCRIPTSLAB_ABSPATH' ) ) {
      define( 'SCRIPTSLAB_ABSPATH', trailingslashit( dirname( $this->plugin_file ) ) );
    }
    if ( ! defined( 'SCRIPTSLAB_PLUGIN_URL' ) ) {
      define( 'SCRIPTSLAB_PLUGIN_URL', untrailingslashit( plugins_url( '/', $this->plugin_file ) ) );
    }
  }

  /**
   * Load required files.
   *
   * @return void
   */
  private function includes() {
    require_once SCRIPTSLAB_ABSPATH . 'includes/class-scriptslab-autoloader.php';
    ScriptsLab_Autoloader::register( SCRIPTSLAB_ABSPATH . 'includes/' );

    require_once SCRIPTSLAB_ABSPATH . 'includes/scriptslab-core-functions.php';
  }
}
