<?php
/**
 * Module: media separation, every user only sees the media he uploaded.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Media.
 */
class WWB_Module_Media extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'media';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Media separation', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Give every user a private media library: authors only browse, edit and delete the files they uploaded themselves. Useful on multi author websites where the shared media library quickly becomes unusable.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-admin-media';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'who'  => array(
				'title' => __( 'Who keeps the full library', 'wp-website-basics' ),
			),
			'what' => array(
				'title' => __( 'What is restricted', 'wp-website-basics' ),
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
			'exempt_capability' => array(
				'section'     => 'who',
				'label'       => __( 'Users who keep the full library', 'wp-website-basics' ),
				'type'        => 'select',
				'default'     => 'manage_options',
				'options'     => array(
					'manage_options'      => __( 'Administrators only', 'wp-website-basics' ),
					'edit_others_posts'   => __( 'Editors and administrators', 'wp-website-basics' ),
					'delete_others_posts' => __( 'Users able to delete other users posts', 'wp-website-basics' ),
				),
				'description' => __( 'Administrators are always exempt so that you never lock yourself out of the media library.', 'wp-website-basics' ),
			),
			'exempt_roles'      => array(
				'section'     => 'who',
				'label'       => __( 'Additional exempt roles', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Comma separated list of role slugs that also keep access to every media (for example: shop_manager, seo_manager).', 'wp-website-basics' ),
			),
			'restrict_library'  => array(
				'section'     => 'what',
				'label'       => __( 'Restrict the media library', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Filters the list mode, the grid mode and the media modal used by the editor.', 'wp-website-basics' ),
			),
			'restrict_rest'     => array(
				'section'     => 'what',
				'label'       => __( 'Restrict the media REST route', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Applies the same rule to /wp-json/wp/v2/media, used by the block editor and headless front-ends.', 'wp-website-basics' ),
			),
			'restrict_caps'     => array(
				'section'     => 'what',
				'label'       => __( 'Protect other users media', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Editing or deleting a media owned by somebody else is denied, even when its identifier is guessed. Keep this enabled: hiding media from a list is not a security measure on its own.', 'wp-website-basics' ),
			),
			'fix_counts'        => array(
				'section'     => 'what',
				'label'       => __( 'Fix the media counters', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Recalculates the "All / Images / Audio…" counters of the media screen so that they match what the user really sees.', 'wp-website-basics' ),
			),
			'include_attached'  => array(
				'section'     => 'what',
				'label'       => __( 'Include media attached to my content', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'A media uploaded by somebody else but attached to one of the user own posts stays visible, so that existing content keeps working.', 'wp-website-basics' ),
			),
			'protect_pages'     => array(
				'section'     => 'what',
				'label'       => __( 'Protect attachment pages', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'Attachment pages (/?attachment_id=123) return a 404 for everybody but the owner and the exempt users. Visitors who are not logged in never see them.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Hooks registered when the module is enabled.
	 *
	 * @return void
	 */
	public function boot() {
		if ( $this->get_setting( 'restrict_library', 1 ) ) {
			add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
			add_filter( 'ajax_query_attachments_args', array( $this, 'filter_attachments_args' ) );
		}

		if ( $this->get_setting( 'restrict_rest', 1 ) ) {
			add_filter( 'rest_attachment_query', array( $this, 'filter_rest_query' ), 10, 2 );
		}

		if ( $this->get_setting( 'fix_counts', 1 ) ) {
			add_filter( 'wp_count_attachments', array( $this, 'filter_counts' ) );
		}

		if ( $this->get_setting( 'restrict_caps', 1 ) ) {
			add_filter( 'map_meta_cap', array( $this, 'filter_meta_caps' ), 10, 4 );
		}

		if ( $this->get_setting( 'protect_pages', 0 ) ) {
			add_action( 'template_redirect', array( $this, 'protect_attachment_page' ) );
		}

		add_filter( 'posts_where', array( $this, 'widen_where' ), 10, 2 );
	}

	/**
	 * Whether a user keeps access to the whole media library.
	 *
	 * @param WP_User|null $user User to test, current user when null.
	 * @return bool
	 */
	protected function is_exempt( $user = null ) {
		if ( null === $user ) {
			$user = wp_get_current_user();
		}

		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return false;
		}

		$exempt = false;

		if ( user_can( $user, 'manage_options' ) ) {
			$exempt = true;
		}

		if ( ! $exempt ) {
			$capability = (string) $this->get_setting( 'exempt_capability', 'manage_options' );

			if ( '' !== $capability && user_can( $user, $capability ) ) {
				$exempt = true;
			}
		}

		if ( ! $exempt ) {
			$roles = array_intersect( $this->get_exempt_roles(), (array) $user->roles );

			if ( ! empty( $roles ) ) {
				$exempt = true;
			}
		}

		/**
		 * Filters whether a user escapes the media separation.
		 *
		 * @param bool    $exempt Exempt state.
		 * @param WP_User $user   Tested user.
		 */
		return (bool) apply_filters( 'wwb_media_user_is_exempt', $exempt, $user );
	}

	/**
	 * Whether the media of a user must be separated from the others.
	 *
	 * @param WP_User|null $user User to test, current user when null.
	 * @return bool
	 */
	protected function is_restricted( $user = null ) {
		if ( null === $user ) {
			$user = wp_get_current_user();
		}

		if ( ! $user instanceof WP_User || ! $user->exists() ) {
			return false;
		}

		return ! $this->is_exempt( $user );
	}

	/**
	 * Role slugs listed in the settings as additional exempt roles.
	 *
	 * @return string[]
	 */
	protected function get_exempt_roles() {
		$roles = array();

		foreach ( explode( ',', (string) $this->get_setting( 'exempt_roles', '' ) ) as $role ) {
			$role = sanitize_key( trim( $role ) );

			if ( '' !== $role ) {
				$roles[] = $role;
			}
		}

		return $roles;
	}

	/**
	 * Whether a post type list contains attachments.
	 *
	 * @param string|array $post_type Post type query value.
	 * @return bool
	 */
	protected function is_attachment_type( $post_type ) {
		if ( is_array( $post_type ) ) {
			return in_array( 'attachment', $post_type, true );
		}

		return 'attachment' === $post_type;
	}

	/**
	 * Restrict an attachment query to the media of the current user.
	 *
	 * @param WP_Query $query Query instance.
	 * @return void
	 */
	public function filter_query( $query ) {
		if ( ! is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		if ( ! $this->is_attachment_type( $query->get( 'post_type' ) ) ) {
			return;
		}

		if ( ! $this->is_restricted() ) {
			return;
		}

		if ( $this->get_setting( 'include_attached', 1 ) ) {
			$query->set( 'wwb_media_owner', 1 );
		} else {
			$query->set( 'author', get_current_user_id() );
		}
	}

	/**
	 * Restrict the arguments of the media modal query.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	public function filter_attachments_args( $args ) {
		if ( ! $this->is_restricted() ) {
			return $args;
		}

		return $this->restrict_args( $args );
	}

	/**
	 * Restrict the arguments of the media REST route.
	 *
	 * @param array           $args    Query arguments.
	 * @param WP_REST_Request $request Incoming request.
	 * @return array
	 */
	public function filter_rest_query( $args, $request ) {
		unset( $request );

		if ( ! $this->is_restricted() ) {
			return $args;
		}

		return $this->restrict_args( $args );
	}

	/**
	 * Add the ownership restriction to a set of query arguments.
	 *
	 * @param array $args Query arguments.
	 * @return array
	 */
	protected function restrict_args( $args ) {
		$args = is_array( $args ) ? $args : array();

		if ( $this->get_setting( 'include_attached', 1 ) ) {
			$args['wwb_media_owner'] = 1;
		} else {
			$args['author'] = get_current_user_id();
		}

		return $args;
	}

	/**
	 * Restrict a flagged query to the media owned by, or attached to the content of, the current user.
	 *
	 * @param string   $where WHERE clause.
	 * @param WP_Query $query Query instance.
	 * @return string
	 */
	public function widen_where( $where, $query ) {
		if ( ! $query instanceof WP_Query || ! $query->get( 'wwb_media_owner' ) ) {
			return $where;
		}

		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return $where;
		}

		global $wpdb;

		$where .= $wpdb->prepare(
			" AND ( {$wpdb->posts}.post_author = %d OR {$wpdb->posts}.post_parent IN ( SELECT wwb_parent.ID FROM {$wpdb->posts} AS wwb_parent WHERE wwb_parent.post_author = %d ) )",
			$user_id,
			$user_id
		);

		return $where;
	}

	/**
	 * Recalculate the media screen counters for a restricted user.
	 *
	 * @param object $counts Attachment counts per mime type.
	 * @return object
	 */
	public function filter_counts( $counts ) {
		if ( ! $this->is_restricted() ) {
			return $counts;
		}

		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return $counts;
		}

		global $wpdb;

		$cache_key = 'wwb_media_counts_' . $user_id . '_' . (int) $this->get_setting( 'include_attached', 1 ) . '_' . wp_cache_get_last_changed( 'posts' );
		$cached    = wp_cache_get( $cache_key, 'counts' );

		if ( is_array( $cached ) && isset( $cached['rows'], $cached['trash'] ) ) {
			$rows  = $cached['rows'];
			$trash = (int) $cached['trash'];
		} else {
			if ( $this->get_setting( 'include_attached', 1 ) ) {
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached right below, no core API can count attachments per user.
					$wpdb->prepare(
						"SELECT post_mime_type, COUNT( * ) AS num_posts FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status != 'trash' AND ( post_author = %d OR post_parent IN ( SELECT wwb_parent.ID FROM {$wpdb->posts} AS wwb_parent WHERE wwb_parent.post_author = %d ) ) GROUP BY post_mime_type",
						$user_id,
						$user_id
					)
				);
				$trash = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached right below, no core API can count attachments per user.
					$wpdb->prepare(
						"SELECT COUNT( * ) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'trash' AND ( post_author = %d OR post_parent IN ( SELECT wwb_parent.ID FROM {$wpdb->posts} AS wwb_parent WHERE wwb_parent.post_author = %d ) )",
						$user_id,
						$user_id
					)
				);
			} else {
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached right below, no core API can count attachments per user.
					$wpdb->prepare(
						"SELECT post_mime_type, COUNT( * ) AS num_posts FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status != 'trash' AND post_author = %d GROUP BY post_mime_type",
						$user_id
					)
				);
				$trash = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cached right below, no core API can count attachments per user.
					$wpdb->prepare(
						"SELECT COUNT( * ) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'trash' AND post_author = %d",
						$user_id
					)
				);
			}

			$rows = is_array( $rows ) ? $rows : array();

			wp_cache_set(
				$cache_key,
				array(
					'rows'  => $rows,
					'trash' => $trash,
				),
				'counts'
			);
		}

		$totals = array();

		foreach ( $rows as $row ) {
			$totals[ (string) $row->post_mime_type ] = (int) $row->num_posts;
		}

		$output = new stdClass();

		foreach ( (array) $counts as $mime_type => $count ) {
			$output->$mime_type = isset( $totals[ $mime_type ] ) ? $totals[ $mime_type ] : 0;
		}

		foreach ( $totals as $mime_type => $count ) {
			$output->$mime_type = $count;
		}

		$output->trash = $trash;

		return $output;
	}

	/**
	 * Deny editing or deleting a media owned by somebody else.
	 *
	 * @param array  $caps    Primitive capabilities required.
	 * @param string $cap     Requested capability.
	 * @param int    $user_id User identifier.
	 * @param array  $args    Additional arguments, the post id first.
	 * @return array
	 */
	public function filter_meta_caps( $caps, $cap, $user_id, $args ) {
		$watched = array( 'edit_post', 'delete_post', 'edit_post_meta', 'delete_post_meta', 'add_post_meta' );

		if ( ! in_array( $cap, $watched, true ) || empty( $args[0] ) ) {
			return $caps;
		}

		$post = get_post( $args[0] );

		if ( ! $post || 'attachment' !== $post->post_type ) {
			return $caps;
		}

		if ( (int) $post->post_author === (int) $user_id ) {
			return $caps;
		}

		$user = get_userdata( $user_id );

		if ( ! $user || ! $this->is_restricted( $user ) ) {
			return $caps;
		}

		return array( 'do_not_allow' );
	}

	/**
	 * Whether a user owns an attachment, directly or through its parent post.
	 *
	 * @param WP_Post $attachment Attachment.
	 * @param int     $user_id    User identifier.
	 * @return bool
	 */
	protected function owns_attachment( $attachment, $user_id ) {
		if ( ! $user_id ) {
			return false;
		}

		if ( (int) $attachment->post_author === (int) $user_id ) {
			return true;
		}

		if ( $this->get_setting( 'include_attached', 1 ) && $attachment->post_parent ) {
			$parent = get_post( $attachment->post_parent );

			if ( $parent && (int) $parent->post_author === (int) $user_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Turn the attachment pages of other users into a 404.
	 *
	 * @return void
	 */
	public function protect_attachment_page() {
		if ( ! is_attachment() ) {
			return;
		}

		$user = wp_get_current_user();

		if ( $this->is_exempt( $user ) ) {
			return;
		}

		$attachment = get_queried_object();

		if ( $attachment instanceof WP_Post && $this->owns_attachment( $attachment, (int) $user->ID ) ) {
			return;
		}

		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();

		$template = get_query_template( '404' );

		if ( $template ) {
			include $template;
		}

		exit;
	}
}
