<?php
require_once __DIR__ . "/db_connection.php";

if (
    !isset($_POST['inventory'], $_POST['ticket']) ||
    !is_string($_POST['inventory']) ||
    !is_string($_POST['ticket'])
) {
    exit;
}

$inventory = $_POST['inventory'];
$ticket = trim($_POST['ticket']);

if (
    $ticket === '' ||
    strlen($ticket) > 255 ||
    strlen($inventory) > 1048576
) {
    exit;
}

$invred = str_replace("IsUsed>0|IsLimited>0|", '', $inventory);
$invred2 = str_replace("|", ';', $invred);
$invred3 = preg_replace("/[^0-9,;]/", '', $invred2);
if ($invred3 === null) {
    exit;
}

// Keep the existing 350-separator limit and the legacy saved format.
$count = mb_substr_count($invred3, ';');
if ($count > 350) {
    exit;
}

$query = $dbh->prepare(
    "UPDATE users SET BGInv = :inventory WHERE TICKET = :token"
);
$query->execute(array(
    'inventory' => $invred3,
    'token' => $ticket
));
?>