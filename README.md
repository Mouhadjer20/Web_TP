# Session Hijacking Simulation & Attacker SOC Dashboard

An educational cybersecurity lab enhancement demonstrating **Cookie Security Flags (`HttpOnly`, `Secure`, `SameSite`)**, **Client-Side Session Token Exposure via XSS**, and **Defensive Mitigations** across a Local Area Network (LAN).

> ⚠️ **Educational Safeguard Notice:**
> This system is strictly an educational simulation. It operates exclusively on **synthetic test tokens** and dummy user accounts. It **never** collects, transmits, or replays real credentials, passwords, or production session identifiers.

---

## 1. Architecture Overview

The system consists of two decoupled applications communicating over the local LAN:

1. **Victim / Lab Application (PHP/Apache on Port 8080):**
   - The original lab environment running via Docker Compose (`docker compose up -d`).
   - Enhanced with `public/simulation.php`: an interactive demonstration panel comparing JavaScript-accessible cookies (`sim_session_unprotected`) with HttpOnly-protected cookies (`sim_session_httponly`).
   - Retains the existing reflected XSS demonstration endpoint in `public/status.php?code=...`.

2. **Attacker Dashboard & Telemetry Collector (Python Standard Library on Ports 8000 & 8888):**
   - **Static SOC Dashboard (Port 8000):** Served via `python3 -m http.server 8000 --directory attacker/dashboard --bind 0.0.0.0`. Features a dark Security Operations Center (SOC) theme, real-time metrics, interactive event inspection, user tracking, and an activity log.
   - **Minimal Event Collector (Port 8888):** Implemented in `attacker/collector.py` using Python's built-in `http.server`, `sqlite3`, and `json`. Persists simulated telemetry into SQLite (`attacker/attacker_sim.db`).
   - **Zero third-party dependencies:** No Flask, Django, Node.js, or external cloud APIs.

```
                      +-------------------------------------------------------+
                      |               LOCAL LAN ENVIRONMENT                   |
                      +-------------------------------------------------------+
                                                 |
         +---------------------------------------+---------------------------------------+
         |                                                                               |
         v                                                                               v
+-------------------------------+                                       +-------------------------------+
|    Victim Lab Application     |                                       |   Attacker Simulation Suite   |
|   (PHP Apache on Port 8080)   |                                       |       (Python Standard Lib)   |
+-------------------------------+                                       +-------------------------------+
| • Existing lab untouched      |                                       | • Static Dashboard (Port 8000)|
| • status.php reflected XSS    |                                       |   python -m http.server 8000  |
| • Lab Simulation Hub:         |         LAN HTTP POST                 |                               |
|   public/simulation.php       | ------------------------------------> | • Collector Daemon (Port 8888)|
| • Synthetic dummy tokens only |    (JSON payload with synthetic data) |   Minimal Python HTTP server  |
| • Interactive comparison:     |                                       |                               |
|   - JS-Accessible Cookie      |                                       | • SQLite Database:            |
|   - HttpOnly Protected        |                                       |   attacker/attacker_sim.db    |
|   - Secure & SameSite flags   |                                       |                               |
+-------------------------------+                                       +-------------------------------+
```

---

## 2. Directory Structure

```
tp-http/
├── README.md                      # Complete documentation & LAN guide
├── docker-compose.yml             # Docker services (PHP/Apache, Nginx Site-B, MySQL, phpMyAdmin)
├── start_simulation.sh            # One-click startup script for Collector & Dashboard
├── stop_simulation.sh             # Shutdown script for simulation services
├── payload.txt                    # Reference XSS payloads
├── Q&A_tp1.md & Q&A_tp2.md        # Lab answers and theory
├── attacker/                      # Dedicated Attacker Simulation Application
│   ├── collector.py               # Minimal Python standard-library collector & REST API (Port 8888)
│   ├── attacker_sim.db            # SQLite database for events, users, sessions, and audit logs
│   ├── test_simulation.py         # Automated functional and persistence test suite
│   └── dashboard/                 # Static Frontend Dashboard (Port 8000)
│       ├── index.html             # Responsive Dark SOC interface
│       ├── style.css              # Cyber-themed CSS stylesheet
│       └── app.js                 # Real-time event polling, search, filters & modal inspector
└── public/                        # PHP Application Root (Port 8080)
    ├── simulation.php             # Educational cookie comparison & simulation trigger page
    ├── status.php                 # Reflected XSS vulnerability endpoint
    ├── login.php                  # Authentication handler (session_regenerate_id)
    ├── profile.php                # Protected user profile
    ├── cookie.php                 # Non-HttpOnly cookie test
    ├── cookie-httponly.php        # HttpOnly cookie test
    ├── footer.php                 # Shared navigation footer
    └── ...
```

---

## 3. Database Schema

The SQLite database (`attacker/attacker_sim.db`) includes five relational tables:

1. `test_users`: Dummy test accounts (`usr_alice_std`, `usr_bob_admin`, `usr_charlie_guest`).
2. `simulated_sessions`: Metadata on synthetic session tokens, cookie names, and flags (`is_httponly`, `is_secure`, `samesite`).
3. `payloads`: Registered educational XSS payloads (`PL-XSS-FETCH-01`, `PL-HTTPONLY-PROBE-03`, `PL-IMG-BEACON-02`).
4. `simulated_events`: Captured event records containing client IP, User-Agent, parsed Browser/OS, synthetic token, defense status, and timestamps.
5. `activity_logs`: Chronological audit log with severity indicators (`SIMULATION_ALERT`, `DEFENSE_SUCCESS`, `INFO`).

---

## 4. Quick Start Instructions

### Step 1: Start the Dockerized Lab Application
If not already running:
```bash
docker compose up -d
```
The PHP lab application is accessible at `http://localhost:8080`.

### Step 2: Start the Attacker Simulation Services
In the project root, execute the startup script:
```bash
./start_simulation.sh
```
This automatically starts:
- The **Python Event Collector** on `http://0.0.0.0:8888`
- The **Static SOC Dashboard** on `http://0.0.0.0:8000`

### Step 3: Access the Interfaces
- **Attacker Dashboard:** `http://localhost:8000`
- **Victim Lab Simulation:** `http://localhost:8080/simulation.php`

To shut down the simulation at any time:
```bash
./stop_simulation.sh
```

---

## 5. LAN Testing Procedure (Multi-Device Setup)

The system is configured to bind to `0.0.0.0`, allowing any authorized device (laptop, tablet, phone, or VM) on the same local Wi-Fi / LAN network to interact with both applications.

### 1. Identify Host LAN IP
Run:
```bash
ifconfig | grep "inet " | grep -v 127.0.0.1
# Example output: inet 192.168.1.3 netmask 0xffffff00 broadcast 192.168.1.255
```
In this example, the host machine IP is `192.168.1.3`.

### 2. Connect from a Second LAN Device
On the second device, open a web browser:
1. Open the **Attacker Dashboard**:
   ```
   http://192.168.1.3:8000
   ```
2. Open the **Victim Simulation Page**:
   ```
   http://192.168.1.3:8080/simulation.php
   ```
3. On the simulation page, verify the **Collector Endpoint** is set to `http://192.168.1.3:8888`.

---

## 6. Educational Scenarios & Verification

### Scenario A: Non-HttpOnly Session Token Exposure
1. On `simulation.php`, click **"Initialize / Reset Synthetic Test Cookies"**.
2. Notice the two cookies created:
   - `sim_session_unprotected` (`HttpOnly: false`)
   - `sim_session_httponly` (`HttpOnly: true`)
3. Look at the **Live Browser JavaScript Inspection** box:
   - Notice that `document.cookie` shows `sim_session_unprotected`, but `sim_session_httponly` is missing!
4. Click **"Test Scenario A: Simulated Non-HttpOnly Interception"**:
   - The client-side JavaScript reads `document.cookie`, extracts the synthetic token, and POSTs the telemetry to the collector.
5. Switch to the **Attacker Dashboard** (`http://localhost:8000` or `http://192.168.1.3:8000`):
   - A new event appears highlighted in **Red** (`[EXFILTRATED (NO HTTPONLY)]`).
   - Click **"Details"** / **"Inspect"** to review the captured metadata (Source IP, User-Agent, Synthetic Token).

### Scenario B: HttpOnly Cookie Defense in Action
1. On `simulation.php`, click **"Test Scenario B: Simulated HttpOnly Defense Verification"**.
2. The payload searches for `sim_session_httponly` inside `document.cookie`.
3. Because the browser enforces the `HttpOnly` flag:
   - `document.cookie` cannot access the token.
   - The probe detects that the token was blocked by the browser defense.
   - A telemetry event is sent reporting `is_httponly_blocked = 1`.
4. Switch to the **Attacker Dashboard**:
   - A new event appears in **Green** (`[HTTPONLY BLOCKED]`).
   - Click **"Details"** to view the defense analysis explaining why the browser blocked JavaScript access.

### Scenario C: Reflected XSS Flow via `status.php`
1. On `simulation.php`, scroll to **Section 3: End-to-End Reflected XSS Vector Demonstration**.
2. Click **"Execute XSS Simulation via status.php"**.
3. The browser navigates to `status.php?code=<script>...</script>`.
4. Because `status.php` unescapedly reflects `$_GET['code']`, the script runs within the domain origin, extracts the accessible synthetic token, sends it to the collector, and triggers a confirmation alert.
5. Refresh the **Attacker Dashboard** to observe the event captured via payload `PL-XSS-STATUS-PHP`.

---

## 7. Security & Non-Replay Verification

1. **Synthetic Tokens Only:** The tokens exchanged (`SYNTH-TOK-ALICE-98A7B6`) are artificial labels and cannot authenticate against `profile.php` or any endpoint.
2. **Server-Side PHP Session Security:**
   - In `login.php`, the real session cookie `PHPSESSID` is created with:
     ```php
     session_set_cookie_params([
         "httponly" => true,
         "samesite" => "Lax"
     ]);
     ```
   - In addition, `session_regenerate_id(true)` is invoked upon login to prevent session fixation.
3. **Collector Isolation:** The collector only stores received strings in SQLite; it possesses no credentials, cannot initiate requests to the PHP application, and has no session replay capability.
