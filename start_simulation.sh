#!/usr/bin/env bash
# ==============================================================================
# Start Script: Session Hijacking Simulation & Attacker Dashboard
# ==============================================================================

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
ATTACKER_DIR="$PROJECT_DIR/attacker"
DASHBOARD_DIR="$ATTACKER_DIR/dashboard"

COLLECTOR_PORT=8888
DASHBOARD_PORT=8000

# 1. Detect LAN IP
LAN_IP=$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || ifconfig | grep "inet " | grep -v 127.0.0.1 | awk '{print $2}' | head -n 1)
if [ -z "$LAN_IP" ]; then
    LAN_IP="127.0.0.1"
fi

echo "=================================================================="
echo " Starting Session Hijacking Simulation Environment"
echo " Host Local LAN IP: $LAN_IP"
echo "=================================================================="

# 2. Stop any previous instances on ports 8888 and 8000
echo "[*] Cleaning up any existing services on ports $COLLECTOR_PORT and $DASHBOARD_PORT..."
lsof -ti :$COLLECTOR_PORT | xargs kill -9 2>/dev/null || true
lsof -ti :$DASHBOARD_PORT | xargs kill -9 2>/dev/null || true
sleep 1

# 3. Start Collector Daemon (Port 8888)
echo "[*] Starting Python Event Collector on port $COLLECTOR_PORT..."
python3 -u "$ATTACKER_DIR/collector.py" > "$ATTACKER_DIR/collector.log" 2>&1 &
COLLECTOR_PID=$!
echo $COLLECTOR_PID > "$ATTACKER_DIR/collector.pid"

# 4. Start Static Dashboard HTTP Server (Port 8000)
echo "[*] Starting Static Dashboard HTTP Server on port $DASHBOARD_PORT..."
python3 -u -m http.server $DASHBOARD_PORT --directory "$DASHBOARD_DIR" --bind 0.0.0.0 > "$ATTACKER_DIR/dashboard.log" 2>&1 &
DASHBOARD_PID=$!
echo $DASHBOARD_PID > "$ATTACKER_DIR/dashboard.pid"

sleep 1

# 5. Display Access URLs
echo ""
echo "=================================================================="
echo " ✔ All Simulation Services are Running!"
echo "=================================================================="
echo " 📡 Attacker Dashboard (Port $DASHBOARD_PORT):"
echo "    Local:   http://localhost:$DASHBOARD_PORT"
echo "    LAN:     http://$LAN_IP:$DASHBOARD_PORT"
echo ""
echo " ⚙️  Event Collector API (Port $COLLECTOR_PORT):"
echo "    Local:   http://localhost:$COLLECTOR_PORT"
echo "    LAN:     http://$LAN_IP:$COLLECTOR_PORT"
echo ""
echo " 🎯 Victim Lab Simulation Page (Port 8080):"
echo "    Local:   http://localhost:8080/simulation.php"
echo "    LAN:     http://$LAN_IP:8080/simulation.php"
echo ""
echo " To stop services at any time, run: ./stop_simulation.sh"
echo " Logs are stored in: $ATTACKER_DIR/*.log"
echo "=================================================================="
