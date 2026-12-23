<?php
require_once __DIR__ . "/db_connection.php";

if (
    !isset($_POST['avatar'], $_POST['ticket']) ||
    !is_string($_POST['avatar']) ||
    !is_string($_POST['ticket'])
) {
    exit;
}

$avatar = $_POST['avatar'];
$ticket = trim($_POST['ticket']);

// AVATAR is VARCHAR(10000). A valid UTF-8 payload can use at most
// four bytes per character in the utf8mb4 database column.
if (
    $ticket === '' ||
    strlen($ticket) > 255 ||
    strlen($avatar) > 40000 ||
    preg_match('//u', $avatar) !== 1
) {
    exit;
}

$query = $dbh->prepare(
    "UPDATE users SET AVATAR = :avatar WHERE TICKET = :token"
);
$query->execute(array(
    'avatar' => $avatar,
    'token' => $ticket
));
?>