# Checkpoint rendering repair · 2026123103

Restores the supplied @chamaac / 21st How It Works component by waiting for DOM readiness before mounting. The content remains available as a plain ordered list without JavaScript. Scoped connector visibility avoids Moodle's global hidden utility. Changes the existing live user-count label to Active learners without hard-coding a count. Registration asset revisions invalidate stale browser caches.

Browser fixture: five cards render with the script before the page body at 375, 768 and 1440 pixels without horizontal overflow. This is a component fixture, not an authenticated full Moodle integration test. Keep the prior theme ZIP and back up code/database/moodledata. Test the upgrade on staging, then purge Moodle caches after updating. Roll back code and database from the same backup if necessary.

# Pocket integration · 2026122800

Adds a course download entry and dashboard link when local_tlpwa is installed and enabled. Existing navigation and integrations are preserved. Pocket remains optional; no extra navbar item is added. The theme still has zero parents. New integration checks use fixtures; authenticated Moodle role testing remains required on staging.

# TrueLearners theme · Sparks integration

Version 2026121811 keeps a standalone Moodle 4.5 theme with no parent themes. Sponsor ribbon settings start hidden and allow multiple image uploads with optional descriptions. Course paths retain native availability checks and show different icons for quizzes, resources, assignments and other activity types.

When local_tlsparks is installed, existing theme shop and leaderboard URLs forward to the independent plugin. This retains course tabs and existing links. Install this theme before the Sparks migration. The older built-in reward implementation below remains a fallback only while the new plugin is absent.

# TrueLearners standalone theme for Moodle 4.5

Version 2026121802 · staging beta · component theme_truelearners

## Install on a private staging copy first

This ZIP updates the existing TrueLearners plugin in place. It keeps the same settings namespace and custom-page URLs. Installing it while TrueLearners is selected will immediately change that site's active theme. Use a staging clone with a separate database, wwwroot and moodledata. Disable outbound mail and payment submissions on the clone.

1. Save backups of Moodle code, database and moodledata. Record a working alternative theme and compare the existing navigation and footer destinations before switching. Keep the previous TrueLearners files outside the web root. Keep Moodle core intact.
2. On staging select a working alternate theme. Use Site administration → Plugins → Install plugins and upload the ZIP as a theme upgrade. If web installation is unavailable, use the hosting file manager to replace the old directory with the single truelearners folder inside this ZIP under Moodle's theme directory. Do not merge the old and new files. Do not uninstall the plugin, which could remove its settings.
3. Open Site administration → Notifications to finish the upgrade. Check the new settings under Appearance → Themes → TrueLearners. Defaults enable the illustrated homepage, motion, glass effect and application styling. Confirm the site home is public and Available courses is enabled. Moodle still controls guest access, redirects, announcements and course visibility.
4. Select TrueLearners on staging and purge all caches. Check /theme/truelearners/checks.php as administrator. Visit the root URL in a private browser window with edit mode off. Check the behaviors below before any production rollout.
5. For a quick rollback select the working alternative and purge caches. If the UI is inaccessible, a site administrator can temporarily force the known working theme using $CFG->theme in config.php before setup.php, then purge caches. Restore matched backups for a complete rollback. Avoid installing an older version over a newer database record.

## What changed

The plugin supplies all 19 standard layouts and has no theme parents. It uses Moodle core renderers, Mustache, bundled Bootstrap 4.6.2 UI components, local fonts and custom CSS. Moodle itself reads its default configuration internally. Do not delete core theme files. No server-side Node process, package installation, separate React server, extra database tables, CDN or root URL rewrite is required. Normal Moodle PHP, storage and browser requirements still apply.

The main public page stays at /. Moodle controls the signed-in home preference. The site-home editor shows native editing controls. The public layout uses an illustrated hero and a plain course list with expandable details. Announcements follow the course list. Course names, links, contacts, enrolment icons, visibility and summaries come from the core course renderer. React search filters the already loaded available courses. It never fetches hidden classes. The statistics use the existing definition of enabled accounts and visible courses, excluding the guest and site records.

The theme reads saved theme_moove contact, social, marketing, FAQ, slide and statistics settings as data. Retain the saved settings and original slide files if used. The new layout does not call that theme's templates or renderers. The standard footer hook, support, documentation, session links, mobile stores and user tour controls are retained. The old theme's development credit is omitted. If Moodle Additional HTML already contains interserver.net, the theme suppresses its own InterServer link and keeps the legal text. A separately injected credit from another plugin must be checked in the rendered page.

The shared bar uses Moodle primary navigation, custom menu links, secondary navigation, user menu, edit switch and navbar plugin callbacks. The optional legacy header callback is preserved. A visible original mailing button takes priority. If it is absent, the fallback opens the site's tl-mail-modal. If that markup is also absent, a native dialog opens the configured Brevo URL. Remove the fallback URL in theme settings to disable the fallback. Confirm the URL belongs to your form before enabling a new campaign. No chat, donation, or mailing scripts are duplicated. No plugin files, account settings or login logic are changed. The team page receives the shared page frame and header. Login and TLentry use a minimal frame without the application stylesheet or animation scripts. Shared base UI styles can affect plugin output, so compare them on staging.

Use the theme settings editor to create short custom pages. Add a page, choose draft, members or public, edit sections, and use Moodle's Save changes button. Only listed public pages appear in the homepage footer. Drafts require site configuration permission. This editor supports up to 20 pages, 20 sections each and 48 KB total of plain text and links. Avoid simultaneous editing. Example URL /theme/truelearners/view.php?page=mission. Unknown slugs return the themed 404. Mapping every missing server URL to this page requires a separate host-level error document. No rewrite rules are installed.

## Motion and validation

The home page opens with a full-width TrueLearners masthead and the original illustrated book. Scrolling scales and lifts the masthead, tilts the book, reveals the tutoring introduction and brings the course list into view. The page-turn link skips the cover. A folded plane follows a short path as the reader scrolls, the paper and book move at different rates, and the headline underline draws once. Section entrances reverse as the reader scrolls back. Reduced motion keeps the composition still. All course names, headings and links remain readable before scripts start. Dashboard timeline and calendar entrances use a shallow translation. Course navigation uses native disclosure.

The edit switch keeps Moodle's renderer, form, AJAX handler, event and capability checks. A transparent native checkbox now covers the full painted track. Index badges follow the directly owning current section and locks follow the directly restricted row. Long names wrap and collapsing the index frees its desktop column. These styles also apply when Moodle replaces the index after page load.

Available courses follows Moodle visibility for Tutor Hub and every other course. Enrolment, access, other listings and course URLs still use core Moodle. Native inline confirmations now override Bootstrap’s hidden overlay styling, including Delete course and other core confirmation pages. Moodle supplies the original POST, Cancel destination, session key and pending-backup branch.

Release checks ran locally in Chrome using the packaged theme and sample data. Screens were checked at 375, 768 and 1440 pixels and at native 200% zoom. The edit switch used the Moodle 4.5 template and handler with a substitute for the server response. No Moodle site or customer plugin installation was used. All 16 PHP files parsed under PHP 8.3.37. The separate verification report records fixture results and staging gaps.

## Required staging checks

- Load / while logged out on a phone and desktop. Check all five public links, language selector, Log in, the team page, signup popup, course order, announcement links, footer credits and actual destination URLs. Check the Brevo form at the top and after scrolling. Do not submit any test signup to a live list.
- Verify the active Navbar Plus campaign, Givebutter popup and Botpress launcher once each. Test open, keyboard close, reopen and narrow widths. Do not make a donation or send a message. Leave disabled campaigns unverified.
- Test TLentry, password reset, team directory, signed-in Dashboard, profile, My courses, course index, messaging, notifications, calendar, a practice quiz, Zoom, assignment and grade views. Confirm hidden courses remain inaccessible to a normal student. Check mobile menu, keyboard focus, 200 percent zoom and reduced motion.
- As a tutor and administrator test edit mode, site settings, blocks, secondary menus, course editing and the page editor. Use a second account to test draft and member visibility. Check PHP and browser errors after purging caches, then with warm caches.
- Confirm hosting resource limits, URL routing, file permissions and backups. This package has not run on your InterServer account. Do not deploy with unresolved errors.

## Distribution

Theme code is GPL v3 or later. See COPYING.txt and thirdpartylibs.xml. DM Sans and Fraunces are local Latin subsets. The owner supplied the TrueLearners mark. The book is an existing generated illustration. The folded plane, masthead and theme motion are released under GPL-3.0-or-later. The page-turn link adapts cssbuttons-io’s Uiverse button. See assets/uiverse-LICENSE.txt. The updated selector screenshot uses local fixture navigation. Existing artwork and third-party library license files are retained. The production bundle and sources are included. The optional development script tools/build.cjs rebuilds the named AMD bundles with Node from the theme folder. It is never needed on the Moodle host.

### Illustrated mission section

The homepage pins a single illustrated mission scene. Native scrolling moves the introduction and four benefits horizontally through it, with independent rotation and scale on the drawings. Reversing scroll reverses the transition. Short viewports, interactive content and long custom text use the normal reading layout. The complete text is readable without JavaScript or with reduced motion. Saved marketing content remains editable in its existing settings. On fresh installations the supplied TrueLearners wording provides default content. The illustrations are original theme artwork under GPL-3.0-or-later.

### Student leaderboard, stamps and practice notebook

The Leaderboard tab opens a course selector. Rankings use active enrolments with a student role in that course, exclude site admins and course staff with grading or activity-management permissions, and respect separate groups. Each completed or passed tracked activity contributes 10 Sparks. Reopening an activity or changing enrolment can change the displayed total. Spending affects the available balance only. The Shop tab opens the catalog even before a course is selected. Site administration → Appearance → Themes → TrueLearners prize catalog lets administrators upload an image and set a name, description, Sparks price and availability. New catalogs are empty. Withdrawing a prize preserves existing inventory. Students spend Sparks from the selected course and keep prizes on their account. Tutors with the Moodle grading capability can select an eligible student in their course to view inventory across courses, award a free prize, or mark one used. Redeeming removes one unit and does not refund Sparks. Legacy stamp expenditure is retained in its original course balance.

The practice notebook uses the native Moodle editor. Sites using TinyMCE with Moodle's AI editor placement, appropriate capabilities and a configured text provider can generate practice questions inside the editor. The theme supplies no provider credentials. The notebook is a scratchpad.

Native login styling is scoped to the core sign-in page. The final enrollment link uses the primary Enroll Now destination when available and otherwise opens the course catalog. Homepage course banners can be disabled in theme settings.

### React components and local development

The TypeScript motion and comparison components live in `components/ui/`. Keeping UI primitives here makes the folder compatible with the conventional shadcn `@/components/ui` alias in a separate prototype. The Moodle entry point is `components/home-widgets.tsx`, styles are in `assets/site.css` and `assets/base.css`, and the checked-in AMD bundle uses the React runtime already shipped with the theme. On a development machine run `npm ci`, `npx tsc`, and `node tools/build-widgets.cjs` within the theme directory. The theme ZIP carries the compiled bundle for Moodle.

For a standalone shadcn and Tailwind prototype outside Moodle, scaffold React/TypeScript with `npm create vite@latest truelearners-ui -- --template react-ts`. In that project run `npm install tailwindcss @tailwindcss/vite lucide-react framer-motion`, add the Tailwind Vite plugin and import Tailwind in the main stylesheet. Map `@/*` to `src/*` in TypeScript and Vite, then run `npx shadcn@latest init` and `npx shadcn@latest add card separator`. Place the supplied standalone components in `src/components/ui`. See the [shadcn Vite setup](https://ui.shadcn.com/docs/installation/vite) and [Tailwind Vite setup](https://tailwindcss.com/docs/installation/using-vite). The shipped Moodle adaptation uses scoped CSS, normal document scrolling and a bundled Lucide icon subset.

The homepage tunnel uses local book art and scroll depth. The existing cover and illustrated mission remain readable with JavaScript disabled and with reduced motion. The comparison uses a native disclosure and plain-text fallback. The file-manager logo treatment is a CSS adaptation of the [Liquid Glass Logo Reveal reference](https://21st.dev/@shepovalovdenis/components/liquid-glass-logo-reveal). Lucide licenses are included in `assets/lucide-LICENSE.txt`.

The learning trail appears for active enrollees on course views that use Moodle’s course index. It uses visible modules, Moodle completion and restriction information, and the first available incomplete tracked activity. The full Moodle course is available below the trail. The map is skipped in Edit mode.

### TrueAgent

Install the companion Local TrueAgent and TrueAgent AI Provider ZIPs. The local plugin owns the search dialog and MCP endpoint. The AI provider owns model profiles. The theme provides a navbar trigger when the local plugin is active. See the repository README for configuration.

### Entrance, search palette and carousel revision

The entrance uses three photographs on the supplied Perspective Tunnel's golden-angle spiral. Native scrolling moves the images through depth, then brings the reader to the existing homepage cover. The tunnel contains no copy of the book art. Reduced-motion users start with the normal cover.

The search palette adapts the grouped results and moving selection highlight from the original [Spectrum UI Command Search](https://ui.spectrumhq.in/docs/command-search) source. The active palette also uses the masked offset-path beam from [Magic UI Border Beam](https://magicui.design/docs/components/border-beam), with colors and timing scoped to TrueAgent. The learning carousel adapts the orbital positioning of [Nexus UI Circular Carousel](https://21st.dev/@support_596fe4b8/components/circular-carousel) from [its public registry](https://nexus-ui.com/r/circular-carousel.json). The exact Border Beam Search and Warp Carousel files were unavailable through the 21st code limit. Third-party code licenses are in `assets`.

Tunnel photography is bundled locally under the [Unsplash License](https://unsplash.com/license). [Suzzallo Library by Zoshua Colah](https://unsplash.com/photos/u461d12edzc), [Conservatory by Helena Lemaire](https://unsplash.com/photos/wkWXADjUzbE), and [Lick Observatory by Kelly Zhang](https://unsplash.com/photos/5SqTxWX-IRw).

## Homepage studio

Use Site administration → Appearance → Themes → TrueLearners homepage studio. Reorder and enable the bundled sections below the course list, choose a palette, and publish. Independent changes by different administrators merge when published. Conflicting edits reload the latest layout. The studio publishes the bundled sections and uses no remote executable component templates.

## Course tabs instead of global rewards links (2026121802)

Leaderboard and Shop now appear in the course secondary navigation next to Moodle's native course tabs and Calendar. Each destination includes the current course ID, and the rewards pages retain course context and their selected tab. The theme no longer appends these links to the floating global navbar. A compact course-only navigation fallback is available when a page has no native secondary navigation. Guest, homepage and dashboard navigation do not receive rewards tabs; existing Navbar Plus custom links and Moodle controls are preserved.

The PHP layout fixture checked scoped URLs, active states, native/fallback course navigation and guest/home/dashboard exclusion. Chrome checked rendered theme fixtures at 375, 768 and 1440 pixels and a 200% equivalent viewport, including keyboard navigation and navbar overflow. These checks used substitute Moodle navigation data, not a full Moodle site or installed Navbar Plus instance. See the repository's course-tabs screenshot for the rendered fixture.
