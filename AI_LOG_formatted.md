# AI Development Log — Loyalty Customer Rewards (PHP)

## Project overview

**Project:** Loyalty Customer Rewards  
**Implementation:** PHP 8.1+ and MySQL  
**Database access:** PDO MySQL  
**Frontend:** HTML, CSS and vanilla JavaScript  
**Local environment:** XAMPP / Apache  
**Main purpose:** A customer loyalty system where customers redeem a unique code found inside a product box to earn points, then request rewards from a catalogue. Factory administrators manage reward codes, rewards, customers and fulfilment requests.

> **Accuracy note:** This log was prepared by reviewing the submitted PHP project archive and its README. It describes decisions and behaviour visible in the code. It is not a verbatim transcript of AI prompts or a claim about which AI tool wrote each file.

---

## 1. Understanding the project requirements

**Project requirement:** Build a loyalty rewards application with a customer area and a separate factory-administration area.

**Implementation reflected in the project:**
- Customer registration, sign-in and sign-out.
- Customer dashboard and points balance/history.
- Redemption of a unique product-box reward code.
- Rewards catalogue and reward-request workflow.
- Admin dashboard, code generation and code inventory.
- Reward management, customer directory and redemption fulfilment.
- Monitoring of failed redemption attempts and audit events.

**Technology decision:** The submitted project uses PHP and MySQL. It does not require Node.js, Express, npm or SQLite. PHP handles server-side pages and application logic; MySQL stores the application records.

## 2. Customer reward-code design

**Requirement:** A customer should be able to prove possession of a product-box code and redeem it only once.

**Implementation:** The application generates a 12-character code using PHP's `random_int()` and an alphabet that avoids visually confusing characters. The code is associated with a box and a batch.

**Why this approach fits the project:** Each box can have its own code, and the database can track whether that code is unused, redeemed or void. A code cannot be redeemed successfully again after its status changes.

**Code locations:** `src/codegen.php`, `src/redeem.php`

## 3. Protecting stored reward codes

**Implementation:** The application normalises the entered code, combines it with the server-side `PEPPER` value and stores/checks a SHA-256 hash. The plaintext code is displayed when a batch is generated and is available for the CSV download; it is not stored as recoverable plaintext in the reward-code record.

**Operational consideration:** The generated CSV contains sensitive production codes. It should be downloaded and shared only with authorised printing staff and should not be committed to a public GitHub repository.

**Code locations:** `src/codegen.php`, `src/redeem.php`, `public/admin/codes/generate.php`

## 4. Making code redemption safe

**Requirement:** A valid code should add points once, even if requests happen close together.

**Implementation visible in the code:**
- The redemption logic starts a database transaction.
- It locks the customer row and checks the customer's recent failed-attempt count.
- It looks up and locks the matching reward-code row.
- It accepts only a code whose status is `unused`.
- It conditionally changes the code status to `redeemed`.
- It adds the points to `points_ledger` and records the successful attempt and audit event.
- The transaction is committed only after the related database operations succeed; errors cause a rollback.

**Rate-limit behaviour:** The redemption service limits a customer account after 10 failed attempts within one hour. The monitoring page also reports IP addresses with repeated failures, but the code does not implement IP-based blocking.

**Code location:** `src/redeem.php`

## 5. Keeping points balances consistent

**Design:** The project uses a points ledger rather than relying on a separately editable customer balance. The balance is calculated from the sum of that customer's ledger entries.

**Examples of ledger activity:**
- Successful product-code redemption adds points.
- A reward request records a points debit.
- Cancelling a pending request records a refund entry.

**Benefit:** The ledger provides a record of how a customer's points changed and supports the balance-history view.

**Code locations:** `src/points.php`, `src/redeem.php`, `src/rewards.php`

## 6. Reward requests, stock and cancellation

**Customer workflow:** A customer selects an active reward. The application checks the points balance and available stock before creating a pending request.

**Implementation:** The reward-request logic uses a database transaction and locks the customer and reward records while checking the balance and stock. It creates the pending redemption, decreases stock and records the points debit as part of the same transaction.

**Admin workflow:** An administrator can mark a pending request as fulfilled or cancelled.

**Cancellation behaviour:** When a pending request is cancelled, the application restores the reward stock and adds a points-refund ledger entry within the transaction. Only pending requests can be updated through this action.

**Code locations:** `src/rewards.php`, `public/admin/redemptions/update.php`

## 7. Administrator access and account security

**Implementation visible in the project:**
- Customer and administrator roles are checked before protected pages are shown.
- Admin pages require an authenticated account with the `admin` role.
- Passwords are stored using PHP `password_hash()` and checked using `password_verify()`.
- The login flow regenerates the session ID after successful authentication.
- State-changing forms use CSRF tokens.
- Database queries use PDO prepared statements where user input is involved.
- Administrative and redemption events are written to the audit log.

**Code locations:** `src/auth.php`, `src/csrf.php`, `src/db.php`, `src/helpers.php`

## 8. Factory administration features

The submitted project includes the following administration areas:

- **Dashboard:** summaries of code generation, redemptions, points, customers and popular rewards.
- **Codes:** view code inventory, filter records and void unused codes.
- **Generate codes:** choose an existing product, generate a batch and download a CSV.
- **Rewards:** create, edit, activate and deactivate reward catalogue entries.
- **Customers:** search customers and inspect account details, points ledger and redemption history.
- **Redemptions:** review requests and fulfil or cancel pending requests.
- **Monitoring:** review failed redemption attempts, repeated-failure summaries and recent audit events.

**Scope note:** The supplied project uses an existing seeded product for code generation. It does not include product create/edit/delete screens.

## 9. Reviewing limitations and avoiding unsupported claims

The README and source code show that some possible extensions are not implemented in this version:

- QR-code image or claim-link generation.
- Product CRUD screens.
- Customer suspension and manual point-adjustment controls.
- Batch-wide withdrawal of codes.
- IP-based redemption blocking.
- Public production deployment.

The monitoring page displays IP-related failure summaries, but that is reporting only; it should not be described as IP blocking.

## 10. Testing and verification

The project contains PHP test scripts under `tests/`. The current `tests/run.php` runner executes these five checks:

| Test | Purpose |
|---|---|
| `test_admin_access.php` | Checks administrator/customer access restrictions |
| `test_void_blocks_redeem.php` | Checks that a voided code cannot be redeemed |
| `test_reward_crud.php` | Checks reward creation and update behaviour |
| `test_fulfillment.php` | Checks fulfilment and cancellation behaviour |
| `test_balance_derived.php` | Checks that the customer balance is derived from ledger entries |

Additional test scripts are present for CSRF validation, database connection and password hashing, but they are not listed in the current `tests/run.php` runner.

**Important:** The presence of test files does not prove that tests passed on every computer. Run the tests against a configured development database using:

```bash
php tests/run.php
```

Only report the actual pass/fail result produced by your own run.

## 11. Final project outcome

The submitted source code and README describe a PHP + MySQL loyalty rewards application with customer and factory-admin workflows. The main flow is: a customer registers or signs in, redeems a single-use code from a product box, earns points, and requests a reward. An administrator manages code batches and rewards and processes pending requests.

The project is intended for local development with XAMPP or PHP's built-in development server. Production deployment would require the deployment and security steps described in `README_PHP.md`.

---

## GitHub submission checklist

- Keep this file as `AI_LOG.md` in the project root.
- Keep `README.md` updated with the project overview and setup steps.
- Do **not** upload `.env`; it contains local configuration and credentials. Commit `.env.example` instead.
- Do not upload real generated reward-code CSV files, database passwords, private pepper values or other secrets.
- Confirm that `.gitignore` excludes `.env`.
- Run `php tests/run.php` locally and report the real result in your submission if required.
