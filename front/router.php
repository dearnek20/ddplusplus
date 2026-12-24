<?php
/**
 * Router for PHP's built-in development server.
 *
 * Start from the website document root with:
 * php -S localhost:8000 -t . router.php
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
$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

$routes = array(
    '/async/ServerAction' => __DIR__ . '/ServerAction.php',
    '/async/Ping' => __DIR__ . '/ping.php',
    '/logout' => __DIR__ . '/logout.php'
);

if (isset($routes[$path]) && is_file($routes[$path])) {
    require $routes[$path];
    return true;
}

// Serve existing files normally. When a resource is not cached locally,
// forward /fs/... requests to the installed minfs/proxyfs handler.
if (strncmp($path, '/fs/', 4) === 0) {
    $localPath = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $path);
    $realLocalPath = realpath($localPath);
    $realRoot = realpath(__DIR__);

    if (
        $realLocalPath !== false &&
        $realRoot !== false &&
        strpos($realLocalPath, $realRoot . DIRECTORY_SEPARATOR) === 0 &&
        is_file($realLocalPath)
    ) {
        return false;
    }

    $fsHandler = __DIR__ . '/fs/fs.php';
    if (is_file($fsHandler)) {
        $_GET['filename'] = substr($path, 4);
        require $fsHandler;
        return true;
    }
}

return false;
