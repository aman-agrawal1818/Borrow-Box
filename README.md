# BORROWBOX V2 — Complete marketplace foundation

This is a separate V2 codebase. The uploaded BORROWBOX_MVP archive was not modified.

## Included in this build
- Premium dark/gold responsive marketplace UI, custom 3D CSS hero and scroll reveals.
- Multi-category listings, quantity inventory, borrower meeting location, lender pickup instructions.
- Date-overlap inventory checks, request approval/decline, payment choice tracking, pickup and return confirmation.
- Borrower and lender dashboards, in-app notifications with polling, booking chat, wishlist endpoint, review submission and distinct trust-score fields.
- Listing pause/activate/remove, report submission endpoint, admin report queue.
- Password registration/login, secure password hashing, verification/reset token records and Google OAuth authorization redirect scaffold.

## Important configuration / honest limitations
- Email delivery is NOT active until a real SMTP provider/library is configured. The current verification/reset links are displayed as development-only links; do not expose this mode publicly.
- Google sign-in intentionally stops at a guarded callback. Complete OAuth code exchange and OIDC ID-token signature, issuer, audience, nonce and state validation with a maintained library before enabling it. Do not paste secrets into public files or chats.
- Online payments are NOT processed. Selecting online records `pending_gateway` and clearly reports that no payment was taken. Cash-on-receiving is only a coordination choice, not payment escrow or guarantee.
- Polling updates unread notification status every 12 seconds; it is not WebSocket push. The dashboard's existing view updates on reload; polling does not yet redraw all request cards live.
- Availability calendar UI, profile-photo upload/account settings, full wishlist screen, moderation of user accounts, appeals/disputes, audit log, and a production-grade email adapter still require implementation.
- Trust scores are a simple average of eligible 1–5 reviews scaled to 100; production needs anti-abuse rules, minimum sample size, weighting and appeal process.

## Install
1. Use a NEW database for V2 if possible. Import `database/schema.sql`.
2. Copy `config/config.example.php` to `config/config.php` and enter your host's database credentials privately.
3. Set `base_url` to the actual public path (for example `/borrowbox-v2/public`).
4. Point the web document root to `public/` where supported. Ensure `public/uploads/` is writable.
5. Create your account. Promote an administrator manually only after reviewing the account:
   `UPDATE users SET role='admin' WHERE email='your-admin-email';`

## PHP requirements
PHP 8.1+, PDO MySQL, fileinfo, MySQL 5.7+/8.0. Use HTTPS in any hosted environment.

## Safety and public launch
This is a development build, not a legally or security-reviewed public lending platform. Because the platform can involve minors, personal contact information and payment choices, a responsible adult and qualified professional should review age eligibility, privacy, consumer/lending laws, taxes, insurance, safety, dispute handling and payment integrations before public use. Encourage public handover points and never reveal exact home addresses to anonymous visitors.
