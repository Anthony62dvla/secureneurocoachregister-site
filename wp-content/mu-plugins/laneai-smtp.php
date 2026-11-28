<?php
/**
 * Plugin Name: LaneAI SMTP
 * Description: Sends WordPress email through SMTP using environment variables set in Coolify.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
add_action( 'phpmailer_init', function ( $mailer ) {
	$host = getenv( 'SMTP_HOST' );
	$user = getenv( 'SMTP_USER' );
	if ( ! $host || ! $user ) {
		return; // Not configured: leave WordPress defaults.
	}
	$port               = (int) ( getenv( 'SMTP_PORT' ) ?: 465 );
	$mailer->isSMTP();
	$mailer->Host       = $host;
	$mailer->Port       = $port;
	$mailer->SMTPAuth   = true;
	$mailer->Username   = $user;
	$mailer->Password   = (string) getenv( 'SMTP_PASS' );
	$mailer->SMTPSecure = 465 === $port ? 'ssl' : 'tls';
	$from               = getenv( 'SMTP_FROM' ) ?: $user;
	$mailer->setFrom( $from, getenv( 'SMTP_FROM_NAME' ) ?: get_bloginfo( 'name' ), false );
} );
