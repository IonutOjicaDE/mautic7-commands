<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
if (($_SERVER['MAUTIC_COMMANDS_USER'] ?? '') !== 'commands') {
    http_response_code(403);
    exit('Access denied.');
}

$operations = [
    'list' => 'List Mautic console commands',
    'clear-cache' => 'Clear cache',
    'segments' => 'Update segments',
    'campaigns-rebuild' => 'Rebuild campaigns',
    'campaigns-trigger' => 'Trigger campaign actions',
    'broadcasts' => 'Process scheduled broadcasts',
    'messages' => 'Process scheduled marketing messages',
    'reports' => 'Process scheduled reports',
    'webhooks' => 'Process queued webhooks',
    'plugins' => 'Reload plugins',
    'imports' => 'Process contact imports',
    'cleanup-preview' => 'Preview cleanup of data older than 180 days',
    'iplookup' => 'Update IP lookup data',
    'migrations' => 'Show database migration status',
    'schema' => 'Validate database schema',
];

session_name('MauticCommands');
session_start([
    'use_strict_mode' => true,
    'cookie_secure' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
    'cookie_path' => '/commands.php',
]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['csrf'];
session_write_close();

$output = null;
$title = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['operation'] ?? null;
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($csrf, $token)) {
        http_response_code(403);
        exit('Invalid request token.');
    }
    if (!is_string($action) || !isset($operations[$action])) {
        http_response_code(400);
        exit('Unknown operation.');
    }
    $title = $operations[$action];
    $process = proc_open(
        ['/usr/local/lib/mautic-installer/commands.sh', $action],
        [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
        $pipes
    );
    if ($process === false) {
        http_response_code(500);
        $output = 'Could not start the operation.';
    } else {
        $output = '';
        $truncated = false;
        while (($chunk = fread($pipes[1], 8192)) !== false && $chunk !== '') {
            $remaining = 65536 - strlen($output);
            $output .= substr($chunk, 0, $remaining);
            $truncated = $truncated || strlen($chunk) > $remaining;
        }
        fclose($pipes[1]);
        $exitCode = proc_close($process);
        if ($truncated) {
            $output .= "\n[Output truncated]";
        }
        $output = "Exit code: $exitCode\n\n$output";
    }
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mautic Commands</title>
  <style>
    body { font: 1rem system-ui, sans-serif; color: #172234; background: #f5f7fb; margin: 0; }
    main { max-width: 62rem; margin: 2rem auto; padding: 0 1rem; }
    form { display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: .75rem; }
    button, pre { background: white; border: 1px solid #cbd4e4; border-radius: .5rem; padding: .8rem; }
    button { font: inherit; color: #174593; cursor: pointer; text-align: left; }
    button:hover, button:focus-visible { border-color: #174593; }
    pre { white-space: pre-wrap; overflow-wrap: anywhere; }
  </style>
</head>
<body>
<main>
  <h1>Mautic Commands</h1>
  <?php if ($output !== null): ?>
    <h2><?= h($title) ?></h2>
    <pre><?= h($output) ?></pre>
  <?php endif; ?>
  <form method="post" action="/commands.php">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <?php foreach ($operations as $id => $label): ?>
      <button type="submit" name="operation" value="<?= h($id) ?>"><?= h($label) ?></button>
    <?php endforeach; ?>
  </form>
</main>
</body>
</html>
