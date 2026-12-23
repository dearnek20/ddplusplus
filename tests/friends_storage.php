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
check_friends(ddpp_friends_parse_id_list(null) === array(), 'non-string ID list should produce no IDs');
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
    'rows must be encoded as pipe/semicolon records without delimiter injection'
);
check_friends(ddpp_friends_encode_rows(array()) === '', 'empty rows must produce an empty payload');
check_friends(
    ddpp_friends_encode_rows(array(array(5, 'Name'))) === '5|Name',
    'a two-field row must stay backward compatible'
);

$source = file_get_contents(__DIR__ . '/../daisy/main.asc');
check_friends(is_string($source), 'Adobe Media Server source should be readable');
foreach (array('_UFG', '_UFR', '_UFO', '_UFQ', '_UFA', '_UFD', '_UFSB') as $method) {
    check_friends(
        strpos($source, 'methodName == "' . $method . '"') !== false,
        'friend handler must exist: ' . $method
    );
}
check_friends(
    strpos($source, 'friendsRequest(targetClient, "&action=list"') !== false &&
    strpos($source, 'friendsRequest(targetClient, "&action=requests"') !== false &&
    strpos($source, 'client.friendsPayload = this.friends == undefined ? "" : String(this.friends);') !== false &&
    strpos($source, 'client.friendRequestsPayload = this.friendrequests == undefined ? "" : String(this.friendrequests);') !== false,
    'friend lists must be cached from the login LoadVars payload and refreshed through the friends API'
);
check_friends(
    strpos($source, 'targetClient.call(method, null, value);') !== false &&
    strpos($source, 'refreshFriendCaches(targetClient);') !== false,
    'online players must receive friend list push events and have their cache refreshed'
);
check_friends(
    strpos($source, 'client.call("_UFLD", null, removedId);') !== false,
    'removing a friend must update the local client list'
);
check_friends(
    strpos($source, 'application.clients[i].call("_LC", null, client.smeshID, arguments[0], arguments[1]);') !== false,
    'room changes must be broadcast with owner, location and changes arguments'
);

$schema = file_get_contents(__DIR__ . '/../dump.sql');
check_friends(
    is_string($schema) &&
    strpos($schema, 'CREATE TABLE `friendships`') !== false &&
    strpos($schema, 'CREATE TABLE `friend_requests`') !== false,
    'fresh database dump must contain the friend tables'
);
$migration = file_get_contents(__DIR__ . '/../misc/migrations/002-friends.sql');
check_friends(
    is_string($migration) &&
    strpos($migration, 'CREATE TABLE IF NOT EXISTS `friendships`') !== false &&
    strpos($migration, 'CREATE TABLE IF NOT EXISTS `friend_requests`') !== false,
    'existing installations must be able to add the friend tables with migration 002'
);
$kek = file_get_contents(__DIR__ . '/../api/kek.php');
check_friends(
    is_string($kek) &&
    strpos($kek, "\$userData['friends']") !== false &&
    strpos($kek, "\$userData['friendrequests']") !== false,
    'the login payload must contain cached friends and incoming requests'
);

echo "Friends storage and AMS handler tests passed." . PHP_EOL;
