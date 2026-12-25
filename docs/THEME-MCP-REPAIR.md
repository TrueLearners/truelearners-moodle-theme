# Theme and MCP repair 2026121812

The homepage registration canvas previously used Tailwind's h-auto plus a responsive height utility. Bootstrap's h-auto rule is important, collapsing the absolutely positioned notes' parent to zero height on the actual Moodle page. The replacement uses a named canvas height rule independent of Bootstrap. Desktop retains the supplied 21st pinned-note composition; tablets and phones stack the notes with less rotation and larger separation. Registration CSS and JavaScript now have explicit versioned URLs.

The two changed installable packages are theme_truelearners and webservice_trueagent. Existing Sparks, accounts and referrals ZIPs remain at 2026121811. The new MCP supports all-or-abort multi-attachment staging with separate per-package installation confirmations.

Local tests load the same Bootstrap, base and site CSS as Moodle. The live pre-fix canvas measured zero pixels; the corrected desktop canvas measures 1130 pixels. Tests check 375, 768 and 1440 pixel layouts, note containment and separation, and browser console errors. This is a full-style component fixture, not an installed Moodle staging instance. PHP 8.3 parsing, upstream Moodle ZIP validation and existing MCP security/installer fixtures are rerun. No production installations are performed while the administrator is bulk installing older packages.

Back up code, database and moodledata before installing each package through Moodle. Finish Notifications and purge caches if needed. Roll back using matching backups; do not uninstall plugins to downgrade.
