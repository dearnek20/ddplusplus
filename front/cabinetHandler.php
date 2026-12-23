<?php
session_start();
require_once __DIR__ . "/db_connection.php";
require_once __DIR__ . "/session_user.php";
require_once __DIR__ . "/csrf.php";

$submittedCsrfToken = isset($_POST["csrf_token"]) && is_string($_POST["csrf_token"])
    ? $_POST["csrf_token"]
    : null;
if (!ddpp_validate_csrf_token($submittedCsrfToken)) {
    http_response_code(403);
    exit;
}

$errlvllen = "Ошибка! Длинный уровень. Максимальная длина: 5 символов";
$errlvlreg = "Ошибка! Уровень не должен содержать недопустимые символы";
$errdate = "Ошибка! Неправильная дата";

$user = ddpp_get_session_user($dbh);
if (!$user) {
    http_response_code(401);
    exit;
}

if (
    !isset($_POST["level"], $_POST["regmonth"], $_POST["regday"], $_POST["regyear"]) ||
    !is_string($_POST["level"]) ||
    !is_string($_POST["regmonth"]) ||
    !is_string($_POST["regday"]) ||
    !is_string($_POST["regyear"])
) {
    http_response_code(400);
    exit;
}

$levelInput = $_POST["level"];
if ($levelInput === '' || mb_strlen($levelInput) > 5) {
    echo $errlvllen;
    exit;
}

if (preg_match('/\\A[a-zA-Z0-9а-яА-Я_]+\\z/uD', $levelInput) !== 1) {
    echo $errlvlreg;
    exit;
}

if (
    preg_match('/\\A[0-9]{1,2}\\z/D', $_POST["regmonth"]) !== 1 ||
    preg_match('/\\A[0-9]{1,2}\\z/D', $_POST["regday"]) !== 1 ||
    preg_match('/\\A[0-9]{4}\\z/D', $_POST["regyear"]) !== 1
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

if (empty($user['REGDATE'])) {
    http_response_code(404);
    exit;
}

$previousDateParts = explode("T", (string)$user['REGDATE'], 2);
$timePart = isset($previousDateParts[1]) ? $previousDateParts[1] : '00-00-00.0';
$regdate = sprintf('%04d-%02d-%02dT%s', $year, $month, $day, $timePart);

$query = $dbh->prepare(
    "UPDATE users
     SET LEVEL = :lvl, REGDATE = :regdate
     WHERE ID = :id AND TICKET = :ticket"
);
$query->bindValue(':lvl', $levelInput, PDO::PARAM_STR);
$query->bindValue(':regdate', $regdate, PDO::PARAM_STR);
$query->bindValue(':id', (int)$user['ID'], PDO::PARAM_INT);
$query->bindValue(':ticket', $_SESSION['ticket'], PDO::PARAM_STR);
$query->execute();

echo "ОК, данные обновлены!";
