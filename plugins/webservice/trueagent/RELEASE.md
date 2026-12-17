# MCP 2026121806 · fix OAuth login rejection

This release contains **only `webservice-trueagent-2026121806.zip`**. Existing monthly refresh tokens, ChatGPT ZIP attachments, administrator installation/confirmation tools and discovery repair are retained.

## Root cause and fix

The authorization endpoint read `code_challenge_method` with Moodle's `PARAM_ALPHAEXT` cleaner. That cleaner permits letters, underscore and hyphen, **but removes digits**: the valid PKCE method `S256` became `S`, which the endpoint rejected as `invalid_request`. The earlier test fixture returned raw parameter values and failed to reproduce this native Moodle behavior.

The method now uses raw-trimmed input followed by an exact `S256` comparison. PKCE is still mandatory; unsupported or altered methods are rejected rather than silently cleaned into valid values. Response type also uses exact input validation. The token endpoint returns an OAuth JSON error for a missing authorization code instead of throwing an unhandled Moodle required-parameter exception.

## After upgrading

Finish the Moodle upgrade through Site administration → Notifications. Retry **Connect/Reconnect** for the existing ChatGPT app and authorize using your Moodle account. No new client ID, secret or per-user OAuth entry is needed. Keep **Manual OAuth clients empty**. If ChatGPT saved an incomplete connection, disconnect that account link and reconnect; do not reuse an old callback URL or expired code. There is no need to reinstall the theme/search plugins.

## Verification

Added the actual upstream Moodle 4.5 parameter enum to the test fixture and apply its native ALPHAEXT/ALPHANUM/ALPHANUMEXT/ALPHA cleaning to request parameters. The old source fails the regression because it redirects to the OAuth error callback instead of Moodle login. The corrected source passes login return URL, consent, issuer/state callback, authorization-code exchange, PKCE rejection, replay protection, separate account identity, refresh rotation and revocation checks. Missing-code requests return JSON errors. MCP SDK, package attachment/installation fixture, PHP syntax and rendered consent checks pass.

Read-only live probes reached the token endpoint and returned JSON for an intentionally unsupported grant. Some probes without an explicit User-Agent received a Cloudflare 403; no firewall change was made and this is not established as the cause of the reported login error. The real ChatGPT-to-Moodle round trip remains unverified; no production code/configuration was changed.

Rollback: disable the endpoint/protocol if needed, and restore matching code/database backups for a full rollback. Do not uninstall the protocol or downgrade files over newer database state. Do not share callback URLs containing authorization codes, state, access tokens or refresh tokens in support messages.
