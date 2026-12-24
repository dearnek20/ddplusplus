<?php
/**
 * Router for PHP's built-in development server.
 *
 * Start from the repository root with:
 * php -S localhost:8000 -t front front/router.php
 *
 * Apache users should use the provided .htaccess instead.
 */
$requestUri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
    ? $_SERVER['REQUEST_URI']
    : '/';
$path = parse_url($requestUri, PHP_URL_PATH);

if (!is_string($path)) {
    return false;
}

$path = rawurldecode($path);
if (strpos($path, "\0") !== false || strpos($path, "\\") !== false) {
    http_response_code(400);
    exit;
}

$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

// Each application route has a fixed target; request data never selects a PHP file.
if ($path === '/async/ServerAction') {
    require __DIR__ . '/ServerAction.php';
    return true;
}

if ($path === '/async/Ping') {
    require __DIR__ . '/ping.php';
    return true;
}

if ($path === '/logout') {
    require __DIR__ . '/logout.php';
    return true;
}

// Serve Shararama resources on demand. A deployed site can install one handler
// as /fs/fs.php. When running from the repository, use the bundled module.
if (strncmp($path, '/fs/', 4) === 0) {
    $filename = substr($path, 4);

    if (
        $filename === '' ||
        strlen($filename) > 512 ||
        !preg_match('~\A[A-Za-z0-9][A-Za-z0-9_.\-/]*\z~D', $filename)
    ) {
        http_response_code(400);
        exit;
    }

    foreach (explode('/', $filename) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..' || strlen($segment) > 255) {
            http_response_code(400);
            exit;
        }
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (!in_array($extension, array('swf', 'png', 'jpg', 'jpeg'), true)) {
        http_response_code(404);
        exit;
    }

    $_GET['filename'] = $filename;

    $installedHandler = __DIR__ . '/fs/fs.php';
    if (is_file($installedHandler)) {
        require $installedHandler;
        return true;
    }

    $mode = getenv('DDPP_FS_MODE');
    if ($mode === false || $mode === '') {
        $mode = 'minfs';
    }
    $mode = strtolower(trim($mode));

    if ($mode === 'minfs') {
        require __DIR__ . '/../misc/minfs/fs.php';
        return true;
    }

    if ($mode === 'proxyfs') {
        require __DIR__ . '/../misc/proxyfs/fs.php';
        return true;
    }

    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid DDPP_FS_MODE. Use minfs or proxyfs.';
    return true;
}

return false;
