<?php
/**
 * Public side: [neurocoach_register] filterable directory, [neurocoach_verify]
 * registration ID lookup, coach record pages, and the [neurocoach_landing] page.
 *
 * Public pages show DBS as a verified status with the date checked. DBS
 * certificate numbers, dates of birth and documents are never output here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Public {

	/** True while the plugin renders its own avatar, so the theme's large featured image can be hidden on records. */
	private static $own_avatar = false;

	public static function init() {
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'hide_theme_thumbnail' ), 10, 2 );
		add_shortcode( 'neurocoach_register', array( __CLASS__, 'register_shortcode' ) );
		add_shortcode( 'neurocoach_landing', array( __CLASS__, 'landing_shortcode' ) );
		add_shortcode( 'neurocoach_verify', array( __CLASS__, 'verify_shortcode' ) );
		add_shortcode( 'neurocoach_welcome_guide', array( __CLASS__, 'guide_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_filter( 'the_content', array( __CLASS__, 'profile_content' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
	}

	public static function register_assets() {
		wp_register_style( 'ncr-public', NCR_URL . 'assets/css/ncr-public.css', array(), NCR_VERSION );
		wp_register_script( 'ncr-form', NCR_URL . 'assets/js/ncr-form.js', array(), NCR_VERSION, true );
		if ( is_singular( NCR_CPT ) ) {
			wp_enqueue_style( 'ncr-public' );
		}
		$post = get_post();
		if ( $post && is_singular() && preg_match( '/\[neurocoach_(apply|register|landing|verify|welcome_guide)/', $post->post_content ) ) {
			self::enqueue();
		}
	}

	public static function enqueue() {
		wp_enqueue_style( 'ncr-public' );
		wp_enqueue_script( 'ncr-form' );
	}

	public static function body_class( $classes ) {
		if ( is_singular( NCR_CPT ) ) {
			$classes[] = 'ncr-profile-page';
		}
		return $classes;
	}

	/** Keep the private DBS completion links out of search engines. */
	public static function robots( $robots ) {
		if ( isset( $_GET['ncr_dbs'] ) || isset( $_GET['ncr_submitted'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/* ---------------- Shared bits ---------------- */

	public static function hide_theme_thumbnail( $html, $post_id ) {
		if ( ! self::$own_avatar && is_singular( NCR_CPT ) && (int) $post_id === get_queried_object_id() ) {
			return '';
		}
		return $html;
	}

	public static function initials( $name ) {
		$parts = preg_split( '/\s+/', trim( $name ) );
		$first = mb_substr( $parts[0] ?? '', 0, 1 );
		$last  = count( $parts ) > 1 ? mb_substr( end( $parts ), 0, 1 ) : '';
		return mb_strtoupper( $first . $last );
	}

	public static function avatar( $post_id, $size = 'thumbnail' ) {
		if ( has_post_thumbnail( $post_id ) ) {
			self::$own_avatar = true;
			$img              = get_the_post_thumbnail( $post_id, $size, array( 'class' => 'ncr-avatar', 'alt' => '' ) );
			self::$own_avatar = false;
			return $img;
		}
		return '<span class="ncr-avatar ncr-avatar--initials" aria-hidden="true">' . esc_html( self::initials( get_the_title( $post_id ) ) ) . '</span>';
	}

	public static function location( $post_id ) {
		$bits = array_filter( array( ncr_meta( $post_id, 'town' ), ncr_meta( $post_id, 'postcode_district' ) ) );
		$loc  = implode( ' ', $bits );
		$reg  = ncr_meta( $post_id, 'region' );
		return trim( $loc . ( $reg ? ', ' . $reg : '' ), ', ' );
	}

	public static function modes( $post_id ) {
		$out = array();
		if ( ncr_meta( $post_id, 'in_person' ) ) {
			$out[] = __( 'In person', 'neurocoach-register' );
		}
		if ( ncr_meta( $post_id, 'online' ) ) {
			$out[] = __( 'Online (UK-wide)', 'neurocoach-register' );
		}
		return $out;
	}

	public static function client_group_labels( $post_id ) {
		return array_values( array_intersect_key( ncr_client_groups(), array_flip( (array) ncr_meta( $post_id, 'client_groups', array() ) ) ) );
	}

	public static function qualification_label( $post_id ) {
		$levels = ncr_qualification_levels();
		$level  = ncr_meta( $post_id, 'qual_level' );
		return isset( $levels[ $level ] ) && 'other' !== $level ? $levels[ $level ] : '';
	}

	public static function dbs_label( $post_id ) {
		$level = ncr_meta( $post_id, 'dbs_level' );
		return 'enhanced_barred' === $level ? __( 'Enhanced DBS & barred list checked', 'neurocoach-register' ) : ( 'enhanced' === $level ? __( 'Enhanced DBS checked', 'neurocoach-register' ) : ( ncr_dbs_levels()[ $level ] ?? __( 'DBS checked', 'neurocoach-register' ) ) );
	}

	/** Active, or renewal overdue when the re-check date has passed. */
	public static function registration_state( $post_id ) {
		$due = ncr_meta( $post_id, 'recheck_due' );
		return ( $due && $due < current_time( 'Y-m-d' ) ) ? 'overdue' : 'active';
	}

	public static function status_pill( $post_id ) {
		if ( 'overdue' === self::registration_state( $post_id ) ) {
			return '<span class="ncr-pill-status ncr-pill-status--warn">' . esc_html__( 'Renewal overdue', 'neurocoach-register' ) . '</span>';
		}
		return '<span class="ncr-pill-status ncr-pill-status--ok"><span class="ncr-dot" aria-hidden="true"></span>' . esc_html__( 'Active registration', 'neurocoach-register' ) . '</span>';
	}

	public static function dbs_pill( $post_id ) {
		return '<span class="ncr-pill-dbs"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M10 1.8l6.5 2.6v4.9c0 4.1-2.8 7.6-6.5 8.9-3.7-1.3-6.5-4.8-6.5-8.9V4.4z" fill="currentColor" opacity=".2"/><path d="M6.8 10l2.2 2.2 4.2-4.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>' . esc_html( self::dbs_label( $post_id ) ) . '</span>';
	}

	public static function availability_text( $post_id ) {
		$status = ncr_meta( $post_id, 'availability_status', 'accepting' );
		return '<span class="ncr-avail ncr-avail--' . esc_attr( $status ) . '">' . esc_html( ncr_availability_statuses()[ $status ] ?? '' ) . '</span>';
	}

	public static function reg_id( $post_id ) {
		return '<span class="ncr-regid">' . esc_html( ncr_meta( $post_id, 'reference' ) ) . '</span>';
	}

	/* ---------------- Directory row ---------------- */

	public static function row( $p ) {
		$id     = $p->ID;
		$qual   = self::qualification_label( $id );
		$focus  = array_merge( self::client_group_labels( $id ), array_slice( array_filter( array_map( 'trim', explode( ',', (string) ncr_meta( $id, 'specialisms' ) ) ) ), 0, 3 ) );
		$html   = '<li class="ncr-row-item"><article class="ncr-record-row" aria-labelledby="ncr-row-' . esc_attr( $id ) . '">';
		$html  .= '<div class="ncr-record-row__who">' . self::avatar( $id ) . '<div>';
		$html  .= '<h3 class="ncr-record-row__name" id="ncr-row-' . esc_attr( $id ) . '"><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
		$html  .= '<p class="ncr-record-row__id">' . esc_html__( 'Registration', 'neurocoach-register' ) . ' ' . self::reg_id( $id ) . '</p></div></div>';
		$html  .= '<div class="ncr-record-row__creds">';
		$html  .= '<p class="ncr-qual"><span class="ncr-qual__level">' . esc_html( $qual ? $qual : __( 'Qualification verified', 'neurocoach-register' ) ) . '</span> ' . esc_html( ncr_meta( $id, 'cert_title' ) ) . '</p>';
		$html  .= '<p class="ncr-record-row__pills">' . self::dbs_pill( $id ) . self::status_pill( $id ) . '</p>';
		/* translators: %s: date */
		$html  .= '<p class="ncr-record-row__checked">' . esc_html( sprintf( __( 'DBS verified %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $id, 'dbs_verified_date' ) ) ) ) . '</p></div>';
		$html  .= '<div class="ncr-record-row__practice"><p><strong>' . esc_html( self::location( $id ) ) . '</strong><br>' . esc_html( implode( ' · ', self::modes( $id ) ) ) . '</p>';
		if ( $focus ) {
			$html .= '<p class="ncr-record-row__focus">' . esc_html( implode( ', ', $focus ) ) . '</p>';
		}
		$html .= '<p>' . self::availability_text( $id ) . '</p></div>';
		$html .= '<div class="ncr-record-row__action"><a class="ncr-btn ncr-btn--secondary" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'View full record', 'neurocoach-register' ) . '<span class="screen-reader-text"> ' . esc_html( get_the_title( $id ) ) . '</span></a></div>';
		return $html . '</article></li>';
	}

	/* ---------------- Verify by registration ID ---------------- */

	public static function verify_panel( $heading_level = 2 ) {
		$value = isset( $_GET['ncr_verify'] ) ? sanitize_text_field( wp_unslash( $_GET['ncr_verify'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$h     = 'h' . (int) $heading_level;
		$html  = '<section class="ncr-verify" id="ncr-verify" aria-labelledby="ncr-verify-title">';
		$html .= '<' . $h . ' id="ncr-verify-title" class="ncr-verify__title">' . esc_html__( 'Verify a registration ID', 'neurocoach-register' ) . '</' . $h . '>';
		$html .= '<p class="ncr-verify__hint">' . esc_html__( 'Been given a registration number by a practitioner? Check it is real and active.', 'neurocoach-register' ) . '</p>';
		$html .= '<form method="get" action="' . esc_url( strtok( (string) get_permalink(), '?' ) ) . '#ncr-verify" class="ncr-verify__form">';
		$html .= '<label for="ncr-verify-input" class="screen-reader-text">' . esc_html__( 'Registration ID', 'neurocoach-register' ) . '</label>';
		$html .= '<input id="ncr-verify-input" type="text" name="ncr_verify" value="' . esc_attr( $value ) . '" placeholder="NCR-2026-000142" autocomplete="off" spellcheck="false" inputmode="text">';
		$html .= '<button type="submit" class="ncr-btn">' . esc_html__( 'Verify', 'neurocoach-register' ) . '</button></form>';
		if ( '' !== $value ) {
			$html .= self::verify_result( $value );
		}
		return $html . '</section>';
	}

	public static function verify_result( $value ) {
		$id = ncr_find_by_reference( $value );
		if ( ! $id ) {
			/* translators: %s: registration ID */
			return '<div class="ncr-verify__result ncr-verify__result--none" role="status"><p><strong>' . esc_html( sprintf( __( 'No active registration found for %s.', 'neurocoach-register' ), strtoupper( $value ) ) ) . '</strong></p><p>' . esc_html__( 'Check the ID for typing errors. The practitioner may not be registered, or their registration may have lapsed or been removed. Do not commission support until this is resolved.', 'neurocoach-register' ) . '</p></div>';
		}
		$overdue = 'overdue' === self::registration_state( $id );
		$html    = '<div class="ncr-verify__result ncr-verify__result--' . ( $overdue ? 'warn' : 'ok' ) . '" role="status">';
		$html   .= '<p class="ncr-verify__state">' . self::status_pill( $id ) . '</p>';
		$html   .= '<dl class="ncr-dl ncr-dl--compact">';
		$html   .= '<dt>' . esc_html__( 'Name', 'neurocoach-register' ) . '</dt><dd>' . esc_html( get_the_title( $id ) ) . '</dd>';
		$html   .= '<dt>' . esc_html__( 'Registration', 'neurocoach-register' ) . '</dt><dd>' . self::reg_id( $id ) . '</dd>';
		$html   .= '<dt>' . esc_html__( 'Qualification', 'neurocoach-register' ) . '</dt><dd>' . esc_html( trim( self::qualification_label( $id ) . ' ' . ncr_meta( $id, 'cert_title' ) ) ) . '</dd>';
		/* translators: %s: date */
		$html   .= '<dt>' . esc_html__( 'Safeguarding', 'neurocoach-register' ) . '</dt><dd>' . esc_html( self::dbs_label( $id ) . ' · ' . sprintf( __( 'verified %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $id, 'dbs_verified_date' ) ) ) ) . '</dd>';
		$html   .= '<dt>' . esc_html__( 'Renewal due', 'neurocoach-register' ) . '</dt><dd>' . esc_html( ncr_format_date( ncr_meta( $id, 'recheck_due' ) ) ) . '</dd>';
		$html   .= '</dl><p><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'View full record', 'neurocoach-register' ) . ' →</a></p>';
		/* translators: %s: date */
		return $html . '<p class="ncr-verify__asof">' . esc_html( sprintf( __( 'Checked against the register on %s.', 'neurocoach-register' ), date_i18n( get_option( 'date_format' ) . ' H:i' ) ) ) . '</p></div>';
	}

	public static function verify_shortcode() {
		self::enqueue();
		return '<div class="ncr">' . self::verify_panel() . '</div>';
	}

	/* ---------------- Directory ---------------- */

	private static function get_list( $key, $allowed ) {
		$v = isset( $_GET[ $key ] ) ? (array) wp_unslash( $_GET[ $key ] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
		return array_values( array_intersect( array_map( 'sanitize_key', $v ), $allowed ) );
	}

	public static function register_shortcode( $atts ) {
		self::enqueue();
		$atts = shortcode_atts( array( 'per_page' => 15 ), $atts, 'neurocoach_register' );
		// phpcs:disable WordPress.Security.NonceVerification
		$q      = isset( $_GET['ncr_q'] ) ? sanitize_text_field( wp_unslash( $_GET['ncr_q'] ) ) : '';
		$loc    = isset( $_GET['ncr_loc'] ) ? sanitize_text_field( wp_unslash( $_GET['ncr_loc'] ) ) : '';
		$region = isset( $_GET['ncr_region'] ) && in_array( wp_unslash( $_GET['ncr_region'] ), ncr_uk_regions(), true ) ? sanitize_text_field( wp_unslash( $_GET['ncr_region'] ) ) : '';
		$remote = ! empty( $_GET['ncr_remote'] );
		$avail  = ! empty( $_GET['ncr_avail'] );
		$groups = self::get_list( 'ncr_group', array_keys( ncr_client_groups() ) );
		$quals  = self::get_list( 'ncr_qual', array_keys( ncr_qualification_levels() ) );
		$dbs    = self::get_list( 'ncr_dbs', array( 'enhanced', 'enhanced_barred' ) );
		$paged  = isset( $_GET['ncr_page'] ) ? max( 1, absint( $_GET['ncr_page'] ) ) : 1;
		// phpcs:enable

		$mq = array(
			'relation' => 'AND',
			array( 'key' => '_ncr_status', 'value' => 'approved' ),
		);
		if ( '' !== $loc ) {
			$mq[] = array(
				'relation' => 'OR',
				array( 'key' => '_ncr_town', 'value' => $loc, 'compare' => 'LIKE' ),
				array( 'key' => '_ncr_region', 'value' => $loc, 'compare' => 'LIKE' ),
				array( 'key' => '_ncr_postcode_district', 'value' => '^' . preg_quote( strtoupper( preg_replace( '/\s.*/', '', $loc ) ), '' ), 'compare' => 'REGEXP' ),
			);
		}
		if ( $region ) {
			$mq[] = array( 'key' => '_ncr_region', 'value' => $region );
		}
		if ( $remote ) {
			$mq[] = array( 'key' => '_ncr_online', 'value' => '1' );
		}
		if ( $avail ) {
			$mq[] = array( 'key' => '_ncr_availability_status', 'value' => 'accepting' );
		}
		if ( $groups ) {
			$or = array( 'relation' => 'OR' );
			foreach ( $groups as $g ) {
				$or[] = array( 'key' => '_ncr_client_groups', 'value' => '"' . $g . '"', 'compare' => 'LIKE' );
			}
			$mq[] = $or;
		}
		if ( $quals ) {
			$mq[] = array( 'key' => '_ncr_qual_level', 'value' => $quals, 'compare' => 'IN' );
		}
		if ( $dbs ) {
			$mq[] = array( 'key' => '_ncr_dbs_level', 'value' => $dbs, 'compare' => 'IN' );
		}

		$args = array(
			'post_type'      => NCR_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => (int) $atts['per_page'],
			'paged'          => $paged,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_query'     => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		if ( '' !== $q ) {
			$base   = array( 'post_type' => NCR_CPT, 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500 );
			$by_id  = ncr_find_by_reference( $q );
			$ids    = array_merge(
				array( 0, $by_id ),
				get_posts( $base + array( 's' => $q ) ),
				get_posts( $base + array( 'meta_query' => array( array( 'key' => '_ncr_specialisms', 'value' => $q, 'compare' => 'LIKE' ) ) ) ) // phpcs:ignore WordPress.DB.SlowDBQuery
			);
			$args['post__in'] = array_unique( $ids );
		}
		$query  = new WP_Query( apply_filters( 'ncr_register_query_args', $args ) );
		$action = strtok( (string) get_permalink(), '?' );
		$active = ( '' !== $q || '' !== $loc || $region || $remote || $avail || $groups || $quals || $dbs );

		$html  = '<div class="ncr ncr-register">';
		// The search bar and the filters belong to one form (via the form attribute), so searching keeps the filters.
		$html .= '<div class="ncr-searchbar" role="search" aria-label="' . esc_attr__( 'Search the register', 'neurocoach-register' ) . '">';
		$html .= '<div class="ncr-searchbar__field"><label for="ncr-q">' . esc_html__( 'Name, registration ID or specialism', 'neurocoach-register' ) . '</label><input id="ncr-q" form="ncr-dir" type="search" name="ncr_q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'e.g. NCR-2026-000142 or ADHD', 'neurocoach-register' ) . '"></div>';
		$html .= '<div class="ncr-searchbar__field"><label for="ncr-loc">' . esc_html__( 'Town or postcode area', 'neurocoach-register' ) . '</label><input id="ncr-loc" form="ncr-dir" type="search" name="ncr_loc" value="' . esc_attr( $loc ) . '" placeholder="' . esc_attr__( 'e.g. Leeds or LS6', 'neurocoach-register' ) . '"></div>';
		$html .= '<button type="submit" form="ncr-dir" class="ncr-btn ncr-btn--lg">' . esc_html__( 'Search the register', 'neurocoach-register' ) . '</button></div>';

		$html .= '<div class="ncr-directory">';
		$html .= '<aside class="ncr-filters">';
		$html .= self::verify_panel();
		$html .= '<form id="ncr-dir" method="get" action="' . esc_url( $action ) . '" aria-label="' . esc_attr__( 'Filter results', 'neurocoach-register' ) . '">';
		$html .= '<details class="ncr-filters__box" open><summary>' . esc_html__( 'Filter results', 'neurocoach-register' ) . '</summary>';

		$html .= '<div class="ncr-filter"><label for="ncr-region-f" class="ncr-filter__title">' . esc_html__( 'Region', 'neurocoach-register' ) . '</label><select id="ncr-region-f" name="ncr_region"><option value="">' . esc_html__( 'All of the UK', 'neurocoach-register' ) . '</option>';
		foreach ( ncr_uk_regions() as $r ) {
			$html .= '<option ' . selected( $region, $r, false ) . '>' . esc_html( $r ) . '</option>';
		}
		$html .= '</select><label class="ncr-check-row"><input type="checkbox" name="ncr_remote" value="1" ' . checked( $remote, true, false ) . '> ' . esc_html__( 'Works remotely (online)', 'neurocoach-register' ) . '</label></div>';

		$html .= self::checkbox_filter( __( 'Client group', 'neurocoach-register' ), 'ncr_group', ncr_client_groups(), $groups );
		$html .= self::checkbox_filter( __( 'DBS status', 'neurocoach-register' ), 'ncr_dbs', array( 'enhanced' => __( 'Enhanced DBS', 'neurocoach-register' ), 'enhanced_barred' => __( 'Enhanced DBS with barred list', 'neurocoach-register' ) ), $dbs );
		$quals_list = ncr_qualification_levels();
		unset( $quals_list['other'] );
		$html .= self::checkbox_filter( __( 'Qualification level', 'neurocoach-register' ), 'ncr_qual', $quals_list, $quals );
		$html .= '<fieldset class="ncr-filter"><legend class="ncr-filter__title">' . esc_html__( 'Availability', 'neurocoach-register' ) . '</legend><label class="ncr-check-row"><input type="checkbox" name="ncr_avail" value="1" ' . checked( $avail, true, false ) . '> ' . esc_html__( 'Accepting new clients', 'neurocoach-register' ) . '</label></fieldset>';
		$html .= '<div class="ncr-filters__actions"><button type="submit" class="ncr-btn">' . esc_html__( 'Apply filters', 'neurocoach-register' ) . '</button>';
		if ( $active ) {
			$html .= '<a href="' . esc_url( $action ) . '">' . esc_html__( 'Clear all', 'neurocoach-register' ) . '</a>';
		}
		$html .= '</div></details></form></aside>';

		$total = (int) $query->found_posts;
		$html .= '<div class="ncr-results">';
		/* translators: %s: number of practitioners */
		$html .= '<div class="ncr-results__head"><p class="ncr-results__count" role="status"><strong>' . esc_html( sprintf( _n( '%s registered practitioner', '%s registered practitioners', $total, 'neurocoach-register' ), number_format_i18n( $total ) ) ) . '</strong>' . ( $active ? ' ' . esc_html__( 'match your search', 'neurocoach-register' ) : '' ) . '</p>';
		/* translators: %s: date */
		$html .= '<p class="ncr-results__asof">' . esc_html( sprintf( __( 'Register correct as of %s', 'neurocoach-register' ), date_i18n( get_option( 'date_format' ) ) ) ) . '</p></div>';

		if ( $query->have_posts() ) {
			$html .= '<ul class="ncr-rows">';
			foreach ( $query->posts as $p ) {
				$html .= self::row( $p );
			}
			$html .= '</ul>';
		} else {
			$html .= '<div class="ncr-empty"><p><strong>' . esc_html__( 'No registered practitioners match your search.', 'neurocoach-register' ) . '</strong></p><p>' . esc_html__( 'Try a wider area, remove a filter, or include practitioners who work remotely.', 'neurocoach-register' ) . '</p></div>';
		}

		if ( $query->max_num_pages > 1 ) {
			$html .= '<nav class="ncr-pagination" aria-label="' . esc_attr__( 'Results pages', 'neurocoach-register' ) . '">';
			for ( $i = 1; $i <= $query->max_num_pages; $i++ ) {
				$html .= $i === $paged ? '<span aria-current="page">' . $i . '</span>' : '<a href="' . esc_url( add_query_arg( 'ncr_page', $i ) ) . '">' . $i . '</a>';
			}
			$html .= '</nav>';
		}
		$html .= '<p class="ncr-results__note">' . esc_html__( 'DBS certificate numbers are never published. Each record shows the level of check and the date the register verified it.', 'neurocoach-register' ) . '</p>';
		$html .= '</div></div>';
		return $html . '</div>';
	}

	private static function checkbox_filter( $title, $name, $options, $selected ) {
		$html = '<fieldset class="ncr-filter"><legend class="ncr-filter__title">' . esc_html( $title ) . '</legend>';
		foreach ( $options as $k => $label ) {
			$html .= '<label class="ncr-check-row"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $k ) . '" ' . checked( in_array( $k, $selected, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		return $html . '</fieldset>';
	}

	/* ---------------- Coach record ---------------- */

	public static function profile_content( $content ) {
		if ( ! is_singular( NCR_CPT ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$id = get_the_ID();
		if ( 'approved' !== ncr_meta( $id, 'status' ) ) {
			return current_user_can( NCR_CAP ) ? '<p class="ncr-notice">' . esc_html__( 'Preview: this practitioner is not on the public register.', 'neurocoach-register' ) . '</p>' . $content : '';
		}
		$days   = (array) ncr_meta( $id, 'days', array() );
		$times  = (array) ncr_meta( $id, 'times', array() );
		$specs  = array_filter( array_map( 'trim', explode( ',', (string) ncr_meta( $id, 'specialisms' ) ) ) );
		$groups = self::client_group_labels( $id );

		$html  = '<div class="ncr ncr-record">';
		$html .= '<nav class="ncr-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'neurocoach-register' ) . '"><a href="' . esc_url( ncr_page_url( 'landing_page' ) ) . '">' . esc_html__( 'Home', 'neurocoach-register' ) . '</a> <span aria-hidden="true">›</span> <a href="' . esc_url( ncr_page_url( 'register_page' ) ) . '">' . esc_html__( 'Search the register', 'neurocoach-register' ) . '</a> <span aria-hidden="true">›</span> <span aria-current="page">' . esc_html( get_the_title( $id ) ) . '</span></nav>';
		$html .= '<header class="ncr-record__head">' . self::avatar( $id, 'medium' ) . '<div>';
		if ( NCR_Layout::active() ) {
			$html .= '<h1 class="ncr-record__name">' . esc_html( get_the_title( $id ) ) . '</h1>';
		}
		$html .= '<p class="ncr-record__id">' . esc_html__( 'Registration', 'neurocoach-register' ) . ' ' . self::reg_id( $id ) . '</p>';
		$html .= '<p class="ncr-record-row__pills">' . self::status_pill( $id ) . self::dbs_pill( $id ) . '</p></div></header>';

		$html .= '<div class="ncr-record__body"><div class="ncr-record__main">';
		$html .= '<section class="ncr-recordbox" aria-labelledby="ncr-rec-reg"><h2 id="ncr-rec-reg">' . esc_html__( 'Register record', 'neurocoach-register' ) . '</h2><dl class="ncr-dl">';
		$html .= '<dt>' . esc_html__( 'Registration number', 'neurocoach-register' ) . '</dt><dd>' . self::reg_id( $id ) . '</dd>';
		$html .= '<dt>' . esc_html__( 'Status', 'neurocoach-register' ) . '</dt><dd>' . self::status_pill( $id ) . '</dd>';
		/* translators: %s: date */
		$html .= '<dt>' . esc_html__( 'On the register since', 'neurocoach-register' ) . '</dt><dd>' . esc_html( ncr_format_date( ncr_meta( $id, 'approved_date' ) ) ) . '</dd>';
		$html .= '<dt>' . esc_html__( 'Qualification', 'neurocoach-register' ) . '</dt><dd>' . esc_html( ncr_meta( $id, 'cert_title' ) ) . ( self::qualification_label( $id ) ? '<br><span class="ncr-qual__level">' . esc_html( self::qualification_label( $id ) ) . '</span>' : '' ) . '<br><small>' . esc_html( sprintf( /* translators: %s: awarding body */ __( 'Awarded by %s · verified with the awarding body', 'neurocoach-register' ), ncr_meta( $id, 'cert_body' ) ) ) . '</small></dd>';
		$html .= '<dt>' . esc_html__( 'Safeguarding', 'neurocoach-register' ) . '</dt><dd>' . esc_html( self::dbs_label( $id ) ) . '<br><small>' . esc_html( sprintf( /* translators: %s: date */ __( 'Verified by the register on %s', 'neurocoach-register' ), ncr_format_date( ncr_meta( $id, 'dbs_verified_date' ) ) ) ) . '</small></dd>';
		$html .= '<dt>' . esc_html__( 'Safeguarding renewal due', 'neurocoach-register' ) . '</dt><dd>' . esc_html( ncr_format_date( ncr_meta( $id, 'recheck_due' ) ) ) . '</dd>';
		$html .= '</dl><p class="ncr-recordbox__note">' . esc_html__( 'DBS certificate numbers and disclosure details are not published, in line with UK GDPR.', 'neurocoach-register' ) . '</p></section>';

		$html .= '<section class="ncr-record__about" aria-labelledby="ncr-rec-about"><h2 id="ncr-rec-about">' . esc_html__( 'About this practitioner', 'neurocoach-register' ) . '</h2><div class="ncr-record__bio">' . $content . '</div>';
		$html .= '<p class="ncr-record__bionote">' . esc_html__( 'Written by the practitioner and reviewed by the register.', 'neurocoach-register' ) . '</p></section></div>';

		$html .= '<aside class="ncr-record__side"><section class="ncr-recordbox" aria-labelledby="ncr-rec-practice"><h2 id="ncr-rec-practice">' . esc_html__( 'Practice', 'neurocoach-register' ) . '</h2><dl class="ncr-dl ncr-dl--stack">';
		$html .= '<dt>' . esc_html__( 'Location', 'neurocoach-register' ) . '</dt><dd>' . esc_html( self::location( $id ) ) . '</dd>';
		$html .= '<dt>' . esc_html__( 'Sessions', 'neurocoach-register' ) . '</dt><dd>' . esc_html( implode( ', ', self::modes( $id ) ) ) . '</dd>';
		if ( $groups ) {
			$html .= '<dt>' . esc_html__( 'Works with', 'neurocoach-register' ) . '</dt><dd>' . esc_html( implode( ', ', $groups ) ) . '</dd>';
		}
		if ( $specs ) {
			$html .= '<dt>' . esc_html__( 'Practice focus', 'neurocoach-register' ) . '</dt><dd><ul class="ncr-tags">';
			foreach ( $specs as $s ) {
				$html .= '<li>' . esc_html( $s ) . '</li>';
			}
			$html .= '</ul></dd>';
		}
		$html .= '<dt>' . esc_html__( 'Availability', 'neurocoach-register' ) . '</dt><dd>' . self::availability_text( $id );
		if ( $days ) {
			$html .= '<ul class="ncr-days">';
			foreach ( ncr_days() as $k => $label ) {
				$on    = in_array( $k, $days, true );
				$html .= '<li class="' . ( $on ? 'is-on' : '' ) . '"><span class="screen-reader-text">' . esc_html( $label . ': ' . ( $on ? __( 'available', 'neurocoach-register' ) : __( 'not available', 'neurocoach-register' ) ) ) . '</span><span aria-hidden="true">' . esc_html( mb_substr( $label, 0, 2 ) ) . '</span></li>';
			}
			$html .= '</ul>';
		}
		if ( $times ) {
			$html .= '<span class="ncr-times">' . esc_html( implode( ', ', array_intersect_key( ncr_times_of_day(), array_flip( $times ) ) ) ) . '</span>';
		}
		if ( ncr_meta( $id, 'availability_notes' ) ) {
			$html .= '<small class="ncr-times">' . esc_html( ncr_meta( $id, 'availability_notes' ) ) . '</small>';
		}
		$html .= '</dd></dl>';
		$contact = '';
		if ( ncr_meta( $id, 'public_email' ) ) {
			$contact .= '<a class="ncr-btn" href="mailto:' . esc_attr( antispambot( ncr_meta( $id, 'public_email' ) ) ) . '">' . esc_html__( 'Email practitioner', 'neurocoach-register' ) . '</a>';
		}
		if ( ncr_meta( $id, 'website' ) ) {
			$contact .= '<a class="ncr-btn ncr-btn--secondary" href="' . esc_url( ncr_meta( $id, 'website' ) ) . '" target="_blank" rel="noopener nofollow">' . esc_html__( 'Practitioner website', 'neurocoach-register' ) . '</a>';
		}
		$html .= $contact ? '<p class="ncr-contact">' . $contact . '</p>' : '';
		$html .= '</section>';
		$complaints = NCR_Settings::get( 'complaints_url' );
		$html .= '<section class="ncr-recordbox ncr-recordbox--quiet"><h2>' . esc_html__( 'Concerned about a practitioner?', 'neurocoach-register' ) . '</h2><p>' . esc_html__( 'If you have a safeguarding concern, contact the police or your local authority first. You can also tell the register so we can review this record.', 'neurocoach-register' ) . '</p>' . ( $complaints ? '<p><a href="' . esc_url( $complaints ) . '">' . esc_html__( 'Safeguarding and complaints policy', 'neurocoach-register' ) . '</a></p>' : '' ) . '</section>';
		$html .= '</aside></div></div>';
		return $html;
	}

	/* ---------------- Coach welcome guide ---------------- */

	public static function guide_shortcode() {
		self::enqueue();
		$vars = array(
			'portal_url' => NCR_Settings::get( 'portal_url' ),
			'image_url'  => NCR_URL . 'assets/img/ascrp-welcome.jpg',
			'apply_url'  => ncr_page_url( 'apply_page' ),
		);
		ob_start();
		$template = locate_template( 'neurocoach-register/welcome-guide.php' );
		include apply_filters( 'ncr_welcome_guide_template', $template ? $template : NCR_DIR . 'templates/welcome-guide.php' );
		return ob_get_clean();
	}

	/* ---------------- Landing page ---------------- */

	public static function landing_shortcode() {
		self::enqueue();
		$recent = get_posts(
			array(
				'post_type'      => NCR_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 4,
				'meta_key'       => '_ncr_approved_date', // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'        => 'meta_value',
				'order'          => 'DESC',
				'meta_query'     => array( array( 'key' => '_ncr_status', 'value' => 'approved' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$count = (int) ( new WP_Query(
			array(
				'post_type'      => NCR_CPT,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_ncr_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => 'approved', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		) )->found_posts;
		$vars = array(
			'name'         => NCR_Settings::get( 'register_name' ),
			'register_url' => ncr_page_url( 'register_page' ),
			'apply_url'    => ncr_page_url( 'apply_page' ),
			'min_level'    => ncr_dbs_levels()[ NCR_Settings::get( 'dbs_min_level' ) ],
			'recheck'      => (int) NCR_Settings::get( 'recheck_months' ),
			'count'        => $count,
			'recent'       => $recent,
			'has_partner'  => (bool) NCR_Settings::get( 'dbs_provider_url' ),
			'code_url'     => NCR_Settings::get( 'code_url' ),
			'guide_url'    => NCR_Settings::get( 'guide_page' ) ? ncr_page_url( 'guide_page' ) : '',
			'portal_url'   => NCR_Settings::get( 'portal_url' ),
			'image_url'    => NCR_URL . 'assets/img/ascrp-welcome.jpg',
		);
		ob_start();
		$template = locate_template( 'neurocoach-register/landing.php' );
		include apply_filters( 'ncr_landing_template', $template ? $template : NCR_DIR . 'templates/landing.php' );
		return ob_get_clean();
	}
}
