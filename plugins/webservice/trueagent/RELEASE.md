# MCP 2026121802 · automatic Moodle sign-in

This release contains **only `webservice-trueagent-2026121802.zip`**. The theme, search, AI provider, mail and studio plugins are unchanged.

- Automatic ChatGPT client metadata registration and dynamic registration for other compatible MCP clients. Leave **Manual OAuth clients empty**.
- Moodle login and explicit **Continue to Moodle** consent for each account, with native per-user roles and capability checks. No per-person client setup or automatic privilege grants.
- Admin client list with edit, enable and revoke controls; exact HTTPS callback validation, issuer identification, S256 PKCE, single-use codes and one-hour per-account tokens.
- Admin-controlled Apache/LiteSpeed discovery-route setup with backup and a test link. This is a one-time server routing step, not a client allowlist to maintain.

After upgrading: enable endpoint and Automatic OAuth clients, enable TrueAgent protocol, synchronize service functions and enable/test the discovery route. In ChatGPT add OAuth MCP URL **https://truelearners.org/webservice/trueagent/server.php**, with optional client ID/secret empty.

PHP 8.3 endpoint fixtures and MCP SDK transport checks are local substitute-environment tests. Production and live ChatGPT linking were not changed or verified. Refresh tokens are not implemented; one-hour access tokens require reauthorization. See the bundled README for setup, host routing and rollback details.
