# sqli-lab :: Application Security Engineering Laboratory

A standalone, self-contained educational SQL Injection laboratory engineered in native PHP (PDO), MySQL 8.0, HTML5, CSS3, and Vanilla JavaScript, packaged with Docker and Docker Compose for local-only execution.

---

## 1. Architecture & Security Model

sqli-lab isolates each vulnerability class within an educational, dual-mode framework. For every scenario, security engineers can toggle in real time between a `VULNERABLE` implementation (demonstrating insecure coding practices) and a `PATCHED` implementation (demonstrating defensive engineering standards).

### Architectural Boundaries
- Web Tier: PHP 8.2 with Apache, PDO MySQL extension enabled, and Apache rewrite modules configured. Document root maps strictly to `/public`.
- Network Isolation: The web port binds strictly to the host loopback interface (`127.0.0.1:8080:80`). External network interfaces cannot access the container.
- Least-Privilege Database User: The web application connects via `sqli_user`. Administrative, file manipulation (`FILE`), schema alteration (`DROP`, `ALTER`), and write privileges (`INSERT`, `UPDATE`, `DELETE`) are explicitly revoked. Only `SELECT` operations are granted on the `sqli_lab` schema.

---

## 2. Directory Layout

```
sqli-lab/
├── Dockerfile                  # PHP 8.2-Apache with pdo_mysql & document root setup
├── README.md                   # Lab manual, architecture & validation matrix
├── database/
│   └── init.sql                # Database schema, dummy data & least-privilege grants
├── docker-compose.yml          # Container orchestration with health checks & loopback binding
├── public/
│   ├── assets/
│   │   ├── app.js              # Vanilla JS controller with telemetry & presets
│   │   └── style.css           # Burp Suite inspired dense technical UI theme
│   └── index.php               # Front controller & multi-panel inspector interface
└── src/
    ├── Database.php            # Singleton PDO wrapper with strict exception handling
    ├── ScenarioRunner.php      # Dispatcher, high-resolution timer & metadata provider
    └── scenarios/
        ├── auth.php            # Scenario 01: Authentication Bypass
        ├── numeric.php         # Scenario 02: Numeric SQL Injection
        ├── union.php           # Scenario 03: UNION-Based SQL Injection
        ├── errors.php          # Scenario 04: Error-Based SQL Injection
        ├── blind_boolean.php   # Scenario 05: Boolean-Based Blind SQL Injection
        ├── blind_time.php      # Scenario 06: Time-Based Blind SQL Injection
        └── order_by.php        # Scenario 07: ORDER BY Clause Injection
```

---

## 3. Quick Start & Execution

### Prerequisites
- Docker Engine (version 20.10 or later)
- Docker Compose (v2 or later)

### Launch the Laboratory
From the `sqli-lab/` directory, run:

```bash
docker compose up --build -d
```

The laboratory will be accessible locally at:
`http://127.0.0.1:8080`

### Verify Service Health
Check running containers and database health:

```bash
docker compose ps
```

The database service (`sqli_lab_db`) runs an internal health check against `mysqladmin ping` before the web server begins processing requests.

### Troubleshooting Container Exits
If a container stops unexpectedly upon startup:
1. Port Collision: If port 8080 is already allocated by another running project (such as an existing Apache/WAMP container), stop the conflicting container or update the host port in `docker-compose.yml` (e.g. `"127.0.0.1:8085:80"`).
2. Existing Volumes: If an older MySQL data volume exists with conflicting credentials, reset the volume:
   ```bash
   docker compose down -v
   docker compose up --build -d
   ```
3. Inspect Logs: Check the detailed exit logs for the specific service:
   ```bash
   docker compose logs db
   docker compose logs web
   ```

---

## 4. Database Reset Mechanism

To return the lab database to its initial clean state, destroy the associated volume and re-run database initialization:

```bash
# Stop containers and remove persisted database volumes
docker compose down -v

# Recreate containers and reseed tables automatically
docker compose up -d
```

---

## 5. Comprehensive Validation Matrix

| ID | Scenario | Vulnerability Class | Test Payload | Vulnerable Mode Behavior | Patched Mode Behavior |
|:---|:---|:---|:---|:---|:---|
| 01 | `auth` | Authentication Bypass | `username: ' OR '1'='1' -- `<br>`password: dummy` | Authentication bypasses password evaluation; logs in as `admin` (Role: `administrator`). | Authentication fails; query uses parameterized statement and verifies hash via `password_verify()`. |
| 02 | `numeric` | Numeric SQLi | `id: 1 OR 1=1` | Entire `students` table is returned (8 rows) due to tautology in unquoted integer context. | Parameter is validated via `FILTER_VALIDATE_INT` and bound as `PDO::PARAM_INT`; injection blocked. |
| 03 | `union` | UNION-Based SQLi | `category_id: -1 UNION SELECT id, username, password_plain FROM users` | Table joins 3 columns from `users`; leaks plain passwords and usernames into product table. | Parameter validated as strict integer; prepared statement prevents query structure modification. |
| 04 | `errors` | Error-Based SQLi | `q: ' AND EXTRACTVALUE(1, CONCAT(0x7e, @@version, 0x7e)) -- ` | Uncaught database exception exposes MySQL version inside XPath syntax error trace. | Query uses parameterized `LIKE :q`; exceptions logged internally; client receives generic notice. |
| 05 | `blind_boolean` | Boolean Blind SQLi | `id: 1 AND 1=1`<br>vs.<br>`id: 1 AND 1=2` | Binary state differential: outputs `Produit trouvé` for TRUE and `Produit introuvable` for FALSE. | Injected expressions fail integer validation; prepared statement neutralizes boolean inference. |
| 06 | `blind_time` | Time Blind SQLi | `id: 1 AND (SELECT SLEEP(2))` | Query pauses for 2000 ms; high-resolution telemetry registers >= 2000 ms response latency. | Strict validation blocks function call; query finishes in baseline latency (~1-3 ms). |
| 07 | `order_by` | ORDER BY Injection | `sort: (CASE WHEN (1=1) THEN price ELSE name END)`<br>`dir: ASC` | Subqueries and expressions execute directly in dynamic `ORDER BY $sort $dir` clause. | Server enforces strict allowlist (`id`, `name`, `price` / `ASC`, `DESC`); fallbacks to `id ASC`. |

---

## 6. Defensive Architecture: Structural Separation vs. Blocklists

A central question in application security engineering is whether remediation should rely on filtering forbidden strings (a blocklist / blacklist) or structurally preventing user input from being executed as SQL instructions.

**In sqli-lab, the patched solutions do not use keyword blocklists. They structurally prevent user input from ever being evaluated as code.**

### Why Blocklists Fail
Attempting to filter out forbidden tokens (such as `'`, `OR`, `SELECT`, `UNION`, `--`, or `#`) is recognized as a defective security anti-pattern:
- Syntax Evasion: Attackers easily bypass string filters using character encoding variants, URL encoding, inline comments (`/**/`), hex literals, case toggling, or alternate SQL operators.
- Legitimate Data Corruption: Stripping characters breaks valid application use cases (e.g. searching for names with single quotes like *O'Connor* or product titles containing mathematical operators).
- False Sense of Security: Blocklists attempt to sanitize untrusted input while leaving the interpreter channel open to code execution.

### The Structural Solution: Parameterized Queries (Prepared Statements)
In scenarios 01 through 06 (`auth`, `numeric`, `union`, `errors`, `blind_boolean`, `blind_time`), security is achieved through native PDO Prepared Statements. 

This mechanism enforces a two-phase compilation model at the database protocol level:
1. Compilation Phase (`$pdo->prepare($sql)`):
   The database server receives the query template:
   ```sql
   SELECT id, username, password_hash, role FROM users WHERE username = :username
   ```
   The database query optimizer compiles the syntax into an execution plan (Abstract Syntax Tree). At this stage, the lexical grammar, clauses, operators, and conditions are permanently fixed.
2. Execution Phase (`$stmt->execute([':username' => $input])`):
   The user input is transmitted in a separate protocol packet as pure, inert literal data. 

Even if the user submits `' OR '1'='1' -- `, the database engine never sends this string to the SQL parser. It treats the entire 16-character payload as a literal string to match against the `username` column. Injected SQL syntax cannot modify the execution plan.

### Structural Defense for SQL Identifiers (Allowlisting in Scenario 07)
In standard SQL grammar, prepared statement placeholders (`?` or `:name`) cannot be placed in identifier positions, such as column names in `ORDER BY` or table names in `FROM`.

Scenario 07 (`order_by.php`) demonstrates the proper structural pattern for identifiers:
- Not a Blocklist: The application does not attempt to filter out SQL keywords from `$sort` or `$dir`.
- Strict Server-Side Allowlist: The application verifies input strictly against an immutable array of authorized column names:
  ```php
  $allowedColumns   = ['id', 'name', 'price'];
  $allowedDirection = ['ASC', 'DESC'];

  $safeColumn    = in_array(strtolower($sort), $allowedColumns, true) ? strtolower($sort) : 'id';
  $safeDirection = in_array(strtoupper($dir), $allowedDirection, true) ? strtoupper($dir) : 'ASC';
  ```
If any unauthorized string, function call, or subquery is supplied, it is safely mapped to the default column (`id ASC`). Untrusted user input is never directly concatenated into the query.

---

## 7. Security Principles Demonstrated

1. Structural Separation: SQL commands and user data are decoupled using prepared statements, mathematically eliminating injection regardless of character content.
2. Type-Strict Binding: Numeric parameters are typed explicitly (`PDO::PARAM_INT`) to guarantee that non-integer payloads are rejected at the driver boundary.
3. Strict Identifier Allowlisting: When database placeholders cannot be used (such as sorting columns), inputs are mapped strictly against predefined server-side constants.
4. Error Abstraction & Controlled Disclosure: Technical database exceptions are logged internally via `error_log()` and replaced with generic user notifications to prevent diagnostic leakage.
