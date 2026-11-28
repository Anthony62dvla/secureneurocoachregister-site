# Security and data-protection review: secureneurocoachregister.org

**Reviewed:** 28 November 2026, by Claude, for Lane
**Code reviewed:** `neurocoach-register.zip` (WordPress plugin "Neurocoach Register" 1.1.0, then 1.2.0 sent 28 Nov 23:14), `landing-page.html`, desktop screenshot.
**Original upload kept unchanged:** `neurocoach-register-original.zip`

## What it is

A WordPress plugin, not a standalone HTML site. It provides the landing page, the searchable register, practitioner records, the application form (with certificate and DBS uploads), an admin review queue with a verification checklist, DBS re-check reminders and a registration ID checker. `landing-page.html` is a saved copy of the rendered landing page and is not needed for hosting.

So the site needs WordPress (PHP 8.3 + Apache) and a MariaDB database.

## Code security: good

No malicious or obfuscated code, no external requests, no web fonts or tracking. Specifically:

- Every form uses WordPress nonces; admin actions check the reviewer capability.
- All output is escaped (`esc_html`, `esc_attr`, `esc_url`) and all input is sanitised or checked against fixed lists.
- No raw SQL; no `eval`, shell commands or `unserialize`.
- Uploads: PDF, JPG and PNG only, type checked by content, size limited, saved under random names in a private folder, downloadable only by reviewers through a signed link, and every view is logged.
- DBS completion links use a hashed token with an expiry, compared in constant time.
- Coach data is kept out of the REST API; unapproved records show nothing to the public.
- Honeypot and a per-IP limit of 5 applications an hour.
- DBS certificate copies are deleted after a decision by default.

## Version 1.2.0 (28 November 2026, 23:14)

Adds a "Resources for registered coaches" section, a "Welcome to ASCRP" guide page (`[neurocoach_welcome_guide]`, created on activation), an ASCRP image, and a "Coach portal sign-in URL" setting defaulting to `https://secure.deckacyportal.co.uk`. Code reviewed: all output escaped, the URL setting is sanitised, the image is a plain 800x800 JPEG, no new external requests (the portal is only a link). Tested: the new page and image load.

**The portal is a separate system.** secure.deckacyportal.co.uk is not part of this site and is not hosted on Coolify. The guide says it holds client records, SOAP session notes, screener results and safeguarding concerns: that is likely health and special category data about neurodivergent clients, including children. Whoever runs it is responsible for it under UK GDPR. If it is the founder's own system, it needs its own security and data-protection review; if it is a third party's, the register needs a data-sharing or processor agreement with them.

## Issues found and fixed in the hosting package

| Issue | Fix in `repo/` |
|---|---|
| Behind Coolify's proxy every visitor appears to come from the same address, so the 5-per-hour limit would apply to the whole site at once. | Apache `mod_remoteip` trusts the Coolify proxy only; tested: the real visitor address is seen. |
| Private documents default to `wp-content/uploads/ncr-private`, inside the web root. | `NCR_PRIVATE_DIR` set to `/var/lib/ncr-private`, outside the web root, on its own volume. Tested. |
| Plugins and themes could be installed or edited from the WordPress dashboard (a common attack route). | `DISALLOW_FILE_MODS` and `DISALLOW_FILE_EDIT`: code changes only through GitHub. |
| `xmlrpc.php` (brute-force target) | Blocked (403). Tested. |
| WordPress email from a container usually never arrives. | Small must-use plugin sends mail via SMTP using Coolify environment variables. |

## Content: points for the founder (not technical)

1. **"Official" look and NHS colours.** Claude recommended "independent register" wording and non-NHS colours, as an "official" claim from a voluntary register could mislead the public and the NHS identity is protected. **Founder decision, 28 November 2026: keep the original wording and colours.** The plugin in `repo/` is the founder's original code, unchanged.
2. **Enhanced DBS for everyone may not be possible (please take advice).** My understanding, not legal advice: Enhanced checks, and barred list checks in particular, are only available for roles that are legally eligible (for example regulated activity with children). A self-employed coach who works only with adults may not be eligible for an Enhanced check at all, and an umbrella body must confirm eligibility for each role. The site states that every practitioner is Enhanced DBS checked. Please ask your DBS umbrella partner how this works for self-employed NeuroCoaches before launch; you may need a Basic DBS route for adult-only coaches and to adjust the wording.
3. **Criminal offence data.** DBS information is criminal offence data. Before taking real applications you will need: a privacy notice, an Appropriate Policy Document (Data Protection Act 2018, Schedule 1), a record of processing, and to check whether you must pay the ICO data protection fee. The plugin readme says the same.
4. **Process claims must be true on day one.** The site says qualifications are "confirmed directly with the awarding body" and DBS status is "checked on the DBS Update Service". Make sure you actually do these for every applicant.
5. **Sample practitioners.** The screenshot shows sample coaches (for example "Amira Khan"). They live in your local WordPress database, not in the plugin, so they will not be deployed. Never put invented practitioners on the live register.
6. **Dates showed in US format** ("October 28, 2026"). Fixed by setting the WordPress date format during setup (see the deploy guide).
7. **Settings to fill before launch:** application email, privacy notice, Code of Practice, safeguarding and complaints policy, accessibility statement links, public contact email, DBS partner link.

## Personal data handling on the platform

- No personal data in Git: `.gitignore` excludes uploads, documents and database dumps.
- Applicant data lives only in the database volume and the private documents volume on the KVM 2.
- Backups: Coolify scheduled database backups should be turned on before go-live (encrypted, off-server storage to be agreed). The private documents volume is normally empty after decisions, as copies are deleted.
- Access: only the founder as WordPress administrator; reviewers get the "Register Reviewer" role. Use a strong unique password and two-factor sign-in for admin accounts.
- The test site must not be used for real applications.
