<?php
/**
 * Module: onlcBotFilter protection for Contact Form 7 and the WordPress login forms.
 *
 * The library (lib/onlc-bot-filter) requires PHP 8.2: this file stays parsable by
 * older versions and only loads it when the server is recent enough.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Bot_Filter.
 */
class WWB_Module_Bot_Filter extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'bot_filter';

	/**
	 * REST namespace of the key route.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'wwb-bot-filter/v1';

	/**
	 * Hidden field filled by the browser client.
	 *
	 * @var string
	 */
	const FIELD = 'onlc-bot-filter';

	/**
	 * Honeypot field.
	 *
	 * @var string
	 */
	const HONEYPOT = 'wwb_hp';

	/**
	 * Option of the spam trap module replaced by this one.
	 *
	 * @var string
	 */
	const LEGACY_OPTION = 'wwb_spam_trap';

	/**
	 * Daily purge of the expired key files.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'wwb_bot_filter_purge';

	/**
	 * Key store, built on first use.
	 *
	 * @var \OnlineCreation\BotFilter\KeyStore|null
	 */
	protected $store = null;

	/**
	 * Protected actions answered with CHALLENGE_REQUIRED during this request.
	 *
	 * @var bool[]
	 */
	protected $challenge = array();

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Bot filter', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-shield';
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Filters out the naive robots posting your forms, without a captcha. The browser counts how the form is used (numbers only, never what is typed) and signs that count with a single-use key checked by the server. Only when the signals are weak does a short accessible challenge appear: a slider, or a key to hold for keyboard and screen reader users.', 'wp-website-basics' );
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'forms'     => array(
				'title'       => __( 'Protected forms', 'wp-website-basics' ),
				'description' => __( 'JavaScript is required to submit a protected form: robots posting directly to the form address are rejected.', 'wp-website-basics' ),
			),
			'detection' => array(
				'title'       => __( 'Detection', 'wp-website-basics' ),
				'description' => __( 'Below these thresholds, the visitor is asked to complete the challenge. Visitors are never rejected for being too quick: only forged or replayed proofs and failed challenges are.', 'wp-website-basics' ),
			),
			'messages'  => array(
				'title' => __( 'Messages', 'wp-website-basics' ),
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
			'protect_cf7'          => array(
				'section'     => 'forms',
				'label'       => __( 'Contact Form 7 forms', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Every form displayed by Contact Form 7. A rejected submission is flagged as spam.', 'wp-website-basics' ),
			),
			'protect_login'        => array(
				'section'     => 'forms',
				'label'       => __( 'Login form', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'The wp-login.php form. Application passwords, XML-RPC and the REST API are not affected.', 'wp-website-basics' ),
			),
			'protect_register'     => array(
				'section' => 'forms',
				'label'   => __( 'Registration form', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'protect_lostpassword' => array(
				'section' => 'forms',
				'label'   => __( 'Lost password form', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'min_seconds'          => array(
				'section'     => 'detection',
				'label'       => __( 'Minimum filling time', 'wp-website-basics' ),
				'type'        => 'number',
				'unit'        => __( 'seconds', 'wp-website-basics' ),
				'default'     => 3,
				'min'         => 1,
				'max'         => 600,
				'description' => __( 'Time between the display of the form and its submission.', 'wp-website-basics' ),
			),
			'min_interactions'     => array(
				'section'     => 'detection',
				'label'       => __( 'Minimum number of interactions', 'wp-website-basics' ),
				'type'        => 'number',
				'default'     => 3,
				'min'         => 0,
				'max'         => 100,
				'description' => __( 'Clicks, touches, keystrokes, inputs, focus changes and pastes inside the form.', 'wp-website-basics' ),
			),
			'honeypot'             => array(
				'section'     => 'detection',
				'label'       => __( 'Add a honeypot field', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'An invisible field that only robots fill in. A filled honeypot is always rejected.', 'wp-website-basics' ),
			),
			'error_message'        => array(
				'section'     => 'messages',
				'label'       => __( 'Rejection message', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => __( 'Your submission looks automated. Please reload the page and try again.', 'wp-website-basics' ),
				'description' => __( 'Displayed when the proof is missing, forged, replayed or expired, or when the challenge failed.', 'wp-website-basics' ),
			),
			'challenge_message'    => array(
				'section'     => 'messages',
				'label'       => __( 'Challenge message', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => __( 'Please complete the short verification, then submit the form again.', 'wp-website-basics' ),
				'description' => __( 'Displayed when the server asks for the challenge. The challenge opens on the next submission.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Whether the server can run the library.
	 *
	 * @return bool
	 */
	public static function is_supported() {
		return PHP_VERSION_ID >= 80200;
	}

	/**
	 * Notices displayed on top of the settings tab.
	 *
	 * @return array[]
	 */
	public function get_notices() {
		if ( ! self::is_supported() ) {
			return array(
				array(
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %s: current PHP version. */
						__( 'The bot filter requires PHP 8.2 or later and this server runs PHP %s: it stays inactive, even when enabled.', 'wp-website-basics' ),
						PHP_VERSION
					),
				),
			);
		}

		$notices = array(
			array(
				'type'    => 'info',
				'message' => $this->get_storage_label(),
			),
		);

		if ( $this->get_setting( 'protect_cf7' ) && ! defined( 'WPCF7_VERSION' ) ) {
			$notices[] = array(
				'type'    => 'warning',
				'message' => __( 'Contact Form 7 is not active: its forms will be protected as soon as it is.', 'wp-website-basics' ),
			);
		}

		return $notices;
	}

	/**
	 * Import the settings of the spam trap module replaced by this one.
	 *
	 * @return void
	 */
	public function always_boot() {
		$legacy = get_option( self::LEGACY_OPTION );

		if ( ! is_array( $legacy ) ) {
			return;
		}

		if ( false === get_option( $this->get_option_name() ) ) {
			$map = array(
				'enabled'              => 'enabled',
				'protect_cf7'          => 'protect_cf7',
				'protect_login'        => 'protect_login',
				'protect_register'     => 'protect_register',
				'protect_lostpassword' => 'protect_register',
				'min_seconds'          => 'min_time',
				'min_interactions'     => 'min_events',
				'error_message'        => 'error_message',
			);
			$settings = array();

			foreach ( $map as $key => $legacy_key ) {
				if ( isset( $legacy[ $legacy_key ] ) ) {
					$settings[ $key ] = $legacy[ $legacy_key ];
				}
			}

			$settings['min_seconds'] = max( 1, isset( $settings['min_seconds'] ) ? (int) $settings['min_seconds'] : 3 );
			$settings['min_interactions'] = min( 100, isset( $settings['min_interactions'] ) ? (int) $settings['min_interactions'] : 3 );

			// Only the imported values are stored: the other ones keep their translated defaults.
			add_option( $this->get_option_name(), $settings );
			$this->settings = null;
		}

		delete_option( self::LEGACY_OPTION );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		if ( ! self::is_supported() ) {
			return;
		}

		self::register_autoloader();

		add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
		add_filter( 'wwb_rest_allowed_namespaces', array( $this, 'allow_rest_namespace' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( self::CRON_HOOK, array( $this, 'purge_keys' ) );

		if ( 'files' === $this->get_storage_type() && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}

		if ( $this->get_setting( 'protect_cf7' ) ) {
			add_filter( 'wpcf7_form_elements', array( $this, 'append_fields_to_cf7' ) );
			add_filter( 'wpcf7_spam', array( $this, 'check_cf7' ), 10, 2 );
			add_filter( 'wpcf7_feedback_response', array( $this, 'cf7_feedback' ) );
		}

		if ( $this->get_setting( 'protect_login' ) ) {
			add_action( 'login_form', array( $this, 'print_login_fields' ) );
			add_filter( 'authenticate', array( $this, 'check_login' ), 30, 2 );
		}

		if ( $this->get_setting( 'protect_register' ) ) {
			add_action( 'register_form', array( $this, 'print_register_fields' ) );
			add_filter( 'registration_errors', array( $this, 'check_registration' ) );
		}

		if ( $this->get_setting( 'protect_lostpassword' ) ) {
			add_action( 'lostpassword_form', array( $this, 'print_lostpassword_fields' ) );
			add_action( 'lostpassword_post', array( $this, 'check_lost_password' ) );
		}
	}

	/**
	 * Load the library classes on demand.
	 *
	 * @return void
	 */
	public static function register_autoloader() {
		static $registered = false;

		if ( $registered ) {
			return;
		}

		$registered = true;

		spl_autoload_register(
			static function ( $class ) {
				$prefix = 'OnlineCreation\\BotFilter\\';

				if ( 0 !== strpos( $class, $prefix ) ) {
					return;
				}

				$file = WWB_PATH . 'lib/onlc-bot-filter/php/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';

				if ( is_readable( $file ) ) {
					require $file;
				}
			}
		);
	}

	/**
	 * Actions that can receive a key, one per protected form.
	 *
	 * @return string[]
	 */
	protected function get_actions() {
		$actions = array();

		foreach ( array( 'cf7', 'login', 'register', 'lostpassword' ) as $action ) {
			if ( $this->get_setting( 'protect_' . $action ) ) {
				$actions[] = $action;
			}
		}

		return $actions;
	}

	/**
	 * Verifier settings.
	 *
	 * @return \OnlineCreation\BotFilter\Policy
	 */
	protected function get_policy() {
		$values = array(
			'minSeconds'      => max( 1, (int) $this->get_setting( 'min_seconds' ) ),
			'minInteractions' => max( 0, (int) $this->get_setting( 'min_interactions' ) ),
		);

		/**
		 * Filters the onlcBotFilter policy (see lib/onlc-bot-filter/php/Policy.php).
		 *
		 * @param array $values Policy values, keyed by parameter name.
		 */
		$values = apply_filters( 'wwb_bot_filter_policy', $values );

		return \OnlineCreation\BotFilter\Policy::fromArray( $values );
	}

	/**
	 * Where the keys are stored: object_cache, apcu or files.
	 *
	 * @return string
	 */
	public function get_storage_type() {
		if ( wp_using_ext_object_cache() ) {
			return 'object_cache';
		}

		if ( function_exists( 'apcu_enabled' ) && apcu_enabled() ) {
			return 'apcu';
		}

		return 'files';
	}

	/**
	 * Directory of the key files.
	 *
	 * @return string
	 */
	protected function get_keys_directory() {
		$uploads = wp_upload_dir( null, false );

		return trailingslashit( $uploads['basedir'] ) . 'wwb-bot-filter';
	}

	/**
	 * Human readable key storage.
	 *
	 * @return string
	 */
	protected function get_storage_label() {
		if ( has_filter( 'wwb_bot_filter_key_store' ) ) {
			return __( 'Single-use keys storage: provided by the wwb_bot_filter_key_store filter.', 'wp-website-basics' );
		}

		switch ( $this->get_storage_type() ) {
			case 'object_cache':
				return __( 'Single-use keys storage: persistent object cache.', 'wp-website-basics' );

			case 'apcu':
				return __( 'Single-use keys storage: APCu.', 'wp-website-basics' );

			default:
				return sprintf(
					/* translators: %s: directory path. */
					__( 'Single-use keys storage: files in %s, expired keys are purged every day. A persistent object cache or APCu is faster.', 'wp-website-basics' ),
					'<code>' . esc_html( $this->get_keys_directory() ) . '</code>'
				);
		}
	}

	/**
	 * Key store, chosen from the server capabilities.
	 *
	 * @return \OnlineCreation\BotFilter\KeyStore
	 */
	protected function get_store() {
		if ( null !== $this->store ) {
			return $this->store;
		}

		/**
		 * Filters the key store. Return an \OnlineCreation\BotFilter\KeyStore whose
		 * consume() method is atomic to use your own storage (Redis, database…).
		 *
		 * @param \OnlineCreation\BotFilter\KeyStore|null $store Key store.
		 */
		$store = apply_filters( 'wwb_bot_filter_key_store', null );

		if ( ! $store instanceof \OnlineCreation\BotFilter\KeyStore ) {
			switch ( $this->get_storage_type() ) {
				case 'object_cache':
					require_once WWB_PATH . 'includes/class-wwb-bot-filter-cache-store.php';
					$store = new WWB_Bot_Filter_Cache_Store();
					break;

				case 'apcu':
					$store = new \OnlineCreation\BotFilter\ApcuKeyStore( 'wwb_obf_' . substr( md5( home_url() ), 0, 8 ) . '_' );
					break;

				default:
					$directory = $this->get_keys_directory();
					$store     = new \OnlineCreation\BotFilter\FileKeyStore( $directory );
					$this->protect_directory( $directory );
					break;
			}
		}

		$this->store = $store;

		return $store;
	}

	/**
	 * Forbid the web access to the key files.
	 *
	 * @param string $directory Directory path.
	 * @return void
	 */
	protected function protect_directory( $directory ) {
		$files = array(
			'.htaccess' => "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n",
			'index.php' => "<?php\n// Silence is golden.\n",
		);

		foreach ( $files as $name => $content ) {
			if ( ! file_exists( $directory . '/' . $name ) ) {
				file_put_contents( $directory . '/' . $name, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
		}
	}

	/**
	 * Remove the expired key files.
	 *
	 * @return void
	 */
	public function purge_keys() {
		$store = $this->get_store();

		if ( $store instanceof \OnlineCreation\BotFilter\FileKeyStore ) {
			$store->purge();
		}
	}

	/**
	 * Register the key route.
	 *
	 * @return void
	 */
	public function register_rest_route() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/key',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_issue_key' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'action' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => $this->get_actions(),
					),
				),
			)
		);
	}

	/**
	 * Issue a single-use key.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_issue_key( $request ) {
		try {
			$issuer = new \OnlineCreation\BotFilter\Issuer( $this->get_store(), $this->get_policy() );
			$key    = $issuer->issue( (string) $request->get_param( 'action' ) );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'wwb_bot_filter_unavailable', $e->getMessage(), array( 'status' => 503 ) );
		}

		$headers                  = array_filter( wp_get_nocache_headers() );
		$headers['Cache-Control'] = 'no-store';
		$response                 = new WP_REST_Response( $key );
		$response->set_headers( $headers );

		return $response;
	}

	/**
	 * Keep the key route public when the REST API is restricted.
	 *
	 * @param string[] $namespaces Allowed namespaces.
	 * @return string[]
	 */
	public function allow_rest_namespace( $namespaces ) {
		$namespaces[] = self::REST_NAMESPACE;

		return $namespaces;
	}

	/**
	 * Register the scripts, enqueued only where a protected form is printed.
	 *
	 * @return void
	 */
	public function register_assets() {
		if ( wp_script_is( 'wwb-bot-filter', 'registered' ) ) {
			return;
		}

		wp_register_script( 'onlc-bot-filter', WWB_URL . 'lib/onlc-bot-filter/dist/onlc-bot-filter.js', array(), '1.0.0', true );
		wp_register_script( 'wwb-bot-filter', WWB_URL . 'assets/js/bot-filter.js', array( 'onlc-bot-filter' ), WWB_VERSION, true );
		wp_localize_script(
			'wwb-bot-filter',
			'wwbBotFilter',
			array( 'endpoint' => rest_url( self::REST_NAMESPACE . '/key' ) )
		);
	}

	/**
	 * Enqueue the scripts.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		$this->register_assets();
		wp_enqueue_script( 'wwb-bot-filter' );
	}

	/**
	 * Markup added to a protected form: the honeypot and a marker read by
	 * assets/js/bot-filter.js. The proof field is added by the browser client.
	 *
	 * @param string $action Protected action.
	 * @return string
	 */
	public function get_fields_markup( $action ) {
		$this->enqueue_assets();

		$html = sprintf(
			'<span class="wwb-bot-filter" data-action="%1$s"%2$s hidden></span>',
			esc_attr( $action ),
			empty( $this->challenge[ $action ] ) ? '' : ' data-challenge'
		);

		if ( $this->get_setting( 'honeypot' ) ) {
			$html .= '<span class="wwb-hp" aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden">';
			$html .= '<label>' . esc_html__( 'Leave this field empty', 'wp-website-basics' );
			$html .= '<input type="text" name="' . esc_attr( self::HONEYPOT ) . '" value="" tabindex="-1" autocomplete="off" /></label>';
			$html .= '</span>';
		}

		return $html;
	}

	/**
	 * Print the login form fields.
	 *
	 * @return void
	 */
	public function print_login_fields() {
		echo $this->get_fields_markup( 'login' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print the registration form fields.
	 *
	 * @return void
	 */
	public function print_register_fields() {
		echo $this->get_fields_markup( 'register' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Print the lost password form fields.
	 *
	 * @return void
	 */
	public function print_lostpassword_fields() {
		echo $this->get_fields_markup( 'lostpassword' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Append the fields to a Contact Form 7 form.
	 *
	 * @param string $elements Form elements markup.
	 * @return string
	 */
	public function append_fields_to_cf7( $elements ) {
		return $elements . $this->get_fields_markup( 'cf7' );
	}

	/**
	 * Flag the rejected Contact Form 7 submissions as spam.
	 *
	 * @param bool  $spam       Current spam state.
	 * @param mixed $submission WPCF7_Submission instance.
	 * @return bool
	 */
	public function check_cf7( $spam, $submission = null ) {
		if ( $spam ) {
			return $spam;
		}

		$result = $this->validate_request( 'cf7' );

		if ( ! is_wp_error( $result ) ) {
			return false;
		}

		if ( is_object( $submission ) && method_exists( $submission, 'add_spam_log' ) ) {
			$submission->add_spam_log(
				array(
					'agent'  => 'wwb_bot_filter',
					'reason' => $result->get_error_code() . ' ' . implode( ', ', (array) $result->get_error_data() ),
				)
			);
		}

		return true;
	}

	/**
	 * Tell the browser that the challenge is required, and explain why.
	 *
	 * @param array $response Contact Form 7 response.
	 * @return array
	 */
	public function cf7_feedback( $response ) {
		if ( ! empty( $this->challenge['cf7'] ) && isset( $response['status'] ) && 'spam' === $response['status'] ) {
			$response['wwb_bot_filter'] = 'challenge';
			$response['message']        = (string) $this->get_setting( 'challenge_message' );
		}

		return $response;
	}

	/**
	 * Reject automated login attempts posted to wp-login.php.
	 *
	 * @param null|WP_User|WP_Error $user     Authenticated user.
	 * @param string                $username Submitted login.
	 * @return null|WP_User|WP_Error
	 */
	public function check_login( $user, $username ) {
		if ( '' === (string) $username || ! $this->is_login_post() ) {
			return $user;
		}

		// The password field is always empty when the form is displayed: when it
		// comes back filled, the client must have seen it edited.
		$filled = empty( $_POST['pwd'] ) ? null : array( 'pwd' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$error  = $this->validate_request( 'login', $filled );

		return is_wp_error( $error ) ? $error : $user;
	}

	/**
	 * Reject automated registrations.
	 *
	 * @param WP_Error $errors Registration errors.
	 * @return WP_Error
	 */
	public function check_registration( $errors ) {
		if ( $this->is_login_post() ) {
			$this->add_error( $errors, $this->validate_request( 'register' ) );
		}

		return $errors;
	}

	/**
	 * Reject automated lost password requests.
	 *
	 * @param WP_Error $errors Errors bag.
	 * @return void
	 */
	public function check_lost_password( $errors ) {
		if ( $this->is_login_post() && is_wp_error( $errors ) ) {
			$this->add_error( $errors, $this->validate_request( 'lostpassword' ) );
		}
	}

	/**
	 * Copy a validation error into an errors bag.
	 *
	 * @param WP_Error      $errors Errors bag.
	 * @param true|WP_Error $result Validation result.
	 * @return void
	 */
	protected function add_error( $errors, $result ) {
		if ( is_wp_error( $result ) ) {
			$errors->add( $result->get_error_code(), $result->get_error_message() );
		}
	}

	/**
	 * Whether the current request is a form posted to wp-login.php. Other forms
	 * using the same hooks (WooCommerce…) do not receive the fields.
	 *
	 * @return bool
	 */
	protected function is_login_post() {
		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() || wp_doing_ajax() ) {
			return false;
		}

		if ( ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) {
			return false;
		}

		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
	}

	/**
	 * Check the honeypot and the proof of the current request.
	 *
	 * @param string        $action Protected action.
	 * @param string[]|null $filled Fields received filled that the client must have seen edited.
	 * @return true|WP_Error WP_Error data: the signals reported by the verifier.
	 */
	public function validate_request( $action, $filled = null ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the signed single-use key replaces the nonce.
		$honeypot = isset( $_POST[ self::HONEYPOT ] ) ? trim( (string) wp_unslash( $_POST[ self::HONEYPOT ] ) ) : '';
		$proof    = isset( $_POST[ self::FIELD ] ) && is_string( $_POST[ self::FIELD ] ) ? (string) wp_unslash( $_POST[ self::FIELD ] ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- signed JSON, verified below.
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$verdict = null;

		if ( $this->get_setting( 'honeypot' ) && '' !== $honeypot ) {
			$result = new WP_Error( 'wwb_bot_filter_honeypot', (string) $this->get_setting( 'error_message' ), array( 'honeypot' ) );
		} else {
			try {
				$verifier = new \OnlineCreation\BotFilter\Verifier( $this->get_store(), $this->get_policy() );
				$verdict  = $verifier->verify( $proof, $action, null, $filled );
				$result   = $this->to_result( $verdict, $action );
			} catch ( \Throwable $e ) {
				$result = new WP_Error( 'wwb_bot_filter_unavailable', (string) $this->get_setting( 'error_message' ), array( 'exception' ) );
			}
		}

		/**
		 * Filters the bot filter result.
		 *
		 * @param true|WP_Error                              $result  Validation result.
		 * @param string                                     $action  Protected action: cf7, login, register or lostpassword.
		 * @param \OnlineCreation\BotFilter\Result|null      $verdict Raw verifier decision, null when the honeypot was filled.
		 */
		return apply_filters( 'wwb_bot_filter_result', $result, $action, $verdict );
	}

	/**
	 * Translate a verifier decision.
	 *
	 * @param \OnlineCreation\BotFilter\Result $verdict Verifier decision.
	 * @param string                           $action  Protected action.
	 * @return true|WP_Error
	 */
	protected function to_result( $verdict, $action ) {
		if ( $verdict->ok ) {
			return true;
		}

		if ( 'CHALLENGE_REQUIRED' === $verdict->code ) {
			$this->challenge[ $action ] = true;

			return new WP_Error( 'wwb_bot_filter_challenge', (string) $this->get_setting( 'challenge_message' ), $verdict->reasons );
		}

		return new WP_Error( 'wwb_bot_filter_' . strtolower( $verdict->code ), (string) $this->get_setting( 'error_message' ), $verdict->reasons );
	}
}
