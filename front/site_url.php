<?php
/**
 * Validate an operator-configured public site URL, or a loopback-only URL
 * for local development. Never derive a public Flash endpoint from an
 * arbitrary Host header.
 */
function ddpp_is_valid_public_host($host)
{
    $host = trim((string)$host, '[]');

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return true;
    }

    if ($host === '' || strlen($host) > 253) {
        return false;
    }

    $labels = explode('.', $host);
    foreach ($labels as $label) {
        if (
            strlen($label) < 1 ||
            strlen($label) > 63 ||
            preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/iD', $label) !== 1
        ) {
            return false;
        }
    }

    return true;
}

function ddpp_parse_public_url($url)
{
    if (!is_string($url) || $url === '' || preg_match('/[\x00-\x20\\\\]/', $url)) {
        return null;
    }

    $parts = parse_url($url);
    if (
        $parts === false ||
        !isset($parts['scheme'], $parts['host']) ||
        !in_array(strtolower($parts['scheme']), array('http', 'https'), true) ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        array_key_exists('query', $parts) ||
        array_key_exists('fragment', $parts) ||
        (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/') ||
        (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535))
    ) {
        return null;
    }

    $host = trim($parts['host'], '[]');
    if (!ddpp_is_valid_public_host($host)) {
        return null;
    }

    $isIpv6 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    $authority = $isIpv6 ? '[' . $host . ']' : strtolower($host);
    if (isset($parts['port'])) {
        $authority .= ':' . $parts['port'];
    }

    return strtolower($parts['scheme']) . '://' . $authority . '/';
}

/**
 * Resolve a trusted base URL. $configuredUrl should be DDPP_PUBLIC_URL;
 * local HTTP_HOST values are accepted only for loopback development.
 */
function ddpp_resolve_public_base_url($configuredUrl, $requestHost, $isHttps)
{
    if ($configuredUrl !== null && trim((string)$configuredUrl) !== '') {
        return ddpp_parse_public_url(trim((string)$configuredUrl));
    }

    if (!is_string($requestHost) || $requestHost === '') {
        return null;
    }

    $parts = parse_url('http://' . $requestHost);
    if (
        $parts === false ||
        !isset($parts['host']) ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        array_key_exists('query', $parts) ||
        array_key_exists('fragment', $parts) ||
        (isset($parts['path']) && $parts['path'] !== '') ||
        (isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535))
    ) {
        return null;
    }

    $host = strtolower(trim($parts['host'], '[]'));
    if (!in_array($host, array('localhost', '127.0.0.1', '::1'), true)) {
        return null;
    }

    $authority = $host === '::1' ? '[::1]' : $host;
    if (isset($parts['port'])) {
        $authority .= ':' . $parts['port'];
    }

    return ($isHttps ? 'https://' : 'http://') . $authority . '/';
}

function ddpp_normalize_rtmp_host($host)
{
    if (!is_string($host) || $host === '' || preg_match('/[\x00-\x20\/\\\\?#@]/', $host)) {
        return null;
    }

    $host = trim($host);
    if ($host === '') {
        return null;
    }

    if ($host[0] === '[' && substr($host, -1) === ']') {
        $host = substr($host, 1, -1);
    }

    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        return '[' . $host . ']';
    }

    if (!ddpp_is_valid_public_host($host)) {
        return null;
    }

    return strtolower($host);
}

/**
 * Prefer an explicit RTMP host when Adobe Media Server is on another host.
 * Otherwise derive it from the same trusted public origin used by game.php.
 */
function ddpp_resolve_rtmp_host($configuredRtmpHost, $configuredPublicUrl, $requestHost, $isHttps)
{
    if ($configuredRtmpHost !== null && trim((string)$configuredRtmpHost) !== '') {
        return ddpp_normalize_rtmp_host(trim((string)$configuredRtmpHost));
    }

    $publicUrl = ddpp_resolve_public_base_url(
        $configuredPublicUrl,
        $requestHost,
        $isHttps
    );
    if ($publicUrl === null) {
        return null;
    }

    $host = parse_url($publicUrl, PHP_URL_HOST);
    return ddpp_normalize_rtmp_host($host);
}

function ddpp_get_public_base_url()
{
    $configuredUrl = getenv('DDPP_PUBLIC_URL');
    if ($configuredUrl === false || $configuredUrl === '') {
        $configuredUrl = null;
    }

    $requestHost = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])
        ? $_SERVER['HTTP_HOST']
        : '';
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

    return ddpp_resolve_public_base_url($configuredUrl, $requestHost, $isHttps);
}

function ddpp_get_rtmp_host()
{
    $configuredRtmpHost = getenv('DDPP_RTMP_HOST');
    if ($configuredRtmpHost === false || $configuredRtmpHost === '') {
        $configuredRtmpHost = null;
    }

    $configuredUrl = getenv('DDPP_PUBLIC_URL');
    if ($configuredUrl === false || $configuredUrl === '') {
        $configuredUrl = null;
    }

    $requestHost = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST'])
        ? $_SERVER['HTTP_HOST']
        : '';
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';

    return ddpp_resolve_rtmp_host(
        $configuredRtmpHost,
        $configuredUrl,
        $requestHost,
        $isHttps
    );
}
