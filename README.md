# TrueLearners for Moodle 4.5

The TrueLearners theme, the TrueAgent search and MCP plugin, and the TrueAgent AI provider for Moodle.

![TrueLearners at the end of the photographic entrance](docs/home.jpg)

| ZIP | Install in | What it adds |
| --- | --- | --- |
| `truelearners-theme` | `theme/truelearners` | Photographic intro, course trail, footer, calendar tab, and homepage studio |
| `local-trueagent` | `local/trueagent` | Search dialog, approved reference files, and optional MCP over HTTPS |
| `aiprovider-trueagent` | `ai/provider/trueagent` | Model profiles for TrueAgent and Moodle AI |

Install each ZIP separately under **Site administration → Plugins → Install plugins**. Install the two plugins before upgrading the theme to keep search available during the upgrade. None of the three requires a Node service on the Moodle host.

## Configure TrueAgent

Open **Site administration → General → AI providers → TrueAgent AI** and follow **Manage API keys and models**. Add a profile for each key, model, and purpose. There is no fixed number of profiles. The model field accepts the ID your provider publishes. Text profiles support Cloudflare Workers AI, OpenRouter, Groq, and OpenAI. Moodle image generation uses an OpenAI image model with Moodle’s native draft-image and watermark workflow. The enabled profile with the lowest priority number handles each Moodle action. The TrueAgent dialog lets site administrators select any enabled search profile.

Enable the corresponding provider actions and placements in Moodle. Students can use direct search. TrueAgent answers require site administration permission, and the native AI provider requires staff capability in the action context. Public pages and approved reference files supply the TrueAgent search context. Moodle AI placements send the content associated with their own action.

Start the [MCP setup and function list](docs/mcp-functions.md) here. The bridge only exposes the external functions added to its dedicated service.

## Homepage studio

Open **Site administration → Appearance → Themes → TrueLearners homepage studio**. Drag or use the arrow buttons to move the sections below the course list. Switch the palette, choose which sections appear, and publish. Admins editing different settings can publish without overwriting each other. If both edit the same setting, the second editor sees the conflict and the saved layout.

## Build ZIPs

Run `./scripts/package.sh` in the repository. The script writes three installable archives to `dist/` and verifies their extracted contents. If you edit the theme’s React widgets, run `npm ci`, `npx tsc`, `node tools/build-widgets.cjs`, and `node tools/build.cjs` in `truelearners/` before packaging. Commit a short entry to [journal.md](journal.md) with each release change.

[Theme notes](truelearners/README.md) · [Verification](verification/TESTING.md)

## Review screenshots

![Gray footer and social links](docs/footer.png)

![Activity dialog displayed above its backdrop in the local fixture](docs/activity-dialog.png)
