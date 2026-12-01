<?php
/**
 * Module: unsecure API disabling (XML-RPC, anonymous REST API, user enumeration).
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Api.
 */
class WWB_Module_Api extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'api';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Unsecure API', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Close the doors used by most automated attacks: XML-RPC, the anonymous REST API and the user enumeration endpoints.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-lock';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'xmlrpc'     => array(
				'title' => __( 'XML-RPC', 'wp-website-basics' ),
			),
			'rest'       => array(
				'title' => __( 'REST API', 'wp-website-basics' ),
			),
			'discretion' => array(
				'title' => __( 'User enumeration and traces', 'wp-website-basics' ),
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
			'disable_xmlrpc'       => array(
				'section'     => 'xmlrpc',
				'label'       => __( 'Disable XML-RPC', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Disable xmlrpc.php, used by brute force and pingback amplification attacks.', 'wp-website-basics' ),
			),
			'restrict_rest'        => array(
				'section'     => 'rest',
				'label'       => __( 'Restrict the REST API to logged in users', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Anonymous requests receive a 401 error, except for the allowed namespaces below.', 'wp-website-basics' ),
			),
			'allowed_namespaces'   => array(
				'section'     => 'rest',
				'depends'     => 'restrict_rest',
				'label'       => __( 'Always allowed namespaces', 'wp-website-basics' ),
				'type'        => 'textarea',
				'default'     => 'contact-form-7/v1, oembed/1.0',
				'description' => __( 'Comma separated list of REST namespaces that stay public (for example: contact-form-7/v1, oembed/1.0, wc/store).', 'wp-website-basics' ),
			),
			'block_users_route'    => array(
				'section' => 'rest',
				'label'   => __( 'Block the users REST route', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'disable_app_password' => array(
				'section' => 'rest',
				'label'   => __( 'Disable application passwords', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'block_author_scan'    => array(
				'section'     => 'discretion',
				'label'       => __( 'Block author URL scanning', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Requests such as /?author=1 no longer reveal user login names.', 'wp-website-basics' ),
			),
			'remove_head_traces'   => array(
				'section'     => 'discretion',
				'label'       => __( 'Remove API traces from the head', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Removes the REST, RSD, WLW manifest and oEmbed discovery links.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->get_setting( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
			add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
		}

		if ( $this->get_setting( 'restrict_rest' ) ) {
			add_filter( 'rest_authentication_errors', array( $this, 'restrict_rest_api' ), 99 );
		}

		if ( $this->get_setting( 'block_users_route' ) ) {
			add_filter( 'rest_endpoints', array( $this, 'remove_users_endpoints' ) );
		}

		if ( $this->get_setting( 'block_author_scan' ) ) {
			add_action( 'template_redirect', array( $this, 'block_author_scan' ) );
			add_filter( 'rest_prepare_user', array( $this, 'hide_user_slug' ) );
		}

		if ( $this->get_setting( 'remove_head_traces' ) ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}

		if ( $this->get_setting( 'disable_app_password' ) ) {
			add_filter( 'wp_is_application_passwords_available', '__return_false' );
		}
	}

	/**
	 * Namespaces that stay public.
	 *
	 * @return string[]
	 */
	protected function get_allowed_namespaces() {
		$raw   = (string) $this->get_setting( 'allowed_namespaces' );
		$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );

		/**
		 * Filters the REST namespaces that remain publicly readable.
		 *
		 * @param string[] $parts Allowed namespaces.
		 */
		return apply_filters( 'wwb_rest_allowed_namespaces', $parts );
	}

	/**
	 * Deny anonymous REST requests.
	 *
	 * @param WP_Error|null|true $result Current authentication result.
	 * @return WP_Error|null|true
	 */
	public function restrict_rest_api( $result ) {
		if ( ! empty( $result ) || is_user_logged_in() ) {
			return $result;
		}

		$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
		$route = ltrim( $route, '/' );

		foreach ( $this->get_allowed_namespaces() as $namespace ) {
			$namespace = trim( $namespace, '/' );

			if ( '' === $namespace ) {
				continue;
			}

			if ( $route === $namespace || 0 === strpos( $route, $namespace . '/' ) ) {
				return $result;
			}
		}

		return new WP_Error(
			'wwb_rest_forbidden',
			__( 'The REST API is restricted to authenticated users on this website.', 'wp-website-basics' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Remove the users REST routes.
	 *
	 * @param array $endpoints REST endpoints.
	 * @return array
	 */
	public function remove_users_endpoints( $endpoints ) {
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}

	/**
	 * Turn author archive scans into a 404.
	 *
	 * @return void
	 */
	public function block_author_scan() {
		if ( is_user_logged_in() ) {
			return;
		}

		$is_author_query = isset( $_GET['author'] ) && is_numeric( wp_unslash( $_GET['author'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $is_author_query || is_author() ) {
			global $wp_query;

			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();

			$template = get_query_template( '404' );

			if ( $template && file_exists( $template ) ) {
				include $template;
			} else {
				wp_die( esc_html__( 'Not found.', 'wp-website-basics' ), '', array( 'response' => 404 ) );
			}

			exit;
		}
	}

	/**
	 * Remove the user slug from REST responses.
	 *
	 * @param WP_REST_Response $response REST response.
	 * @return WP_REST_Response
	 */
	public function hide_user_slug( $response ) {
		if ( ! is_user_logged_in() && isset( $response->data['slug'] ) ) {
			unset( $response->data['slug'] );
		}

		return $response;
	}
}
