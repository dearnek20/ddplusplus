<?php
session_start();

if (!isset($_SESSION['userId'], $_SESSION['ticket']) || $_SESSION['ticket'] === '') {
    http_response_code(401);
    exit;
}

$userId = (int)$_SESSION['userId'];
$ticket = (string)$_SESSION['ticket'];
session_write_close();

if ($userId <= 0) {
    http_response_code(401);
    exit;
}

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/ServerActionGenerator.php';

$query = $dbh->prepare(
    'SELECT ID, USERNAME, ROLEFLAGS, ISBANNED
     FROM users
     WHERE ID = :id AND TICKET = :ticket
     LIMIT 1'
);
$query->bindValue(':id', $userId, PDO::PARAM_INT);
$query->bindValue(':ticket', $ticket, PDO::PARAM_STR);
$query->execute();
$user = $query->fetch(PDO::FETCH_ASSOC);

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: no-store, private');

if (!$user) {
    // The account may have been deleted or its login ticket rotated elsewhere.
    http_response_code(401);
    exit;
}

$remoteAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
$serverAddress = isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '127.0.0.1';
$domain = in_array($remoteAddress, array('127.0.0.1', '::1'), true)
    ? 'localhost'
    : $serverAddress;

echo ServerActionGenerator::generate($user, $ticket, $domain);
