<?php
/**
 * Uninstall routine: removes the plugin options.
 *
 * The Logos and the archived emails are kept, they are content.
 *
 * @package WP_Website_Basics
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wwb_options = array(
	'wwb_comments',
	'wwb_api',
	'wwb_email_encryption',
	'wwb_logo_showcase',
	'wwb_spam_trap',
	'wwb_opcache',
	'wwb_smtp',
	'wwb_media',
	'wwb_logo_showcase_used',
	'wwb_smtp_archive_used',
);

foreach ( $wwb_options as $wwb_option ) {
	delete_option( $wwb_option );
}

wp_clear_scheduled_hook( 'wwb_cleanup_email_archive' );
