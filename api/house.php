<?php
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/house_storage.php';

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

if (
    !isset($_POST['ticket'], $_POST['house']) ||
    !is_string($_POST['ticket']) ||
    !is_string($_POST['house'])
) {
    http_response_code(400);
    exit;
}

$ticket = trim($_POST['ticket']);
$house = $_POST['house'];

if ($ticket === '' || strlen($ticket) > 255 || !ddpp_is_valid_house_string($house)) {
    http_response_code(400);
    exit;
}

$query = $dbh->prepare(
    'UPDATE users
     SET HOUSE_STR = :house
     WHERE TICKET = :ticket'
);
$query->bindValue(':house', $house, PDO::PARAM_STR);
$query->bindValue(':ticket', $ticket, PDO::PARAM_STR);
$query->execute();

if ($query->rowCount() === 0) {
    // rowCount() is also zero when an identical layout is posted, so confirm
    // the ticket separately before deciding whether the session is invalid.
    $check = $dbh->prepare('SELECT ID FROM users WHERE TICKET = :ticket LIMIT 1');
    $check->execute(array('ticket' => $ticket));
    if (!$check->fetchColumn()) {
        http_response_code(401);
        exit;
    }
}

echo 'ok';
