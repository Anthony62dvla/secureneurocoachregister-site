<?php
/**
 * Settings page: Neurocoach Register > Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCR_Settings {

	const OPTION = 'ncr_settings';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	public static function defaults() {
		return array(
			'register_name'          => 'Secure NeuroCoach Register',
			'notify_email'           => get_option( 'admin_email' ),
			'landing_page'           => 0,
			'register_page'          => 0,
			'apply_page'             => 0,
			'privacy_url'            => function_exists( 'get_privacy_policy_url' ) ? get_privacy_policy_url() : '',
			'dbs_min_level'          => 'enhanced',
			'dbs_max_age_months'     => 36,
			'recheck_months'         => 12,
			'require_update_service' => 0,
			'dbs_provider_name'      => '',
			'dbs_provider_url'       => '',
			'dbs_provider_text'      => 'Basic checks can be requested directly from the Disclosure and Barring Service on GOV.UK. Standard and Enhanced checks have to be requested through a registered umbrella body, so we will point you to our DBS partner. Your application will be held until your certificate arrives, and your confirmation email has a private link for adding it.',
			'delete_dbs_file'        => 1,
			'auto_hide_overdue'      => 0,
			'bio_min_words'          => 50,
			'bio_max_words'          => 400,
			'max_upload_mb'          => 5,
			'cert_bodies'            => '',
			'own_layout'             => 1,
			'code_url'               => '',
			'complaints_url'         => '',
			'accessibility_url'      => '',
			'contact_email'          => '',
			'guide_page'             => 0,
			'portal_url'             => 'https://secure.deckacyportal.co.uk',
		);
	}

	public static function get( $key = null ) {
		$settings = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		if ( null === $key ) {
			return $settings;
		}
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . NCR_CPT,
			__( 'Register settings', 'neurocoach-register' ),
			__( 'Settings', 'neurocoach-register' ),
			'manage_options',
			'ncr-settings',
			array( __CLASS__, 'render' )
		);
	}

	public static function register() {
		register_setting(
			'ncr_settings_group',
			self::OPTION,
			array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) )
		);
	}

	public static function sanitize( $input ) {
		$input = (array) $input;
		$out   = self::get();

		$out['register_name']          = sanitize_text_field( $input['register_name'] ?? $out['register_name'] );
		$out['notify_email']           = sanitize_text_field( $input['notify_email'] ?? '' );
		foreach ( array( 'landing_page', 'register_page', 'apply_page', 'guide_page' ) as $k ) {
			$out[ $k ] = absint( $input[ $k ] ?? 0 );
		}
		$out['privacy_url']            = esc_url_raw( $input['privacy_url'] ?? '' );
		$out['dbs_min_level']          = array_key_exists( $input['dbs_min_level'] ?? '', ncr_dbs_levels() ) ? $input['dbs_min_level'] : 'enhanced';
		$out['dbs_max_age_months']     = max( 0, absint( $input['dbs_max_age_months'] ?? 36 ) );
		$out['recheck_months']         = max( 1, absint( $input['recheck_months'] ?? 12 ) );
		$out['require_update_service'] = empty( $input['require_update_service'] ) ? 0 : 1;
		$out['dbs_provider_name']      = sanitize_text_field( $input['dbs_provider_name'] ?? '' );
		// Keep {ref} and {email} placeholders intact.
		$out['dbs_provider_url']       = str_replace( array( '%7Bref%7D', '%7Bemail%7D' ), array( '{ref}', '{email}' ), esc_url_raw( $input['dbs_provider_url'] ?? '' ) );
		$out['dbs_provider_text']      = sanitize_textarea_field( $input['dbs_provider_text'] ?? '' );
		$out['delete_dbs_file']        = empty( $input['delete_dbs_file'] ) ? 0 : 1;
		$out['auto_hide_overdue']      = empty( $input['auto_hide_overdue'] ) ? 0 : 1;
		$out['bio_min_words']          = absint( $input['bio_min_words'] ?? 50 );
		$out['bio_max_words']          = max( 50, absint( $input['bio_max_words'] ?? 400 ) );
		$out['max_upload_mb']          = min( 20, max( 1, absint( $input['max_upload_mb'] ?? 5 ) ) );
		$out['cert_bodies']            = sanitize_textarea_field( $input['cert_bodies'] ?? '' );
		$out['own_layout']             = empty( $input['own_layout'] ) ? 0 : 1;
		foreach ( array( 'code_url', 'complaints_url', 'accessibility_url' ) as $k ) {
			$out[ $k ] = esc_url_raw( $input[ $k ] ?? '' );
		}
		$out['contact_email']          = sanitize_email( $input['contact_email'] ?? '' );
		$out['portal_url']             = esc_url_raw( $input['portal_url'] ?? '' );
		return $out;
	}

	private static function page_select( $key, $value ) {
		wp_dropdown_pages(
			array(
				'name'              => esc_attr( self::OPTION . '[' . $key . ']' ),
				'selected'          => (int) $value,
				'show_option_none'  => esc_html__( '— Select —', 'neurocoach-register' ),
				'option_none_value' => 0,
			)
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		$n = self::OPTION;
		?>
		<div class="wrap ncr-settings">
			<h1><?php esc_html_e( 'Neurocoach Register settings', 'neurocoach-register' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'ncr_settings_group' ); ?>

				<h2><?php esc_html_e( 'General', 'neurocoach-register' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="ncr-name"><?php esc_html_e( 'Register name', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-name" class="regular-text" name="<?php echo esc_attr( $n ); ?>[register_name]" value="<?php echo esc_attr( $s['register_name'] ); ?>"></td></tr>
					<tr><th><label for="ncr-notify"><?php esc_html_e( 'Send new applications to', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-notify" class="regular-text" name="<?php echo esc_attr( $n ); ?>[notify_email]" value="<?php echo esc_attr( $s['notify_email'] ); ?>">
						<p class="description"><?php esc_html_e( 'One or more addresses, separated by commas.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Landing page', 'neurocoach-register' ); ?></th><td><?php self::page_select( 'landing_page', $s['landing_page'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Public register page', 'neurocoach-register' ); ?></th><td><?php self::page_select( 'register_page', $s['register_page'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Application page', 'neurocoach-register' ); ?></th><td><?php self::page_select( 'apply_page', $s['apply_page'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Coach welcome guide page', 'neurocoach-register' ); ?></th><td><?php self::page_select( 'guide_page', $s['guide_page'] ); ?></td></tr>
					<tr><th><label for="ncr-portal"><?php esc_html_e( 'Coach portal sign-in URL', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-portal" class="regular-text" type="url" name="<?php echo esc_attr( $n ); ?>[portal_url]" value="<?php echo esc_attr( $s['portal_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Used in the welcome guide and the "Resources for registered coaches" section.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><label for="ncr-privacy"><?php esc_html_e( 'Privacy notice URL', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-privacy" class="regular-text" type="url" name="<?php echo esc_attr( $n ); ?>[privacy_url]" value="<?php echo esc_attr( $s['privacy_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'Applicants must accept this before applying. It should explain how DBS information is handled.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Page layout', 'neurocoach-register' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[own_layout]" value="1" <?php checked( $s['own_layout'] ); ?>> <?php esc_html_e( 'Use the register\'s own official layout (governance bar, header and footer) on register pages instead of the theme\'s', 'neurocoach-register' ); ?></label></td></tr>
					<?php
					$links = array(
						'code_url'          => __( 'Code of Practice URL', 'neurocoach-register' ),
						'complaints_url'    => __( 'Safeguarding and complaints policy URL', 'neurocoach-register' ),
						'accessibility_url' => __( 'Accessibility statement URL', 'neurocoach-register' ),
					);
					foreach ( $links as $k => $label ) :
						?>
						<tr><th><label for="ncr-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td><input id="ncr-<?php echo esc_attr( $k ); ?>" class="regular-text" type="url" name="<?php echo esc_attr( $n . '[' . $k . ']' ); ?>" value="<?php echo esc_attr( $s[ $k ] ); ?>"></td></tr>
					<?php endforeach; ?>
					<tr><th><label for="ncr-contact"><?php esc_html_e( 'Public contact email', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-contact" class="regular-text" type="email" name="<?php echo esc_attr( $n ); ?>[contact_email]" value="<?php echo esc_attr( $s['contact_email'] ); ?>">
						<p class="description"><?php esc_html_e( 'Shown in the footer for questions and concerns about a practitioner.', 'neurocoach-register' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Certification', 'neurocoach-register' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="ncr-bodies"><?php esc_html_e( 'Recognised awarding bodies', 'neurocoach-register' ); ?></label></th>
						<td><textarea id="ncr-bodies" class="large-text" rows="4" name="<?php echo esc_attr( $n ); ?>[cert_bodies]"><?php echo esc_textarea( $s['cert_bodies'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One per line. Applicants choose from this list (plus "Other"). Leave empty for a free text field.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Bio length (words)', 'neurocoach-register' ); ?></th>
						<td><input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[bio_min_words]" value="<?php echo esc_attr( $s['bio_min_words'] ); ?>"> –
						<input type="number" min="50" class="small-text" name="<?php echo esc_attr( $n ); ?>[bio_max_words]" value="<?php echo esc_attr( $s['bio_max_words'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Maximum upload size (MB)', 'neurocoach-register' ); ?></th>
						<td><input type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr( $n ); ?>[max_upload_mb]" value="<?php echo esc_attr( $s['max_upload_mb'] ); ?>"></td></tr>
				</table>

				<h2><?php esc_html_e( 'DBS (safeguarding)', 'neurocoach-register' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Minimum DBS level', 'neurocoach-register' ); ?></th>
						<td><select name="<?php echo esc_attr( $n ); ?>[dbs_min_level]">
							<?php foreach ( ncr_dbs_levels() as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $s['dbs_min_level'], $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select></td></tr>
					<tr><th><?php esc_html_e( 'Oldest certificate accepted (months)', 'neurocoach-register' ); ?></th>
						<td><input type="number" min="0" class="small-text" name="<?php echo esc_attr( $n ); ?>[dbs_max_age_months]" value="<?php echo esc_attr( $s['dbs_max_age_months'] ); ?>">
						<p class="description"><?php esc_html_e( 'Applies when the applicant is not on the DBS Update Service. 0 means no limit.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Re-check every (months)', 'neurocoach-register' ); ?></th>
						<td><input type="number" min="1" class="small-text" name="<?php echo esc_attr( $n ); ?>[recheck_months]" value="<?php echo esc_attr( $s['recheck_months'] ); ?>">
						<p class="description"><?php esc_html_e( 'Sets the "re-check due" date when a coach is approved. Reviewers get a daily email about coaches who are due.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Options', 'neurocoach-register' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[require_update_service]" value="1" <?php checked( $s['require_update_service'] ); ?>> <?php esc_html_e( 'Require applicants to be on the DBS Update Service', 'neurocoach-register' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[delete_dbs_file]" value="1" <?php checked( $s['delete_dbs_file'] ); ?>> <?php esc_html_e( 'Delete the uploaded DBS certificate once a coach is approved or rejected (recommended for GDPR: keeps only the level, number, issue date and who verified it)', 'neurocoach-register' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[auto_hide_overdue]" value="1" <?php checked( $s['auto_hide_overdue'] ); ?>> <?php esc_html_e( 'Hide coaches from the register automatically when their re-check is overdue', 'neurocoach-register' ); ?></label>
						</td></tr>
				</table>

				<h2><?php esc_html_e( 'Apply for a DBS (referral partner)', 'neurocoach-register' ); ?></h2>
				<p><?php esc_html_e( 'Standard and Enhanced DBS checks can only be submitted by a registered umbrella body or a registered organisation. Applicants without a certificate are sent to the partner below, and their application is held as "Awaiting DBS" until they add their certificate.', 'neurocoach-register' ); ?></p>
				<table class="form-table" role="presentation">
					<tr><th><label for="ncr-prov-name"><?php esc_html_e( 'Partner name', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-prov-name" class="regular-text" name="<?php echo esc_attr( $n ); ?>[dbs_provider_name]" value="<?php echo esc_attr( $s['dbs_provider_name'] ); ?>"></td></tr>
					<tr><th><label for="ncr-prov-url"><?php esc_html_e( 'Application link', 'neurocoach-register' ); ?></label></th>
						<td><input id="ncr-prov-url" class="large-text" type="url" name="<?php echo esc_attr( $n ); ?>[dbs_provider_url]" value="<?php echo esc_attr( $s['dbs_provider_url'] ); ?>">
						<p class="description"><?php esc_html_e( 'You can use {ref} (application reference) and {email} in the link, e.g. https://partner.example/apply?client=ncr&ref={ref}. Developers can use the ncr_dbs_referral action to call a partner API instead.', 'neurocoach-register' ); ?></p></td></tr>
					<tr><th><label for="ncr-prov-text"><?php esc_html_e( 'Text shown to applicants', 'neurocoach-register' ); ?></label></th>
						<td><textarea id="ncr-prov-text" class="large-text" rows="4" name="<?php echo esc_attr( $n ); ?>[dbs_provider_text]"><?php echo esc_textarea( $s['dbs_provider_text'] ); ?></textarea></td></tr>
				</table>

				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Shortcodes', 'neurocoach-register' ); ?></h2>
			<p><code>[neurocoach_landing]</code> <?php esc_html_e( 'landing page explaining the register', 'neurocoach-register' ); ?><br>
			<code>[neurocoach_register]</code> <?php esc_html_e( 'searchable public register', 'neurocoach-register' ); ?><br>
			<code>[neurocoach_apply]</code> <?php esc_html_e( 'application form', 'neurocoach-register' ); ?><br>
			<code>[neurocoach_verify]</code> <?php esc_html_e( 'verify a registration ID', 'neurocoach-register' ); ?><br>
			<code>[neurocoach_welcome_guide]</code> <?php esc_html_e( 'welcome guide for newly registered coaches', 'neurocoach-register' ); ?></p>
		</div>
		<?php
	}
}
