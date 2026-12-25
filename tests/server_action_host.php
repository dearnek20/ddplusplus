<?php
require_once __DIR__ . '/../front/site_url.php';
require_once __DIR__ . '/../front/ServerActionGenerator.php';

function check_server_host($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

check_server_host(
    ddpp_resolve_rtmp_host(null, 'https://game.example.test/', 'internal-web-host', false) === 'game.example.test',
    'RTMP host should use the trusted public URL host, not the web server internal address'
);
check_server_host(
    ddpp_resolve_rtmp_host('ams.example.test', 'https://game.example.test/', 'ignored.test', false) === 'ams.example.test',
    'explicit RTMP host should support a separate Adobe Media Server host'
);
check_server_host(
    ddpp_resolve_rtmp_host(null, null, 'localhost:8080', false) === 'localhost',
    'local development should resolve RTMP to localhost'
);
check_server_host(
    ddpp_resolve_rtmp_host(null, null, '[::1]:8080', true) === '[::1]',
    'IPv6 loopback should remain bracketed for RTMP URLs'
);
check_server_host(
    ddpp_resolve_rtmp_host('rtmp://evil.example.test', null, 'localhost', false) === null,
    'RTMP host setting must not accept a URL or scheme'
);
check_server_host(
    ddpp_resolve_rtmp_host('ams.example.test:1935', null, 'localhost', false) === null,
    'RTMP host setting must not include a port because the protocol port is configured by the generator'
);

function test_rc4($key, $data)
{
    $state = range(0, 255);
    $j = 0;
    $keyLength = strlen($key);

    for ($i = 0; $i < 256; $i++) {
        $j = ($j + $state[$i] + ord($key[$i % $keyLength])) % 256;
        $tmp = $state[$i];
        $state[$i] = $state[$j];
        $state[$j] = $tmp;
    }

    $i = 0;
    $j = 0;
    $output = '';
    for ($position = 0, $length = strlen($data); $position < $length; $position++) {
        $i = ($i + 1) % 256;
        $j = ($j + $state[$i]) % 256;
        $tmp = $state[$i];
        $state[$i] = $state[$j];
        $state[$j] = $tmp;
        $keyByte = $state[($state[$i] + $state[$j]) % 256];
        $output .= chr(ord($data[$position]) ^ $keyByte);
    }

    return $output;
}

$user = array(
    'ID' => 42,
    'USERNAME' => 'Tester & Friend',
    'ROLEFLAGS' => 2,
    'ISBANNED' => 0
);
$xml = ServerActionGenerator::generate($user, 'ticket123', 'ams.example.test');
check_server_host(
    preg_match_all('/<cdata value="([a-f0-9]+)"\s*\/>/', $xml, $matches) === 4,
    'ServerAction response must preserve the four legacy encrypted payloads'
);
check_server_host(
    strpos($xml, '<response NotAuthenticated="false">') !== false,
    'authenticated ServerAction response must explicitly declare NotAuthenticated=false'
);
$systemXml = test_rc4('_level0', hex2bin($matches[1][1]));
check_server_host(
    strpos($systemXml, 'RPath="fs/3p897j5lf4e0j.swf"') !== false &&
    strpos($systemXml, 'RVersion="49"') !== false,
    'encrypted system payload must expose the expected root resource path and version'
);

$serversXml = test_rc4('_level0', hex2bin($matches[1][3]));
check_server_host(
    strpos($serversXml, 'RTMPUrl="rtmp://ams.example.test:1935/daisy"') !== false,
    'encrypted server list should contain the selected public RTMP host and legacy port'
);

echo "ServerAction host tests passed." . PHP_EOL;
