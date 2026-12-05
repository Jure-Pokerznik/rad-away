# Rad-Away - Session Outage & Drop Viewer (DEMO)

A lightweight web UI and CLI log-parsing toolkit for inspecting session `Start` / `Stop` (`Lost-Carrier`) events, correlating unrecovered drops, filtering output in real time, and copying matched usernames.

> **Production Context:** This repository is a sanitized, standalone **demo** built around synthetic sample data (`examples/sample.log`). A full production version runs directly on RADIUS log infrastructure to parse live accounting logs, normalize site/port identifiers, detect burst drops across sliding time windows, and surface actionable session states—all generalized and sanitized here without exposing internal hosts, paths, IPs, or operational data.

## What This Demo Does

- **Session Extraction (`scripts/drops_today.sh`, `scripts/starts_today.sh`):** Parses session log lines with `awk` to extract timestamps, `User-Name` values, and port/station identifiers (`Calling-Station-Id`) across both quoted (`key="value"`) and unquoted (`key=value`) formats.
- **Down/Up Correlation (`scripts/unrecovered_sessions.sh`):** Compares `Stop` (`Lost-Carrier`) events against subsequent `Start` events for the same user and port/station, filtering out sessions that have already recovered.
- **Web Interface (`index.php` + `config.php`):** Provides action buttons for allowlisted scripts, a live text filter (`Ctrl+F` to focus), an automatic matched-user counter, and one-click clipboard copy for extracted usernames.
- **Demo & Live Execution Modes:** Defaults to `DEMO_MODE = true` to run locally against `examples/sample.log`, while keeping a configurable SSH execution path (`DEMO_MODE = false`) for remote log hosts.

## Project Structure

```text
.
├── config.php                     # Demo/SSH toggle, paths, and script allowlist
├── index.php                      # Web UI, live filter, counter, and clipboard copy
├── examples/
│   └── sample.log                 # Synthetic session log fixture
└── scripts/
    ├── drops_today.sh             # Extracts Lost-Carrier stop events
    ├── starts_today.sh            # Extracts session start events
    └── unrecovered_sessions.sh    # Correlates drops against later starts
```

## What You Have to Run (Setup, Verification & Server)

### 1. Install `php-cli` (Ubuntu / WSL)
If PHP is not installed yet:

```bash
sudo apt update && sudo apt install -y php-cli
php -v
```

### 2. Fix Line Endings (`LF`) and Executable Permissions
If files were edited on Windows before running in WSL or Linux, strip Windows `\r` line endings and mark scripts executable:

```bash
find . -maxdepth 3 -name 'sed??????' -delete 2>/dev/null || true

strip_crlf() {
  local f="$1"
  local tmp
  tmp="$(mktemp)"
  tr -d '\r' < "$f" > "$tmp" && cat "$tmp" > "$f"
  rm -f "$tmp"
}

while IFS= read -r -d '' file; do
  strip_crlf "$file"
done < <(find . -type f \( \
  -name "*.sh" -o \
  -name "*.php" -o \
  -name "*.js" -o \
  -name "*.css" -o \
  -name "*.html" -o \
  -name "*.json" -o \
  -name "*.md" -o \
  -name "*.txt" -o \
  -name "*.conf" -o \
  -name "*.log" -o \
  -name ".gitattributes" -o \
  -name ".gitignore" \
\) -print0)

chmod +x scripts/*.sh
```

### 3. Run Syntax & CLI Checks
Verify script syntax, PHP syntax, and log correlation output directly from the terminal:

```bash
bash -n scripts/*.sh
php -l index.php config.php
./scripts/drops_today.sh examples/sample.log
./scripts/starts_today.sh examples/sample.log
./scripts/unrecovered_sessions.sh examples/sample.log
```

### 4. Start the Local Web Demo
From the project root directory, start PHP's built-in development server:

```bash
php -S 127.0.0.1:8080
```

Then open `http://127.0.0.1:8080` in your browser, click any action button, type in the search box to filter output, check the matched user count, and click **Copy users**.

## Security & Configuration Notes

- **Script Allowlisting:** `index.php` only executes scripts explicitly listed and enabled in `$scripts` and `$script_status` inside `config.php`.
- **Sanitized Data:** All hostnames, IP addresses, usernames, port strings, and log entries in this repository are synthetic examples.

## Project Scope
This is a sanitized demo refactored from early session-correlation scripts originally developed for real-world telecom operations. It uses synthetic sample data for local testing and omits environment-specific paths, credentials, and production features.