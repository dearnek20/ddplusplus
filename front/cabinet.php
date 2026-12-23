<?php
session_start();
if (!isset($_SESSION["userId"]) || (int)$_SESSION["userId"] <= 0) {
    header("Location: /");
    exit;
}

require_once __DIR__ . "/db_connection.php";

$query = $dbh->prepare("SELECT ID, LEVEL, REGDATE FROM users WHERE ID = :id LIMIT 1");
$query->bindValue(':id', (int)$_SESSION['userId'], PDO::PARAM_INT);
$query->execute();
$fetched = $query->fetch(PDO::FETCH_ASSOC);

if (!$fetched) {
    http_response_code(404);
    exit;
}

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
        <p>Уровень: <input name="level" minlength="1" maxlength="5" value="<?php echo $level; ?>" /></p>
        <p>Дата регистрации: <input name="regday" required maxlength="2" value="<?php echo $regday; ?>" />.<input name="regmonth" required maxlength="2" value="<?php echo $regmonth; ?>" />.<input name="regyear" required minlength="4" maxlength="4" value="<?php echo $regyear; ?>" /></p>
        <button type="submit">Отправить</button>
    </form>
    <script src="https://code.jquery.com/jquery-3.3.1.min.js" integrity="sha256-FgpCb/KJQlLNfOu91ta32o/NMZxltwRo8QtmkMRdAu8=" crossorigin="anonymous"></script>
    <script src="/cabinet.js"></script>
</body>

</html>
