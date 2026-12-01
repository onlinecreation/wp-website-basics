<?php
/**
 * Settings screen: a navigation listing the modules and one panel per module.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Settings.
 */
class WWB_Settings {

	const PAGE = 'wp-website-basics';

	/**
	 * Modules list.
	 *
	 * @var WWB_Module[]
	 */
	protected $modules;

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	protected $hook = '';

	/**
	 * Constructor.
	 *
	 * @param WWB_Module[] $modules Modules list.
	 */
	public function __construct( $modules ) {
		$this->modules = $modules;

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WWB_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Register the settings page.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook = (string) add_options_page(
			__( 'All-in-one basics', 'wp-website-basics' ),
			__( 'All-in-one basics', 'wp-website-basics' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load the settings screen styles and script.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( '' === $this->hook || $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style( 'wwb-admin', WWB_URL . 'assets/css/admin.css', array(), WWB_VERSION );
		wp_enqueue_script( 'wwb-admin', WWB_URL . 'assets/js/admin.js', array(), WWB_VERSION, true );
	}

	/**
	 * Add a shortcut to the settings from the plugins list.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( $this->get_tab_url( '' ) ) . '">' . esc_html__( 'Settings', 'wp-website-basics' ) . '</a>' );

		return $links;
	}

	/**
	 * Register one option per module.
	 *
	 * @return void
	 */
	public function register_settings() {
		foreach ( $this->modules as $module ) {
			register_setting(
				'wwb_group_' . $module->get_id(),
				$module->get_option_name(),
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $module, 'sanitize' ),
					'default'           => $module->get_defaults(),
				)
			);
		}
	}

	/**
	 * URL of a module tab.
	 *
	 * @param string $id Module id, empty for the first one.
	 * @return string
	 */
	protected function get_tab_url( $id ) {
		$args = array( 'page' => self::PAGE );

		if ( '' !== $id ) {
			$args['tab'] = $id;
		}

		return add_query_arg( $args, admin_url( 'options-general.php' ) );
	}

	/**
	 * Currently displayed module.
	 *
	 * @return WWB_Module|false
	 */
	protected function get_current_module() {
		$requested = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		foreach ( $this->modules as $module ) {
			if ( $module->get_id() === $requested ) {
				return $module;
			}
		}

		return reset( $this->modules );
	}

	/**
	 * Fields of a module grouped by section, in the order of the sections.
	 *
	 * @param WWB_Module $module Module instance.
	 * @return array[] Sections with a `title`, a `description` and their `fields`.
	 */
	protected function get_grouped_fields( $module ) {
		$sections = array();

		foreach ( $module->get_sections() as $key => $section ) {
			$sections[ $key ] = array_merge(
				array(
					'title'       => '',
					'description' => '',
				),
				$section,
				array( 'fields' => array() )
			);
		}

		foreach ( $module->get_fields() as $key => $field ) {
			$section = isset( $field['section'] ) && isset( $sections[ $field['section'] ] ) ? $field['section'] : 'general';

			if ( ! isset( $sections[ $section ] ) ) {
				$sections[ $section ] = array(
					'title'       => __( 'Settings', 'wp-website-basics' ),
					'description' => '',
					'fields'      => array(),
				);
			}

			$sections[ $section ]['fields'][ $key ] = $field;
		}

		return array_filter(
			$sections,
			static function ( $section ) {
				return ! empty( $section['fields'] );
			}
		);
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$current = $this->get_current_module();

		if ( ! $current instanceof WWB_Module ) {
			return;
		}

		$option  = $current->get_option_name();
		$enabled = $current->is_enabled();
		?>
		<div class="wrap wwb-settings">
			<header class="wwb-header">
				<h1><?php esc_html_e( 'All-in-one basics', 'wp-website-basics' ); ?></h1>
				<p><?php esc_html_e( 'Every feature is independent and, apart from the updates, disabled by default: only turn on what your website needs.', 'wp-website-basics' ); ?></p>
			</header>
			<hr class="wp-header-end" />

			<div class="wwb-layout">
				<nav class="wwb-nav" aria-label="<?php esc_attr_e( 'Features', 'wp-website-basics' ); ?>">
					<ul>
						<?php foreach ( $this->modules as $module ) : ?>
							<?php $is_current = $module->get_id() === $current->get_id(); ?>
							<li>
								<a class="wwb-nav__item<?php echo $is_current ? ' is-current' : ''; ?>" href="<?php echo esc_url( $this->get_tab_url( $module->get_id() ) ); ?>"<?php echo $is_current ? ' aria-current="page"' : ''; ?>>
									<span class="wwb-nav__icon dashicons <?php echo esc_attr( $module->get_icon() ); ?>" aria-hidden="true"></span>
									<span class="wwb-nav__label"><?php echo esc_html( $module->get_title() ); ?></span>
									<?php $this->render_state( $module->is_enabled() ); ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>

				<div class="wwb-main">
					<?php settings_errors( 'wwb_group_' . $current->get_id() ); ?>

					<form action="options.php" method="post" class="wwb-form<?php echo $enabled ? '' : ' is-off'; ?>">
						<?php settings_fields( 'wwb_group_' . $current->get_id() ); ?>

						<section class="wwb-card wwb-intro">
							<div class="wwb-intro__head">
								<span class="wwb-intro__icon dashicons <?php echo esc_attr( $current->get_icon() ); ?>" aria-hidden="true"></span>
								<h2 class="wwb-intro__title"><?php echo esc_html( $current->get_title() ); ?></h2>
								<label class="wwb-switch">
									<input type="checkbox" role="switch" name="<?php echo esc_attr( $option ); ?>[enabled]" value="1" data-wwb-enable <?php checked( $enabled ); ?> />
									<span class="wwb-switch__track" aria-hidden="true"></span>
									<span class="wwb-switch__label"><?php esc_html_e( 'Enable this feature', 'wp-website-basics' ); ?></span>
								</label>
							</div>
							<?php if ( $current->get_description() ) : ?>
								<p class="wwb-intro__text"><?php echo wp_kses_post( $current->get_description() ); ?></p>
							<?php endif; ?>
							<?php foreach ( $current->get_notices() as $notice ) : ?>
								<div class="wwb-notice wwb-notice--<?php echo esc_attr( $notice['type'] ); ?>">
									<p><?php echo wp_kses_post( $notice['message'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</section>

						<?php foreach ( $this->get_grouped_fields( $current ) as $section_id => $section ) : ?>
							<section class="wwb-card wwb-section" aria-labelledby="<?php echo esc_attr( 'wwb-section-' . $section_id ); ?>">
								<header class="wwb-card__header">
									<h3 id="<?php echo esc_attr( 'wwb-section-' . $section_id ); ?>"><?php echo esc_html( $section['title'] ); ?></h3>
									<?php if ( '' !== $section['description'] ) : ?>
										<p><?php echo wp_kses_post( $section['description'] ); ?></p>
									<?php endif; ?>
								</header>
								<div class="wwb-fields">
									<?php
									foreach ( $section['fields'] as $key => $field ) {
										$this->render_field( $current, $key, $field );
									}
									?>
								</div>
							</section>
						<?php endforeach; ?>

						<div class="wwb-actions">
							<?php submit_button( __( 'Save changes', 'wp-website-basics' ), 'primary', 'submit', false ); ?>
						</div>
					</form>

					<?php
					/**
					 * Fires after the settings form of a module, to display extra tools.
					 * Wrap them in a <section class="wwb-card"> to match the screen.
					 *
					 * @param WWB_Module $current Displayed module.
					 */
					do_action( 'wwb_after_settings_form_' . $current->get_id(), $current );
					?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the state badge of a module.
	 *
	 * @param bool $enabled Enabled state.
	 * @return void
	 */
	protected function render_state( $enabled ) {
		printf(
			'<span class="wwb-state wwb-state--%1$s">%2$s</span>',
			$enabled ? 'on' : 'off',
			$enabled ? esc_html__( 'On', 'wp-website-basics' ) : esc_html__( 'Off', 'wp-website-basics' )
		);
	}

	/**
	 * Render a single field row.
	 *
	 * @param WWB_Module $module Module instance.
	 * @param string     $key    Field key.
	 * @param array      $field  Field definition.
	 * @return void
	 */
	protected function render_field( $module, $key, $field ) {
		$type        = isset( $field['type'] ) ? $field['type'] : 'text';
		$id          = 'wwb-' . $module->get_id() . '-' . $key;
		$description = empty( $field['description'] ) ? '' : '<p class="wwb-field__help" id="' . esc_attr( $id . '-help' ) . '">' . wp_kses_post( $field['description'] ) . '</p>';
		$depends     = '';

		if ( ! empty( $field['depends'] ) ) {
			$depends = ' data-wwb-depends="' . esc_attr( 'wwb-' . $module->get_id() . '-' . $field['depends'] ) . '"';
		}

		if ( 'checkbox' === $type ) {
			printf(
				'<div class="wwb-field wwb-field--checkbox"%1$s><input type="checkbox" id="%2$s" name="%3$s" value="1" %4$s %5$s /><div class="wwb-field__body"><label class="wwb-field__label" for="%2$s">%6$s</label>%7$s</div></div>',
				$depends, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				esc_attr( $id ),
				esc_attr( $module->get_option_name() . '[' . $key . ']' ),
				checked( ! empty( $module->get_setting( $key ) ), true, false ),
				$description ? 'aria-describedby="' . esc_attr( $id . '-help' ) . '"' : '',
				esc_html( $field['label'] ),
				$description // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			);

			return;
		}

		echo '<div class="wwb-field wwb-field--' . esc_attr( $type ) . '"' . $depends . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<label class="wwb-field__label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
		echo '<div class="wwb-field__control">';
		$this->render_control( $module, $key, $field, $id, '' !== $description );
		echo '</div>';
		echo $description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '</div>';
	}

	/**
	 * Render the input of a non checkbox field.
	 *
	 * @param WWB_Module $module    Module instance.
	 * @param string     $key       Field key.
	 * @param array      $field     Field definition.
	 * @param string     $id        Input id.
	 * @param bool       $has_help  Whether the field has a description.
	 * @return void
	 */
	protected function render_control( $module, $key, $field, $id, $has_help ) {
		$type  = isset( $field['type'] ) ? $field['type'] : 'text';
		$name  = $module->get_option_name() . '[' . $key . ']';
		$value = $module->get_setting( $key );
		if ( 'multiselect' === $type ) {
			$name .= '[]';
		}
		$attrs = sprintf( 'id="%1$s" name="%2$s"', esc_attr( $id ), esc_attr( $name ) );

		if ( $has_help ) {
			$attrs .= ' aria-describedby="' . esc_attr( $id . '-help' ) . '"';
		}

		if ( isset( $field['placeholder'] ) && 'password' !== $type ) {
			$attrs .= ' placeholder="' . esc_attr( $field['placeholder'] ) . '"';
		}

		switch ( $type ) {
			case 'number':
				foreach ( array( 'min', 'max', 'step' ) as $limit ) {
					if ( isset( $field[ $limit ] ) ) {
						$attrs .= ' ' . $limit . '="' . esc_attr( $field[ $limit ] ) . '"';
					}
				}

				printf( '<input type="number" class="small-text" %1$s value="%2$s" />', $attrs, esc_attr( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.

				if ( ! empty( $field['unit'] ) ) {
					echo '<span class="wwb-field__unit">' . esc_html( $field['unit'] ) . '</span>';
				}
				break;

			case 'select':
			case 'multiselect':
				$multiple = 'multiselect' === $type;
				echo '<select ' . $attrs . ( $multiple ? ' multiple size="5"' : '' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $option_value ),
						$multiple
							? selected( in_array( $option_value, (array) $value, true ), true, false )
							: selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'textarea':
				printf( '<textarea %1$s rows="3" class="large-text code">%2$s</textarea>', $attrs, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				break;

			case 'password':
				printf(
					'<input type="password" class="regular-text" %1$s value="" autocomplete="new-password" placeholder="%2$s" />',
					$attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					esc_attr( '' === (string) $value ? '' : '••••••••' )
				);
				break;

			default:
				printf(
					'<input type="%1$s" class="regular-text" %2$s value="%3$s" />',
					'email' === $type ? 'email' : 'text',
					$attrs, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					esc_attr( $value )
				);
				break;
		}
	}
}
