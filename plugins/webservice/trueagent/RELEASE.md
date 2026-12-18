# TrueAgent MCP 2026121807

Optional Clerk sign-in now links a verified Clerk identity to an existing Moodle account with explicit confirmation. Moodle continues to handle OAuth consent and permissions. The account page at /webservice/trueagent/account.php lets you review expiration dates, revoke individual connections and disconnect Clerk. Disconnecting retains an inactive pairing to prevent silent reassignment and invalidates its OAuth grants.

Clerk starts disabled. After upgrading, verify the TrueAgent MCP settings for the Clerk issuer, publishable key and Moodle frontend origin before enabling it. Normal Moodle login remains available. Test with separate accounts on staging, including your MFA policy. Disable Clerk to stop new Clerk sign-ins. Restore matching database and code backups for a full rollback.

PHP 8.3 fixture tests cover signed JWTs, account isolation, revocation, native login fallback, MCP transport and plugin validation. Live Clerk login, MFA and production database upgrades remain unverified.
