<?php
/**
 * ScriptsLab admin.
 *
 * @package ScriptsLab\Admin
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Admin class. Wires up the admin services.
 */
class ScriptsLab_Admin {

  /**
   * Settings service.
   *
   * @var ScriptsLab_Settings
   */
  private $settings;

  /**
   * Image store service.
   *
   * @var ScriptsLab_Image_Store
   */
  private $image_store;

  /**
   * Constructor.
   *
   * @param ScriptsLab_Settings    $settings    Settings service.
   * @param ScriptsLab_Image_Store $image_store Image store service.
   */
  public function __construct( ScriptsLab_Settings $settings, ScriptsLab_Image_Store $image_store ) {
    $this->settings    = $settings;
    $this->image_store = $image_store;
  }

  /**
   * Register the admin services.
   *
   * @return void
   */
  public function register() {
    $assets = new ScriptsLab_Admin_Assets( $this->settings );
    $assets->register();

    $editor = new ScriptsLab_Admin_Editor( $this->settings, $this->image_store, $assets );
    $editor->register();

    $notices = new ScriptsLab_Admin_Notices( $this->settings, $assets );
    $notices->register();
  }
}
