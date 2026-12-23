<?php
require_once("db_connection.php");

if (!isset($_POST["ticket"], $_POST["amount"])) {
    exit;
}

$ticket = (string)$_POST["ticket"];
$amountRaw = (string)$_POST["amount"];

if ($ticket === '' || preg_match('/^[0-9]{1,10}$/D', $amountRaw) !== 1) {
    exit;
}

$amount = (int)$amountRaw;
if ($amount > 2147483647) {
    exit;
}

// Keep the signed INT balance in range while preserving normal positive grants.
$query = $dbh->prepare(
    "UPDATE users
     SET MONEY = MONEY + :amount
     WHERE TICKET = :ticket
       AND MONEY <= :max_balance"
);
$query->execute(array(
    'amount' => $amount,
    'ticket' => $ticket,
    'max_balance' => 2147483647 - $amount
));
?>
