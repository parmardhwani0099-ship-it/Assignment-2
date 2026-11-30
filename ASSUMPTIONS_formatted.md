# Assumptions

Every gap in the brief that had to be filled, the option chosen for the PHP implementation, and why.

## Proof of purchase

1. **Each box contains one unique printed reward code.** The factory already packs the boxes, so including a code card or printing a code inside the lid is a low-cost proof-of-purchase mechanism. Receipt upload was not selected because it needs manual or OCR review and receipts can be reused or forged. Retailer till integration was not selected because the factory does not control retailers' checkout systems.
2. **The code is placed inside the box**, such as inside the lid or on an insert. This prevents a shopper from copying a code while the box is still sealed. If boxes cannot be sealed, a scratch-off panel can be used; the PHP application does not depend on the physical presentation.
3. **QR generation/printing is outside the PHP application.** The application generates a one-time CSV containing plaintext codes, box IDs and batch IDs. The factory's printing workflow can turn those variable values into QR codes and print them. A QR claim URL can point to the site's redemption page. Customers can also type the code manually.
4. **One code belongs to one box and can be redeemed once.** The current PHP schema associates a `reward_codes` row with a `boxes` row. A successful redemption changes the code status and writes the points credit to the ledger in the same database transaction.
5. **Codes are generated in product-specific batches.** A batch is identified by a generated batch ID and associated with a product. The PHP generator accepts 1–10,000 codes per request. A larger print run can be split into multiple batches.
6. **Plaintext codes are returned only at generation time.** `src/codegen.php` stores a SHA-256 hash combined with the configured `PEPPER`; it returns the readable code for the one-time CSV download. If the CSV is lost, the codes cannot be recovered from the database and the batch should be voided and regenerated.

## Code format and fraud controls

7. **Codes are 12 characters long**, generated using PHP's cryptographically secure `random_int()` function and the configured 32-character alphabet in `src/codegen.php`. The current alphabet excludes easily confused characters such as I, L and O. Input is normalized to uppercase and spaces/dashes are removed before hashing. The implementation should keep the generator and validator alphabet identical.
8. **Failed redemption attempts are recorded in MySQL.** The current `src/redeem.php` enforces a limit of 10 failed attempts per user in a rolling hour. The schema also stores the IP address for monitoring. The current redemption function does not yet enforce the original brief's separate 30-failures-per-IP limit; this remains a follow-up security improvement rather than a claimed existing control.
9. **A customer must be logged in to redeem a code.** Redemption is associated with the authenticated user ID. The application distinguishes customer and admin roles and restricts customer redemption pages to customer accounts.
10. **A code that is invalid or already used receives a generic response in the current PHP implementation.** This avoids revealing whether a guessed code exists. Failed attempts and audit events are retained for the admin monitoring page. If the business explicitly prefers an “already claimed” support message, that policy can be changed, but it reveals more information to the person entering the code.
11. **Customer accounts use email and password.** Passwords are stored with PHP's `password_hash()` using `PASSWORD_DEFAULT` and checked with `password_verify()`. Email verification, phone numbers and one-time passcodes are not included because no email/SMS provider is configured.
12. **The owner reviews suspicious activity through the admin monitoring page.** Failed attempts and audit events are displayed for review. The application does not automatically suspend customers based on a failed-attempt threshold.
13. **Points are not transferable between customer accounts.** The current application has no points-transfer workflow.

## Points and rewards

14. **Rewards are physical or voucher-style catalogue items managed by the admin.** The reward model includes a name, description, points cost, stock and active/inactive state. Deactivating a reward hides it from customer selection without deleting its historical redemption records.
15. **A customer reward redemption is a request fulfilled by the admin.** The PHP implementation debits points and decreases finite stock in one transaction when the request is created. The admin can mark a pending request fulfilled or cancel it. Cancellation restores stock and credits the points back through a separate ledger entry. Only pending requests can be updated.
16. **Delivery is arranged outside the application.** The customer account is identified by email, but postal addresses and delivery-provider integrations are not collected or managed.
17. **Points do not expire.** The current balance is derived from the append-only `points_ledger`; no expiry job or expiry date is implemented.
18. **Point changes are ledger entries.** Code claims, reward requests and refunds create ledger rows. A future manual-adjustment feature should require an admin-provided reason and should never edit or delete historical ledger entries. The current Phase 2 application should not be described as having a complete manual-adjustment workflow unless that feature is added.

## Owner access and monitoring

19. **The application supports an admin role seeded from environment configuration.** `ADMIN_SEED_EMAIL` and `ADMIN_SEED_PASSWORD` are used by the setup script to create the initial admin account. The application checks the role on admin pages. The current implementation uses the same `users` table for customer and admin accounts; it is not a separate owner-authentication service.
20. **Monitoring is an admin dashboard, not an alerting service.** The dashboard and monitoring page show operational totals, code activity, failed redemption attempts and audit events. Email/SMS notifications are out of scope until a provider is selected.
21. **The application is designed as a single PHP web application backed by MySQL.** MySQL InnoDB is used for transactional locking and integrity. This replaces the original SQLite assumption: the current PHP code uses PDO with a MySQL DSN and row-level locking (`SELECT ... FOR UPDATE`).

## Technical and operational assumptions

22. **PHP handles server-rendered pages and request processing.** The public web root is `public/`; shared application logic lives in `src/`; reusable templates live in `views/`; schema and migrations live in `sql/`; and automated tests live in `tests/`. There is no Node.js/Express runtime.
23. **MySQL is the persistent store.** The application uses PDO prepared statements, `utf8mb4`, InnoDB transactions, foreign keys and indexes. Database credentials are read from `.env` through `src/config.php`.
24. **The application uses PHP server-side sessions.** The session cookie is configured HttpOnly and SameSite=Lax, with the Secure flag enabled when PHP detects HTTPS. Login regenerates the session ID. The current helper starts a browser-session cookie; the original seven-day customer session lifetime and hashed opaque session-token table are not implemented.
25. **State-changing forms use CSRF tokens.** Forms include a session-backed token and POST handlers verify it with `hash_equals()`. SameSite cookies are an additional defense, not a replacement for CSRF validation.
26. **HTTPS is required in production.** Configure the hosting web server or reverse proxy to serve the site over HTTPS. The PHP application should only trust forwarded client-IP headers when the proxy configuration is explicitly trusted; the current `client_ip()` helper uses `REMOTE_ADDR`.
27. **The interface is English-only and does not send email.** Registration, login, code redemption, reward requests and admin operations are performed in the browser. Email delivery, verification, password-reset mail and fulfilment notifications are not included.
28. **The points-per-code value is currently global.** `POINTS_PER_CODE` is read from `.env` and applied by the redemption service. Although codes are generated for a selected product, the current PHP schema/code path does not snapshot a different points value per product or per batch. If products need different point values, add a points value to the product/batch/code model and snapshot it when the batch is generated.
29. **The current redemption throttle is account-based.** IP addresses are stored with attempts and shown in monitoring, but the separate IP-based enforcement limit from the original brief is not yet implemented. Login brute-force throttling and timed admin-login lockouts are also not present in the current PHP implementation.
