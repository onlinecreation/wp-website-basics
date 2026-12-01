<?php
/**
 * Module: email encryption.
 *
 * Email addresses are reversed and replaced by random katakana characters on the
 * server, then restored by JavaScript with a mailto link and a copy button.
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Module_Email_Encryption.
 */
class WWB_Module_Email_Encryption extends WWB_Module {

	/**
	 * Module id.
	 *
	 * @var string
	 */
	protected $id = 'email_encryption';

	/**
	 * Katakana alphabet: 64 characters, each nibble (0-15) can be written with
	 * four different characters, which is where the randomness comes from.
	 *
	 * @var string
	 */
	const ALPHABET = 'アイウエオカキクケコサシスセソタチツテトナニヌネノハヒフヘホマミムメモヤユヨラリルレロワヲンガギグゲゴザジズゼゾダヂヅデドバビブ';

	/**
	 * Email detection pattern.
	 *
	 * @var string
	 */
	const EMAIL_PATTERN = '[A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(?:\.[A-Za-z0-9\-]+)*\.[A-Za-z]{2,24}';

	/**
	 * Module title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Email encryption', 'wp-website-basics' );
	}

	/**
	 * Module description.
	 *
	 * @return string
	 */
	public function get_description() {
		return __( 'Every email address found in the page is reversed and replaced by random katakana characters before the page is sent. Visitors get the address back through JavaScript, with a mailto link and a one click copy button, while harvesting robots only read Japanese noise.', 'wp-website-basics' );
	}

	/**
	 * Settings tab icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'dashicons-hidden';
	}

	/**
	 * Settings sections.
	 *
	 * @return array
	 */
	public function get_sections() {
		return array(
			'encoding' => array(
				'title' => __( 'Encoding', 'wp-website-basics' ),
			),
			'link'     => array(
				'title' => __( 'Link and copy button', 'wp-website-basics' ),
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
			'scope'        => array(
				'section'     => 'encoding',
				'label'       => __( 'Scope', 'wp-website-basics' ),
				'type'        => 'select',
				'default'     => 'page',
				'options'     => array(
					'page'    => __( 'Whole page (recommended)', 'wp-website-basics' ),
					'content' => __( 'Post content, excerpts and widgets only', 'wp-website-basics' ),
				),
				'description' => __( 'The whole page mode buffers the front end output and protects addresses printed by the theme too.', 'wp-website-basics' ),
			),
			'placeholder'  => array(
				'section'     => 'encoding',
				'label'       => __( 'Placeholder', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Text displayed before JavaScript restores the address. Leave empty to display the katakana characters.', 'wp-website-basics' ),
			),
			'link_class'   => array(
				'section'     => 'link',
				'label'       => __( 'Link CSS classes', 'wp-website-basics' ),
				'type'        => 'text',
				'default'     => '',
				'description' => __( 'Extra classes added to the restored mailto links.', 'wp-website-basics' ),
			),
			'copy_button'  => array(
				'section' => 'link',
				'label'   => __( 'Add a copy button', 'wp-website-basics' ),
				'type'    => 'checkbox',
				'default' => 1,
			),
			'copy_label'   => array(
				'section' => 'link',
				'depends' => 'copy_button',
				'label'   => __( 'Copy button label', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => __( 'Copy', 'wp-website-basics' ),
			),
			'copied_label' => array(
				'section' => 'link',
				'depends' => 'copy_button',
				'label'   => __( 'Confirmation label', 'wp-website-basics' ),
				'type'    => 'text',
				'default' => __( 'Copied!', 'wp-website-basics' ),
			),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function boot() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		if ( 'page' === $this->get_setting( 'scope' ) ) {
			add_action( 'template_redirect', array( $this, 'start_buffer' ), 1 );
			return;
		}

		foreach ( array( 'the_content', 'the_excerpt', 'widget_text', 'comment_text', 'term_description' ) as $filter ) {
			add_filter( $filter, array( $this, 'obfuscate_html' ), 999 );
		}
	}

	/**
	 * Enqueue the front end script.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		wp_enqueue_style( 'wwb-email', WWB_URL . 'assets/css/email-encryption.css', array(), WWB_VERSION );
		wp_enqueue_script( 'wwb-email', WWB_URL . 'assets/js/email-encryption.js', array(), WWB_VERSION, true );
		wp_localize_script(
			'wwb-email',
			'wwbEmail',
			array(
				'alphabet'    => self::ALPHABET,
				'copyButton'  => (bool) $this->get_setting( 'copy_button' ),
				'copyLabel'   => (string) $this->get_setting( 'copy_label' ),
				'copiedLabel' => (string) $this->get_setting( 'copied_label' ),
				'linkClass'   => (string) $this->get_setting( 'link_class' ),
			)
		);
	}

	/**
	 * Start buffering the front end output.
	 *
	 * @return void
	 */
	public function start_buffer() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		ob_start( array( $this, 'obfuscate_document' ) );
	}

	/**
	 * Buffer callback.
	 *
	 * @param string $buffer Page output.
	 * @return string
	 */
	public function obfuscate_document( $buffer ) {
		if ( ! is_string( $buffer ) || false === stripos( $buffer, '</body>' ) ) {
			return $buffer;
		}

		return $this->obfuscate_html( $buffer );
	}

	/**
	 * Replace every email address of an HTML string.
	 *
	 * @param string $html HTML string.
	 * @return string
	 */
	public function obfuscate_html( $html ) {
		if ( ! is_string( $html ) || false === strpos( $html, '@' ) ) {
			return $html;
		}

		// Never touch scripts, styles, textareas or HTML comments.
		$chunks = preg_split(
			'#(<script\b[^>]*>.*?</script>|<style\b[^>]*>.*?</style>|<textarea\b[^>]*>.*?</textarea>|<!--.*?-->)#is',
			$html,
			-1,
			PREG_SPLIT_DELIM_CAPTURE
		);

		if ( ! is_array( $chunks ) ) {
			return $html;
		}

		foreach ( $chunks as $index => $chunk ) {
			if ( 1 === $index % 2 ) {
				continue;
			}

			$chunks[ $index ] = $this->obfuscate_chunk( $chunk );
		}

		return implode( '', $chunks );
	}

	/**
	 * Process a safe HTML chunk.
	 *
	 * @param string $chunk HTML chunk.
	 * @return string
	 */
	protected function obfuscate_chunk( $chunk ) {
		if ( false === strpos( $chunk, '@' ) ) {
			return $chunk;
		}

		// 1. Existing mailto links, replaced as a whole.
		$chunk = preg_replace_callback(
			'#(<a\b[^>]*?href=(["\'])\s*mailto:(' . self::EMAIL_PATTERN . ')([^"\']*)\2[^>]*>)(.*?)</a>#is',
			array( $this, 'replace_mailto_link' ),
			$chunk
		);

		// 2. Plain text addresses, ignoring the content of HTML tags.
		$parts = preg_split( '#(<[^>]+>)#', $chunk, -1, PREG_SPLIT_DELIM_CAPTURE );

		if ( ! is_array( $parts ) ) {
			return $chunk;
		}

		foreach ( $parts as $index => $part ) {
			if ( 1 === $index % 2 || false === strpos( $part, '@' ) ) {
				continue;
			}

			$parts[ $index ] = preg_replace_callback(
				'#' . self::EMAIL_PATTERN . '#',
				array( $this, 'replace_plain_email' ),
				$part
			);
		}

		return implode( '', $parts );
	}

	/**
	 * Callback replacing a mailto link.
	 *
	 * The mailto query string (subject, body, …) and the original attributes
	 * (class, rel, target, aria-*, …) travel with the placeholder so that the
	 * restored link keeps them.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	protected function replace_mailto_link( $matches ) {
		$email = $matches[3];
		$suffix = html_entity_decode( $matches[4], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$label = trim( $matches[5] );

		if ( preg_match( '#^' . self::EMAIL_PATTERN . '$#', wp_strip_all_tags( $label ) ) ) {
			$label = '';
		}

		return $this->render_placeholder(
			$email,
			$label,
			array(
				'href'       => $suffix,
				'attributes' => self::link_attributes( $matches[1], $matches[2] ),
			)
		);
	}

	/**
	 * Extract the attributes of a mailto opening tag, without its href.
	 *
	 * @param string $tag   Opening anchor tag.
	 * @param string $quote Quote character wrapping the href value.
	 * @return string
	 */
	protected static function link_attributes( $tag, $quote ) {
		$tag = preg_replace( '#^<a\b#i', '', $tag, 1 );
		$tag = preg_replace( '#\bhref=' . $quote . '.*?' . $quote . '#is', '', $tag, 1 );
		$tag = rtrim( $tag, "> \t\r\n/" );

		return trim( $tag );
	}

	/**
	 * Callback replacing a plain text address.
	 *
	 * @param array $matches Regex matches.
	 * @return string
	 */
	protected function replace_plain_email( $matches ) {
		return $this->render_placeholder( $matches[0], '' );
	}

	/**
	 * Build the markup replacing an email address.
	 *
	 * @param string $email  Email address.
	 * @param string $label  Optional visible label.
	 * @param array  $extras Optional extra data ('href' suffix, 'attributes' string).
	 * @return string
	 */
	public function render_placeholder( $email, $label = '', $extras = array() ) {
		$encoded     = self::encode( $email );
		$placeholder = (string) $this->get_setting( 'placeholder' );
		$visible     = '' === $placeholder ? $encoded : $placeholder;

		$attributes = array(
			'class'                => 'wwb-email',
			'data-wwb-email'       => $encoded,
			'data-wwb-label'       => '' === $label ? '' : self::encode( $label ),
			'data-wwb-href'        => empty( $extras['href'] ) ? '' : self::encode( $extras['href'] ),
			'data-wwb-attributes'  => empty( $extras['attributes'] ) ? '' : self::encode( $extras['attributes'] ),
		);

		$html = '<span';

		foreach ( $attributes as $name => $value ) {
			if ( '' === $value ) {
				continue;
			}

			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}

		return $html . '>' . esc_html( $visible ) . '</span>';
	}

	/**
	 * Reverse a string and encode it with random katakana characters.
	 *
	 * Each byte is written with two katakana characters: the character index
	 * modulo 16 gives the nibble value, so four different characters can encode
	 * the same nibble.
	 *
	 * @param string $text Text to encode.
	 * @return string
	 */
	public static function encode( $text ) {
		$alphabet = preg_split( '//u', self::ALPHABET, -1, PREG_SPLIT_NO_EMPTY );
		$reversed = strrev( (string) $text );
		$encoded  = '';
		$length   = strlen( $reversed );

		for ( $i = 0; $i < $length; $i++ ) {
			$byte = ord( $reversed[ $i ] );

			$encoded .= $alphabet[ ( wp_rand( 0, 3 ) * 16 ) + ( $byte >> 4 ) ];
			$encoded .= $alphabet[ ( wp_rand( 0, 3 ) * 16 ) + ( $byte & 15 ) ];
		}

		return $encoded;
	}

	/**
	 * Decode a string encoded by self::encode(). Mainly useful for tests.
	 *
	 * @param string $encoded Encoded string.
	 * @return string
	 */
	public static function decode( $encoded ) {
		$alphabet  = preg_split( '//u', self::ALPHABET, -1, PREG_SPLIT_NO_EMPTY );
		$positions = array_flip( $alphabet );
		$chars     = preg_split( '//u', (string) $encoded, -1, PREG_SPLIT_NO_EMPTY );
		$decoded   = '';

		for ( $i = 0, $count = count( $chars ); $i + 1 < $count; $i += 2 ) {
			if ( ! isset( $positions[ $chars[ $i ] ], $positions[ $chars[ $i + 1 ] ] ) ) {
				return '';
			}

			$high     = $positions[ $chars[ $i ] ] % 16;
			$low      = $positions[ $chars[ $i + 1 ] ] % 16;
			$decoded .= chr( ( $high << 4 ) + $low );
		}

		return strrev( $decoded );
	}
}
