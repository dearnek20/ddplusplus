<?php
/*
 * Проксирующее ресурсное хранилище DD++.
 * Сначала ищет локальный ресурс, иначе передаёт запрос удалённому каталогу.
 */

$upstreamBase = 'https://www.smeshariki.ru/fs/';

function proxyfs_valid_name($filename)
{
    if (!is_string($filename) || $filename === '' || strlen($filename) > 512) {
        return false;
    }

    if (!preg_match('//u', $filename)) {
        return false;
    }

    // Keep nested paths while rejecting traversal and URL metacharacters.
    if (!preg_match('~\A[\p{L}\p{N}_ .()\-]+(?:/[\p{L}\p{N}_ .()\-]+)*\z~uD', $filename)) {
        return false;
    }

    foreach (explode('/', $filename) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..' ||
            strlen($segment) > 255 || trim($segment) !== $segment) {
            return false;
        }
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, array('swf', 'png', 'jpg', 'jpeg'), true);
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

    header('Content-Type: ' . proxyfs_content_type($filename));
    header('Content-Length: ' . $size);
    header('Cache-Control: public, max-age=14400');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 14400) . ' GMT');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

function proxyfs_remote_url($base, $filename)
{
    $segments = explode('/', $filename);
    $encoded = array_map('rawurlencode', $segments);
    return $base . implode('/', $encoded);
}

function proxyfs_stream_remote($url, $filename)
{
    if (!function_exists('curl_init')) {
        http_response_code(503);
        exit;
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 4,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_FAILONERROR => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'DDPlusPlus-ProxyFS/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));

    $content = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($content === false || $status !== 200) {
        http_response_code($status === 404 ? 404 : 502);
        exit;
    }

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
    proxyfs_send_file($localPath, $filename);
}

proxyfs_stream_remote(proxyfs_remote_url($upstreamBase, $filename), $filename);
