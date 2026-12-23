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

// Count actual inventory records: each serialized item has an ID> field.
// Records are separated by |, <, or ; in objInvToStr().
$count = preg_match_all('/(?:^|[|;<])ID>/', $inventory);
if ($count === false || $count > 240) {
    exit;
}

$query = $dbh->prepare(
    "UPDATE users SET INVENTORY = :inventory WHERE TICKET = :token"
);
$query->execute(array(
    'inventory' => $inventory,
    'token' => $ticket
));
?>