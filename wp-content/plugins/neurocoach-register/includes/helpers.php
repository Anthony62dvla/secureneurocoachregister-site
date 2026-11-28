<?php
/**
 * Shared helpers and field definitions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Application statuses. The WordPress post status follows from these:
 * only "approved" is published and visible on the public register.
 */
function ncr_statuses() {
	return array(
		'pending'      => __( 'Awaiting review', 'neurocoach-register' ),
		'awaiting_dbs' => __( 'Awaiting DBS', 'neurocoach-register' ),
		'approved'     => __( 'Approved (listed)', 'neurocoach-register' ),
		'rejected'     => __( 'Rejected', 'neurocoach-register' ),
		'suspended'    => __( 'Suspended (hidden)', 'neurocoach-register' ),
	);
}

function ncr_status_label( $status ) {
	$all = ncr_statuses();
	return isset( $all[ $status ] ) ? $all[ $status ] : $status;
}

function ncr_dbs_levels() {
	return array(
		'basic'             => __( 'Basic DBS', 'neurocoach-register' ),
		'standard'          => __( 'Standard DBS', 'neurocoach-register' ),
		'enhanced'          => __( 'Enhanced DBS', 'neurocoach-register' ),
		'enhanced_barred'   => __( 'Enhanced DBS with barred list check(s)', 'neurocoach-register' ),
	);
}

/** Numeric rank used to compare a DBS level against the minimum required. */
function ncr_dbs_level_rank( $level ) {
	$ranks = array(
		'basic'           => 1,
		'standard'        => 2,
		'enhanced'        => 3,
		'enhanced_barred' => 4,
	);
	return isset( $ranks[ $level ] ) ? $ranks[ $level ] : 0;
}

function ncr_availability_statuses() {
	return array(
		'accepting'     => __( 'Accepting new clients', 'neurocoach-register' ),
		'waitlist'      => __( 'Waiting list', 'neurocoach-register' ),
		'not_accepting' => __( 'Not currently accepting', 'neurocoach-register' ),
	);
}

function ncr_days() {
	return array(
		'mon' => __( 'Mon', 'neurocoach-register' ),
		'tue' => __( 'Tue', 'neurocoach-register' ),
		'wed' => __( 'Wed', 'neurocoach-register' ),
		'thu' => __( 'Thu', 'neurocoach-register' ),
		'fri' => __( 'Fri', 'neurocoach-register' ),
		'sat' => __( 'Sat', 'neurocoach-register' ),
		'sun' => __( 'Sun', 'neurocoach-register' ),
	);
}

function ncr_times_of_day() {
	return array(
		'morning'   => __( 'Mornings', 'neurocoach-register' ),
		'afternoon' => __( 'Afternoons', 'neurocoach-register' ),
		'evening'   => __( 'Evenings', 'neurocoach-register' ),
	);
}

function ncr_uk_regions() {
	return array(
		'East Midlands',
		'East of England',
		'London',
		'North East',
		'North West',
		'Northern Ireland',
		'Scotland',
		'South East',
		'South West',
		'Wales',
		'West Midlands',
		'Yorkshire and the Humber',
	);
}

/**
 * The verification checks a reviewer works through before approval.
 * Filterable so an organisation can add its own.
 */
function ncr_review_checks() {
	return apply_filters(
		'ncr_review_checks',
		array(
			'identity'       => __( 'Identity confirmed (name matches certificates)', 'neurocoach-register' ),
			'certification'  => __( 'Certification verified with the awarding body', 'neurocoach-register' ),
			'dbs_seen'       => __( 'DBS certificate seen and details match', 'neurocoach-register' ),
			'dbs_level'      => __( 'DBS level meets the register minimum', 'neurocoach-register' ),
			'dbs_status'     => __( 'DBS Update Service status check done, or certificate is recent enough', 'neurocoach-register' ),
			'cpd'            => __( 'CPD and supervision evidence reviewed', 'neurocoach-register' ),
			'bio_reviewed'   => __( 'Bio and profile reviewed for accuracy and suitability', 'neurocoach-register' ),
		)
	);
}

function ncr_meta( $post_id, $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_ncr_' . $key, true );
	return ( '' === $value || null === $value ) ? $default : $value;
}

function ncr_update_meta( $post_id, $key, $value ) {
	update_post_meta( $post_id, '_ncr_' . $key, $value );
}

/** Human readable reference, e.g. NCR-2026-000123. */
function ncr_make_reference( $post_id ) {
	return sprintf( 'NCR-%s-%06d', gmdate( 'Y' ), $post_id );
}

function ncr_format_date( $ymd ) {
	if ( empty( $ymd ) ) {
		return '';
	}
	$ts = strtotime( $ymd );
	return $ts ? date_i18n( get_option( 'date_format' ), $ts ) : '';
}

function ncr_word_count( $text ) {
	$text = trim( wp_strip_all_tags( (string) $text ) );
	return '' === $text ? 0 : count( preg_split( '/\s+/u', $text ) );
}

function ncr_page_url( $key ) {
	$id = (int) NCR_Settings::get( $key );
	return $id ? get_permalink( $id ) : home_url( '/' );
}

/** Builds the DBS provider link, filling the {ref} and {email} placeholders. */
function ncr_dbs_provider_url( $reference = '', $email = '' ) {
	$url = (string) NCR_Settings::get( 'dbs_provider_url' );
	if ( '' === $url ) {
		return '';
	}
	$url = str_replace(
		array( '{ref}', '{email}' ),
		array( rawurlencode( $reference ), rawurlencode( $email ) ),
		$url
	);
	/**
	 * Filter the DBS referral link, e.g. to sign it for an umbrella body's API.
	 */
	return apply_filters( 'ncr_dbs_provider_url', $url, $reference, $email );
}

/** Qualification levels on the English/Welsh/NI (RQF) and Scottish (SCQF) frameworks. */
function ncr_qualification_levels() {
	return apply_filters(
		'ncr_qualification_levels',
		array(
			'rqf3'  => __( 'RQF Level 3 / SCQF Level 6', 'neurocoach-register' ),
			'rqf4'  => __( 'RQF Level 4 / SCQF Level 7', 'neurocoach-register' ),
			'rqf5'  => __( 'RQF Level 5 / SCQF Level 8', 'neurocoach-register' ),
			'rqf6'  => __( 'RQF Level 6 / SCQF Level 9–10', 'neurocoach-register' ),
			'rqf7'  => __( 'RQF Level 7 / SCQF Level 11', 'neurocoach-register' ),
			'other' => __( 'Other or not on a framework', 'neurocoach-register' ),
		)
	);
}

function ncr_client_groups() {
	return apply_filters(
		'ncr_client_groups',
		array(
			'children'     => __( 'Children (under 11)', 'neurocoach-register' ),
			'young_people' => __( 'Young people (11–25)', 'neurocoach-register' ),
			'adults'       => __( 'Adults', 'neurocoach-register' ),
			'families'     => __( 'Parents and families', 'neurocoach-register' ),
			'education'    => __( 'Schools and colleges', 'neurocoach-register' ),
			'workplaces'   => __( 'Workplaces', 'neurocoach-register' ),
		)
	);
}

/** Looks up an approved coach by registration ID. Returns the post ID or 0. */
function ncr_find_by_reference( $reference ) {
	$reference = strtoupper( trim( preg_replace( '/\s+/', '', (string) $reference ) ) );
	if ( ! preg_match( '/^NCR-\d{4}-\d{1,8}$/', $reference ) ) {
		return 0;
	}
	// Accept IDs typed without leading zeros, e.g. NCR-2026-8.
	$parts     = explode( '-', $reference );
	$reference = sprintf( 'NCR-%s-%06d', $parts[1], (int) $parts[2] );
	$ids       = get_posts(
		array(
			'post_type'      => NCR_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_ncr_reference', 'value' => $reference ),
				array( 'key' => '_ncr_status', 'value' => 'approved' ),
			),
		)
	);
	return $ids ? (int) $ids[0] : 0;
}
