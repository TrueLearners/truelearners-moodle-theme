# TrueLearners meeting room

Built browser app and PHP endpoints for the sibling `mod_truelearnerszoom` activity. PHP 8.3, HTTPS and the same Moodle database/filesystem are required. No running Node process is needed.

For the standalone subdomain, extract this ZIP's contents into the existing `meetings.truelearners.org` document root. Set server environment `TRUELEARNERS_MOODLE_ROOT=/home/truelear/domains/truelearners.org/public_html` in the hosting/PHP configuration, outside publicly readable files. Set the activity's Meeting app URL to `https://meetings.truelearners.org`. The application returns 503 until the Moodle root is configured. Do not expose config.php or secrets in this directory. Keep the default hosting index.html outside the document root after backing it up so index.php is selected.

The Moodle activity ZIP also bundles this app at `/mod/truelearnerszoom/room`, which locates Moodle automatically and keeps standalone PWAs on the Moodle origin. Choose one configured app URL; JWT audiences and Host validation must match it.

`.htaccess` and PHP emit COOP same-origin / COEP require-corp, no-store and no-referrer headers. Verify headers at the deployed origin. Microphone/camera permissions are requested by Zoom when joining. API requests require the meeting cookie, same-origin POST and a fixed custom header. Launch nonces are consumed under a Moodle lock; Moodle permissions are rechecked for every API action. Logging out revokes that user's live-room launch records.

Build with Node 24 for development only: `npm ci && npm run build`. Zoom SDK 6.10.5 is pinned in package-lock.json. The built SDK is large; allow its media/CDN resources and test COEP compatibility in the supported browsers. Test host ZAK retrieval and native-app fallback separately. Do not change existing recurring links.

This package uses a custom signed Moodle JWT launch, not standards-complete LTI 1.3. No LTI registration or AGS is claimed. Portal setup and live Zoom verification remain required.
