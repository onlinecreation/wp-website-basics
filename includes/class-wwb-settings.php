<?php
/**
 * Settings screen: one tab per module.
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
	 * Constructor.
	 *
	 * @param WWB_Module[] $modules Modules list.
	 */
	public function __construct( $modules ) {
		$this->modules = $modules;

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WWB_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Register the settings page.
	 *
	 * @return void
	 */
	public function add_menu() {
		add_options_page(
			__( 'Website Basics', 'wp-website-basics' ),
			__( 'Website Basics', 'wp-website-basics' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Add a shortcut to the settings from the plugins list.
	 *
	 * @param array $links Action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'options-general.php?page=' . self::PAGE );

		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wp-website-basics' ) . '</a>' );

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
		?>
		<div class="wrap wwb-settings">
			<h1><?php echo esc_html__( 'All-in-one basics showcase website', 'wp-website-basics' ); ?></h1>

			<h2 class="nav-tab-wrapper">
				<?php foreach ( $this->modules as $module ) : ?>
					<a class="nav-tab <?php echo $module->get_id() === $current->get_id() ? 'nav-tab-active' : ''; ?>"
						href="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::PAGE . '&tab=' . $module->get_id() ) ); ?>">
						<?php echo esc_html( $module->get_title() ); ?>
						<?php if ( $module->is_enabled() ) : ?>
							<span class="wwb-tab-state" aria-hidden="true">&#9679;</span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</h2>

			<?php if ( $current->get_description() ) : ?>
				<p class="description wwb-module-description"><?php echo wp_kses_post( $current->get_description() ); ?></p>
			<?php endif; ?>

			<?php settings_errors( 'wwb_group_' . $current->get_id() ); ?>

			<form action="options.php" method="post">
				<?php settings_fields( 'wwb_group_' . $current->get_id() ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable this feature', 'wp-website-basics' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( $current->get_option_name() ); ?>[enabled]" value="1" <?php checked( $current->is_enabled() ); ?> />
								<?php esc_html_e( 'Active', 'wp-website-basics' ); ?>
							</label>
						</td>
					</tr>
					<?php foreach ( $current->get_fields() as $key => $field ) : ?>
						<tr>
							<th scope="row">
								<label for="<?php echo esc_attr( 'wwb-' . $current->get_id() . '-' . $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
							</th>
							<td><?php $this->render_field( $current, $key, $field ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button(); ?>
			</form>

			<?php
			/**
			 * Fires after the settings form of a module, to display extra tools.
			 *
			 * @param WWB_Module $current Displayed module.
			 */
			do_action( 'wwb_after_settings_form_' . $current->get_id(), $current );
			?>
		</div>
		<?php
	}

	/**
	 * Render a single field.
	 *
	 * @param WWB_Module $module Module instance.
	 * @param string     $key    Field key.
	 * @param array      $field  Field definition.
	 * @return void
	 */
	protected function render_field( $module, $key, $field ) {
		$type  = isset( $field['type'] ) ? $field['type'] : 'text';
		$id    = 'wwb-' . $module->get_id() . '-' . $key;
		$name  = $module->get_option_name() . '[' . $key . ']';
		$value = $module->get_setting( $key );

		switch ( $type ) {
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( ! empty( $value ), true, false ),
					esc_html( isset( $field['checkbox_label'] ) ? $field['checkbox_label'] : __( 'Yes', 'wp-website-basics' ) )
				);
				break;

			case 'number':
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" %4$s %5$s %6$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					isset( $field['min'] ) ? 'min="' . esc_attr( $field['min'] ) . '"' : '',
					isset( $field['max'] ) ? 'max="' . esc_attr( $field['max'] ) . '"' : '',
					isset( $field['step'] ) ? 'step="' . esc_attr( $field['step'] ) . '"' : ''
				);
				break;

			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'textarea':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="4" class="large-text code">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;

			case 'password':
				printf(
					'<input type="password" class="regular-text" id="%1$s" name="%2$s" value="" autocomplete="new-password" placeholder="%3$s" />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( '' === (string) $value ? '' : '••••••••' )
				);
				break;

			default:
				printf(
					'<input type="%1$s" class="regular-text" id="%2$s" name="%3$s" value="%4$s" />',
					'email' === $type ? 'email' : 'text',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;
		}

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . wp_kses_post( $field['description'] ) . '</p>';
		}
	}
}
