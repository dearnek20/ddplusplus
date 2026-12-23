<?php
session_start();
require_once __DIR__ . '/csrf.php';

$submittedCsrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : null;
if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

if (!ddpp_validate_csrf_token($submittedCsrfToken)) {
    http_response_code(403);
    exit;
}

$userId = isset($_SESSION['userId']) ? (int)$_SESSION['userId'] : 0;
$ticket = isset($_SESSION['ticket']) && is_string($_SESSION['ticket'])
    ? $_SESSION['ticket']
    : '';

// Remove the browser session before doing database work so a database outage
// cannot leave the user logged in to the website.
$_SESSION = array();

if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookie['path'],
        $cookie['domain'],
        $cookie['secure'],
        $cookie['httponly']
    );
}

session_destroy();
header('Location: /', true, 303);

// Flash/API requests authenticate with the database ticket, not the PHP session.
// Rotate it as well so a copied pre-logout ticket stops authorizing requests.
if ($userId > 0 && $ticket !== '') {
    require_once __DIR__ . '/ticket.php';
    require_once __DIR__ . '/db_connection.php';

    $query = $dbh->prepare(
        'UPDATE users
         SET TICKET = :replacement
         WHERE ID = :id AND TICKET = :old_ticket'
    );
    $query->execute(array(
        'replacement' => generateTicket(),
        'id' => $userId,
        'old_ticket' => $ticket
    ));
}

exit;
?>