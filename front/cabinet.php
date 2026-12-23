<?php
session_start();
require_once __DIR__ . "/db_connection.php";
require_once __DIR__ . "/session_user.php";
require_once __DIR__ . "/csrf.php";

$fetched = ddpp_get_session_user($dbh);
if (!$fetched) {
    header("Location: /logout.php", true, 303);
    exit;
}
$csrfToken = ddpp_csrf_token();

$level = htmlspecialchars((string)$fetched['LEVEL'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$dateParts = explode("-", explode("T", (string)$fetched['REGDATE'], 2)[0]);

if (count($dateParts) === 3 && checkdate((int)$dateParts[1], (int)$dateParts[2], (int)$dateParts[0])) {
    $regyear = sprintf('%04d', (int)$dateParts[0]);
    $regmonth = sprintf('%02d', (int)$dateParts[1]);
    $regday = sprintf('%02d', (int)$dateParts[2]);
} else {
    $regyear = '';
    $regmonth = '';
    $regday = '';
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8" />
    <title>Личный кабинет - DD++</title>
    <link rel="icon" type="image/png" href="/favicon.png" />
    <link rel="stylesheet" type="text/css" href="/style.css">
</head>

<body>
    <h1>Кабинет</h1>
    <div class="message"></div>
    <form>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>" />
        <p>Уровень: <input name="level" minlength="1" maxlength="5" value="<?php echo $level; ?>" /></p>
        <p>Дата регистрации: <input name="regday" required maxlength="2" value="<?php echo $regday; ?>" />.<input name="regmonth" required maxlength="2" value="<?php echo $regmonth; ?>" />.<input name="regyear" required minlength="4" maxlength="4" value="<?php echo $regyear; ?>" /></p>
        <button type="submit">Отправить</button>
    </form>
    <script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCb/KJLNfOu91ta32o/NZxltwRo8QtmkMRdAu8=" crossorigin="anonymous"></script>
    <script src="/cabinet.js"></script>
</body>

</html>
