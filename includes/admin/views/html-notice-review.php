<?php
/**
 * Review request notice.
 *
 * @package ScriptsLab\Admin\Views
 * @since   1.0.0
 *
 * @var array $args {
 *   @type string $review_url Review page URL.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="notice notice-success is-dismissible cvx-review-notice">
  <p>
    <?php
    echo wp_kses(
      sprintf(
        /* translators: %s: Plugin name. */
        __( 'Glad you are finding %s useful!', 'scriptslab-layered-media-editor' ),
        '<strong>' . esc_html__( 'ScriptsLab', 'scriptslab-layered-media-editor' ) . '</strong>'
      ),
      array( 'strong' => array() )
    );
    ?>
    <br>
    <?php esc_html_e( 'If you have a moment, please help spread the word by leaving a review.', 'scriptslab-layered-media-editor' ); ?>
  </p>
  <p>
    <a href="<?php echo esc_url( $args['review_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Sure, I will write a review!', 'scriptslab-layered-media-editor' ); ?></a>
    <span class="cvx-review-notice__separator" aria-hidden="true">|</span>
    <button type="button" class="button-link cvx-review-action" data-cvx-action="scriptslab_review_done"><?php esc_html_e( 'I have already reviewed it', 'scriptslab-layered-media-editor' ); ?></button>
    <span class="cvx-review-notice__separator" aria-hidden="true">|</span>
    <button type="button" class="button-link cvx-review-action" data-cvx-action="scriptslab_review_later"><?php esc_html_e( 'Maybe later', 'scriptslab-layered-media-editor' ); ?></button>
  </p>
</div>
