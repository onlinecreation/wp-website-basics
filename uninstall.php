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
	'wwb_bot_filter',
	'wwb_spam_trap',
	'wwb_opcache',
	'wwb_smtp',
	'wwb_media',
	'wwb_updates',
	'wwb_logo_showcase_used',
	'wwb_smtp_archive_used',
);

foreach ( $wwb_options as $wwb_option ) {
	delete_option( $wwb_option );
}

delete_site_transient( 'wwb_update_release_stable' );
delete_site_transient( 'wwb_update_release_beta' );
wp_clear_scheduled_hook( 'wwb_cleanup_email_archive' );
wp_clear_scheduled_hook( 'wwb_bot_filter_purge' );

// Single-use keys of the bot filter, when they were stored as files.
$wwb_uploads  = wp_upload_dir( null, false );
$wwb_keys_dir = trailingslashit( $wwb_uploads['basedir'] ) . 'wwb-bot-filter';

if ( is_dir( $wwb_keys_dir ) ) {
	foreach ( (array) scandir( $wwb_keys_dir ) as $wwb_file ) {
		if ( is_file( $wwb_keys_dir . '/' . $wwb_file ) ) {
			wp_delete_file( $wwb_keys_dir . '/' . $wwb_file );
		}
	}

	@rmdir( $wwb_keys_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
}
