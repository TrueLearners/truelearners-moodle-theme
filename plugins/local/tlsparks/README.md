# Sparks for Moodle 4.5

An independent local plugin owns the ledger, shop, catalog, student onboarding, birthdays and annual awards. It preserves native enrollment, capability, file and session controls. Frontend assets compile during development and ship ready for shared hosting.

The shop migrates the existing TrueLearners catalog and account inventory. Historic per-course spending produces a one-time balance adjustment. New transactions use unique receipts and account locks, with related inventory changes in the same transaction. Catalog administrators can add an image, description and price. Course tutors can award prizes free and mark them used.

The welcome tour awards 50 Sparks once. Each first-login anniversary awards 100. Birthday rewards award 500 once per calendar year in the learner’s Moodle timezone. February 29 birthdays fall on February 28 in non-leap years. Birthday dates and mail are optional. Enable birthday delivery in Sparks settings after configuring Moodle/Brevo mail. Gift links require account authentication, and may switch to a previously authenticated learner in the same browser.

Install the updated theme before activating the migration. Existing catalog and inventory data remain in their original records as well as the migrated catalog, so the new release can be reviewed against the originals. Full rollback requires matching database and code backups.

Build with scripts/build-releases.sh from the repository root. UI sources use React, TypeScript, Tailwind and components/ui. See docs/SPARKS-RELEASE.md and docs/SPARKS-TESTING.md for install order and verification limits.
