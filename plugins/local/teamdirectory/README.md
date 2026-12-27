# Moodle Meet the Team — v1.0.8

For Moodle 4.5.x.

## What changed in 1.0.2
- Board photos are uploaded directly through Moodle's File Manager.
- Five separate image upload fields are provided, one for each board member.
- The uploader accepts Moodle's supported image MIME types rather than forcing one extension.
- Uploaded board images are stored in Moodle's File API and served publicly by the plugin.
- The public page remains accessible without login.
- Tutor names and Moodle profile pictures continue to come automatically from the configured dynamic cohort.
- Existing URL settings are retained only for backwards compatibility; uploaded images take precedence.

## Upgrade
1. Keep your existing plugin installed.
2. Go to Site administration > Plugins > Install plugins.
3. Upload the new ZIP.
4. Moodle detects the higher plugin version and runs the upgrade.
5. Go to Site administration > Plugins > Local plugins > Meet the Team > Manage Meet the Team.
6. Upload each board member image using Add... / Upload a file.
7. Save.

Do not delete the old plugin first; install this as an upgrade so the existing settings are preserved.


VERSION 1.0.3
- Adds Meet the Team directly to Moodle's primary navigation using the Moodle 4.4+ primary navigation hook, with the legacy navigation callback retained as a compatibility fallback.
- Navigation is always enabled.
- Footer credit defaults to TrueLearners.
- Existing installations are migrated automatically; no need to uninstall the previous version.


VERSION 1.0.4
- Fixes the Moodle 4.5 primary navigation hook call from get_primary_view() to get_primaryview().
- This prevents the undefined-method error shown on Moodle 4.5.

VERSION 1.0.5
- Adds a Public page visible on/off switch.
- When off, the Meet the Team link is removed from primary/global navigation.
- When off, non-admin visitors receive a 404-style hidden page; system administrators can still preview/edit.
- Tutor cohort lookup no longer requires the cohort itself to be visible, so hidden/dynamic cohorts can still populate the page.
- The tutor list is read directly from Moodle's cohort_members table at page view time.
\n\nVERSION 1.0.6\n- Fixes tutor-cohort handling by reading the site-wide cohort record and cohort_members table directly. Cohort visibility/type does not block syncing.\n- Adds an admin-only connection status showing the cohort name, numeric ID, and member count.\n- Adds an admin-only public-page diagnostic when the configured cohort ID cannot be found.\n- Warms the public design toward a more yellow/orange pastel palette.\n

VERSION 1.0.7
- Removes the duplicate Moodle page heading above the custom design.
- Removes the standard grey/white content framing around the public page where the theme permits.
- Expands the custom design to the full Moodle content width.
- Warms the palette with stronger pastel yellow and orange tones.


VERSION 1.0.8
- Fixes the board image uploader's cumulative file-area limit. Each board slot now uses Moodle's unlimited file-area setting, while individual uploads are capped at 10 MB and remain subject to the site's own upload limit.
- Keeps one image per board member.
- Uses a softer pastel palette with less strong yellow and orange.
- No data is removed during upgrade.

VERSION 1.0.9
- Renames the second public section to Our Staff.
- Adds up to 10 manual staff members with photo and role/class, without Moodle accounts.
- Moodle cohort staff remain automatic, with an admin-entered role/class field for each synced person.


VERSION 2.0.0
- Fixes the upgrade crash by importing Moodle's $DB handle into the upgrade function.
- Ensures the unlimited manual-staff table exists during upgrade.
- Adds Google-style initials avatars with soft pastel backgrounds when a board member or staff member has no photo.


VERSION 2.0.1
- Adds backend-configured board member email and appointment buttons.
- Adds a configurable collaboration email CTA in the footer.
- If a cohort member has no manually assigned role/class, uses their first active enrolled course name followed by "Tutor".
- Makes the public page full viewport width to remove the Moodle content-frame border.
- Repairs malformed hidden-page handling.


VERSION 2.1.0
- Expands the public page background to the viewport and removes excess Moodle wrapper spacing/borders on the team page.
- Blends the Moodle navbar into the pastel page background while keeping navigation available.
- Adds restrained liquid-glass accents, scroll parallax, smoother staggered reveal transitions, hover depth, and reduced-motion support.


## Version 2.1.2
- Admin-entered cohort role/class labels are saved as explicit overrides and take priority over automatically detected Moodle course names.
- Automatic course role suggestions are only used when the manual override is blank.
- Board portraits use consistent vertical framing, with more spacing between cards.
- Added staggered scroll reveals for section headings and board cards, with reduced-motion support.
