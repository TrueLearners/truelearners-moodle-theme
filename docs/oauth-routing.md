# MCP browser sign-in setup

Enable TrueAgent under Manage protocols and enable its MCP setting. Open the protocol's service synchronization page once, and again after installing plugins that add external functions. Register your MCP client's client ID and exact HTTPS callback in the protocol's settings.

Set the client's MCP URL to /webservice/trueagent/server.php. The server's unauthorized response links to protected-resource metadata. Clients that use standard authorization-server discovery need the hosting web server to route the following path to the metadata endpoint.

    /.well-known/oauth-authorization-server/webservice/trueagent
    /webservice/trueagent/metadata.php

On Apache, add a site-root RewriteRule for that exact path, adjusted if Moodle is in a subdirectory. This is a host configuration step. The package does not change the site's root routing. Ask the host to preserve the Authorization header for PHP.

Sign-in uses your Moodle login, an approval screen, an authorization code, and PKCE S256. The token lasts one hour. Reconnect after expiry. Clients requiring automatic client registration or refresh tokens need additional client-specific integration, because this first release uses administrator-registered clients and one-hour tokens.

The local test suite has not completed a full OAuth sign-in on an installed Moodle. Verify the callback, discovery and account capabilities on staging before enabling the endpoint for administrative accounts.
