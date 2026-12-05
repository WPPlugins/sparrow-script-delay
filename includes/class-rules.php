<?php
/**
 * Pure matching rules: which scripts to delay, async or leave alone. Unit tested.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay;

defined( 'ABSPATH' ) || exit;

/**
 * Rules.
 */
class Rules {

	/**
	 * Whether a script matches any keyword. A keyword matches the handle exactly, or appears in the src.
	 *
	 * @param string[] $keywords Keywords (handles or URL parts).
	 * @param string   $handle   Script handle ('' for inline code).
	 * @param string   $src      Script URL ('' for inline code).
	 * @param string   $code     Inline code, if any.
	 * @return bool
	 */
	public static function matches( array $keywords, $handle, $src = '', $code = '' ) {
		foreach ( $keywords as $kw ) {
			$kw = trim( (string) $kw );
			if ( '' === $kw ) {
				continue;
			}
			if ( '' !== $handle && strtolower( $handle ) === strtolower( $kw ) ) {
				return true;
			}
			if ( '' !== $src && false !== stripos( $src, $kw ) ) {
				return true;
			}
			if ( '' !== $code && strlen( $kw ) >= 4 && false !== stripos( $code, $kw ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Handles that must never be deferred or delayed by us.
	 *
	 * @param bool $keep_jquery Keep jQuery blocking.
	 * @return string[]
	 */
	public static function protected_handles( $keep_jquery ) {
		$handles = array( 'sparrow-sd-loader', 'wp-polyfill', 'regenerator-runtime', 'wp-hooks', 'wp-i18n' );
		if ( $keep_jquery ) {
			$handles = array_merge( $handles, array( 'jquery', 'jquery-core', 'jquery-migrate' ) );
		}
		return $handles;
	}

	/**
	 * Whether this request should be optimised at all.
	 *
	 * @param array $ctx Request context: is_admin, is_login, is_feed, is_customize, is_rest, is_logged_in, skip_logged_in, is_amp.
	 * @return bool
	 */
	public static function should_run( array $ctx ) {
		foreach ( array( 'is_admin', 'is_login', 'is_feed', 'is_customize', 'is_rest', 'is_amp', 'is_embed', 'is_preview', 'is_builder' ) as $flag ) {
			if ( ! empty( $ctx[ $flag ] ) ) {
				return false;
			}
		}
		if ( ! empty( $ctx['skip_logged_in'] ) && ! empty( $ctx['is_logged_in'] ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Whether the request is a page builder's editing view (those load their own scripts and must not be changed).
	 *
	 * @param array $query Query vars ($_GET).
	 * @return bool
	 */
	public static function is_builder_request( array $query ) {
		foreach ( array( 'elementor-preview', 'et_fb', 'bricks', 'fl_builder', 'ct_builder', 'tve', 'vc_editable', 'vcv-action', 'brizy-edit-iframe', 'brizy-edit', 'breakdance', 'oxygen_iframe', 'zionbuilder-preview', 'siteorigin_panels_live_editor', 'cs-render' ) as $key ) {
			if ( array_key_exists( $key, $query ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Hosts of the URLs in a list of keywords (for preconnect). Plain keywords without a host are skipped.
	 *
	 * @param string[] $keywords Keywords.
	 * @return string[] Origins like https://www.googletagmanager.com.
	 */
	public static function origins( array $keywords ) {
		$out = array();
		foreach ( $keywords as $kw ) {
			$kw = trim( (string) $kw );
			if ( ! preg_match( '#^(?:https?:)?//?([a-z0-9.-]+\.[a-z]{2,})#i', $kw, $m ) && ! preg_match( '#^([a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,})(?:/|$)#i', $kw, $m ) ) {
				continue;
			}
			$out[] = 'https://' . strtolower( $m[1] );
		}
		return array_values( array_unique( $out ) );
	}
}
