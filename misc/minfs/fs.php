<?php
/*
 * Минимальное ресурсное хранилище Шарарама для DD++.
 * Скачивает файл по полному имени, включая обе части hash!hash.swf,
 * и сохраняет локальную копию для последующих запросов.
 */

$upstreamBases = array(
    'https://www.smeshariki.ru/fs/',
    'https://sharaball.ru/fs/'
);

function minfs_valid_name($filename)
{
    if (!is_string($filename) || $filename === '' || strlen($filename) > 512) {
        return false;
    }

    if (!preg_match('//u', $filename)) {
        return false;
    }

    // '!' is significant in Shararama storage names: firstHash!secondHash.swf.
    // Slashes are allowed only as ordinary nested path separators.
    if (!preg_match('~\A[\p{L}\p{N}_().!-]+(?:/[\p{L}\p{N}_().!-]+)*\z~uD', $filename)) {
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

    header('Content-Type: ' . minfs_content_type($filename));
    header('Content-Length: ' . $size);
    header('Cache-Control: public, max-age=14400');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 14400) . ' GMT');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function minfs_remote_url($base, $filename)
{
    $segments = explode('/', $filename);
    $encoded = array();

    foreach ($segments as $segment) {
        // Keep the storage delimiter literal; some origin routes distinguish %21.
        $encoded[] = str_replace('%21', '!', rawurlencode($segment));
    }

    return rtrim($base, '/') . '/' . implode('/', $encoded);
}

/**
 * Fetch a URL into an already-open file handle.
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
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'DDPlusPlus-MinFS/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ));

        $success = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return array($success !== false ? $status : 0, true);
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
            return array(0, true);
        }

        $status = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $responseHeader) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $responseHeader, $matches)) {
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
        return array($status, true);
    }

    return array(503, false);
}

function minfs_download($filename, $target, $upstreamBases)
{
    $directory = dirname($target);
    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
        http_response_code(503);
        exit;
    }

    $temporaryPath = tempnam($directory, '.fs-cache-');
    if ($temporaryPath === false) {
        http_response_code(503);
        exit;
    }

    $output = @fopen($temporaryPath, 'w+b');
    if ($output === false) {
        @unlink($temporaryPath);
        http_response_code(503);
        exit;
    }

    $lastStatus = 0;
    $transportAvailable = true;
    $downloaded = false;

    foreach ($upstreamBases as $base) {
        ftruncate($output, 0);
        rewind($output);

        list($status, $available) = minfs_fetch_to_handle(
            minfs_remote_url($base, $filename),
            $output
        );

        $lastStatus = $status;
        $transportAvailable = $transportAvailable && $available;

        clearstatcache(true, $temporaryPath);
        $size = filesize($temporaryPath);

        if ($status === 200 && $size !== false && $size > 0) {
            $downloaded = true;
            break;
        }
    }

    fclose($output);

    if (!$transportAvailable) {
        @unlink($temporaryPath);
        http_response_code(503);
        exit;
    }

    if (!$downloaded) {
        @unlink($temporaryPath);
        http_response_code($lastStatus === 404 ? 404 : 502);
        exit;
    }

    if (!@rename($temporaryPath, $target)) {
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
    minfs_send_file($localPath, $filename);
}

minfs_download($filename, $localPath, $upstreamBases);
minfs_send_file($localPath, $filename);
