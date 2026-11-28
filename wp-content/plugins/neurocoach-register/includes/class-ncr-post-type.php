<?php
/**
 * The "Neurocoach" custom post type. One post per application.
 * Title = coach name, content = bio, featured image = optional photo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Post_Type {

	/** Set while the plugin itself approves a coach, so the publish guard lets it through. */
	public static $approving = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'guard_publish' ), 10, 2 );
	}

	public static function register() {
		$caps = array();
		foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $cap ) {
			$caps[ $cap ] = NCR_CAP;
		}
		$caps['read'] = 'read';

		register_post_type(
			NCR_CPT,
			array(
				'labels'          => array(
					'name'               => __( 'Neurocoaches', 'neurocoach-register' ),
					'singular_name'      => __( 'Neurocoach', 'neurocoach-register' ),
					'menu_name'          => __( 'Neurocoach Register', 'neurocoach-register' ),
					'all_items'          => __( 'Applications & Coaches', 'neurocoach-register' ),
					'edit_item'          => __( 'Review application', 'neurocoach-register' ),
					'add_new'            => __( 'Add manually', 'neurocoach-register' ),
					'add_new_item'       => __( 'Add a coach manually', 'neurocoach-register' ),
					'view_item'          => __( 'View public profile', 'neurocoach-register' ),
					'search_items'       => __( 'Search coaches', 'neurocoach-register' ),
					'not_found'          => __( 'No applications yet.', 'neurocoach-register' ),
					'not_found_in_trash' => __( 'No coaches in the bin.', 'neurocoach-register' ),
				),
				'public'          => true,
				'show_in_rest'    => false, // Keep private meta out of the REST API.
				'has_archive'     => false,
				'exclude_from_search' => true,
				'menu_icon'       => 'dashicons-id-alt',
				'menu_position'   => 26,
				'supports'        => array( 'title', 'editor', 'thumbnail' ),
				'rewrite'         => array( 'slug' => 'neurocoach', 'with_front' => false ),
				'capabilities'    => $caps,
				'map_meta_cap'    => false,
			)
		);
	}

	/**
	 * Stops a coach being published by the normal Publish button.
	 * Publishing only happens through the Approve action, after the checks.
	 */
	public static function guard_publish( $data, $postarr ) {
		if ( NCR_CPT !== $data['post_type'] || 'publish' !== $data['post_status'] || self::$approving ) {
			return $data;
		}
		$id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		if ( ! $id || 'approved' !== ncr_meta( $id, 'status' ) ) {
			$data['post_status'] = 'pending';
		}
		return $data;
	}
}
