<?php
/**
 * Private document storage for certification and DBS uploads.
 *
 * Files are saved with random names in a folder that blocks direct web access,
 * and can only be downloaded by reviewers through an authenticated admin link.
 * Define NCR_PRIVATE_DIR in wp-config.php to keep them outside the web root
 * (recommended, and required on Nginx where .htaccess is ignored).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Files {

	public static function init() {
		add_action( 'admin_post_ncr_download', array( __CLASS__, 'download' ) );
	}

	public static function dir() {
		if ( defined( 'NCR_PRIVATE_DIR' ) && NCR_PRIVATE_DIR ) {
			return trailingslashit( NCR_PRIVATE_DIR );
		}
		$uploads = wp_upload_dir( null, false );
		return trailingslashit( $uploads['basedir'] ) . 'ncr-private/';
	}

	public static function ensure_private_dir() {
		$dir = self::dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		if ( ! file_exists( $dir . '.htaccess' ) ) {
			file_put_contents( $dir . '.htaccess', "# Neurocoach Register private documents\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
		}
		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', "<?php // Silence.\n" );
		}
		return is_dir( $dir ) && wp_is_writable( $dir );
	}

	public static function allowed_types() {
		return array(
			'pdf'  => 'application/pdf',
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
		);
	}

	/**
	 * Validates and stores one uploaded file from $_FILES.
	 *
	 * @return array|WP_Error|null Stored file info, an error, or null when nothing was uploaded.
	 */
	public static function store( $field, $label ) {
		if ( empty( $_FILES[ $field ] ) || UPLOAD_ERR_NO_FILE === (int) $_FILES[ $field ]['error'] ) {
			return null;
		}
		$file = $_FILES[ $field ]; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			/* translators: %s: document name */
			return new WP_Error( 'upload', sprintf( __( 'The %s upload failed. Please try again.', 'neurocoach-register' ), $label ) );
		}
		$max = (int) NCR_Settings::get( 'max_upload_mb' ) * MB_IN_BYTES;
		if ( $file['size'] > $max ) {
			/* translators: 1: document name, 2: size in MB */
			return new WP_Error( 'upload', sprintf( __( 'The %1$s file is larger than %2$d MB.', 'neurocoach-register' ), $label, NCR_Settings::get( 'max_upload_mb' ) ) );
		}
		$check = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::allowed_types() );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
			/* translators: %s: document name */
			return new WP_Error( 'upload', sprintf( __( 'The %s must be a PDF, JPG or PNG file.', 'neurocoach-register' ), $label ) );
		}
		if ( ! self::ensure_private_dir() ) {
			return new WP_Error( 'upload', __( 'Documents cannot be stored at the moment. Please contact us.', 'neurocoach-register' ) );
		}
		$name = wp_generate_password( 32, false ) . '.' . $check['ext'];
		if ( ! move_uploaded_file( $file['tmp_name'], self::dir() . $name ) ) {
			/* translators: %s: document name */
			return new WP_Error( 'upload', sprintf( __( 'The %s could not be saved.', 'neurocoach-register' ), $label ) );
		}
		@chmod( self::dir() . $name, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return array(
			'file' => $name,
			'type' => $check['type'],
			'name' => sanitize_file_name( $file['name'] ),
		);
	}

	public static function delete( $post_id, $key ) {
		$info = ncr_meta( $post_id, $key . '_file' );
		if ( is_array( $info ) && ! empty( $info['file'] ) ) {
			$path = self::dir() . basename( $info['file'] );
			if ( file_exists( $path ) ) {
				wp_delete_file( $path );
			}
		}
		delete_post_meta( $post_id, '_ncr_' . $key . '_file' );
	}

	public static function download_url( $post_id, $key ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'ncr_download',
					'post'   => $post_id,
					'doc'    => $key,
				),
				admin_url( 'admin-post.php' )
			),
			'ncr_download_' . $post_id . '_' . $key
		);
	}

	public static function download() {
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		$key     = isset( $_GET['doc'] ) ? sanitize_key( $_GET['doc'] ) : '';
		if ( ! current_user_can( NCR_CAP ) || ! in_array( $key, array( 'cert', 'dbs' ), true ) ) {
			wp_die( esc_html__( 'You do not have permission to view this document.', 'neurocoach-register' ), 403 );
		}
		check_admin_referer( 'ncr_download_' . $post_id . '_' . $key );
		$info = ncr_meta( $post_id, $key . '_file' );
		$path = is_array( $info ) ? self::dir() . basename( $info['file'] ) : '';
		if ( ! $path || ! file_exists( $path ) ) {
			wp_die( esc_html__( 'Document not found. It may have been deleted after review.', 'neurocoach-register' ), 404 );
		}
		NCR_Admin::log( $post_id, sprintf( 'Viewed %s document', 'dbs' === $key ? 'DBS' : 'certification' ) );
		nocache_headers();
		header( 'Content-Type: ' . $info['type'] );
		header( 'Content-Disposition: inline; filename="' . sanitize_file_name( $info['name'] ) . '"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
}
