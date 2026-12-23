<?php
session_start();

if (!isset($_SESSION['userId'], $_SESSION['ticket']) || !is_string($_SESSION['ticket']) || $_SESSION['ticket'] === '') {
    http_response_code(401);
    exit;
}

$userId = filter_var($_SESSION['userId'], FILTER_VALIDATE_INT);
$ticket = $_SESSION['ticket'];
session_write_close();

if ($userId === false || $userId <= 0 || strlen($ticket) > 255) {
    http_response_code(401);
    exit;
}

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/ServerActionGenerator.php';
require_once __DIR__ . '/site_url.php';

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

$rtmpHost = ddpp_get_rtmp_host();
if ($rtmpHost === null) {
    http_response_code(500);
    echo 'RTMP host is not configured. Set DDPP_PUBLIC_URL or DDPP_RTMP_HOST.';
    exit;
}

echo ServerActionGenerator::generate($user, $ticket, $rtmpHost);
