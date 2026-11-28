<?php
/**
 * [neurocoach_apply] application form, plus the "add your DBS later" form
 * that applicants reach from the private link in their confirmation email.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Form {

	private static $errors = array();
	private static $old    = array();

	public static function init() {
		add_shortcode( 'neurocoach_apply', array( __CLASS__, 'shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function old( $key, $default = '' ) {
		return isset( self::$old[ $key ] ) ? self::$old[ $key ] : $default;
	}

	private static function post( $key ) {
		return isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security
	}

	private static function err( $field, $message ) {
		self::$errors[ $field ] = $message;
	}

	private static function field_error( $field ) {
		if ( isset( self::$errors[ $field ] ) ) {
			return '<p class="ncr-field-error" id="' . esc_attr( $field ) . '-error">' . esc_html( self::$errors[ $field ] ) . '</p>';
		}
		return '';
	}

	private static function invalid( $field ) {
		return isset( self::$errors[ $field ] ) ? ' aria-invalid="true" aria-describedby="' . esc_attr( $field ) . '-error"' : '';
	}

	private static function token_hash( $token ) {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	private static function valid_date( $value, $allow_future = false ) {
		$d = DateTime::createFromFormat( 'Y-m-d', $value );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $value ) {
			return false;
		}
		return $allow_future || $value <= current_time( 'Y-m-d' );
	}

	private static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'ncr_rl_' . md5( $ip . wp_salt( 'nonce' ) );
		$n   = (int) get_transient( $key );
		if ( $n >= (int) apply_filters( 'ncr_max_submissions_per_hour', 5 ) ) {
			return true;
		}
		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		return false;
	}

	/** Finds an application waiting for DBS details from the link in the email. */
	private static function dbs_completion_post() {
		$id  = isset( $_GET['ncr_dbs'] ) ? absint( $_GET['ncr_dbs'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || ! $key || NCR_CPT !== get_post_type( $id ) ) {
			return 0;
		}
		$hash    = ncr_meta( $id, 'dbs_token' );
		$expires = (int) ncr_meta( $id, 'dbs_token_expires', 0 );
		if ( ! $hash || ! hash_equals( $hash, self::token_hash( $key ) ) || $expires < time() ) {
			return -1;
		}
		return 'awaiting_dbs' === ncr_meta( $id, 'status' ) ? $id : -1;
	}

	/* ------------------------------------------------------------------ */
	/* Submission handling                                                 */
	/* ------------------------------------------------------------------ */

	public static function handle() {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['ncr_form'] ) ) { // phpcs:ignore WordPress.Security
			return;
		}
		$form = sanitize_key( $_POST['ncr_form'] ); // phpcs:ignore WordPress.Security
		if ( ! isset( $_POST['ncr_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ncr_nonce'] ) ), 'ncr_' . $form ) ) {
			self::err( 'form', __( 'Your session expired. Please check your details and submit again.', 'neurocoach-register' ) );
			self::$old = self::collect();
			return;
		}
		// Honeypot: real people never fill this in.
		if ( '' !== self::post( 'ncr_website_confirm' ) ) {
			wp_safe_redirect( add_query_arg( 'ncr_submitted', '1', ncr_page_url( 'apply_page' ) ) );
			exit;
		}
		if ( 'apply' === $form ) {
			self::handle_apply();
		} elseif ( 'dbs' === $form ) {
			self::handle_dbs_completion();
		}
	}

	private static function collect() {
		$text = array( 'name', 'email', 'phone', 'website', 'public_email', 'cert_body', 'cert_body_other', 'cert_title', 'qual_level', 'cert_number', 'cert_date', 'dbs_route', 'dbs_level', 'dbs_number', 'dbs_issue_date', 'dbs_update_service', 'dob', 'town', 'region', 'postcode_district', 'availability_status', 'availability_notes', 'specialisms' );
		$old  = array();
		foreach ( $text as $k ) {
			$old[ $k ] = sanitize_text_field( self::post( 'ncr_' . $k ) );
		}
		$old['bio']   = sanitize_textarea_field( self::post( 'ncr_bio' ) );
		$old['days']  = array_intersect( (array) self::post( 'ncr_days' ), array_keys( ncr_days() ) );
		$old['times'] = array_intersect( (array) self::post( 'ncr_times' ), array_keys( ncr_times_of_day() ) );
		$old['modes'] = array_intersect( (array) self::post( 'ncr_modes' ), array( 'in_person', 'online' ) );
		$old['client_groups'] = array_intersect( (array) self::post( 'ncr_client_groups' ), array_keys( ncr_client_groups() ) );
		foreach ( array( 'consent_privacy', 'consent_display', 'declaration', 'consent_code', 'consent_status_check' ) as $k ) {
			$old[ $k ] = '' !== self::post( 'ncr_' . $k ) ? 1 : 0;
		}
		return $old;
	}

	/** Validates the DBS fields shared by both forms. */
	private static function validate_dbs( $d ) {
		$levels = ncr_dbs_levels();
		if ( ! isset( $levels[ $d['dbs_level'] ] ) ) {
			self::err( 'dbs_level', __( 'Choose the level of your DBS certificate.', 'neurocoach-register' ) );
		} elseif ( ncr_dbs_level_rank( $d['dbs_level'] ) < ncr_dbs_level_rank( NCR_Settings::get( 'dbs_min_level' ) ) ) {
			/* translators: %s: DBS level */
			self::err( 'dbs_level', sprintf( __( 'The minimum DBS level for the register is: %s. If you do not have one, choose "I need to apply for a DBS" instead.', 'neurocoach-register' ), $levels[ NCR_Settings::get( 'dbs_min_level' ) ] ) );
		}
		if ( ! preg_match( '/^\d{12}$/', str_replace( ' ', '', $d['dbs_number'] ) ) ) {
			self::err( 'dbs_number', __( 'DBS certificate numbers are 12 digits, printed at the top of the certificate.', 'neurocoach-register' ) );
		}
		if ( ! self::valid_date( $d['dbs_issue_date'] ) ) {
			self::err( 'dbs_issue_date', __( 'Enter the date of issue shown on the certificate.', 'neurocoach-register' ) );
		}
		$on_update = 'yes' === $d['dbs_update_service'];
		if ( ! in_array( $d['dbs_update_service'], array( 'yes', 'no' ), true ) ) {
			self::err( 'dbs_update_service', __( 'Tell us whether you are on the DBS Update Service.', 'neurocoach-register' ) );
		} elseif ( ! $on_update && NCR_Settings::get( 'require_update_service' ) ) {
			self::err( 'dbs_update_service', __( 'The register requires membership of the DBS Update Service. You can join on GOV.UK within 30 days of your certificate being issued.', 'neurocoach-register' ) );
		}
		$max_age = (int) NCR_Settings::get( 'dbs_max_age_months' );
		if ( ! $on_update && $max_age && self::valid_date( $d['dbs_issue_date'] ) && strtotime( $d['dbs_issue_date'] . ' +' . $max_age . ' months' ) < current_time( 'timestamp' ) ) {
			/* translators: %d: months */
			self::err( 'dbs_issue_date', sprintf( __( 'Certificates older than %d months are only accepted if you are on the DBS Update Service.', 'neurocoach-register' ), $max_age ) );
		}
		if ( $on_update ) {
			if ( ! self::valid_date( $d['dob'] ) ) {
				self::err( 'dob', __( 'Enter your date of birth so we can run the Update Service check.', 'neurocoach-register' ) );
			}
			if ( ! $d['consent_status_check'] ) {
				self::err( 'consent_status_check', __( 'We need your consent to check your certificate on the Update Service.', 'neurocoach-register' ) );
			}
		}
	}

	private static function handle_apply() {
		$d = self::collect();
		self::$old = $d;
		$s = NCR_Settings::get();

		if ( mb_strlen( $d['name'] ) < 3 ) {
			self::err( 'name', __( 'Enter your full name as it appears on your certificates.', 'neurocoach-register' ) );
		}
		if ( ! is_email( $d['email'] ) ) {
			self::err( 'email', __( 'Enter a valid email address.', 'neurocoach-register' ) );
		} elseif ( self::existing_application( $d['email'] ) ) {
			self::err( 'email', __( 'There is already an application or listing for this email address. Please contact us if you need to update it.', 'neurocoach-register' ) );
		}
		if ( ! preg_match( '/^[0-9 +()\-]{10,20}$/', $d['phone'] ) ) {
			self::err( 'phone', __( 'Enter a phone number we can reach you on.', 'neurocoach-register' ) );
		}
		if ( '' !== $d['public_email'] && ! is_email( $d['public_email'] ) ) {
			self::err( 'public_email', __( 'Enter a valid email address, or leave this blank.', 'neurocoach-register' ) );
		}

		// Certification.
		$body = 'other' === $d['cert_body'] || '' === trim( $s['cert_bodies'] ) ? ( $d['cert_body_other'] ?: $d['cert_body'] ) : $d['cert_body'];
		if ( '' === trim( $body ) || 'other' === $body ) {
			self::err( 'cert_body', __( 'Tell us who awarded your Neurocoach certification.', 'neurocoach-register' ) );
		}
		if ( '' === $d['cert_title'] ) {
			self::err( 'cert_title', __( 'Enter the name of your qualification.', 'neurocoach-register' ) );
		}
		if ( ! array_key_exists( $d['qual_level'], ncr_qualification_levels() ) ) {
			self::err( 'qual_level', __( 'Choose the level of your qualification.', 'neurocoach-register' ) );
		}
		if ( ! self::valid_date( $d['cert_date'] ) ) {
			self::err( 'cert_date', __( 'Enter the date your certification was awarded.', 'neurocoach-register' ) );
		}
		if ( empty( $_FILES['ncr_cert_file'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES['ncr_cert_file']['error'] ) {
			self::err( 'cert_file', __( 'Upload a copy of your certificate.', 'neurocoach-register' ) );
		}

		// DBS.
		if ( ! in_array( $d['dbs_route'], array( 'have', 'apply' ), true ) ) {
			self::err( 'dbs_route', __( 'Tell us whether you already have a DBS certificate.', 'neurocoach-register' ) );
		} elseif ( 'have' === $d['dbs_route'] ) {
			self::validate_dbs( $d );
			if ( empty( $_FILES['ncr_dbs_file'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES['ncr_dbs_file']['error'] ) {
				self::err( 'dbs_file', __( 'Upload a scan or photo of your DBS certificate.', 'neurocoach-register' ) );
			}
		}

		// Public profile.
		if ( '' === $d['town'] ) {
			self::err( 'town', __( 'Enter the town or city you work from.', 'neurocoach-register' ) );
		}
		if ( ! in_array( $d['region'], ncr_uk_regions(), true ) ) {
			self::err( 'region', __( 'Choose your region.', 'neurocoach-register' ) );
		}
		if ( '' !== $d['postcode_district'] && ! preg_match( '/^[A-Za-z]{1,2}[0-9][A-Za-z0-9]?$/', $d['postcode_district'] ) ) {
			self::err( 'postcode_district', __( 'Enter only the first part of your postcode, for example LS6.', 'neurocoach-register' ) );
		}
		if ( empty( $d['modes'] ) ) {
			self::err( 'modes', __( 'Choose in person, online, or both.', 'neurocoach-register' ) );
		}
		if ( empty( $d['client_groups'] ) ) {
			self::err( 'client_groups', __( 'Choose at least one group you work with.', 'neurocoach-register' ) );
		}
		if ( ! array_key_exists( $d['availability_status'], ncr_availability_statuses() ) ) {
			self::err( 'availability_status', __( 'Tell clients whether you are taking on new clients.', 'neurocoach-register' ) );
		}
		$words = ncr_word_count( $d['bio'] );
		if ( $words < (int) $s['bio_min_words'] || $words > (int) $s['bio_max_words'] ) {
			/* translators: 1: min words, 2: max words, 3: current count */
			self::err( 'bio', sprintf( __( 'Your bio should be between %1$d and %2$d words (it is currently %3$d).', 'neurocoach-register' ), $s['bio_min_words'], $s['bio_max_words'], $words ) );
		}

		// Declarations.
		if ( ! $d['consent_privacy'] ) {
			self::err( 'consent_privacy', __( 'Please confirm you have read the privacy notice.', 'neurocoach-register' ) );
		}
		if ( ! $d['consent_display'] ) {
			self::err( 'consent_display', __( 'We need your consent to show your profile on the public register.', 'neurocoach-register' ) );
		}
		if ( ! $d['declaration'] ) {
			self::err( 'declaration', __( 'Please confirm the declaration.', 'neurocoach-register' ) );
		}
		if ( ! $d['consent_code'] ) {
			self::err( 'consent_code', __( 'Please confirm you will follow the Code of Practice.', 'neurocoach-register' ) );
		}

		if ( self::$errors ) {
			return;
		}
		if ( self::rate_limited() ) {
			self::err( 'form', __( 'Too many applications have been sent from your connection. Please try again in an hour.', 'neurocoach-register' ) );
			return;
		}

		// Files first, so a failed upload does not leave a half-created application.
		$cert_file = NCR_Files::store( 'ncr_cert_file', __( 'certificate', 'neurocoach-register' ) );
		if ( is_wp_error( $cert_file ) ) {
			self::err( 'cert_file', $cert_file->get_error_message() );
			return;
		}
		$dbs_file = null;
		if ( 'have' === $d['dbs_route'] ) {
			$dbs_file = NCR_Files::store( 'ncr_dbs_file', __( 'DBS certificate', 'neurocoach-register' ) );
			if ( is_wp_error( $dbs_file ) ) {
				wp_delete_file( NCR_Files::dir() . $cert_file['file'] );
				self::err( 'dbs_file', $dbs_file->get_error_message() );
				return;
			}
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => NCR_CPT,
				'post_status'  => 'pending',
				'post_title'   => $d['name'],
				'post_content' => $d['bio'],
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			self::err( 'form', __( 'Something went wrong saving your application. Please try again.', 'neurocoach-register' ) );
			return;
		}

		$reference    = ncr_make_reference( $post_id );
		$awaiting_dbs = 'apply' === $d['dbs_route'];
		$meta         = array(
			'reference'           => $reference,
			'status'              => $awaiting_dbs ? 'awaiting_dbs' : 'pending',
			'submitted'           => current_time( 'mysql' ),
			'email'               => sanitize_email( $d['email'] ),
			'phone'               => $d['phone'],
			'website'             => esc_url_raw( $d['website'] ),
			'public_email'        => sanitize_email( $d['public_email'] ),
			'cert_body'           => $body,
			'cert_title'          => $d['cert_title'],
			'qual_level'          => $d['qual_level'],
			'client_groups'       => array_values( $d['client_groups'] ),
			'cert_number'         => $d['cert_number'],
			'cert_date'           => $d['cert_date'],
			'cert_file'           => $cert_file,
			'dbs_route'           => $d['dbs_route'],
			'town'                => $d['town'],
			'region'              => $d['region'],
			'postcode_district'   => strtoupper( $d['postcode_district'] ),
			'modes'               => array_values( $d['modes'] ),
			'online'              => in_array( 'online', $d['modes'], true ) ? 1 : 0,
			'in_person'           => in_array( 'in_person', $d['modes'], true ) ? 1 : 0,
			'availability_status' => $d['availability_status'],
			'days'                => array_values( $d['days'] ),
			'times'               => array_values( $d['times'] ),
			'availability_notes'  => $d['availability_notes'],
			'specialisms'         => $d['specialisms'],
			'consent_time'        => current_time( 'mysql' ),
		);
		if ( ! $awaiting_dbs ) {
			$meta += self::dbs_meta( $d, $dbs_file );
		}
		foreach ( $meta as $k => $v ) {
			ncr_update_meta( $post_id, $k, $v );
		}

		self::maybe_attach_photo( $post_id );

		$dbs_link = '';
		if ( $awaiting_dbs ) {
			$token = wp_generate_password( 32, false );
			ncr_update_meta( $post_id, 'dbs_token', self::token_hash( $token ) );
			ncr_update_meta( $post_id, 'dbs_token_expires', time() + 180 * DAY_IN_SECONDS );
			$dbs_link = add_query_arg(
				array(
					'ncr_dbs' => $post_id,
					'key'     => $token,
				),
				ncr_page_url( 'apply_page' )
			);
			/**
			 * Fires when an applicant asks to apply for a DBS through the register.
			 * Hook in here to send the applicant to an umbrella body's API.
			 *
			 * @param int    $post_id   Application ID.
			 * @param string $reference Application reference.
			 * @param array  $applicant name, email and phone.
			 */
			do_action( 'ncr_dbs_referral', $post_id, $reference, array( 'name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ) );
		}

		NCR_Admin::log( $post_id, $awaiting_dbs ? 'Application submitted (DBS to follow)' : 'Application submitted' );
		NCR_Emails::received( $post_id, $awaiting_dbs, $dbs_link );
		NCR_Emails::notify_reviewers( $post_id );
		do_action( 'ncr_application_submitted', $post_id );

		wp_safe_redirect(
			add_query_arg(
				array(
					'ncr_submitted' => rawurlencode( $reference ),
					'ncr_dbs_next'  => $awaiting_dbs ? 1 : 0,
				),
				ncr_page_url( 'apply_page' )
			)
		);
		exit;
	}

	private static function dbs_meta( $d, $dbs_file ) {
		$meta = array(
			'dbs_level'          => $d['dbs_level'],
			'dbs_number'         => str_replace( ' ', '', $d['dbs_number'] ),
			'dbs_issue_date'     => $d['dbs_issue_date'],
			'dbs_update_service' => $d['dbs_update_service'],
		);
		if ( 'yes' === $d['dbs_update_service'] ) {
			$meta['dob']                  = $d['dob'];
			$meta['consent_status_check'] = current_time( 'mysql' );
		}
		if ( $dbs_file ) {
			$meta['dbs_file'] = $dbs_file;
		}
		return $meta;
	}

	private static function existing_application( $email ) {
		$q = new WP_Query(
			array(
				'post_type'      => NCR_CPT,
				'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array(
					array( 'key' => '_ncr_email', 'value' => sanitize_email( $email ) ),
					array( 'key' => '_ncr_status', 'value' => 'rejected', 'compare' => '!=' ),
				),
			)
		);
		return $q->have_posts();
	}

	private static function maybe_attach_photo( $post_id ) {
		if ( empty( $_FILES['ncr_photo'] ) || UPLOAD_ERR_OK !== (int) $_FILES['ncr_photo']['error'] ) {
			return;
		}
		if ( $_FILES['ncr_photo']['size'] > 3 * MB_IN_BYTES ) {
			return;
		}
		$check = wp_check_filetype_and_ext( $_FILES['ncr_photo']['tmp_name'], $_FILES['ncr_photo']['name'], array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ) ); // phpcs:ignore WordPress.Security
		if ( empty( $check['type'] ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$attachment = media_handle_upload( 'ncr_photo', $post_id, array(), array( 'test_form' => false ) );
		if ( ! is_wp_error( $attachment ) ) {
			set_post_thumbnail( $post_id, $attachment );
		}
	}

	private static function handle_dbs_completion() {
		$post_id = self::dbs_completion_post();
		if ( $post_id <= 0 ) {
			self::err( 'form', __( 'This link has expired or has already been used. Please contact us.', 'neurocoach-register' ) );
			return;
		}
		$d = self::collect();
		self::$old = $d;
		self::validate_dbs( $d );
		if ( empty( $_FILES['ncr_dbs_file'] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES['ncr_dbs_file']['error'] ) {
			self::err( 'dbs_file', __( 'Upload a scan or photo of your DBS certificate.', 'neurocoach-register' ) );
		}
		if ( self::$errors ) {
			return;
		}
		$file = NCR_Files::store( 'ncr_dbs_file', __( 'DBS certificate', 'neurocoach-register' ) );
		if ( is_wp_error( $file ) ) {
			self::err( 'dbs_file', $file->get_error_message() );
			return;
		}
		foreach ( self::dbs_meta( $d, $file ) as $k => $v ) {
			ncr_update_meta( $post_id, $k, $v );
		}
		ncr_update_meta( $post_id, 'status', 'pending' );
		ncr_update_meta( $post_id, 'dbs_route', 'applied_via_register' );
		delete_post_meta( $post_id, '_ncr_dbs_token' );
		delete_post_meta( $post_id, '_ncr_dbs_token_expires' );
		NCR_Admin::log( $post_id, 'Applicant added DBS details' );
		NCR_Emails::notify_reviewers( $post_id, 'dbs_added' );

		wp_safe_redirect( add_query_arg( 'ncr_dbs_done', rawurlencode( ncr_meta( $post_id, 'reference' ) ), ncr_page_url( 'apply_page' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                           */
	/* ------------------------------------------------------------------ */

	public static function shortcode() {
		NCR_Public::enqueue();
		// phpcs:disable WordPress.Security.NonceVerification
		if ( isset( $_GET['ncr_submitted'] ) ) {
			return self::render_thanks( sanitize_text_field( wp_unslash( $_GET['ncr_submitted'] ) ), ! empty( $_GET['ncr_dbs_next'] ) );
		}
		if ( isset( $_GET['ncr_dbs_done'] ) ) {
			return '<div class="ncr ncr-notice ncr-notice--success" role="status"><h2>' . esc_html__( 'Thank you, your DBS details have been added', 'neurocoach-register' ) . '</h2><p>' .
				/* translators: %s: reference */
				esc_html( sprintf( __( 'Your application %s is now with our reviewers. We will email you once it has been checked.', 'neurocoach-register' ), sanitize_text_field( wp_unslash( $_GET['ncr_dbs_done'] ) ) ) ) . '</p></div>';
		}
		if ( isset( $_GET['ncr_dbs'] ) ) {
			$post_id = self::dbs_completion_post();
			if ( $post_id <= 0 ) {
				return '<div class="ncr ncr-notice ncr-notice--error" role="alert"><p>' . esc_html__( 'This link has expired or has already been used. Please contact us if you need to add your DBS details.', 'neurocoach-register' ) . '</p></div>';
			}
			return self::render_dbs_form( $post_id );
		}
		// phpcs:enable
		return self::render_form();
	}

	private static function render_thanks( $reference, $dbs_next ) {
		$html  = '<div class="ncr ncr-notice ncr-notice--success" role="status" tabindex="-1" id="ncr-thanks">';
		$html .= '<h2>' . esc_html__( 'Application received', 'neurocoach-register' ) . '</h2>';
		/* translators: %s: reference */
		$html .= '<p>' . esc_html( sprintf( __( 'Thank you. Your reference is %s and we have emailed you a copy.', 'neurocoach-register' ), $reference ) ) . '</p>';
		if ( $dbs_next ) {
			$html .= '<p>' . esc_html__( 'Your application is on hold until you add a DBS certificate. Your email has a private link for adding it once it arrives.', 'neurocoach-register' ) . '</p>';
			$url   = ncr_dbs_provider_url( $reference );
			if ( $url ) {
				$name  = NCR_Settings::get( 'dbs_provider_name' ) ?: __( 'our DBS partner', 'neurocoach-register' );
				/* translators: %s: partner name */
				$html .= '<p><a class="ncr-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( sprintf( __( 'Start your DBS application with %s', 'neurocoach-register' ), $name ) ) . '</a></p>';
			}
		} else {
			$html .= '<p>' . esc_html__( 'Our reviewers will now check your certification and DBS. We will email you when a decision has been made.', 'neurocoach-register' ) . '</p>';
		}
		return $html . '</div>';
	}

	private static function form_open( $form ) {
		$html  = '<form class="ncr ncr-form" method="post" enctype="multipart/form-data" novalidate>';
		$html .= wp_nonce_field( 'ncr_' . $form, 'ncr_nonce', true, false );
		$html .= '<input type="hidden" name="ncr_form" value="' . esc_attr( $form ) . '">';
		$html .= '<div class="ncr-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="ncr_website_confirm" tabindex="-1" autocomplete="off"></label></div>';
		if ( self::$errors ) {
			$html .= '<div class="ncr-notice ncr-notice--error" role="alert" tabindex="-1" id="ncr-errors"><p><strong>' . esc_html__( 'Please correct the following:', 'neurocoach-register' ) . '</strong></p><ul>';
			foreach ( self::$errors as $field => $message ) {
				$html .= '<li>' . ( 'form' === $field ? esc_html( $message ) : '<a href="#ncr-' . esc_attr( $field ) . '">' . esc_html( $message ) . '</a>' ) . '</li>';
			}
			$html .= '</ul></div>';
		}
		return $html;
	}

	private static function input( $key, $label, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'type'     => 'text',
				'required' => true,
				'hint'     => '',
				'attrs'    => '',
			)
		);
		$id    = 'ncr-' . $key;
		$html  = '<div class="ncr-field">';
		$html .= '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . ( $args['required'] ? ' <span class="ncr-req" aria-hidden="true">*</span>' : ' <span class="ncr-opt">' . esc_html__( '(optional)', 'neurocoach-register' ) . '</span>' ) . '</label>';
		if ( $args['hint'] ) {
			$html .= '<p class="ncr-hint" id="' . esc_attr( $id ) . '-hint">' . esc_html( $args['hint'] ) . '</p>';
		}
		$html .= self::field_error( $key );
		if ( 'file' === $args['type'] ) {
			$html .= '<input type="file" id="' . esc_attr( $id ) . '" name="ncr_' . esc_attr( $key ) . '" ' . $args['attrs'] . ( $args['required'] ? ' required' : '' ) . self::invalid( $key ) . '>';
		} else {
			$html .= '<input type="' . esc_attr( $args['type'] ) . '" id="' . esc_attr( $id ) . '" name="ncr_' . esc_attr( $key ) . '" value="' . esc_attr( self::old( $key ) ) . '" ' . $args['attrs'] . ( $args['required'] ? ' required' : '' ) . self::invalid( $key ) . '>';
		}
		return $html . '</div>';
	}

	private static function checkbox( $key, $label, $required = true ) {
		return '<div class="ncr-field ncr-check">' . self::field_error( $key ) . '<label for="ncr-' . esc_attr( $key ) . '"><input type="checkbox" id="ncr-' . esc_attr( $key ) . '" name="ncr_' . esc_attr( $key ) . '" value="1" ' . checked( self::old( $key ), 1, false ) . ( $required ? ' required' : '' ) . self::invalid( $key ) . '> <span>' . wp_kses( $label, array( 'a' => array( 'href' => array(), 'target' => array(), 'rel' => array() ) ) ) . '</span></label></div>';
	}

	private static function dbs_fields( $in_dbs_form = false ) {
		$levels  = ncr_dbs_levels();
		$min     = NCR_Settings::get( 'dbs_min_level' );
		$accept  = 'accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"';
		$html    = '<div class="ncr-dbs-have" data-ncr-show="have">';

		$html .= '<div class="ncr-field"><label for="ncr-dbs_level">' . esc_html__( 'DBS level', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></label>';
		/* translators: %s: minimum level */
		$html .= '<p class="ncr-hint">' . esc_html( sprintf( __( 'Minimum accepted: %s.', 'neurocoach-register' ), $levels[ $min ] ) ) . '</p>' . self::field_error( 'dbs_level' );
		$html .= '<select id="ncr-dbs_level" name="ncr_dbs_level"' . self::invalid( 'dbs_level' ) . '><option value="">' . esc_html__( 'Choose…', 'neurocoach-register' ) . '</option>';
		foreach ( $levels as $k => $label ) {
			$html .= '<option value="' . esc_attr( $k ) . '" ' . selected( self::old( 'dbs_level' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></div>';

		$html .= '<div class="ncr-row">';
		$html .= self::input( 'dbs_number', __( 'Certificate number', 'neurocoach-register' ), array( 'hint' => __( '12 digits, top right of the certificate.', 'neurocoach-register' ), 'attrs' => 'inputmode="numeric" autocomplete="off" maxlength="14"' ) );
		$html .= self::input( 'dbs_issue_date', __( 'Date of issue', 'neurocoach-register' ), array( 'type' => 'date', 'attrs' => 'max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"' ) );
		$html .= '</div>';

		$html .= '<fieldset class="ncr-field"><legend>' . esc_html__( 'Are you on the DBS Update Service?', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></legend>';
		$html .= '<p class="ncr-hint">' . esc_html__( 'The Update Service lets us check online that your certificate is still current, with your consent.', 'neurocoach-register' ) . '</p>' . self::field_error( 'dbs_update_service' );
		$html .= '<div id="ncr-dbs_update_service" class="ncr-inline">';
		foreach ( array( 'yes' => __( 'Yes', 'neurocoach-register' ), 'no' => __( 'No', 'neurocoach-register' ) ) as $k => $label ) {
			$html .= '<label><input type="radio" name="ncr_dbs_update_service" value="' . esc_attr( $k ) . '" ' . checked( self::old( 'dbs_update_service' ), $k, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		$html .= '</div></fieldset>';

		$html .= '<div class="ncr-update-yes" data-ncr-update="yes">';
		$html .= self::input( 'dob', __( 'Date of birth', 'neurocoach-register' ), array( 'type' => 'date', 'hint' => __( 'Needed only to run the Update Service check. Never shown publicly.', 'neurocoach-register' ), 'attrs' => 'autocomplete="bday"' ) );
		$html .= self::checkbox( 'consent_status_check', esc_html__( 'I consent to the register checking the status of my DBS certificate on the DBS Update Service, now and at each re-check.', 'neurocoach-register' ), false );
		$html .= '</div>';

		$html .= self::input( 'dbs_file', __( 'Upload your DBS certificate', 'neurocoach-register' ), array( 'type' => 'file', 'hint' => __( 'A scan or clear photo of both sides, PDF, JPG or PNG. Seen only by reviewers.', 'neurocoach-register' ), 'attrs' => $accept ) );
		return $html . '</div>';
	}

	private static function render_dbs_form( $post_id ) {
		$html  = '<div class="ncr ncr-intro"><h2>' . esc_html__( 'Add your DBS certificate', 'neurocoach-register' ) . '</h2>';
		/* translators: 1: name, 2: reference */
		$html .= '<p>' . esc_html( sprintf( __( 'Application for %1$s, reference %2$s.', 'neurocoach-register' ), get_the_title( $post_id ), ncr_meta( $post_id, 'reference' ) ) ) . '</p></div>';
		$html .= self::form_open( 'dbs' );
		$html .= '<fieldset class="ncr-section"><legend>' . esc_html__( 'Your DBS certificate', 'neurocoach-register' ) . '</legend>';
		$html .= str_replace( 'data-ncr-show="have"', '', self::dbs_fields( true ) );
		$html .= '</fieldset>';
		$html .= '<div class="ncr-actions"><button type="submit" class="ncr-btn">' . esc_html__( 'Send DBS details', 'neurocoach-register' ) . '</button></div></form>';
		return $html;
	}

	private static function render_form() {
		$s        = NCR_Settings::get();
		$accept   = 'accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"';
		$bodies   = array_filter( array_map( 'trim', explode( "\n", (string) $s['cert_bodies'] ) ) );
		$privacy  = $s['privacy_url'] ? '<a href="' . esc_url( $s['privacy_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy notice', 'neurocoach-register' ) . '</a>' : esc_html__( 'privacy notice', 'neurocoach-register' );

		$html = self::form_open( 'apply' );
		$html .= '<p class="ncr-lead">' . esc_html__( 'Fields marked * are required. Your contact details, certificates and DBS information are only seen by our reviewers. Only the "Your public profile" section appears on the register.', 'neurocoach-register' ) . '</p>';

		/* 1. About you */
		$html .= '<fieldset class="ncr-section"><legend><span class="ncr-step">1</span> ' . esc_html__( 'About you', 'neurocoach-register' ) . '</legend>';
		$html .= self::input( 'name', __( 'Full name', 'neurocoach-register' ), array( 'hint' => __( 'As it appears on your certificates.', 'neurocoach-register' ), 'attrs' => 'autocomplete="name"' ) );
		$html .= '<div class="ncr-row">';
		$html .= self::input( 'email', __( 'Email', 'neurocoach-register' ), array( 'type' => 'email', 'attrs' => 'autocomplete="email"' ) );
		$html .= self::input( 'phone', __( 'Phone', 'neurocoach-register' ), array( 'type' => 'tel', 'attrs' => 'autocomplete="tel"' ) );
		$html .= '</div></fieldset>';

		/* 2. Certification */
		$html .= '<fieldset class="ncr-section"><legend><span class="ncr-step">2</span> ' . esc_html__( 'Neurocoach certification', 'neurocoach-register' ) . '</legend>';
		if ( $bodies ) {
			$html .= '<div class="ncr-field"><label for="ncr-cert_body">' . esc_html__( 'Awarding body', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></label>' . self::field_error( 'cert_body' );
			$html .= '<select id="ncr-cert_body" name="ncr_cert_body" data-ncr-other="ncr-cert-other"' . self::invalid( 'cert_body' ) . '><option value="">' . esc_html__( 'Choose…', 'neurocoach-register' ) . '</option>';
			foreach ( $bodies as $b ) {
				$html .= '<option ' . selected( self::old( 'cert_body' ), $b, false ) . '>' . esc_html( $b ) . '</option>';
			}
			$html .= '<option value="other" ' . selected( self::old( 'cert_body' ), 'other', false ) . '>' . esc_html__( 'Other', 'neurocoach-register' ) . '</option></select></div>';
			$html .= '<div id="ncr-cert-other">' . self::input( 'cert_body_other', __( 'Name of awarding body', 'neurocoach-register' ), array( 'required' => false ) ) . '</div>';
		} else {
			$html .= self::input( 'cert_body', __( 'Awarding body', 'neurocoach-register' ), array( 'hint' => __( 'The organisation that issued your Neurocoach certification.', 'neurocoach-register' ) ) );
		}
		$html .= self::input( 'cert_title', __( 'Qualification name', 'neurocoach-register' ), array( 'hint' => __( 'For example: Level 5 Certificate in Neurodiversity Coaching.', 'neurocoach-register' ) ) );
		$html .= '<div class="ncr-field"><label for="ncr-qual_level">' . esc_html__( 'Qualification level', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></label><p class="ncr-hint">' . esc_html__( 'As stated on your certificate or by your awarding body.', 'neurocoach-register' ) . '</p>' . self::field_error( 'qual_level' );
		$html .= '<select id="ncr-qual_level" name="ncr_qual_level"' . self::invalid( 'qual_level' ) . '><option value="">' . esc_html__( 'Choose…', 'neurocoach-register' ) . '</option>';
		foreach ( ncr_qualification_levels() as $k => $label ) {
			$html .= '<option value="' . esc_attr( $k ) . '" ' . selected( self::old( 'qual_level' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$html .= '</select></div>';
		$html .= '<div class="ncr-row">';
		$html .= self::input( 'cert_number', __( 'Certificate or membership number', 'neurocoach-register' ), array( 'required' => false ) );
		$html .= self::input( 'cert_date', __( 'Date awarded', 'neurocoach-register' ), array( 'type' => 'date', 'attrs' => 'max="' . esc_attr( current_time( 'Y-m-d' ) ) . '"' ) );
		$html .= '</div>';
		$html .= self::input( 'cert_file', __( 'Upload your certificate', 'neurocoach-register' ), array( 'type' => 'file', 'hint' => sprintf( /* translators: %d: MB */ __( 'PDF, JPG or PNG, up to %d MB.', 'neurocoach-register' ), $s['max_upload_mb'] ), 'attrs' => $accept ) );
		$html .= '</fieldset>';

		/* 3. DBS */
		$html .= '<fieldset class="ncr-section"><legend><span class="ncr-step">3</span> ' . esc_html__( 'Safeguarding (DBS)', 'neurocoach-register' ) . '</legend>';
		$html .= '<p class="ncr-hint">' . esc_html__( 'Every coach on the register must hold a current DBS certificate. If you do not have one, you can still apply now and add it later.', 'neurocoach-register' ) . '</p>';
		$html .= self::field_error( 'dbs_route' ) . '<div id="ncr-dbs_route" class="ncr-choice">';
		$html .= '<label class="ncr-card-choice"><input type="radio" name="ncr_dbs_route" value="have" ' . checked( self::old( 'dbs_route' ), 'have', false ) . '> <span><strong>' . esc_html__( 'I have a DBS certificate', 'neurocoach-register' ) . '</strong>' . esc_html__( 'Enter the details and upload a copy.', 'neurocoach-register' ) . '</span></label>';
		$html .= '<label class="ncr-card-choice"><input type="radio" name="ncr_dbs_route" value="apply" ' . checked( self::old( 'dbs_route' ), 'apply', false ) . '> <span><strong>' . esc_html__( 'I need to apply for a DBS', 'neurocoach-register' ) . '</strong>' . esc_html__( 'We will point you to our DBS partner and hold your application until it arrives.', 'neurocoach-register' ) . '</span></label>';
		$html .= '</div>';
		$html .= self::dbs_fields();
		$html .= '<div class="ncr-dbs-apply ncr-callout" data-ncr-show="apply">';
		$html .= '<p>' . esc_html( $s['dbs_provider_text'] ) . '</p>';
		$url   = ncr_dbs_provider_url();
		if ( $url ) {
			$name  = $s['dbs_provider_name'] ?: __( 'our DBS partner', 'neurocoach-register' );
			/* translators: %s: partner name */
			$html .= '<p>' . esc_html( sprintf( __( 'After you submit this form we will give you a link to start your DBS application with %s.', 'neurocoach-register' ), $name ) ) . '</p>';
		}
		$html .= '</div></fieldset>';

		/* 4. Public profile */
		$html .= '<fieldset class="ncr-section"><legend><span class="ncr-step">4</span> ' . esc_html__( 'Your public profile', 'neurocoach-register' ) . '</legend>';
		$html .= '<p class="ncr-hint">' . esc_html__( 'This is what people will see on the register once you are approved.', 'neurocoach-register' ) . '</p>';
		$html .= self::input( 'photo', __( 'Profile photo', 'neurocoach-register' ), array( 'type' => 'file', 'required' => false, 'hint' => __( 'A head and shoulders photo, JPG or PNG, up to 3 MB.', 'neurocoach-register' ), 'attrs' => 'accept="image/jpeg,image/png,image/webp"' ) );
		$html .= '<div class="ncr-row ncr-row--3">';
		$html .= self::input( 'town', __( 'Town or city', 'neurocoach-register' ), array( 'attrs' => 'autocomplete="address-level2"' ) );
		$html .= '<div class="ncr-field"><label for="ncr-region">' . esc_html__( 'Region', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></label>' . self::field_error( 'region' ) . '<select id="ncr-region" name="ncr_region"' . self::invalid( 'region' ) . '><option value="">' . esc_html__( 'Choose…', 'neurocoach-register' ) . '</option>';
		foreach ( ncr_uk_regions() as $r ) {
			$html .= '<option ' . selected( self::old( 'region' ), $r, false ) . '>' . esc_html( $r ) . '</option>';
		}
		$html .= '</select></div>';
		$html .= self::input( 'postcode_district', __( 'Postcode area', 'neurocoach-register' ), array( 'required' => false, 'hint' => __( 'First part only, e.g. LS6.', 'neurocoach-register' ), 'attrs' => 'maxlength="4" autocomplete="off"' ) );
		$html .= '</div>';

		$html .= '<fieldset class="ncr-field"><legend>' . esc_html__( 'How you work', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></legend>' . self::field_error( 'modes' ) . '<div id="ncr-modes" class="ncr-inline">';
		foreach ( array( 'in_person' => __( 'In person', 'neurocoach-register' ), 'online' => __( 'Online', 'neurocoach-register' ) ) as $k => $label ) {
			$html .= '<label><input type="checkbox" name="ncr_modes[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, (array) self::old( 'modes', array() ), true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		$html .= '</div></fieldset>';

		$html .= '<fieldset class="ncr-field"><legend>' . esc_html__( 'Who you work with', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></legend>' . self::field_error( 'client_groups' ) . '<div id="ncr-client_groups" class="ncr-inline ncr-inline--grid">';
		foreach ( ncr_client_groups() as $k => $label ) {
			$html .= '<label><input type="checkbox" name="ncr_client_groups[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, (array) self::old( 'client_groups', array() ), true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		$html .= '</div></fieldset>';

		$html .= '<fieldset class="ncr-field"><legend>' . esc_html__( 'Availability', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></legend>' . self::field_error( 'availability_status' ) . '<div id="ncr-availability_status" class="ncr-inline">';
		foreach ( ncr_availability_statuses() as $k => $label ) {
			$html .= '<label><input type="radio" name="ncr_availability_status" value="' . esc_attr( $k ) . '" ' . checked( self::old( 'availability_status' ), $k, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		$html .= '</div></fieldset>';

		$html .= '<fieldset class="ncr-field"><legend>' . esc_html__( 'Days you usually work', 'neurocoach-register' ) . ' <span class="ncr-opt">' . esc_html__( '(optional)', 'neurocoach-register' ) . '</span></legend><div class="ncr-pills">';
		foreach ( ncr_days() as $k => $label ) {
			$html .= '<label class="ncr-pill"><input type="checkbox" name="ncr_days[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, (array) self::old( 'days', array() ), true ), true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		$html .= '</div><div class="ncr-pills">';
		foreach ( ncr_times_of_day() as $k => $label ) {
			$html .= '<label class="ncr-pill"><input type="checkbox" name="ncr_times[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, (array) self::old( 'times', array() ), true ), true, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		$html .= '</div></fieldset>';
		$html .= self::input( 'availability_notes', __( 'Availability notes', 'neurocoach-register' ), array( 'required' => false, 'hint' => __( 'For example: "Two evening slots a week, next availability from March."', 'neurocoach-register' ), 'attrs' => 'maxlength="200"' ) );
		$html .= self::input( 'specialisms', __( 'Areas you specialise in', 'neurocoach-register' ), array( 'required' => false, 'hint' => __( 'Separate with commas, e.g. ADHD, autism, workplace coaching, students.', 'neurocoach-register' ), 'attrs' => 'maxlength="200"' ) );

		$html .= '<div class="ncr-field"><label for="ncr-bio">' . esc_html__( 'Your bio', 'neurocoach-register' ) . ' <span class="ncr-req" aria-hidden="true">*</span></label>';
		/* translators: 1: min, 2: max */
		$html .= '<p class="ncr-hint" id="ncr-bio-hint">' . esc_html( sprintf( __( 'Between %1$d and %2$d words. Tell people about your background, your approach and who you work with. Write in the first person.', 'neurocoach-register' ), $s['bio_min_words'], $s['bio_max_words'] ) ) . '</p>' . self::field_error( 'bio' );
		$html .= '<textarea id="ncr-bio" name="ncr_bio" rows="10" required data-min="' . esc_attr( $s['bio_min_words'] ) . '" data-max="' . esc_attr( $s['bio_max_words'] ) . '" aria-describedby="ncr-bio-hint ncr-bio-count"' . self::invalid( 'bio' ) . '>' . esc_textarea( self::old( 'bio' ) ) . '</textarea>';
		$html .= '<p class="ncr-count" id="ncr-bio-count" aria-live="polite"></p></div>';

		$html .= '<div class="ncr-row">';
		$html .= self::input( 'website', __( 'Website', 'neurocoach-register' ), array( 'type' => 'url', 'required' => false, 'attrs' => 'placeholder="https://"' ) );
		$html .= self::input( 'public_email', __( 'Contact email to show publicly', 'neurocoach-register' ), array( 'type' => 'email', 'required' => false, 'hint' => __( 'Leave blank to keep your email private.', 'neurocoach-register' ) ) );
		$html .= '</div></fieldset>';

		/* 5. Declarations */
		$html .= '<fieldset class="ncr-section"><legend><span class="ncr-step">5</span> ' . esc_html__( 'Declarations', 'neurocoach-register' ) . '</legend>';
		/* translators: %s: privacy notice link */
		$html .= self::checkbox( 'consent_privacy', sprintf( __( 'I have read the %s and understand how my certification and DBS information will be used and stored.', 'neurocoach-register' ), $privacy ) );
		$html .= self::checkbox( 'consent_display', esc_html__( 'I agree to my name, photo, bio, location, availability and verification status being shown on the public register once approved.', 'neurocoach-register' ) );
		$html .= self::checkbox( 'declaration', esc_html__( 'I confirm the information I have given is true, that I hold the certification described, and that I am not barred from working with children or vulnerable adults.', 'neurocoach-register' ) );
		$code   = $s['code_url'] ? '<a href="' . esc_url( $s['code_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Code of Practice', 'neurocoach-register' ) . '</a>' : esc_html__( 'Code of Practice', 'neurocoach-register' );
		/* translators: %s: Code of Practice link */
		$html .= self::checkbox( 'consent_code', sprintf( __( 'I agree to follow the register\'s neuro-affirming %s, and to tell the register straight away about anything that affects my DBS status or registration.', 'neurocoach-register' ), $code ) );
		$html .= '</fieldset>';

		$html .= '<div class="ncr-actions"><button type="submit" class="ncr-btn ncr-btn--lg">' . esc_html__( 'Submit application', 'neurocoach-register' ) . '</button></div>';
		return $html . '</form>';
	}
}
