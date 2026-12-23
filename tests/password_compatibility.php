<?php
require_once __DIR__ . '/../front/password.php';

function check($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . PHP_EOL);
        exit(1);
    }
}

$plainPassword = 'пароль-тест-2026';

// Old format: password_hash(md5(password), PASSWORD_DEFAULT).
$legacyHash = password_hash(md5($plainPassword), PASSWORD_DEFAULT);
$needsUpgrade = false;
check(
    ddpp_verify_password($plainPassword, $legacyHash, $needsUpgrade),
    'legacy password must remain verifiable'
);
check($needsUpgrade, 'legacy password within bcrypt byte limit must be upgraded');

// New format: password_hash(password, PASSWORD_DEFAULT).
$currentHash = password_hash($plainPassword, PASSWORD_DEFAULT);
$needsUpgrade = true;
check(
    ddpp_verify_password($plainPassword, $currentHash, $needsUpgrade),
    'current password hash must verify'
);
check(!$needsUpgrade, 'current hash must not request an unnecessary upgrade');

// Longer legacy inputs must still authenticate, but must not be silently
// truncated when migrated to bcrypt.
$longPassword = str_repeat('😀', 20); // 80 UTF-8 bytes.
$longLegacyHash = password_hash(md5($longPassword), PASSWORD_DEFAULT);
$needsUpgrade = true;
check(
    ddpp_verify_password($longPassword, $longLegacyHash, $needsUpgrade),
    'long legacy password must remain verifiable'
);
check(!$needsUpgrade, 'long legacy password must not be migrated to bcrypt');

$needsUpgrade = false;
check(
    !ddpp_verify_password('incorrect-password', $currentHash, $needsUpgrade),
    'incorrect password must be rejected'
);

echo "Password compatibility tests passed." . PHP_EOL;
