# TrueLearners Sparks and connections

Five separate Moodle 4.5 packages include the standalone theme, Sparks, account switching, referrals and the MCP protocol. Build assets require Node only on a developer machine or GitHub Actions. Shared hosting serves PHP and compiled browser files.

Install the theme first, then Sparks, accounts, referrals and the MCP update. Validate each package and confirm its installation separately. Preserve code, database and moodledata backups. Finish Moodle Notifications after each upgrade. Restore matching backups for rollback rather than uninstalling to downgrade.

Sparks preserves the old catalog and inventory. Historic per-course balances become ledger adjustments once, with current activity completion credits. Each first welcome tour awards 50 Sparks, annual learning anniversaries award 100, birthdays award 500 and referral rewards default to 100 per learner. The referral amount is editable in administration. Spending updates the ledger and inventory together. Staff may award and redeem inventory within their Moodle course permissions.

Birthday dates refer to the learner. Birthday mail is disabled until enabled in Sparks settings. It uses Moodle delivery, including Brevo SMTP when configured. Birthday links require authenticated access. A remembered learner can switch and collect from the reward page. A link alone does not grant an administrator session.

The account selector remembers up to eight authenticated learner accounts in one browser for up to twelve hours. Switching changes the active Moodle account across that browser's tabs. Logout clears remembered accounts. Administrator accounts require fresh login. Password changes, suspension and expiry block remembered access. Gravatar fallback is optional in Learning accounts settings and uploaded Moodle pictures take precedence.

The referral plugin records priority eligibility. An administrator can select an existing priority cohort and configure selected courses with Moodle's cohort enrollment/access controls. Referral qualification never bypasses native course restrictions. Existing users do not receive a retroactive referral merely by opening an invitation link.

The sponsor ribbon is hidden until enabled in theme settings. Upload multiple images and optionally map filenames to captions. It supports pause controls and reduced motion. The learning trail uses activity-specific icons and native availability explanations.

The MCP adds an inline Clerk consent route. Its Clerk routing must be verified before activation. Existing Moodle authentication remains available while migration is disabled. Linking confirms both identities and does not grant a Moodle role.

## UI sources

Referral Card by lavikatiyar and Reward Card by ravikatiyar162 were retrieved through the connected 21st MCP and adapted to TrueLearners. Original component sources remain in the development UI directory. React, Framer Motion, Lucide and Tailwind dependencies are locked in package-lock.json. Their licenses remain applicable. The sponsor ribbon, course trail and account selector use local Moodle markup and styles.

- https://21st.dev/@lavikatiyar/components/referral-card
- https://21st.dev/@ravikatiyar162/components/reward-card

## Testing scope

PHP fixtures verify signed Clerk claims, linking, consent return, per-account restrictions, idempotent awards and real SQLite transaction rollback. Browser fixtures exercise the compiled UI at 375, 768 and 1440 pixels and a compact zoom-equivalent viewport. They use fictional accounts. They do not establish a full installed-Moodle registration, real birthday email delivery, Gravatar identity or live Clerk consent round trip. Zite work is excluded at the user's request.

Profile selector now uses the supplied 21st circular-profile layout with Who’s learning?, Moodle portraits and Sparks balances. Add account uses TL-Entry when installed and falls back to native Moodle login. Homepage registration notes preserve the supplied pinned-card layout, with five editable titles/descriptions in theme settings before the final enrollment section. Partner logo links add TrueLearners referral UTM parameters.
