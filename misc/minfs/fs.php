<?php
/*
 * Минимальное Flash-хранилище Шарарама для DD++.
 * Старые плоские имена преобразуются в актуальную схему:
 * ab123456789.swf -> ab/123456789.swf
 */

$ddppDiagnosticsCandidates = array(
    __DIR__ . '/../../front/php_diagnostics.php',
    __DIR__ . '/../php_diagnostics.php'
);
foreach ($ddppDiagnosticsCandidates as $ddppDiagnosticsFile) {
    if (is_file($ddppDiagnosticsFile)) {
        require_once $ddppDiagnosticsFile;
        break;
    }
}
if (function_exists('ddpp_diagnostics_start')) {
    ddpp_diagnostics_start('minfs');
}

$upstreamBases = array(
    'https://www.shararam.ru/fs/',
    'http://www.shararam.ru/fs/'
);

function minfs_valid_name($filename)
{
    if (!is_string($filename) || $filename === '' || strlen($filename) > 512) {
        return false;
    }

    if (!preg_match('~\\A[A-Za-z0-9_.\\-/]+\\z~D', $filename)) {
        return false;
    }

    foreach (explode('/', $filename) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..' || strlen($segment) > 255) {
            return false;
        }
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, array('swf', 'png', 'jpg', 'jpeg'), true);
}

/**
 * New storage layout introduced in late 2025:
 * move the first two characters of a flat hashed filename into a directory.
 * Already partitioned paths are left untouched.
 */
function minfs_upstream_paths($filename)
{
    if (strpos($filename, '/') !== false) {
        return array($filename);
    }

    $stem = pathinfo($filename, PATHINFO_FILENAME);
    if (strlen($stem) < 3 || !preg_match('/\\A[A-Za-z0-9]+\\z/D', $stem)) {
        return array($filename);
    }

    $partitioned = substr($filename, 0, 2) . '/' . substr($filename, 2);
    return array($partitioned, $filename);
}

/**
 * Older URLs append a short cache/version token after '?'. 
 * It is not part of the filename, but forwarding this safe token preserves
 * compatibility with the older storage links.
 */
function minfs_legacy_query_suffix()
{
    foreach ($_GET as $key => $value) {
        if ($key !== 'filename' && $value === '' &&
            preg_match('/\\A[A-Za-z0-9]{4,16}\\z/D', (string)$key)) {
            return '?' . rawurlencode((string)$key);
        }
    }

    return '';
}

function minfs_content_type($filename)
{
    switch (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
        case 'swf':
            return 'application/x-shockwave-flash';
        case 'png':
            return 'image/png';
        case 'jpg':
        case 'jpeg':
            return 'image/jpeg';
        default:
            return 'application/octet-stream';
    }
}

function minfs_send_file($path, $filename)
{
    if (!is_file($path) || !is_readable($path)) {
        http_response_code(404);
        exit;
    }

    clearstatcache(true, $path);
    $size = filesize($path);
    if ($size === false) {
        http_response_code(500);
        exit;
    }

    if (function_exists('ddpp_diagnostics_log')) {
        ddpp_diagnostics_log('minfs.cache_file_served', array('filename' => $filename, 'bytes' => $size));
    }
    header('Content-Type: ' . minfs_content_type($filename));
    header('Content-Length: ' . $size);
    header('Cache-Control: public, max-age=14400');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 14400) . ' GMT');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function minfs_remote_url($base, $filename, $querySuffix)
{
    $segments = explode('/', $filename);
    $encoded = array_map('rawurlencode', $segments);
    return rtrim($base, '/') . '/' . implode('/', $encoded) . $querySuffix;
}

/**
 * Fetch a URL into an open file handle.
 * Returns [HTTP status, transport available].
 */
function minfs_fetch_to_handle($url, $output)
{
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_FILE => $output,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_FAILONERROR => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'DDPlusPlus-MinFS/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $success = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlErrno = (int)curl_errno($curl);
        curl_close($curl);

        return array($success !== false ? $status : 0, true, $curlErrno > 0 ? 'curl_errno_' . $curlErrno : '');
    }

    if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 60,
                'follow_location' => 1,
                'max_redirects' => 4,
                'ignore_errors' => true,
                'user_agent' => 'DDPlusPlus-MinFS/1.0'
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true
            )
        ));

        $input = @fopen($url, 'rb', false, $context);
        if ($input === false) {
            return array(0, true, 'stream_open_failed');
        }

        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $responseHeader) {
                if (preg_match('~^HTTP/\\S+\\s+(\\d{3})~', $responseHeader, $matches)) {
                    $status = (int)$matches[1];
                }
            }
        }

        if ($status === 200) {
            $copied = stream_copy_to_stream($input, $output);
            if ($copied === false) {
                $status = 0;
            }
        }

        fclose($input);
        return array($status, true, '');
    }

    return array(503, false, 'no_curl_or_url_fopen');
}

function minfs_download($filename, $target, $upstreamBases, $querySuffix)
{
    $directory = dirname($target);
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.cache_directory_create_failed', array('filename' => $filename), 'ERROR');
        http_response_code(503);
        exit;
    }

    $temporaryPath = tempnam($directory, '.fs-cache-');
    if ($temporaryPath === false) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.temp_file_create_failed', array('filename' => $filename), 'ERROR');
        http_response_code(503);
        exit;
    }

    $output = @fopen($temporaryPath, 'w+b');
    if ($output === false) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.temp_file_open_failed', array('filename' => $filename), 'ERROR');
        @unlink($temporaryPath);
        http_response_code(503);
        exit;
    }

    $lastStatus = 0;
    $transportAvailable = true;
    $downloaded = false;
    $paths = minfs_upstream_paths($filename);

    foreach ($upstreamBases as $base) {
        foreach ($paths as $upstreamPath) {
            ftruncate($output, 0);
            rewind($output);

            $remoteUrl = minfs_remote_url($base, $upstreamPath, $querySuffix);
            $remoteHost = parse_url($base, PHP_URL_HOST);
            if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.upstream_attempt', array(
                'filename' => $filename,
                'upstream_host' => is_string($remoteHost) ? $remoteHost : '',
                'upstream_path' => $upstreamPath
            ));
            list($status, $available, $transportError) = minfs_fetch_to_handle($remoteUrl, $output);
            if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.upstream_result', array(
                'filename' => $filename,
                'upstream_path' => $upstreamPath,
                'http_status' => $status,
                'transport_available' => $available,
                'transport_error' => $transportError
            ), $status === 200 ? 'INFO' : 'WARNING');

            $lastStatus = $status;
            $transportAvailable = $transportAvailable && $available;

            clearstatcache(true, $temporaryPath);
            $size = filesize($temporaryPath);

            if ($status === 200 && $size !== false && $size > 0) {
                $downloaded = true;
                break 2;
            }
        }
    }

    fclose($output);

    if (!$transportAvailable) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.transport_unavailable', array('filename' => $filename), 'ERROR');
        @unlink($temporaryPath);
        http_response_code(503);
        exit;
    }

    if (!$downloaded) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.download_failed', array('filename' => $filename, 'last_http_status' => $lastStatus), 'ERROR');
        @unlink($temporaryPath);
        http_response_code($lastStatus === 404 ? 404 : 502);
        exit;
    }

    if (!@rename($temporaryPath, $target)) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.cache_store_failed', array('filename' => $filename), 'ERROR');
        @unlink($temporaryPath);
        http_response_code(503);
        exit;
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

if (!isset($_GET['filename']) || !minfs_valid_name($_GET['filename'])) {
    http_response_code(400);
    exit;
}

$filename = $_GET['filename'];
$localPath = __DIR__ . DIRECTORY_SEPARATOR .
    str_replace('/', DIRECTORY_SEPARATOR, $filename);

if (is_file($localPath)) {
    if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.cache_hit', array('filename' => $filename));
    minfs_send_file($localPath, $filename);
}

if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('minfs.cache_miss', array('filename' => $filename));

$querySuffix = minfs_legacy_query_suffix();
minfs_download($filename, $localPath, $upstreamBases, $querySuffix);
minfs_send_file($localPath, $filename);
