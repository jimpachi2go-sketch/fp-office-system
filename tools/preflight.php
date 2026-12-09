<?php
declare(strict_types=1);

/**
 * CLI-only deployment preflight. Run from any working directory:
 * php /path/to/project/tools/preflight.php
 * This script never prints configuration values or customer data.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$checks = [];
$checks[] = ['PHP >= 8.2', PHP_VERSION_ID >= 80200, PHP_VERSION];
$checks[] = ['PDO extension', extension_loaded('pdo'), extension_loaded('pdo') ? 'loaded' : 'missing'];
$checks[] = ['PDO SQLite driver', in_array('sqlite', PDO::getAvailableDrivers(), true), implode(',', PDO::getAvailableDrivers()) ?: 'no PDO drivers'];
$checks[] = ['SQLite3 extension', extension_loaded('sqlite3'), extension_loaded('sqlite3') ? 'loaded' : 'missing'];
$checks[] = ['mbstring extension', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'loaded' : 'missing'];

$configPath = $root . '/config.php';
$configOk = false;
$configDetail = 'missing';
if (is_file($configPath) && is_readable($configPath)) {
    try {
        $config = require $configPath;
        $configOk = is_array($config);
        $configDetail = $configOk ? 'present; values hidden' : 'must return an array';
        unset($config);
    } catch (Throwable $e) {
        $configDetail = 'cannot be loaded; details hidden';
    }
}
$checks[] = ['Local config.php', $configOk, $configDetail];

$dataPath = $root . '/data';
$checks[] = ['data/ directory', is_dir($dataPath), is_dir($dataPath) ? 'present' : 'missing'];
$checks[] = ['data/ writable', is_dir($dataPath) && is_writable($dataPath), is_dir($dataPath) && is_writable($dataPath) ? 'writable' : 'not writable'];
$dataHtaccess = $dataPath . '/.htaccess';
$dataProtection = is_file($dataHtaccess) && str_contains((string) @file_get_contents($dataHtaccess), 'Require all denied');
$checks[] = ['data/.htaccess protection', $dataProtection, $dataProtection ? 'deny rule found' : 'deny rule missing'];
$checks[] = ['HTTPS reminder', true, 'Confirm HTTPS is enabled at the hosting provider before production use'];
$checks[] = ['setup.php reminder', true, is_file($root . '/setup.php') ? 'restrict or remove after initial administrator setup' : 'not present'];

$failed = 0;
echo "FP Office deployment preflight\n";
echo str_repeat('-', 72) . "\n";
foreach ($checks as [$name, $ok, $detail]) {
    printf("[%s] %-30s %s\n", $ok ? 'PASS' : 'FAIL', $name, $detail);
    if (!$ok) {
        $failed++;
    }
}
echo str_repeat('-', 72) . "\n";
printf("%d checks failed.\n", $failed);
exit($failed === 0 ? 0 : 1);
