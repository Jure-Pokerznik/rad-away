#!/usr/bin/env bash
set -u

LOG_FILE="${1:-examples/sample.log}"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
[[ -f "$LOG_FILE" ]] || { echo "Log file not found: $LOG_FILE" >&2; exit 1; }

TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

"$SCRIPT_DIR/starts_today.sh" "$LOG_FILE" > "$TMP_DIR/starts.txt"
"$SCRIPT_DIR/drops_today.sh" "$LOG_FILE" > "$TMP_DIR/drops.txt"

awk -F' \\| ' '
FNR == NR {
    # Track latest Start time per user + port
    key = $2 "|" $3
    if (!(key in last_start) || $1 > last_start[key]) {
        last_start[key] = $1
    }
    next
}
{
    key = $2 "|" $3
    if ((key in last_start) && last_start[key] > $1) {
        next
    }
    print $0
}
' "$TMP_DIR/starts.txt" "$TMP_DIR/drops.txt"