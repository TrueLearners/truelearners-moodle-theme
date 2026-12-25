# TrueAgent MCP 2026121812

Adds `trueagent_plugin_upload_attachments` for one to five attached Moodle plugin ZIPs. The server downloads each attachment through the existing HTTPS allowlist, public-address pinning and size checks, computes SHA-256, and uses Moodle's native package validation. Each successful package returns its own explicit installation confirmation; the batch never installs or queues anything automatically.

If an attachment download, deadline, quota, component-uniqueness or validation check fails, the batch aborts. Previously staged files from that batch are invalidated and removed. The response identifies the failing attachment index and a safe failure reason. Existing uploads outside the batch remain untouched. A batch has a 60-second download budget, at most 20 seconds per attachment, and retains the existing hosting upload quotas. Reattach or refresh expired file references before retrying.

Normal Moodle and Clerk authentication, per-user role checks, native validation and installation confirmation remain in place. No production connector roundtrip using the new tool was claimed before this plugin is installed. PHP fixtures cover two valid plugins, expired and redirected links, oversized downloads, malformed ZIPs, duplicates, cleanup, preservation of earlier unrelated uploads and administrator-only access.
