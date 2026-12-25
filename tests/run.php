<?php
/**
 * Run every test:  php tests/run.php
 *
 * Creates a separate database, tourride_test, and deletes it at the end.
 * The real database is never opened. No test framework is used.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/test_database.php';
require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/database.php';

// Expected failures are logged by the application. Keep them out of the results.
ini_set('error_log', sys_get_temp_dir() . '/tourride-test.log');
ini_set('session.save_path', sys_get_temp_dir());
session_start();

$root = new PDO('mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$root->exec('DROP DATABASE IF EXISTS ' . DB_NAME);
$root->exec('CREATE DATABASE ' . DB_NAME . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
foreach (preg_split('/;\s*(?:\R|$)/', (string) file_get_contents(__DIR__ . '/../database/schema.sql')) as $sql) {
    if (trim($sql) !== '') {
        getDB()->exec($sql);
    }
}

foreach (['Booking', 'Rate', 'User', 'MaintenanceRecord'] as $model) {
    require_once __DIR__ . "/../src/models/$model.php";
}
require_once __DIR__ . '/../src/helpers/payhere.php';
require_once __DIR__ . '/support.php';

// Start a web server that also uses the test database.
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$log = ['file', sys_get_temp_dir() . '/tourride-test-server.log', 'w'];
$server = proc_open(
    [PHP_BINARY, '-d', 'auto_prepend_file=' . __DIR__ . '/test_database.php', '-S', $address, '-t', dirname(__DIR__, 2)],
    [1 => $log, 2 => $log],
    $pipes
);
Browser::$base = 'http://' . $address . BASE_URL;
for ($i = 0; $i < 50 && !@fsockopen(...explode(':', $address)); $i++) {
    usleep(100000);
}

$area = '';
$results = [];
$record = static function (string $kind, string $name, string $detail = '') use (&$area, &$results): void {
    $results[$area][$kind] = ($results[$area][$kind] ?? 0) + 1;
    echo sprintf('  %-6s %s', $kind, $name) . PHP_EOL . ($detail === '' ? '' : "         $detail" . PHP_EOL);
};
function area(string $name): void
{
    $GLOBALS['area'] = $name;
    echo PHP_EOL . $name . PHP_EOL;
}
function test(string $name, callable $body): void
{
    try {
        $body();
        $GLOBALS['record']('PASS', $name);
    } catch (SkipTest $e) {
        $GLOBALS['record']('SKIP', $name, $e->getMessage());
    } catch (Throwable $e) {
        $GLOBALS['record']('FAIL', $name, $e->getMessage());
    }
}

try {
    foreach (glob(__DIR__ . '/cases/*.php') as $file) {
        require $file;
    }
} finally {
    proc_terminate($server);
    $root->exec('DROP DATABASE IF EXISTS ' . DB_NAME);
    session_destroy();
}

$total = ['PASS' => 0, 'FAIL' => 0, 'SKIP' => 0];
echo PHP_EOL . sprintf('%-26s %6s %6s %7s', 'Area', 'Passed', 'Failed', 'Skipped') . PHP_EOL;
foreach ($results as $name => $counts) {
    $counts += array_fill_keys(array_keys($total), 0);
    echo sprintf('%-26s %6d %6d %7d', $name, $counts['PASS'], $counts['FAIL'], $counts['SKIP']) . PHP_EOL;
    foreach ($total as $kind => $_) {
        $total[$kind] += $counts[$kind];
    }
}
echo sprintf('%-26s %6d %6d %7d', 'Total', ...array_values($total)) . PHP_EOL;
exit($total['FAIL'] > 0 ? 1 : 0);
