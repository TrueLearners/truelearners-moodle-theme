# Checkpoint and GitHub repository repair · 2026123103

The homepage retains the supplied 21st / @chamaac How It Works note cards, branded colors, editable text and connector path. The registration entry waits for DOMContentLoaded when loaded early by Moodle. The native fallback remains readable without JavaScript. Registration assets have new cache revisions. The live count label reads Active learners; no count was invented.

GitHub device approval polling now continues while the popup is in the background, resumes after visibility changes, times out stalled requests and refreshes the correct repository. If the opener has closed, a visible success message explains how to reopen GitHub releases. Device authorization, token encryption, permissions and safe ZIP validation remain intact.

## Verification

- Browser component fixture: five cards rendered with script before body at 375, 768 and 1440 pixels. No horizontal overflow and no console errors observed.
- Automated popup fixture: background approval, DOM readiness, exact picker refresh, opener missing and network retry passed.
- PHP-WASM device flow fixture: pending/backoff/expiry, account/repository isolation, once-only token persistence passed.
- PHP-WASM download fixture: refresh rotation, authenticated asset API, redirect allowlist, public DNS pinning, size/hash/ZIP validation and failed-download cleanup passed.
- Native PHP syntax and ZIP archive checks run in the release workflow.
- These fixtures do not prove live GitHub private-repository access. Real approval and a private-release import require the administrator's authenticated Moodle/GitHub browser session. Full-site plugin regression, 200% zoom and live reduced-motion emulation are not claimed.

## Update and rollback

Back up Moodle code, database and moodledata. Test both ZIPs on a staging Moodle 4.5 copy. Upload as updates through the normal plugin installer, then purge Moodle caches. In the file picker choose GitHub releases, authorize on GitHub, return to the popup and confirm repository listing. Import a release ZIP into the draft area without installing it as the download smoke test. Keep the old archives; restore matching code/database backup if rollback is needed. No production install is performed by this release.
