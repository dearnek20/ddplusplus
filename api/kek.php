<?php
require_once __DIR__ . '/php_diagnostics.php';
ddpp_diagnostics_start('ams_kek');

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');

if (
    !isset($_GET['ticket']) ||
    !is_string($_GET['ticket'])
) {
    ddpp_diagnostics_log('ams_kek.ticket_missing', array(), 'WARNING');
    exit;
}

$ticket = trim($_GET['ticket']);
if ($ticket === '' || strlen($ticket) > 255) {
    ddpp_diagnostics_log('ams_kek.ticket_invalid', array(
        'ticket_length' => strlen($ticket)
    ), 'WARNING');
    exit;
}

try {
    require_once __DIR__ . "/db_connection.php";
    require_once __DIR__ . "/loadvars_user.php";
    require_once __DIR__ . "/friends_storage.php";

    $query = $dbh->prepare(
        "SELECT ID, USERNAME, LEVEL, REGDATE, ROLEFLAGS, MONEY, GOLD, MAGIC,
                AVATAR, INVENTORY, ISBANNED, BG, BGInv, BODY_COLOR, LEGS,
                LEGS_COLOR, EARS, EARS_COLOR, EYES, NOSE, MOUTH, PEAK, HORNS,
                HOUSE_ID, HOUSE_STR
         FROM users
         WHERE TICKET = :ticket
         LIMIT 1"
    );
    $query->execute(array('ticket' => $ticket));
    $user = $query->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    ddpp_diagnostics_exception('ams_kek.database_or_dependency_failed', $exception, array(
        'db_connection_file_exists' => is_file(__DIR__ . '/db_connection.php'),
        'loadvars_helper_exists' => is_file(__DIR__ . '/loadvars_user.php'),
        'friends_helper_exists' => is_file(__DIR__ . '/friends_storage.php')
    ));
    http_response_code(500);
    exit;
}

if (!$user) {
    // An empty response leaves the client without an ID, so the game server rejects the session.
    ddpp_diagnostics_log('ams_kek.user_not_found', array(), 'WARNING');
    exit;
}

// LoadVars.load() expects URL-encoded name/value pairs. Encoding each value prevents
// characters such as &, +, and = in saved avatar/house data from corrupting later fields.
$userData = ddpp_build_loadvars_user_data($user);

// Список друзей хранится отдельно от MySQL: структура существующей БД не меняется.
$userData['friends'] = '';
$userData['friendrequests'] = '';
try {
    $ownerId = (int)$user['ID'];
    $storedFriends = ddpp_friends_store_access(
        function (&$state) use ($ownerId) {
            return ddpp_friends_get_user_data($state, $ownerId);
        },
        false
    );

    $friendRows = ddpp_friends_get_named_rows($dbh, $storedFriends['friends'], true);
    $requestRows = ddpp_friends_get_named_rows($dbh, $storedFriends['requests'], false);

    $userData['friends'] = ddpp_friends_encode_rows($friendRows);
    $userData['friendrequests'] = ddpp_friends_encode_rows($requestRows);
} catch (Throwable $exception) {
    // A friends storage issue must not block the rest of the player data.
    ddpp_diagnostics_exception('ams_kek.friends_data_unavailable', $exception);
}

$response = http_build_query($userData, '', '&');
ddpp_diagnostics_log('ams_kek.response_sent', array(
    'http_status' => 200,
    'response_bytes' => strlen($response),
    'returned_fields' => array_keys($userData),
    'avatar_bytes' => isset($userData['avatar']) ? strlen((string)$userData['avatar']) : 0,
    'inventory_bytes' => isset($userData['inventory']) ? strlen((string)$userData['inventory']) : 0,
    'house_bytes' => isset($userData['houseStr']) ? strlen((string)$userData['houseStr']) : 0
));

echo $response;
?>