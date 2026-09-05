<?php
/**
 * Reversible encryption helper used to store sensitive settings (SMTP password).
 *
 * @package WP_Website_Basics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class WWB_Crypto.
 */
class WWB_Crypto {

	const PREFIX = 'wwbenc:';

	/**
	 * Encryption key derived from the WordPress salts.
	 *
	 * @return string
	 */
	protected static function key() {
		return hash( 'sha256', wp_salt( 'secure_auth' ), true );
	}

	/**
	 * Encrypt a value.
	 *
	 * @param string $value Plain value.
	 * @return string Encrypted value, or the plain value when OpenSSL is unavailable.
	 */
	public static function encrypt( $value ) {
		if ( '' === $value ) {
			return $value;
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return '';
		}

		$iv        = random_bytes( 16 );
		$encrypted = openssl_encrypt( $value, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv );

		if ( false === $encrypted ) {
			return '';
		}

		return self::PREFIX . base64_encode( $iv . $encrypted ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt a value previously encrypted by self::encrypt().
	 *
	 * @param string $value Stored value.
	 * @return string
	 */
	public static function decrypt( $value ) {
		if ( ! is_string( $value ) || 0 !== strpos( $value, self::PREFIX ) ) {
			return is_string( $value ) ? $value : '';
		}

		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw = base64_decode( substr( $value, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw || strlen( $raw ) <= 16 ) {
			return '';
		}

		$decrypted = openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );

		return false === $decrypted ? '' : $decrypted;
	}
}
