<?php
/**
 * Admin scripts and styles.
 *
 * @package ScriptsLab\Admin
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Admin_Assets class.
 */
class ScriptsLab_Admin_Assets {

  /**
   * Settings service.
   *
   * @var ScriptsLab_Settings
   */
  private $settings;

  /**
   * Constructor.
   *
   * @param ScriptsLab_Settings $settings Settings service.
   */
  public function __construct( ScriptsLab_Settings $settings ) {
    $this->settings = $settings;
  }

  /**
   * Hook in asset loading.
   *
   * @return void
   */
  public function register() {
    add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_for_media_screens' ) );
    add_action( 'wp_enqueue_media', array( $this, 'enqueue_media_integration' ) );
  }

  /**
   * Register all script and style handles. Safe to call more than once.
   *
   * @return void
   */
  public function register_handles() {
    if ( wp_script_is( 'scriptslab-editor', 'registered' ) ) {
      return;
    }

    $version = SCRIPTSLAB_VERSION;

    wp_register_script( 'scriptslab-media', scriptslab_asset_url( 'js/admin/media-integration.js' ), array( 'jquery', 'media-views' ), $version, true );
    wp_register_style( 'scriptslab-media', scriptslab_asset_url( 'css/admin/media.css' ), array(), $version );

    wp_register_script( 'scriptslab-review-notice', scriptslab_asset_url( 'js/admin/review-notice.js' ), array( 'jquery' ), $version, true );

    wp_register_script( 'scriptslab-minipaint', scriptslab_asset_url( 'vendor/minipaint/mini-paint.min.js' ), array( 'jquery' ), $version, false );
    wp_register_style( 'scriptslab-minipaint', scriptslab_asset_url( 'vendor/minipaint/mini-paint.min.css' ), array(), $version );

    wp_register_script( 'scriptslab-editor', scriptslab_asset_url( 'js/admin/editor-bridge.js' ), array( 'scriptslab-minipaint' ), $version, false );
    wp_register_style( 'scriptslab-editor', scriptslab_asset_url( 'css/admin/editor.css' ), array( 'scriptslab-minipaint' ), $version );
  }

  /**
   * Make sure the media library and integration load on media screens.
   *
   * @param string $hook_suffix Current admin page.
   * @return void
   */
  public function enqueue_for_media_screens( $hook_suffix ) {
    if ( ! in_array( $hook_suffix, array( 'post.php', 'upload.php' ), true ) ) {
      return;
    }

    // Fires wp_enqueue_media, which enqueues the integration.
    wp_enqueue_media();
  }

  /**
   * Enqueue the media modal integration.
   *
   * @return void
   */
  public function enqueue_media_integration() {
    if ( ! is_admin() || ! $this->settings->current_user_can_use_editor() ) {
      return;
    }

    $this->register_handles();

    wp_enqueue_script( 'scriptslab-media' );
    wp_enqueue_style( 'scriptslab-media' );

    wp_localize_script(
      'scriptslab-media',
      'scriptsLabMedia',
      array(
        'editorUrl' => add_query_arg( 'page', ScriptsLab_Admin_Editor::PAGE_SLUG, admin_url( 'admin.php' ) ),
        'mimeTypes' => array_values( $this->settings->get_editable_mime_types() ),
        'i18n'      => array(
          'title'          => __( 'ScriptsLab', 'scriptslab-layered-media-editor' ),
          'editButton'     => __( 'Edit with ScriptsLab', 'scriptslab-layered-media-editor' ),
          'unsavedChanges' => __( "You have unsaved changes!\n\nYour changes will be lost if you close the editor without saving.", 'scriptslab-layered-media-editor' ),
        ),
      )
    );
  }

  /**
   * Enqueue the editor screen assets.
   *
   * @param array $data Data passed to the editor script.
   * @return void
   */
  public function enqueue_editor( array $data ) {
    $this->register_handles();

    wp_enqueue_script( 'scriptslab-editor' );
    wp_enqueue_style( 'scriptslab-editor' );
    wp_localize_script( 'scriptslab-editor', 'scriptsLabEditor', $data );
  }

  /**
   * Enqueue the review notice script.
   *
   * @return void
   */
  public function enqueue_review_notice() {
    $this->register_handles();

    wp_enqueue_script( 'scriptslab-review-notice' );
    wp_localize_script(
      'scriptslab-review-notice',
      'scriptsLabReview',
      array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( ScriptsLab_Ajax::REVIEW_NONCE ),
      )
    );
  }
}
