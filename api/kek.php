<?php
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
require_once __DIR__ . "/db_connection.php";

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
$userData = array(
    'id' => $user['ID'],
    'username' => $user['USERNAME'],
    'level' => $user['LEVEL'],
    'regdate' => $user['REGDATE'],
    'roleflags' => $user['ROLEFLAGS'],
    'money' => $user['MONEY'],
    'gold' => $user['GOLD'],
    'magic' => $user['MAGIC'],
    'avatar' => $user['AVATAR'],
    'inventory' => $user['INVENTORY'],
    'isbanned' => $user['ISBANNED'],
    'bg' => $user['BG'],
    'bginven' => $user['BGInv'],
    'body_color' => $user['BODY_COLOR'],
    'legs' => $user['LEGS'],
    'legs_color' => $user['LEGS_COLOR'],
    'ears' => $user['EARS'],
    'ears_color' => $user['EARS_COLOR'],
    'eyes' => $user['EYES'],
    'nose' => $user['NOSE'],
    'mouth' => $user['MOUTH'],
    'peak' => $user['PEAK'],
    'horns' => $user['HORNS'],
    'house_id' => $user['HOUSE_ID'],
    'house_str' => isset($user['HOUSE_STR']) ? $user['HOUSE_STR'] : ''
);

echo http_build_query($userData, '', '&');
?>