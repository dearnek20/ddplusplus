<?php
/**
 * Persistent friends and friendship-request API for the AMS game server.
 *
 * The game server calls this file through LoadVars.load(), so all parameters
 * are passed in the query string and the payload is returned in a field
 * named "data" (see friends_storage.php for the small text format).
 *
 * Every action authenticates the current account by its game ticket and
 * rejects attempts to modify a friendship that does not belong to that user.
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');

require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/friends_storage.php';

function ddpp_friends_respond($payload)
{
    echo 'data=' . rawurlencode((string)$payload);
    exit;
}

if (!isset($_GET['ticket']) || !is_string($_GET['ticket'])) {
    http_response_code(400);
    exit;
}

$ticket = trim($_GET['ticket']);
if ($ticket === '' || strlen($ticket) > 255) {
    http_response_code(400);
    exit;
}

$meQuery = $dbh->prepare('SELECT ID, USERNAME FROM users WHERE TICKET = :ticket LIMIT 1');
$meQuery->bindValue(':ticket', $ticket, PDO::PARAM_STR);
$meQuery->execute();
$meRow = $meQuery->fetch(PDO::FETCH_ASSOC);

if (!$meRow) {
    http_response_code(401);
    exit;
}

$meId = (int)$meRow['ID'];
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : 'list';

if ($action === 'list') {
    $query = $dbh->prepare(
        'SELECT u.ID, u.USERNAME, f.IS_BEST
         FROM friendships f
         INNER JOIN users u ON u.ID = f.FRIEND_ID
         WHERE f.USER_ID = :me
         ORDER BY f.IS_BEST DESC, u.USERNAME ASC'
    );
    $query->bindValue(':me', $meId, PDO::PARAM_INT);
    $query->execute();

    $rows = array();
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = array((int)$row['ID'], $row['USERNAME'], (int)$row['IS_BEST']);
    }

    ddpp_friends_respond(ddpp_friends_encode_rows($rows));
}

if ($action === 'requests') {
    $query = $dbh->prepare(
        'SELECT u.ID, u.USERNAME
         FROM friend_requests r
         INNER JOIN users u ON u.ID = r.USER_ID
         WHERE r.FRIEND_ID = :target
           AND NOT EXISTS (
               SELECT 1 FROM friendships f
               WHERE f.USER_ID = :owner AND f.FRIEND_ID = r.USER_ID
           )
         ORDER BY r.CREATED_AT ASC, u.USERNAME ASC'
    );
    $query->bindValue(':target', $meId, PDO::PARAM_INT);
    $query->bindValue(':owner', $meId, PDO::PARAM_INT);
    $query->execute();

    $rows = array();
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = array((int)$row['ID'], $row['USERNAME']);
    }

    ddpp_friends_respond(ddpp_friends_encode_rows($rows));
}

if ($action === 'search') {
    $filter = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    if (mb_strlen($filter, 'UTF-8') < 3) {
        ddpp_friends_respond('');
    }

    $pattern = '%' . ddpp_friends_escape_like($filter) . '%';
    $query = $dbh->prepare(
        "SELECT ID, USERNAME
         FROM users
         WHERE ID <> :me AND USERNAME LIKE :pattern ESCAPE '!'
         ORDER BY USERNAME ASC
         LIMIT 30"
    );
    $query->bindValue(':me', $meId, PDO::PARAM_INT);
    $query->bindValue(':pattern', $pattern, PDO::PARAM_STR);
    $query->execute();

    $rows = array();
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = array((int)$row['ID'], $row['USERNAME']);
    }

    ddpp_friends_respond(ddpp_friends_encode_rows($rows));
}

if ($action === 'add') {
    $targetId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($targetId <= 0 || $targetId === $meId) {
        ddpp_friends_respond('self||');
    }

    $targetQuery = $dbh->prepare('SELECT ID, USERNAME FROM users WHERE ID = :id LIMIT 1');
    $targetQuery->bindValue(':id', $targetId, PDO::PARAM_INT);
    $targetQuery->execute();
    $target = $targetQuery->fetch(PDO::FETCH_ASSOC);
    if (!$target) {
        ddpp_friends_respond('notfound||');
    }

    $targetName = $target['USERNAME'];

    $friendQuery = $dbh->prepare(
        'SELECT 1 FROM friendships WHERE USER_ID = :owner AND FRIEND_ID = :friend LIMIT 1'
    );
    $friendQuery->bindValue(':owner', $meId, PDO::PARAM_INT);
    $friendQuery->bindValue(':friend', $targetId, PDO::PARAM_INT);
    $friendQuery->execute();
    if ($friendQuery->fetchColumn()) {
        ddpp_friends_respond('friends|' . $targetId . '|' . $targetName);
    }

    $reverseQuery = $dbh->prepare(
        'SELECT 1 FROM friend_requests WHERE USER_ID = :sender AND FRIEND_ID = :target LIMIT 1'
    );
    $reverseQuery->bindValue(':sender', $targetId, PDO::PARAM_INT);
    $reverseQuery->bindValue(':target', $meId, PDO::PARAM_INT);
    $reverseQuery->execute();
    $reversePending = (bool)$reverseQuery->fetchColumn();

    try {
        $dbh->beginTransaction();

        $deleteRequests = $dbh->prepare(
            'DELETE FROM friend_requests
             WHERE (USER_ID = :me AND FRIEND_ID = :target)
                OR (USER_ID = :target2 AND FRIEND_ID = :me2)'
        );
        $deleteRequests->execute(array(
            ':me' => $meId,
            ':target' => $targetId,
            ':target2' => $targetId,
            ':me2' => $meId,
        ));

        if ($reversePending) {
            $insertFriend = $dbh->prepare(
                'INSERT IGNORE INTO friendships (USER_ID, FRIEND_ID, IS_BEST)
                 VALUES (?, ?, 0), (?, ?, 0)'
            );
            $insertFriend->execute(array($meId, $targetId, $targetId, $meId));
            $dbh->commit();
            ddpp_friends_respond('accepted|' . $targetId . '|' . $targetName);
        }

        $insertRequest = $dbh->prepare(
            'INSERT IGNORE INTO friend_requests (USER_ID, FRIEND_ID) VALUES (:sender, :target)'
        );
        $insertRequest->bindValue(':sender', $meId, PDO::PARAM_INT);
        $insertRequest->bindValue(':target', $targetId, PDO::PARAM_INT);
        $insertRequest->execute();
        $dbh->commit();

        ddpp_friends_respond('requested|' . $targetId . '|' . $targetName);
    } catch (PDOException $exception) {
        if ($dbh->inTransaction()) {
            $dbh->rollBack();
        }
        ddpp_friends_respond('error||');
    }
}

if ($action === 'accept') {
    $ids = ddpp_friends_parse_id_list(isset($_GET['ids']) && is_string($_GET['ids']) ? $_GET['ids'] : '');
    if (count($ids) === 0) {
        ddpp_friends_respond('');
    }

    $pendingQuery = $dbh->prepare(
        'SELECT u.ID, u.USERNAME
         FROM friend_requests r
         INNER JOIN users u ON u.ID = r.USER_ID
         WHERE r.USER_ID = :requester AND r.FRIEND_ID = :owner
         LIMIT 1'
    );
    $deleteRequests = $dbh->prepare(
        'DELETE FROM friend_requests
         WHERE (USER_ID = ? AND FRIEND_ID = ?) OR (USER_ID = ? AND FRIEND_ID = ?)'
    );
    $insertFriends = $dbh->prepare(
        'INSERT IGNORE INTO friendships (USER_ID, FRIEND_ID, IS_BEST)
         VALUES (?, ?, 0), (?, ?, 0)'
    );

    $rows = array();
    try {
        $dbh->beginTransaction();
        foreach ($ids as $id) {
            $pendingQuery->execute(array(':requester' => $id, ':owner' => $meId));
            $requester = $pendingQuery->fetch(PDO::FETCH_ASSOC);
            $pendingQuery->closeCursor();
            if (!$requester) {
                continue;
            }

            $deleteRequests->execute(array($meId, $id, $id, $meId));
            $insertFriends->execute(array($meId, $id, $id, $meId));
            $rows[] = array((int)$requester['ID'], $requester['USERNAME']);
        }
        $dbh->commit();
    } catch (PDOException $exception) {
        if ($dbh->inTransaction()) {
            $dbh->rollBack();
        }
        ddpp_friends_respond('ERR');
    }

    ddpp_friends_respond(ddpp_friends_encode_rows($rows));
}

if ($action === 'deny') {
    $ids = ddpp_friends_parse_id_list(isset($_GET['ids']) && is_string($_GET['ids']) ? $_GET['ids'] : '');
    $deleteRequest = $dbh->prepare(
        'DELETE FROM friend_requests WHERE USER_ID = :requester AND FRIEND_ID = :owner'
    );
    foreach ($ids as $id) {
        $deleteRequest->execute(array(':requester' => $id, ':owner' => $meId));
    }
    ddpp_friends_respond('OK');
}

if ($action === 'remove') {
    $ids = ddpp_friends_parse_id_list(isset($_GET['ids']) && is_string($_GET['ids']) ? $_GET['ids'] : '');
    $nameQuery = $dbh->prepare('SELECT ID, USERNAME FROM users WHERE ID = :id LIMIT 1');
    $deleteFriend = $dbh->prepare(
        'DELETE FROM friendships
         WHERE (USER_ID = :me AND FRIEND_ID = :friend)
            OR (USER_ID = :friend2 AND FRIEND_ID = :me2)'
    );

    $rows = array();
    foreach ($ids as $id) {
        if ($id === $meId) {
            continue;
        }

        $nameQuery->bindValue(':id', $id, PDO::PARAM_INT);
        $nameQuery->execute();
        $friend = $nameQuery->fetch(PDO::FETCH_ASSOC);
        $nameQuery->closeCursor();
        if (!$friend) {
            continue;
        }

        $deleteFriend->execute(array(':me' => $meId, ':friend' => $id, ':friend2' => $id, ':me2' => $meId));
        $rows[] = array((int)$friend['ID'], $friend['USERNAME']);
    }

    ddpp_friends_respond(ddpp_friends_encode_rows($rows));
}

if ($action === 'best') {
    $targetId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $isBest = isset($_GET['best']) && (int)$_GET['best'] === 1 ? 1 : 0;
    if ($targetId <= 0 || $targetId === $meId) {
        ddpp_friends_respond('ERR');
    }

    $existsQuery = $dbh->prepare(
        'SELECT 1 FROM friendships WHERE USER_ID = :owner AND FRIEND_ID = :friend LIMIT 1'
    );
    $existsQuery->bindValue(':owner', $meId, PDO::PARAM_INT);
    $existsQuery->bindValue(':friend', $targetId, PDO::PARAM_INT);
    $existsQuery->execute();
    if (!$existsQuery->fetchColumn()) {
        ddpp_friends_respond('ERR');
    }

    $update = $dbh->prepare(
        'UPDATE friendships SET IS_BEST = :best WHERE USER_ID = :owner AND FRIEND_ID = :friend'
    );
    $update->bindValue(':best', $isBest, PDO::PARAM_INT);
    $update->bindValue(':owner', $meId, PDO::PARAM_INT);
    $update->bindValue(':friend', $targetId, PDO::PARAM_INT);
    $update->execute();

    ddpp_friends_respond('OK');
}

http_response_code(400);
ddpp_friends_respond('ERR|unknown');
