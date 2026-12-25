# TrueLearners · Moodle 4.5

Student learning, Sparks rewards and role-aware agent connections in the TrueLearners palette.

[Release downloads](https://github.com/TrueLearners/truelearners-moodle-theme/releases) · [Testing report](docs/SPARKS-TESTING.md) · [Installation and rollback](docs/SPARKS-RELEASE.md)

| Package | Responsibility |
| --- | --- |
| theme_truelearners | Standalone theme, sponsor ribbon and course learning trail |
| local_tlsparks | Ledger, shop, onboarding, birthdays and annual awards |
| local_tlaccounts | Remembered learner accounts and profile selector |
| local_tlreferrals | Enrollment-qualified invitations and reward pairs |
| webservice_trueagent | Moodle-authorized MCP with optional Clerk OAuth |

The theme has no Boost or Moove parent. Existing Moodle integrations and plugin URLs are preserved. PHP and standard Moodle cron run the installed system. Browser assets are compiled before packaging.

## Build the installable ZIPs

Run the following from a checkout on a development machine or SSH environment with Node and Python.

```bash
bash scripts/build-releases.sh
```

This creates five verified ZIPs and a checksum manifest in dist. Every archive has exactly one plugin directory and excludes node_modules, development UI sources and credentials. GitHub Actions performs the same build and publishes the release assets.

## Verification

The test suite covers PHP syntax, TypeScript, real SQLite transactions, migration, reward idempotency, account isolation, onboarding HTTP checks, OAuth and native Moodle ZIP validation. Browser fixtures use fictional learner data. The testing report distinguishes those checks from unperformed production registration, mail delivery and Clerk consent.

## UI provenance

The Referral Card and Reward Card come from the connected 21st MCP and are adapted for Sparks. Radix dialog primitives handle welcome-tour focus and dismissal. The account selector, chart, sponsor ribbon and course trail retain native Moodle integration.

## Preserved integrations

The existing search, AI provider, Brevo mail and page-builder plugins remain in plugins. This release packages the components changed for Sparks. Meet the Team remains unchanged for the user's later revision.

The 2026121812 theme/MCP repair fixes the registration section’s Bootstrap height conflict and adds all-or-abort multi-ZIP attachment validation. See [repair and testing notes](docs/THEME-MCP-REPAIR.md).

The [2026121813 release](docs/OVERLAYS-GITHUB-RELEASE.md) includes account/referral/Sparks overlays, a continuous partner ribbon and a GitHub releases repository for the Moodle file picker. The current-installers archive contains the six current plugin ZIPs; extract it before using a bulk installer. See the repository plugin README for the one-time GitHub App connection setup.
