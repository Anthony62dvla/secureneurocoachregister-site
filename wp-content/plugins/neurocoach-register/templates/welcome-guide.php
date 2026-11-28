<?php
/**
 * Welcome guide for newly registered coaches, shown by [neurocoach_welcome_guide].
 * Copy to your-theme/neurocoach-register/welcome-guide.php to customise.
 *
 * @var array $vars portal_url, image_url, apply_url
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$ncr_portal      = $vars['portal_url'];
$ncr_portal_host = $ncr_portal ? preg_replace( '#^https?://#', '', untrailingslashit( $ncr_portal ) ) : '';
?>
<div class="ncr ncr-guide">

	<div class="ncr-guide__intro">
		<div>
			<p class="ncr-kicker"><?php esc_html_e( 'Resources for registered coaches', 'neurocoach-register' ); ?></p>
			<p class="ncr-guide__subtitle"><?php esc_html_e( 'A Secure Coach Resource Portal', 'neurocoach-register' ); ?></p>
			<p><?php esc_html_e( 'Dear Coach,', 'neurocoach-register' ); ?></p>
			<p><?php esc_html_e( 'Congratulations, and welcome. Your registration with ASCRP is now active, and you join a growing community of neurodivergent and neuro-affirming coaches committed to safe, ethical and evidence-informed practice.', 'neurocoach-register' ); ?></p>
			<p><?php esc_html_e( 'ASCRP is more than a register. It is your secure working portal, built to hold your practice, protect your clients and show the world that you meet a recognised standard.', 'neurocoach-register' ); ?></p>
			<?php if ( $ncr_portal ) : ?>
				<p><a class="ncr-btn ncr-btn--lg" href="<?php echo esc_url( $ncr_portal ); ?>" rel="noopener"><?php esc_html_e( 'Sign in to the portal', 'neurocoach-register' ); ?></a></p>
			<?php endif; ?>
		</div>
		<figure class="ncr-guide__figure">
			<img src="<?php echo esc_url( $vars['image_url'] ); ?>" width="800" height="800" loading="lazy" alt="<?php esc_attr_e( 'Welcome to ASCRP, A Secure Coach Resource Portal: verified coach identity, clinical tools and screeners, safeguarding at the heart, CPD and supervision in one place.', 'neurocoach-register' ); ?>">
		</figure>
	</div>

	<section class="ncr-recordbox ncr-guide__steps" aria-labelledby="ncr-guide-signin">
		<h2 id="ncr-guide-signin"><?php esc_html_e( 'Signing in for the first time', 'neurocoach-register' ); ?></h2>
		<ol class="ncr-numbered">
			<li>
				<?php if ( $ncr_portal ) : ?>
					<?php esc_html_e( 'Go to', 'neurocoach-register' ); ?> <a href="<?php echo esc_url( $ncr_portal ); ?>" rel="noopener"><strong><?php echo esc_html( $ncr_portal_host ); ?></strong></a> <?php esc_html_e( 'and choose', 'neurocoach-register' ); ?> <strong><?php esc_html_e( 'Sign in', 'neurocoach-register' ); ?></strong>.
				<?php else : ?>
					<?php esc_html_e( 'Go to the coach portal and choose Sign in.', 'neurocoach-register' ); ?>
				<?php endif; ?>
			</li>
			<li><?php esc_html_e( 'Use the email address you registered with and the temporary password you were given.', 'neurocoach-register' ); ?></li>
			<li><?php esc_html_e( 'Change your password straight away in', 'neurocoach-register' ); ?> <strong><?php esc_html_e( 'Settings', 'neurocoach-register' ); ?></strong>.</li>
			<li><?php esc_html_e( 'Confirm your registration code when prompted, so your Coach ID shows as verified.', 'neurocoach-register' ); ?></li>
			<li><?php esc_html_e( 'Complete your profile, so your entry on the register is accurate.', 'neurocoach-register' ); ?></li>
		</ol>
	</section>

	<section aria-labelledby="ncr-guide-features">
		<h2 id="ncr-guide-features"><?php esc_html_e( 'What you can do in the portal', 'neurocoach-register' ); ?></h2>
		<div class="ncr-guide__grid">
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Your verified identity', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'A unique Coach ID and verified status on the register', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'A Credential Locker for your DBS, insurance and certification, with clear status badges', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Practice management', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'Client records, session notes in SOAP format and session scheduling', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Batch invoicing and a simple overview of your caseload', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Clinical tools', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'Dynamic Insight Screeners, with results stored safely in your Screener Analysis Vault and comparable over time', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'A Report Builder with templates you can share securely with clients', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Coaching tools, the Live Case-Linker for strengths-based framework suggestions, and the Surgical Edit Assistant to keep your language neuro-affirming', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Growth and support', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'A CPD Portfolio to track training, certificates and purchased programmes', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'A Supervision Hub, the option to flag a client for supervision, and a private Reflective Journal', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Community', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'The Common Room forum to share ideas with fellow coaches', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Secure private messaging', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
			<div class="ncr-guide__card">
				<h3><?php esc_html_e( 'Your clients', 'neurocoach-register' ); ?></h3>
				<ul class="ncr-ticks">
					<li><?php esc_html_e( 'You can invite clients to their own portal, where they see their sessions and shared reports', 'neurocoach-register' ); ?></li>
					<li><?php esc_html_e( 'Clients have a Safe Space to raise safeguarding concerns, or a concern about their coach, directly and confidentially with the ASCRP Super Admin', 'neurocoach-register' ); ?></li>
				</ul>
			</div>
		</div>
	</section>

	<section class="ncr-callout ncr-guide__safeguarding" aria-labelledby="ncr-guide-safe">
		<h2 id="ncr-guide-safe"><?php esc_html_e( 'Our commitment to safeguarding', 'neurocoach-register' ); ?></h2>
		<p><?php esc_html_e( 'Every client deserves to feel safe. ASCRP puts safeguarding at the heart of the platform: concerns go straight to the Super Admin, every key action is recorded in a secure audit trail, and client information is protected by strict access controls. By joining, you share this commitment.', 'neurocoach-register' ); ?></p>
	</section>

	<section aria-labelledby="ncr-guide-why">
		<h2 id="ncr-guide-why"><?php esc_html_e( 'Why it matters', 'neurocoach-register' ); ?></h2>
		<dl class="ncr-dl">
			<dt><?php esc_html_e( 'Credibility', 'neurocoach-register' ); ?></dt><dd><?php esc_html_e( 'Clients and organisations can see you are registered and verified.', 'neurocoach-register' ); ?></dd>
			<dt><?php esc_html_e( 'Protection', 'neurocoach-register' ); ?></dt><dd><?php esc_html_e( 'For you and your clients, with secure records and clear safeguarding routes.', 'neurocoach-register' ); ?></dd>
			<dt><?php esc_html_e( 'Efficiency', 'neurocoach-register' ); ?></dt><dd><?php esc_html_e( 'Your tools, notes, reports and CPD in one calm, uncluttered place.', 'neurocoach-register' ); ?></dd>
			<dt><?php esc_html_e( 'Belonging', 'neurocoach-register' ); ?></dt><dd><?php esc_html_e( 'A professional community that understands neurodivergent practice.', 'neurocoach-register' ); ?></dd>
		</dl>
	</section>

	<section class="ncr-recordbox ncr-recordbox--quiet" aria-labelledby="ncr-guide-help">
		<h2 id="ncr-guide-help"><?php esc_html_e( 'Need help?', 'neurocoach-register' ); ?></h2>
		<p><?php esc_html_e( 'Reply to your welcome email or message the ASCRP team through the portal. We are glad you are here.', 'neurocoach-register' ); ?></p>
		<p class="ncr-guide__signoff"><?php esc_html_e( 'Warm regards,', 'neurocoach-register' ); ?><br><strong><?php esc_html_e( 'The ASCRP Team', 'neurocoach-register' ); ?></strong><br><?php esc_html_e( 'A Secure Coach Resource Portal', 'neurocoach-register' ); ?></p>
	</section>

	<p class="ncr-guide__notyet"><?php esc_html_e( 'Not registered yet?', 'neurocoach-register' ); ?> <a href="<?php echo esc_url( $vars['apply_url'] ); ?>"><?php esc_html_e( 'Apply to join the register', 'neurocoach-register' ); ?></a>.</p>
</div>
