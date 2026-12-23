<?php
session_start();
require_once __DIR__ . "/db_connection.php";

$errlvllen = "Ошибка! Длинный уровень. Максимальная длина: 5 символов";
$errlvlreg = "Ошибка! Уровень не должен содержать недопустимые символы";
$errdate = "Ошибка! Неправильная дата";

if (
    !isset($_SESSION["userId"], $_POST["level"], $_POST["regmonth"], $_POST["regday"], $_POST["regyear"]) ||
    (int)$_SESSION["userId"] <= 0
) {
    http_response_code(400);
    exit;
}

$levelInput = (string)$_POST["level"];
if (mb_strlen($levelInput) > 5) {
    echo $errlvllen;
    exit;
}

if (preg_match("/[^a-z,A-Z,0-9,а-я,А-Я,\\_]/u", $levelInput)) {
    echo $errlvlreg;
    exit;
}

if (
    preg_match('/\\A[0-9]{1,2}\\z/', (string)$_POST["regmonth"]) !== 1 ||
    preg_match('/\\A[0-9]{1,2}\\z/', (string)$_POST["regday"]) !== 1 ||
    preg_match('/\\A[0-9]{4}\\z/', (string)$_POST["regyear"]) !== 1
) {
    echo $errdate;
    exit;
}

$month = (int)$_POST["regmonth"];
$day = (int)$_POST["regday"];
$year = (int)$_POST["regyear"];

if (!checkdate($month, $day, $year)) {
    echo $errdate;
    exit;
}

$getRegDate = $dbh->prepare("SELECT REGDATE FROM users WHERE ID = :id LIMIT 1");
$getRegDate->bindValue(':id', (int)$_SESSION['userId'], PDO::PARAM_INT);
$getRegDate->execute();
$user = $getRegDate->fetch(PDO::FETCH_ASSOC);

if (!$user || empty($user['REGDATE'])) {
    http_response_code(404);
    exit;
}

$previousDateParts = explode("T", (string)$user['REGDATE'], 2);
$timePart = isset($previousDateParts[1]) ? $previousDateParts[1] : '00-00-00.0';
$regdate = sprintf('%04d-%02d-%02dT%s', $year, $month, $day, $timePart);

$query = $dbh->prepare("UPDATE users SET LEVEL = :lvl, REGDATE = :regdate WHERE ID = :id");
$query->bindValue(':lvl', $levelInput, PDO::PARAM_STR);
$query->bindValue(':regdate', $regdate, PDO::PARAM_STR);
$query->bindValue(':id', (int)$_SESSION['userId'], PDO::PARAM_INT);
$query->execute();

echo "ОК, данные обновлены!";
