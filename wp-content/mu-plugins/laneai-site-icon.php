<?php
/**
 * Plugin Name: LaneAI Site Icon
 * Description: Register shield favicon, served from the image so it works without a theme or the Customizer.
 * A Site Icon chosen in Settings > General still takes priority.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function laneai_icon_url( $size ) {
	return content_url( 'mu-plugins/laneai-site-icon/icon-' . (int) $size . '.png' );
}

function laneai_icon_links() {
	if ( has_site_icon() ) {
		return;
	}
	echo '<link rel="icon" href="' . esc_url( laneai_icon_url( 32 ) ) . '" sizes="32x32" type="image/png">' . "\n";
	echo '<link rel="icon" href="' . esc_url( laneai_icon_url( 512 ) ) . '" sizes="512x512" type="image/png">' . "\n";
	echo '<link rel="apple-touch-icon" href="' . esc_url( laneai_icon_url( 180 ) ) . '">' . "\n";
}
add_action( 'wp_head', 'laneai_icon_links', 5 );
add_action( 'login_head', 'laneai_icon_links' );
add_action( 'admin_head', 'laneai_icon_links' );

// Browsers also ask for /favicon.ico directly; WordPress would otherwise send its own logo.
add_action( 'do_faviconico', function () {
	if ( has_site_icon() ) {
		return;
	}
	wp_safe_redirect( laneai_icon_url( 32 ), 301 );
	exit;
}, 5 );
