# TrueLearners 2026121402 verification

The ZIP contains one standalone Moodle 4.5 theme. The browser tests rendered the supplied theme templates, CSS, JavaScript and AMD bundles with sample data. Moodle’s 4.5 section, activity and Edit mode templates supplied the critical markup. There was no disposable Moodle installation. Production was untouched.

| Check | Result |
|---|---|
| Edit mode hit target | Before the repair, clicking the track center hit a span and left the checkbox off. Afterward the same action hit the native input and turned it on. |
| Edit mode interaction | Label click, Space and clicking the relocated mobile input worked. The real core/edit_switch handler emitted Moodle’s native event. Both directions survived a fixture reload using a local stand-in for core_change_editmode. Server persistence and role authorization require staging. |
| 212 px index | The baseline fixture displayed four badges and six locks. The revised fixture, with one current section and two restricted rows, displayed one badge and two locks. Names wrapped. Current and restricted states followed class changes. Nested sections, a dimmed title, collapsed content and a completion indicator were inspected. Closing the index by keyboard increased the main column width. |
| Layout | Home and course fixtures fit 375, 768 and 1440 px. At native Chrome 200% zoom, a 1440 px window exposed a 720 CSS-pixel viewport. Both pages measured 720 px wide. Dashboard, My courses, calendar, profile and administration used representative markup at the three widths. |
| Scroll | At desktop scroll offsets 0, 320 and 620 px the plane moved from (327,13) to (215,53) to (121,75) in SVG units. Returning to 0 restored the initial position. A section inserted after load entered and exited its reveal state. Reduced motion kept the book shift at zero. The title and courses remained visible with JavaScript disabled. |
| Course search and page editor | The bundled React filter matched one initial row, then two after a matching row was inserted. Clearing it restored all four fixture rows. The bundled editor added a draft to its backing input. |
| Menus and footer | The bundled dropdown opened and Escape returned focus to its trigger. Escape closed the mobile menu and restored focus. The mailing dialog opened locally, returned focus and yielded to a simulated plugin button. Footer generation retained sample contacts, social and store URLs, legal text and the conditional InterServer link. External destinations were not opened. |
| Moodle hooks | Add-block slot rendered. Mock notification and messaging regions responded to their open/closed markup. These checks exercise CSS. Interaction with Moodle services needs staging. |
| Runtime and archive | PHP 8.3.37 (WebAssembly) parsed all 16 PHP files. AMD build succeeded. All four production bundles matched their sources. Both standalone scripts passed Node syntax checks. Local interaction and surface fixtures completed with clean error consoles. ZIP CRC, single top-level folder, file-type inventory and byte-for-byte extraction passed for 58 files. |

## Component provider checks

- Magic UI returned a read-only registry search for scroll progress.
- Shadcn Space, registered as ui_help, returned a component list after an initial HTTP 429. This was the Shadcn Space provider. An official shadcn CLI MCP connection was not demonstrated.
- 21st was registered. Initialization returned HTTP 401 and the configured credential was unavailable. Its public catalog was accessible.
- The registered Uiverse process closed before serving tools. npm reported a GitFetcher packaging error. Automatic approval review rejected launching a temporary copy because of duplicate-server and fetched-code risks. Its public documentation and license were accessible.

The design used the existing logo and book, a locally drawn folded plane, ruled paper and native browser controls. The Anti-Slop Frontend guidance informed the brownfield approach and rendered checks. CodeStarters’ public markup exposed 300, 500 and 700 ms timing classes. No component-provider snippets or private Moodle content were exchanged. [Anti-Slop Frontend](https://github.com/vijay2411/Anti-Slop-FrontEnd) · [CodeStarters](https://codestarters.org/) · [Uiverse licensing](https://github.com/Fabi-SPL/uiverse-mcp#data-source--licensing)

## Staging and rollback

Back up Moodle code, database and moodledata together. On an isolated clone, select a working alternate theme, replace the existing theme directory with the extracted truelearners folder, run Notifications to complete the upgrade, select TrueLearners and purge caches. Preserve the plugin record and settings. The package includes its runtime assets and needs no server-side Node process.

Before rollout, check Edit mode both ways after reload as a teacher and administrator, and confirm that a student lacks editing access. Exercise secondary tabs, editing actions, add block, messaging, notifications, actual course permissions and completion updates. Check guest and signed-in Navbar Plus links and Brevo, Givebutter and Botpress open/close behavior, footer destinations, TLentry, team directory, page access levels and the 404. Verify dashboard data and InterServer PHP/cache behavior. These live checks and installation were not performed.

To roll back, select the known working alternate theme and purge caches. For full rollback restore the matching code, database and moodledata backups. The packaged README includes the file-manager installation path and recovery when the administration UI is inaccessible.

## Evidence

[Desktop](home-desktop.png) · [Tablet](home-tablet.png) · [Mobile](home-mobile.png) · [Desktop before](home-before.png) · [Desktop at 320 px scroll](home-scroll-320.png) · [212 px index after](course-index-after.png) · [Supplied index before](../course-index-before.webp)

ZIP SHA-256 is b97f9e14a4e037a7a370522a816163bcbac777f49a21c05d80212fa06cab0a48.

## Revision 2026121406

Chrome ran offline against the rebuilt homepage and Moodle 4.5 Mustache fixtures. At 1440, 768 and 375 pixels the pinned illustration moved forward and back with scrolling. At 1440 the frame moved from x=80 to x=-481 while the stage stayed at y=100. Reduced motion removed pinning. The native login fixture accepted typing and displayed its submit button without horizontal overflow at all three widths. The enrollment button resolved to the mock course list. Chrome at 200% zoom reported 720 CSS pixels of viewport and document width for both home and course. The loaded file manager hid its loading marker and removing the dialogue's hidden class restored visibility. Screenshots include login-1440.png and enroll-1440.png.

The scoped PHP visibility fixture included visible Tutor Hub and omitted hidden records. All 18 PHP files parsed under PHP 8.3.37. AMD build succeeded. The 21st MCP returned a design search during this revision. Earlier provider and public registry results are recorded above and in mockup/TESTING.md. Dribbble student-progress search informed the course standings layout.

No disposable installed Moodle or InterServer tenant was available. Actual login and SSO, teacher photos, notification fetching, uploads and file dialogs, edit-mode persistence, capability and group enforcement, XP purchases, provider-backed generation, custom Navbar Plus links and other installed plugin actions have not passed end-to-end tests. The leaderboard uses course completion records, active enrolments and Moodle student roles. The shop has three administrator-editable stamp slots. The AI notebook relies on the site's existing AI-enabled TinyMCE editor placement. No AI provider request, enrollment, deletion or production operation was performed. Installation and rollback instructions are in the packaged README.

## Revision 2026121501

The Shop tab opens an empty catalog on a fresh upgrade. Administrators add or edit prizes under Site administration → Appearance → Themes → TrueLearners prize catalog. Students select a course to use its XP. A tutor selects a shared course and student to view account inventory, award a prize free, or mark one unit used.

Chrome measured all ten navigation links, including Leaderboard and Shop, inside the desktop glass bar or the open mobile menu at 1440, 1100, 981, 768 and 375 CSS pixels. The student-letter preview uses the supplied words. Browser measurements tracked its pencil moving roughly 181 pixels between two scroll positions and returning to within one pixel on reverse scroll.

A PHP 8.3 fixture exercised the actual shop action handler with simulated Moodle storage, permissions and session state. Purchase, duplicate submission, insufficient XP, free tutor award, use of a prize from another course and rejection of an unauthorized award passed. A separate SQL fixture exercised the renderer's visibility query with a visible course, a hidden course and a visible course in a hidden category. Only the first was returned. The installed site's Tutor Hub record and screenshot cause were not independently inspected.

The new prize upload form, Moodle roles and groups, commerce across real sessions, native course formats and the upgrade itself still require a disposable Moodle installation for end-to-end testing. Prior integration limitations apply. Nothing was deployed.

## Revision 2026121601

- Chrome rendered the React tunnel, comparison disclosure and sample course trail at 375, 768 and 1440 pixels. The tunnel advanced from 0 to approximately 0.65, 0.77 and 0.70 respectively at scroll position 270, then returned to 0. The 1440-pixel capture is in book-tunnel.png. Reduced-motion mode suppressed the tunnel.
- Enter opened the comparison disclosure. The course fixture displayed four linked or locked stops, exposed the expected progress value, and linked to the full course. The locked stop had no link. Both fixtures fit each viewport width. Native Chrome zoom was also checked at 200 percent.
- The file-manager fixture showed the locally branded logo during loading and hid the loader when Moodle's loaded state was applied. The 21st MCP returned component 43085 and its source. The loader uses locally written CSS informed by that example. The supplied React examples are adapted to Moodle's existing React runtime, with TypeScript and Lucide. Tailwind and shadcn setup for a separate prototype is documented.
- PHP syntax and TypeScript checks passed. The activity state and loading browser checks used fixtures. Installed Moodle course formats, permissions, plugin interactions and production performance remain unverified. No deployment was performed.

## Revision 2026121602

Chrome exercised the entrance, course-practice carousel and TrueAgent at 375, 768 and 1440 pixels. The tunnel progressed from 0 to 0.599 at the sampled scroll position and reset on reverse scroll. Its book link reached the illustrated cover and reduced motion hid the tunnel. Chrome checked the search result, compact dialog, pointer and keyboard movement, Escape focus return, the next carousel slide and horizontal page width. Screenshots are in tunnel-entry.png, tunnel-arrival.png, trueagent-search.png and warp-carousel.png.

The offline browser preview uses sample data. A PHP fixture confirmed that student and guest accounts receive no provider choices, that configured choices appear for a site administrator, and that public and member-page results have different access scopes. The browser test made no provider calls. PHP syntax and TypeScript checks passed. Live Moodle Global Search, credential setup and upstream AI calls remain unverified.

21st MCP returned the exact Border Beam Search, Command Search and Warp Carousel catalog references. The theme implements its own scoped versions. Cloudflare connectivity was checked with a read-only identity call. No credentials were created or copied, no production configuration changed and no admin MCP endpoint was installed.

## Revision 2026121603

Chrome exercised the separate photographic entrance, grouped TrueAgent palette and orbital carousel at 375, 768 and 1440 pixels. The tunnel moved from 0 to 0.600 and returned to 0. Photographs loaded from the local assets, the book cover followed the tunnel, and reduced motion bypassed the entrance. The TrueAgent preview returned sample results, could be dragged and moved from the keyboard, and returned focus to its trigger on Escape. The carousel advanced and none of the tested layouts had horizontal overflow. Native 200% Chrome zoom was checked. PHP syntax and TypeScript checks passed.

The 21st MCP identified the requested references and Circular Carousel. Its code download quota locked the requested files. This release uses the original public Spectrum UI Command Search source and the Nexus UI Circular Carousel source with adaptations. The search border uses Magic UI's published Border Beam technique. Licenses and photo credits are in the packaged theme. Installed Moodle behavior and provider calls were not exercised.

## Revision 2026121604

The official MCP SDK connected to the PHP endpoint in a local HTTP fixture, discovered a Moodle-shaped nested tool schema, and called a simulated course-creation tool. The fixture exercised initialization, notification handling, GET rejection, the disabled endpoint, missing credentials, other-service tokens, service member expiry and IP restriction, missing capabilities, invalid origins, malformed JSON and rejection of unlisted tools. Moodle 4.5 source was reviewed for the inherited token and web-service execution code. The fixture did not install an actual Moodle or create a real course. HTTPS, Apache header forwarding, real database roles and plugin-specific function behavior still need staging verification.

This build keeps the photographic entrance, existing carousel and TrueAgent from revision 2026121603. 21st restricted the two exact component downloads until its next quota reset.

## Theme 2026121701 and TrueAgent plugins

Chrome exercised the photographic entrance, course carousel, search open and close, dragging, reduced motion and layout widths at 375, 768 and 1440 CSS pixels. Native 200% zoom passed the home and course fixture width check. A Moodle-shaped modal fixture opened above its backdrop and accepted a click. The quiz flag measured 16 pixels wide. The calendar weekday headings stayed on one line in the narrow layout. The single-footer fixture was visually captured.

PHP 8.3 syntax checks covered 48 files. PHP fixtures tested legacy footer deduplication, icon choice, concurrent homepage edits, twenty AI profiles, and action-specific profile selection. The official MCP SDK contacted the local plugin endpoint, listed a tool, and invoked a simulated course creation. The VM fixture rejected an unrelated Moodle token and unlisted functions. The test used simulated data. Live student submissions, plugin installation on Moodle, and requests to commercial AI providers remain unverified.

Three plugin archives were built and compared with the extracted source files. Old local screenshots and ZIPs were deleted at the user's request. The new review screenshots are in docs and verification.

## Revision 2026121702

A PHP HTTP fixture saved three consecutive profiles for Cloudflare Workers AI, Groq, and OpenRouter. It verified the save redirect, retained all three profiles, and rejected a missing Cloudflare account ID. The fixture modeled Moodle form submission and configuration storage. It did not use real API credentials or reproduce the original failure on the installed site.

Chrome at 375, 768 and 1440 pixels exercised direct search, the automatic overview, the actual Border Beam line preset, Escape focus return, and the course Calendar tab. The direct-only preview had no AI overview control. The automatic overview used sample data. The approved-source and administrator gates remain on the server. No live Moodle or AI requests were made.

21st MCP provided Border Beam Search 21705. The plugin uses its border-beam dependency and line preset. The exact Command Search retrieval was quota-limited and the panel retains the original public Spectrum UI Command Search adaptation. The package includes third-party licenses and a reproducible widget build command. The packaging script checked all three ZIPs against their extracted files.

## Six-package 2026121800

The packaging check built and extracted six independent Moodle archives in a temporary development directory. PHP 8.3 parsed the theme and all plugin PHP files, including OAuth, contact-sync, protocol-dispatch and studio entry points. Browser and protocol fixture evidence from the earlier revisions applies only to the unchanged paths. The new OAuth login, token exchange, protocol registration, Brevo SMTP and cron tasks have not been exercised against an installed Moodle or real provider.

The SMTP apply page changes core Moodle SMTP only when an administrator submits it. Contact export is off by default. No production users, plugins, contacts, email, or credentials were changed. Metadata URL discovery depends on the client and host routing. Plugin installation and arbitrary PHP functions are not provided by the registered external-function dispatcher. The search UI retrieves information and has no autonomous administration agent.
