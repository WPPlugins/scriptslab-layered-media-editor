<?php
/**
 * AJAX event handlers.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Ajax class.
 */
class ScriptsLab_Ajax {

  /**
   * Nonce action for editing an image.
   *
   * @var string
   */
  const EDIT_NONCE = 'scriptslab_edit_image';

  /**
   * Nonce action for the review notice.
   *
   * @var string
   */
  const REVIEW_NONCE = 'scriptslab_review';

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
   * Hook in AJAX handlers.
   *
   * @return void
   */
  public function register() {
    add_action( 'wp_ajax_scriptslab_save_image', array( $this, 'save_image' ) );
    add_action( 'wp_ajax_scriptslab_restore_image', array( $this, 'restore_image' ) );
    add_action( 'wp_ajax_scriptslab_review_later', array( $this, 'review_later' ) );
    add_action( 'wp_ajax_scriptslab_review_done', array( $this, 'review_done' ) );
  }

  /**
   * Save the edited image.
   *
   * @return void
   */
  public function save_image() {
    check_ajax_referer( self::EDIT_NONCE, 'nonce' );

    $attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
    $this->authorise_attachment( $attachment_id );

    // Sanitised with a strict base64 data URI check: sanitize_text_field() would corrupt image data.
    $data_uri = isset( $_POST['image'] ) ? $this->image_store->sanitize_data_uri( wp_unslash( $_POST['image'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_data_uri() is the sanitiser.
    if ( '' === $data_uri ) {
      wp_send_json_error( array( 'message' => __( 'The submitted image data is not valid.', 'scriptslab-layered-media-editor' ) ), 400 );
    }

    $result = $this->image_store->save_from_data_uri( $attachment_id, $data_uri );
    if ( is_wp_error( $result ) ) {
      wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
    }

    wp_send_json_success( $this->get_attachment_state( $attachment_id ) );
  }

  /**
   * Restore the original image.
   *
   * @return void
   */
  public function restore_image() {
    check_ajax_referer( self::EDIT_NONCE, 'nonce' );

    $attachment_id = isset( $_POST['attachment_id'] ) ? absint( $_POST['attachment_id'] ) : 0;
    $this->authorise_attachment( $attachment_id );

    $result = $this->image_store->restore_original( $attachment_id );
    if ( is_wp_error( $result ) ) {
      wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
    }

    wp_send_json_success( $this->get_attachment_state( $attachment_id ) );
  }

  /**
   * Hide the review notice for a while.
   *
   * @return void
   */
  public function review_later() {
    $this->verify_review_request();
    update_option( 'scriptslab_review_later_time', time() + $this->settings->get_review_snooze_days() * DAY_IN_SECONDS, false );
    wp_send_json_success();
  }

  /**
   * Hide the review notice permanently.
   *
   * @return void
   */
  public function review_done() {
    $this->verify_review_request();
    update_option( 'scriptslab_review_done', 1, false );
    wp_send_json_success();
  }

  /**
   * Check that the current user may edit the attachment.
   *
   * Ends the request with an error response when the check fails.
   *
   * @param int $attachment_id Attachment ID.
   * @return void
   */
  private function authorise_attachment( $attachment_id ) {
    if ( ! $this->settings->current_user_can_edit( $attachment_id ) ) {
      wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to edit this image.', 'scriptslab-layered-media-editor' ) ), 403 );
    }
  }

  /**
   * Check the nonce and permissions for review notice actions.
   *
   * @return void
   */
  private function verify_review_request() {
    check_ajax_referer( self::REVIEW_NONCE, 'nonce' );

    if ( ! $this->settings->current_user_can_use_editor() ) {
      wp_send_json_error( null, 403 );
    }
  }

  /**
   * State returned to the editor after a change.
   *
   * @param int $attachment_id Attachment ID.
   * @return array
   */
  private function get_attachment_state( $attachment_id ) {
    return array(
      'url'        => wp_get_attachment_url( $attachment_id ),
      'canRestore' => $this->image_store->can_restore( $attachment_id ),
    );
  }
}
