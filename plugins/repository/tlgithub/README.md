# GitHub releases repository for Moodle 4.5

Adds **GitHub releases** to Moodle's native file picker. Connect each Moodle user to their own GitHub account, browse accessible repositories and release ZIP assets, and import a ZIP into the normal draft-file area. Selecting an archive does not install it. Moodle's plugin installer still validates and confirms installation separately.

## One-time setup

1. Install repository_tlgithub and enable **GitHub releases** under Site administration → Plugins → Repositories → Manage repositories.
2. Register a GitHub App owned by TrueLearners. Enable Device flow; grant only read access to Contents and Metadata. Install the app for the repositories you want available. Add the app's client ID in the Moodle repository settings. This plugin does not need a client secret for device flow.
3. In a Moodle file picker, select GitHub releases → Connect GitHub. Open GitHub's device page, enter the displayed code and select the TL GitHub account. Return and check the connection. The file picker refreshes after authorization.
4. Browse repository → release ZIP. Downloads are copied into Moodle, with a 50 MiB limit. Account permissions, GitHub App installation access and organization approval continue to apply.

Manager/admin access is enabled by default. Grant repository/tlgithub:view through Moodle roles if other users need it. Tokens are isolated per Moodle user and encrypted using Moodle's core Sodium encryption. Expiring device tokens refresh automatically; revoked or invalid tokens require reconnection. Disconnect clears the local connection; GitHub's app settings can revoke authorization itself.

Downloads use GitHub's authenticated asset API, then follow only a validated, DNS-pinned GitHub asset-host redirect without forwarding the authorization header. ZIP size and available SHA-256 metadata are checked. Failures remove the partial file and show an abort message. The GitHub API is only read through this plugin; no repository changes are sent.

Device/refresh flow: https://docs.github.com/en/apps/oauth-apps/building-oauth-apps/authorizing-oauth-apps
Moodle repository API: https://moodledev.io/docs/4.5/apis/plugintypes/repository

Local tests substitute HTTP and token encryption because the local PHP-WASM runtime lacks Sodium. GitHub Actions additionally runs Moodle's actual encryption implementation under native PHP with Sodium. Live authorization requires your GitHub App configuration and is not claimed as tested before setup.

## 2026123103 popup repair

Device polling continues while the popup is in the background and resumes on visibility or restored-page events. Success refreshes the originating repository explicitly. If the opener is gone, the popup confirms success and tells the user to reselect GitHub releases; it no longer silently swallows that condition. Requests have a timeout and retain recoverable retry behavior. No credentials, scopes or capability grants are changed.

The automated popup, PHP device-flow, refresh and ZIP-download fixtures pass. Live private-release authorization/download remains a separate authenticated check; do not treat these fixtures as evidence of GitHub App installation access. Install the ZIP as an update, purge Moodle caches, then test in the file picker. Selecting a ZIP imports it only; installation still requires Moodle validation and confirmation.

## 2027010101 named-control endpoint repair

The previous popup repair accidentally used form.action, but a hidden input named action shadows that browser property. Polling now reads the literal action attribute, falling back to the current URL. The fixture deliberately supplies an input-like action property and asserts the exact polling URL. This fixes the frontend routing error without altering OAuth scope, credentials or Moodle permission checks.


## 2027010102 OAuth wire encoding

Moodle sets the PHP query separator for HTML. OAuth form bodies now explicitly use ampersands with RFC 3986 encoding. Regression fixtures run under the Moodle HTML separator setting. The classroom also uses the component SDK password field populated with the actual meeting passcode from Zoom, rather than the encrypted link parameter; ZAK remains host-only.
