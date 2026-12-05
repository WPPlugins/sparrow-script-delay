<?php
/**
 * Front-end work: set defer/async through core's loading strategies, and rewrite delayed
 * script tags so the browser skips them until the small loader runs them on first interaction.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay;

defined( 'ABSPATH' ) || exit;

/**
 * Optimizer.
 */
class Optimizer {

	const DELAY_TYPE = 'text/sparrow-delay';

	/**
	 * Plugin.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Whether anything was delayed on this page (the loader is only printed then).
	 *
	 * @var bool
	 */
	private $delayed = false;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp', array( $this, 'maybe_start' ) );
	}

	/**
	 * Decide once per request, after the query is known.
	 *
	 * @return void
	 */
	public function maybe_start() {
		$ctx = array(
			'is_admin'       => is_admin(),
			'is_login'       => function_exists( 'is_login' ) ? is_login() : false,
			'is_feed'        => is_feed(),
			'is_customize'   => is_customize_preview(),
			'is_rest'        => defined( 'REST_REQUEST' ) && REST_REQUEST,
			'is_embed'       => is_embed(),
			'is_preview'     => is_preview(),
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only checks which builder view this is.
			'is_builder'     => Rules::is_builder_request( wp_unslash( $_GET ) ),
			'is_amp'         => function_exists( 'amp_is_request' ) && amp_is_request(),
			'is_logged_in'   => is_user_logged_in(),
			'skip_logged_in' => (bool) $this->plugin->settings->get( 'skip_logged_in' ),
		);
		if ( ! Rules::should_run( $ctx ) || ! apply_filters( 'sparrow_sd_enabled', true ) ) {
			return;
		}
		add_action( 'wp_print_scripts', array( $this, 'apply_strategies' ), PHP_INT_MAX );
		add_action( 'wp_print_footer_scripts', array( $this, 'apply_strategies' ), 1 );
		add_filter( 'script_loader_tag', array( $this, 'filter_tag' ), 20, 3 );
		add_filter( 'wp_inline_script_attributes', array( $this, 'filter_inline' ), 20, 2 );
		add_action( 'wp_footer', array( $this, 'print_loader' ), PHP_INT_MAX );
		do_action( 'sparrow_sd_started', $this );
	}

	/**
	 * Keyword lists from settings.
	 *
	 * @param string $key Setting key.
	 * @return string[]
	 */
	public function list_setting( $key ) {
		return array_values( array_filter( array_map( 'trim', (array) $this->plugin->settings->get( $key ) ), 'strlen' ) );
	}

	/**
	 * Set the core loading strategy on scripts (WordPress 6.3+). Core keeps dependency order:
	 * it falls back to blocking when a dependent cannot be deferred.
	 *
	 * @return void
	 */
	public function apply_strategies() {
		$scripts = wp_scripts();
		$defer   = (bool) $this->plugin->settings->get( 'defer_all' );
		$exclude = $this->list_setting( 'defer_exclude' );
		$async   = $this->list_setting( 'async_list' );
		$delay   = $this->list_setting( 'delay_list' );
		$keep    = Rules::protected_handles( (bool) $this->plugin->settings->get( 'keep_jquery' ) );

		foreach ( $scripts->registered as $handle => $dep ) {
			if ( in_array( $handle, $keep, true ) || ! is_string( $dep->src ) || '' === $dep->src ) {
				continue;
			}
			if ( Rules::matches( $delay, $handle, $dep->src ) ) {
				continue; // Delayed scripts are rewritten in filter_tag().
			}
			if ( Rules::matches( $async, $handle, $dep->src ) ) {
				$scripts->add_data( $handle, 'strategy', 'async' );
			} elseif ( $defer && ! Rules::matches( $exclude, $handle, $dep->src ) && ! $scripts->get_data( $handle, 'strategy' ) ) {
				$scripts->add_data( $handle, 'strategy', 'defer' );
			}
		}
	}

	/**
	 * Rewrite the tags of a delayed script (its own tag and its before/after inline tags).
	 *
	 * @param string $tag    Tag HTML.
	 * @param string $handle Handle.
	 * @param string $src    Source URL.
	 * @return string
	 */
	public function filter_tag( $tag, $handle, $src ) {
		if ( in_array( $handle, Rules::protected_handles( (bool) $this->plugin->settings->get( 'keep_jquery' ) ), true ) ) {
			return $tag;
		}
		if ( ! Rules::matches( $this->list_setting( 'delay_list' ), $handle, (string) $src ) ) {
			return $tag;
		}
		$this->delayed = true;
		return self::delay_markup( $tag );
	}

	/**
	 * Delay inline snippets whose code contains a keyword.
	 *
	 * @param array  $attributes Attributes.
	 * @param string $code       Inline code.
	 * @return array
	 */
	public function filter_inline( $attributes, $code ) {
		if ( isset( $attributes['id'] ) && 0 === strpos( (string) $attributes['id'], 'sparrow-sd-loader' ) ) {
			return $attributes;
		}
		if ( isset( $attributes['type'] ) && ! in_array( strtolower( (string) $attributes['type'] ), array( 'text/javascript', 'module', 'application/javascript' ), true ) ) {
			return $attributes; // JSON-LD, templates and other data blocks stay as they are.
		}
		if ( Rules::matches( $this->list_setting( 'delay_list' ), '', '', (string) $code ) ) {
			$this->delayed = true;
			if ( isset( $attributes['type'] ) && 'module' === $attributes['type'] ) {
				$attributes['data-sparrow-module'] = '1';
			}
			$attributes['type'] = self::DELAY_TYPE;
		}
		return $attributes;
	}

	/**
	 * Turn every <script> in some HTML into a delayed one: src moves to data-sparrow-src,
	 * type becomes text/sparrow-delay. Data blocks (JSON-LD and the like) are left alone.
	 *
	 * @param string $html HTML containing script tags.
	 * @return string
	 */
	public static function delay_markup( $html ) {
		if ( ! class_exists( '\WP_HTML_Tag_Processor' ) ) {
			return $html;
		}
		$p = new \WP_HTML_Tag_Processor( $html );
		while ( $p->next_tag( 'script' ) ) {
			$type = strtolower( (string) $p->get_attribute( 'type' ) );
			if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'module', 'application/javascript' ), true ) ) {
				continue;
			}
			if ( 'module' === $type ) {
				$p->set_attribute( 'data-sparrow-module', '1' );
			}
			$src = $p->get_attribute( 'src' );
			if ( is_string( $src ) && '' !== $src ) {
				$p->set_attribute( 'data-sparrow-src', $src );
				$p->remove_attribute( 'src' );
			}
			$p->remove_attribute( 'defer' );
			$p->remove_attribute( 'async' );
			$p->set_attribute( 'type', self::DELAY_TYPE );
		}
		return $p->get_updated_html();
	}

	/**
	 * Mark that something was delayed by other code (Pro full-page scan).
	 *
	 * @return void
	 */
	public function mark_delayed() {
		$this->delayed = true;
	}

	/**
	 * Print the loader once, at the very end of the footer, only when needed.
	 *
	 * @return void
	 */
	public function print_loader() {
		if ( ! $this->delayed && ! apply_filters( 'sparrow_sd_force_loader', false ) ) {
			return;
		}
		$timeout = max( 0, (int) $this->plugin->settings->get( 'delay_timeout' ) );
		$code    = (string) file_get_contents( SPARROW_SD_DIR . 'assets/loader.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file, inlined to save a request.
		$code    = str_replace( '__TIMEOUT__', (string) ( $timeout * 1000 ), $code );
		$code    = str_replace( '__REPLAY__', $this->plugin->settings->get( 'replay_events' ) ? 'true' : 'false', $code );
		wp_print_inline_script_tag( $code, array( 'id' => 'sparrow-sd-loader' ) );
	}
}
