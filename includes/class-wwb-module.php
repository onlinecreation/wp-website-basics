<?php
/**
 * Base class shared by every plugin module.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module.
 */
abstract class WWB_Module {

	/**
	 * Module identifier, also used as the settings tab slug.
	 *
	 * @var string
	 */
	protected $id = '';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	protected $settings = null;

	/**
	 * Module identifier.
	 *
	 * @return string
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Human readable module name.
	 *
	 * @return string
	 */
	abstract public function get_title();

	/**
	 * Short module description displayed on top of its settings tab.
	 *
	 * @return string
	 */
	public function get_description() {
		return '';
	}

	/**
	 * Dashicons class displayed next to the module in the settings navigation.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-admin-generic';
	}

	/**
	 * Settings sections, each one displayed as a separate card.
	 *
	 * Keyed by section id, each section is an array with a `title` and an
	 * optional `description`. Fields join a section with their `section` key.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array();
	}

	/**
	 * Notices displayed on top of the settings tab.
	 *
	 * @return array[] Arrays with a `type` (info, success, warning, error) and a `message` (HTML allowed).
	 */
	public function get_notices() {
		return array();
	}

	/**
	 * Settings fields definition.
	 *
	 * Each field is an array with at least a `label` and a `type` key. Supported
	 * types: checkbox, text, email, password, number, textarea, select.
	 *
	 * Optional keys: `default`, `description`, `section` (see get_sections()),
	 * `depends` (key of a checkbox field: the field is only shown when it is
	 * checked), `unit` (number fields), `min`, `max`, `step`, `options` (select),
	 * `placeholder`.
	 *
	 * @return array
	 */
	public function get_fields() {
		return array();
	}

	/**
	 * Name of the option holding this module settings.
	 *
	 * @return string
	 */
	public function get_option_name() {
		return 'wwb_' . $this->id;
	}

	/**
	 * Default settings, built from the fields definition.
	 *
	 * @return array
	 */
	public function get_defaults() {
		$defaults = array( 'enabled' => 0 );

		foreach ( $this->get_fields() as $key => $field ) {
			$defaults[ $key ] = isset( $field['default'] ) ? $field['default'] : '';
		}

		return $defaults;
	}

	/**
	 * All module settings, merged with the defaults.
	 *
	 * @return array
	 */
	public function get_settings() {
		if ( null === $this->settings ) {
			$stored         = get_option( $this->get_option_name(), array() );
			$stored         = is_array( $stored ) ? $stored : array();
			$this->settings = array_merge( $this->get_defaults(), $stored );
		}

		return $this->settings;
	}

	/**
	 * Read a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public function get_setting( $key, $default = null ) {
		$settings = $this->get_settings();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $default;
	}

	/**
	 * Whether the module is enabled. Every module is disabled by default.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		/**
		 * Filters the enabled state of a module.
		 *
		 * @param bool       $enabled Enabled state.
		 * @param WWB_Module $module  Module instance.
		 */
		return (bool) apply_filters( 'wwb_module_enabled', ! empty( $this->get_setting( 'enabled' ) ), $this );
	}

	/**
	 * Sanitize the submitted settings.
	 *
	 * @param array $input Raw values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$output = array( 'enabled' => empty( $input['enabled'] ) ? 0 : 1 );

		foreach ( $this->get_fields() as $key => $field ) {
			$type    = isset( $field['type'] ) ? $field['type'] : 'text';
			$value   = isset( $input[ $key ] ) ? $input[ $key ] : null;
			$fallback = isset( $field['default'] ) ? $field['default'] : '';

			switch ( $type ) {
				case 'checkbox':
					$output[ $key ] = empty( $value ) ? 0 : 1;
					break;

				case 'number':
					$number = null === $value || '' === $value ? (int) $fallback : (int) $value;

					if ( isset( $field['min'] ) ) {
						$number = max( (int) $field['min'], $number );
					}

					if ( isset( $field['max'] ) ) {
						$number = min( (int) $field['max'], $number );
					}

					$output[ $key ] = $number;
					break;

				case 'select':
					$choices        = isset( $field['options'] ) ? array_keys( $field['options'] ) : array();
					$output[ $key ] = in_array( $value, $choices, true ) ? $value : $fallback;
					break;

				case 'multiselect':
					$output[ $key ] = array_values(
						array_filter( array_keys( $field['options'] ), static function ( $choice ) use ( $value ) {
							return in_array( $choice, (array) $value, true );
						} )
					);
					break;

				case 'textarea':
					$output[ $key ] = sanitize_textarea_field( (string) $value );
					break;

				case 'password':
					$value = (string) $value;

					if ( '' === $value ) {
						// An empty field keeps the currently stored secret.
						$current        = $this->get_settings();
						$output[ $key ] = isset( $current[ $key ] ) ? $current[ $key ] : '';
					} else {
						$output[ $key ] = WWB_Crypto::encrypt( $value );
					}
					break;

				case 'email':
					$output[ $key ] = sanitize_email( (string) $value );
					break;

				default:
					$output[ $key ] = sanitize_text_field( (string) $value );
					break;
			}
		}

		return $output;
	}

	/**
	 * Remove the X-Pingback header advertising the XML-RPC endpoint.
	 *
	 * @param array $headers HTTP headers.
	 * @return array
	 */
	public function remove_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );

		return $headers;
	}

	/**
	 * Hooks registered on every request when the module is enabled.
	 *
	 * @return void
	 */
	abstract public function boot();

	/**
	 * Hooks registered on every request, even when the module is disabled.
	 *
	 * Useful to keep post types registered so existing content stays reachable.
	 *
	 * @return void
	 */
	public function always_boot() {}
}
