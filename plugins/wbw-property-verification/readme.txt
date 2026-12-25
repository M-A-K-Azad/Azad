=== WBW Property Verification – Verify Owners, Agents, Agencies and Listings ===
Contributors: webbuilderwordpress
Tags: real estate, verification, verified badge, documents, agents
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

A secure review workflow for owner, agent, agency, property document and listing verification – with private documents and badges that show exactly what was checked.

== Description ==
* Five verification types: owner identity, agent, agency, property documents and listing details (choose which ones you offer)
* Application form with [wbw_verification] and a "Verification" tab in WBW User Accounts: choose what to verify, name, phone, main document, last 4 characters of its number, documents and consent
* Applicants see the status, messages from your team, add documents when asked, delete their documents or cancel the request
* Review queue with counts, requests waiting for the applicant and verifications ending soon
* Review screen: applicant details, document previews, history; tick exactly which checks were done, set the end date, then approve, ask for more documents or do not approve; withdraw a verification later
* Badges: "Verified agent" and "Verified agency" in WBW Agent and Agency Manager, "Verified" on property cards and details, and a "What was verified" box listing the checks, the date and a clear note that it is not a guarantee of legal title
* Expiry and re-verification: reminder email before the end, badge removed automatically when it ends
* Emails to the applicant for every decision and to your team for new requests (documents are never attached)
* Security: private folder with random name and no file names, access only for reviewers and the applicant through signed links, every reviewer view recorded, files checked by their content (JPG, PNG, WebP, PDF), size and count limits, secure deletion (overwrite then remove), automatic deletion after the decision
* Reviewer role setting, custom check lists, editable note under badges
* For developers: wbw_verification_for( 'property', $id ), wbwpv_submitted and wbwpv_decided actions

Needs WBW Property Manager. Free. Activate a free key on https://webbuilderwordpress.com/get-license-key/?product=wbw-property-verification. The key works for one month by default (the site owner sets the length); your dashboard reminds you 5 days before it ends. If it is not renewed with a new key, the plugin is disabled automatically until a new key is added.

Full tutorial: https://webbuilderwordpress.com/wbw-property-verification-plugin/

== Installation ==
1. Install and activate WBW Property Manager.
2. Plugins → Add New → Upload Plugin → wbw-property-verification.zip → Install Now → Activate.
3. Paste your free key in Settings → WBW Licenses → Save & check.
4. Properties → Verification → Settings: "Create the page for me", check the lists of checks, then review requests in the queue.

== Changelog ==

= 1.0.0 =
* First release.
