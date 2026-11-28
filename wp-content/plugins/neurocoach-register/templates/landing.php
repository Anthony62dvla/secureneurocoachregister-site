<?php
/**
 * Landing page template for [neurocoach_landing].
 * Copy to your-theme/neurocoach-register/landing.php to customise.
 *
 * @var array $vars name, register_url, apply_url, min_level, recheck, count, recent, has_partner, code_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$ncr_example_due = date_i18n( get_option( 'date_format' ), strtotime( '+11 months' ) );
$ncr_example_chk = date_i18n( get_option( 'date_format' ), strtotime( '-1 month' ) );
?>
<div class="ncr ncr-landing">

	<section class="ncr-hero" aria-labelledby="ncr-hero-title">
		<div class="ncr-container ncr-hero__grid">
			<div class="ncr-hero__main">
				<p class="ncr-kicker"><?php esc_html_e( 'Official public register', 'neurocoach-register' ); ?></p>
				<h1 id="ncr-hero-title"><?php esc_html_e( 'Verify and find a qualified, DBS-checked NeuroCoach', 'neurocoach-register' ); ?></h1>
				<p class="ncr-hero__lead"><?php echo esc_html( sprintf( /* translators: %s: DBS level */ __( 'Every practitioner on this register holds a NeuroCoach qualification at a recognised RQF or SCQF level, verified with the awarding body, and has passed a DBS check at %s level or higher.', 'neurocoach-register' ), $vars['min_level'] ) ); ?> <?php echo esc_html( sprintf( /* translators: %d: months */ __( 'Registrations are renewed every %d months, and lapsed practitioners are removed.', 'neurocoach-register' ), $vars['recheck'] ) ); ?></p>

				<form class="ncr-herosearch" method="get" action="<?php echo esc_url( $vars['register_url'] ); ?>" role="search" aria-label="<?php esc_attr_e( 'Search the register', 'neurocoach-register' ); ?>">
					<div class="ncr-herosearch__field ncr-herosearch__field--wide">
						<label for="ncr-hero-q"><?php esc_html_e( 'Name, registration ID or specialism', 'neurocoach-register' ); ?></label>
						<input id="ncr-hero-q" type="search" name="ncr_q" placeholder="<?php esc_attr_e( 'e.g. NCR-2026-000142 or ADHD', 'neurocoach-register' ); ?>">
					</div>
					<div class="ncr-herosearch__field">
						<label for="ncr-hero-loc"><?php esc_html_e( 'Postcode or region', 'neurocoach-register' ); ?></label>
						<input id="ncr-hero-loc" type="search" name="ncr_loc" placeholder="<?php esc_attr_e( 'e.g. LS6 or Wales', 'neurocoach-register' ); ?>">
					</div>
					<button type="submit" class="ncr-btn ncr-btn--lg"><?php esc_html_e( 'Search the register', 'neurocoach-register' ); ?></button>
				</form>
				<p class="ncr-hero__meta">
					<?php if ( $vars['count'] > 0 ) : ?>
						<span><strong><?php echo esc_html( number_format_i18n( $vars['count'] ) ); ?></strong> <?php echo esc_html( _n( 'practitioner currently registered', 'practitioners currently registered', $vars['count'], 'neurocoach-register' ) ); ?></span>
					<?php endif; ?>
					<a href="<?php echo esc_url( $vars['register_url'] . '#ncr-verify' ); ?>"><?php esc_html_e( 'Have a registration ID? Verify it', 'neurocoach-register' ); ?> →</a>
				</p>
			</div>

			<aside class="ncr-hero__side" aria-label="<?php esc_attr_e( 'Example register record', 'neurocoach-register' ); ?>">
				<div class="ncr-samplecard">
					<div class="ncr-samplecard__bar">
						<span><?php esc_html_e( 'Register verification record', 'neurocoach-register' ); ?></span>
						<span class="ncr-samplecard__tag"><?php esc_html_e( 'Example', 'neurocoach-register' ); ?></span>
					</div>
					<div class="ncr-samplecard__body">
						<p class="ncr-samplecard__name"><?php esc_html_e( 'Sample Practitioner', 'neurocoach-register' ); ?></p>
						<p class="ncr-samplecard__pills"><span class="ncr-pill-status ncr-pill-status--ok"><span class="ncr-dot" aria-hidden="true"></span><?php esc_html_e( 'Active registration', 'neurocoach-register' ); ?></span></p>
						<dl class="ncr-dl ncr-dl--compact">
							<dt><?php esc_html_e( 'Registration number', 'neurocoach-register' ); ?></dt><dd><span class="ncr-regid">NCR-2026-000142</span></dd>
							<dt><?php esc_html_e( 'Qualification level', 'neurocoach-register' ); ?></dt><dd><?php esc_html_e( 'RQF Level 5 / SCQF Level 8', 'neurocoach-register' ); ?><br><small><?php esc_html_e( 'NeuroCoach Professional Certificate', 'neurocoach-register' ); ?></small></dd>
							<dt><?php esc_html_e( 'Safeguarding', 'neurocoach-register' ); ?></dt><dd><span class="ncr-pill-dbs"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M6.8 10l2.2 2.2 4.2-4.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><?php esc_html_e( 'Enhanced DBS & barred list checked', 'neurocoach-register' ); ?></span><br><small><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Verified %s', 'neurocoach-register' ), $ncr_example_chk ) ); ?></small></dd>
							<dt><?php esc_html_e( 'Safeguarding renewal due', 'neurocoach-register' ); ?></dt><dd><?php echo esc_html( $ncr_example_due ); ?></dd>
						</dl>
					</div>
					<p class="ncr-samplecard__foot"><?php esc_html_e( 'DBS certificate numbers are never published.', 'neurocoach-register' ); ?></p>
				</div>
			</aside>
		</div>
	</section>

	<section class="ncr-band" aria-labelledby="ncr-recent-title">
		<div class="ncr-container">
			<div class="ncr-band__head">
				<h2 id="ncr-recent-title"><?php esc_html_e( 'Recently verified practitioners', 'neurocoach-register' ); ?></h2>
				<a class="ncr-btn ncr-btn--secondary" href="<?php echo esc_url( $vars['register_url'] ); ?>"><?php esc_html_e( 'Browse and filter the full register', 'neurocoach-register' ); ?></a>
			</div>
			<?php if ( $vars['recent'] ) : ?>
				<ul class="ncr-rows">
					<?php
					foreach ( $vars['recent'] as $ncr_p ) {
						echo NCR_Public::row( $ncr_p ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
				</ul>
			<?php else : ?>
				<div class="ncr-empty"><p><?php esc_html_e( 'The first practitioners are being verified now. Check back soon.', 'neurocoach-register' ); ?></p></div>
			<?php endif; ?>
		</div>
	</section>

	<section class="ncr-band ncr-band--rule" id="standards" aria-labelledby="ncr-standards-title">
		<div class="ncr-container">
			<h2 id="ncr-standards-title"><?php esc_html_e( 'Standards every registered practitioner must meet', 'neurocoach-register' ); ?></h2>
			<ol class="ncr-standards">
				<li>
					<span class="ncr-standards__num">01</span>
					<h3><?php esc_html_e( 'Accredited qualification verified', 'neurocoach-register' ); ?></h3>
					<p><?php esc_html_e( 'A NeuroCoach qualification at a stated RQF or SCQF level, confirmed directly with the awarding body before listing.', 'neurocoach-register' ); ?></p>
				</li>
				<li>
					<span class="ncr-standards__num">02</span>
					<h3><?php esc_html_e( 'Enhanced DBS & barred list checked', 'neurocoach-register' ); ?></h3>
					<p><?php echo esc_html( sprintf( /* translators: %s: DBS level */ __( 'A current certificate at %s or higher, seen by the register and checked on the DBS Update Service where the practitioner subscribes.', 'neurocoach-register' ), $vars['min_level'] ) ); ?></p>
				</li>
				<li>
					<span class="ncr-standards__num">03</span>
					<h3><?php esc_html_e( 'Annual safeguarding & CPD review', 'neurocoach-register' ); ?></h3>
					<p><?php echo esc_html( sprintf( /* translators: %d: months */ __( 'Safeguarding status, continuing professional development and supervision are reviewed every %d months. Lapsed records are removed.', 'neurocoach-register' ), $vars['recheck'] ) ); ?></p>
				</li>
				<li>
					<span class="ncr-standards__num">04</span>
					<h3><?php esc_html_e( 'Bound by a neuro-affirming Code of Practice', 'neurocoach-register' ); ?></h3>
					<p><?php esc_html_e( 'Practitioners agree to strengths-based, respectful practice and to tell the register about anything affecting their registration.', 'neurocoach-register' ); ?><?php if ( $vars['code_url'] ) : ?> <a href="<?php echo esc_url( $vars['code_url'] ); ?>"><?php esc_html_e( 'Read the Code', 'neurocoach-register' ); ?></a><?php endif; ?></p>
				</li>
			</ol>
		</div>
	</section>

	<section class="ncr-band ncr-band--tint" id="organisations" aria-labelledby="ncr-orgs-title">
		<div class="ncr-container ncr-orgs">
			<div class="ncr-orgs__text">
				<p class="ncr-kicker"><?php esc_html_e( 'For schools, local authorities and employers', 'neurocoach-register' ); ?></p>
				<h2 id="ncr-orgs-title"><?php esc_html_e( 'Check credentials before you commission support', 'neurocoach-register' ); ?></h2>
				<p><?php esc_html_e( 'SENCos, commissioners and HR teams can use the register as part of safer recruitment and due diligence. Ask the practitioner for their registration ID, then confirm it here.', 'neurocoach-register' ); ?></p>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'See the qualification level, awarding body and the date the DBS check was verified.', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Confirm the registration is active and when the next safeguarding renewal is due.', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Records are removed as soon as a registration lapses, is suspended or is withdrawn.', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Keep a dated record of your check for your single central record or supplier file.', 'neurocoach-register' ); ?></li>
				</ul>
				<p class="ncr-orgs__small"><?php esc_html_e( 'The register does not replace your own safeguarding duties, such as a DBS check you are required to carry out as the employer.', 'neurocoach-register' ); ?></p>
			</div>
			<div class="ncr-orgs__tool">
				<?php echo NCR_Public::verify_panel( 3 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
		</div>
	</section>

	<section class="ncr-band" aria-labelledby="ncr-join-title">
		<div class="ncr-container ncr-join">
			<div>
				<p class="ncr-kicker"><?php esc_html_e( 'For practitioners', 'neurocoach-register' ); ?></p>
				<h2 id="ncr-join-title"><?php esc_html_e( 'Join the register', 'neurocoach-register' ); ?></h2>
				<p><?php esc_html_e( 'Apply online with your qualification certificate, DBS details and a short bio. A reviewer checks your identity, qualification and DBS, and your record goes live once approved.', 'neurocoach-register' ); ?></p>
				<p><strong><?php esc_html_e( 'No DBS certificate yet?', 'neurocoach-register' ); ?></strong> <?php echo $vars['has_partner'] ? esc_html__( 'You can apply for one as part of registering, through our DBS partner. We hold your application until it arrives.', 'neurocoach-register' ) : esc_html__( 'You can still apply. We hold your application until your certificate arrives.', 'neurocoach-register' ); ?></p>
			</div>
			<div class="ncr-join__action">
				<a class="ncr-btn ncr-btn--lg" href="<?php echo esc_url( $vars['apply_url'] ); ?>"><?php esc_html_e( 'Start your application', 'neurocoach-register' ); ?></a>
				<p><?php esc_html_e( 'Takes about 15 minutes.', 'neurocoach-register' ); ?></p>
			</div>
		</div>
	</section>

	<section class="ncr-band ncr-band--tint" id="resources" aria-labelledby="ncr-resources-title">
		<div class="ncr-container ncr-resources">
			<figure class="ncr-resources__figure">
				<img src="<?php echo esc_url( $vars['image_url'] ); ?>" width="800" height="800" loading="lazy" alt="<?php esc_attr_e( 'Welcome to ASCRP, A Secure Coach Resource Portal: verified coach identity, clinical tools and screeners, safeguarding at the heart, CPD and supervision in one place.', 'neurocoach-register' ); ?>">
			</figure>
			<div class="ncr-resources__text">
				<p class="ncr-kicker"><?php esc_html_e( 'Resources for registered coaches', 'neurocoach-register' ); ?></p>
				<h2 id="ncr-resources-title"><?php esc_html_e( 'Welcome to ASCRP, A Secure Coach Resource Portal', 'neurocoach-register' ); ?></h2>
				<p><?php esc_html_e( 'Once your registration is active, ASCRP becomes your secure working portal: it holds your practice, protects your clients and shows that you meet a recognised standard.', 'neurocoach-register' ); ?></p>
				<ul class="ncr-resources__list">
					<li><strong><?php esc_html_e( 'Verified coach identity', 'neurocoach-register' ); ?></strong> <?php esc_html_e( 'A unique Coach ID and a Credential Locker for your DBS, insurance and certification.', 'neurocoach-register' ); ?></li>
					<li><strong><?php esc_html_e( 'Clinical tools and screeners', 'neurocoach-register' ); ?></strong> <?php esc_html_e( 'Insight screeners, a Report Builder and neuro-affirming coaching tools.', 'neurocoach-register' ); ?></li>
					<li><strong><?php esc_html_e( 'Safeguarding at the heart', 'neurocoach-register' ); ?></strong> <?php esc_html_e( 'A confidential Safe Space for clients and a secure audit trail.', 'neurocoach-register' ); ?></li>
					<li><strong><?php esc_html_e( 'CPD and supervision in one place', 'neurocoach-register' ); ?></strong> <?php esc_html_e( 'A CPD Portfolio, Supervision Hub and Reflective Journal.', 'neurocoach-register' ); ?></li>
				</ul>
				<div class="ncr-resources__actions">
					<?php if ( $vars['guide_url'] ) : ?>
						<a class="ncr-btn" href="<?php echo esc_url( $vars['guide_url'] ); ?>"><?php esc_html_e( 'Read the welcome guide', 'neurocoach-register' ); ?></a>
					<?php endif; ?>
					<?php if ( $vars['portal_url'] ) : ?>
						<a class="ncr-btn ncr-btn--secondary" href="<?php echo esc_url( $vars['portal_url'] ); ?>" rel="noopener"><?php esc_html_e( 'Sign in to the coach portal', 'neurocoach-register' ); ?></a>
					<?php endif; ?>
				</div>
				<p class="ncr-resources__small"><?php esc_html_e( 'For coaches with an active registration. Your sign-in details come in your welcome email.', 'neurocoach-register' ); ?></p>
			</div>
		</div>
	</section>

	<section class="ncr-band ncr-band--rule" aria-labelledby="ncr-faq-title">
		<div class="ncr-container ncr-faqwrap">
			<h2 id="ncr-faq-title"><?php esc_html_e( 'Common questions', 'neurocoach-register' ); ?></h2>
			<div class="ncr-faq">
				<details><summary><?php esc_html_e( 'What is a NeuroCoach?', 'neurocoach-register' ); ?></summary><p><?php esc_html_e( 'A NeuroCoach is a trained coach who works with neurodivergent children, young people and adults, for example people with ADHD, autism, dyslexia or dyspraxia, building on their strengths and finding strategies that work for them at home, in education and at work.', 'neurocoach-register' ); ?></p></details>
				<details><summary><?php esc_html_e( 'Why does the register require an Enhanced DBS check?', 'neurocoach-register' ); ?></summary><p><?php esc_html_e( 'NeuroCoaches often work one to one with children and adults who may be vulnerable. An Enhanced check with the barred lists shows whether someone has relevant records or is barred from this work.', 'neurocoach-register' ); ?></p></details>
				<details><summary><?php esc_html_e( 'Why can I not see the DBS certificate number?', 'neurocoach-register' ); ?></summary><p><?php esc_html_e( 'Under UK GDPR and the Data Protection Act 2018, criminal record information must be handled with care, so the register shows the level of check and the date it was verified instead of certificate details.', 'neurocoach-register' ); ?></p></details>
				<details><summary><?php esc_html_e( 'What happens if a practitioner\'s registration lapses?', 'neurocoach-register' ); ?></summary><p><?php esc_html_e( 'Their record is removed from the public register, and a registration ID check will no longer show them as active.', 'neurocoach-register' ); ?></p></details>
			</div>
		</div>
	</section>
</div>
