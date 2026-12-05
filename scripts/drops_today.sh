#!/usr/bin/env bash
set -u

LOG_FILE="${1:-examples/sample.log}"
[[ -f "$LOG_FILE" ]] || { echo "Log file not found: $LOG_FILE" >&2; exit 1; }

awk '
/Acct-Status-Type="?(Stop)"?/ && /Ascend-Disconnect-Cause="?(Lost-Carrier)"?/ {
    ts = ""
    if (match($0, /[A-Z][a-z]{2}[[:space:]]+[0-9]{1,2}[[:space:]]+[0-9]{2}:[0-9]{2}:[0-9]{2}/, t)) {
        ts = t[0]
    }
    user = ""
    if (match($0, /User-Name="?([^";[:space:]]+)"?/, u)) {
        user = u[1]
    }
    port = "n/a"
    if (match($0, /Calling-Station-Id="([^"]+)"/, cq)) {
        port = cq[1]
    } else if (match($0, /Calling-Station-Id=([^;[:space:]]+)/, cu)) {
        port = cu[1]
    }
    if (user != "") {
        printf "%s | user: %s | port: %s\n", ts, user, port
    }
}
' "$LOG_FILE"