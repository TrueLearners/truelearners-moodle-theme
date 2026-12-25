# Sparks verification

## Passed locally

- PHP 8.3 syntax parsing of 140 theme and plugin source files.
- TypeScript compilation and the production React/Tailwind bundle.
- Ledger idempotency, receipt conflict rejection, account isolation and overspending checks.
- Real SQLite transaction rollback for inventory failure, paired referral failure and stable account-lock order.
- Historic course spending migration, prevention of repeat imports and retained completion awards.
- Enrollment-gated referral qualification, both-user rewards, priority entitlement, replay protection, self-referral and staff rejection.
- Birthday eligibility, February 29 handling and yearly receipt idempotency.
- Actual onboarding HTTP endpoint with substituted Moodle services, including ordered steps, replay rejection, one 50-Sparks award, student-only access, login, CSRF and POST checks.
- Remembered-account switching, fixed proof expiry, credential-change and suspension rejection, admin fresh-login requirement, browser isolation and logout revocation.
- Existing OAuth, PKCE, refresh, official MCP SDK and attachment/installation regression fixtures.
- Inline Clerk consent return and restricted-service authorization for a newly linked account.
- Upstream Moodle ZIP component detection and validation against each of the five deliverables.
- Browser UI fixtures at 375, 768 and 1440 pixels with no horizontal overflow. A 720-pixel compact viewport was checked as a zoom-equivalent layout. The Radix welcome dialog traps focus and closes with Escape. Screenshots revealed and helped fix referral title overlap and a clipped copy button.

## Boundaries

Authentication, roles and Moodle DML in HTTP fixtures are substituted. SQLite tests exercise real transactions but do not reproduce concurrent MySQL workers on InterServer. No disposable Moodle instance was available. No real student registration, birthday email, Gravatar fetch or full live Clerk-to-agent consent was performed. Native plugin dependency and server-environment checks must pass during installation. Existing unrelated integrations were preserved in source and were not certified end to end.

21st supplied Referral Card and Reward Card source. Shadcn's audit checklist responded. Tailkits responded with no matching free education section. Magic UI and Uiverse were not exposed as connected tools in this session. No content generation was purchased and no private learner data was sent to component providers.

Birthday emails and Gravatar fallback start disabled. Referral rewards default to 100 Sparks each. Priority cohort enrollment needs an existing cohort selected by an administrator and course enrollment/access configured in Moodle. Saved learner accounts expire after twelve hours. Administrator profiles are not saved for switching.

Zite changes are excluded at the user's request. The earlier sandbox creation returned INVALID_ARGUMENT and no Zite record or app was modified.

Profile selector now uses the supplied 21st circular-profile layout with Who’s learning?, Moodle portraits and Sparks balances. Add account uses TL-Entry when installed and falls back to native Moodle login. Homepage registration notes preserve the supplied pinned-card layout, with five editable titles/descriptions in theme settings before the final enrollment section. Partner logo links add TrueLearners referral UTM parameters.
