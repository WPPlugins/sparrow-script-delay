<?php
/**
 * Licence check. Pro features are sold through Freemius; until the plugin is
 * connected to a Freemius product (config/freemius.php) every site runs the free tier.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay\Core;

defined( 'ABSPATH' ) || exit;

/**
 * License.
 */
class License {

	/**
	 * Freemius instance, when configured.
	 *
	 * @var object|null
	 */
	private static $fs = null;

	/**
	 * Load the Freemius SDK if this build ships it and a product id is set.
	 *
	 * @return void
	 */
	public static function init() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done   = true;
		$config = self::config();
		$sdk    = SPARROW_SD_DIR . 'vendor/freemius/start.php';
		if ( empty( $config['id'] ) || empty( $config['public_key'] ) || ! is_readable( $sdk ) ) {
			return;
		}
		require_once $sdk;
		if ( ! function_exists( 'fs_dynamic_init' ) ) {
			return;
		}
		self::$fs = fs_dynamic_init(
			array(
				'id'               => $config['id'],
				'slug'             => 'sparrow-script-delay',
				'type'             => 'plugin',
				'public_key'       => $config['public_key'],
				'is_premium'       => is_dir( SPARROW_SD_DIR . 'pro' ),
				'premium_suffix'   => 'Pro',
				'has_addons'       => false,
				'has_paid_plans'   => true,
				'is_org_compliant' => true,
				// Free builds open straight to the plugin screen: no opt-in takeover, nothing sent unless the user opts in later.
				'anonymous_mode'   => ! is_dir( SPARROW_SD_DIR . 'pro' ),
				'menu'             => array(
					'slug'    => 'sparrow-script-delay',
					'contact' => false,
					'support' => false,
					'parent'  => array( 'slug' => isset( $config['menu_parent'] ) ? $config['menu_parent'] : 'options-general.php' ),
				),
			)
		);
	}

	/**
	 * The Freemius instance, or null when the SDK is not loaded.
	 *
	 * @return object|null
	 */
	public static function fs() {
		return self::$fs;
	}

	/**
	 * Run a cleanup callback when the user deletes the plugin.
	 *
	 * @param callable $callback Static callable (WordPress stores it in an option).
	 * @return void
	 */
	public static function on_uninstall( $callback ) {
		// Freemius swaps in its own uninstall hook when an admin deactivates the plugin and then calls after_uninstall.
		if ( self::$fs && method_exists( self::$fs, 'add_action' ) ) {
			self::$fs->add_action( 'after_uninstall', $callback );
		}
		// Ours stays registered when Freemius is missing or the plugin was deactivated without a user (WP-CLI).
		register_activation_hook(
			SPARROW_SD_FILE,
			static function () use ( $callback ) {
				register_uninstall_hook( SPARROW_SD_FILE, $callback );
			}
		);
	}

	/**
	 * Freemius config for this plugin.
	 *
	 * @return array
	 */
	public static function config() {
		$file = SPARROW_SD_DIR . 'config/freemius.php';
		return is_readable( $file ) ? (array) include $file : array();
	}

	/**
	 * Whether the pro code is present and licensed on this site.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		if ( ! is_dir( SPARROW_SD_DIR . 'pro' ) ) {
			return false;
		}
		// Local development only: lets the test site exercise pro code without a licence server.
		if ( defined( 'SPARROW_SD_DEV_PRO' ) && SPARROW_SD_DEV_PRO && 'local' === wp_get_environment_type() ) {
			return true;
		}
		if ( self::$fs && method_exists( self::$fs, 'can_use_premium_code' ) ) {
			return (bool) self::$fs->can_use_premium_code();
		}
		return false;
	}

	/**
	 * Whether there is somewhere to buy Pro (a connected Freemius product).
	 *
	 * @return bool
	 */
	public static function can_upgrade() {
		return null !== self::$fs && method_exists( self::$fs, 'get_upgrade_url' );
	}

	/**
	 * Where the "Get Pro" link points.
	 *
	 * @return string
	 */
	public static function upgrade_url() {
		if ( self::$fs && method_exists( self::$fs, 'get_upgrade_url' ) ) {
			return self::$fs->get_upgrade_url();
		}
		return 'https://wordpress.org/plugins/sparrow-script-delay/#pro';
	}
}
