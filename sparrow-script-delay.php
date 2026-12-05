<?php
/**
 * Plugin Name:       Sparrow Script Delay - Defer JavaScript
 * Plugin URI:        https://wordpress.org/plugins/sparrow-script-delay/
 * Description:       Speeds up page loads by deferring JavaScript and holding back chat widgets, trackers and other third-party scripts until the visitor scrolls, taps or moves the mouse.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Sparrow Plugins
 * Author URI:        https://profiles.wordpress.org/sparrowplugins/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sparrow-script-delay
 * Domain Path:       /languages
 *
 * @package Sparrow\ScriptDelay
 */

defined( 'ABSPATH' ) || exit;

// A second copy is already loaded (the free and Pro versions are both installed): let Freemius switch to this one.
if ( defined( 'SPARROW_SD_FILE' ) ) {
	$sparrow_sd_fs = class_exists( 'Sparrow\\ScriptDelay\\Core\\License' ) ? \Sparrow\ScriptDelay\Core\License::fs() : null;
	if ( $sparrow_sd_fs && method_exists( $sparrow_sd_fs, 'set_basename' ) ) {
		$sparrow_sd_fs->set_basename( is_dir( __DIR__ . '/pro' ), __FILE__ );
	}
	return;
}

define( 'SPARROW_SD_VERSION', '1.0.0' );
define( 'SPARROW_SD_FILE', __FILE__ );
define( 'SPARROW_SD_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPARROW_SD_URL', plugin_dir_url( __FILE__ ) );

require_once SPARROW_SD_DIR . 'includes/core/class-autoloader.php';
\Sparrow\ScriptDelay\Core\Autoloader::register( 'Sparrow\ScriptDelay', SPARROW_SD_DIR . 'includes' );

// Freemius must start when this file loads, so it also runs while WordPress uninstalls the plugin.
\Sparrow\ScriptDelay\Core\License::init();
\Sparrow\ScriptDelay\Core\License::on_uninstall( array( '\Sparrow\ScriptDelay\Core\Uninstaller', 'run' ) );

register_activation_hook( __FILE__, array( '\Sparrow\ScriptDelay\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\Sparrow\ScriptDelay\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( '\Sparrow\ScriptDelay\Plugin', 'instance' ) );
