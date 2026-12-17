# MCP 2026121803 · monthly connections and discovery repair

This release contains **only `webservice-trueagent-2026121803.zip`**. No theme, search, AI, email or builder update is required.

- One-hour access tokens refresh automatically with rotating refresh tokens, for up to **30 days from consent**. Monthly reconnection, rather than hourly login. Existing connections need one new consent to obtain their first refresh token.
- Every refresh rechecks account status, the current MCP capability, dedicated service membership, expiry, IP restrictions and required service capabilities. Native Moodle checks current permissions on each tool call; no old admin role is preserved.
- Refresh tokens are client/audience bound, signed and rotated under a connection lock. Reuse of a previous valid refresh token revokes that entire connection and its access tokens. Raw refresh tokens are not stored. Each connection uses one bounded family record rather than a new permanent record per rotation.
- Public discovery now returns the OAuth challenge even before the transport is enabled. Added issuer-relative discovery fallbacks, standard protected-resource routing, and a single admin **Enable MCP and repair discovery** button which enables the transport/protocol and updates backed-up discovery rules without changing user roles or unrelated host rules.

## Fix the error shown in ChatGPT

Read-only live checks found `server.php` returning **404 Endpoint disabled**, and the standard authorization-server discovery URL returning **404**; `metadata.php` and the issuer-relative discovery URL responded. A ZIP cannot activate settings on an installed site without its administrator doing so.

After upgrading, open **https://truelearners.org/webservice/trueagent/clients.php** as a site administrator and click **Enable MCP and repair discovery**. Check the discovery test link returns JSON. The action enables Moodle web services, the TrueAgent protocol, endpoint and automatic registration; it prepends/updates only the marked root discovery rules and backs up the previous file in moodledata. If root rules are not writable, the hosting provider must install the displayed rule. Synchronize service functions if not already done.

In ChatGPT retry discovery for **https://truelearners.org/webservice/trueagent/server.php**. Select **Client ID Metadata Document (CIMD)**, or **Dynamic Client Registration (DCR)**; **do not use User-Defined OAuth Client** (the selected method in the screenshot). Leave Moodle's Manual OAuth clients empty. No per-person allowlist or client secret is needed. If using manual endpoint discovery, the authorization URL is `https://truelearners.org/webservice/trueagent/authorize.php`, token URL is `https://truelearners.org/webservice/trueagent/token.php`, registration URL is `https://truelearners.org/webservice/trueagent/register.php`, token auth method is `none`, and scope is `moodle`; keep registration automatic.

PHP 8.3 endpoint fixtures cover refresh rotation, absolute monthly expiry, wrong-client/audience rejection, suspension, capability removal, service removal/expiry, replay revocation and discovery repair with preserved rules. Official MCP SDK checks and browser consent fixtures pass locally. Real Moodle/ChatGPT linking is not verified, and production settings/files were not modified.
