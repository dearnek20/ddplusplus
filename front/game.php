<?php
session_start();
if (!isset($_SESSION["userId"])) {
    header("Location: /");
    exit;
}

$domain = (stripos($_SERVER['SERVER_PROTOCOL'], 'https') === 0 ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . '/';
$flashVars = "game_server=" . $domain . "&url_path_server=" . $domain . "&portal_url=" . $domain . "&manual_server_selection=&start_step=0&useHashInName=";
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>DD++</title>
    <link type="image/png" href="/favicon.png" rel="icon" />
    <link rel="stylesheet" href="/game.css">
</head>

<body>
    <div class="container">
        <div class="centered">
            <object id="base" name="base" menu="true" allowfullscreen="true" allowscriptaccess="always" type="application/x-shockwave-flash" data="base.swf?v=1337" style="width: 100%"><param name="flashvars" value="<?php echo htmlspecialchars($flashVars, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"></object>
        </div>
    </div>
    <p><a href="/cabinet.php">Кабинет</a></p>
    <p><a href="/logout.php">Выйти</a></p>
    <script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCbKJ3MZNnJazA7g7M0Q4Ippq97zB27m4+3fGwl5I=" crossorigin="anonymous"></script>
    <script type="text/javascript">
        function resize_embed() {
            $("#base").height(($(window).height() / $(window).width()) * $("#base").width());
        }
        $(document).ready(resize_embed);
        $(window).resize(resize_embed);
    </script>
</body>

</html>
