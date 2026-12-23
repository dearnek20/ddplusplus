<?php
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
require_once __DIR__ . "/db_connection.php";
require_once __DIR__ . "/loadvars_user.php";
require_once __DIR__ . "/friends_storage.php";

if (
    !isset($_GET['ticket']) ||
    !is_string($_GET['ticket'])
) {
    exit;
}

$ticket = trim($_GET['ticket']);
if ($ticket === '' || strlen($ticket) > 255) {
    exit;
}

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

if (!$user) {
    // An empty response leaves the client without an ID, so the game server rejects the session.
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
    // Ошибка файлового хранилища не должна блокировать вход в игру.
}

echo http_build_query($userData, '', '&');
?>