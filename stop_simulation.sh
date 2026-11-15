#!/usr/bin/env bash
# ==============================================================================
# Stop Script: Session Hijacking Simulation & Attacker Dashboard
# ==============================================================================

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ATTACKER_DIR="$PROJECT_DIR/attacker"

COLLECTOR_PORT=8888
DASHBOARD_PORT=8000

echo "[*] Stopping Attacker Simulation Services..."

if [ -f "$ATTACKER_DIR/collector.pid" ]; then
    kill $(cat "$ATTACKER_DIR/collector.pid") 2>/dev/null || true
    rm -f "$ATTACKER_DIR/collector.pid"
fi

if [ -f "$ATTACKER_DIR/dashboard.pid" ]; then
    kill $(cat "$ATTACKER_DIR/dashboard.pid") 2>/dev/null || true
    rm -f "$ATTACKER_DIR/dashboard.pid"
fi

# Fallback cleanup by port
lsof -ti :$COLLECTOR_PORT | xargs kill -9 2>/dev/null || true
lsof -ti :$DASHBOARD_PORT | xargs kill -9 2>/dev/null || true

echo "✔ Simulation services stopped."
