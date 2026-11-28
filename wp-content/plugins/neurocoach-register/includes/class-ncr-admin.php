<?php
/**
 * Admin review queue: list columns, filters, and the review screen with
 * verification checks and Approve / Reject / Suspend actions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Admin {

	public static function init() {
		add_filter( 'manage_' . NCR_CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . NCR_CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( __CLASS__, 'status_filter' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'apply_filter' ) );
		add_filter( 'views_edit-' . NCR_CPT, array( __CLASS__, 'views' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu_bubble' ), 99 );
		add_action( 'add_meta_boxes_' . NCR_CPT, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . NCR_CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_action( 'before_delete_post', array( __CLASS__, 'delete_files' ) );
	}

	public static function log( $post_id, $message ) {
		$log   = (array) get_post_meta( $post_id, '_ncr_log', true );
		$user  = wp_get_current_user();
		$log[] = array(
			'time' => current_time( 'mysql' ),
			'user' => $user && $user->exists() ? $user->display_name : __( 'Applicant', 'neurocoach-register' ),
			'msg'  => $message,
		);
		update_post_meta( $post_id, '_ncr_log', array_slice( array_filter( $log ), -100 ) );
	}

	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( $screen && NCR_CPT === $screen->post_type ) {
			wp_enqueue_style( 'ncr-admin', NCR_URL . 'assets/css/ncr-admin.css', array(), NCR_VERSION );
			wp_enqueue_script( 'ncr-admin', NCR_URL . 'assets/js/ncr-admin.js', array(), NCR_VERSION, true );
		}
	}

	public static function title_placeholder( $text, $post ) {
		return NCR_CPT === $post->post_type ? __( 'Coach full name', 'neurocoach-register' ) : $text;
	}

	/* ---------------- List table ---------------- */

	public static function columns( $cols ) {
		return array(
			'cb'            => $cols['cb'],
			'title'         => __( 'Name', 'neurocoach-register' ),
			'ncr_ref'       => __( 'Reference', 'neurocoach-register' ),
			'ncr_status'    => __( 'Status', 'neurocoach-register' ),
			'ncr_dbs'       => __( 'DBS', 'neurocoach-register' ),
			'ncr_cert'      => __( 'Certification', 'neurocoach-register' ),
			'ncr_location'  => __( 'Location', 'neurocoach-register' ),
			'ncr_submitted' => __( 'Submitted', 'neurocoach-register' ),
			'ncr_recheck'   => __( 'Re-check due', 'neurocoach-register' ),
		);
	}

	public static function status_badge( $status ) {
		return '<span class="ncr-badge ncr-badge--' . esc_attr( $status ) . '">' . esc_html( ncr_status_label( $status ) ) . '</span>';
	}

	public static function column( $col, $post_id ) {
		switch ( $col ) {
			case 'ncr_ref':
				echo esc_html( ncr_meta( $post_id, 'reference', '—' ) );
				break;
			case 'ncr_status':
				echo self::status_badge( ncr_meta( $post_id, 'status', 'pending' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'ncr_dbs':
				$levels = ncr_dbs_levels();
				$level  = ncr_meta( $post_id, 'dbs_level' );
				if ( ! $level ) {
					echo '<em>' . esc_html__( 'Not yet provided', 'neurocoach-register' ) . '</em>';
				} else {
					echo esc_html( $levels[ $level ] ?? $level );
					echo '<br><small>' . esc_html( sprintf( /* translators: %s: date */ __( 'Issued %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $post_id, 'dbs_issue_date' ) ) ) );
					echo 'yes' === ncr_meta( $post_id, 'dbs_update_service' ) ? ' · ' . esc_html__( 'Update Service', 'neurocoach-register' ) : '';
					echo '</small>';
				}
				break;
			case 'ncr_cert':
				echo esc_html( ncr_meta( $post_id, 'cert_body' ) );
				$ql = ncr_meta( $post_id, 'qual_level' );
				if ( $ql ) {
					echo '<br><small>' . esc_html( ncr_qualification_levels()[ $ql ] ?? '' ) . '</small>';
				}
				break;
			case 'ncr_location':
				echo esc_html( trim( ncr_meta( $post_id, 'town' ) . ', ' . ncr_meta( $post_id, 'region' ), ', ' ) );
				break;
			case 'ncr_submitted':
				echo esc_html( ncr_format_date( ncr_meta( $post_id, 'submitted' ) ) );
				break;
			case 'ncr_recheck':
				$due = ncr_meta( $post_id, 'recheck_due' );
				if ( $due ) {
					$overdue = $due < current_time( 'Y-m-d' );
					echo '<span class="' . ( $overdue ? 'ncr-overdue' : '' ) . '">' . esc_html( ncr_format_date( $due ) ) . ( $overdue ? ' (' . esc_html__( 'overdue', 'neurocoach-register' ) . ')' : '' ) . '</span>';
				} else {
					echo '—';
				}
				break;
		}
	}

	public static function row_actions( $actions, $post ) {
		if ( NCR_CPT !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['inline hide-if-no-js'] ); // Quick Edit would bypass the checks.
		if ( isset( $actions['edit'] ) ) {
			$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'Review', 'neurocoach-register' ) . '</a>';
		}
		return $actions;
	}

	public static function status_filter( $post_type ) {
		if ( NCR_CPT !== $post_type ) {
			return;
		}
		$current = isset( $_GET['ncr_status'] ) ? sanitize_key( $_GET['ncr_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="ncr_status"><option value="">' . esc_html__( 'All statuses', 'neurocoach-register' ) . '</option>';
		foreach ( ncr_statuses() as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '" ' . selected( $current, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	public static function apply_filter( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || NCR_CPT !== $query->get( 'post_type' ) ) {
			return;
		}
		$status = isset( $_GET['ncr_status'] ) ? sanitize_key( $_GET['ncr_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $status && array_key_exists( $status, ncr_statuses() ) ) {
			$query->set( 'meta_query', array( array( 'key' => '_ncr_status', 'value' => $status ) ) );
		}
	}

	private static function count_status( $status ) {
		$q = new WP_Query(
			array(
				'post_type'      => NCR_CPT,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_ncr_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => $status, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return (int) $q->found_posts;
	}

	/** Replaces WordPress's Published/Pending/Draft views with register statuses. */
	public static function views( $views ) {
		$base    = admin_url( 'edit.php?post_type=' . NCR_CPT );
		$current = isset( $_GET['ncr_status'] ) ? sanitize_key( $_GET['ncr_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$out     = array( 'all' => $views['all'] ?? '' );
		foreach ( ncr_statuses() as $k => $label ) {
			$n = self::count_status( $k );
			if ( ! $n && 'pending' !== $k ) {
				continue;
			}
			$out[ 'ncr_' . $k ] = '<a href="' . esc_url( add_query_arg( 'ncr_status', $k, $base ) ) . '"' . ( $current === $k ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . ' <span class="count">(' . $n . ')</span></a>';
		}
		if ( isset( $views['trash'] ) ) {
			$out['trash'] = $views['trash'];
		}
		return $out;
	}

	public static function menu_bubble() {
		global $menu;
		$n = self::count_status( 'pending' );
		if ( ! $n || ! is_array( $menu ) ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=' . NCR_CPT === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . number_format_i18n( $n ) . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	}

	/* ---------------- Review screen ---------------- */

	public static function meta_boxes( $post ) {
		remove_meta_box( 'submitdiv', NCR_CPT, 'side' );
		add_meta_box( 'ncr_review', __( 'Review & decision', 'neurocoach-register' ), array( __CLASS__, 'box_review' ), NCR_CPT, 'side', 'high' );
		add_meta_box( 'ncr_private', __( 'Application details (private)', 'neurocoach-register' ), array( __CLASS__, 'box_private' ), NCR_CPT, 'normal', 'high' );
		add_meta_box( 'ncr_profile', __( 'Public profile', 'neurocoach-register' ), array( __CLASS__, 'box_profile' ), NCR_CPT, 'normal', 'default' );
		add_meta_box( 'ncr_log', __( 'Activity log', 'neurocoach-register' ), array( __CLASS__, 'box_log' ), NCR_CPT, 'normal', 'low' );
	}

	public static function box_review( $post ) {
		wp_nonce_field( 'ncr_review_' . $post->ID, 'ncr_review_nonce' );
		$status = ncr_meta( $post->ID, 'status', 'pending' );
		$checks = (array) ncr_meta( $post->ID, 'checks', array() );
		echo '<input type="hidden" name="post_status" value="' . esc_attr( 'approved' === $status ? 'publish' : ( in_array( $status, array( 'rejected', 'suspended' ), true ) ? 'draft' : 'pending' ) ) . '">';
		echo '<p class="ncr-review-status">' . self::status_badge( $status ) . ' <span>' . esc_html( ncr_meta( $post->ID, 'reference' ) ) . '</span></p>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( 'approved' === $status ) {
			echo '<p>' . esc_html( sprintf( /* translators: 1: date, 2: name */ __( 'Approved %1$s by %2$s.', 'neurocoach-register' ), ncr_format_date( ncr_meta( $post->ID, 'approved_date' ) ), ncr_meta( $post->ID, 'approved_by' ) ) ) . '<br>';
			echo esc_html( sprintf( /* translators: %s: date */ __( 'DBS re-check due %s.', 'neurocoach-register' ), ncr_format_date( ncr_meta( $post->ID, 'recheck_due' ) ) ) ) . '</p>';
			echo '<p><a href="' . esc_url( get_permalink( $post->ID ) ) . '" target="_blank">' . esc_html__( 'View public profile', 'neurocoach-register' ) . ' ↗</a></p>';
		}
		if ( 'awaiting_dbs' === $status ) {
			echo '<p class="ncr-callout-admin">' . esc_html__( 'The applicant is applying for a DBS through the referral partner. They will add the certificate using the link in their email, or you can enter the details below once you have seen it.', 'neurocoach-register' ) . '</p>';
		}

		echo '<h4>' . esc_html__( 'Verification checks', 'neurocoach-register' ) . '</h4><ul class="ncr-checks">';
		foreach ( ncr_review_checks() as $k => $label ) {
			$done = isset( $checks[ $k ] ) ? $checks[ $k ] : null;
			echo '<li><label><input type="checkbox" name="ncr_checks[' . esc_attr( $k ) . ']" value="1" ' . checked( (bool) $done, true, false ) . '> ' . esc_html( $label ) . '</label>';
			if ( $done && is_array( $done ) ) {
				echo '<small>' . esc_html( $done['by'] . ', ' . ncr_format_date( $done['at'] ) ) . '</small>';
			}
			echo '</li>';
		}
		echo '</ul>';

		echo '<p><label for="ncr-dbs-verified"><strong>' . esc_html__( 'DBS verified on', 'neurocoach-register' ) . '</strong></label><br><input type="date" id="ncr-dbs-verified" name="ncr_dbs_verified_date" value="' . esc_attr( ncr_meta( $post->ID, 'dbs_verified_date', current_time( 'Y-m-d' ) ) ) . '"></p>';
		echo '<p><label for="ncr-notes"><strong>' . esc_html__( 'Reviewer notes (internal)', 'neurocoach-register' ) . '</strong></label><textarea id="ncr-notes" name="ncr_review_notes" rows="3" class="widefat">' . esc_textarea( ncr_meta( $post->ID, 'review_notes' ) ) . '</textarea></p>';
		echo '<p><label for="ncr-reason"><strong>' . esc_html__( 'Message to applicant', 'neurocoach-register' ) . '</strong></label><textarea id="ncr-reason" name="ncr_reason" rows="3" class="widefat" placeholder="' . esc_attr__( 'Required for reject or suspend. Sent by email.', 'neurocoach-register' ) . '"></textarea></p>';

		echo '<div class="ncr-decision">';
		echo '<button type="submit" name="ncr_action" value="save" class="button">' . esc_html__( 'Save', 'neurocoach-register' ) . '</button>';
		if ( 'approved' !== $status ) {
			echo '<button type="submit" name="ncr_action" value="approve" class="button button-primary">' . esc_html__( 'Approve & publish', 'neurocoach-register' ) . '</button>';
		} else {
			echo '<button type="submit" name="ncr_action" value="recheck" class="button button-primary">' . esc_html__( 'Record DBS re-check', 'neurocoach-register' ) . '</button>';
		}
		if ( ! in_array( $status, array( 'rejected', 'approved', 'suspended' ), true ) ) {
			echo '<button type="submit" name="ncr_action" value="reject" class="button ncr-danger" data-ncr-confirm="' . esc_attr__( 'Reject this application and email the applicant?', 'neurocoach-register' ) . '">' . esc_html__( 'Reject', 'neurocoach-register' ) . '</button>';
		}
		if ( 'approved' === $status ) {
			echo '<button type="submit" name="ncr_action" value="suspend" class="button ncr-danger" data-ncr-confirm="' . esc_attr__( 'Remove this coach from the public register and email them?', 'neurocoach-register' ) . '">' . esc_html__( 'Suspend listing', 'neurocoach-register' ) . '</button>';
		}
		echo '</div>';
	}

	private static function row( $label, $value ) {
		echo '<tr><th>' . esc_html( $label ) . '</th><td>' . ( '' === $value ? '<em>—</em>' : $value ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	private static function doc_link( $post_id, $key ) {
		$info = ncr_meta( $post_id, $key . '_file' );
		if ( is_array( $info ) && ! empty( $info['file'] ) ) {
			return '<a class="button button-small" target="_blank" href="' . esc_url( NCR_Files::download_url( $post_id, $key ) ) . '">' . esc_html__( 'View document', 'neurocoach-register' ) . '</a> <small>' . esc_html( $info['name'] ) . '</small>';
		}
		if ( ncr_meta( $post_id, $key . '_file_deleted' ) ) {
			return '<em>' . esc_html( sprintf( /* translators: %s: date */ __( 'Deleted after review on %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $post_id, $key . '_file_deleted' ) ) ) ) . '</em>';
		}
		return '';
	}

	public static function box_private( $post ) {
		$id     = $post->ID;
		$levels = ncr_dbs_levels();
		echo '<p class="description">' . esc_html__( 'Only users with the Register Reviewer permission can see this. DBS numbers and dates of birth are never shown publicly.', 'neurocoach-register' ) . '</p>';
		echo '<table class="ncr-table"><tbody>';
		self::row( __( 'Email', 'neurocoach-register' ), '<input type="email" name="ncr_email" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'email' ) ) . '">' );
		self::row( __( 'Phone', 'neurocoach-register' ), '<input type="text" name="ncr_phone" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'phone' ) ) . '">' );
		self::row( __( 'Submitted', 'neurocoach-register' ), esc_html( ncr_meta( $id, 'submitted' ) ? mysql2date( get_option( 'date_format' ) . ' H:i', ncr_meta( $id, 'submitted' ) ) : '' ) );
		echo '</tbody></table><h4>' . esc_html__( 'Certification', 'neurocoach-register' ) . '</h4><table class="ncr-table"><tbody>';
		self::row( __( 'Awarding body', 'neurocoach-register' ), '<input type="text" name="ncr_cert_body" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'cert_body' ) ) . '">' );
		self::row( __( 'Qualification', 'neurocoach-register' ), '<input type="text" name="ncr_cert_title" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'cert_title' ) ) . '">' );
		$ql = '<select name="ncr_qual_level"><option value="">—</option>';
		foreach ( ncr_qualification_levels() as $k => $label ) {
			$ql .= '<option value="' . esc_attr( $k ) . '" ' . selected( ncr_meta( $id, 'qual_level' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		self::row( __( 'Qualification level', 'neurocoach-register' ), $ql . '</select>' );
		self::row( __( 'Certificate number', 'neurocoach-register' ), '<input type="text" name="ncr_cert_number" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'cert_number' ) ) . '">' );
		self::row( __( 'Date awarded', 'neurocoach-register' ), '<input type="date" name="ncr_cert_date" value="' . esc_attr( ncr_meta( $id, 'cert_date' ) ) . '">' );
		self::row( __( 'Certificate', 'neurocoach-register' ), self::doc_link( $id, 'cert' ) );
		echo '</tbody></table><h4>' . esc_html__( 'DBS', 'neurocoach-register' ) . '</h4><table class="ncr-table"><tbody>';
		$route = ncr_meta( $id, 'dbs_route' );
		self::row( __( 'Route', 'neurocoach-register' ), esc_html( 'have' === $route ? __( 'Already held a DBS', 'neurocoach-register' ) : ( 'apply' === $route ? __( 'Applying through referral partner', 'neurocoach-register' ) : ( 'applied_via_register' === $route ? __( 'Applied through referral partner, certificate now added', 'neurocoach-register' ) : '' ) ) ) );
		$sel = '<select name="ncr_dbs_level"><option value="">—</option>';
		foreach ( $levels as $k => $label ) {
			$sel .= '<option value="' . esc_attr( $k ) . '" ' . selected( ncr_meta( $id, 'dbs_level' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		self::row( __( 'Level', 'neurocoach-register' ), $sel . '</select>' );
		self::row( __( 'Certificate number', 'neurocoach-register' ), '<input type="text" name="ncr_dbs_number" class="regular-text" autocomplete="off" value="' . esc_attr( ncr_meta( $id, 'dbs_number' ) ) . '">' );
		self::row( __( 'Date of issue', 'neurocoach-register' ), '<input type="date" name="ncr_dbs_issue_date" value="' . esc_attr( ncr_meta( $id, 'dbs_issue_date' ) ) . '">' );
		self::row( __( 'Update Service', 'neurocoach-register' ), '<select name="ncr_dbs_update_service"><option value="">—</option><option value="yes" ' . selected( ncr_meta( $id, 'dbs_update_service' ), 'yes', false ) . '>' . esc_html__( 'Yes', 'neurocoach-register' ) . '</option><option value="no" ' . selected( ncr_meta( $id, 'dbs_update_service' ), 'no', false ) . '>' . esc_html__( 'No', 'neurocoach-register' ) . '</option></select>' . ( ncr_meta( $id, 'consent_status_check' ) ? ' <small>' . esc_html( sprintf( /* translators: %s: date */ __( 'Status check consent given %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $id, 'consent_status_check' ) ) ) ) . '</small>' : '' ) );
		self::row( __( 'Date of birth', 'neurocoach-register' ), esc_html( ncr_format_date( ncr_meta( $id, 'dob' ) ) ) . ( 'yes' === ncr_meta( $id, 'dbs_update_service' ) ? ' <a href="https://www.gov.uk/dbs-update-service" target="_blank" rel="noopener">' . esc_html__( 'How to run an Update Service status check', 'neurocoach-register' ) . ' ↗</a>' : '' ) );
		self::row( __( 'DBS certificate', 'neurocoach-register' ), self::doc_link( $id, 'dbs' ) );
		echo '</tbody></table>';
	}

	public static function box_profile( $post ) {
		$id = $post->ID;
		echo '<p class="description">' . esc_html__( 'The bio is the main text editor above. Everything here appears on the public register once approved.', 'neurocoach-register' ) . '</p><table class="ncr-table"><tbody>';
		self::row( __( 'Town or city', 'neurocoach-register' ), '<input type="text" name="ncr_town" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'town' ) ) . '">' );
		$sel = '<select name="ncr_region"><option value="">—</option>';
		foreach ( ncr_uk_regions() as $r ) {
			$sel .= '<option ' . selected( ncr_meta( $id, 'region' ), $r, false ) . '>' . esc_html( $r ) . '</option>';
		}
		self::row( __( 'Region', 'neurocoach-register' ), $sel . '</select>' );
		self::row( __( 'Postcode area', 'neurocoach-register' ), '<input type="text" name="ncr_postcode_district" class="small-text" value="' . esc_attr( ncr_meta( $id, 'postcode_district' ) ) . '">' );
		$modes = (array) ncr_meta( $id, 'modes', array() );
		self::row( __( 'Works', 'neurocoach-register' ), '<label><input type="checkbox" name="ncr_modes[]" value="in_person" ' . checked( in_array( 'in_person', $modes, true ), true, false ) . '> ' . esc_html__( 'In person', 'neurocoach-register' ) . '</label> &nbsp; <label><input type="checkbox" name="ncr_modes[]" value="online" ' . checked( in_array( 'online', $modes, true ), true, false ) . '> ' . esc_html__( 'Online', 'neurocoach-register' ) . '</label>' );
		$groups = (array) ncr_meta( $id, 'client_groups', array() );
		$html   = '';
		foreach ( ncr_client_groups() as $k => $label ) {
			$html .= '<label><input type="checkbox" name="ncr_client_groups[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $groups, true ), true, false ) . '> ' . esc_html( $label ) . '</label> &nbsp; ';
		}
		self::row( __( 'Works with', 'neurocoach-register' ), $html );
		$sel = '<select name="ncr_availability_status">';
		foreach ( ncr_availability_statuses() as $k => $label ) {
			$sel .= '<option value="' . esc_attr( $k ) . '" ' . selected( ncr_meta( $id, 'availability_status' ), $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		self::row( __( 'Availability', 'neurocoach-register' ), $sel . '</select>' );
		$days = (array) ncr_meta( $id, 'days', array() );
		$html = '';
		foreach ( ncr_days() as $k => $label ) {
			$html .= '<label><input type="checkbox" name="ncr_days[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $days, true ), true, false ) . '> ' . esc_html( $label ) . '</label> ';
		}
		self::row( __( 'Days', 'neurocoach-register' ), $html );
		$times = (array) ncr_meta( $id, 'times', array() );
		$html  = '';
		foreach ( ncr_times_of_day() as $k => $label ) {
			$html .= '<label><input type="checkbox" name="ncr_times[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $times, true ), true, false ) . '> ' . esc_html( $label ) . '</label> ';
		}
		self::row( __( 'Times', 'neurocoach-register' ), $html );
		self::row( __( 'Availability notes', 'neurocoach-register' ), '<input type="text" name="ncr_availability_notes" class="large-text" value="' . esc_attr( ncr_meta( $id, 'availability_notes' ) ) . '">' );
		self::row( __( 'Specialisms', 'neurocoach-register' ), '<input type="text" name="ncr_specialisms" class="large-text" value="' . esc_attr( ncr_meta( $id, 'specialisms' ) ) . '">' );
		self::row( __( 'Website', 'neurocoach-register' ), '<input type="url" name="ncr_website" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'website' ) ) . '">' );
		self::row( __( 'Public contact email', 'neurocoach-register' ), '<input type="email" name="ncr_public_email" class="regular-text" value="' . esc_attr( ncr_meta( $id, 'public_email' ) ) . '">' );
		echo '</tbody></table>';
	}

	public static function box_log( $post ) {
		$log = array_reverse( (array) get_post_meta( $post->ID, '_ncr_log', true ) );
		$log = array_filter( $log );
		if ( ! $log ) {
			echo '<p>' . esc_html__( 'No activity yet.', 'neurocoach-register' ) . '</p>';
			return;
		}
		echo '<ul class="ncr-log">';
		foreach ( $log as $e ) {
			echo '<li><time>' . esc_html( mysql2date( 'j M Y H:i', $e['time'] ) ) . '</time> <strong>' . esc_html( $e['user'] ) . '</strong> ' . esc_html( $e['msg'] ) . '</li>';
		}
		echo '</ul>';
	}

	/* ---------------- Saving and decisions ---------------- */

	private static function p( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	}

	private static function notice( $type, $message ) {
		set_transient( 'ncr_notice_' . get_current_user_id(), array( $type, $message ), 60 );
	}

	public static function notices() {
		$n = get_transient( 'ncr_notice_' . get_current_user_id() );
		if ( $n ) {
			delete_transient( 'ncr_notice_' . get_current_user_id() );
			echo '<div class="notice notice-' . esc_attr( $n[0] ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
	}

	private static function set_post_status( $post_id, $status ) {
		remove_action( 'save_post_' . NCR_CPT, array( __CLASS__, 'save' ), 10 );
		NCR_Post_Type::$approving = ( 'publish' === $status );
		wp_update_post( array( 'ID' => $post_id, 'post_status' => $status ) );
		NCR_Post_Type::$approving = false;
		add_action( 'save_post_' . NCR_CPT, array( __CLASS__, 'save' ), 10, 2 );
	}

	private static function maybe_delete_dbs_file( $post_id ) {
		if ( NCR_Settings::get( 'delete_dbs_file' ) && is_array( ncr_meta( $post_id, 'dbs_file' ) ) ) {
			NCR_Files::delete( $post_id, 'dbs' );
			ncr_update_meta( $post_id, 'dbs_file_deleted', current_time( 'mysql' ) );
			self::log( $post_id, 'DBS certificate file deleted (data minimisation setting)' );
		}
	}

	public static function save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! ncr_meta( $post_id, 'reference' ) && 'auto-draft' !== $post->post_status ) {
			ncr_update_meta( $post_id, 'reference', ncr_make_reference( $post_id ) );
			ncr_update_meta( $post_id, 'status', 'pending' );
			ncr_update_meta( $post_id, 'submitted', current_time( 'mysql' ) );
			ncr_update_meta( $post_id, 'dbs_route', 'have' );
		}
		if ( ! isset( $_POST['ncr_review_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ncr_review_nonce'] ) ), 'ncr_review_' . $post_id ) || ! current_user_can( NCR_CAP ) ) {
			return;
		}

		// Editable fields.
		foreach ( array( 'phone', 'cert_body', 'cert_title', 'cert_number', 'cert_date', 'town', 'region', 'availability_status', 'availability_notes', 'specialisms', 'dbs_issue_date', 'dbs_update_service', 'review_notes' ) as $k ) {
			if ( isset( $_POST[ 'ncr_' . $k ] ) ) {
				$value = 'review_notes' === $k ? sanitize_textarea_field( wp_unslash( $_POST['ncr_review_notes'] ) ) : self::p( 'ncr_' . $k );
				ncr_update_meta( $post_id, $k, $value );
			}
		}
		if ( isset( $_POST['ncr_email'] ) ) {
			ncr_update_meta( $post_id, 'email', sanitize_email( wp_unslash( $_POST['ncr_email'] ) ) );
		}
		if ( isset( $_POST['ncr_public_email'] ) ) {
			ncr_update_meta( $post_id, 'public_email', sanitize_email( wp_unslash( $_POST['ncr_public_email'] ) ) );
		}
		if ( isset( $_POST['ncr_website'] ) ) {
			ncr_update_meta( $post_id, 'website', esc_url_raw( wp_unslash( $_POST['ncr_website'] ) ) );
		}
		if ( isset( $_POST['ncr_postcode_district'] ) ) {
			ncr_update_meta( $post_id, 'postcode_district', strtoupper( self::p( 'ncr_postcode_district' ) ) );
		}
		if ( isset( $_POST['ncr_qual_level'] ) ) {
			$ql = self::p( 'ncr_qual_level' );
			ncr_update_meta( $post_id, 'qual_level', array_key_exists( $ql, ncr_qualification_levels() ) ? $ql : '' );
		}
		if ( isset( $_POST['ncr_dbs_level'] ) ) {
			$level = self::p( 'ncr_dbs_level' );
			ncr_update_meta( $post_id, 'dbs_level', array_key_exists( $level, ncr_dbs_levels() ) ? $level : '' );
		}
		if ( isset( $_POST['ncr_dbs_number'] ) ) {
			ncr_update_meta( $post_id, 'dbs_number', preg_replace( '/\D/', '', self::p( 'ncr_dbs_number' ) ) );
		}
		if ( isset( $_POST['ncr_availability_status'] ) ) {
			$modes = array_values( array_intersect( (array) wp_unslash( $_POST['ncr_modes'] ?? array() ), array( 'in_person', 'online' ) ) );
			ncr_update_meta( $post_id, 'modes', $modes );
			ncr_update_meta( $post_id, 'online', in_array( 'online', $modes, true ) ? 1 : 0 );
			ncr_update_meta( $post_id, 'in_person', in_array( 'in_person', $modes, true ) ? 1 : 0 );
			ncr_update_meta( $post_id, 'client_groups', array_values( array_intersect( (array) wp_unslash( $_POST['ncr_client_groups'] ?? array() ), array_keys( ncr_client_groups() ) ) ) );
			ncr_update_meta( $post_id, 'days', array_values( array_intersect( (array) wp_unslash( $_POST['ncr_days'] ?? array() ), array_keys( ncr_days() ) ) ) );
			ncr_update_meta( $post_id, 'times', array_values( array_intersect( (array) wp_unslash( $_POST['ncr_times'] ?? array() ), array_keys( ncr_times_of_day() ) ) ) );
		}
		$verified = self::p( 'ncr_dbs_verified_date' );
		if ( $verified && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $verified ) ) {
			ncr_update_meta( $post_id, 'dbs_verified_date', $verified );
		}

		// Checks: keep who ticked each one and when.
		$old_checks = (array) ncr_meta( $post_id, 'checks', array() );
		$posted     = isset( $_POST['ncr_checks'] ) ? array_map( 'sanitize_key', array_keys( (array) wp_unslash( $_POST['ncr_checks'] ) ) ) : array();
		$checks     = array();
		$user       = wp_get_current_user()->display_name;
		foreach ( ncr_review_checks() as $k => $label ) {
			if ( in_array( $k, $posted, true ) ) {
				$checks[ $k ] = ! empty( $old_checks[ $k ] ) && is_array( $old_checks[ $k ] ) ? $old_checks[ $k ] : array( 'by' => $user, 'at' => current_time( 'mysql' ) );
				if ( empty( $old_checks[ $k ] ) ) {
					self::log( $post_id, 'Check completed: ' . $label );
				}
			}
		}
		ncr_update_meta( $post_id, 'checks', $checks );

		$action = self::p( 'ncr_action' );
		$reason = isset( $_POST['ncr_reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ncr_reason'] ) ) : '';

		switch ( $action ) {
			case 'approve':
				$missing = array_diff_key( ncr_review_checks(), $checks );
				if ( $missing ) {
					/* translators: %s: list of checks */
					self::notice( 'error', sprintf( __( 'Not approved. These checks are still to do: %s', 'neurocoach-register' ), implode( '; ', $missing ) ) );
					return;
				}
				if ( ! ncr_meta( $post_id, 'dbs_level' ) || ! ncr_meta( $post_id, 'dbs_number' ) || ! ncr_meta( $post_id, 'dbs_issue_date' ) ) {
					self::notice( 'error', __( 'Not approved. Enter the DBS level, certificate number and date of issue first.', 'neurocoach-register' ) );
					return;
				}
				$verified = ncr_meta( $post_id, 'dbs_verified_date', current_time( 'Y-m-d' ) );
				ncr_update_meta( $post_id, 'status', 'approved' );
				ncr_update_meta( $post_id, 'approved_date', current_time( 'Y-m-d' ) );
				ncr_update_meta( $post_id, 'approved_by', $user );
				ncr_update_meta( $post_id, 'recheck_due', gmdate( 'Y-m-d', strtotime( $verified . ' +' . (int) NCR_Settings::get( 'recheck_months' ) . ' months' ) ) );
				self::set_post_status( $post_id, 'publish' );
				self::log( $post_id, 'Approved and published' );
				self::maybe_delete_dbs_file( $post_id );
				NCR_Emails::approved( $post_id );
				do_action( 'ncr_coach_approved', $post_id );
				self::notice( 'success', __( 'Approved. The coach is now on the public register and has been emailed.', 'neurocoach-register' ) );
				break;

			case 'recheck':
				$verified = ncr_meta( $post_id, 'dbs_verified_date', current_time( 'Y-m-d' ) );
				ncr_update_meta( $post_id, 'recheck_due', gmdate( 'Y-m-d', strtotime( $verified . ' +' . (int) NCR_Settings::get( 'recheck_months' ) . ' months' ) ) );
				self::log( $post_id, 'DBS re-check recorded (verified ' . $verified . ')' );
				self::maybe_delete_dbs_file( $post_id );
				self::notice( 'success', __( 'DBS re-check recorded and the next due date updated.', 'neurocoach-register' ) );
				break;

			case 'reject':
			case 'suspend':
				if ( '' === trim( $reason ) ) {
					self::notice( 'error', __( 'Add a message to the applicant explaining the decision.', 'neurocoach-register' ) );
					return;
				}
				ncr_update_meta( $post_id, 'status', 'reject' === $action ? 'rejected' : 'suspended' );
				self::set_post_status( $post_id, 'draft' );
				self::log( $post_id, ( 'reject' === $action ? 'Rejected: ' : 'Suspended: ' ) . $reason );
				if ( 'reject' === $action ) {
					self::maybe_delete_dbs_file( $post_id );
					NCR_Emails::rejected( $post_id, $reason );
				} else {
					NCR_Emails::suspended( $post_id, $reason );
				}
				do_action( 'ncr_coach_' . ( 'reject' === $action ? 'rejected' : 'suspended' ), $post_id, $reason );
				self::notice( 'success', 'reject' === $action ? __( 'Application rejected and the applicant emailed.', 'neurocoach-register' ) : __( 'Listing suspended and the coach emailed.', 'neurocoach-register' ) );
				break;
		}
	}

	public static function delete_files( $post_id ) {
		if ( NCR_CPT === get_post_type( $post_id ) ) {
			NCR_Files::delete( $post_id, 'cert' );
			NCR_Files::delete( $post_id, 'dbs' );
		}
	}
}
