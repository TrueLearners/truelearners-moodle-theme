# TrueLearners theme 2026121802 · course rewards tabs

This release contains **only `truelearners-theme-2026121802.zip`**. No MCP, search, AI, mail or builder upgrade is required.

- Removed the theme-added Leaderboard and Shop links from the floating navbar.
- Added Leaderboard and Shop to native course secondary navigation alongside the other course tabs. Links keep the current course ID.
- Reward pages keep course context and show the correct selected tab; Shop and Leaderboard remain accessible when switching between them.
- Added a course-only fallback when native secondary navigation is unavailable. Existing calendar, Moodle controls, role checks, prize/account data and custom Navbar Plus links remain intact.

Upgrade the existing theme through Moodle's plugin installer, finish Notifications, then purge caches. Open a course to find the tabs. The theme remains `theme_truelearners`, Moodle 4.5 compatible, with zero parent themes and no server-side Node requirement. Production was not changed.

PHP syntax and layout checks passed. Rendered Chrome fixtures were checked at 375/768/1440 pixels and a 200% equivalent viewport for overflow, navbar height, course-scoped links, active state and keyboard activation. These are fixture checks, not full Moodle/installed-plugin verification. The repository includes `docs/course-tabs.jpg` showing the fixture.

Back up code/database/moodledata before rollout and use staging first. For immediate rollback select a known working theme and purge caches; restore matched backups for a full rollback. Do not uninstall the theme or downgrade files over newer database state.
