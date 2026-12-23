<?php
/**
 * File-backed storage for friends and friendship requests.
 *
 * The MySQL schema deliberately stays untouched. A single JSON file is
 * protected by a stable lock file so concurrent PHP requests cannot overwrite
 * one another's changes.
 */

function ddpp_friends_default_state()
{
    return array(
        'version' => 1,
        'friends' => array(),
        'requests' => array()
    );
}

function ddpp_friends_is_valid_id($value)
{
    if (!is_string($value) && !is_int($value)) {
        return false;
    }

    $value = (string)$value;
    if (preg_match('/\A[1-9][0-9]{0,9}\z/D', $value) !== 1) {
        return false;
    }

    return (int)$value <= 2147483647;
}

function ddpp_friends_parse_single_id($value)
{
    return ddpp_friends_is_valid_id($value) ? (int)$value : 0;
}

/**
 * Parse a comma-separated list of positive 32-bit IDs.
 * Invalid fragments are ignored; duplicates are removed; the list is capped.
 */
function ddpp_friends_parse_id_list($value, $limit = 100)
{
    $ids = array();

    if (!is_string($value) && !is_int($value)) {
        return $ids;
    }

    foreach (explode(',', (string)$value) as $fragment) {
        $fragment = trim($fragment);
        if (!ddpp_friends_is_valid_id($fragment)) {
            continue;
        }

        $id = (int)$fragment;
        $ids[$id] = $id;

        if (count($ids) >= $limit) {
            break;
        }
    }

    return array_values($ids);
}

function ddpp_friends_escape_like($value)
{
    return str_replace(
        array('!', '%', '_'),
        array('!!', '!%', '!_'),
        (string)$value
    );
}

function ddpp_friends_clean_field($value)
{
    return str_replace(
        array('|', ';', "\r", "\n"),
        ' ',
        (string)$value
    );
}

/**
 * Encode rows for the legacy Flash LoadVars protocol.
 * Row separator: ;  Field separator: |
 */
function ddpp_friends_encode_rows(array $rows)
{
    $encodedRows = array();

    foreach ($rows as $row) {
        $fields = array();
        foreach ($row as $field) {
            $fields[] = ddpp_friends_clean_field($field);
        }

        if (count($fields) > 0) {
            $encodedRows[] = implode('|', $fields);
        }
    }

    return implode(';', $encodedRows);
}

function ddpp_friends_storage_directory($override = null)
{
    $directory = $override;

    if ($directory === null || $directory === '') {
        $configured = getenv('DDPP_FRIENDS_STORAGE_DIR');
        $directory = ($configured !== false && trim($configured) !== '')
            ? trim($configured)
            : __DIR__ . DIRECTORY_SEPARATOR . 'friends-storage';
    }

    $directory = rtrim((string)$directory, '/\\');
    if ($directory === '') {
        throw new RuntimeException('Invalid friends storage directory.');
    }

    return $directory;
}

function ddpp_friends_validate_state($state)
{
    if (
        !is_array($state) ||
        !isset($state['version']) ||
        (int)$state['version'] !== 1 ||
        !isset($state['friends']) ||
        !is_array($state['friends']) ||
        !isset($state['requests']) ||
        !is_array($state['requests'])
    ) {
        throw new RuntimeException('Friends storage has an unsupported format.');
    }

    foreach (array('friends', 'requests') as $section) {
        foreach ($state[$section] as $ownerId => $entries) {
            if (!ddpp_friends_is_valid_id($ownerId) || !is_array($entries)) {
                throw new RuntimeException('Friends storage contains an invalid owner.');
            }

            foreach ($entries as $targetId => $value) {
                if (
                    !ddpp_friends_is_valid_id($targetId) ||
                    (int)$targetId === (int)$ownerId
                ) {
                    throw new RuntimeException('Friends storage contains an invalid relation.');
                }

                if ($section === 'friends') {
                    if (!in_array($value, array(0, 1, false, true, '0', '1'), true)) {
                        throw new RuntimeException('Friends storage contains an invalid favorite flag.');
                    }
                } elseif (!is_int($value) && !ctype_digit((string)$value)) {
                    throw new RuntimeException('Friends storage contains an invalid request timestamp.');
                }
            }
        }
    }

    return $state;
}

/**
 * Read or update the JSON store while holding a stable lock file.
 *
 * The callback receives the state by reference. Mutating operations must set
 * $write to true; read-only operations use a shared lock.
 */
function ddpp_friends_store_access($callback, $write = false, $storageDirectory = null)
{
    if (!is_callable($callback)) {
        throw new InvalidArgumentException('Friends storage callback is not callable.');
    }

    $directory = ddpp_friends_storage_directory($storageDirectory);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create friends storage directory.');
    }

    $lockPath = $directory . DIRECTORY_SEPARATOR . 'friends.lock';
    $dataPath = $directory . DIRECTORY_SEPARATOR . 'friends.json';
    $lock = @fopen($lockPath, 'c');

    if ($lock === false) {
        throw new RuntimeException('Cannot open friends storage lock.');
    }

    @chmod($lockPath, 0600);

    try {
        $lockMode = $write ? LOCK_EX : LOCK_SH;
        if (!flock($lock, $lockMode)) {
            throw new RuntimeException('Cannot lock friends storage.');
        }

        if (is_file($dataPath)) {
            $json = @file_get_contents($dataPath);
            if ($json === false) {
                throw new RuntimeException('Cannot read friends storage.');
            }

            try {
                $state = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException('Friends storage contains invalid JSON.');
            }

            $state = ddpp_friends_validate_state($state);
        } else {
            $state = ddpp_friends_default_state();
        }

        $result = $callback($state);

        if ($write) {
            $json = json_encode(
                $state,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $temporaryPath = @tempnam($directory, '.friends-');
            if ($temporaryPath === false) {
                throw new RuntimeException('Cannot create temporary friends storage file.');
            }

            $written = @file_put_contents($temporaryPath, $json, LOCK_EX);
            if ($written === false || $written !== strlen($json)) {
                @unlink($temporaryPath);
                throw new RuntimeException('Cannot write friends storage.');
            }

            @chmod($temporaryPath, 0600);
            if (!@rename($temporaryPath, $dataPath)) {
                @unlink($temporaryPath);
                throw new RuntimeException('Cannot replace friends storage file.');
            }
        }

        return $result;
    } finally {
        @flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function ddpp_friends_can_add($state, $firstId, $secondId)
{
    $firstCount = isset($state['friends'][$firstId])
        ? count($state['friends'][$firstId])
        : 0;
    $secondCount = isset($state['friends'][$secondId])
        ? count($state['friends'][$secondId])
        : 0;

    return $firstCount < 500 && $secondCount < 500;
}

/**
 * Send a request, or turn a reverse request into a friendship atomically.
 * Returns: requested, accepted, friends, self, or limit.
 */
function ddpp_friends_add_request(array &$state, $fromId, $toId, $createdAt = null)
{
    $fromId = (int)$fromId;
    $toId = (int)$toId;

    if ($fromId <= 0 || $toId <= 0 || $fromId === $toId) {
        return 'self';
    }

    if (
        isset($state['friends'][$fromId][$toId]) ||
        isset($state['friends'][$toId][$fromId])
    ) {
        return 'friends';
    }

    if (isset($state['requests'][$toId][$fromId])) {
        if (!ddpp_friends_can_add($state, $fromId, $toId)) {
            return 'limit';
        }

        unset($state['requests'][$toId][$fromId]);
        unset($state['requests'][$fromId][$toId]);

        if (empty($state['requests'][$toId])) {
            unset($state['requests'][$toId]);
        }
        if (empty($state['requests'][$fromId])) {
            unset($state['requests'][$fromId]);
        }

        if (!isset($state['friends'][$fromId])) {
            $state['friends'][$fromId] = array();
        }
        if (!isset($state['friends'][$toId])) {
            $state['friends'][$toId] = array();
        }

        $state['friends'][$fromId][$toId] = 0;
        $state['friends'][$toId][$fromId] = 0;

        return 'accepted';
    }

    if (!isset($state['requests'][$fromId][$toId])) {
        if (
            count(isset($state['requests'][$fromId]) ? $state['requests'][$fromId] : array()) >= 100 ||
            !ddpp_friends_can_add($state, $fromId, $toId)
        ) {
            return 'limit';
        }

        if (!isset($state['requests'][$fromId])) {
            $state['requests'][$fromId] = array();
        }

        $state['requests'][$fromId][$toId] = $createdAt === null ? time() : (int)$createdAt;
    }

    return 'requested';
}

function ddpp_friends_accept_requests(array &$state, $ownerId, array $requesterIds)
{
    $ownerId = (int)$ownerId;
    $accepted = array();

    foreach ($requesterIds as $requesterId) {
        $requesterId = (int)$requesterId;

        if (
            $requesterId <= 0 ||
            $requesterId === $ownerId ||
            !isset($state['requests'][$requesterId][$ownerId])
        ) {
            continue;
        }

        if (!ddpp_friends_can_add($state, $ownerId, $requesterId)) {
            continue;
        }

        unset($state['requests'][$requesterId][$ownerId]);
        if (empty($state['requests'][$requesterId])) {
            unset($state['requests'][$requesterId]);
        }

        if (!isset($state['friends'][$ownerId])) {
            $state['friends'][$ownerId] = array();
        }
        if (!isset($state['friends'][$requesterId])) {
            $state['friends'][$requesterId] = array();
        }

        $state['friends'][$ownerId][$requesterId] = 0;
        $state['friends'][$requesterId][$ownerId] = 0;
        $accepted[] = $requesterId;
    }

    return $accepted;
}

function ddpp_friends_deny_requests(array &$state, $ownerId, array $requesterIds)
{
    $ownerId = (int)$ownerId;
    $deleted = 0;

    foreach ($requesterIds as $requesterId) {
        $requesterId = (int)$requesterId;

        if (isset($state['requests'][$requesterId][$ownerId])) {
            unset($state['requests'][$requesterId][$ownerId]);
            $deleted++;

            if (empty($state['requests'][$requesterId])) {
                unset($state['requests'][$requesterId]);
            }
        }
    }

    return $deleted;
}

/**
 * Remove only relationships that actually exist. Both directions are removed.
 */
function ddpp_friends_remove(array &$state, $ownerId, array $friendIds)
{
    $ownerId = (int)$ownerId;
    $removed = array();

    foreach ($friendIds as $friendId) {
        $friendId = (int)$friendId;
        if ($friendId <= 0 || $friendId === $ownerId) {
            continue;
        }

        $exists = isset($state['friends'][$ownerId][$friendId]) ||
            isset($state['friends'][$friendId][$ownerId]);

        if (!$exists) {
            continue;
        }

        unset($state['friends'][$ownerId][$friendId]);
        unset($state['friends'][$friendId][$ownerId]);

        if (empty($state['friends'][$ownerId])) {
            unset($state['friends'][$ownerId]);
        }
        if (empty($state['friends'][$friendId])) {
            unset($state['friends'][$friendId]);
        }

        $removed[] = $friendId;
    }

    return $removed;
}

function ddpp_friends_set_best(array &$state, $ownerId, $friendId, $isBest)
{
    $ownerId = (int)$ownerId;
    $friendId = (int)$friendId;

    if (
        $ownerId <= 0 ||
        $friendId <= 0 ||
        $ownerId === $friendId ||
        !isset($state['friends'][$ownerId][$friendId])
    ) {
        return false;
    }

    $state['friends'][$ownerId][$friendId] = $isBest ? 1 : 0;
    return true;
}

function ddpp_friends_get_user_data(array $state, $ownerId)
{
    $ownerId = (int)$ownerId;
    $friends = isset($state['friends'][$ownerId])
        ? $state['friends'][$ownerId]
        : array();
    $requests = array();

    foreach ($state['requests'] as $requesterId => $targets) {
        if (isset($targets[$ownerId])) {
            $requests[(int)$requesterId] = (int)$targets[$ownerId];
        }
    }

    return array(
        'friends' => $friends,
        'requests' => $requests
    );
}

/**
 * Resolve stored IDs to current usernames using bound SQL parameters.
 * Returned rows are [id, username] or [id, username, isBest].
 */
function ddpp_friends_get_named_rows(PDO $dbh, array $relations, $includeBest = false)
{
    $ids = array();
    foreach (array_keys($relations) as $id) {
        if (ddpp_friends_is_valid_id($id)) {
            $ids[] = (int)$id;
        }
    }

    $ids = array_values(array_unique($ids));
    if (count($ids) === 0) {
        return array();
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $query = $dbh->prepare(
        'SELECT ID, USERNAME FROM users WHERE ID IN (' . $placeholders . ') ORDER BY USERNAME ASC'
    );
    $query->execute($ids);

    $rows = array();
    while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
        $id = (int)$row['ID'];
        if ($includeBest) {
            $rows[] = array($id, $row['USERNAME'], !empty($relations[$id]) ? 1 : 0);
        } else {
            $rows[] = array($id, $row['USERNAME']);
        }
    }

    if ($includeBest) {
        usort($rows, function ($first, $second) {
            if ($first[2] !== $second[2]) {
                return $second[2] - $first[2];
            }
            return strcmp((string)$first[1], (string)$second[1]);
        });
    }

    return $rows;
}
