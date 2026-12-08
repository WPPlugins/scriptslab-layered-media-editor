<?php
/**
 * Saves edited images and restores originals.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * ScriptsLab_Image_Store class.
 *
 * Edited images are written next to the attachment's current file as
 * "{name}-cvx{timestamp}.{ext}". The original file is never touched, so it can
 * be restored at any time. Images edited earlier by the
 * core WordPress editor ("-e") are recognised too.
 */
class ScriptsLab_Image_Store {

  /**
   * Post meta key holding the revision history.
   *
   * @var string
   */
  const META_KEY = '_scriptslab_revisions';

  /**
   * Filename suffixes added by image editors: ScriptsLab and core.
   *
   * @var string
   */
  const EDIT_SUFFIX_PATTERN = '/-(?:cvx|e)\d+$/';

  /**
   * Image types accepted from the editor.
   *
   * @var string[]
   */
  const ACCEPTED_MIME_TYPES = array( 'image/png', 'image/jpeg', 'image/gif', 'image/webp' );

  /**
   * Sanitize a submitted base64 image data URI.
   *
   * Accepts only `data:image/{png|jpeg|gif|webp};base64,` followed by
   * characters from the base64 alphabet. Anything else is rejected outright
   * rather than stripped, since a partially cleaned image would be corrupt.
   *
   * @param mixed $data_uri Raw (unslashed) input.
   * @return string The data URI, or an empty string when it is not valid.
   */
  public function sanitize_data_uri( $data_uri ) {
    if ( ! is_string( $data_uri ) ) {
      return '';
    }

    $data_uri = trim( $data_uri );
    if ( ! preg_match( '#^data:image/(?:png|jpeg|gif|webp);base64,#', $data_uri, $match ) ) {
      return '';
    }

    $encoded = substr( $data_uri, strlen( $match[0] ) );
    $base64  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/=';
    if ( '' === $encoded || strspn( $encoded, $base64 ) !== strlen( $encoded ) ) {
      return '';
    }

    return $match[0] . $encoded;
  }

  /**
   * Save a base64 data URI as the attachment's new image.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $data_uri      Image as a base64 data URI.
   * @return string|WP_Error Saved file path, or error.
   */
  public function save_from_data_uri( $attachment_id, $data_uri ) {
    $current_path = get_attached_file( $attachment_id );
    if ( ! $current_path || ! file_exists( $current_path ) ) {
      return new WP_Error( 'scriptslab_missing_file', __( 'The attachment file could not be found.', 'scriptslab-layered-media-editor' ) );
    }

    $binary = $this->decode_data_uri( $data_uri );
    if ( is_wp_error( $binary ) ) {
      return $binary;
    }

    $original_name = $this->resolve_original_name( $attachment_id, $current_path );
    $target_path   = $this->build_revision_path( $current_path );

    $written = $this->write_image( $binary, $target_path, get_post_mime_type( $attachment_id ) );
    if ( is_wp_error( $written ) ) {
      return $written;
    }

    update_attached_file( $attachment_id, $target_path );
    $this->add_revision( $attachment_id, $original_name, wp_basename( $target_path ) );
    $this->regenerate_metadata( $attachment_id, $target_path );

    return $target_path;
  }

  /**
   * Point the attachment back at its original file.
   *
   * @param int $attachment_id Attachment ID.
   * @return string|WP_Error Restored file path, or error.
   */
  public function restore_original( $attachment_id ) {
    $original_path = $this->get_original_path( $attachment_id );
    if ( '' === $original_path ) {
      return new WP_Error( 'scriptslab_no_original', __( 'The original image could not be found.', 'scriptslab-layered-media-editor' ) );
    }

    update_attached_file( $attachment_id, $original_path );
    $this->regenerate_metadata( $attachment_id, $original_path );

    return $original_path;
  }

  /**
   * Whether the attachment currently shows an edited version that can be restored.
   *
   * @param int $attachment_id Attachment ID.
   * @return bool
   */
  public function can_restore( $attachment_id ) {
    $original_path = $this->get_original_path( $attachment_id );

    return '' !== $original_path && wp_normalize_path( $original_path ) !== wp_normalize_path( (string) get_attached_file( $attachment_id ) );
  }

  /**
   * Absolute path of the attachment's original file, if it still exists.
   *
   * @param int $attachment_id Attachment ID.
   * @return string Path, or empty string when no original exists.
   */
  public function get_original_path( $attachment_id ) {
    $current_path = get_attached_file( $attachment_id );
    if ( ! $current_path ) {
      return '';
    }

    $directory = dirname( $current_path );

    foreach ( $this->get_original_name_candidates( $attachment_id, $current_path ) as $name ) {
      $path = $directory . '/' . wp_basename( $name );
      if ( file_exists( $path ) && ! $this->belongs_to_other_attachment( $attachment_id, $path ) ) {
        return $path;
      }
    }

    return '';
  }

  /**
   * Whether a file is the main file of a different attachment.
   *
   * The original is partly found by filename, so "photo-e1.jpg" could otherwise
   * match an unrelated "photo.jpg" uploaded as its own attachment. Restoring to
   * that file would make both attachments share it, and deleting one would
   * delete the other's image.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $path          Absolute file path.
   * @return bool
   */
  private function belongs_to_other_attachment( $attachment_id, $path ) {
    $uploads = wp_get_upload_dir();
    $owner   = attachment_url_to_postid( $uploads['baseurl'] . '/' . _wp_relative_upload_path( $path ) );

    return 0 !== $owner && (int) $attachment_id !== $owner;
  }

  /**
   * Revision history stored for the attachment.
   *
   * @param int $attachment_id Attachment ID.
   * @return array{original:string,items:array<int,array{file:string,time:int}>}
   */
  public function get_revisions( $attachment_id ) {
    $revisions = get_post_meta( $attachment_id, self::META_KEY, true );

    return array(
      'original' => isset( $revisions['original'] ) ? (string) $revisions['original'] : '',
      'items'    => isset( $revisions['items'] ) && is_array( $revisions['items'] ) ? array_values( $revisions['items'] ) : array(),
    );
  }

  /**
   * Possible original filenames, most reliable first.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $current_path  Current attached file path.
   * @return string[]
   */
  private function get_original_name_candidates( $attachment_id, $current_path ) {
    $extension  = pathinfo( $current_path, PATHINFO_EXTENSION );
    $candidates = array();

    $revisions = $this->get_revisions( $attachment_id );
    if ( '' !== $revisions['original'] ) {
      $candidates[] = $revisions['original'];
    }

    $candidates[] = $this->strip_edit_suffix( pathinfo( $current_path, PATHINFO_FILENAME ) ) . '.' . $extension;

    return array_unique( $candidates );
  }

  /**
   * The original filename to record when saving a new revision.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $current_path  Current attached file path.
   * @return string
   */
  private function resolve_original_name( $attachment_id, $current_path ) {
    $original_path = $this->get_original_path( $attachment_id );

    return wp_basename( '' !== $original_path ? $original_path : $current_path );
  }

  /**
   * Remove editor suffixes such as "-cvx123" or "-e123".
   *
   * @param string $filename Filename without extension.
   * @return string
   */
  private function strip_edit_suffix( $filename ) {
    return (string) preg_replace( self::EDIT_SUFFIX_PATTERN, '', $filename );
  }

  /**
   * Build a unique path for a new revision next to the current file.
   *
   * @param string $current_path Current attached file path.
   * @return string
   */
  private function build_revision_path( $current_path ) {
    $directory = dirname( $current_path );
    $extension = pathinfo( $current_path, PATHINFO_EXTENSION );
    $base_name = $this->strip_edit_suffix( pathinfo( $current_path, PATHINFO_FILENAME ) );
    $file_name = sprintf( '%s-cvx%d%03d.%s', $base_name, time(), wp_rand( 0, 999 ), $extension );

    return $directory . '/' . wp_unique_filename( $directory, $file_name );
  }

  /**
   * Validate and decode a base64 image data URI.
   *
   * @param string $data_uri Data URI.
   * @return string|WP_Error Binary image data, or error.
   */
  private function decode_data_uri( $data_uri ) {
    if ( ! preg_match( '#^data:image/(?:png|jpeg|gif|webp);base64,#', $data_uri, $match ) ) {
      return new WP_Error( 'scriptslab_invalid_data', __( 'The submitted image data is not valid.', 'scriptslab-layered-media-editor' ) );
    }

    $encoded = substr( $data_uri, strlen( $match[0] ) );
    if ( strlen( $encoded ) * 3 / 4 > wp_max_upload_size() ) {
      return new WP_Error( 'scriptslab_too_large', __( 'The edited image is larger than the maximum upload size.', 'scriptslab-layered-media-editor' ) );
    }

    $binary     = base64_decode( $encoded, true );
    $image_info = false === $binary ? false : @getimagesizefromstring( $binary ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

    // Check the real content type: the data URI prefix is chosen by the client.
    if ( false === $image_info || ! in_array( $image_info['mime'], self::ACCEPTED_MIME_TYPES, true ) ) {
      return new WP_Error( 'scriptslab_invalid_data', __( 'The submitted image data is not valid.', 'scriptslab-layered-media-editor' ) );
    }

    return $binary;
  }

  /**
   * Write image data to disk in the attachment's format.
   *
   * Browsers cannot always encode every format from a canvas (for example GIF,
   * or WebP in some browsers) and fall back to PNG. In that case the image is
   * converted so the file content matches its extension and mime type.
   *
   * @param string $binary      Binary image data.
   * @param string $target_path Destination path.
   * @param string $target_mime Mime type the file must have.
   * @return true|WP_Error
   */
  private function write_image( $binary, $target_path, $target_mime ) {
    $image_info = getimagesizefromstring( $binary );

    if ( $image_info['mime'] === $target_mime ) {
      return $this->put_file( $target_path, $binary );
    }

    $temp_dir  = get_temp_dir();
    $temp_path = $temp_dir . wp_unique_filename( $temp_dir, 'scriptslab-' . wp_generate_password( 12, false ) . '.tmp' );
    $stored    = $this->put_file( $temp_path, $binary );
    if ( is_wp_error( $stored ) ) {
      return $stored;
    }

    $editor = wp_get_image_editor( $temp_path );
    $result = is_wp_error( $editor ) ? $editor : $editor->save( $target_path, $target_mime );
    wp_delete_file( $temp_path );

    if ( is_wp_error( $result ) ) {
      return new WP_Error( 'scriptslab_convert_failed', __( 'The edited image could not be converted to the original format.', 'scriptslab-layered-media-editor' ) );
    }

    if ( $result['path'] !== $target_path ) {
      return new WP_Error( 'scriptslab_convert_failed', __( 'The edited image could not be converted to the original format.', 'scriptslab-layered-media-editor' ) );
    }

    return true;
  }

  /**
   * Write a file using the same permissions as uploads.
   *
   * @param string $path   Destination path.
   * @param string $binary File contents.
   * @return true|WP_Error
   */
  private function put_file( $path, $binary ) {
    if ( false === file_put_contents( $path, $binary ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
      return new WP_Error( 'scriptslab_write_failed', __( 'The edited image could not be written to the uploads folder.', 'scriptslab-layered-media-editor' ) );
    }

    $stat = stat( dirname( $path ) );
    chmod( $path, $stat['mode'] & 0000666 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod

    return true;
  }

  /**
   * Record a new revision in post meta.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $original_name Original filename.
   * @param string $revision_name New revision filename.
   * @return void
   */
  private function add_revision( $attachment_id, $original_name, $revision_name ) {
    $revisions = $this->get_revisions( $attachment_id );

    if ( '' === $revisions['original'] ) {
      $revisions['original'] = $original_name;
    }
    $revisions['items'][] = array(
      'file' => $revision_name,
      'time' => time(),
    );

    update_post_meta( $attachment_id, self::META_KEY, $revisions );
  }

  /**
   * Regenerate attachment metadata and thumbnails.
   *
   * @param int    $attachment_id Attachment ID.
   * @param string $path          Image path.
   * @return void
   */
  private function regenerate_metadata( $attachment_id, $path ) {
    // wp_generate_attachment_metadata() is only defined in this core admin file.
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $metadata = wp_generate_attachment_metadata( $attachment_id, $path );

    wp_update_attachment_metadata( $attachment_id, $metadata );
  }
}
