<?php
require_once __DIR__ . '/../front/site_url.php';

function check_url($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

check_url(
    ddpp_resolve_public_base_url('https://game.example.test/', 'attacker.test', false) === 'https://game.example.test/',
    'configured HTTPS origin must be used instead of the request Host header'
);
check_url(
    ddpp_resolve_public_base_url('http://127.0.0.1:8080', 'localhost', false) === 'http://127.0.0.1:8080/',
    'configured local origin and port must be preserved'
);
check_url(
    ddpp_resolve_public_base_url(null, 'localhost:8080', false) === 'http://localhost:8080/',
    'localhost should work without additional configuration'
);
check_url(
    ddpp_resolve_public_base_url(null, '[::1]:8080', true) === 'https://[::1]:8080/',
    'IPv6 loopback should work for local development'
);
check_url(
    ddpp_resolve_public_base_url(null, 'attacker.example.test', false) === null,
    'unconfigured public Host header must be rejected'
);
check_url(
    ddpp_resolve_public_base_url(null, 'localhost&game_server=http://evil.test', false) === null,
    'FlashVars parameter injection through Host must be rejected'
);
check_url(
    ddpp_resolve_public_base_url('https://game.example.test/?next=evil', 'localhost', false) === null,
    'configured URL must not contain a query string'
);
check_url(
    ddpp_resolve_public_base_url('https://user@game.example.test/', 'localhost', false) === null,
    'configured URL must not contain user information'
);
check_url(
    ddpp_resolve_public_base_url('javascript://evil.test/', 'localhost', false) === null,
    'non-HTTP schemes must be rejected'
);

echo "Public URL tests passed." . PHP_EOL;
