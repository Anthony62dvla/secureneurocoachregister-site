<?php
/**
 * The register's own page layout: a governance bar, an institutional header
 * and footer, wrapped around the register pages and coach records so they
 * look the same whatever theme the site uses. Turn off in Settings to use
 * the theme's header and footer instead.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Layout {

	private static $active = false;

	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'template' ), 99 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
	}

	public static function active() {
		return self::$active;
	}

	/** Is the current request one of the register's pages? */
	public static function is_register_page() {
		if ( is_singular( NCR_CPT ) ) {
			return true;
		}
		if ( ! is_page() ) {
			return false;
		}
		$id = get_queried_object_id();
		foreach ( array( 'landing_page', 'register_page', 'apply_page', 'guide_page' ) as $k ) {
			if ( $id && (int) NCR_Settings::get( $k ) === $id ) {
				return true;
			}
		}
		return false;
	}

	public static function is_landing() {
		return is_page() && get_queried_object_id() === (int) NCR_Settings::get( 'landing_page' );
	}

	public static function template( $template ) {
		if ( ! NCR_Settings::get( 'own_layout' ) || ! self::is_register_page() ) {
			return $template;
		}
		self::$active = true;
		NCR_Public::enqueue();
		$custom = locate_template( 'neurocoach-register/layout.php' );
		return $custom ? $custom : NCR_DIR . 'templates/layout.php';
	}

	public static function body_class( $classes ) {
		if ( self::$active ) {
			$classes[] = 'ncr-layout';
		}
		return $classes;
	}

	/** Header navigation: at most four links. */
	public static function nav() {
		$landing = ncr_page_url( 'landing_page' );
		return apply_filters(
			'ncr_nav_links',
			array(
				array( __( 'Search the register', 'neurocoach-register' ), ncr_page_url( 'register_page' ), 'register_page' ),
				array( __( 'Standards & safeguarding', 'neurocoach-register' ), $landing . '#standards', '' ),
				array( __( 'For organisations & schools', 'neurocoach-register' ), $landing . '#organisations', '' ),
				array( __( 'Apply to join', 'neurocoach-register' ), ncr_page_url( 'apply_page' ), 'apply_page' ),
			)
		);
	}

	public static function logo() {
		return '<svg class="ncr-logo__mark" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><path d="M20 3l14 5.6v10.2c0 8.6-5.9 15.9-14 18.2C11.9 34.7 6 27.4 6 18.8V8.6z" fill="currentColor"/><path d="M13.5 19.8l4.6 4.6 8.6-9" fill="none" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
	}
}
