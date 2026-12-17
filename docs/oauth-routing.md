# MCP browser sign-in setup

The MCP protocol now registers ChatGPT automatically and supports dynamic client registration. Leave **Manual OAuth clients empty** and enable **Automatic OAuth clients**. See the [current setup and testing guide](../plugins/webservice/trueagent/README.md).

Enable the TrueAgent protocol and endpoint, synchronize service functions, then open **Manage OAuth clients and enable discovery routes**. The authenticated admin **Enable MCP and repair discovery** button enables the MCP protocol and adds only the exact Apache/LiteSpeed discovery rules, with a moodledata backup; installation itself does not modify site-root routing. Verify the discovery test link returns JSON. If not writable, the page provides the rule for your host. Preserve the Authorization header for PHP.

ChatGPT MCP URL: `https://truelearners.org/webservice/trueagent/server.php`. Choose OAuth and leave optional client ID/secret empty. Each person uses Moodle login and a Continue to Moodle consent screen. No role is elevated and no per-person allowlist entry is needed.

One-hour access tokens now refresh automatically within a fixed 30-day connection lifetime. Reconnect once after upgrading an older connection to obtain its first refresh token. Local PHP endpoint fixtures and MCP SDK checks pass, but real installed Moodle login and live ChatGPT linking still require verification.
