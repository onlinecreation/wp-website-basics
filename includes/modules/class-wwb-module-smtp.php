<?php
/**
 * Module: SMTP replacement of the PHP mail() function, with an email archive.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Smtp.
 */
class WWB_Module_Smtp extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'smtp';

	/**
	 * Archive post type.
	 *
	 * @var string
	 */
	const POST_TYPE = 'wwb_email_log';

	/**
	 * Cron hook used to prune the archive.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'wwb_cleanup_email_archive';

	/**
	 * Maximum number of archived emails deleted per cleanup batch.
	 *
	 * @var int
	 */
	const CLEANUP_BATCH = 200;

	/**
	 * Option flagging that emails have already been archived.
	 *
	 * @var string
	 */
	const USED_OPTION = 'wwb_smtp_archive_used';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'SMTP', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Send the WordPress emails through your own SMTP server instead of the PHP mail() function, which improves deliverability, and optionally keep a copy of every message as a private post type.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-email-alt';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'server'  => array(
				'title' => __( 'Server', 'wp-website-basics' ),
			),
			'auth'    => array(
				'title' => __( 'Authentication', 'wp-website-basics' ),
			),
			'sender'  => array(
				'title' => __( 'Sender', 'wp-website-basics' ),
			),
			'archive' => array(
				'title' => __( 'Archive', 'wp-website-basics' ),
			),
			'debug'   => array(
				'title' => __( 'Troubleshooting', 'wp-website-basics' ),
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
			'host'         => array(
				'section' => 'server',
				'label'   => __( 'SMTP host', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => '',
			),
			'port'         => array(
				'section' => 'server',
				'label'   => __( 'Port', 'wp-website-basics' ),
				'type'    => 'number',
				'default' => 587,
				'min'     => 1,
				'max'     => 65535,
			),
			'encryption'   => array(
				'section' => 'server',
				'label'   => __( 'Security', 'wp-website-basics' ),
				'type'    => 'select',
				'default' => 'tls',
				'options' => array(
					'none' => __( 'None', 'wp-website-basics' ),
					'tls'  => __( 'STARTTLS', 'wp-website-basics' ),
					'ssl'  => __( 'SSL/TLS', 'wp-website-basics' ),
				),
			),
			'auth'         => array(
				'section' => 'auth',
				'label'   => __( 'Authentication', 'wp-website-basics' ),
				'type'    => 'select',
				'default' => 'login',
				'options' => array(
					'none'  => __( 'None', 'wp-website-basics' ),
					'login' => 'LOGIN',
					'plain' => 'PLAIN',
					'cram-md5'  => 'CRAM-MD5',
				),
			),
			'username'     => array(
				'section' => 'auth',
				'label'   => __( 'Username', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => '',
			),
			'password'     => array(
				'section'     => 'auth',
				'label'       => __( 'Password', 'wp-website-basics' ),
				'type'        => 'password',
				'default'     => '',
				'description' => $this->get_password_description(),
			),
			'from_email'   => array(
				'section' => 'sender',
				'label'   => __( 'From address', 'wp-website-basics' ),
				'type'    => 'email',
				'default' => '',
			),
			'from_name'    => array(
				'section' => 'sender',
				'label'   => __( 'From name', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => '',
			),
			'force_from'   => array(
				'section'     => 'sender',
				'label'       => __( 'Force the from address', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Override the sender chosen by the other plugins, which is often required by SMTP providers.', 'wp-website-basics' ),
			),
			'archive'      => array(
				'section'     => 'archive',
				'label'       => __( 'Archive the sent emails', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'Every message is stored as a private "Emails" post, together with its sending status.', 'wp-website-basics' ),
			),
			'archive_roles' => array(
				'section'     => 'archive',
				'depends'     => 'archive',
				'label'       => __( 'Roles allowed to read the archive', 'wp-website-basics' ),
				'type'        => 'multiselect',
				'default'     => array(),
				'options'     => array_map( 'translate_user_role', wp_roles()->get_names() ),
				'description' => __( 'Selected roles can read all archived emails. Users who can manage settings always have access and can also delete emails.', 'wp-website-basics' ),
			),
			'archive_days' => array(
				'section'     => 'archive',
				'depends'     => 'archive',
				'label'       => __( 'Archive retention (days)', 'wp-website-basics' ),
				'type'        => 'number',
				'default'     => 30,
				'min'         => 0,
				'max'         => 3650,
				'description' => __( '0 keeps the archive forever.', 'wp-website-basics' ),
			),
			'archive_body' => array(
				'section'     => 'archive',
				'depends'     => 'archive',
				'label'       => __( 'Archive the message body', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 1,
				'description' => __( 'Also keeps the original MIME source of successful sends, including any encoded attachments.', 'wp-website-basics' ),
			),
			'debug'        => array(
				'section'     => 'debug',
				'label'       => __( 'Log the SMTP dialog', 'wp-website-basics' ),
				'type'        => 'checkbox',
				'default'     => 0,
				'description' => __( 'Writes the SMTP conversation in the WordPress debug log, useful to troubleshoot a connection.', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Description of the password field, warning when OpenSSL is missing.
	 *
	 * @return string
	 */
	protected function get_password_description() {
		$description = __( 'Stored encrypted with your WordPress salts. Leave empty to keep the current password. It can also be defined with the WWB_SMTP_PASSWORD constant in wp-config.php.', 'wp-website-basics' );

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			$description = __( 'OpenSSL is not available on this server, the password would be stored in clear text in the database: define it with the WWB_SMTP_PASSWORD constant in wp-config.php instead.', 'wp-website-basics' );
		}

		return $description;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'phpmailer_init', array( $this, 'configure_mailer' ) );

		if ( $this->get_setting( 'force_from' ) ) {
			add_filter( 'wp_mail_from', array( $this, 'filter_from_email' ), 99 );
			add_filter( 'wp_mail_from_name', array( $this, 'filter_from_name' ), 99 );
		}

		if ( $this->get_setting( 'archive' ) ) {
			add_action( 'wp_mail_succeeded', array( $this, 'archive_success' ), 0 );
			add_action( 'wp_mail_failed', array( $this, 'archive_failure' ), 0 );
			add_action( 'admin_init', array( $this, 'schedule_cleanup' ) );
			add_action( self::CRON_HOOK, array( $this, 'cleanup_archive' ) );
		}

		add_action( 'wwb_after_settings_form_smtp', array( $this, 'render_test_tool' ) );
		add_action( 'admin_post_wwb_send_test_email', array( $this, 'send_test_email' ) );
	}

	/**
	 * Keep the archive post type registered even when the module or the archive
	 * option is disabled, so that the already archived emails stay reachable.
	 *
	 * @return void
	 */
	public function always_boot() {
		if ( ! $this->get_setting( 'archive' ) && ! get_option( self::USED_OPTION ) ) {
			return;
		}

		add_action( 'init', array( $this, 'register_post_type' ) );

		if ( is_admin() ) {
			new WWB_Email_Archive( $this );
		}
	}

	/**
	 * SMTP password, from the constant when defined.
	 *
	 * @return string
	 */
	public function get_password() {
		if ( defined( 'WWB_SMTP_PASSWORD' ) && WWB_SMTP_PASSWORD ) {
			return (string) WWB_SMTP_PASSWORD;
		}

		return WWB_Crypto::decrypt( $this->get_setting( 'password' ) );
	}

	/**
	 * Reject plaintext SMTP passwords when OpenSSL is unavailable.
	 *
	 * @param array $input Raw values.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		if ( ! empty( $input['password'] ) && ! function_exists( 'openssl_encrypt' ) ) {
			add_settings_error(
				'wwb_group_smtp',
				'wwb_smtp_password_no_openssl',
				__( 'OpenSSL is not available on this server. Define the SMTP password with the WWB_SMTP_PASSWORD constant in wp-config.php instead.', 'wp-website-basics' ),
				'error'
			);

			$current = $this->get_settings();
			$input['password'] = isset( $current['password'] ) ? $current['password'] : '';
		}

		return parent::sanitize( $input );
	}

	/**
	 * Configure PHPMailer to use the SMTP server.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer instance.
	 * @return void
	 */
	public function configure_mailer( $phpmailer ) {
		$host = trim( (string) $this->get_setting( 'host' ) );

		if ( '' === $host ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host    = $host; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$phpmailer->Port    = (int) $this->get_setting( 'port' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$encryption         = (string) $this->get_setting( 'encryption' );
		$phpmailer->SMTPSecure = 'none' === $encryption ? '' : $encryption; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$phpmailer->SMTPAutoTLS = 'none' !== $encryption; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$auth = (string) $this->get_setting( 'auth' );

		if ( 'none' === $auth ) {
			$phpmailer->SMTPAuth = false; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		} else {
			$phpmailer->SMTPAuth  = true; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$phpmailer->AuthType  = strtoupper( $auth ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$phpmailer->Username  = (string) $this->get_setting( 'username' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$phpmailer->Password  = $this->get_password(); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}

		if ( $this->get_setting( 'debug' ) ) {
			$phpmailer->SMTPDebug = 2; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$phpmailer->Debugoutput = 'error_log'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
	}

	/**
	 * Force the sender address.
	 *
	 * @param string $from Current sender.
	 * @return string
	 */
	public function filter_from_email( $from ) {
		$configured = sanitize_email( (string) $this->get_setting( 'from_email' ) );

		return is_email( $configured ) ? $configured : $from;
	}

	/**
	 * Force the sender name.
	 *
	 * @param string $name Current sender name.
	 * @return string
	 */
	public function filter_from_name( $name ) {
		$configured = trim( (string) $this->get_setting( 'from_name' ) );

		return '' === $configured ? $name : $configured;
	}

	/**
	 * Register storage for the archive. Admin access is through the dedicated archive screen.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => false,
				'delete_with_user'    => false,
				'supports'            => false,
				'capability_type'     => 'wwb_email_log',
				'capabilities'        => array(
					'edit_post'     => 'do_not_allow',
					'read_post'     => 'do_not_allow',
					'delete_post'   => 'do_not_allow',
					'edit_posts'    => 'do_not_allow',
					'create_posts'  => 'do_not_allow',
					'publish_posts' => 'do_not_allow',
				),
				'map_meta_cap'        => false,
			)
		);
	}

	/**
	 * Archive the message accepted by the configured mail transport.
	 *
	 * @param array $args WordPress mail data.
	 * @return void
	 */
	public function archive_success( $args ) {
		global $phpmailer;

		if ( ! $phpmailer instanceof \PHPMailer\PHPMailer\PHPMailer ) {
			$this->archive_email( $args, 'sent' );
			return;
		}

		$source  = $phpmailer->getSentMIMEMessage();
		$headers = preg_split( '/\r?\n\r?\n/', $source, 2 );
		$to      = array();

		foreach ( $phpmailer->getToAddresses() as list( $email, $name ) ) {
			$to[] = $this->format_address( $email, $name );
		}

		$args['to']           = $to;
		$args['subject']      = $phpmailer->Subject;
		$args['message']      = $phpmailer->Body;
		$args['from']         = $this->format_address( $phpmailer->From, $phpmailer->FromName );
		$args['content_type'] = $phpmailer->ContentType;
		$args['headers']      = $headers[0];
		$args['source']       = $source;
		$this->archive_email( $args, 'sent' );
	}

	/**
	 * Archive an unsuccessful send using the data WordPress provides for that attempt.
	 *
	 * @param WP_Error $error Mail error.
	 * @return void
	 */
	public function archive_failure( $error ) {
		$args = $error->get_error_data();

		if ( is_array( $args ) && isset( $args['to'], $args['subject'] ) ) {
			$args['error'] = $error->get_error_message();
			$this->archive_email( $args, 'failed' );
		}
	}

	/**
	 * Store one archive entry and its message metadata.
	 *
	 * @param array  $args   Mail data.
	 * @param string $status Transport result.
	 * @return void
	 */
	protected function archive_email( $args, $status ) {
		$to           = implode( ', ', (array) ( $args['to'] ?? array() ) );
		$subject      = (string) ( $args['subject'] ?? '' );
		$archive_body = $this->get_setting( 'archive_body' );
		$headers      = $args['headers'] ?? '';
		$from         = $args['from'] ?? '';

		if ( is_array( $headers ) ) {
			$lines = array();
			foreach ( $headers as $name => $value ) {
				$lines[] = is_string( $name ) ? $name . ': ' . $value : $value;
			}
			$headers = implode( "\r\n", $lines );
		}

		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => self::POST_TYPE,
					'post_status'  => 'private',
					'post_title'   => '' === $subject ? __( '(no subject)', 'wp-website-basics' ) : $subject,
					'post_content' => $archive_body ? (string) ( $args['message'] ?? '' ) : '',
					'meta_input'   => array(
						'_wwb_email_to'           => $to,
						'_wwb_email_from'         => $from,
						'_wwb_email_headers'      => $headers,
						'_wwb_email_content_type' => $args['content_type'] ?? '',
						'_wwb_email_status'       => $status,
						'_wwb_email_error'        => $args['error'] ?? '',
					),
				)
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return;
		}

		update_option( self::USED_OPTION, '1' );

		if ( $archive_body && ! empty( $args['source'] ) ) {
			// Store the MIME bytes intact, including non-UTF-8 transfer encodings.
			update_post_meta( $post_id, '_wwb_email_source', base64_encode( $args['source'] ) );
		}
	}

	/**
	 * Format a PHPMailer address for display.
	 *
	 * @param string $email Address.
	 * @param string $name  Display name.
	 * @return string
	 */
	protected function format_address( $email, $name ) {
		return '' === $name ? $email : $name . ' <' . $email . '>';
	}

	/**
	 * Make sure the cleanup event is scheduled.
	 *
	 * @return void
	 */
	public function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * Delete the archived emails older than the retention delay, in bounded
	 * batches: when a full batch has been processed, a single continuation
	 * event is scheduled so a large backlog keeps shrinking instead of
	 * falling further behind every day.
	 *
	 * @return void
	 */
	public function cleanup_archive() {
		$days = (int) $this->get_setting( 'archive_days' );

		if ( $days <= 0 ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => self::CLEANUP_BATCH,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'date_query'     => array(
					array( 'before' => $days . ' days ago' ),
				),
			)
		);

		foreach ( $posts as $post_id ) {
			wp_delete_post( $post_id, true );
		}

		if ( count( $posts ) >= self::CLEANUP_BATCH ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON_HOOK );
		}
	}

	/**
	 * Display the "send a test email" tool below the settings form.
	 *
	 * @return void
	 */
	public function render_test_tool() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$sent = isset( $_GET['wwb_test_email'] ) ? sanitize_key( wp_unslash( $_GET['wwb_test_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<section class="wwb-card" aria-labelledby="wwb-test-email-title">
			<header class="wwb-card__header">
				<h3 id="wwb-test-email-title"><?php esc_html_e( 'Send a test email', 'wp-website-basics' ); ?></h3>
				<p><?php esc_html_e( 'Save your settings first: the test uses the saved configuration.', 'wp-website-basics' ); ?></p>
			</header>
			<form class="wwb-tool" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<?php if ( 'sent' === $sent ) : ?>
					<div class="notice notice-success inline"><p><?php esc_html_e( 'Test email sent.', 'wp-website-basics' ); ?></p></div>
				<?php elseif ( 'failed' === $sent ) : ?>
					<div class="notice notice-error inline"><p><?php esc_html_e( 'The test email could not be sent, check your settings and your debug log.', 'wp-website-basics' ); ?></p></div>
				<?php endif; ?>
				<input type="hidden" name="action" value="wwb_send_test_email" />
				<?php wp_nonce_field( 'wwb_send_test_email' ); ?>
				<div class="wwb-field">
					<label class="wwb-field__label" for="wwb-test-email"><?php esc_html_e( 'Recipient', 'wp-website-basics' ); ?></label>
					<input type="email" class="regular-text" id="wwb-test-email" name="wwb_test_recipient" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required />
				</div>
				<?php submit_button( __( 'Send the test email', 'wp-website-basics' ), 'secondary', 'submit', false ); ?>
			</form>
		</section>
		<?php
	}

	/**
	 * Send the test email.
	 *
	 * @return void
	 */
	public function send_test_email() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to send a test email.', 'wp-website-basics' ), 403 );
		}

		check_admin_referer( 'wwb_send_test_email' );

		$recipient = isset( $_POST['wwb_test_recipient'] ) ? sanitize_email( wp_unslash( $_POST['wwb_test_recipient'] ) ) : '';
		$sent      = false;

		if ( is_email( $recipient ) ) {
			$sent = wp_mail(
				$recipient,
				__( 'Test email from your website', 'wp-website-basics' ),
				__( 'This test email confirms that your SMTP settings are working.', 'wp-website-basics' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'           => WWB_Settings::PAGE,
					'tab'            => $this->get_id(),
					'wwb_test_email' => $sent ? 'sent' : 'failed',
				),
				admin_url( 'options-general.php' )
			)
		);
		exit;
	}
}
