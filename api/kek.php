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

// Friend lists are part of the initial account payload because the AMS
// LoadVars API is asynchronous: caching them here lets the game server answer
// _UFG/_UFR immediately after login. The API refreshes these caches after
// every friendship change. Missing tables are tolerated until migration 002
// is applied, so login keeps working during an upgrade.
$userData['friends'] = '';
$userData['friendrequests'] = '';
try {
    $friendQuery = $dbh->prepare(
        'SELECT u.ID, u.USERNAME, f.IS_BEST
         FROM friendships f
         INNER JOIN users u ON u.ID = f.FRIEND_ID
         WHERE f.USER_ID = :owner
         ORDER BY f.IS_BEST DESC, u.USERNAME ASC'
    );
    $friendQuery->bindValue(':owner', (int)$user['ID'], PDO::PARAM_INT);
    $friendQuery->execute();
    $friendRows = array();
    while ($row = $friendQuery->fetch(PDO::FETCH_ASSOC)) {
        $friendRows[] = array((int)$row['ID'], $row['USERNAME'], (int)$row['IS_BEST']);
    }
    $userData['friends'] = ddpp_friends_encode_rows($friendRows);

    $requestQuery = $dbh->prepare(
        'SELECT u.ID, u.USERNAME
         FROM friend_requests r
         INNER JOIN users u ON u.ID = r.USER_ID
         WHERE r.FRIEND_ID = :owner
           AND NOT EXISTS (
               SELECT 1 FROM friendships f
               WHERE f.USER_ID = :owner2 AND f.FRIEND_ID = r.USER_ID
           )
         ORDER BY r.CREATED_AT ASC, u.USERNAME ASC'
    );
    $requestQuery->bindValue(':owner', (int)$user['ID'], PDO::PARAM_INT);
    $requestQuery->bindValue(':owner2', (int)$user['ID'], PDO::PARAM_INT);
    $requestQuery->execute();
    $requestRows = array();
    while ($row = $requestQuery->fetch(PDO::FETCH_ASSOC)) {
        $requestRows[] = array((int)$row['ID'], $row['USERNAME']);
    }
    $userData['friendrequests'] = ddpp_friends_encode_rows($requestRows);
} catch (PDOException $exception) {
    // The account stays usable on installations that have not run 002 yet.
}

echo http_build_query($userData, '', '&');
?>
