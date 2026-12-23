<?php
session_start();
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/session_user.php';
require_once __DIR__ . '/site_url.php';
require_once __DIR__ . '/csrf.php';

if (!ddpp_get_session_user($dbh)) {
    header("Location: /logout.php", true, 303);
    exit;
}

$logoutCsrfToken = ddpp_csrf_token();
$domain = ddpp_get_public_base_url();
if ($domain === null) {
    http_response_code(500);
    echo 'Server public URL is not configured. Set DDPP_PUBLIC_URL to the canonical site origin.';
    exit;
}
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
    <form action="/logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($logoutCsrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
        <button type="submit">Выйти</button>
    </form>
    <script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCb/KJLNfOu91ta32o/NMZxltwRo8QtmkMRdAu8=" crossorigin="anonymous"></script>
    <script type="text/javascript">
        function resize_embed() {
            $("#base").height(($(window).height() / $(window).width()) * $("#base").width());
        }
        $(document).ready(resize_embed);
        $(window).resize(resize_embed);
    </script>
</body>

</html>
