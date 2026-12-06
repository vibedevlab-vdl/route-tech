# Google sign-in implementation plan

**Goal:** Real Google Account sign-in on native PHP/XAMPP, with setup instructions because the user does not yet have an OAuth Web Client ID.

**Architecture:** Official Google Identity Services rendered button, credential callback to the existing CSRF-protected PHP API. Locally vendored PHP-JWT verifies RS256 signatures against Google's cached public certificates. No Node server, framework, Composer runtime, or client secret. Email/password remains available.

**Design decisions:** Bind verified Google `sub` to a stable local user ID. Validate audience, issuer, expiry, issued time, verified email and a short-lived session nonce. Never accept client-supplied email as authentication or fall back when verification fails. Existing email matches require the existing RouteTech password before linking, preserving projects and roles. A separate `google_identities` table enforces unique subjects and user IDs; legacy `users.google_id` values are never trusted. First-admin allocation uses the existing serialized transaction.

**Configuration:** Reuse the admin-only Google Client ID setting with strict validation. Empty means disabled. Support server environment override. Disabled/error states explain availability without a fake account chooser. The official popup keeps the current project/create-project flow in place.

## Tasks

- [x] Reproduce and remove the unverified email-only sign-in fallback from the incoming implementation.
- [x] Implement token verification, bounded certificate fetching/cache, challenges, password-confirmed linking, and schema upgrades for MySQL/SQLite.
- [x] Replace the fallback chooser with GIS renderButton and add explicit loading, unavailable, network error and linking states.
- [x] Document Google Auth Platform setup, localhost origin, admin configuration, verification and deployment differences.
- [x] Run isolated signature/auth/HTTP tests, MySQL migrations and browser checks; review with Agy CLI. Do not claim real Google account login is verified without an actual configured Client ID.

Review focus: forged or expired tokens, foreign audiences, replay/cross-session nonce, account takeover through email matching, concurrent first signup/linking, failed network/certificate rotation, popup cancellation, modal rerender races, disabled Google preserving normal login, and legacy unverified bindings.

References: Google Identity Services setup and server token verification documentation; googleapis/php-jwt v7.2.1.

## Results, 30 October 2026

- Google authentication tests: 36 passed, including independent RSA signatures, rejection cases, replay, account linking, throttling and expired-cache behavior.
- HTTP integration: 134 checks passed on SQLite and 134 on isolated MySQL.
- MySQL persistence/concurrency: 17 passed, including upgrade from an installation without Google identity schema while preserving catalog/settings.
- Browser: 17 Google flow checks passed with a simulated provider and real PHP API/sessions/database; 48 existing application regression checks passed. No uncaught browser errors. The real Apache login correctly shows Google as unavailable until configured.
- PHP syntax (9 changed files), JS syntax (5 changed files), and `git diff --check` passed. Real HTTPS retrieval of Google's public certificate set succeeded. Apache app/help returned 200 and private authentication source remained 403.
- Agy's initial read-only review identified audience/email spoofing, certificate-cache availability and retaining project ownership as priorities. Codex implemented explicit password-confirmed linking instead of its suggested automatic email linking. Two subsequent final-review CLI attempts timed out without a completed answer; they are not counted as approval or test evidence.
- Outstanding external setup: user must create/save a real Google OAuth Web Client ID, authorize the localhost origin, and complete an actual Google account sign-in. The user confirmed no Client ID exists yet and requested the setup guide.
