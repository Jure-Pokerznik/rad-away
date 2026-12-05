<?php
// Demo mode reads local synthetic fixtures without SSH
define('DEMO_MODE', true);

$base_dir = __DIR__;
$demo_log_file = $base_dir . '/examples/sample.log';
$script_directory = $base_dir . '/scripts';

// Remote SSH settings (used only when DEMO_MODE is false)
$remote_user = 'ops_runner';
$remote_host = '192.0.2.10';
$private_key_path = '/home/ops_runner/.ssh/id_ed25519'; //or whatever ssh you are using; use  if DEMO_MODE = false
$known_hosts_path = '/home/ops_runner/.ssh/known_hosts'; //if using known hosts; use  if DEMO_MODE = false

// Allowlisted scripts: Label => script filename
$scripts = [
    'Dropped Sessions (Lost-Carrier)' => 'drops_today.sh',
    'Started Sessions (Start)'        => 'starts_today.sh',
    'Unrecovered Drops (Down/Up)'     => 'unrecovered_sessions.sh', //users that dropped but didn't come back up yet today
];

$script_status = [
    'Dropped Sessions (Lost-Carrier)' => true,
    'Started Sessions (Start)'        => true,
    'Unrecovered Drops (Down/Up)'     => true,
];