<?php
include ("db_connection.php");
global $dbh;

if (isset($_POST["inventory"]) && isset($_POST["ticket"]))
{
    // Count actual inventory records: each serialized item has an ID> field.
    // Records are separated by |, <, or ; in objInvToStr().
    $count = preg_match_all('/(?:^|[|;<])ID>/', $_POST['inventory']);
    if ($count === false || $count > 240) exit;
    $q = $dbh->prepare("UPDATE users SET INVENTORY  = :inventory WHERE TICKET = :token");
    $q->execute(array(
        'inventory' => $_POST['inventory'],
        'token' => $_POST['ticket']
    ));
}
