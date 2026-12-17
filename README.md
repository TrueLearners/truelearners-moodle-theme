# TrueLearners for Moodle 4.5

The TrueLearners theme, the TrueAgent search and MCP plugin, and the TrueAgent AI provider for Moodle.

![TrueLearners at the end of the photographic entrance](docs/home.jpg)

| ZIP | Install in | What it adds |
| --- | --- | --- |
| `truelearners-theme` | `theme/truelearners` | Photographic intro, course trail, footer, Course and Dashboard Calendar tabs, and homepage studio |
| `local-trueagent` | `local/trueagent` | Search dialog, approved reference files, and optional MCP over HTTPS |
| `aiprovider-trueagent` | `ai/provider/trueagent` | Model profiles for TrueAgent and Moodle AI |

Install each ZIP separately under **Site administration → Plugins → Install plugins**. Install the two plugins before upgrading the theme to keep search available during the upgrade. None of the three requires a Node service on the Moodle host.

## Configure TrueAgent

Open **Site administration → General → AI providers → TrueAgent AI** and follow **Manage API keys and models**. Add a profile for each key, model, and purpose. There is no fixed number of profiles. The model field accepts the ID your provider publishes. Text profiles support Cloudflare Workers AI, OpenRouter, Groq, and OpenAI. Moodle image generation uses an OpenAI image model with Moodle’s native draft-image and watermark workflow. The enabled profile with the lowest priority number handles each Moodle action. The enabled search profile with the lowest priority number supplies TrueAgent’s automatic AI overview. The Cloudflare account ID appears only for Cloudflare Workers AI.

Enable the corresponding provider actions and placements in Moodle. Students can use direct search. TrueAgent’s automatic AI overview requires site administration permission, and the native AI provider requires staff capability in the action context. Public pages and approved reference files supply the TrueAgent search context. Moodle AI placements send the content associated with their own action.

Start the [MCP setup and function list](docs/mcp-functions.md) here. The bridge only exposes the external functions added to its dedicated service.

## Homepage studio

Open **Site administration → Appearance → Themes → TrueLearners homepage studio**. Drag or use the arrow buttons to move the sections below the course list. Switch the palette, choose which sections appear, and publish. Admins editing different settings can publish without overwriting each other. If both edit the same setting, the second editor sees the conflict and the saved layout.

## Build ZIPs

Run `./scripts/package.sh` in the repository. The script writes three installable archives to `dist/` and verifies their extracted contents. If you edit the theme’s React widgets, run `npm ci`, `npx tsc`, `node tools/build-widgets.cjs`, and `node tools/build.cjs` in `truelearners/` before packaging. Commit a short entry to [journal.md](journal.md) with each release change.

[Theme notes](truelearners/README.md) · [Verification](verification/TESTING.md)

## Review screenshots

![Gray footer and social links](docs/footer.png)

![Activity dialog displayed above its backdrop in the local fixture](docs/activity-dialog.png)

![TrueAgent search and AI overview in the local preview](docs/trueagent-overview.png)

## Six-package release

This release adds three installable plugins to the theme, search, and AI provider.

| Package | Install path | Configuration |
| --- | --- | --- |
| TrueAgent MCP protocol | webservice/trueagent | Enable the protocol in Moodle. Open its settings to synchronize the dedicated service with all registered external functions. |
| Brevo mail and contacts | local/brevomail | Enter an API key and list ID, then enable the scheduled contact sync. Configure Moodle SMTP with Brevo SMTP credentials for all core Moodle emails. |
| Homepage studio | local/tlstudio | Reorder bundled homepage sections with drag and drop or arrow buttons, change palette presets, and publish shared changes. |

Install the theme before the studio. Existing theme studio URLs delegate to the local plugin. Saved homepage layouts remain in the original theme settings.

MCP authorization opens /webservice/trueagent/authorize.php and uses Moodle login plus explicit consent. Enable Automatic OAuth clients and leave Manual OAuth clients empty; review or revoke connections on the MCP management page. The authorization-code flow uses PKCE S256 and short-lived, single-use codes, then issues a one-hour Moodle token. Native Moodle roles and per-function capability checks determine allowed actions. Add the protocol's use capability to the roles allowed to connect. The setup page includes all installed external functions in the dedicated restricted service. The webservice_trueagent_execute function dispatches a registered external Moodle function. A Moodle function must exist to expose an operation. Arbitrary PHP functions and browser-only plugin installation workflows have no generic API.

OAuth server metadata is at /webservice/trueagent/metadata.php, and protected-resource metadata is at /webservice/trueagent/metadata.php?resource=1. Some clients require host-level well-known URL mapping to that metadata. Verify discovery with your MCP client before connecting a privileged account.

Brevo contact export is disabled until configured. The task exports confirmed, unsuspended users in batches of 50 and retries a rejected batch later. It sends email addresses only. Core Moodle email continues to honor Moodle recipients, message settings, and SMTP routing. No contacts or emails were sent during development.

The search overview uses current accessible Moodle search documents and readable course summaries in addition to public pages and approved reference files. Moodle Global Search must be enabled and indexed to cover content from supported activity plugins. AI results require the existing administrator capability, and unsupported or empty answers stay hidden.

## MCP automatic sign-in

The MCP-only update adds automatic OAuth clients; leave Manual OAuth clients empty. Follow the [MCP setup guide](plugins/webservice/trueagent/README.md) for the one-time discovery route, Moodle login/consent, administrator client controls and role boundaries. `python3 scripts/package-mcp.py` packages only the protocol plugin.
