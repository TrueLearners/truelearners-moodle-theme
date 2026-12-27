# TrueLearners overlays, partners and GitHub releases — 2026121814

Switch account, Refer and earn, and My Sparks now open native modal glass overlays over the current page. The existing 21st profile/referral UI is preserved inside same-origin embedded plugin views. Escape closes the overlay, focus returns to its opener, and native Moodle login/session/capability checks still apply. No-JavaScript fallback URLs remain available. Install the current theme and all three updated local plugins together; absent plugin directories cannot be made available merely by changing a menu link.

The partner ribbon is directly after the book-cover scene, spans the viewport and repeats enough content to cover wide displays. Matching duplicate groups form a continuous loop without a reset gap. There is no pause button. Hover and keyboard focus pause motion, and reduced-motion users get a static scrollable list. Existing uploaded logos, captions and destinations remain intact. InterServer (Hosting), Cloudflare (Project Galileo) and IONOS (Domain) are added automatically unless disabled in theme settings. IONOS retains https://aklam.io/2dBUDHRx and every built-in link carries utm_source=truelearners.org, utm_medium=referral and utm_campaign=partners. The brand marks are copied from official company sites and served locally.

The new repository_tlgithub plugin adds GitHub releases to the native Moodle file picker. It requires a one-time GitHub App client ID setup with Device flow enabled and read-only repository permissions. Install the GitHub App on the repositories you want available. Each Moodle user then connects their own GitHub account through GitHub's authorization page. For TrueLearners select the TL account. See plugins/repository/tlgithub/README.md for the exact setup.

GitHub access/refresh tokens use Moodle core encryption and are isolated per user. Downloads use the private release-asset API, validate redirects to public GitHub asset hosts, and never forward the API bearer token to the signed asset host. Incomplete, blocked, malformed or checksum-mismatched ZIP downloads abort and remove the partial file. The repository only imports the ZIP; native Moodle plugin validation and installation confirmation are unchanged.

## Downloads and installation

Use current-installers-2026121814.zip to download all six current installers at once. Extract it before uploading the individual Moodle plugin ZIPs to a bulk installer. The six are theme_truelearners 2026121814, local_tlsparks 2026121813, local_tlaccounts 2026121813, local_tlreferrals 2026121813, repository_tlgithub 2026121814, and the unchanged webservice_trueagent 2026121812 from the previous repair release.

The previous theme ZIP 2026121812 is also attached separately as requested. It is an older reference copy; use theme 2026121814 for the current installation. Do not include both theme versions in one bulk install. Previous theme/MCP assets are downloaded from the prior GitHub release rather than rebuilt under old version numbers.

Back up code, database and moodledata before installation. Install theme and Sparks before the dependent accounts/referrals updates. Finish Notifications and purge caches. Enable/configure the new repository through Moodle. Restore matching backups for rollback; do not uninstall plugins to downgrade.

## Tests and limits

Browser fixtures with Bootstrap and full theme styles check all three overlays, iframe Escape dismissal, focus return, retained parent URL, and ribbon coverage at 375, 768 and 1440 pixels. These use fictional accounts and do not establish live authenticated Moodle behavior or resolve a server-side missing-plugin installation. Ribbon tests preserve existing partner entries and validate UTM/IONOS links. PHP fixtures cover repository account isolation, token refresh, redirect validation, DNS pinning, no bearer forwarding, ZIP completeness/checksum checks, partial-file cleanup and disconnect. Local PHP-WASM substitutes encryption because it lacks Sodium; CI additionally checks the actual Moodle encryption implementation with native PHP. GitHub App consent and the real Moodle file-picker popup remain unverified until the app is configured. Native Moodle ZIP validation runs for every installer.

21st and shadcn read-only tools responded. Existing supplied 21st components were retained. Magic UI and Uiverse were not exposed as tools. No private learner information was sent to UI providers. No production files were uploaded or installed during this work.

## Follow-up repairs in 2026121814

The partner lane now has a stationary two-line Our Partners heading and fades beside that heading. Uploaded HCB and DataCamp logos receive company names independently from their existing captions; administrators can override names with filename-to-name mappings.

Overlay links are intercepted in capture phase before Moodle dropdown navigation, including links with a malformed prefix, and embedded routes use Moodle’s configured base URL. The plugin directories must still exist and be installed.

GitHub device authorization now polls automatically at the server-provided interval, backs off on slow_down, retains transient failures, isolates simultaneous connection windows, and saves an approved token only once. Expired/cancelled/misconfigured requests show distinct reasons. Regression fixtures cover these states; real GitHub consent remains unverified without a configured test account.

Browser follow-up: at 375/768/1440 pixels, all three malformed-prefix menu links opened canonical same-origin iframe routes while a competing document navigation handler was present. Escape returned focus to Switch account, the parent URL stayed unchanged, the heading stayed at x=0, and no browser console warnings/errors were captured. These are isolated browser fixtures rather than production Moodle tests. Termius live diagnostics were unavailable because the connected adapter supports 9.38.1 while the installed application is 10.4.1; its compatibility guard was preserved.
