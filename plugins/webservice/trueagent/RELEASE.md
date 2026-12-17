# MCP 2026121805 · attach a plugin ZIP in ChatGPT

This release contains **only `webservice-trueagent-2026121805.zip`**. The previous discovery fix, administrator-only installer, explicit package confirmation and 30-day rotating OAuth refresh tokens are retained.

## What changed

Added `trueagent_plugin_upload_attachment` using OpenAI's documented `_meta["openai/fileParams"]` declaration and the complete file schema (`download_url`, `file_id`, optional `mime_type` and `file_name`). A compatible ChatGPT host supplies the attached file reference. Moodle downloads its bytes, calculates size and SHA-256, and performs the same native package validation as the existing installer. **You do not encode base64, calculate checksums or copy download URLs.**

After upgrading, refresh/re-scan your ChatGPT app's tools. Attach a Moodle extension plugin ZIP and say: **“Validate this attached Moodle plugin ZIP, show me what it installs, and wait for my confirmation.”** ChatGPT should use the attachment tool, show its component/version/hash and validation results, then ask you to approve. Only the separate confirmed-install tool can queue deployment. Normal Moodle CLI cron performs installation and database upgrades; status must say `installed` before claiming success.

The direct-attachment flow depends on ChatGPT actually exposing the uploaded file through its file-input extension. This plugin implements that interface; it cannot force an unsupported client/account to supply file access. Never fabricate a file URL or treat `sandbox:/...` as a downloadable attachment. Live ChatGPT attachment transfer is still unverified.

## Download safeguards

Only approved HTTPS file-download hosts on port 443 are accepted. Defaults cover OpenAI file CDN subdomains and Azure Blob Storage subdomains; admins can edit **Attachment download hosts** in MCP settings or leave it empty to disable direct downloads. Each request resolves public IPv4 addresses and pins the selected address to prevent DNS rebinding. Credentials in URLs, private/reserved IPs, non-HTTPS schemes and redirects are rejected. TLS verification is enabled, downloads stream to private moodledata with a 50 MiB cap, and failed downloads/validation remove their staging files. No signed download URLs or file IDs are persisted or echoed in results. Outbound HTTPS/DNS and PHP cURL are required; proxy-only or IPv6-only hosting needs a compatible transfer path. Existing machine-managed chunk uploads remain available as a fallback, without requiring the human user to handle encoding.

## Cron on shared hosting

Moodle includes `admin/cli/cron.php`, but that does **not** prove that InterServer schedules it. A hosting installer may have created a cron entry. Check cPanel → Cron Jobs for the correct Moodle CLI command and Moodle → Server → Tasks for recent successful runs before adding another entry. If missing, configure it using the PHP CLI and Moodle paths confirmed by the host. This plugin does not create cPanel cron jobs or modify hosting configuration.

## Verification

The PHP 8.3 fixture imports a real ZIP through the attachment tool, calculates its checksum on the server and runs Moodle 4.5's actual component detector and package validator. It checks admin restrictions, file schema metadata, public-IP pinning options, private/unknown host rejection, expired/redirect/oversized download cleanup, and that import alone does not queue installation. Network transfers, deployment and database services are simulated. OAuth/refresh, discovery repair, MCP SDK, confirmation and installation-task regression tests also pass. Production was not changed; real ChatGPT transfer and full Moodle installation remain staging checks.

References: [OpenAI file input schema](https://developers.openai.com/plugins/reference#file-apis), [Moodle 4.5 cron](https://docs.moodle.org/405/en/Cron). See README for installation limits and backup/recovery instructions.
