# MCP 2026121811 · inline Clerk account linking

The consent.php route checks the signed Clerk identity before displaying Clerk OAuth consent. A new identity is sent to native Moodle login and explicit one-to-one linking, then resumes the original consent query on the fixed local route. Linking authorizes the same Moodle user for the restricted MCP service without adding roles. Returning linked identities can consent while a different Moodle browser session remains active.

Moodle remains authoritative for all tool permissions. Clerk-only mode verifies OAuth JWT issuer, signature, expiry, token type and exact audience. The custom consent route must be configured in Clerk after deployment and verified. Ordinary Moodle login remains available.

The production Clerk config preview accepts the network-path consent URL //truelearners.org/webservice/trueagent/consent.php. It has not been activated before deployment. The equivalent browser destination is https://truelearners.org/webservice/trueagent/consent.php. Verify the real agent round trip after switching routing.

Tests cover first-time linking, native Moodle return, service membership, returning linked identity, PKCE, discovery and per-role access with substituted Moodle services. They do not establish a live Clerk login. Restore matching backups for rollback.
