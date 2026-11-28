<?php
/**
 * GDPR support: suggested privacy policy text, and hooks into WordPress's
 * Export Personal Data and Erase Personal Data tools (Tools menu).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Privacy {

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
	}

	public static function policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<h2>' . __( 'Register of Neurocoaches', 'neurocoach-register' ) . '</h2>'
			. '<p>' . __( 'When you apply to join the register we collect your name, contact details, certification details and certificate, and your DBS certificate level, number and date of issue, plus a copy of the certificate. If you use the DBS Update Service we also collect your date of birth so that we can run a status check with your consent.', 'neurocoach-register' ) . '</p>'
			. '<p>' . __( 'We use this information to decide whether you meet the requirements of the register (lawful basis: your consent and our legitimate interest in operating a safe register). Criminal record information is processed under the conditions in Schedule 1 of the Data Protection Act 2018. Copies of DBS certificates are deleted as soon as a decision is made; we keep only the level, number, issue date, and the date and person who verified it.', 'neurocoach-register' ) . '</p>'
			. '<p>' . __( 'If you are approved, your name, photo, bio, town, region, postcode area, availability, certification and the fact that you are DBS checked are shown publicly. DBS certificate numbers and dates of birth are never published. Only named reviewers can see your private documents.', 'neurocoach-register' ) . '</p>'
			. '<p>' . __( 'If you ask us to apply for a DBS for you, you are sent to our referral partner, who processes your DBS application as a separate controller under their own privacy notice.', 'neurocoach-register' ) . '</p>'
			. '<p>' . __( 'You can ask for a copy of your data, or for it to be deleted, at any time. Deleting your data removes you from the register.', 'neurocoach-register' ) . '</p>';
		wp_add_privacy_policy_content( 'Neurocoach Register', wp_kses_post( $text ) );
	}

	public static function register_exporter( $exporters ) {
		$exporters['neurocoach-register'] = array(
			'exporter_friendly_name' => __( 'Neurocoach Register application', 'neurocoach-register' ),
			'callback'               => array( __CLASS__, 'export' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['neurocoach-register'] = array(
			'eraser_friendly_name' => __( 'Neurocoach Register application', 'neurocoach-register' ),
			'callback'             => array( __CLASS__, 'erase' ),
		);
		return $erasers;
	}

	private static function find( $email ) {
		return get_posts(
			array(
				'post_type'      => NCR_CPT,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_ncr_email', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => sanitize_email( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	public static function export( $email ) {
		$items = array();
		$keys  = array( 'reference', 'status', 'submitted', 'email', 'phone', 'website', 'public_email', 'cert_body', 'cert_title', 'cert_number', 'cert_date', 'dbs_level', 'dbs_number', 'dbs_issue_date', 'dbs_update_service', 'dob', 'dbs_verified_date', 'town', 'region', 'postcode_district', 'availability_status', 'availability_notes', 'specialisms', 'approved_date', 'recheck_due', 'consent_time' );
		foreach ( self::find( $email ) as $id ) {
			$data = array(
				array( 'name' => __( 'Name', 'neurocoach-register' ), 'value' => get_the_title( $id ) ),
				array( 'name' => __( 'Bio', 'neurocoach-register' ), 'value' => get_post_field( 'post_content', $id ) ),
			);
			foreach ( $keys as $k ) {
				$v = ncr_meta( $id, $k );
				if ( '' !== $v ) {
					$data[] = array( 'name' => ucwords( str_replace( '_', ' ', $k ) ), 'value' => is_array( $v ) ? implode( ', ', $v ) : $v );
				}
			}
			$items[] = array(
				'group_id'    => 'neurocoach-register',
				'group_label' => __( 'Neurocoach Register', 'neurocoach-register' ),
				'item_id'     => 'ncr-' . $id,
				'data'        => $data,
			);
		}
		return array( 'data' => $items, 'done' => true );
	}

	public static function erase( $email ) {
		$ids = self::find( $email );
		foreach ( $ids as $id ) {
			$thumb = get_post_thumbnail_id( $id );
			NCR_Files::delete( $id, 'cert' );
			NCR_Files::delete( $id, 'dbs' );
			if ( $thumb ) {
				wp_delete_attachment( $thumb, true );
			}
			wp_delete_post( $id, true );
		}
		return array(
			'items_removed'  => count( $ids ) > 0,
			'items_retained' => false,
			'messages'       => $ids ? array( __( 'Neurocoach Register application, documents and listing deleted.', 'neurocoach-register' ) ) : array(),
			'done'           => true,
		);
	}
}
