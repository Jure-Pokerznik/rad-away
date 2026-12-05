<?php
require_once __DIR__ . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

$output = '';
$selected_label = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['script'])) {
    $requested = basename((string)$_POST['script']);

    foreach ($scripts as $label => $allowed_script) {
        $enabled = $script_status[$label] ?? true;
        if ($enabled && $allowed_script === $requested) {
            $selected_label = $label;
            $script_path = realpath($script_directory . '/' . $allowed_script);
            $real_script_dir = realpath($script_directory);

            if ($script_path && $real_script_dir && strpos($script_path, $real_script_dir . DIRECTORY_SEPARATOR) === 0 && is_file($script_path)) {
                if (DEMO_MODE) {
                    $cmd = sprintf(
                        'bash %s %s 2>&1',
                        escapeshellarg($script_path),
                        escapeshellarg($demo_log_file)
                    );
                } else {
                    $cmd = sprintf(
                        'ssh -i %s -o UserKnownHostsFile=%s -o BatchMode=yes -o ConnectTimeout=5 -o LogLevel=QUIET %s@%s %s 2>&1',
                        escapeshellarg($private_key_path),
                        escapeshellarg($known_hosts_path),
                        escapeshellarg($remote_user),
                        escapeshellarg($remote_host),
                        escapeshellarg($script_path)
                    );
                }
                $output = (string)shell_exec($cmd);
            } else {
                $output = "Error: Script not found or outside allowed directory.";
            }
            break;
        }
    }

    if ($selected_label === '') {
        $output = "Error: Script is disabled or not allowlisted.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Outage Viewer — Demo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@300;400;500;700&display=swap');

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'JetBrains Mono', 'Courier New', monospace;
            background: #0a0a0a;
            color: #00ff41;
            min-height: 100vh;
            background-image:
                radial-gradient(circle at 20% 50%, rgba(0, 255, 65, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 255, 65, 0.05) 0%, transparent 50%),
                linear-gradient(180deg, #0a0a0a 0%, #111111 100%);
            display: flex;
            flex-direction: column;
        }

        .container { max-width: 1200px; width: 100%; margin: 0 auto; padding: 20px; flex: 1; }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 25px;
            background: rgba(0, 0, 0, 0.85);
            border: 2px solid #00ff41;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 255, 65, 0.25);
        }

        .header h1 { font-size: 1.5em; letter-spacing: 2px; margin-bottom: 8px; }
        .subtitle { color: #9aa59c; font-size: 0.9em; }
        .mode-badge {
            display: inline-block;
            margin-top: 10px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 0.8em;
            border: 1px solid #ff9800;
            color: #ff9800;
            background: rgba(255, 152, 0, 0.08);
        }

        .control-panel {
            background: rgba(0, 0, 0, 0.9);
            border: 1px solid #333;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .panel-title {
            color: #00ff41;
            font-size: 1.2em;
            margin-bottom: 18px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .button-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 15px;
        }

        .action-button {
            background: linear-gradient(135deg, #1a1a1a, #2a2a2a);
            color: #00ff41;
            border: 2px solid #333;
            padding: 18px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.95em;
            cursor: pointer;
            border-radius: 8px;
            transition: all 0.2s ease;
            text-align: left;
        }

        .action-button:hover:not(:disabled) {
            border-color: #00ff41;
            color: #ffffff;
            box-shadow: 0 0 15px rgba(0, 255, 65, 0.35);
            transform: translateY(-2px);
        }

        .action-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .output-section {
            background: #000000;
            border: 1px solid #333;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 25px;
        }

        .output-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: #111;
            border-bottom: 1px solid #222;
        }

        .toolbar-group { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }

        .search-input {
            background: #000;
            color: #00ff41;
            border: 1px solid #00ff41;
            outline: none;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.95em;
            padding: 6px 10px;
            border-radius: 5px;
            min-width: 200px;
        }

        .utility-button {
            background: #222;
            color: #00ff41;
            border: 1px solid #00ff41;
            border-radius: 5px;
            padding: 6px 12px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9em;
            cursor: pointer;
        }

        .utility-button:hover { background: #2d2d2d; color: #fff; }

        .user-counter { color: #00ff41; font-size: 0.95em; }

        .output-content {
            background: #000000;
            color: #00ff41;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.9em;
            line-height: 1.5;
            padding: 20px;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 500px;
            overflow-y: auto;
        }

        .footer {
            margin-top: auto;
            background: rgba(0, 0, 0, 0.9);
            border: 1px solid #333;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            color: #777;
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-terminal"></i> Session Outage Viewer</h1>
            <p class="subtitle">Correlates session start/stop events, filters live output, and extracts matched usernames.</p>
            <span class="mode-badge"><?php echo DEMO_MODE ? 'DEMO MODE (Synthetic Log Fixture)' : 'LIVE SSH MODE'; ?></span>
        </div>

        <div class="control-panel">
            <div class="panel-title"><i class="fas fa-sliders-h"></i> Actions</div>
            <form method="post">
                <div class="button-grid">
                    <?php foreach ($scripts as $label => $script): ?>
                        <?php $enabled = $script_status[$label] ?? true; ?>
                        <button type="submit" name="script" value="<?php echo htmlspecialchars($script, ENT_QUOTES, 'UTF-8'); ?>" class="action-button" <?php echo !$enabled ? 'disabled' : ''; ?>>
                            <i class="fas fa-play"></i> <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </form>
        </div>

        <div class="output-section" id="outputSection" style="<?php echo $output !== '' ? '' : 'display: none;'; ?>">
            <div class="output-header">
                <div class="toolbar-group">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Filter output..." class="search-input" />
                    <button type="button" id="copyUsersBtn" class="utility-button">
                        <i class="fas fa-copy"></i> Copy users
                    </button>
                </div>
                <div class="user-counter">
                    <i class="fas fa-users"></i> Matched users: <span id="userCount">0</span>
                </div>
            </div>
            <div class="output-content" id="outputText" data-original-output="<?php echo htmlspecialchars($output, ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>

        <div class="footer">
            Sanitized portfolio demo using synthetic sample logs.
        </div>
    </div>

    <script>
        const pre = document.getElementById('outputText');
        const searchInput = document.getElementById('searchInput');
        const copyUsersBtn = document.getElementById('copyUsersBtn');

        function updateUserCount(text) {
            const countSpan = document.getElementById('userCount');
            if (!countSpan) return;
            const matches = [...text.matchAll(/user:\s*([^\s|]+)/gi)];
            countSpan.innerText = matches.length;
        }

        function filterOutput() {
            const query = searchInput.value.toLowerCase();
            const original = pre.getAttribute('data-original-output') || '';
            const lines = original.split('\n').filter(l => l.trim().length > 0);
            const filtered = query
                ? lines.filter(line => line.toLowerCase().includes(query))
                : lines;
            const rendered = filtered.length ? filtered.join('\n') : 'No matching lines found';
            pre.innerText = rendered;
            updateUserCount(filtered.join('\n'));
        }

        searchInput.addEventListener('input', filterOutput);

        copyUsersBtn.addEventListener('click', function () {
            const matches = [...pre.innerText.matchAll(/user:\s*([^\s|]+)/gi)];
            const users = [...new Set(matches.map(m => m[1].trim()))];
            if (!users.length) {
                alert('No users found in current output.');
                return;
            }
            const payload = users.join('\n');
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(payload).then(() => {
                    copyUsersBtn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                    setTimeout(() => { copyUsersBtn.innerHTML = '<i class="fas fa-copy"></i> Copy users'; }, 1500);
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = payload;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                copyUsersBtn.innerHTML = '<i class="fas fa-check"></i> Copied!';
                setTimeout(() => { copyUsersBtn.innerHTML = '<i class="fas fa-copy"></i> Copy users'; }, 1500);
            }
        });

        const initialOutput = <?php echo json_encode($output); ?>;
        if (initialOutput) {
            document.getElementById('outputSection').style.display = 'block';
            pre.innerText = initialOutput;
            updateUserCount(initialOutput);
        }

        document.addEventListener('keydown', function (e) {
            if (e.ctrlKey && (e.key === 'f' || e.key === 'F')) {
                searchInput.focus();
                searchInput.select();
                e.preventDefault();
            }
        });
    </script>
</body>
</html>