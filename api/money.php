<?php
require_once("db_connection.php");

if (!isset($_POST["ticket"], $_POST["priceRu"], $_POST["priceSm"])) {
    exit;
}

$ticket = (string)$_POST["ticket"];
$priceRuRaw = (string)$_POST["priceRu"];
$priceSmRaw = (string)$_POST["priceSm"];

if ($ticket === '' ||
    preg_match('/^[0-9]+$/D', $priceRuRaw) !== 1 ||
    preg_match('/^[0-9]+$/D', $priceSmRaw) !== 1) {
    exit;
}

$priceRu = (int)$priceRuRaw;
$priceSm = (int)$priceSmRaw;

// Debit only when both balances can cover the purchase. The WHERE clause makes
// this check atomic, so concurrent requests cannot overdraw the account.
$query = $dbh->prepare(
    'UPDATE users
     SET GOLD = GOLD - :priceRu, MONEY = MONEY - :priceSm
     WHERE TICKET = :ticket
       AND GOLD >= :minimumGold
       AND MONEY >= :minimumMoney'
);

$query->execute(array(
    'priceRu' => $priceRu,
    'priceSm' => $priceSm,
    'ticket' => $ticket,
    'minimumGold' => $priceRu,
    'minimumMoney' => $priceSm
));
?>
