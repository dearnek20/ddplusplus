<?php
require_once __DIR__ . '/php_diagnostics.php';
ddpp_diagnostics_start('server_action');

session_start();

if (!isset($_SESSION['userId'], $_SESSION['ticket']) || !is_string($_SESSION['ticket']) || $_SESSION['ticket'] === '') {
    ddpp_diagnostics_log('server_action.session_missing', array(
        'has_user_id' => isset($_SESSION['userId']),
        'has_ticket' => isset($_SESSION['ticket'])
    ), 'WARNING');
    http_response_code(401);
    exit;
}

$userId = filter_var($_SESSION['userId'], FILTER_VALIDATE_INT);
$ticket = $_SESSION['ticket'];
session_write_close();

if ($userId === false || $userId <= 0 || strlen($ticket) > 255) {
    ddpp_diagnostics_log('server_action.session_invalid', array(
        'valid_user_id' => $userId !== false && $userId > 0,
        'ticket_length_valid' => strlen($ticket) <= 255
    ), 'WARNING');
    http_response_code(401);
    exit;
}

try {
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
} catch (Throwable $exception) {
    ddpp_diagnostics_exception('server_action.database_lookup_failed', $exception);
    header('Content-Type: application/xml; charset=utf-8');
    http_response_code(500);
    echo 'ServerAction database error';
    exit;
}

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: no-store, private');

if (!$user) {
    ddpp_diagnostics_log('server_action.user_not_found', array(
        'valid_session_user' => true
    ), 'WARNING');
    http_response_code(401);
    exit;
}

$rtmpHost = ddpp_get_rtmp_host();
if ($rtmpHost === null) {
    ddpp_diagnostics_log('server_action.rtmp_host_not_configured', array(), 'ERROR');
    http_response_code(500);
    echo 'RTMP host is not configured. Set DDPP_PUBLIC_URL or DDPP_RTMP_HOST.';
    exit;
}

try {
    $responseXml = ServerActionGenerator::generate($user, $ticket, $rtmpHost);
} catch (Throwable $exception) {
    ddpp_diagnostics_exception('server_action.xml_generation_failed', $exception);
    http_response_code(500);
    echo 'ServerAction response generation error';
    exit;
}

ddpp_diagnostics_log('server_action.response_sent', array(
    'http_status' => 200,
    'response_bytes' => strlen($responseXml),
    'xml_declaration_present' => strpos($responseXml, '<?xml') === 0,
    'encrypted_sections' => preg_match_all('/<cdata value="[a-f0-9]+"\s*\/>/', $responseXml)
));

echo $responseXml;
