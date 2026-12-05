<?php
/**
 * A single "Pro" tab on the plugin's own page. No dashboard notices, no nags.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Upsell.
 */
class Upsell {

	/**
	 * Plugin.
	 *
	 * @var \Sparrow\ScriptDelay\Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param \Sparrow\ScriptDelay\Plugin $plugin Plugin.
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
		// The feature list holds translated strings, so it is read when the tabs are built (after init), not here.
		add_filter(
			'sparrow_sd_admin_tabs',
			function ( $tabs ) {
				if ( $this->pro_features() ) {
					$tabs['pro'] = __( 'Pro', 'sparrow-script-delay' );
				}
				return $tabs;
			},
			99
		);
		add_action( 'sparrow_sd_render_tab_pro', array( $this, 'render' ) );
	}

	/**
	 * Pro feature list from config/pro-features.php.
	 *
	 * @return array
	 */
	private function pro_features() {
		$file = SPARROW_SD_DIR . 'config/pro-features.php';
		return is_readable( $file ) ? (array) include $file : array();
	}

	/**
	 * Render the tab.
	 *
	 * @return void
	 */
	public function render() {
		echo '<h2>' . esc_html__( 'What Pro adds', 'sparrow-script-delay' ) . '</h2>';
		echo '<ul style="list-style:disc;padding-left:20px;max-width:720px">';
		foreach ( $this->pro_features() as $title => $text ) {
			printf( '<li><strong>%1$s</strong> %2$s</li>', esc_html( $title ), esc_html( $text ) );
		}
		echo '</ul>';
		printf(
			'<p><a class="button button-primary" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></p>',
			esc_url( License::upgrade_url() ),
			esc_html__( 'See Pro plans', 'sparrow-script-delay' )
		);
		echo '<p class="description">' . esc_html__( 'Everything in the free version keeps working without Pro.', 'sparrow-script-delay' ) . '</p>';
	}
}
