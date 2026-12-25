<?php
$logDirectory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) .
    DIRECTORY_SEPARATOR . 'ddpp-diagnostics-test-' . bin2hex(random_bytes(6));
putenv('DDPP_LOG_DIR=' . $logDirectory);

require_once __DIR__ . '/../front/php_diagnostics.php';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/async/ServerAction?ticket=do-not-log-this';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['CONTENT_TYPE'] = 'application/x-www-form-urlencoded';

$requestId = ddpp_diagnostics_start('diagnostics_test');
ddpp_diagnostics_log('diagnostics_test.sanitization', array(
    'safe_value' => 'visible',
    'ticket' => 'do-not-log-this-ticket',
    'password' => 'do-not-log-this-password',
    'cookie' => 'do-not-log-this-cookie'
));

$logFile = $logDirectory . DIRECTORY_SEPARATOR . 'php-diagnostics.log';
if (!is_file($logFile)) {
    fwrite(STDERR, "FAIL: diagnostics log file was not created." . PHP_EOL);
    exit(1);
}

$contents = file_get_contents($logFile);
if (
    $contents === false ||
    strpos($contents, 'diagnostics_test.sanitization') === false ||
    strpos($contents, $requestId) === false ||
    strpos($contents, 'visible') === false ||
    strpos($contents, 'do-not-log-this') !== false ||
    strpos($contents, '/async/ServerAction?') !== false
) {
    fwrite(STDERR, "FAIL: diagnostics log contents or secret redaction is incorrect." . PHP_EOL);
    exit(1);
}

$lines = array_filter(explode(PHP_EOL, trim($contents)));
foreach ($lines as $line) {
    $record = json_decode($line, true);
    if (!is_array($record) || empty($record['time_utc']) || empty($record['request_id'])) {
        fwrite(STDERR, "FAIL: diagnostics log line is not valid structured JSON." . PHP_EOL);
        exit(1);
    }
}

@unlink($logFile);
@rmdir($logDirectory);

echo "PHP diagnostics tests passed." . PHP_EOL;
