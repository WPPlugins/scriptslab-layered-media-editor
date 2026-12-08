<?php
/**
 * ScriptsLab autoloader.
 *
 * @package ScriptsLab
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Maps ScriptsLab_* class names to class-scriptslab-*.php files.
 */
class ScriptsLab_Autoloader {

  /**
   * Base include path.
   *
   * @var string
   */
  private $include_path;

  /**
   * Constructor.
   *
   * @param string $include_path Base include path, with trailing slash.
   */
  public function __construct( $include_path ) {
    $this->include_path = $include_path;
  }

  /**
   * Create an autoloader and register it with SPL.
   *
   * @param string $include_path Base include path, with trailing slash.
   * @return void
   */
  public static function register( $include_path ) {
    $loader = new self( $include_path );
    spl_autoload_register( array( $loader, 'autoload' ) );
  }

  /**
   * Load the file for a class, if the class belongs to this plugin.
   *
   * @param string $class Class name.
   * @return void
   */
  public function autoload( $class ) {
    $class = strtolower( $class );

    if ( 0 !== strpos( $class, 'scriptslab_' ) ) {
      return;
    }

    $file = 'class-' . str_replace( '_', '-', $class ) . '.php';
    $path = $this->include_path;

    if ( 0 === strpos( $class, 'scriptslab_admin' ) ) {
      $path .= 'admin/';
    }

    if ( is_readable( $path . $file ) ) {
      require_once $path . $file;
    }
  }
}
