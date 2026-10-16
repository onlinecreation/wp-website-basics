<?php
/**
 * Module: logo showcase (Logos post type + [logoshowcase] shortcode).
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Logo_Showcase.
 */
class WWB_Module_Logo_Showcase extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'logo_showcase';

	/**
	 * Post type name.
	 *
	 * @var string
	 */
	const POST_TYPE = 'wwb_logo';

	/**
	 * Taxonomy name.
	 *
	 * @var string
	 */
	const TAXONOMY = 'wwb_logo_group';

	/**
	 * Link meta key.
	 *
	 * @var string
	 */
	const META_URL = '_wwb_logo_url';

	/**
	 * Option flagging that logos have already been created.
	 *
	 * @var string
	 */
	const USED_OPTION = 'wwb_logo_showcase_used';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Logo showcase', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return sprintf(
			/* translators: %s: shortcode example. */
			__( 'Adds a "Logos" post type (title, image, link, order and a "Group" taxonomy) and the %s shortcode, displayed with a Swiper slider loaded only on the pages that need it. Every setting below is the default value of the shortcode and can be overridden attribute by attribute.', 'wp-website-basics' ),
			'<code>[logoshowcase group="partners" dots="true" arrows="false"]</code>'
		);
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-images-alt2';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'slider'  => array(
				'title' => __( 'Slider', 'wp-website-basics' ),
			),
			'logos'   => array(
				'title' => __( 'Logos', 'wp-website-basics' ),
			),
			'library' => array(
				'title' => __( 'Swiper library', 'wp-website-basics' ),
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
			'slides_column'     => array(
				'section'     => 'slider',
				'label'       => __( 'Logos per view', 'wp-website-basics' ),
				'type'        => 'number',
				'default'     => 5,
				'min'         => 1,
				'max'         => 20,
				'description' => __( 'Number of logos displayed on desktop. Smaller screens automatically show fewer logos.', 'wp-website-basics' ),
			),
			'arrows'            => array(
				'section' => 'slider',
				'label'   => __( 'Arrows', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'dots'              => array(
				'section' => 'slider',
				'label'   => __( 'Dots', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'autoplay'          => array(
				'section' => 'slider',
				'label'   => __( 'Autoplay', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'autoplay_interval' => array(
				'section' => 'slider',
				'depends' => 'autoplay',
				'label'   => __( 'Autoplay interval (ms)', 'wp-website-basics' ),
				'type'    => 'number',
				'default' => 3000,
				'min'     => 200,
				'max'     => 60000,
			),
			'center_mode'       => array(
				'section' => 'slider',
				'label'   => __( 'Center mode', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'image_size'        => array(
				'section'     => 'logos',
				'label'       => __( 'Image size', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => 'medium',
				'description' => __( 'Any registered WordPress image size: thumbnail, medium, large, full…', 'wp-website-basics' ),
			),
			'max_height'        => array(
				'section' => 'logos',
				'label'   => __( 'Maximum logo height (px)', 'wp-website-basics' ),
				'type'    => 'number',
				'default' => 80,
				'min'     => 10,
				'max'     => 2000,
			),
			'hide_border'       => array(
				'section'     => 'logos',
				'label'       => __( 'Hide the border', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'When unchecked, a border is displayed around each logo.', 'wp-website-basics' ),
			),
			'link_target'       => array(
				'section' => 'logos',
				'label'   => __( 'Link target', 'wp-website-basics' ),
				'type'    => 'select',
				'default' => '_self',
				'options' => array(
					'_self'  => '_self',
					'_blank' => '_blank',
				),
			),
			'swiper_js_url'     => array(
				'section'     => 'library',
				'label'       => __( 'Swiper script URL', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
				'description' => __( 'Swiper is only loaded on the pages containing the shortcode.', 'wp-website-basics' ),
			),
			'swiper_css_url'    => array(
				'section' => 'library',
				'label'   => __( 'Swiper stylesheet URL', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_shortcode( 'logoshowcase', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Keep the Logos post type available even when the module is disabled, so
	 * that the already published logos stay reachable in the administration.
	 *
	 * @return void
	 */
	public function always_boot() {
		// The post type stays registered once logos exist, so that disabling the
		// module never makes the existing content unreachable.
		if ( ! $this->is_enabled() && ! get_option( self::USED_OPTION ) ) {
			return;
		}

		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
	}

	/**
	 * Register the Logos post type and its Group taxonomy.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Logos', 'wp-website-basics' ),
					'singular_name'      => __( 'Logo', 'wp-website-basics' ),
					'add_new_item'       => __( 'Add a logo', 'wp-website-basics' ),
					'edit_item'          => __( 'Edit logo', 'wp-website-basics' ),
					'new_item'           => __( 'New logo', 'wp-website-basics' ),
					'search_items'       => __( 'Search logos', 'wp-website-basics' ),
					'not_found'          => __( 'No logo found', 'wp-website-basics' ),
					'not_found_in_trash' => __( 'No logo found in the bin', 'wp-website-basics' ),
					'menu_name'          => __( 'Logos', 'wp-website-basics' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => true,
				'menu_icon'    => 'dashicons-images-alt2',
				'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
				'has_archive'  => false,
				'rewrite'      => false,
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Groups', 'wp-website-basics' ),
					'singular_name' => __( 'Group', 'wp-website-basics' ),
					'add_new_item'  => __( 'Add a group', 'wp-website-basics' ),
					'menu_name'     => __( 'Groups', 'wp-website-basics' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			self::META_URL,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * Register the logo link meta box.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		add_meta_box(
			'wwb-logo-url',
			__( 'Logo link', 'wp-website-basics' ),
			array( $this, 'render_meta_box' ),
			self::POST_TYPE,
			'side'
		);
	}

	/**
	 * Render the logo link meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'wwb_save_logo', 'wwb_logo_nonce' );

		$url = get_post_meta( $post->ID, self::META_URL, true );
		?>
		<p>
			<label for="wwb-logo-url-field"><?php esc_html_e( 'URL', 'wp-website-basics' ); ?></label>
			<input type="url" class="widefat" id="wwb-logo-url-field" name="wwb_logo_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://" />
		</p>
		<p class="description"><?php esc_html_e( 'Use the featured image for the logo and the "Order" attribute to sort the slides.', 'wp-website-basics' ); ?></p>
		<?php
	}

	/**
	 * Save the logo link.
	 *
	 * @param int     $post_id Post id.
	 * @param WP_Post $post    Post object.
	 * @return void
	 */
	public function save_meta( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		update_option( self::USED_OPTION, '1' );

		if ( ! isset( $_POST['wwb_logo_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wwb_logo_nonce'] ) ), 'wwb_save_logo' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$url = isset( $_POST['wwb_logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['wwb_logo_url'] ) ) : '';

		if ( '' === $url ) {
			delete_post_meta( $post_id, self::META_URL );
		} else {
			update_post_meta( $post_id, self::META_URL, $url );
		}
	}

	/**
	 * Add the logo columns to the admin list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function admin_columns( $columns ) {
		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'title' === $key ) {
				$new['wwb_logo_image'] = __( 'Image', 'wp-website-basics' );
				$new['wwb_logo_url']   = __( 'Link', 'wp-website-basics' );
			}
		}

		return $new;
	}

	/**
	 * Render the custom admin columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post id.
	 * @return void
	 */
	public function admin_column_content( $column, $post_id ) {
		if ( 'wwb_logo_image' === $column ) {
			echo get_the_post_thumbnail( $post_id, array( 60, 60 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		if ( 'wwb_logo_url' === $column ) {
			$url = get_post_meta( $post_id, self::META_URL, true );

			if ( $url ) {
				echo '<a href="' . esc_url( $url ) . '" rel="noopener noreferrer" target="_blank">' . esc_html( $url ) . '</a>';
			}
		}
	}

	/**
	 * Register the front end assets without enqueuing them.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style( 'wwb-swiper', $this->get_setting( 'swiper_css_url' ), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_script( 'wwb-swiper', $this->get_setting( 'swiper_js_url' ), array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		wp_register_style( 'wwb-logoshowcase', WWB_URL . 'assets/css/logo-showcase.css', array( 'wwb-swiper' ), WWB_VERSION );
		wp_register_script( 'wwb-logoshowcase', WWB_URL . 'assets/js/logo-showcase.js', array( 'wwb-swiper' ), WWB_VERSION, true );
	}

	/**
	 * Render the [logoshowcase] shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode( $atts ) {
		$defaults = array(
			'dots'              => $this->get_setting( 'dots' ),
			'arrows'            => $this->get_setting( 'arrows' ),
			'autoplay'          => $this->get_setting( 'autoplay' ),
			'autoplay_interval' => $this->get_setting( 'autoplay_interval' ),
			'center_mode'       => $this->get_setting( 'center_mode' ),
			'link_target'       => $this->get_setting( 'link_target' ),
			'image_size'        => $this->get_setting( 'image_size' ),
			'hide_border'       => $this->get_setting( 'hide_border' ),
			'max_height'        => $this->get_setting( 'max_height' ),
			'slides_column'     => $this->get_setting( 'slides_column' ),
			'group'             => '',
			'limit'             => 50,
			'orderby'           => 'menu_order',
			'order'             => 'ASC',
			'class'             => '',
		);

		$atts = shortcode_atts( $defaults, $atts, 'logoshowcase' );

		$logos = $this->get_logos( $atts );

		if ( empty( $logos ) ) {
			return '';
		}

		wp_enqueue_style( 'wwb-swiper' );
		wp_enqueue_style( 'wwb-logoshowcase' );
		wp_enqueue_script( 'wwb-swiper' );
		wp_enqueue_script( 'wwb-logoshowcase' );

		$options = array(
			'dots'             => $this->to_bool( $atts['dots'] ),
			'arrows'           => $this->to_bool( $atts['arrows'] ),
			'autoplay'         => $this->to_bool( $atts['autoplay'] ),
			'autoplayInterval' => max( 200, (int) $atts['autoplay_interval'] ),
			'centerMode'       => $this->to_bool( $atts['center_mode'] ),
			'slidesColumn'     => max( 1, (int) $atts['slides_column'] ),
		);

		$target      = '_blank' === $atts['link_target'] ? '_blank' : '_self';
		$max_height  = max( 1, (int) $atts['max_height'] );
		$classes     = 'wwb-logoshowcase';
		$classes    .= $this->to_bool( $atts['hide_border'] ) ? ' wwb-logoshowcase--borderless' : ' wwb-logoshowcase--bordered';
		$extra_classes = array_filter( array_map( 'sanitize_html_class', preg_split( '#\s+#', trim( (string) $atts['class'] ) ) ) );

		if ( $extra_classes ) {
			$classes .= ' ' . implode( ' ', $extra_classes );
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $classes ); ?>" style="--wwb-logo-max-height:<?php echo (int) $max_height; ?>px">
			<div class="swiper wwb-logoshowcase__swiper" data-wwb-logoshowcase="<?php echo esc_attr( wp_json_encode( $options ) ); ?>">
				<div class="swiper-wrapper">
					<?php foreach ( $logos as $logo ) : ?>
						<div class="swiper-slide wwb-logoshowcase__slide">
							<?php echo $this->render_logo( $logo, $atts['image_size'], $target ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endforeach; ?>
				</div>
				<?php if ( $options['dots'] ) : ?>
					<div class="swiper-pagination"></div>
				<?php endif; ?>
				<?php if ( $options['arrows'] ) : ?>
					<div class="swiper-button-prev"></div>
					<div class="swiper-button-next"></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return trim( ob_get_clean() );
	}

	/**
	 * Render a single logo.
	 *
	 * @param WP_Post $logo       Logo post.
	 * @param string  $image_size Image size.
	 * @param string  $target     Link target.
	 * @return string
	 */
	protected function render_logo( $logo, $image_size, $target ) {
		$title = get_the_title( $logo );
		$image = get_the_post_thumbnail(
			$logo,
			$image_size,
			array(
				'class'   => 'wwb-logoshowcase__image',
				'alt'     => $title,
				'loading' => 'lazy',
			)
		);

		if ( '' === $image ) {
			$image = '<span class="wwb-logoshowcase__title">' . esc_html( $title ) . '</span>';
		}

		$url = get_post_meta( $logo->ID, self::META_URL, true );

		if ( ! $url ) {
			return '<div class="wwb-logoshowcase__item">' . $image . '</div>';
		}

		$rel = '_blank' === $target ? ' rel="noopener noreferrer"' : '';

		return sprintf(
			'<a class="wwb-logoshowcase__item" href="%1$s" target="%2$s"%3$s title="%4$s">%5$s</a>',
			esc_url( $url ),
			esc_attr( $target ),
			$rel,
			esc_attr( $title ),
			$image
		);
	}

	/**
	 * Retrieve the logos to display.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return WP_Post[]
	 */
	protected function get_logos( $atts ) {
		$args = array(
			'post_type'              => self::POST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => (int) $atts['limit'],
			'orderby'                => in_array( $atts['orderby'], array( 'menu_order', 'title', 'date', 'rand' ), true ) ? $atts['orderby'] : 'menu_order',
			'order'                  => 'DESC' === strtoupper( $atts['order'] ) ? 'DESC' : 'ASC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		if ( 'menu_order' === $args['orderby'] ) {
			$args['orderby'] = 'menu_order title';
		}

		if ( '' !== $atts['group'] ) {
			$terms   = array_filter( array_map( 'trim', explode( ',', $atts['group'] ) ) );
			$numeric = $terms === array_filter( $terms, 'is_numeric' );

			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => self::TAXONOMY,
					'field'    => $numeric ? 'term_id' : 'slug',
					'terms'    => $numeric ? array_map( 'intval', $terms ) : $terms,
				),
			);
		}

		return get_posts( $args );
	}

	/**
	 * Cast a shortcode attribute to a boolean.
	 *
	 * @param mixed $value Raw value.
	 * @return bool
	 */
	protected function to_bool( $value ) {
		if ( is_string( $value ) ) {
			return in_array( strtolower( trim( $value ) ), array( '1', 'true', 'yes', 'on' ), true );
		}

		return (bool) $value;
	}
}
