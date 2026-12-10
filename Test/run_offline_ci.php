<?php
/**
 * Offline CI runner for GitHub Actions (no CMSMS bootstrap or secrets).
 * Run from repo root: php Test/run_offline_ci.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$testDir = $root . '/Test';
$pattern = $testDir . '/test_*.php';
$files = glob($pattern);
if ($files === false || $files === []) {
    fwrite(STDERR, "No offline tests matched {$pattern}\n");
    exit(1);
}
sort($files);

$failures = 0;
foreach ($files as $path) {
    $name = basename($path);
    echo "=== {$name} ===" . PHP_EOL;
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path);
    passthru($cmd, $code);
    if ($code !== 0) {
        $failures++;
        fwrite(STDERR, "FAILED: {$name} (exit {$code})\n");
    }
}

if ($failures > 0) {
    fwrite(STDERR, "Offline CI: {$failures} test file(s) failed.\n");
    exit(1);
}

echo 'Offline CI: all test files passed.' . PHP_EOL;
exit(0);