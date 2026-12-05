<?php
/**
 * Small PSR-4 style autoloader that maps Namespace\Sub\Class_Name to includes/sub/class-class-name.php.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader.
 */
class Autoloader {

	/**
	 * Register the autoloader for one root namespace.
	 *
	 * @param string $root_namespace Root namespace, e.g. Sparrow\Example.
	 * @param string $base_dir       Directory that holds the classes.
	 * @return void
	 */
	public static function register( $root_namespace, $base_dir ) {
		$prefix   = trim( $root_namespace, '\\' ) . '\\';
		$base_dir = trailingslashit( $base_dir );

		spl_autoload_register(
			static function ( $class_name ) use ( $prefix, $base_dir ) {
				if ( 0 !== strpos( $class_name, $prefix ) ) {
					return;
				}
				$relative = substr( $class_name, strlen( $prefix ) );
				$parts    = explode( '\\', $relative );
				$class    = array_pop( $parts );
				$dir      = '';
				foreach ( $parts as $part ) {
					$dir .= strtolower( str_replace( '_', '-', $part ) ) . '/';
				}
				$file = $base_dir . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
				if ( is_readable( $file ) ) {
					require_once $file;
					return;
				}
				// Pro classes (Namespace\Pro\...) live in /pro outside includes/, so the free build can drop the folder.
				if ( 0 === strpos( $relative, 'Pro\\' ) ) {
					$pro_file = dirname( $base_dir ) . '/pro/' . substr( $dir, 4 ) . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
					if ( is_readable( $pro_file ) ) {
						require_once $pro_file;
					}
				}
			}
		);
	}
}
