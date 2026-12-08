<?php
/**
 * Standalone editor document, loaded inside the media modal iframe.
 *
 * The element IDs inside .wrapper are required by the miniPAINT engine.
 *
 * @package ScriptsLab\Admin\Views
 * @since   1.0.0
 *
 * @var array $args {
 *   @type bool $can_restore Whether the original image can be restored.
 * }
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
  <meta charset="<?php bloginfo( 'charset' ); ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?php esc_html_e( 'ScriptsLab', 'scriptslab-layered-media-editor' ); ?></title>
  <?php wp_print_styles( 'scriptslab-editor' ); ?>
  <?php wp_print_scripts( 'scriptslab-editor' ); ?>
</head>
<body class="theme-light cvx-editor">
  <div class="cvx-overlay is-visible" id="cvx-overlay" role="status" aria-live="polite">
    <span class="cvx-overlay__message"><?php esc_html_e( 'Loading…', 'scriptslab-layered-media-editor' ); ?></span>
  </div>

  <div class="wrapper">
    <div class="submenu cvx-toolbar">
      <div class="cvx-toolbar__actions">
        <button type="button" class="cvx-button cvx-button--primary" id="cvx-save">
          <?php esc_html_e( 'Save image', 'scriptslab-layered-media-editor' ); ?>
        </button>
        <button type="button" class="cvx-button" id="cvx-restore"<?php echo $args['can_restore'] ? '' : ' hidden'; ?>>
          <?php esc_html_e( 'Restore original', 'scriptslab-layered-media-editor' ); ?>
        </button>
      </div>
      <div class="block attributes" id="action_attributes"></div>
    </div>

    <div class="sidebar_left" id="tools_container"></div>

    <div class="main_wrapper" id="main_wrapper">
      <div class="canvas_wrapper" id="canvas_wrapper">
        <div id="mouse"></div>
        <div class="transparent-grid" id="canvas_minipaint_background"></div>
        <canvas id="canvas_minipaint">
          <div class="trn error"><?php esc_html_e( 'Your browser does not support canvas or JavaScript is not enabled.', 'scriptslab-layered-media-editor' ); ?></div>
        </canvas>
      </div>
    </div>

    <div class="sidebar_right">
      <div class="preview block">
        <h2 class="trn toggle" data-target="toggle_preview"><?php esc_html_e( 'Preview', 'scriptslab-layered-media-editor' ); ?></h2>
        <div id="toggle_preview"></div>
      </div>

      <div class="colors block">
        <h2 class="trn toggle" data-target="toggle_colors"><?php esc_html_e( 'Colors', 'scriptslab-layered-media-editor' ); ?></h2>
        <input type="color" class="color_area" id="main_color" value="#888888" title="<?php esc_attr_e( 'Click to change color', 'scriptslab-layered-media-editor' ); ?>">
        <div class="content" id="toggle_colors"></div>
      </div>

      <div class="block" id="info_base">
        <h2 class="trn toggle toggle-full" data-target="toggle_info"><?php esc_html_e( 'Information', 'scriptslab-layered-media-editor' ); ?></h2>
        <div class="content" id="toggle_info"></div>
      </div>

      <div class="details block" id="details_base">
        <h2 class="trn toggle toggle-full" data-target="toggle_details"><?php esc_html_e( 'Layer details', 'scriptslab-layered-media-editor' ); ?></h2>
        <div class="content" id="toggle_details"></div>
      </div>

      <div class="layers block">
        <h2 class="trn"><?php esc_html_e( 'Layers', 'scriptslab-layered-media-editor' ); ?></h2>
        <div class="content" id="layers_base"></div>
      </div>
    </div>
  </div>

  <div class="mobile_menu">
    <button class="right_mobile_menu" id="mobile_menu_button" type="button" aria-label="<?php esc_attr_e( 'Menu', 'scriptslab-layered-media-editor' ); ?>"></button>
  </div>
  <div class="ddsmoothmenu" id="main_menu"></div>
  <div class="hidden" id="tmp"></div>
  <div id="popup"></div>
</body>
</html>
