<?php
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

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

if (
    !isset($_POST['ticket'], $_POST['action']) ||
    !is_string($_POST['ticket']) ||
    !is_string($_POST['action'])
) {
    http_response_code(400);
    exit;
}

$ticket = trim($_POST['ticket']);
if ($ticket === '' || strlen($ticket) > 255) {
    http_response_code(400);
    exit;
}

try {
    $meQuery = $dbh->prepare('SELECT ID FROM users WHERE TICKET = :ticket LIMIT 1');
    $meQuery->bindValue(':ticket', $ticket, PDO::PARAM_STR);
    $meQuery->execute();
    $meId = (int)$meQuery->fetchColumn();

    if ($meId <= 0) {
        http_response_code(401);
        exit;
    }

    $action = $_POST['action'];

    if ($action === 'list' || $action === 'requests') {
        $stored = ddpp_friends_store_access(
            function (&$state) use ($meId) {
                return ddpp_friends_get_user_data($state, $meId);
            },
            false
        );

        if ($action === 'list') {
            $rows = ddpp_friends_get_named_rows($dbh, $stored['friends'], true);
        } else {
            $rows = ddpp_friends_get_named_rows($dbh, $stored['requests'], false);
        }

        ddpp_friends_respond(ddpp_friends_encode_rows($rows));
    }

    if ($action === 'search') {
        $filter = isset($_POST['q']) && is_string($_POST['q']) ? trim($_POST['q']) : '';
        if (
            mb_strlen($filter, 'UTF-8') < 3 ||
            strlen($filter) > 100 ||
            preg_match('//u', $filter) !== 1
        ) {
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
        $targetId = ddpp_friends_parse_single_id(
            isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : ''
        );

        if ($targetId <= 0 || $targetId === $meId) {
            ddpp_friends_respond('self||');
        }

        $targetQuery = $dbh->prepare('SELECT USERNAME FROM users WHERE ID = :id LIMIT 1');
        $targetQuery->bindValue(':id', $targetId, PDO::PARAM_INT);
        $targetQuery->execute();
        $targetName = $targetQuery->fetchColumn();

        if ($targetName === false) {
            ddpp_friends_respond('notfound||');
        }

        $result = ddpp_friends_store_access(
            function (&$state) use ($meId, $targetId) {
                return ddpp_friends_add_request($state, $meId, $targetId);
            },
            true
        );

        ddpp_friends_respond($result . '|' . $targetId . '|' . ddpp_friends_clean_field($targetName));
    }

    if ($action === 'accept') {
        $ids = ddpp_friends_parse_id_list(
            isset($_POST['ids']) && is_string($_POST['ids']) ? $_POST['ids'] : ''
        );

        $accepted = ddpp_friends_store_access(
            function (&$state) use ($meId, $ids) {
                return ddpp_friends_accept_requests($state, $meId, $ids);
            },
            true
        );

        $entries = array();
        foreach ($accepted as $id) {
            $entries[$id] = 0;
        }

        $rows = ddpp_friends_get_named_rows($dbh, $entries, false);
        ddpp_friends_respond(ddpp_friends_encode_rows($rows));
    }

    if ($action === 'deny') {
        $ids = ddpp_friends_parse_id_list(
            isset($_POST['ids']) && is_string($_POST['ids']) ? $_POST['ids'] : ''
        );

        ddpp_friends_store_access(
            function (&$state) use ($meId, $ids) {
                return ddpp_friends_deny_requests($state, $meId, $ids);
            },
            true
        );

        ddpp_friends_respond('OK');
    }

    if ($action === 'remove') {
        $ids = ddpp_friends_parse_id_list(
            isset($_POST['ids']) && is_string($_POST['ids']) ? $_POST['ids'] : ''
        );

        $removed = ddpp_friends_store_access(
            function (&$state) use ($meId, $ids) {
                return ddpp_friends_remove($state, $meId, $ids);
            },
            true
        );

        $entries = array();
        foreach ($removed as $id) {
            $entries[$id] = 0;
        }

        $rows = ddpp_friends_get_named_rows($dbh, $entries, false);
        ddpp_friends_respond(ddpp_friends_encode_rows($rows));
    }

    if ($action === 'best') {
        $targetId = ddpp_friends_parse_single_id(
            isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : ''
        );
        $isBest = isset($_POST['best']) && (string)$_POST['best'] === '1';

        $updated = ddpp_friends_store_access(
            function (&$state) use ($meId, $targetId, $isBest) {
                return ddpp_friends_set_best($state, $meId, $targetId, $isBest);
            },
            true
        );

        ddpp_friends_respond($updated ? 'OK' : 'ERR');
    }

    http_response_code(400);
    ddpp_friends_respond('ERR|unknown');
} catch (Throwable $exception) {
    http_response_code(500);
    ddpp_friends_respond('error||');
}
