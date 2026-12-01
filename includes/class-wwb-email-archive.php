<?php
/**
 * Read-only administration screens for SMTP email archives.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

class WWB_Email_Archive {

	const PAGE = 'wwb-email-archive';
	const READ = 'wwb_read_email_archive';
	const PER_PAGE = 30;

	/** @var WWB_Module_Smtp */
	protected $smtp;

	/** @var WP_Post|null */
	protected $email;

	public function __construct( $smtp ) {
		$this->smtp = $smtp;

		add_filter( 'map_meta_cap', array( $this, 'map_read_capability' ), 10, 3 );
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_wwb_delete_archived_email', array( $this, 'delete_email' ) );
	}

	public function map_read_capability( $caps, $cap, $user_id ) {
		if ( self::READ !== $cap ) {
			return $caps;
		}

		$user = get_userdata( $user_id );

		if ( $user && ( user_can( $user, 'manage_options' ) || array_intersect( $user->roles, (array) $this->smtp->get_setting( 'archive_roles' ) ) ) ) {
			return array( 'exist' );
		}

		return array( 'do_not_allow' );
	}

	public function add_menu() {
		$hook = add_menu_page(
			__( 'Emails', 'wp-website-basics' ),
			__( 'Emails', 'wp-website-basics' ),
			self::READ,
			self::PAGE,
			array( $this, 'render' ),
			'dashicons-email-alt',
			81
		);

		add_action( 'load-' . $hook, array( $this, 'load_page' ) );
		add_action( 'admin_enqueue_scripts', static function ( $current_hook ) use ( $hook ) {
			if ( $current_hook === $hook ) {
				wp_enqueue_style( 'wwb-email-archive', WWB_URL . 'assets/css/email-archive.css', array(), WWB_VERSION );
			}
		} );
	}

	public function load_page() {
		if ( ! current_user_can( self::READ ) ) {
			wp_die( esc_html__( 'You cannot read the email archive.', 'wp-website-basics' ), '', array( 'response' => 403 ) );
		}

		// The requested ID only selects a record after the archive capability check.
		$email_id = isset( $_GET['email'] ) ? absint( $_GET['email'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $email_id ) {
			$this->email = $this->get_email( $email_id );
		}
	}

	public function render() {
		if ( $this->email ) {
			$this->render_email( $this->email );
		} else {
			$this->render_list();
		}
	}

	protected function get_email( $id ) {
		$email = $id ? get_post( $id ) : null;

		if ( ! $email || WWB_Module_Smtp::POST_TYPE !== $email->post_type || 'private' !== $email->post_status ) {
			wp_die( esc_html__( 'Archived email not found.', 'wp-website-basics' ), '', array( 'response' => 404 ) );
		}

		return $email;
	}

	protected function render_list() {
		global $wpdb;

		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$url   = admin_url( 'admin.php?page=' . self::PAGE );
		$query = new WP_Query(
			array(
				'post_type'              => WWB_Module_Smtp::POST_TYPE,
				'post_status'            => 'private',
				'posts_per_page'         => self::PER_PAGE,
				'paged'                  => $paged,
				'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'update_post_meta_cache' => false,
			)
		);

		$recipients = array();
		if ( $query->posts ) {
			// Fetch only recipients here. The other metadata includes the full MIME messages.
			$ids          = wp_list_pluck( $query->posts, 'ID' );
			$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
			$recipients   = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ($placeholders)",
					array_merge( array( '_wwb_email_to' ), $ids )
				),
				OBJECT_K
			);
		}
		?>
		<div class="wrap wwb-email-archive">
			<h1><?php esc_html_e( 'Emails', 'wp-website-basics' ); ?></h1>
			<?php if ( ! empty( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Archived email deleted.', 'wp-website-basics' ); ?></p></div>
			<?php endif; ?>
			<table class="widefat striped wwb-email-list">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Subject', 'wp-website-basics' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Recipient', 'wp-website-basics' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Date', 'wp-website-basics' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $query->posts as $email ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( add_query_arg( 'email', $email->ID, $url ) ); ?>"><?php echo esc_html( $email->post_title ); ?></a></td>
							<td><?php echo esc_html( $recipients[ $email->ID ]->meta_value ?? '' ); ?></td>
							<td><?php echo esc_html( get_the_date( '', $email ) ); ?></td>
						</tr>
					<?php endforeach; ?>
					<?php if ( ! $query->posts ) : ?>
						<tr><td colspan="3"><?php esc_html_e( 'No email archived', 'wp-website-basics' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
			<?php
			$pagination = paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%', $url ),
					'format'  => '',
					'total'   => $query->max_num_pages,
					'current' => $paged,
				)
			);
			if ( $pagination ) :
				?>
				<nav class="wwb-email-pagination" aria-label="<?php esc_attr_e( 'Email archive pages', 'wp-website-basics' ); ?>">
					<?php echo wp_kses_post( $pagination ); ?>
				</nav>
			<?php endif; ?>
		</div>
		<?php
	}

	protected function render_email( $email ) {
		$id      = $email->ID;
		$from    = get_post_meta( $id, '_wwb_email_from', true );
		$to      = get_post_meta( $id, '_wwb_email_to', true );
		$headers = get_post_meta( $id, '_wwb_email_headers', true );
		$source  = get_post_meta( $id, '_wwb_email_source', true );
		$error   = get_post_meta( $id, '_wwb_email_error', true );
		$html    = 'text/html' === get_post_meta( $id, '_wwb_email_content_type', true );

		// The subject and the addressing fields are shown above the header panel.
		$headers = trim( preg_replace( '/^(?:From|To|Subject):[^\r\n]*(?:\r?\n[\t ][^\r\n]*)*(?:\r?\n|$)/mi', '', $headers ) );
		$source  = $source ? base64_decode( $source, true ) : '';
		?>
		<div class="wrap wwb-email-archive">
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>"><?php esc_html_e( 'Back to emails', 'wp-website-basics' ); ?></a></p>
			<h1><?php echo esc_html( $email->post_title ); ?></h1>
			<dl class="wwb-email-addresses">
				<dt><?php esc_html_e( 'Sender', 'wp-website-basics' ); ?></dt>
				<dd><?php echo esc_html( '' !== $from ? $from : __( 'Unavailable', 'wp-website-basics' ) ); ?></dd>
				<dt><?php esc_html_e( 'Recipient', 'wp-website-basics' ); ?></dt>
				<dd><?php echo esc_html( '' !== $to ? $to : __( 'Unavailable', 'wp-website-basics' ) ); ?></dd>
				<dt><?php esc_html_e( 'Date', 'wp-website-basics' ); ?></dt>
				<dd><?php echo esc_html( get_the_date( '', $email ) . ' ' . get_the_time( '', $email ) ); ?></dd>
			</dl>
			<?php if ( $error ) : ?>
				<p class="notice notice-error"><?php echo esc_html( $error ); ?></p>
			<?php endif; ?>

			<section class="wwb-email-body" aria-label="<?php esc_attr_e( 'Message body', 'wp-website-basics' ); ?>">
				<?php if ( '' === $email->post_content ) : ?>
					<p><?php esc_html_e( 'No message body was archived.', 'wp-website-basics' ); ?></p>
				<?php elseif ( $html ) : ?>
					<?php
					// Keep simple formatting without active content, links or remote resources.
					$tags = array_fill_keys( array( 'p', 'div', 'br', 'strong', 'b', 'em', 'i', 'h1', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'pre', 'code', 'hr' ), array() );
					echo wp_kses( $email->post_content, $tags );
					?>
				<?php else : ?>
					<pre><?php echo esc_html( $email->post_content ); ?></pre>
				<?php endif; ?>
			</section>

			<section class="postbox wwb-email-headers" aria-labelledby="wwb-email-headers">
				<div class="postbox-header"><h2 id="wwb-email-headers"><?php esc_html_e( 'Other headers', 'wp-website-basics' ); ?></h2></div>
				<div class="inside">
					<?php if ( $headers ) : ?>
						<pre><?php echo esc_html( $headers ); ?></pre>
					<?php else : ?>
						<p><?php esc_html_e( 'No additional headers were archived.', 'wp-website-basics' ); ?></p>
					<?php endif; ?>
				</div>
			</section>

			<details class="wwb-email-source">
				<summary id="wwb-email-source"><?php esc_html_e( 'Raw message source', 'wp-website-basics' ); ?></summary>
				<?php if ( $source ) : ?>
					<textarea rows="14" class="large-text code" aria-labelledby="wwb-email-source" readonly spellcheck="false"><?php echo esc_textarea( $source ); ?></textarea>
				<?php else : ?>
					<p><?php esc_html_e( 'No raw source was archived for this email.', 'wp-website-basics' ); ?></p>
				<?php endif; ?>
			</details>

			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<form class="wwb-email-delete" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wwb_delete_archived_email" />
					<input type="hidden" name="email_id" value="<?php echo esc_attr( $id ); ?>" />
					<?php wp_nonce_field( 'wwb_delete_archived_email_' . $id ); ?>
					<button class="button button-link-delete" type="submit"><?php esc_html_e( 'Delete permanently', 'wp-website-basics' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public function delete_email() {
		if ( ! current_user_can( 'manage_options' ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'You cannot delete archived emails.', 'wp-website-basics' ), '', array( 'response' => 403 ) );
		}

		$id = isset( $_POST['email_id'] ) ? absint( $_POST['email_id'] ) : 0;
		check_admin_referer( 'wwb_delete_archived_email_' . $id );
		$email = $this->get_email( $id );

		if ( ! wp_delete_post( $email->ID, true ) ) {
			wp_die( esc_html__( 'The archived email could not be deleted.', 'wp-website-basics' ), '', array( 'response' => 500 ) );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&deleted=1' ) );
		exit;
	}
}
