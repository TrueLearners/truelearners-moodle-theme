# MCP 2026121804 · administrator plugin ZIP installation

**Only `webservice-trueagent-2026121804.zip` is attached to this release.** It upgrades the MCP protocol independently of the theme, search, AI provider, mail and builder plugins.

## Discovery repair fixed

Replaced the nonexistent `make_plugin_directory()` call with Moodle 4.5's `make_writable_directory($CFG->dataroot.'/webservice_trueagent')`. The repair test no longer defines the nonexistent function, so it catches this regression. After upgrading, open `/webservice/trueagent/clients.php` as administrator and retry **Enable MCP and repair discovery**. Manual OAuth clients stays empty; use ChatGPT CIMD or DCR. Monthly rotating refresh tokens are retained.

## Install a plugin through ChatGPT

Five built-in MCP tools are now available to **current site administrators** without synchronizing external functions:

1. `trueagent_plugin_upload_start`: filename, exact byte count and SHA-256 of the actual ZIP.
2. `trueagent_plugin_upload_chunk`: consecutive base64 chunks, up to 192 KiB of decoded bytes each. The returned offset and byte comparison make retries safe.
3. `trueagent_plugin_validate`: native Moodle component detection and package validator; returns component, version, checksum, validation messages and an exact confirmation phrase.
4. `trueagent_plugin_install_confirm`: after the administrator explicitly confirms the displayed package in ChatGPT, submit that exact phrase. The server revalidates the package and queues one owner-bound installation task.
5. `trueagent_plugin_status`: check the result. **Only `installed` means code deployment and the database upgrade completed and Moodle's installed version was verified.** `queued` means cron has not completed it.

Use a ZIP attachment whose bytes your ChatGPT client can read and base64-encode, or another MCP client capable of sending those chunks. The server does not fetch arbitrary URLs or receive ChatGPT attachments automatically. A client without file-byte access cannot upload a file merely by mentioning its name.

Normal **CLI Moodle cron must run** on the hosting account. No shell execution, Node service, root permissions or extra plugin is needed by this implementation. The task rechecks the approving administrator's current account and deployment permissions, then uses Moodle's native plugin manager, dependency/environment gates and non-core database upgrade functions. Teachers and students cannot list or invoke these tools. Native deployment-disable settings, filesystem permissions, downgrade checks and core-plugin protections remain enforced.

Package limits: 50 MiB compressed, 200 MiB expanded, 10,000 entries, five active uploads and 100 MiB of active declared upload bytes per administrator. Preparation expires after two hours. Queued jobs/status records expire after seven days; normal cron cleans expired uploads. Successful ZIPs are removed after installation. Native archives of replaced plugin code remain under Moodle's own management.

Confirmation authorizes code deployment and database changes. Keep a code/database/moodledata backup first. Missing dependencies or environment failures after deployment produce `upgrade_blocked`, with the native Notifications recovery URL; database failures produce `failed`. Files or database changes may already exist. Do not blindly retry or assume automatic rollback. During an upgrade, MCP dispatch permits status monitoring but blocks other tools. No browser confirmation is required for a successful, explicitly confirmed cron job; recovery or plugin-specific configuration can still require Moodle administration.

## Verification and limits

PHP 8.3 tests passed with **real ZIP bytes and the actual Moodle 4.5 component detector and package validator**, including chunk retries, owner/admin restrictions, unsafe archive paths, altered ZIP rejection, confirmation and queue behavior. The task's deployment/database APIs are substituted in the fixture: normal completion, dependency blocks and loss of administrator privileges are checked, but this is **not a full Moodle installation test**. OAuth/refresh, official MCP SDK, discovery repair and browser consent regressions pass. Production was untouched; a disposable Moodle with normal cron is still needed to verify real deployment, upgrade recovery and host permissions.

For rollback, disable the MCP endpoint/protocol and restore matched code/database backups if necessary. Do not uninstall or install an older version over newer database state. Existing routing backups remain in moodledata/webservice_trueagent.
