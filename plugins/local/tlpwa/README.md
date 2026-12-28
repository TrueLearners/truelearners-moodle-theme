# TrueLearners Pocket

Moodle 4.5 local plugin, PHP 8.3. Enable under Site administration → Plugins → Local plugins → TrueLearners Pocket after staging installation. HTTPS is required; no Node server is needed. The theme adds a course download link when this plugin is enabled. Other themes can link to `/local/tlpwa/index.php`.

Learners explicitly download currently accessible Page/Book text and PDF, JPEG, PNG, WebP or plain-text Resource/Folder files. Other activities retain online links. Downloads are limited to 20 MB of decoded content and expire after seven days. Quizzes, submissions, external embeds and live meetings remain online. An offline copy cannot instantly reflect later permission changes; refresh it online. Browser storage can be evicted.

The public service-worker shell contains no identity or private material. Private pages, tokens, API responses, login, submissions and meeting launches are never cached. Course packages use AES-GCM with a separate passphrase, PBKDF2-SHA256 and random salt/IV. Do not reuse a Moodle password. The unlocked library locks on page hide. Local device owners can change their device clock; expiry is a convenience limit, not digital-rights enforcement. Passphrase loss cannot be recovered.

The worker refuses to replace another root service worker. Review competing offline plugins before enabling. Installation prompts depend on browser/platform; Firefox users can use the offline library even where standalone installation is unavailable.

Test on a disposable Moodle clone with teacher/student accounts. Verify restrictions, hidden activities, revoked capabilities and exported files before production. Back up code/database/moodledata and retain a working theme. Disable Pocket to stop new exports; revisit online to unregister its worker. Delete saved packages from the library when needed. Do not downgrade database versions in place.

Original plugin code: GPL-3.0-or-later. Icons use the existing TrueLearners brand artwork supplied by the site owner.
