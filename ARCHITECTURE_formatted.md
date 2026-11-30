# Architecture

## Overview

One PHP application serves the customer-facing pages, the admin dashboard and form/AJAX request handlers. MySQL stores accounts, products, boxes, reward codes, points ledger entries, rewards, reward requests, redemption attempts and audit events. PHP accesses MySQL through PDO.

```mermaid
flowchart LR
    subgraph Factory
        O[Owner browser<br/>PHP admin pages]
        PR[Printing workflow<br/>CSV to code and QR]
    end

    C[Customer phone or browser<br/>QR scan or manual code]

    subgraph Server["PHP application"]
        WEB[public/<br/>Server-rendered pages and POST/AJAX handlers]
        AUTH[src/auth.php<br/>PHP sessions, password_hash]
        CODE[src/codegen.php<br/>Batch and code generation]
        REDEEM[src/redeem.php<br/>Transactional code redemption]
        REWARDS[src/rewards.php<br/>Reward requests and fulfilment]
        POINTS[src/points.php<br/>Ledger-derived balance/history]
        DBL[src/db.php<br/>PDO connection]
        CFG[src/config.php<br/>.env configuration]
    end

    MYSQL[(MySQL / InnoDB)]

    O -->|Manage products, batches, rewards| WEB
    WEB -->|One-time CSV of plaintext codes| O
    O -->|CSV| PR
    PR -->|Code inside product box| C
    C -->|Register / log in / redeem / request reward| WEB
    WEB --> AUTH
    WEB --> CODE
    WEB --> REDEEM
    WEB --> REWARDS
    WEB --> POINTS
    AUTH --> DBL
    CODE --> DBL
    REDEEM --> DBL
    REWARDS --> DBL
    POINTS --> DBL
    DBL --> MYSQL
    CFG --> AUTH
    CFG --> CODE
    CFG --> REDEEM
    O -->|Monitor activity and fulfil requests| WEB
```

## Stack choices

| Choice | Why | Implementation notes |
| --- | --- | --- |
| **PHP** | Fits the delivered server-rendered application and keeps the deployment straightforward without a separate Node.js service. | PHP pages and handlers are under `public/`; application functions are under `src/`. |
| **MySQL with InnoDB** | Provides persistent relational storage, foreign keys, unique constraints and transactional row locks needed for code redemption and reward requests. | Accessed through PDO in `src/db.php`; tables use `utf8mb4`. |
| **PDO prepared statements** | Separates SQL from user-supplied values and provides a consistent database interface. | Emulated prepares are disabled; parameters are bound through prepared statements. |
| **PHP password API** | Uses PHP's supported password hashing and verification APIs without adding a separate password library. | `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`. |
| **PHP sessions** | Provides server-managed authenticated state for customer and admin pages. | Session ID is regenerated after login; cookies are HttpOnly and SameSite=Lax. |
| **PHP `random_int()` and `random_bytes()`** | Uses the platform's cryptographically secure random source for reward codes, batch identifiers and CSRF tokens. | Reward code hashes are SHA-256 with an application secret `PEPPER`. |
| **HTML, CSS and JavaScript** | Keeps the interface responsive and avoids a frontend build pipeline. | PHP renders pages; JavaScript enhances interactions such as code redemption and admin UI. |

## Application layout

| Path | Responsibility |
| --- | --- |
| `public/` | Web document root; customer pages, admin pages and request handlers. |
| `public/admin/` | Admin dashboard, code batches, customers, rewards, redemptions and monitoring. |
| `public/assets/` | Browser-side CSS and JavaScript. |
| `src/config.php` | Loads `.env` values and defines application/database configuration. |
| `src/db.php` | Creates and reuses the PDO MySQL connection. |
| `src/auth.php` | Registration, login, logout and role checks. |
| `src/csrf.php` | Session-backed CSRF token creation and verification. |
| `src/codegen.php` | Generates unique codes and batch records; returns plaintext codes for one-time export. |
| `src/redeem.php` | Validates and redeems customer codes transactionally. |
| `src/points.php` | Calculates the balance and reads ledger history. |
| `src/rewards.php` | Creates reward requests and debits points/stock atomically. |
| `src/helpers.php` | Escaping, sessions, redirects, flash messages, IP lookup, pagination and audit logging. |
| `views/` | Shared customer/admin layout templates. |
| `sql/schema.sql` | Initial database schema and seed catalogue rows. |
| `sql/migrations/` | Incremental database changes. |
| `scripts/` | Setup scripts, including initial admin creation. |
| `tests/` | PHP test scripts and test runner. |

## Data model

The live schema is defined in `sql/schema.sql` and extended by the SQL migrations. The main relationships are:

```mermaid
erDiagram
    USERS ||--o{ REWARD_CODES : redeems
    PRODUCTS ||--o{ BOXES : packages
    BOXES ||--o| REWARD_CODES : contains
    USERS ||--o{ POINTS_LEDGER : owns
    USERS ||--o{ REDEMPTIONS : requests
    REWARDS ||--o{ REDEMPTIONS : selected_for
    USERS ||--o{ REDEMPTION_ATTEMPTS : makes
    USERS ||--o{ AUDIT_LOG : performs

    USERS {
        bigint id PK
        varchar email UK
        varchar password_hash
        enum role
    }
    PRODUCTS {
        bigint id PK
        varchar name
        text description
    }
    BOXES {
        bigint id PK
        bigint product_id FK
        varchar batch_id
    }
    REWARD_CODES {
        bigint id PK
        bigint box_id FK
        char code_hash UK
        enum status
        bigint redeemed_by FK
        timestamp redeemed_at
        varchar batch_id
    }
    POINTS_LEDGER {
        bigint id PK
        bigint user_id FK
        int delta
        varchar reason
        bigint ref_id
        timestamp created_at
    }
    REWARDS {
        bigint id PK
        varchar name
        text description
        int points_cost
        int stock
        boolean active
    }
    REDEMPTIONS {
        bigint id PK
        bigint user_id FK
        bigint reward_id FK
        enum status
        timestamp created_at
        timestamp fulfilled_at
        timestamp updated_at
    }
    REDEMPTION_ATTEMPTS {
        bigint id PK
        bigint user_id FK
        char code_hash_tried
        varchar ip
        boolean success
        timestamp created_at
    }
    AUDIT_LOG {
        bigint id PK
        bigint user_id FK
        varchar action
        json meta
        varchar ip
        varchar user_agent
        timestamp created_at
    }
```

### Key data decisions

- **The balance is derived from the ledger.** `getBalance()` calculates `COALESCE(SUM(delta), 0)` for a user. There is no separately maintained customer balance that can drift from ledger history.
- **Reward codes are stored as hashes.** `hashRewardCode()` normalizes the entered code and computes SHA-256 using the configured `PEPPER`. The database stores the hash, not the printable code.
- **The code status controls one-time use.** A code starts as `unused` and becomes `redeemed` after a successful claim. The update is guarded by `WHERE status='unused'`.
- **Attempts and administrative events are persistent.** `redemption_attempts` supports throttling and monitoring; `audit_log` records important actions and metadata.
- **Reward requests are separate from code claims.** A claim earns points; a reward request spends points and can later be fulfilled or cancelled.

## Generating a print batch

1. An authenticated admin opens `public/admin/codes/generate.php`.
2. The POST handler validates the CSRF token, product ID and requested quantity (1–10,000).
3. `generateBatch()` starts a PDO transaction and verifies/locks the selected product row.
4. For each box, it creates a box row, generates a 12-character code with `random_int()`, hashes the code with `PEPPER`, and inserts the hash into `reward_codes`.
5. The batch-generation audit event is inserted and the transaction commits.
6. The plaintext codes are rendered for a one-time CSV download. They are not stored in the database.

## Redeeming a code

```mermaid
sequenceDiagram
    participant C as Customer browser
    participant P as PHP page / handler
    participant R as redeemCode()
    participant DB as MySQL InnoDB

    C->>P: POST code + CSRF token (authenticated session)
    P->>P: Check customer role and CSRF token
    P->>R: redeemCode(userId, submittedCode)
    R->>DB: BEGIN
    R->>DB: Lock customer row FOR UPDATE
    R->>DB: Count failed attempts in last hour
    alt user has reached failed-attempt limit
        R-->>P: Rate-limit response
    else below limit
        R->>R: Normalize code and validate format
        R->>DB: SELECT reward code FOR UPDATE by hash
        alt code missing or not unused
            R->>DB: Insert failed attempt and audit event
            R->>DB: COMMIT
            R-->>P: Generic invalid/already-used response
        else code is unused
            R->>DB: UPDATE code status to redeemed
            R->>DB: INSERT positive points ledger entry
            R->>DB: INSERT successful attempt and audit event
            R->>DB: COMMIT
            R-->>P: Success and points earned
        end
    end
    P-->>C: JSON response or rendered page
```

## Requesting and fulfilling a reward

1. The customer selects an active reward from the catalogue.
2. `requestRewardRedemption()` begins a transaction and locks the customer and reward rows.
3. It derives the available balance from `points_ledger`, checks the reward cost and stock, and conditionally decrements finite stock.
4. It creates a pending `redemptions` row and a negative ledger entry in the same transaction.
5. An admin can fulfil or cancel a pending request. Cancellation restores stock and adds a positive refund ledger entry. The status update is conditional on the request still being pending, preventing a second refund or a refund after fulfilment.

## Why code reuse and overspending are prevented

- **Code reuse:** the code lookup uses its unique hash and `SELECT ... FOR UPDATE`. The status update includes `WHERE status='unused'` and must affect exactly one row. The points ledger credit is inserted in the same transaction. A second concurrent request cannot successfully redeem the same code.
- **Reward overspending:** the customer row and reward row are locked before the balance and stock checks. The stock decrement is conditional (`stock > 0`), and the redemption record plus negative ledger entry are committed together.
- **Duplicate ledger references:** the schema includes a unique key on `(reason, ref_id)` for the relevant ledger references, providing an additional database-level guard against duplicate entries for the same reason/reference pair.
- **Cancellation/refund:** the admin update locks the redemption row and only transitions a `pending` request. The refund, stock restoration and status change are in one transaction.

## Security controls

| Threat | Control in the PHP application |
| --- | --- |
| Code guessing | 12-character random codes, SHA-256 plus `PEPPER`, and failed-attempt tracking. |
| Reusing a code | Unique code hash, row locking, conditional status update and one transaction for status plus points credit. |
| Database disclosure | Plaintext reward codes are not stored; password hashes are stored rather than passwords. |
| SQL injection | PDO prepared statements for user-supplied values. |
| Password disclosure | PHP `password_hash()` / `password_verify()` with `PASSWORD_DEFAULT`. |
| Session fixation | Session ID regenerated after successful login. |
| CSRF | Session-backed token verified on state-changing POST requests. |
| Cross-site cookie exposure | HttpOnly and SameSite=Lax session cookie; Secure when HTTPS is detected. |
| Stored/reflected HTML injection | Output escaping through the `e()` helper using `htmlspecialchars()`. |
| Unauthorized admin access | `require_role('admin')` guards admin pages and handlers. |
| Reward overspending | Transactional balance check, row locks, conditional stock decrement and ledger debit. |
| Suspicious redemption activity | Persistent attempts and audit log surfaced on the admin monitoring page. |

## Known implementation boundaries

The current PHP code should not be described as implementing controls that are only in the original Node.js proposal. In particular:

- There is no separate 30-failures-per-IP enforcement limit yet; IPs are recorded and visible in monitoring.
- There is no login brute-force throttle or 15-minute admin lockout in the current PHP code.
- PHP sessions are native server-side sessions; the app does not use a custom hashed session-token table or a fixed seven-day customer session.
- `POINTS_PER_CODE` is currently a global environment setting. Per-product points snapshots would require a schema and code-generation change.
- Email verification, outbound email/SMS, QR image generation, delivery-address collection and automated alerts are outside the current implementation.
