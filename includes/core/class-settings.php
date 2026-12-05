<?php
/**
 * Schema-driven settings page. The schema lives in config/settings.php (free) and pro/settings.php (pro).
 *
 * Field types: checkbox, number, select, text, textarea (one item per line, stored as array), checkboxes.
 *
 * @package Sparrow\ScriptDelay
 */

namespace Sparrow\ScriptDelay\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Settings {

	const OPTION = 'sparrow_sd_settings';

	/**
	 * Schema, or a callable that returns it. Resolved on first use, after `init`,
	 * so the schema can list post types and translated labels.
	 *
	 * @var array|callable
	 */
	private $schema;

	/**
	 * Cached values.
	 *
	 * @var array|null
	 */
	private $values = null;

	/**
	 * Constructor.
	 *
	 * @param array|callable $schema Settings schema or a loader.
	 */
	public function __construct( $schema ) {
		$this->schema = $schema;
	}

	/**
	 * The schema (loads it on first call).
	 *
	 * @return array
	 */
	public function schema() {
		if ( is_callable( $this->schema ) ) {
			$this->schema = call_user_func( $this->schema );
		}
		return $this->schema;
	}

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_page' ) );
		add_action( 'admin_init', array( $this, 'register_setting' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SPARROW_SD_FILE ), array( $this, 'action_links' ) );
		add_action( 'update_option_' . self::OPTION, array( $this, 'flush_cache' ) );
	}

	/**
	 * Settings page slug.
	 *
	 * @return string
	 */
	public function page_slug() {
		return 'sparrow-script-delay';
	}

	/**
	 * URL of the settings page.
	 *
	 * @param array $args Extra query args.
	 * @return string
	 */
	public function page_url( array $args = array() ) {
		$parent = isset( $this->schema()['page']['parent'] ) ? $this->schema()['page']['parent'] : 'options-general.php';
		return add_query_arg( array_merge( array( 'page' => $this->page_slug() ), $args ), admin_url( $parent ) );
	}

	/**
	 * Add the page to the admin menu.
	 *
	 * @return void
	 */
	public function add_page() {
		$page = $this->schema()['page'];
		add_submenu_page(
			isset( $page['parent'] ) ? $page['parent'] : 'options-general.php',
			$page['title'],
			$page['menu_title'],
			'manage_options',
			$this->page_slug(),
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add a Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( $this->page_url() ), esc_html__( 'Settings', 'sparrow-script-delay' ) )
		);
		return $links;
	}

	/**
	 * Register the option, sections and fields with the Settings API.
	 *
	 * @return void
	 */
	public function register_setting() {
		register_setting(
			$this->page_slug(),
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => $this->defaults(),
			)
		);

		foreach ( $this->schema()['sections'] as $section_id => $section ) {
			add_settings_section(
				$section_id,
				$section['title'],
				static function () use ( $section ) {
					if ( ! empty( $section['description'] ) ) {
						echo '<p>' . esc_html( $section['description'] ) . '</p>';
					}
				},
				$this->page_slug()
			);
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					$key,
					esc_html( $field['label'] ),
					array( $this, 'render_field' ),
					$this->page_slug(),
					$section_id,
					array(
						'key'       => $key,
						'field'     => $field,
						'label_for' => in_array( $field['type'], array( 'checkboxes' ), true ) ? '' : 'sparrow_sd_' . $key,
					)
				);
			}
		}
	}

	/**
	 * All fields, flattened.
	 *
	 * @return array
	 */
	public function fields() {
		$fields = array();
		foreach ( $this->schema()['sections'] as $section ) {
			foreach ( $section['fields'] as $key => $field ) {
				$fields[ $key ] = $field;
			}
		}
		return $fields;
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public function defaults() {
		$defaults = array();
		foreach ( $this->fields() as $key => $field ) {
			$defaults[ $key ] = isset( $field['default'] ) ? $field['default'] : null;
		}
		return $defaults;
	}

	/**
	 * Read one value (falls back to the default).
	 *
	 * @param string $key Field key.
	 * @return mixed
	 */
	public function get( $key ) {
		if ( null === $this->values ) {
			$stored       = get_option( self::OPTION, array() );
			$this->values = array_merge( $this->defaults(), is_array( $stored ) ? $stored : array() );
		}
		return array_key_exists( $key, $this->values ) ? $this->values[ $key ] : null;
	}

	/**
	 * Drop the cached values after a save.
	 *
	 * @return void
	 */
	public function flush_cache() {
		$this->values = null;
	}

	/**
	 * Sanitize the submitted array against the schema. Unknown keys are dropped.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = array();
		foreach ( $this->fields() as $key => $field ) {
			$raw            = array_key_exists( $key, $input ) ? $input[ $key ] : null;
			$output[ $key ] = self::sanitize_field( $field, $raw );
		}
		return $output;
	}

	/**
	 * Sanitize one value.
	 *
	 * @param array $field Field schema.
	 * @param mixed $raw   Raw value (null when absent, e.g. unticked checkbox).
	 * @return mixed
	 */
	public static function sanitize_field( array $field, $raw ) {
		$default = isset( $field['default'] ) ? $field['default'] : null;
		switch ( $field['type'] ) {
			case 'checkbox':
				return ! empty( $raw ) && '0' !== $raw;
			case 'number':
				if ( null === $raw || '' === $raw || ! is_numeric( $raw ) ) {
					return $default;
				}
				$value = (int) $raw;
				if ( isset( $field['min'] ) ) {
					$value = max( (int) $field['min'], $value );
				}
				if ( isset( $field['max'] ) ) {
					$value = min( (int) $field['max'], $value );
				}
				return $value;
			case 'select':
				$raw = is_scalar( $raw ) ? (string) $raw : '';
				return array_key_exists( $raw, $field['options'] ) ? $raw : $default;
			case 'checkboxes':
				$raw = is_array( $raw ) ? array_map( 'strval', $raw ) : array();
				return array_values( array_intersect( array_keys( $field['options'] ), $raw ) );
			case 'textarea':
				if ( is_array( $raw ) ) {
					$raw = implode( "\n", array_map( 'strval', $raw ) );
				}
				$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
				$lines = array_map( 'sanitize_text_field', $lines );
				return array_values( array_filter( $lines, 'strlen' ) );
			case 'text':
			default:
				return is_scalar( $raw ) ? sanitize_text_field( (string) $raw ) : $default;
		}
	}

	/**
	 * Render one field.
	 *
	 * @param array $args Field args.
	 * @return void
	 */
	public function render_field( $args ) {
		$key   = $args['key'];
		$field = $args['field'];
		$value = $this->get( $key );
		$name  = self::OPTION . '[' . $key . ']';
		$id    = 'sparrow_sd_' . $key;

		switch ( $field['type'] ) {
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( (bool) $value, true, false ),
					isset( $field['text'] ) ? esc_html( $field['text'] ) : ''
				);
				break;
			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" %4$s %5$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					isset( $field['min'] ) ? 'min="' . esc_attr( (string) $field['min'] ) . '"' : '',
					isset( $field['max'] ) ? 'max="' . esc_attr( (string) $field['max'] ) . '"' : ''
				);
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;
			case 'checkboxes':
				$value = is_array( $value ) ? $value : array();
				echo '<fieldset>';
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<label style="display:block;margin-bottom:4px"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s /> %4$s</label>',
						esc_attr( $name ),
						esc_attr( $option_value ),
						checked( in_array( (string) $option_value, $value, true ), true, false ),
						esc_html( $option_label )
					);
				}
				echo '</fieldset>';
				break;
			case 'textarea':
				printf(
					'<textarea class="large-text code" rows="%4$d" id="%1$s" name="%2$s">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( implode( "\n", is_array( $value ) ? $value : array() ) ),
					absint( max( 4, min( 14, ( is_array( $value ) ? count( $value ) : 0 ) + 1 ) ) )
				);
				break;
			case 'text':
			default:
				printf(
					'<input type="text" class="regular-text" id="%1$s" name="%2$s" value="%3$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value )
				);
		}

		if ( ! empty( $field['help'] ) ) {
			echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
		}
	}

	/**
	 * Render the page: optional tabs supplied by features, then the settings form.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = apply_filters( 'sparrow_sd_admin_tabs', array( 'settings' => __( 'Settings', 'sparrow-script-delay' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab switch.
		$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : (string) array_key_first( $tabs );
		if ( ! isset( $tabs[ $current ] ) ) {
			$current = (string) array_key_first( $tabs );
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html( $this->schema()['page']['title'] ) . '</h1>';

		if ( count( $tabs ) > 1 ) {
			echo '<nav class="nav-tab-wrapper">';
			foreach ( $tabs as $tab_id => $tab_label ) {
				printf(
					'<a href="%1$s" class="nav-tab %2$s">%3$s</a>',
					esc_url( $this->page_url( array( 'tab' => $tab_id ) ) ),
					$tab_id === $current ? 'nav-tab-active' : '',
					esc_html( $tab_label )
				);
			}
			echo '</nav>';
		}

		if ( 'settings' === $current ) {
			echo '<form method="post" action="options.php">';
			settings_fields( $this->page_slug() );
			do_settings_sections( $this->page_slug() );
			submit_button();
			echo '</form>';
		} else {
			do_action( 'sparrow_sd_render_tab_' . $current );
		}

		do_action( 'sparrow_sd_after_page', $current );
		echo '</div>';
	}
}
