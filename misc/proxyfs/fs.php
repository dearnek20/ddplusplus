<?php
/*
 * Proxy Flash-хранилище Шарарама для DD++.
 * Сначала ищет локальный файл, иначе запрашивает shararam.ru/fs/.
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
    ddpp_diagnostics_start('proxyfs');
}

$upstreamBases = array(
    'https://shararam.ru/fs/',
    'http://shararam.ru/fs/'
);

function proxyfs_valid_name($filename)
{
    if (!is_string($filename) || $filename === '' || strlen($filename) > 512) {
        return false;
    }

    if (!preg_match('~\A[A-Za-z0-9_.\-/]+\z~D', $filename)) {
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

/** Convert a legacy flat hash to the current first-two-characters directory. */
function proxyfs_upstream_paths($filename)
{
    if (strpos($filename, '/') !== false) {
        return array($filename);
    }

    $stem = pathinfo($filename, PATHINFO_FILENAME);
    if (strlen($stem) < 3 || !preg_match('/\A[A-Za-z0-9]+\z/D', $stem)) {
        return array($filename);
    }

    return array(substr($filename, 0, 2) . '/' . substr($filename, 2), $filename);
}

/** Preserve the harmless legacy cache token from URLs ending in ?abcdef. */
function proxyfs_legacy_query_suffix()
{
    foreach ($_GET as $key => $value) {
        if ($key !== 'filename' && $value === '' &&
            preg_match('/\A[A-Za-z0-9]{4,16}\z/D', (string)$key)) {
            return '?' . rawurlencode((string)$key);
        }
    }

    return '';
}

function proxyfs_content_type($filename)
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

function proxyfs_send_file($path, $filename)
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

    if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.local_file_served', array('filename' => $filename, 'bytes' => $size));
    header('Content-Type: ' . proxyfs_content_type($filename));
    header('Content-Length: ' . $size);
    header('Cache-Control: public, max-age=14400');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 14400) . ' GMT');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function proxyfs_remote_url($base, $filename, $querySuffix)
{
    $segments = explode('/', $filename);
    $encoded = array_map('rawurlencode', $segments);
    return rtrim($base, '/') . '/' . implode('/', $encoded) . $querySuffix;
}

function proxyfs_fetch_remote($url)
{
    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_FAILONERROR => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'DDPlusPlus-ProxyFS/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $content = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlErrno = (int)curl_errno($curl);
        curl_close($curl);

        return array($content, $content !== false ? $status : 0, true, $curlErrno > 0 ? 'curl_errno_' . $curlErrno : '');
    }

    if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 60,
                'follow_location' => 1,
                'max_redirects' => 4,
                'ignore_errors' => true,
                'user_agent' => 'DDPlusPlus-ProxyFS/1.0'
            ),
            'ssl' => array(
                'verify_peer' => true,
                'verify_peer_name' => true
            )
        ));

        $content = @file_get_contents($url, false, $context);
        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $responseHeader) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $responseHeader, $matches)) {
                    $status = (int)$matches[1];
                }
            }
        }

        return array($content, $status, true, $content === false ? 'stream_fetch_failed' : '');
    }

    return array(false, 503, false, 'no_curl_or_url_fopen');
}

function proxyfs_stream_remote($filename, $upstreamBases, $querySuffix)
{
    $transportAvailable = true;
    $lastStatus = 0;
    $content = false;
    $paths = proxyfs_upstream_paths($filename);

    foreach ($upstreamBases as $base) {
        foreach ($paths as $upstreamPath) {
            $remoteHost = parse_url($base, PHP_URL_HOST);
            if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.upstream_attempt', array(
                'filename' => $filename,
                'upstream_host' => is_string($remoteHost) ? $remoteHost : '',
                'upstream_path' => $upstreamPath
            ));
            list($response, $status, $available, $transportError) = proxyfs_fetch_remote(
                proxyfs_remote_url($base, $upstreamPath, $querySuffix)
            );
            if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.upstream_result', array(
                'filename' => $filename,
                'upstream_path' => $upstreamPath,
                'http_status' => $status,
                'transport_available' => $available,
                'transport_error' => $transportError,
                'response_bytes' => is_string($response) ? strlen($response) : 0
            ), $status === 200 ? 'INFO' : 'WARNING');

            $lastStatus = $status;
            $transportAvailable = $transportAvailable && $available;

            if ($response !== false && $status === 200) {
                $content = $response;
                break 2;
            }
        }
    }

    if (!$transportAvailable) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.transport_unavailable', array('filename' => $filename), 'ERROR');
        http_response_code(503);
        exit;
    }

    if ($content === false) {
        if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.upstream_failed', array('filename' => $filename, 'last_http_status' => $lastStatus), 'ERROR');
        http_response_code($lastStatus === 404 ? 404 : 502);
        exit;
    }

    if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.remote_file_served', array('filename' => $filename, 'bytes' => strlen($content)));
    header('Content-Type: ' . proxyfs_content_type($filename));
    header('Content-Length: ' . strlen($content));
    header('Cache-Control: public, max-age=14400');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 14400) . ' GMT');
    header('X-Content-Type-Options: nosniff');
    echo $content;
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    exit;
}

if (!isset($_GET['filename']) || !proxyfs_valid_name($_GET['filename'])) {
    http_response_code(400);
    exit;
}

$filename = $_GET['filename'];
$localPath = __DIR__ . DIRECTORY_SEPARATOR .
    str_replace('/', DIRECTORY_SEPARATOR, $filename);

if (is_file($localPath)) {
    if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.local_cache_hit', array('filename' => $filename));
    proxyfs_send_file($localPath, $filename);
}

if (function_exists('ddpp_diagnostics_log')) ddpp_diagnostics_log('proxyfs.local_cache_miss', array('filename' => $filename));
proxyfs_stream_remote($filename, $upstreamBases, proxyfs_legacy_query_suffix());
