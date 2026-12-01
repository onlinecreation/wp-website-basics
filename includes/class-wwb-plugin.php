<?php
/**
 * Plugin bootstrap: loads modules and the settings screen.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Plugin.
 */
class WWB_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var WWB_Plugin|null
	 */
	protected static $instance = null;

	/**
	 * Loaded modules, keyed by module id.
	 *
	 * @var WWB_Module[]
	 */
	protected $modules = array();

	/**
	 * Retrieve the singleton instance.
	 *
	 * @return WWB_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	protected function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'plugins_loaded', array( $this, 'load_modules' ) );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-website-basics', false, dirname( plugin_basename( WWB_FILE ) ) . '/languages' );
	}

	/**
	 * Instantiate and boot every module.
	 *
	 * @return void
	 */
	public function load_modules() {
		$classes = array(
			'WWB_Module_Comments',
			'WWB_Module_Api',
			'WWB_Module_Email_Encryption',
			'WWB_Module_Logo_Showcase',
			'WWB_Module_Bot_Filter',
			'WWB_Module_Opcache',
			'WWB_Module_Smtp',
			'WWB_Module_Media',
			'WWB_Module_Updates',
		);

		/**
		 * Filters the list of module classes handled by the plugin.
		 *
		 * @param string[] $classes Module class names.
		 */
		$classes = apply_filters( 'wwb_module_classes', $classes );

		foreach ( $classes as $class ) {
			if ( ! class_exists( $class ) ) {
				continue;
			}

			$module                            = new $class();
			$this->modules[ $module->get_id() ] = $module;

			$module->always_boot();

			if ( $module->is_enabled() ) {
				$module->boot();
			}
		}

		if ( is_admin() ) {
			new WWB_Settings( $this->modules );
		}
	}

	/**
	 * Retrieve a loaded module.
	 *
	 * @param string $id Module id.
	 * @return WWB_Module|null
	 */
	public function get_module( $id ) {
		return isset( $this->modules[ $id ] ) ? $this->modules[ $id ] : null;
	}

	/**
	 * All loaded modules.
	 *
	 * @return WWB_Module[]
	 */
	public function get_modules() {
		return $this->modules;
	}

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function activate() {
		flush_rewrite_rules();
	}

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'wwb_cleanup_email_archive' );
		wp_clear_scheduled_hook( 'wwb_bot_filter_purge' );
		flush_rewrite_rules();
	}
}
