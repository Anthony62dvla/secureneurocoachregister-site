<?php
/**
 * Plain-text emails to applicants and reviewers. Every message can be changed
 * with the ncr_email_{type} filter, which receives [subject, body] and the post ID.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Emails {

	public static function init() {}

	private static function send( $to, $type, $subject, $body, $post_id ) {
		list( $subject, $body ) = apply_filters( 'ncr_email_' . $type, array( $subject, $body ), $post_id );
		if ( empty( $to ) || empty( $subject ) ) {
			return false;
		}
		$name = NCR_Settings::get( 'register_name' );
		return wp_mail( $to, "[" . $name . "] " . $subject, rtrim( $body ) . "\n\n— " . $name . "\n" . home_url( '/' ) );
	}

	private static function applicant( $post_id ) {
		return array( ncr_meta( $post_id, 'email' ), get_the_title( $post_id ), ncr_meta( $post_id, 'reference' ) );
	}

	public static function received( $post_id, $awaiting_dbs, $dbs_link = '' ) {
		list( $email, $name, $ref ) = self::applicant( $post_id );
		$body = sprintf( "Hello %s,\n\nThank you for applying to join the register. Your reference is %s.\n\n", $name, $ref );
		if ( $awaiting_dbs ) {
			$provider = NCR_Settings::get( 'dbs_provider_url' ) ? ncr_dbs_provider_url( $ref, $email ) : '';
			$body    .= "You told us you do not have a DBS certificate yet. Your application is on hold until you add one.\n\n";
			if ( $provider ) {
				$body .= "Start your DBS application here:\n" . $provider . "\n\n";
			}
			$body .= "When your certificate arrives, add its details using this private link (do not share it):\n" . $dbs_link . "\n\n";
		} else {
			$body .= "We will now check your certification and DBS details. This usually takes a few working days, and we may contact you if we need anything else. We will email you once a decision has been made.\n\n";
		}
		self::send( $email, 'received', 'We have received your application', $body, $post_id );
	}

	public static function notify_reviewers( $post_id, $what = 'new' ) {
		$to = array_filter( array_map( 'trim', explode( ',', (string) NCR_Settings::get( 'notify_email' ) ) ), 'is_email' );
		list( , $name, $ref ) = self::applicant( $post_id );
		$link = admin_url( 'post.php?post=' . $post_id . '&action=edit' );
		if ( 'dbs_added' === $what ) {
			$subject = sprintf( 'DBS details added: %s (%s)', $name, $ref );
			$body    = sprintf( "%s has added their DBS details and the application is ready for review.\n\nReview it here:\n%s", $name, $link );
		} else {
			$status  = ncr_status_label( ncr_meta( $post_id, 'status' ) );
			$subject = sprintf( 'New application: %s (%s)', $name, $ref );
			$body    = sprintf( "A new application has been submitted.\n\nName: %s\nReference: %s\nStatus: %s\n\nReview it here:\n%s", $name, $ref, $status, $link );
		}
		self::send( $to, 'reviewer_' . $what, $subject, $body, $post_id );
	}

	public static function approved( $post_id ) {
		list( $email, $name, $ref ) = self::applicant( $post_id );
		$body = sprintf(
			"Hello %s,\n\nGood news: your application (%s) has been approved and your profile is now on the public register:\n%s\n\nYour DBS will be re-checked by %s. We will contact you before then.",
			$name,
			$ref,
			get_permalink( $post_id ),
			ncr_format_date( ncr_meta( $post_id, 'recheck_due' ) )
		);
		self::send( $email, 'approved', 'Your application has been approved', $body, $post_id );
	}

	public static function rejected( $post_id, $reason ) {
		list( $email, $name, $ref ) = self::applicant( $post_id );
		$body = sprintf( "Hello %s,\n\nThank you for applying (%s). Unfortunately we are unable to approve your application at this time.\n\n", $name, $ref );
		if ( $reason ) {
			$body .= "Reason:\n" . $reason . "\n\n";
		}
		$body .= 'You are welcome to reply to this email if you have any questions or would like to re-apply.';
		self::send( $email, 'rejected', 'Your application', $body, $post_id );
	}

	public static function suspended( $post_id, $reason ) {
		list( $email, $name ) = self::applicant( $post_id );
		$body = sprintf( "Hello %s,\n\nYour profile has been temporarily removed from the public register.\n\n", $name );
		if ( $reason ) {
			$body .= "Reason:\n" . $reason . "\n\n";
		}
		$body .= 'Please reply to this email so we can help you get listed again.';
		self::send( $email, 'suspended', 'Your register listing', $body, $post_id );
	}

	public static function digest( $overdue, $due_soon ) {
		$to = array_filter( array_map( 'trim', explode( ',', (string) NCR_Settings::get( 'notify_email' ) ) ), 'is_email' );
		$lines = array();
		if ( $overdue ) {
			$lines[] = 'DBS re-check OVERDUE:';
			foreach ( $overdue as $id ) {
				$lines[] = sprintf( ' - %s (%s), due %s: %s', get_the_title( $id ), ncr_meta( $id, 'reference' ), ncr_format_date( ncr_meta( $id, 'recheck_due' ) ), admin_url( 'post.php?post=' . $id . '&action=edit' ) );
			}
			$lines[] = '';
		}
		if ( $due_soon ) {
			$lines[] = 'DBS re-check due in the next 30 days:';
			foreach ( $due_soon as $id ) {
				$lines[] = sprintf( ' - %s (%s), due %s: %s', get_the_title( $id ), ncr_meta( $id, 'reference' ), ncr_format_date( ncr_meta( $id, 'recheck_due' ) ), admin_url( 'post.php?post=' . $id . '&action=edit' ) );
			}
		}
		self::send( $to, 'digest', 'DBS re-checks due', implode( "\n", $lines ), 0 );
	}
}
