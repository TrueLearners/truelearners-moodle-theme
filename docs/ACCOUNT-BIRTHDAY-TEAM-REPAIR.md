# Account, birthday, referrals and team repairs — 2026121815

Development changes only; no production installation performed.

Birthday errors: supply the required Moodle exception argument throughout Sparks/accounts/referrals; staff opening the birthday form receive an explanatory redirect, not a constructor exception. Rewards remain learner-only.

Saved accounts: persistent secure HttpOnly browser cookie, up to eight profiles retained for one year, independent fixed seven-day quick-switch proofs. Native login renews proof; opening the selector never extends it. Logout revokes the current proof without deleting profile cards. Adding an account preserves existing profiles, including administrator profiles. Every switch checks current suspension/deletion/confirmation, auth-provider availability, password expiry and credential fingerprint. Authentication still goes through Moodle; this is not a stored-password vault. Clearing browser cookies removes access to its saved list.

Referrals: all authenticated nonguest accounts can share links. Eligible referred learners receive the enrollment reward once; staff inviters receive neither Sparks nor priority enrollment. Student-to-student referrals continue rewarding both learners.

Team directory: copied source from the installed plugin for local development. All five existing board photos returned HTTP 200 with image MIME types from the server, so missing uploads were not established. Fixed the custom staff-photo route incorrectly reading boardimage; retain submitted draft IDs during board edits. Added progressive enhancement so board cards remain visible if animation initialization fails, and retained failed image URLs for reload/retry. These are display-resilience repairs; the reported browser symptom remains unverified without browser access.

Validation: PHP 8.3 syntax, account proof/credential/suspension/logout tests and SQLite referral/migration tests pass. Added tests for admin profile preservation, weekly proof expiry and staff-inviter learner-only rewards. Real multi-account/MFA and visual team rendering remain unverified. Install only after backing up code/database/moodledata and approving the changes; finish Moodle Notifications and clear caches. Roll back matching backups rather than uninstalling data-bearing plugins.
