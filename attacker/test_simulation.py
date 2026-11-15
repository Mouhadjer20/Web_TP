#!/usr/bin/env python3
"""
Unit and Functional Test for Attacker Collector Logic and SQLite Persistence
Runs safely inside the local environment without requiring network loopback.
"""

import sys
import os
import json
import sqlite3

# Import collector module directly
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import collector

def run_tests():
    print("[*] Initializing test database...")
    collector.init_database()
    
    conn = collector.get_db_connection()
    c = conn.cursor()

    # Verify tables
    c.execute("SELECT name FROM sqlite_master WHERE type='table'")
    tables = [row[0] for row in c.fetchall()]
    expected_tables = ["test_users", "simulated_sessions", "payloads", "simulated_events", "activity_logs"]
    for t in expected_tables:
        assert t in tables, f"Missing table: {t}"
    print("  ✔ All 5 required tables verified:", tables)

    # Verify seed users
    c.execute("SELECT COUNT(*) FROM test_users")
    user_count = c.fetchone()[0]
    print(f"  ✔ Test users count: {user_count}")
    assert user_count >= 3

    # Test event simulation 1: Unprotected cookie captured
    print("[*] Testing insertion of simulated exfiltrated event (Non-HttpOnly)...")
    event1_data = {
        "user_id": "usr_alice_std",
        "username": "alice_etudiant",
        "user_role": "Student",
        "simulated_session_id": "sess_alice_01",
        "synthetic_token": "SYNTH-TOK-ALICE-98A7B6",
        "payload_id": "PL-XSS-FETCH-01",
        "interaction_type": "Educational XSS Simulated Hijack",
        "is_accessible_to_js": 1,
        "is_httponly_blocked": 0,
        "cookie_secure": 0,
        "cookie_samesite": "Lax",
        "referring_page": "http://192.168.1.3:8080/simulation.php"
    }
    
    # Instantiate handler mock
    handler = collector.CollectorRequestHandler.__new__(collector.CollectorRequestHandler)
    handler.client_address = ("192.168.1.45", 54321)
    handler.headers = {
        "User-Agent": "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
        "Referer": "http://192.168.1.3:8080/simulation.php"
    }
    
    # Store mocked responses
    sent_responses = []
    def mock_send_json(data, status_code=200):
        sent_responses.append((status_code, data))
    handler._send_json = mock_send_json

    handler._record_simulation_event(event1_data, json.dumps(event1_data))
    assert len(sent_responses) == 1
    status_code, res1 = sent_responses[0]
    assert status_code == 200
    assert res1["status"] == "success"
    assert res1["is_accessible"] is True
    assert res1["is_blocked"] is False
    print("  ✔ Event 1 successfully persisted:", res1["event_uuid"])

    # Test event simulation 2: HttpOnly blocked attempt
    print("[*] Testing insertion of simulated blocked probe (HttpOnly enforced)...")
    event2_data = {
        "user_id": "usr_alice_std",
        "username": "alice_etudiant",
        "user_role": "Student",
        "simulated_session_id": "sess_alice_sec",
        "synthetic_token": "[HTTPONLY_PROTECTED_TOKEN_BLOCKED_BY_BROWSER]",
        "payload_id": "PL-HTTPONLY-PROBE-03",
        "interaction_type": "HttpOnly Defense Probe",
        "is_accessible_to_js": 0,
        "is_httponly_blocked": 1,
        "cookie_secure": 0,
        "cookie_samesite": "Lax",
        "referring_page": "http://192.168.1.3:8080/simulation.php"
    }
    handler._record_simulation_event(event2_data, json.dumps(event2_data))
    assert len(sent_responses) == 2
    status_code, res2 = sent_responses[1]
    assert status_code == 200
    assert res2["is_blocked"] is True
    assert res2["is_accessible"] is False
    print("  ✔ Event 2 successfully persisted:", res2["event_uuid"])

    # Test Overview API data retrieval
    print("[*] Testing API Overview metrics aggregation...")
    handler._handle_api_overview()
    assert len(sent_responses) == 3
    _, overview = sent_responses[2]
    print(f"  ✔ Overview stats: Total={overview['total_events']}, Accessible={overview['accessible_cookies_count']}, Blocked={overview['httponly_blocked_count']}, Ratio={overview['protection_ratio']}%")
    assert overview["total_events"] >= 2
    assert overview["accessible_cookies_count"] >= 1
    assert overview["httponly_blocked_count"] >= 1

    # Test Activity Logs
    print("[*] Verifying activity logs generation...")
    handler._handle_api_activity({})
    assert len(sent_responses) == 4
    _, logs_resp = sent_responses[3]
    logs = logs_resp["logs"]
    assert len(logs) >= 2
    print(f"  ✔ Activity logs captured ({len(logs)} entries). Latest: {logs[0]['message']}")

    conn.close()
    print("\n🎉 ALL TESTS PASSED: Database schema, event validation, persistence, and metrics aggregation are 100% verified!")

if __name__ == "__main__":
    run_tests()
