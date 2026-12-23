<?php
require_once __DIR__ . "/db_connection.php";

if (
    !isset($_POST['bg'], $_POST['ticket']) ||
    !is_string($_POST['bg']) ||
    !is_string($_POST['ticket'])
) {
    exit;
}

$background = trim($_POST['bg']);
$ticket = trim($_POST['ticket']);

if (
    $ticket === '' ||
    strlen($ticket) > 255 ||
    preg_match('/\\A[0-9]{1,10}\\z/D', $background) !== 1
) {
    exit;
}

$backgroundId = (int)$background;
if ($backgroundId > 2147483647) {
    exit;
}

$query = $dbh->prepare(
    "UPDATE users SET BG = :bg WHERE TICKET = :token"
);
$query->execute(array(
    'bg' => $backgroundId,
    'token' => $ticket
));
?>