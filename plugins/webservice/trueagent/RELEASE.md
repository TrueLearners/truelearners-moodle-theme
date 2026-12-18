# TrueAgent MCP 2026121808

This upgrade includes optional Clerk linking and keeps normal Moodle login available. The installer now accepts matching numeric and string representations of an administrator ID while rejecting other accounts. Failures report the stage, exception class and line without disclosing credentials.

An earlier installer still runs the current deployment. If that installer fails, use Moodle's native plugin upgrade with the same ZIP after checking Notifications and backups. Do not remove the existing protocol. Once installed, verify Clerk settings before enabling sign-in. Moodle remains the OAuth issuer.

PHP fixture tests cover both ID types, account isolation and the Clerk and Moodle sign-in paths. Live authentication and deployment require separate verification.
