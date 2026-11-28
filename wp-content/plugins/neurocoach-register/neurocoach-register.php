<?php
/**
 * Plugin Name:       Neurocoach Register
 * Description:       A public register of certified, DBS-checked Neurocoaches. Includes an application form, an admin review queue with verification checks, a searchable public register, and a DBS application referral for applicants who do not yet hold a certificate.
 * Version:           1.2.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Secure NeuroCoach Register
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       neurocoach-register
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NCR_VERSION', '1.2.0' );
define( 'NCR_FILE', __FILE__ );
define( 'NCR_DIR', plugin_dir_path( __FILE__ ) );
define( 'NCR_URL', plugin_dir_url( __FILE__ ) );
define( 'NCR_CPT', 'ncr_coach' );
define( 'NCR_CAP', 'ncr_review_applications' );

require_once NCR_DIR . 'includes/helpers.php';
require_once NCR_DIR . 'includes/class-ncr-post-type.php';
require_once NCR_DIR . 'includes/class-ncr-settings.php';
require_once NCR_DIR . 'includes/class-ncr-files.php';
require_once NCR_DIR . 'includes/class-ncr-emails.php';
require_once NCR_DIR . 'includes/class-ncr-form.php';
require_once NCR_DIR . 'includes/class-ncr-admin.php';
require_once NCR_DIR . 'includes/class-ncr-public.php';
require_once NCR_DIR . 'includes/class-ncr-privacy.php';
require_once NCR_DIR . 'includes/class-ncr-cron.php';
require_once NCR_DIR . 'includes/class-ncr-layout.php';

NCR_Post_Type::init();
NCR_Settings::init();
NCR_Files::init();
NCR_Form::init();
NCR_Admin::init();
NCR_Public::init();
NCR_Privacy::init();
NCR_Cron::init();
NCR_Layout::init();

register_activation_hook( __FILE__, 'ncr_activate' );
register_deactivation_hook( __FILE__, 'ncr_deactivate' );

/**
 * Activation: capabilities, reviewer role, private upload folder, default pages, cron.
 */
function ncr_activate() {
	NCR_Post_Type::register();
	flush_rewrite_rules();

	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( NCR_CAP );
	}
	add_role(
		'ncr_reviewer',
		__( 'Register Reviewer', 'neurocoach-register' ),
		array(
			'read'  => true,
			NCR_CAP => true,
		)
	);

	NCR_Files::ensure_private_dir();

	$settings = NCR_Settings::get();
	$pages    = array(
		'landing_page'  => array( __( 'Secure NeuroCoach Register', 'neurocoach-register' ), '[neurocoach_landing]' ),
		'register_page' => array( __( 'Search the Register', 'neurocoach-register' ), '[neurocoach_register]' ),
		'apply_page'    => array( __( 'Apply to Join the Register', 'neurocoach-register' ), '[neurocoach_apply]' ),
		'guide_page'    => array( __( 'Welcome to ASCRP', 'neurocoach-register' ), '[neurocoach_welcome_guide]' ),
	);
	foreach ( $pages as $key => $page ) {
		if ( ! empty( $settings[ $key ] ) && get_post( $settings[ $key ] ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_title'   => $page[0],
				'post_content' => '<!-- wp:shortcode -->' . $page[1] . '<!-- /wp:shortcode -->',
				'post_status'  => 'publish',
				'post_type'    => 'page',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$settings[ $key ] = $id;
		}
	}
	update_option( NCR_Settings::OPTION, $settings );

	// On a site that only exists for the register, make the landing page the home page.
	if ( 'posts' === get_option( 'show_on_front' ) && ! empty( $settings['landing_page'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $settings['landing_page'] );
	}

	if ( ! wp_next_scheduled( 'ncr_daily_check' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ncr_daily_check' );
	}
}

function ncr_deactivate() {
	wp_clear_scheduled_hook( 'ncr_daily_check' );
	flush_rewrite_rules();
}
