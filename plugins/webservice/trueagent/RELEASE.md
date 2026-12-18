# TrueAgent 2026121809 — Clerk OAuth

Upgrade the protocol and finish Moodle Notifications. Sign in normally and link your own Clerk account at https://truelearners.org/webservice/trueagent/account.php before switching. Verify membership in the restricted truelearners_mcp service for each linked user. Linking grants no Moodle roles or service membership.

In TrueAgent MCP settings enable Clerk sign-in, use the production publishable key, set the issuer to https://clerk.mcp.truelearners.org and the authorized frontend origin to https://truelearners.org. Enable **Require Clerk OAuth for MCP** after linking. This switch starts off to preserve existing access during migration. When on, all protected MCP requests require Clerk OAuth JWTs. Reconnect clients using the same server URL. Moodle web sign-in remains available. Disable the switch to restore legacy MCP authentication.

Verify https://truelearners.org/.well-known/oauth-protected-resource/webservice/trueagent/server.php lists the Clerk issuer. Discovery uses https://clerk.mcp.truelearners.org/.well-known/oauth-authorization-server. Keep Clerk JWT access tokens and audience enabled. Opaque tokens and session tokens are rejected. Manage Clerk grants in Clerk. Unlinking blocks Clerk MCP access while unlinked. Revoke outstanding grants before re-linking.

Fixture coverage includes signed JWT verification, linked tool execution, denial on permission or membership loss and independent parallel PHP workers. Live OAuth consent and installed version require separate checks.
