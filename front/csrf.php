<?php
/**
 * Create and validate session-bound CSRF tokens for browser form actions.
 */
function ddpp_csrf_token()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (
        !isset($_SESSION['csrfToken']) ||
        !is_string($_SESSION['csrfToken']) ||
        preg_match('/\A[a-f0-9]{64}\z/D', $_SESSION['csrfToken']) !== 1
    ) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrfToken'];
}

function ddpp_csrf_token_matches($expectedToken, $submittedToken)
{
    return (
        is_string($expectedToken) &&
        is_string($submittedToken) &&
        $expectedToken !== '' &&
        hash_equals($expectedToken, $submittedToken)
    );
}

function ddpp_validate_csrf_token($submittedToken)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['csrfToken']) || !is_string($_SESSION['csrfToken'])) {
        return false;
    }

    return ddpp_csrf_token_matches($_SESSION['csrfToken'], $submittedToken);
}
