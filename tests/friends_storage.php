<?php
require_once __DIR__ . '/../api/friends_storage.php';

function check_friends($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

check_friends(
    ddpp_friends_parse_id_list('7, 7,abc,0,-1,42, 99999999999,15') === array(7, 42, 15),
    'ID lists must keep only valid unique positive 32-bit IDs'
);
check_friends(ddpp_friends_parse_id_list('') === array(), 'empty ID list should produce no IDs');
check_friends(ddpp_friends_parse_id_list(array(1, 2)) === array(), 'non-scalar ID lists should be rejected');
check_friends(
    ddpp_friends_parse_id_list('1,2,3,4', 2) === array(1, 2),
    'ID lists must be capped by the supplied limit'
);
check_friends(
    ddpp_friends_escape_like('50%_off!') === '50!%!_off!!',
    'LIKE wildcard and escape characters must be escaped'
);

$encoded = ddpp_friends_encode_rows(array(
    array(42, 'Игрок', 1),
    array(7, "bad|name;with\nbreaks", 0),
));
check_friends(
    $encoded === '42|Игрок|1;7|bad name with breaks|0',
    'rows must be encoded without delimiter injection'
);
check_friends(ddpp_friends_encode_rows(array()) === '', 'empty rows must produce an empty payload');

$state = ddpp_friends_default_state();
check_friends(
    ddpp_friends_add_request($state, 10, 20, 100) === 'requested',
    'first request should be created'
);
check_friends(
    ddpp_friends_add_request($state, 10, 20, 101) === 'requested',
    'repeated request should be idempotent'
);
check_friends(
    $state['requests'][10][20] === 100,
    'repeated request must not overwrite the original timestamp'
);
check_friends(
    ddpp_friends_add_request($state, 20, 10, 102) === 'accepted',
    'a reverse request should atomically become a friendship'
);
check_friends(
    isset($state['friends'][10][20]) && isset($state['friends'][20][10]),
    'mutual request must create friendship in both directions'
);
check_friends(
    empty($state['requests'][10]) && empty($state['requests'][20]),
    'mutual request must remove both pending requests'
);
check_friends(
    ddpp_friends_set_best($state, 10, 20, true),
    'a friend can be marked as best friend'
);
check_friends(
    $state['friends'][10][20] === 1 && $state['friends'][20][10] === 0,
    'best-friend flag must be personal to the current account'
);
check_friends(
    !ddpp_friends_set_best($state, 10, 99, true),
    'a non-friend cannot be marked as best friend'
);

check_friends(
    ddpp_friends_add_request($state, 30, 40, 200) === 'requested',
    'request for acceptance test should be created'
);
$accepted = ddpp_friends_accept_requests($state, 40, array(30, 99));
check_friends($accepted === array(30), 'only actual incoming requests may be accepted');
check_friends(
    isset($state['friends'][40][30]) && isset($state['friends'][30][40]),
    'accepting a request must create a symmetric friendship'
);

check_friends(
    ddpp_friends_add_request($state, 50, 60, 300) === 'requested',
    'request for denial test should be created'
);
check_friends(
    ddpp_friends_deny_requests($state, 60, array(50, 99)) === 1,
    'denial should remove only actual incoming requests'
);
check_friends(
    empty($state['requests'][50]),
    'denied request must no longer be pending'
);

$removed = ddpp_friends_remove($state, 10, array(20, 99));
check_friends($removed === array(20), 'remove must return only actual friendships');
check_friends(
    empty($state['friends'][10]) && empty($state['friends'][20]),
    'remove must delete both directions of the friendship'
);
check_friends(
    ddpp_friends_remove($state, 10, array(99)) === array(),
    'removing an unrelated user must not create a false removal event'
);

$userData = ddpp_friends_get_user_data($state, 40);
check_friends(
    isset($userData['friends'][30]),
    'friend lookup must return the owner friend list'
);

$storageDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR .
    'ddpp-friends-tests-' . bin2hex(random_bytes(6));

try {
    $writeResult = ddpp_friends_store_access(
        function (&$storedState) {
            return ddpp_friends_add_request($storedState, 70, 80, 400);
        },
        true,
        $storageDirectory
    );
    check_friends($writeResult === 'requested', 'file storage write should succeed');

    $secondWrite = ddpp_friends_store_access(
        function (&$storedState) {
            return ddpp_friends_add_request($storedState, 81, 82, 500);
        },
        true,
        $storageDirectory
    );
    check_friends($secondWrite === 'requested', 'subsequent write should replace the existing JSON file');

    $readResult = ddpp_friends_store_access(
        function (&$storedState) {
            return ddpp_friends_get_user_data($storedState, 80);
        },
        false,
        $storageDirectory
    );
    check_friends(
        isset($readResult['requests'][70]) && $readResult['requests'][70] === 400,
        'file storage must preserve requests between reads'
    );
    check_friends(
        is_file($storageDirectory . DIRECTORY_SEPARATOR . 'friends.json'),
        'file storage should create its data file'
    );
} finally {
    foreach (glob($storageDirectory . DIRECTORY_SEPARATOR . '*') ?: array() as $file) {
        if (is_file($file)) {
            @unlink($file);
        }
    }
    if (is_dir($storageDirectory)) {
        @rmdir($storageDirectory);
    }
}

$mainSource = file_get_contents(__DIR__ . '/../daisy/main.asc');
check_friends(
    is_string($mainSource) &&
    strpos($mainSource, 'request.sendAndLoad(msHost + "/friends.php", reply, "POST");') !== false &&
    strpos($mainSource, 'function friendsRequest(targetClient, action, parameters, callback)') !== false,
    'AMS must call the friends API using POST'
);
check_friends(
    strpos($mainSource, 'friends[rows[i][0]] = makeFriendRecord') !== false,
    'the friends handler must preserve the legacy ID-keyed object contract'
);

$loginSource = file_get_contents(__DIR__ . '/../api/kek.php');
check_friends(
    is_string($loginSource) &&
    strpos($loginSource, "\$userData['friends']") !== false &&
    strpos($loginSource, "\$userData['friendrequests']") !== false,
    'the login payload must include friends and incoming requests'
);

echo "Friends storage and AMS integration tests passed." . PHP_EOL;
