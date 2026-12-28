# Pocket, live classes and login gateway · 2026122800 staging beta

Deliverables: local_tlpwa, mod_truelearnerszoom, standalone meetings-app, optional theme Pocket entry, repository_tlgithub diagnostics, and local_tlentry in its existing TrueLearners-NGO/truelearners-clerk-login repository. No production Moodle upgrade is part of this release. The meetings DNS record was added through Cloudflare and HTTPS verified; it currently serves the hosting placeholder.

## Verified

- PHP 8.3 parses the current source tree.
- Actual Moodle ZIP validator accepts Pocket and the Zoom activity.
- Fixtures verify encrypted offline packages, wrong-key/tamper rejection, visible-only export, download limits, shell-only caching, subdirectory routing and protected-route exclusions.
- Browser fixture: fictional course downloaded, server stopped, cached library loaded, lesson decrypted and opened by keyboard, then locked. No horizontal overflow at 375/768/1440. No console errors/warnings in that flow.
- Fixtures verify Zoom URL preservation, restricted course rejection, durable attendance, grade/completion updates, idempotency, failed webhook isolation and retry.
- Gateway templates retain native OAuth/session-key routing, staff route and password fallback; disabled media/testimonials are absent.
- GitHub's device authorization endpoint accepted the currently configured Moodle Client ID on the live host. This does not prove a completed authorization or private-release download.
- The actual Gradient Button source was retrieved through 21st MCP and adapted to scoped TrueLearners styles. Author/license reference: https://21st.dev/@serafimcloud/components/gradient-button (MIT). No private Moodle content was sent to component providers.

## Pending live checks and limits

Zoom Marketplace SDK/S2S credentials, teacher host join/ZAK, student join, native-app fallback and attendance delivery need portal setup and a disposable meeting. The launch is a custom single-use signed JWT, not a registered LTI 1.3 tool; AGS is not implemented. Attendance after SDK join is browser-reported, not Zoom server-attested. Native-app clicks are launch intent unless an admin explicitly changes policy.

Full Moodle 4.5 installation/upgrade, real role changes, provider sign-in, Android/iOS standalone PWA installation, camera/microphone behavior, 200% zoom and reduced-motion browser checks remain unverified. Offline support exports selected read-only materials, not interactive activities, submissions or arbitrary external files. Course snapshots can remain readable until expiry after later permission changes. Firefox standalone installation varies by platform.

## Staging and rollback

Back up code/database/moodledata. Use a separate Moodle clone with outbound email disabled. Install Zoom and Pocket, finish Notifications, then optionally update the theme and repository plugin. Enable Pocket only after confirming no other root service worker. Keep native Moodle login and the existing gateway fallback available. Test a disposable Zoom meeting before existing recurring classes. Deploy the meeting app only after its Moodle activity/configuration exists. Restore a matched backup for rollback; do not force a version downgrade. Disable optional features before removing files.

The gateway ZIP is published from its canonical separate repository. No Zite app, schema, contact or mapping was changed.
