# Learning accounts

This plugin remembers proof of accounts successfully authenticated in one browser, and displays Moodle pictures and Sparks balances. The opaque browser cookie is HttpOnly, Secure and SameSite=Lax. Saved profiles expire after one year; learner quick-switch proof expires after seven days and contain a credential-change fingerprint. Native logout revokes quick access to the current account while retaining saved profiles. Admin profiles follow the same seven-day proof limit; switching rechecks current account status, authentication provider and credential fingerprint. A different browser cannot reuse the record without its unguessable cookie.

Administrator accounts require fresh login. Switching changes the active Moodle identity for all tabs in the browser. Add account preserves remembered learner entries while opening native Moodle authentication. Expired, suspended, deleted, unconfirmed and credential-changed accounts cannot switch. Optional Gravatar fallback shares an email-derived hash with Gravatar when a picture is displayed. Uploaded Moodle pictures take precedence.

The plugin depends on local_tlsparks. See the repository release and testing report for installation and live-verification limits.
