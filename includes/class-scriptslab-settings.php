<?php
/**
 * Filterable plugin settings.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Settings class.
 */
class ScriptsLab_Settings {

  /**
   * Image mime types the editor can open and save.
   *
   * @var string[]
   */
  const EDITABLE_MIME_TYPES = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

  /**
   * Capability required to use the editor.
   *
   * @return string
   */
  public function get_capability() {
    /**
     * Filters the capability needed to use the image editor.
     *
     * @param string $capability Capability name. Default 'manage_options'.
     */
    return (string) apply_filters( 'scriptslab_capability', 'manage_options' );
  }

  /**
   * Whether the current user may use the editor at all.
   *
   * @return bool
   */
  public function current_user_can_use_editor() {
    return current_user_can( $this->get_capability() );
  }

  /**
   * Whether the current user may edit the given attachment with the editor.
   *
   * @param int $attachment_id Attachment ID.
   * @return bool
   */
  public function current_user_can_edit( $attachment_id ) {
    // Saving writes new files to the uploads folder, so uploading must be allowed too.
    return $attachment_id > 0
      && $this->current_user_can_use_editor()
      && current_user_can( 'upload_files' )
      && current_user_can( 'edit_post', $attachment_id )
      && $this->is_editable_attachment( $attachment_id );
  }

  /**
   * Whether the attachment is an image the editor supports.
   *
   * @param int $attachment_id Attachment ID.
   * @return bool
   */
  public function is_editable_attachment( $attachment_id ) {
    return 'attachment' === get_post_type( $attachment_id )
      && in_array( get_post_mime_type( $attachment_id ), $this->get_editable_mime_types(), true );
  }

  /**
   * Largest canvas, in pixels, that an image is scaled down to on load.
   *
   * @return array{width:int,height:int,resolution:int}
   */
  public function get_max_canvas() {
    /**
     * Filters the maximum canvas size used when loading an image.
     *
     * @param array $size Width and height in pixels.
     */
    $size = apply_filters(
      'scriptslab_max_canvas',
      array(
        'width'  => 1440,
        'height' => 810,
      )
    );

    $width  = max( 1, absint( $size['width'] ) );
    $height = max( 1, absint( $size['height'] ) );

    return array(
      'width'      => $width,
      'height'     => $height,
      'resolution' => $width * $height,
    );
  }

  /**
   * Mime types the editor supports.
   *
   * @return string[]
   */
  public function get_editable_mime_types() {
    /**
     * Filters the mime types the editor can open.
     *
     * @param string[] $mime_types Mime types.
     */
    return (array) apply_filters( 'scriptslab_editable_mime_types', self::EDITABLE_MIME_TYPES );
  }

  /**
   * Edits after which the review notice is shown.
   *
   * @return int
   */
  public function get_review_threshold() {
    return (int) apply_filters( 'scriptslab_review_threshold', 3 );
  }

  /**
   * Days to wait after the user picks "Maybe later" on the review notice.
   *
   * @return int
   */
  public function get_review_snooze_days() {
    return (int) apply_filters( 'scriptslab_review_snooze_days', 7 );
  }

  /**
   * URL of the review page. Empty disables the review notice.
   *
   * @return string
   */
  public function get_review_url() {
    return (string) apply_filters( 'scriptslab_review_url', '' );
  }
}
