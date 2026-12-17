# Search plugin 2026121802

Open Search and expand **Moodle tools**. Staff with activity-management permission in a course and site administrators can prepare an action using the first enabled search model profile. The AI selects a matching registered Moodle external function and its arguments. Missing information produces a follow-up question. The review shows the exact function and parameters before **Confirm and run** executes it through Moodle's validated API under the current session user. Plans expire after ten minutes and are consumed before execution. Students have direct search access.

**Install plugin** is an admin-only action that opens the included ZIP uploader. It checks site-administrator status, the Moodle installation settings and the session key. The package then passes to Moodle's installer for validation, installation confirmation and database upgrade. The host must allow code deployment and writable plugin directories.

The automatic overview remains read-only. Preparing an action sends the action request and relevant function schemas to the configured AI provider. Provider credentials stay on the server. The current user must review every action.

PHP 8.3 fixtures verified that planning makes no changes, confirmation executes once, replays fail, role changes are checked, teachers are checked in a course context and admin installation produces the upload handoff. Browser checks exercised action review and confirmation in a local fixture. Real Moodle permissions, external-function behavior, model responses and plugin installation remain unverified on an installed site. No production operations occurred.

Only the search plugin ZIP is included in this release. Install through Moodle's plugin installer as an upgrade to local_trueagent. The existing AI provider supplies the key and model configuration.
