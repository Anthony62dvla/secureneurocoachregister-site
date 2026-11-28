<?php
/**
 * Daily job: emails reviewers about DBS re-checks that are overdue or due
 * within 30 days, and optionally hides overdue coaches from the register.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Cron {

	public static function init() {
		add_action( 'ncr_daily_check', array( __CLASS__, 'run' ) );
	}

	public static function run() {
		$today = current_time( 'Y-m-d' );
		$soon  = gmdate( 'Y-m-d', strtotime( $today . ' +30 days' ) );
		$base  = array(
			'post_type'      => NCR_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		$overdue = get_posts(
			$base + array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_ncr_status', 'value' => 'approved' ),
					array( 'key' => '_ncr_recheck_due', 'value' => $today, 'compare' => '<', 'type' => 'DATE' ),
				),
			)
		);
		$due_soon = get_posts(
			$base + array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array( 'key' => '_ncr_status', 'value' => 'approved' ),
					array( 'key' => '_ncr_recheck_due', 'value' => array( $today, $soon ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
				),
			)
		);

		if ( $overdue && NCR_Settings::get( 'auto_hide_overdue' ) ) {
			foreach ( $overdue as $id ) {
				ncr_update_meta( $id, 'status', 'suspended' );
				wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				NCR_Admin::log( $id, 'Hidden automatically: DBS re-check overdue' );
			}
		}

		// Only send the digest on Mondays unless something is overdue, to avoid daily noise.
		if ( $overdue || ( $due_soon && '1' === current_time( 'N' ) ) ) {
			NCR_Emails::digest( $overdue, $due_soon );
		}
	}
}
