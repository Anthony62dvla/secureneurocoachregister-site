<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Coach records are only removed if NCR_DELETE_DATA_ON_UNINSTALL is true in wp-config.php,
 * so deleting the plugin by mistake does not wipe the register.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
wp_clear_scheduled_hook( 'ncr_daily_check' );
if ( ! defined( 'NCR_DELETE_DATA_ON_UNINSTALL' ) || ! NCR_DELETE_DATA_ON_UNINSTALL ) {
	return;
}
$ids = get_posts( array( 'post_type' => 'ncr_coach', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
foreach ( $ids as $id ) {
	wp_delete_post( $id, true );
}
$uploads = wp_upload_dir( null, false );
$dir     = defined( 'NCR_PRIVATE_DIR' ) && NCR_PRIVATE_DIR ? trailingslashit( NCR_PRIVATE_DIR ) : trailingslashit( $uploads['basedir'] ) . 'ncr-private/';
if ( is_dir( $dir ) ) {
	foreach ( (array) glob( $dir . '{,.}*', GLOB_BRACE ) as $file ) {
		if ( is_file( $file ) ) {
			unlink( $file );
		}
	}
	rmdir( $dir );
}
delete_option( 'ncr_settings' );
remove_role( 'ncr_reviewer' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'ncr_review_applications' );
}
