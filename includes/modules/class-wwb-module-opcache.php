<?php
/**
 * Module: "Clear OPcache" button in the admin toolbar.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Opcache.
 */
class WWB_Module_Opcache extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'opcache';

	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'wwb_clear_opcache';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'OPcache', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Adds a "Clear OPcache" button in the admin toolbar, running opcache_reset() so that your last PHP changes are taken into account immediately.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-performance';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'options' => array(
				'title' => __( 'Options', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public function get_fields() {
		return array(
			'allow_editors'      => array(
				'section'     => 'options',
				'label'       => __( 'Allow editors', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Administrators always see the button. Uncheck to hide it from editors.', 'wp-website-basics' ),
			),
			'flush_object_cache' => array(
				'section'     => 'options',
				'label'       => __( 'Also flush the WordPress object cache', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'Only administrators flush the object cache, editors always stay limited to the OPcache.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_button' ), 100 );
		add_action( 'admin_post_' . self::NONCE_ACTION, array( $this, 'handle_request' ) );
		add_action( 'admin_notices', array( $this, 'admin_notice' ) );
	}

	/**
	 * Whether the current user may clear the cache.
	 *
	 * @return bool
	 */
	public function user_can_clear() {
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		return (bool) $this->get_setting( 'allow_editors' ) && current_user_can( 'edit_pages' ) && current_user_can( 'edit_others_posts' );
	}

	/**
	 * Add the toolbar button.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar instance.
	 * @return void
	 */
	public function add_admin_bar_button( $admin_bar ) {
		if ( ! $this->user_can_clear() ) {
			return;
		}

		$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::NONCE_ACTION ), self::NONCE_ACTION );

		$admin_bar->add_node(
			array(
				'id'    => 'wwb-clear-opcache',
				'title' => '<span class="ab-icon dashicons dashicons-performance" aria-hidden="true"></span>' . esc_html__( 'Clear OPcache', 'wp-website-basics' ),
				'href'  => $url,
				'meta'  => array( 'title' => __( 'Reset the PHP OPcache of this website', 'wp-website-basics' ) ),
			)
		);
	}

	/**
	 * Handle the reset request.
	 *
	 * @return void
	 */
	public function handle_request() {
		if ( ! $this->user_can_clear() ) {
			wp_die( esc_html__( 'You are not allowed to clear the OPcache.', 'wp-website-basics' ), 403 );
		}

		check_admin_referer( self::NONCE_ACTION );

		$status = 'unavailable';

		if ( function_exists( 'opcache_reset' ) ) {
			$status = opcache_reset() ? 'success' : 'failed';
		}

		if ( $this->get_setting( 'flush_object_cache' ) && current_user_can( 'manage_options' ) ) {
			wp_cache_flush();
		}

		$referer = wp_get_referer();
		$referer = $referer ? $referer : admin_url();

		wp_safe_redirect( add_query_arg( 'wwb_opcache', $status, $referer ) );
		exit;
	}

	/**
	 * Display the result notice.
	 *
	 * @return void
	 */
	public function admin_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['wwb_opcache'] ) ? sanitize_key( wp_unslash( $_GET['wwb_opcache'] ) ) : '';

		if ( '' === $status || ! $this->user_can_clear() ) {
			return;
		}

		$messages = array(
			'success'     => array( 'success', __( 'OPcache cleared.', 'wp-website-basics' ) ),
			'failed'      => array( 'error', __( 'OPcache could not be cleared.', 'wp-website-basics' ) ),
			'unavailable' => array( 'warning', __( 'OPcache is not enabled on this server.', 'wp-website-basics' ) ),
		);

		if ( ! isset( $messages[ $status ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $status ][0] ),
			esc_html( $messages[ $status ][1] )
		);
	}
}
