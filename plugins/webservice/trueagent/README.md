# TrueAgent 2026121809 — Clerk OAuth

Upgrade the protocol and finish Moodle Notifications. Sign in normally and link your own Clerk account at https://truelearners.org/webservice/trueagent/account.php before switching. Verify membership in the restricted truelearners_mcp service for each linked user. Linking grants no Moodle roles or service membership.

In TrueAgent MCP settings enable Clerk sign-in, use the production publishable key, set the issuer to https://clerk.mcp.truelearners.org and the authorized frontend origin to https://truelearners.org. Enable **Require Clerk OAuth for MCP** after linking. This switch starts off to preserve existing access during migration. When on, all protected MCP requests require Clerk OAuth JWTs. Reconnect clients using the same server URL. Moodle web sign-in remains available. Disable the switch to restore legacy MCP authentication.

Verify https://truelearners.org/.well-known/oauth-protected-resource/webservice/trueagent/server.php lists the Clerk issuer. Discovery uses https://clerk.mcp.truelearners.org/.well-known/oauth-authorization-server. Keep Clerk JWT access tokens and audience enabled. Opaque tokens and session tokens are rejected. Manage Clerk grants in Clerk. Unlinking blocks Clerk MCP access while unlinked. Revoke outstanding grants before re-linking.

Fixture coverage includes signed JWT verification, linked tool execution, denial on permission or membership loss and independent parallel PHP workers. Live OAuth consent and installed version require separate checks.

## Earlier Moodle-issued OAuth mode

# TrueAgent MCP 2026121807

Optional Clerk sign-in now links a verified Clerk identity to an existing Moodle account with explicit confirmation. Moodle continues to handle OAuth consent and permissions. The account page at /webservice/trueagent/account.php lets you review expiration dates, revoke individual connections and disconnect Clerk. Disconnecting retains an inactive pairing to prevent silent reassignment and invalidates its OAuth grants.

Clerk starts disabled. After upgrading, verify the TrueAgent MCP settings for the Clerk issuer, publishable key and Moodle frontend origin before enabling it. Normal Moodle login remains available. Test with separate accounts on staging, including your MFA policy. Disable Clerk to stop new Clerk sign-ins. Restore matching database and code backups for a full rollback.

PHP 8.3 fixture tests cover signed JWTs, account isolation, revocation, native login fallback, MCP transport and plugin validation. Live Clerk login, MFA and production database upgrades remain unverified.

# TrueAgent MCP · automatic Moodle sign-in

Moodle 4.5, component `webservice_trueagent`, version 2026121807. PHP and normal Moodle cron only; no Node service is needed on the host.

## Connect ChatGPT

1. Upgrade **only this webservice plugin** using the ZIP from the GitHub release. Finish the Moodle upgrade in Site administration → Notifications. Back up code and database first; use staging before production.
2. In Site administration → Plugins → Web services, enable web services and the **TrueAgent** protocol. In TrueAgent MCP settings enable **Enable MCP endpoint** and **Automatic OAuth clients**. **Leave Manual OAuth clients empty.** No client ID, callback entry or per-person record needs to be typed there.
3. Open **Manage OAuth clients and enable discovery routes**. On Apache/LiteSpeed, click **Enable MCP and repair discovery** once. This prepends one narrowly scoped rule to the root `.htaccess` and backs up its previous contents in moodledata. The discovery test link must return JSON, not a login page or 404. If the root file is not writable, the page shows the exact rule for the host. Subdirectory Moodle installations need that rule at the domain root, not inside the Moodle subdirectory. Nginx needs an equivalent location configured by the host.
4. Run **Synchronize service functions** once, and again after adding plugins that register external functions. Do not add each user manually to the service: explicit OAuth consent adds their own account to the dedicated restricted service without changing their role. Existing service-user IP and expiry restrictions remain in force.
5. Add a custom MCP app in ChatGPT using **OAuth** authentication and URL `https://YOUR-MOODLE-HOST/webservice/trueagent/server.php`. Leave optional client ID/secret fields empty so it uses automatic client discovery/registration. ChatGPT account/workspace policy still determines whether custom apps can be added.
6. Connecting opens Moodle's own login (including configured Moodle SSO), then **Continue to Moodle** consent for the signed-in account. If already signed into Moodle, it goes straight to consent. No password is collected by this plugin. Each account receives its own one-hour access token and a rotating refresh token. Compatible clients renew access automatically without another browser login for up to **30 days from the original consent**. The deadline does not extend when refreshed. Then reconnect once through Moodle; reconnect sooner if the user, client or connection is revoked. Existing pre-refresh connections need one new authorization to obtain a refresh token.

For TrueLearners, the MCP URL is **https://truelearners.org/webservice/trueagent/server.php**. The issuer is **https://truelearners.org/webservice/trueagent**. Discovery is **https://truelearners.org/.well-known/oauth-authorization-server/webservice/trueagent**. Protected-resource metadata is advertised directly in unauthenticated responses.

## No manual client list to maintain

ChatGPT's official `https://chatgpt.com/oauth/client.json` metadata is fetched over HTTPS, with redirects disabled, strict origin/path checks, size and time limits, exact callback matching and a one-hour cache. Its stable callback is `https://chatgpt.com/connector_platform_oauth_redirect`. Callback-specific ChatGPT metadata documents are also supported. The administrator never needs to enter either value in the legacy textarea.

Other compatible MCP clients use OAuth Dynamic Client Registration at `register.php`. Public registration accepts exact HTTPS redirects and the public-client authorization-code and refresh-token flows only. It grants no account access. Every connection still needs Moodle authentication, explicit CSRF-protected consent, S256 PKCE, the exact resource/audience and a short-lived single-use code. Global registration is limited to 20 new clients per minute and 2,000 stored clients. Unused dynamic clients expire after 30 days. Disable Automatic OAuth clients to stop new registration.

The management page lists application names, IDs, redirect URLs, registration source and enabled state. **Edit** saves an administrator override which metadata refresh cannot overwrite. **Revoke** blocks the client's OAuth tokens immediately; disabling a client also prevents new authorization and token issuance. Re-enabling restores unexpired tokens. A revoked client is retained so it cannot silently re-register under the same ID. Other independently registered applications remain independent clients.

Manual OAuth clients remains an optional legacy import field, not a user list. The normal setup leaves it empty. A shared ChatGPT application identifies the app, while separate Moodle sessions identify people.

## Permissions and scope

No role is assigned or elevated. Native Moodle token authentication still checks account status, service membership, token restrictions and expiry; each external function checks its current native Moodle capabilities and context. An administrator retains administrator powers; a teacher or student retains only the actions their Moodle account permits. The bridge exposes registered Moodle external functions synchronized into the dedicated service, not arbitrary PHP or every browser-only administration screen. OAuth registration is not an unrestricted admin backdoor.

Existing manually created native service tokens keep native authentication. Client revocation controls newly issued OAuth tokens; revoke older manually created tokens in Moodle's token administration. This plugin does not install itself, modify production, send emails or assign admin accounts.

## Discovery and rollback

The root route is required by OAuth metadata discovery for an issuer with a path. The plugin's bundled `.htaccess` also provides the issuer-relative fallback. Plugin installation itself does not write root routing files; an authenticated site administrator must click the routing action. The action uses Moodle session checks, an exclusive file lock and a moodledata backup, and refuses symlinks. The repair button also enables Moodle web services, the TrueAgent protocol, endpoint and automatic registration, preserving other protocols and existing account roles. It updates the marked block instead of duplicating it. Keep Apache/LiteSpeed rewrite enabled.

To remove discovery, delete only the marked BEGIN/END TrueAgent OAuth discovery block from the root `.htaccess`. Restore a backup only if no unrelated routing edits occurred since it was made. Disable the endpoint and protocol for immediate rollback without deleting configuration or accounts. Restore matching database/code backups for a full version rollback; do not uninstall to downgrade.

## Verification

`tests/mcp-oauth.mjs` runs the real PHP endpoints under PHP 8.3 WASM with substitute Moodle authentication/database services. It checks discovery consistency, automatic ChatGPT metadata registration, DCR, invalid HTTPS callbacks, login return URL, consent, cancellation and issuer responses, PKCE and replay rejection, separate account tokens, and revoked clients. It does not perform a real Moodle login or a live ChatGPT connection. The official MCP SDK transport regression is tested separately with mocked Moodle services. Test discovery, admin/teacher/student permissions, token expiry and actual ChatGPT linking on your installed Moodle before relying on privileged actions.

References: [OpenAI MCP authentication](https://developers.openai.com/plugins/build/auth), [RFC 7591](https://www.rfc-editor.org/rfc/rfc7591), [RFC 9207](https://www.rfc-editor.org/rfc/rfc9207).

## Refresh-token lifecycle

Refresh tokens last 30 days from explicit consent, rotate every time they are used, and are bound to the same client, user and MCP resource. The family lock is acquired before reading grants directly from the database to prevent stale-cache reuse. Each family stores a signing key and the current token hash, never a raw refresh token; this avoids keeping hundreds of used-token records per user on shared hosting. A signed old token proves reuse and revokes that family immediately. Invalid signatures and mismatched client IDs do not revoke other users' connections. The client's OAuth library must persist the replacement token before its next refresh. Concurrent refreshes with the same old token are treated as reuse.

Refresh does not copy roles into tokens. Moodle's current permissions apply to each tool call. Refresh additionally rejects suspended, deleted, unconfirmed or nologin accounts, removed/expired/IP-restricted service membership, lost MCP capabilities and disabled clients. Cron removes expired families and access mappings. Normal Moodle token management still controls native tokens.

## Diagnose ChatGPT discovery

The supplied screenshot shows **User-Defined OAuth Client** selected after discovery failed. After running the repair action, retry discovery and select **CIMD** (preferred) or **DCR**, not User-Defined. Leave the legacy OAuth clients textarea empty. Public unauthenticated GET/HEAD/POST requests now advertise the metadata challenge even while the transport is disabled; actual authorization and tool execution still require the enabled service and account checks. The bundled .htaccess includes authorization-server and OpenID-style issuer-relative discovery locations; no OpenID identity scopes or ID tokens are implemented. The root standards-based route remains available through the repair action.

## Admin plugin installation through MCP (2026121804)

The MCP now includes upload-start, base64-chunk, native-validate, confirmed-install and status tools for current site administrators. See [this release's workflow and limits](RELEASE.md). They are built in to the protocol and do not depend on the search plugin or a manual service synchronization. A client must be able to read the real ZIP's bytes, compute its checksum and send chunks; a ChatGPT file attachment is not automatically passed to the MCP.

Validation returns the component, version, hash, native messages and an exact confirmation phrase. The client must show the package identity and ask for explicit user confirmation before calling the destructive install tool. The exact phrase binds approval to that validated package; it is not independent proof of a human chat turn, so the ChatGPT client's own tool approval controls must be respected. No package content is treated as authorization.

Confirmation queues a Moodle ad hoc task associated with the approving administrator. Normal CLI Moodle cron performs native code deployment and dependency/environment checks, then runs Moodle's non-core database upgrade and verifies the installed version. Only `installed` is success; use status rather than assuming a queued job is complete. Ownership, account status, current site-admin status, native deployment settings and package integrity are rechecked. No account is promoted and no shell commands run. Third-party install scripts execute with the same server authority as Moodle's native installer once the administrator has confirmed the package.

This updates extension plugins only, not Moodle core or its bundled standard plugins. Missing dependencies are not silently installed. If deployment succeeds but a dependency/environment check blocks database upgrades, the task reports `upgrade_blocked`; use Moodle Notifications to recover. Core installation code can terminate on failure, so a shutdown monitor marks interrupted jobs failed instead of reporting success. Other MCP tools are unavailable while an upgrade is pending/running; authenticated admin status monitoring remains available. Back up code, database and moodledata before approving installation or upgrades.

The undefined discovery backup API was corrected to `make_writable_directory`, a supported Moodle 4.5 API. `tests/mcp-plugin-install.mjs` exercises actual Moodle ZIP component detection and validation against real ZIPs, with deployment/database/task services substituted. The upstream GPL test fixtures retain their original license headers; they are not shipped in the installable ZIP.

## Direct ChatGPT attachments (2026121805)

Prefer `trueagent_plugin_upload_attachment` when using ChatGPT: its `file` argument is declared with `openai/fileParams` and the full OpenAI file schema. The ChatGPT host supplies the signed download reference, and Moodle streams the file, calculates size/checksum and validates it. The human user only attaches the ZIP, requests validation and confirms the displayed package before installation. Do not ask them to encode base64 or create a download URL. Other compatible clients can still manage chunked uploads internally.

Refresh the app's tool catalog after installing this update. Platform attachment support is required and is not guaranteed by a server-side plugin; live transfer has not been verified in ChatGPT. If the host cannot supply the real file reference, report that limitation instead of inventing a URL or claiming upload success. Temporary URLs may need refreshing or the ZIP reattaching.

Download hosts are editable in MCP settings. Defaults allow OpenAI CDN subdomains and Azure Blob Storage subdomains. Empty means disabled. Only direct, TLS-verified HTTPS/public-IPv4 downloads are allowed; DNS is pinned and redirects are not followed. Signed links are not persisted. Direct outbound network access is required because the downloader deliberately bypasses environmental proxies to maintain address pinning. Moodle's existing validation, site-admin checks, explicit confirmation, native installation job and monthly OAuth connections remain unchanged.

Moodle ships its cron script, but whether a shared-hosting installer schedules it is account-specific. Check for an existing cPanel cron entry and recent Moodle task runs; do not assume it exists or add duplicate schedules. The plugin does not configure the hosting account's cron service.

## OAuth parameter-cleaning fix (2026121806)

`code_challenge_method` must not use Moodle's `PARAM_ALPHAEXT`: it strips digits and corrupts `S256`. The endpoint now preserves the raw-trimmed value and requires exact `S256`, while continuing to validate the actual SHA-256 PKCE proof during code exchange. Unsupported methods remain rejected. Missing-code token requests return structured OAuth JSON errors.

The OAuth fixture now loads Moodle 4.5's real `core\param` enum for native parameter cleaning, rather than returning every input unchanged. The old implementation fails that regression; the corrected login/consent/code-exchange flow passes. A full installed-Moodle/ChatGPT account-linking test is still required; local HTTP fixtures do not establish live login success.
