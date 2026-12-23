<?php
require_once __DIR__ . '/../front/csrf.php';

function check_csrf($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

$token = str_repeat('a', 64);
check_csrf(
    ddpp_csrf_token_matches($token, $token),
    'matching CSRF token must be accepted'
);
check_csrf(
    !ddpp_csrf_token_matches($token, str_repeat('b', 64)),
    'different CSRF token must be rejected'
);
check_csrf(
    !ddpp_csrf_token_matches($token, ''),
    'empty submitted token must be rejected'
);
check_csrf(
    !ddpp_csrf_token_matches($token, array($token)),
    'array submitted token must be rejected'
);
check_csrf(
    !ddpp_csrf_token_matches('', $token),
    'empty expected token must be rejected'
);

echo "CSRF protection tests passed." . PHP_EOL;
