<?php
/**
 * Verify current and legacy DD++ account password hashes.
 *
 * Older releases stored password_hash(md5($password), PASSWORD_DEFAULT).
 * New releases store password_hash($password, PASSWORD_DEFAULT).
 *
 * $needsUpgrade is true for legacy hashes that can safely be rehashed
 * without bcrypt's 72-byte input truncation, and for hashes whose algorithm
 * or options need an update.
 */
function ddpp_verify_password($password, $storedHash, &$needsUpgrade)
{
    $password = (string)$password;
    $storedHash = (string)$storedHash;
    $needsUpgrade = false;

    if (password_verify($password, $storedHash)) {
        $needsUpgrade = password_needs_rehash($storedHash, PASSWORD_DEFAULT);
        return true;
    }

    if (password_verify(md5($password), $storedHash)) {
        $needsUpgrade = strlen($password) <= 72;
        return true;
    }

    return false;
}
