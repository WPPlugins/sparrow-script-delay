<?php
/**
 * Removes everything the plugin stored. Runs only when the user deletes the plugin:
 * through the Freemius after_uninstall action when the SDK is loaded, otherwise through
 * a normal WordPress uninstall hook (registered on activation). Freemius does not allow
 * an uninstall.php file next to the SDK.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Uninstaller.
 */
class Uninstaller {

	/**
	 * Clean every site of a network, or the one site.
	 *
	 * @return void
	 */
	public static function run() {
		if ( self::other_copy_active() ) {
			return; // The free or Pro twin is still in use and needs the data.
		}
		// Same constant WordPress sets for uninstall.php; per-plugin cleanup steps check it.
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', plugin_basename( SPARROW_SD_FILE ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core's own uninstall constant.
		}
		$file    = SPARROW_SD_DIR . 'config/uninstall.php';
		$cleanup = is_readable( $file ) ? (array) require $file : array();
		if ( is_multisite() ) {
			foreach ( get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			) as $site_id ) {
				switch_to_blog( $site_id );
				self::site( $cleanup );
				restore_current_blog();
			}
			return;
		}
		self::site( $cleanup );
	}

	/**
	 * Whether the other copy of this plugin (free <slug>/ or Pro <slug>-premium/) is active somewhere.
	 *
	 * @return bool
	 */
	private static function other_copy_active() {
		global $wp_current_filter;
		// The copy being deleted: WordPress runs uninstall hooks inside the uninstall_<plugin file> action
		// (Freemius calls after_uninstall from within it too). Called any other way (tests), nothing is blocked.
		$leaving = '';
		foreach ( (array) $wp_current_filter as $filter ) {
			if ( 0 === strpos( (string) $filter, 'uninstall_' ) ) {
				$leaving = substr( $filter, 10 );
			}
		}
		if ( '' === $leaving ) {
			return false;
		}
		$main   = basename( SPARROW_SD_FILE );
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		foreach ( $active as $plugin ) {
			if ( $plugin !== $leaving && in_array( $plugin, array( 'sparrow-script-delay/' . $main, 'sparrow-script-delay-premium/' . $main ), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Clean one site.
	 *
	 * @param array $cleanup What to remove.
	 * @return void
	 */
	private static function site( array $cleanup ) {
		// Optional plugin-specific step that must run on each site before anything is deleted.
		if ( isset( $cleanup['before'] ) && is_callable( $cleanup['before'] ) ) {
			call_user_func( $cleanup['before'] );
		}
		delete_option( 'sparrow_sd_settings' );

		foreach ( isset( $cleanup['options'] ) ? $cleanup['options'] : array() as $option ) {
			delete_option( $option );
		}

		foreach ( isset( $cleanup['cron'] ) ? $cleanup['cron'] : array() as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		// Any other event or transient of ours (single events, locks) goes too.
		foreach ( array_keys( (array) _get_cron_array() ) as $time ) {
			$events = _get_cron_array();
			foreach ( array_keys( isset( $events[ $time ] ) ? (array) $events[ $time ] : array() ) as $hook ) {
				if ( 0 === strpos( $hook, 'sparrow_sd_' ) ) {
					wp_unschedule_hook( $hook );
				}
			}
		}
		global $wpdb;
		foreach ( array( '_transient_', '_transient_timeout_', '_site_transient_', '_site_transient_timeout_' ) as $kind ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- removing our own transients on uninstall.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $kind . 'sparrow_sd_' ) . '%' ) );
		}

		if ( ! empty( $cleanup['tables'] ) ) {
			foreach ( $cleanup['tables'] as $table ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing our own table on uninstall.
				$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . preg_replace( '/[^a-z0-9_]/', '', $table ) ) );
			}
		}

		if ( ! empty( $cleanup['meta_keys'] ) ) {
			foreach ( $cleanup['meta_keys'] as $meta_key ) {
				delete_metadata( 'post', 0, $meta_key, '', true );
			}
		}
	}
}
