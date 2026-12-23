<?php
require_once __DIR__ . '/../api/loadvars_user.php';

function check_loadvars($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

$user = array(
    'ID' => 42,
    'USERNAME' => 'Тест & User',
    'LEVEL' => '123',
    'REGDATE' => '2020-01-02T03-04-05.0',
    'ROLEFLAGS' => 2,
    'MONEY' => 100,
    'GOLD' => 5,
    'MAGIC' => 7,
    'AVATAR' => 'Body&Part=1+2',
    'INVENTORY' => 'ID>1|IsUsed>0',
    'ISBANNED' => 0,
    'BG' => 339,
    'BGInv' => ';339;349;',
    'BODY_COLOR' => 16762375,
    'LEGS' => 55,
    'LEGS_COLOR' => 16762375,
    'EARS' => 98,
    'EARS_COLOR' => 16762375,
    'EYES' => 91,
    'NOSE' => 68,
    'MOUTH' => 67,
    'PEAK' => 0,
    'HORNS' => 0,
    'HOUSE_ID' => 708,
    'HOUSE_STR' => 'ID:5$x:42&7$y:20;ID:6$x:30$y:10'
);

$payload = ddpp_build_loadvars_user_data($user);
$requiredFields = array(
    'id', 'username', 'level', 'regdate', 'roleflags', 'money', 'gold',
    'magic', 'avatar', 'inventory', 'isbanned', 'bg', 'bginven',
    'body_color', 'legs', 'legs_color', 'ears', 'ears_color', 'eyes',
    'nose', 'mouth', 'peak', 'horns', 'house_id', 'house_str', 'houseStr'
);

foreach ($requiredFields as $field) {
    check_loadvars(array_key_exists($field, $payload), 'missing LoadVars field: ' . $field);
}

check_loadvars(
    $payload['houseStr'] === $payload['house_str'],
    'legacy camelCase houseStr and snake_case house_str aliases must match'
);

$encoded = http_build_query($payload, '', '&');
parse_str($encoded, $decoded);
foreach ($requiredFields as $field) {
    check_loadvars(
        array_key_exists($field, $decoded) && (string)$decoded[$field] === (string)$payload[$field],
        'LoadVars URL encoding round-trip failed for field: ' . $field
    );
}

$source = file_get_contents(__DIR__ . '/../daisy/main.asc');
check_loadvars(
    is_string($source) && strpos($source, 'client.houseStr = this.houseStr;') !== false,
    'test fixture must track the server application LoadVars property'
);

echo "Flash LoadVars contract tests passed." . PHP_EOL;

require __DIR__ . '/friends_storage.php';
