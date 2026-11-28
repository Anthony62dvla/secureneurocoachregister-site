=== Secure NeuroCoach Register ===
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later

A public register of certified, DBS-checked Neurocoaches, with an application form, an admin review queue and a DBS application referral.

== Description ==

* **Application form** `[neurocoach_apply]`: personal details, Neurocoach certification and certificate upload, DBS level, number, issue date, Update Service status and certificate upload, public profile (photo, town, region, postcode area, in person / online, availability, days and times, specialisms, bio with a word counter) and GDPR declarations.
* **Apply for a DBS**: applicants without a certificate choose "I need to apply for a DBS". They are sent to your DBS referral partner (set in Settings) and their application is held as "Awaiting DBS". Their confirmation email has a private link for adding the certificate when it arrives.
* **Review queue**: Neurocoach Register > Applications & Coaches. Each application has a verification checklist (identity, certification, DBS seen, DBS level, Update Service check, bio reviewed). Approval is blocked until every check is ticked, and records who ticked each one and when. Reject and Suspend email the applicant with your message. Every action is written to an activity log.
* **Public register** `[neurocoach_register]`: search by name or specialism, town, region or postcode area, in person or online, and "accepting new clients". Each coach has a profile page with their bio, location, availability and a "Verified by the register" panel.
* **Landing page** `[neurocoach_landing]`: explains the register to the public and invites coaches to apply.
* **DBS re-checks**: a re-check date is set on approval (default every 12 months). Reviewers get an email when re-checks are overdue or due within 30 days, and you can choose to hide overdue coaches automatically.

* **Verify a registration ID** `[neurocoach_verify]`: anyone given a registration number can confirm it is real and active in one step. Not-approved, suspended and lapsed records all show "No active registration found", so nothing private is revealed.
* **Official layout**: register pages and practitioner records use the register's own governance bar, header (four links and a Verify button) and institutional footer, whatever theme you use. Turn this off in Settings to use your theme's header and footer.

== Version 1.2.0 ==

Adds a "Resources for registered coaches" section to the landing page with the ASCRP welcome graphic, and a "Welcome to ASCRP" guide page (shortcode `[neurocoach_welcome_guide]`, created on activation). The coach portal sign-in link is set in Settings (Coach portal sign-in URL).

== Version 1.1.0 ==

Redesigned in the NHS blue colour system as an official, regulator-style public register: search-first landing page with an example verification record, filterable directory in list rows (region, remote, client group, DBS status, qualification level, availability), standards strip, section for schools, local authorities and employers, structured practitioner records, registration ID lookup. Adds qualification level (RQF/SCQF), client groups, a Code of Practice declaration, and a CPD review check. No web fonts or third-party requests are loaded.

== Installation ==

1. Plugins > Add New > Upload Plugin, choose `neurocoach-register.zip`, then Activate.
2. Activation creates three pages: "Secure NeuroCoach Register" (landing, set as the home page on a fresh site), "Search the Register" and "Apply to Join the Register".
3. Go to Neurocoach Register > Settings and set:
   * the email address that receives new applications,
   * your privacy notice, Code of Practice, safeguarding and complaints policy, and accessibility statement URLs (they appear in the footer and the form),
   * a public contact email for concerns about a practitioner,
   * recognised awarding bodies (optional),
   * minimum DBS level, re-check interval,
   * your DBS referral partner's name and link.
4. To let someone review applications without full admin access, give them the "Register Reviewer" role.

== DBS applications ==

Standard and Enhanced DBS checks can only be submitted by a registered body or an umbrella body, so this plugin does not process DBS applications itself. It hands applicants to a partner:

* **Simple**: put the partner's application link in Settings. You can use `{ref}` (the application reference) and `{email}` in the link so the partner can match applicants back to you.
* **API**: developers can hook into `ncr_dbs_referral` ( `$post_id, $reference, $applicant` ) to create the application through a partner's API, and use `ncr_dbs_provider_url` to change the link.

== Data protection (UK GDPR) ==

* Certificates and DBS documents are stored with random names in `wp-content/uploads/ncr-private/`, which blocks direct web access on Apache. **On Nginx, or for best practice anywhere, add `define( 'NCR_PRIVATE_DIR', '/path/outside/web/root/ncr-docs' );` to wp-config.php.**
* Documents can only be opened by reviewers through a signed admin link, and each view is logged.
* By default the DBS certificate copy is deleted as soon as a decision is made. Only the level, number, issue date and who verified it are kept.
* DBS numbers, dates of birth, phone numbers and documents are never shown publicly, and coach data is not exposed through the REST API.
* Applications work with Tools > Export Personal Data and Erase Personal Data.
* Suggested privacy policy text is added under Settings > Privacy > Policy Guide.
* You will still need your own privacy notice, a record of processing, and (because DBS information is criminal offence data) an appropriate policy document under the Data Protection Act 2018. Take advice if unsure.

== Developer hooks ==

Actions: `ncr_application_submitted`, `ncr_dbs_referral`, `ncr_coach_approved`, `ncr_coach_rejected`, `ncr_coach_suspended`.
Filters: `ncr_review_checks`, `ncr_register_query_args`, `ncr_dbs_provider_url`, `ncr_email_{type}`, `ncr_landing_template`, `ncr_max_submissions_per_hour`.
Theme override: copy `templates/landing.php` to `your-theme/neurocoach-register/landing.php`.
Branding: override the `--ncr-*` CSS custom properties on `.ncr` in your theme.

== Uninstall ==

Deleting the plugin keeps coach records unless `define( 'NCR_DELETE_DATA_ON_UNINSTALL', true );` is in wp-config.php.
