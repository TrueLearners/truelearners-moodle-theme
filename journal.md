# Change journal

## TrueLearners and TrueAgent split

Moved search and the MCP endpoint into a local Moodle plugin, and added a provider plugin with separately configurable model profiles. Fixed the modal visibility rule behind the gray backdrop, bounded quiz and activity icons, and gave Calendar a main navigation link. Added the homepage studio, gray footer, MCP function list, and repeatable ZIP packaging.

## Automatic TrueAgent overview and Calendar tabs

TrueAgent now uses the first enabled search profile to show an automatic AI overview for site administrators. The profile editor uses a Moodle form, validates fields in place, and shows the account ID only for Cloudflare Workers AI. This release includes the actual 21st Border Beam Search package and moves Calendar into Course and Dashboard navigation.

## Six-package deployment

Separated the MCP protocol, Brevo contact synchronization, and homepage studio into installable Moodle plugins. Added a Moodle-login authorization-code flow and a dispatcher for registered external functions, with native account permissions on each call. Search now includes accessible indexed content and course summaries, and hides empty AI overviews.

## Search coverage and MCP discovery notes

Added live activity-name and page-content lookup for enrolled courses when the search index has no matching document. MCP now checks the enabled protocol list as well as its endpoint setting. Added callback and metadata-routing instructions for the browser sign-in flow.

## Search admin tools 2026121802

Added staff action planning with exact function and argument review, current-session Moodle execution, role rechecks and single-use confirmation plans. Added an administrator ZIP upload route into Moodle's native plugin validation and upgrade flow. The release workflow publishes only the search plugin archive.

## MCP automatic sign-in 2026121802

Added automatic ChatGPT client metadata and public dynamic registration, eliminating per-person client entries while retaining Moodle login, consent and native permissions. Added an administrator registry with editable redirects and immediate OAuth-client revocation, plus a backed-up discovery routing action for shared hosting. Added PHP endpoint and MCP transport verification and a dedicated workflow that publishes only the MCP protocol ZIP.

## MCP monthly connections 2026121803

Added rotating refresh tokens with a fixed 30-day lifetime, per-refresh account and service checks, and connection revocation on authentic token reuse. Diagnosed the live disabled endpoint and missing discovery route, then added public discovery challenges, issuer-relative fallbacks and an admin repair action which preserves other protocols and host rules. Expanded endpoint tests for refresh binding, current permissions, expiry and discovery repair, and published only the MCP protocol ZIP.

## MCP plugin ZIP installation 2026121804

Fixed discovery backup creation by replacing an API that does not exist in Moodle 4.5, and removed that invented function from the test fixture. Added administrator-only chunked ZIP uploads, native package validation, exact confirmation and a cron installation job which rechecks permissions, deploys through Moodle and verifies the resulting database version. Added real ZIP and upstream-validator tests for integrity, ownership, unsafe paths, approval, dependency blocks and administrator demotion, while preserving monthly OAuth refresh and publishing only the MCP archive.

## MCP ChatGPT attachments 2026121805

Added OpenAI file-input metadata so compatible ChatGPT hosts can pass an attached plugin ZIP directly, with server-side download, checksum calculation and native validation. Preserved the separate administrator confirmation and cron installer, and added approved download hosts, pinned public-IP HTTPS, streaming limits and cleanup without persisting signed links. Expanded fixtures for attachment imports and file-schema scanning, clarified cron setup versus script installation, and published only the MCP ZIP.

## MCP OAuth parameter fix 2026121806

Reproduced valid PKCE authorization being rejected because Moodle's alphabetic parameter cleaner removed the digits from S256, and replaced that cleaner with exact raw-input validation. Added the actual Moodle 4.5 parameter enum to the request fixture so the old implementation fails and the corrected login, consent, callback and token exchange pass. Preserved monthly refresh, attachments and installation tools, made missing-code errors return OAuth JSON, and published only the MCP ZIP.

## Theme course rewards tabs 2026121802

Moved Leaderboard and Shop from the floating primary navbar into native course secondary navigation with course-scoped URLs. Kept the course frame and selected tab on rewards pages, with an accessible fallback for layouts without secondary navigation. Checked PHP/layout behavior and responsive rendered fixtures, then added a theme-only packaging workflow and release.

## MCP 2026121807

Added optional Clerk identity linking with Moodle consent. Each user can review and revoke connections. Signed token tests cover invalid claims and prevent restoring grants after unlinking.

## MCP 2026121808

Fixed mismatched administrator ID types during cron installation. Added a regression test for string IDs. Installer errors now identify the failing stage.

## 2026121809

Added Clerk OAuth discovery and strict JWT checks. Linked accounts retain their current Moodle service and capability restrictions. Parallel fixtures exercise repeated calls and permission denial.

## 2026121810

Isolated Clerk sign-in from Moodle’s AMD loader. The page retains Moodle session checks and its fallback link. Authentication responses disable caching.

## Sparks and inline connections 2026121811

Moved rewards and spending into an independent Sparks plugin with birthday, onboarding and annual awards. Added remembered learner accounts, referral qualification and the adapted 21st UI components, while preserving Moodle permissions and legacy URLs. Added transaction, migration, account-isolation, inline-consent and browser checks, with production-only verification limits documented.

The reviewed batch now includes the supplied 21st Profile Selector and How It Works components in TrueLearners colors. Registration copy is editable and partner destinations include referral UTM tags. Account actions retain Moodle session checks and TL-Entry sign-in; referral rewards are checked using SQLite integration fixtures.

## 2026121812 — registration layout and multi-ZIP staging
Fixed the homepage registration canvas collapsing under Bootstrap’s important height utility, and prevented rotated note overlap on tablets and phones. Added an administrator-only MCP tool that validates multiple attached ZIPs and aborts with cleanup if any download or package fails. Rechecked the full-style browser fixture and Moodle-native ZIP/security tests before publishing the two changed packages.

The legacy theme-only release workflow also triggered from the version bump and packaged stale browser assets. Its duplicate release was withdrawn, and that workflow now requires manual dispatch and a complete asset build. The combined repair release remains the tested download for this change.

## 2026121813 — glass overlays, continuous partners and GitHub file picker
Moved account switching, referrals and Sparks into same-origin glass overlays while preserving native sign-in and authorization. Moved the partner ribbon below the book, retained existing uploads and added InterServer, Cloudflare and IONOS with referral UTM links. Added a per-user GitHub releases repository plugin, tested download failure cleanup, and packaged a combined release with the prior theme/MCP assets included for convenience.


## Partner heading and device authorization 2026121814

Added a stationary Our Partners heading, a fading logo lane, and consistent uploaded partner company names. Moved overlay interception ahead of Moodle dropdown navigation and normalized embedded plugin paths. Reworked GitHub device authorization into isolated automatically polled requests with backoff, idempotent approval and specific errors, with regression fixtures and a combined release workflow.


## Learner and account repairs 2026121815

Fixed required exception arguments and separated saved profile retention from seven-day switch authorization, including administrator profiles. Staff can now refer eligible learners without receiving Sparks or priority rewards themselves. Imported the installed team directory source for development, corrected its staff-image file area, preserved submitted draft IDs and added visible-before-JavaScript photo/card fallbacks; production was inspected but not changed.

## 2026122800 · Pocket and live-class staging packages

Added encrypted read-only course downloads, the public offline shell and optional theme download entry. Added a native Zoom activity and meeting room with capability-derived roles, single-use signed launch and Moodle-first attendance/webhook retries; retained existing recurring meeting URLs. PHP, package and synthetic browser tests pass, while real Zoom credentials, identity-provider sign-in and production installation remain pending.

## Checkpoint cards and GitHub picker repair · 2026123103
The theme now waits for the homepage DOM before mounting the supplied checkpoint component and labels the existing count Active learners. GitHub device polling continues in the background and reports a recoverable return state when its file picker is unavailable. Component-browser and automated flow/download fixtures pass; live private-release import remains an authenticated integration check.
