<?php
/**
 * Editor screen.
 *
 * @package ScriptsLab\Admin
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Admin_Editor class.
 *
 * Registers a hidden admin page that renders the standalone editor document.
 * The page is loaded inside an iframe in the media modal.
 */
class ScriptsLab_Admin_Editor {

  /**
   * Admin page slug.
   *
   * @var string
   */
  const PAGE_SLUG = 'scriptslab-editor';

  /**
   * Languages the miniPAINT engine has translations for.
   *
   * @var string[]
   */
  const EDITOR_LANGUAGES = array( 'en', 'de', 'es', 'fr', 'it', 'ja', 'ko', 'lt', 'pt', 'ru', 'tr', 'zh' );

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
   * Assets service.
   *
   * @var ScriptsLab_Admin_Assets
   */
  private $assets;

  /**
   * Constructor.
   *
   * @param ScriptsLab_Settings     $settings    Settings service.
   * @param ScriptsLab_Image_Store  $image_store Image store service.
   * @param ScriptsLab_Admin_Assets $assets      Assets service.
   */
  public function __construct( ScriptsLab_Settings $settings, ScriptsLab_Image_Store $image_store, ScriptsLab_Admin_Assets $assets ) {
    $this->settings    = $settings;
    $this->image_store = $image_store;
    $this->assets      = $assets;
  }

  /**
   * Hook in the hidden page.
   *
   * @return void
   */
  public function register() {
    add_action( 'admin_menu', array( $this, 'add_page' ) );
  }

  /**
   * Register the hidden editor page.
   *
   * @return void
   */
  public function add_page() {
    $hook_suffix = add_submenu_page(
      'options.php',
      __( 'ScriptsLab', 'scriptslab-layered-media-editor' ),
      __( 'ScriptsLab', 'scriptslab-layered-media-editor' ),
      $this->settings->get_capability(),
      self::PAGE_SLUG,
      '__return_null'
    );

    if ( $hook_suffix ) {
      add_action( 'load-' . $hook_suffix, array( $this, 'render' ) );
    }
  }

  /**
   * Render the editor document and stop, so no admin chrome is printed.
   *
   * @return void
   */
  public function render() {
    $attachment_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

    if ( ! $this->settings->current_user_can_edit( $attachment_id ) ) {
      wp_die(
        esc_html__( 'Sorry, this image cannot be edited.', 'scriptslab-layered-media-editor' ),
        esc_html__( 'ScriptsLab', 'scriptslab-layered-media-editor' ),
        array( 'response' => 403 )
      );
    }

    $is_reload = isset( $_GET['reloaded'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['reloaded'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! $is_reload ) {
      update_option( 'scriptslab_edit_count', (int) get_option( 'scriptslab_edit_count', 0 ) + 1, false );
    }

    $this->assets->enqueue_editor( $this->get_editor_data( $attachment_id ) );

    scriptslab_render_view(
      'editor',
      array(
        'can_restore' => $this->image_store->can_restore( $attachment_id ),
      )
    );
    exit;
  }

  /**
   * Editor engine language matching the current user's locale.
   *
   * The miniPAINT engine ships its own translations for its menus and tools,
   * keyed by two-letter language code.
   *
   * @return string Language code, or "en" when the engine has no matching translation.
   */
  private function get_editor_language() {
    $language = strtolower( substr( get_user_locale(), 0, 2 ) );

    return in_array( $language, self::EDITOR_LANGUAGES, true ) ? $language : 'en';
  }

  /**
   * Data passed to the editor script.
   *
   * @param int $attachment_id Attachment ID.
   * @return array
   */
  private function get_editor_data( $attachment_id ) {
    $file      = get_attached_file( $attachment_id );
    $url       = wp_get_attachment_url( $attachment_id );
    $max       = $this->settings->get_max_canvas();
    $file_time = $file && file_exists( $file ) ? filemtime( $file ) : time();

    return array(
      'attachmentId'  => $attachment_id,
      'imageUrl'      => add_query_arg( 'cvx', $file_time, $url ),
      'imageName'     => wp_basename( $url ),
      'mimeType'      => get_post_mime_type( $attachment_id ),
      'canRestore'    => $this->image_store->can_restore( $attachment_id ),
      'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
      'adminUrl'      => admin_url(),
      'nonce'         => wp_create_nonce( ScriptsLab_Ajax::EDIT_NONCE ),
      'maxWidth'      => $max['width'],
      'maxHeight'     => $max['height'],
      'maxResolution' => $max['resolution'],
      'version'       => SCRIPTSLAB_VERSION,
      'language'      => $this->get_editor_language(),
      'i18n'          => array(
        'loading'      => __( 'Loading…', 'scriptslab-layered-media-editor' ),
        'saving'       => __( 'Please wait… Saving image…', 'scriptslab-layered-media-editor' ),
        'restoring'    => __( 'Please wait… Restoring original image…', 'scriptslab-layered-media-editor' ),
        'loadFailed'   => __( 'Sorry, the image could not be loaded.', 'scriptslab-layered-media-editor' ),
        'requestError' => __( 'Something went wrong. Please try again.', 'scriptslab-layered-media-editor' ),
        'confirmReset' => __( 'Restore the original image? Unsaved changes will be lost.', 'scriptslab-layered-media-editor' ),
      ),
    );
  }
}
