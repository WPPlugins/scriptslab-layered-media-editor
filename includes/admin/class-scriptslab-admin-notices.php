<?php
/**
 * Admin notices.
 *
 * @package ScriptsLab\Admin
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Admin_Notices class.
 */
class ScriptsLab_Admin_Notices {

  /**
   * Settings service.
   *
   * @var ScriptsLab_Settings
   */
  private $settings;

  /**
   * Assets service.
   *
   * @var ScriptsLab_Admin_Assets
   */
  private $assets;

  /**
   * Constructor.
   *
   * @param ScriptsLab_Settings     $settings Settings service.
   * @param ScriptsLab_Admin_Assets $assets   Assets service.
   */
  public function __construct( ScriptsLab_Settings $settings, ScriptsLab_Admin_Assets $assets ) {
    $this->settings = $settings;
    $this->assets   = $assets;
  }

  /**
   * Hook in notices.
   *
   * @return void
   */
  public function register() {
    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
    add_action( 'admin_notices', array( $this, 'review_notice' ) );
  }

  /**
   * Enqueue the notice script when the notice will be shown.
   *
   * @return void
   */
  public function enqueue() {
    if ( $this->should_show_review_notice() ) {
      $this->assets->enqueue_review_notice();
    }
  }

  /**
   * Print the review request notice.
   *
   * @return void
   */
  public function review_notice() {
    if ( ! $this->should_show_review_notice() ) {
      return;
    }

    scriptslab_render_view(
      'notice-review',
      array(
        'review_url' => $this->settings->get_review_url(),
      )
    );
  }

  /**
   * Whether the review notice should be shown.
   *
   * @return bool
   */
  private function should_show_review_notice() {
    return '' !== $this->settings->get_review_url()
      && $this->settings->current_user_can_use_editor()
      && ! get_option( 'scriptslab_review_done' )
      && time() > (int) get_option( 'scriptslab_review_later_time', 0 )
      && (int) get_option( 'scriptslab_edit_count', 0 ) >= $this->settings->get_review_threshold();
  }
}
