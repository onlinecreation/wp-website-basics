<?php
/**
 * Module: one-click comments disabling.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Comments.
 */
class WWB_Module_Comments extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'comments';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'No comments', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'One click and nobody will be able to comment anything: comments and pingbacks are closed everywhere, existing discussions are hidden and the comment screens are removed from the admin.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-admin-comments';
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
			'hide_existing'  => array(
				'section'     => 'options',
				'label'       => __( 'Hide existing comments', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Comments already published are not displayed on the front end anymore.', 'wp-website-basics' ),
			),
			'clean_admin'    => array(
				'section'     => 'options',
				'label'       => __( 'Clean the administration', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Remove the comments menu, the dashboard widget and the admin bar bubble.', 'wp-website-basics' ),
			),
			'disable_pings'  => array(
				'section' => 'options',
				'label'   => __( 'Disable pingbacks and trackbacks', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'close_rest_api' => array(
				'section'     => 'options',
				'label'       => __( 'Close the comments REST endpoints', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Removes /wp-json/wp/v2/comments from the available routes.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_filter( 'comments_open', '__return_false', 100 );
		add_filter( 'comments_array', array( $this, 'filter_comments_array' ), 100 );
		add_action( 'init', array( $this, 'remove_post_type_support' ), 100 );
		add_filter( 'comments_rewrite_rules', '__return_empty_array' );
		add_filter( 'feed_links_show_comments_feed', '__return_false' );

		if ( $this->get_setting( 'disable_pings' ) ) {
			add_filter( 'pings_open', '__return_false', 100 );
			add_filter( 'xmlrpc_methods', array( $this, 'remove_pingback_methods' ) );
			add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $this->get_setting( 'close_rest_api' ) ) {
			add_filter( 'rest_endpoints', array( $this, 'remove_comment_endpoints' ) );
		}

		if ( $this->get_setting( 'clean_admin' ) ) {
			add_action( 'admin_menu', array( $this, 'remove_admin_menu' ) );
			add_action( 'admin_init', array( $this, 'redirect_admin_screens' ) );
			add_action( 'wp_dashboard_setup', array( $this, 'remove_dashboard_widget' ) );
			add_action( 'admin_bar_menu', array( $this, 'remove_admin_bar_node' ), 999 );
		}
	}

	/**
	 * Remove comments support from every post type.
	 *
	 * @return void
	 */
	public function remove_post_type_support() {
		foreach ( get_post_types() as $post_type ) {
			if ( post_type_supports( $post_type, 'comments' ) ) {
				remove_post_type_support( $post_type, 'comments' );
				remove_post_type_support( $post_type, 'trackbacks' );
			}
		}
	}

	/**
	 * Hide existing comments.
	 *
	 * @param array $comments Comments list.
	 * @return array
	 */
	public function filter_comments_array( $comments ) {
		return $this->get_setting( 'hide_existing' ) ? array() : $comments;
	}

	/**
	 * Remove the pingback XML-RPC methods.
	 *
	 * @param array $methods XML-RPC methods.
	 * @return array
	 */
	public function remove_pingback_methods( $methods ) {
		unset( $methods['pingback.ping'], $methods['pingback.extensions.getPingbacks'] );

		return $methods;
	}

	/**
	 * Remove the comments REST routes.
	 *
	 * @param array $endpoints REST endpoints.
	 * @return array
	 */
	public function remove_comment_endpoints( $endpoints ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/comments' ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}

	/**
	 * Remove the comments admin menu.
	 *
	 * @return void
	 */
	public function remove_admin_menu() {
		remove_menu_page( 'edit-comments.php' );
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	/**
	 * Redirect the comments admin screens.
	 *
	 * @return void
	 */
	public function redirect_admin_screens() {
		global $pagenow;

		if ( in_array( $pagenow, array( 'edit-comments.php', 'options-discussion.php' ), true ) ) {
			wp_safe_redirect( admin_url() );
			exit;
		}
	}

	/**
	 * Remove the dashboard activity widget comments.
	 *
	 * @return void
	 */
	public function remove_dashboard_widget() {
		remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
	}

	/**
	 * Remove the admin bar comments bubble.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar instance.
	 * @return void
	 */
	public function remove_admin_bar_node( $admin_bar ) {
		$admin_bar->remove_node( 'comments' );
	}
}
