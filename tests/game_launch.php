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

check_game_launch($gamePage !== false, 'game.php should be readable');
check_game_launch($gameCss !== false, 'game.css should be readable');
check_game_launch($rewriteRules !== false, '.htaccess should be readable');
check_game_launch($router !== false, 'router.php should be readable');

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
    strpos($router, "'/async/ServerAction' => __DIR__ . '/ServerAction.php'") !== false,
    'PHP built-in server router must dispatch the Flash ServerAction path'
);
check_game_launch(
    strpos($router, "'/async/Ping' => __DIR__ . '/ping.php'") !== false,
    'PHP built-in server router must dispatch the Ping path'
);

echo "Game launch tests passed." . PHP_EOL;
