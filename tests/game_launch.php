<?php
function check_game_launch($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

$gamePage = file_get_contents(__DIR__ . '/../front/game.php');
$gameCss = file_get_contents(__DIR__ . '/../front/game.css');
$rewriteRules = file_get_contents(__DIR__ . '/../front/.htaccess');
$router = file_get_contents(__DIR__ . '/../front/router.php');
$frontController = file_get_contents(__DIR__ . '/../front/index.php');

check_game_launch($gamePage !== false, 'game.php should be readable');
check_game_launch($gameCss !== false, 'game.css should be readable');
check_game_launch($rewriteRules !== false, '.htaccess should be readable');
check_game_launch($router !== false, 'router.php should be readable');
check_game_launch($frontController !== false, 'index.php should be readable');

check_game_launch(
    strpos($gamePage, 'jquery-3.3.1.min.js') === false,
    'game window sizing must not depend on an external jQuery/SRI download'
);
check_game_launch(
    strpos($gamePage, 'height:100vh') !== false &&
    strpos($gamePage, "document.getElementById('base')") !== false &&
    strpos($gamePage, "window.addEventListener('resize', resizeEmbed)") !== false,
    'Flash object must have an initial viewport height and native resize handling'
);
check_game_launch(
    strpos($rewriteRules, 'RewriteRule ^async/ServerAction/?$ /ServerAction.php [END]') !== false,
    'Apache must route the Flash ServerAction path to its PHP handler'
);
check_game_launch(
    strpos($router, "require __DIR__ . '/ServerAction.php';") !== false &&
    strpos($router, "require __DIR__ . '/ping.php';") !== false,
    'PHP built-in server router must use fixed application handler paths'
);
check_game_launch(
    strpos($router, "require __DIR__ . '/../misc/minfs/fs.php';") !== false &&
    strpos($router, "require __DIR__ . '/../misc/proxyfs/fs.php';") !== false &&
    strpos($router, "getenv('DDPP_FS_MODE')") !== false &&
    strpos($router, "'minfs'") !== false &&
    strpos($router, "'proxyfs'") !== false,
    'built-in router must dispatch to one of the bundled FS handlers'
);
check_game_launch(
    strpos($router, "require __DIR__ . '/fs/fs.php';") !== false &&
    strpos($router, 'require $routes[') === false &&
    strpos($router, 'require $fsHandler') === false,
    'installed FS handler must use a fixed path and never a request-selected PHP include'
);
check_game_launch(
    strpos($router, 'explode(') !== false &&
    strpos($router, '$filename') !== false &&
    strpos($router, "'..'") !== false &&
    strpos($router, "array('swf', 'png', 'jpg', 'jpeg')") !== false,
    'resource routing must reject traversal segments and non-media extensions'
);

$actionRoutePosition = strpos($frontController, "if (\$requestPath === '/async/ServerAction')");
$pingRoutePosition = strpos($frontController, "if (\$requestPath === '/async/Ping')");
$sessionStartPosition = strpos($frontController, 'session_start();');
check_game_launch(
    $actionRoutePosition !== false &&
    $pingRoutePosition !== false &&
    $sessionStartPosition !== false &&
    $actionRoutePosition < $sessionStartPosition &&
    $pingRoutePosition < $sessionStartPosition &&
    strpos($frontController, "require __DIR__ . '/ServerAction.php';") !== false &&
    strpos($frontController, "require __DIR__ . '/ping.php';") !== false,
    'front-controller fallback must dispatch Flash endpoints before the login-page redirect'
);

echo "Game launch tests passed." . PHP_EOL;
