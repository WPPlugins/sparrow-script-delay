<?php
/**
 * Plugin bootstrap: settings, licence, then the free (and, when licensed, pro) features.
 *
 * Features are listed in config/features.php and pro/features.php. Each feature class takes
 * the Plugin in its constructor and has a register() method that adds its hooks.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay;

use Sparrow\ScriptDelay\Core\License;
use Sparrow\ScriptDelay\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin.
 */
final class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	public $settings;

	/**
	 * Feature objects keyed by class name.
	 *
	 * @var array
	 */
	public $features = array();

	/**
	 * Get (and on first call, boot) the plugin.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * Boot.
	 *
	 * @return void
	 */
	private function boot() {
		License::init();

		$this->settings = new Settings( array( __CLASS__, 'schema' ) );
		$this->settings->register();

		foreach ( self::feature_classes() as $class ) {
			if ( class_exists( $class ) ) {
				$feature = new $class( $this );
				$feature->register();
				$this->features[ $class ] = $feature;
			}
		}

		// The Pro tab only appears once Pro can actually be bought.
		if ( ! License::is_pro() && ( License::can_upgrade() || apply_filters( 'sparrow_sd_show_upsell', false ) ) ) {
			( new Core\Upsell( $this ) )->register();
		}
	}

	/**
	 * Settings schema (free, plus pro sections when licensed).
	 *
	 * @return array
	 */
	public static function schema() {
		$schema = include SPARROW_SD_DIR . 'config/settings.php';
		$pro    = SPARROW_SD_DIR . 'pro/settings.php';
		if ( License::is_pro() && is_readable( $pro ) ) {
			$schema['sections'] = array_merge( $schema['sections'], include $pro );
		}
		return $schema;
	}

	/**
	 * Feature classes to load.
	 *
	 * @return string[]
	 */
	public static function feature_classes() {
		$classes = include SPARROW_SD_DIR . 'config/features.php';
		$pro     = SPARROW_SD_DIR . 'pro/features.php';
		if ( License::is_pro() && is_readable( $pro ) ) {
			$classes = array_merge( $classes, include $pro );
		}
		return $classes;
	}

	/**
	 * Get a loaded feature.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return object|null
	 */
	public function feature( $class_name ) {
		return isset( $this->features[ $class_name ] ) ? $this->features[ $class_name ] : null;
	}

	/**
	 * Activation.
	 *
	 * @return void
	 */
	public static function activate() {
		$hook = __NAMESPACE__ . '\\Lifecycle';
		if ( class_exists( $hook ) && method_exists( $hook, 'activate' ) ) {
			$hook::activate();
		}
	}

	/**
	 * Deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		$hook = __NAMESPACE__ . '\\Lifecycle';
		if ( class_exists( $hook ) && method_exists( $hook, 'deactivate' ) ) {
			$hook::deactivate();
		}
	}
}
