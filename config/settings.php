<?php
/**
 * Settings schema.
 *
 * @package Sparrow\ScriptDelay
 */

defined( 'ABSPATH' ) || exit;

return array(
	'page'     => array(
		'parent'     => 'options-general.php',
		'title'      => __( 'Sparrow Script Delay', 'sparrow-script-delay' ),
		'menu_title' => __( 'Sparrow Script Delay', 'sparrow-script-delay' ),
	),
	'sections' => array(
		'defer' => array(
			'title'       => __( 'Defer', 'sparrow-script-delay' ),
			'description' => __( 'Deferred scripts download in parallel and run after the page is parsed, in order.', 'sparrow-script-delay' ),
			'fields'      => array(
				'defer_all'     => array(
					'type'    => 'checkbox',
					'label'   => __( 'Defer scripts', 'sparrow-script-delay' ),
					'text'    => __( 'Defer every front-end script that WordPress can safely defer (check a few pages after turning this on)', 'sparrow-script-delay' ),
					'default' => false,
				),
				'keep_jquery'   => array(
					'type'    => 'checkbox',
					'label'   => __( 'jQuery', 'sparrow-script-delay' ),
					'text'    => __( 'Keep jQuery loading normally (safest; many themes need it right away)', 'sparrow-script-delay' ),
					'default' => true,
				),
				'defer_exclude' => array(
					'type'    => 'textarea',
					'label'   => __( 'Never defer', 'sparrow-script-delay' ),
					'help'    => __( 'One per line: a script handle, or part of its URL.', 'sparrow-script-delay' ),
					'default' => array(),
				),
				'async_list'    => array(
					'type'    => 'textarea',
					'label'   => __( 'Load these async instead', 'sparrow-script-delay' ),
					'help'    => __( 'For independent scripts that do not depend on others. One per line.', 'sparrow-script-delay' ),
					'default' => array(),
				),
			),
		),
		'delay' => array(
			'title'       => __( 'Delay until interaction', 'sparrow-script-delay' ),
			'description' => __( 'Matching scripts do not load until the visitor scrolls, taps, presses a key or moves the mouse.', 'sparrow-script-delay' ),
			'fields'      => array(
				'delay_list'     => array(
					'type'    => 'textarea',
					'label'   => __( 'Delay these', 'sparrow-script-delay' ),
					'help'    => __( 'One per line: a handle, part of a URL (googletagmanager.com, connect.facebook.net, hotjar.com, clarity.ms, embed.tawk.to), or a word found in an inline snippet (gtag, fbq). Inline snippets are caught when a plugin adds them the WordPress way; snippets pasted straight into the theme need Pro.', 'sparrow-script-delay' ),
					'default' => array(),
				),
				'delay_timeout'  => array(
					'type'    => 'number',
					'label'   => __( 'Load anyway after (seconds)', 'sparrow-script-delay' ),
					'help'    => __( '0 waits for interaction only.', 'sparrow-script-delay' ),
					'default' => 8,
					'min'     => 0,
					'max'     => 60,
				),
				'replay_events'  => array(
					'type'    => 'checkbox',
					'label'   => __( 'Page-load events', 'sparrow-script-delay' ),
					'text'    => __( 'Fire the page-load events again after delayed scripts run, so scripts that wait for them still start', 'sparrow-script-delay' ),
					'help'    => __( 'Turn this off if something on the page starts twice after the first scroll or tap.', 'sparrow-script-delay' ),
					'default' => true,
				),
				'skip_logged_in' => array(
					'type'    => 'checkbox',
					'label'   => __( 'Logged-in users', 'sparrow-script-delay' ),
					'text'    => __( 'Do not change anything for logged-in users', 'sparrow-script-delay' ),
					'default' => false,
				),
			),
		),
	),
);
