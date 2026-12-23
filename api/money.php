<?php
require_once __DIR__ . "/db_connection.php";

if (
    !isset($_POST["ticket"], $_POST["priceRu"], $_POST["priceSm"]) ||
    !is_string($_POST["ticket"]) ||
    !is_string($_POST["priceRu"]) ||
    !is_string($_POST["priceSm"])
) {
    exit;
}

$ticket = trim($_POST["ticket"]);
$priceRuRaw = $_POST["priceRu"];
$priceSmRaw = $_POST["priceSm"];

if (
    $ticket === '' ||
    strlen($ticket) > 255 ||
    preg_match('/\\A[0-9]{1,10}\\z/D', $priceRuRaw) !== 1 ||
    preg_match('/\\A[0-9]{1,10}\\z/D', $priceSmRaw) !== 1
) {
    exit;
}

$priceRu = (int)$priceRuRaw;
$priceSm = (int)$priceSmRaw;

if ($priceRu > 2147483647 || $priceSm > 2147483647) {
    exit;
}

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