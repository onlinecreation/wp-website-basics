<?php
/**
 * Module: simple spam trap for Contact Form 7 and the WordPress login forms.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Spam_Trap.
 */
class WWB_Module_Spam_Trap extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'spam_trap';

	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'wwb_spam_trap';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Spam trap', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Adds a honeypot, a hidden nonce, a hidden field describing the user interactions (keystrokes, mouse moves, touches, clicks, scrolls and filling time) and a signature checking all of them to Contact Form 7 and to the login forms. It is not the best anti-spam ever, but it is a very good trap for naive robots and it does not annoy your visitors with a captcha.', 'wp-website-basics' );
	}

	/**
	 * Settings fields.
	 *
	 * @return array
	 */
	public function get_fields() {
		return array(
			'protect_cf7'      => array(
				'label'   => __( 'Protect Contact Form 7 forms', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'protect_login'    => array(
				'label'       => __( 'Protect the login form', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'Robots posting directly to wp-login.php are rejected. JavaScript is required to log in when this option is active.', 'wp-website-basics' ),
			),
			'protect_register' => array(
				'label'   => __( 'Protect the registration and lost password forms', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 0,
			),
			'min_time'         => array(
				'label'       => __( 'Minimum filling time (seconds)', 'wp-website-basics' ),
				'type'        => 'number',
				'default'     => 3,
				'min'         => 0,
				'max'         => 600,
				'description' => __( 'A form submitted faster than this is considered as spam.', 'wp-website-basics' ),
			),
			'min_events'       => array(
				'label'   => __( 'Minimum number of interactions', 'wp-website-basics' ),
				'type'    => 'number',
				'default' => 3,
				'min'     => 0,
				'max'     => 500,
			),
			'check_nonce'      => array(
				'label'       => __( 'Check the nonce', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Disable this option if your pages are cached for more than 24 hours, the nonce would be expired.', 'wp-website-basics' ),
			),
			'error_message'    => array(
				'label'   => __( 'Error message', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => __( 'Your submission looks automated. Please try again.', 'wp-website-basics' ),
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
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		if ( $this->get_setting( 'protect_cf7' ) ) {
			add_filter( 'wpcf7_form_elements', array( $this, 'append_fields_to_cf7' ) );
			add_filter( 'wpcf7_spam', array( $this, 'check_cf7' ), 10, 2 );
		}

		if ( $this->get_setting( 'protect_login' ) ) {
			add_action( 'login_form', array( $this, 'print_fields' ) );
			add_filter( 'authenticate', array( $this, 'check_login' ), 30, 3 );
		}

		if ( $this->get_setting( 'protect_register' ) ) {
			add_action( 'register_form', array( $this, 'print_fields' ) );
			add_action( 'lostpassword_form', array( $this, 'print_fields' ) );
			add_filter( 'registration_errors', array( $this, 'check_registration' ) );
			add_action( 'lostpassword_post', array( $this, 'check_lost_password' ) );
		}
	}

	/**
	 * Register the behaviour recorder, enqueued only where a protected form is
	 * printed.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_script( 'wwb-spam-trap', WWB_URL . 'assets/js/spam-trap.js', array(), WWB_VERSION, true );
	}

	/**
	 * Enqueue the behaviour recorder.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! wp_script_is( 'wwb-spam-trap', 'registered' ) ) {
			$this->register_assets();
		}

		wp_enqueue_script( 'wwb-spam-trap' );
	}

	/**
	 * Build the trap fields markup.
	 *
	 * @return string
	 */
	public function get_fields_markup() {
		$this->enqueue_assets();

		$html  = '<div class="wwb-trap" aria-hidden="true" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden">';
		$html .= '<label>' . esc_html__( 'Leave this field empty', 'wp-website-basics' );
		$html .= '<input type="text" name="wwb_hp" value="" tabindex="-1" autocomplete="off" /></label>';
		$html .= '</div>';
		$html .= '<input type="hidden" name="wwb_token" value="' . esc_attr( wp_create_nonce( self::NONCE_ACTION ) ) . '" />';
		$html .= '<input type="hidden" name="wwb_behaviour" value="" />';
		$html .= '<input type="hidden" name="wwb_signature" value="" />';

		return $html;
	}

	/**
	 * Print the trap fields.
	 *
	 * @return void
	 */
	public function print_fields() {
		echo $this->get_fields_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Append the trap fields to a Contact Form 7 form.
	 *
	 * @param string $elements Form elements markup.
	 * @return string
	 */
	public function append_fields_to_cf7( $elements ) {
		return $elements . $this->get_fields_markup();
	}

	/**
	 * Flag suspicious Contact Form 7 submissions as spam.
	 *
	 * @param bool  $spam       Current spam state.
	 * @param mixed $submission Submission instance (unused).
	 * @return bool
	 */
	public function check_cf7( $spam, $submission = null ) {
		unset( $submission );

		if ( $spam ) {
			return $spam;
		}

		return is_wp_error( $this->validate_request() );
	}

	/**
	 * Reject automated login attempts.
	 *
	 * @param null|WP_User|WP_Error $user     Authenticated user.
	 * @param string                $username Submitted login.
	 * @param string                $password Submitted password.
	 * @return null|WP_User|WP_Error
	 */
	public function check_login( $user, $username, $password ) {
		unset( $password );

		if ( is_wp_error( $user ) || '' === $username || ! $this->is_form_post() ) {
			return $user;
		}

		$error = $this->validate_request();

		return is_wp_error( $error ) ? $error : $user;
	}

	/**
	 * Reject automated registrations.
	 *
	 * @param WP_Error $errors Registration errors.
	 * @return WP_Error
	 */
	public function check_registration( $errors ) {
		if ( ! $this->is_form_post() ) {
			return $errors;
		}

		$error = $this->validate_request();

		if ( is_wp_error( $error ) ) {
			$errors->add( 'wwb_spam_trap', $error->get_error_message() );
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
		if ( ! $this->is_form_post() || ! is_wp_error( $errors ) ) {
			return;
		}

		$error = $this->validate_request();

		if ( is_wp_error( $error ) ) {
			$errors->add( 'wwb_spam_trap', $error->get_error_message() );
		}
	}

	/**
	 * Whether the current request is a regular form post.
	 *
	 * @return bool
	 */
	protected function is_form_post() {
		if ( ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_cron() ) {
			return false;
		}

		return isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) );
	}

	/**
	 * Validate the trap fields of the current request.
	 *
	 * @return true|WP_Error
	 */
	public function validate_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is one of the checks performed here.
		$honeypot  = isset( $_POST['wwb_hp'] ) ? trim( (string) wp_unslash( $_POST['wwb_hp'] ) ) : '';
		$token     = isset( $_POST['wwb_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wwb_token'] ) ) : '';
		$behaviour = isset( $_POST['wwb_behaviour'] ) ? (string) wp_unslash( $_POST['wwb_behaviour'] ) : '';
		$signature = isset( $_POST['wwb_signature'] ) ? sanitize_text_field( wp_unslash( $_POST['wwb_signature'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$result = $this->validate( $honeypot, $token, $behaviour, $signature );

		/**
		 * Filters the spam trap result.
		 *
		 * @param true|WP_Error $result Validation result.
		 */
		return apply_filters( 'wwb_spam_trap_result', $result );
	}

	/**
	 * Validate a set of trap values.
	 *
	 * @param string $honeypot  Honeypot value, must stay empty.
	 * @param string $token     Nonce value.
	 * @param string $behaviour JSON encoded interactions.
	 * @param string $signature Checksum of the token and the behaviour.
	 * @return true|WP_Error
	 */
	public function validate( $honeypot, $token, $behaviour, $signature ) {
		$message = (string) $this->get_setting( 'error_message' );

		if ( '' !== $honeypot ) {
			return new WP_Error( 'wwb_trap_honeypot', $message );
		}

		if ( '' === $token || '' === $behaviour || '' === $signature ) {
			return new WP_Error( 'wwb_trap_missing', $message );
		}

		if ( $this->get_setting( 'check_nonce' ) && ! wp_verify_nonce( $token, self::NONCE_ACTION ) ) {
			return new WP_Error( 'wwb_trap_nonce', $message );
		}

		if ( ! hash_equals( self::checksum( $token . '|' . $behaviour ), $signature ) ) {
			return new WP_Error( 'wwb_trap_signature', $message );
		}

		$data = json_decode( $behaviour, true );

		if ( ! is_array( $data ) ) {
			return new WP_Error( 'wwb_trap_behaviour', $message );
		}

		$elapsed = isset( $data['elapsed'] ) ? (int) $data['elapsed'] : 0;
		$total   = isset( $data['total'] ) ? (int) $data['total'] : 0;

		if ( $elapsed < ( (int) $this->get_setting( 'min_time' ) * 1000 ) ) {
			return new WP_Error( 'wwb_trap_speed', $message );
		}

		if ( $total < (int) $this->get_setting( 'min_events' ) ) {
			return new WP_Error( 'wwb_trap_interactions', $message );
		}

		return true;
	}

	/**
	 * FNV-1a 32 bits checksum, also implemented in assets/js/spam-trap.js.
	 *
	 * @param string $payload Payload to hash.
	 * @return string Hexadecimal checksum.
	 */
	public static function checksum( $payload ) {
		$hash   = 0x811c9dc5;
		$length = strlen( $payload );

		for ( $i = 0; $i < $length; $i++ ) {
			$hash ^= ord( $payload[ $i ] );
			$hash  = ( $hash * 0x01000193 ) & 0xffffffff;
		}

		return sprintf( '%08x', $hash );
	}
}
