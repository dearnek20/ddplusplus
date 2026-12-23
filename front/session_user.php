<?php
/**
 * Return the currently authenticated account only while the PHP session's
 * ticket still matches the ticket stored for that account.
 */
function ddpp_get_session_user(PDO $dbh)
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (
        !isset($_SESSION['userId'], $_SESSION['ticket']) ||
        !is_string($_SESSION['ticket']) ||
        $_SESSION['ticket'] === '' ||
        strlen($_SESSION['ticket']) > 255
    ) {
        return null;
    }

    $userId = filter_var($_SESSION['userId'], FILTER_VALIDATE_INT);
    if ($userId === false || $userId <= 0) {
        return null;
    }

    $query = $dbh->prepare(
        'SELECT ID, USERNAME, ROLEFLAGS, ISBANNED, LEVEL, REGDATE
         FROM users
         WHERE ID = :id AND TICKET = :ticket
         LIMIT 1'
    );
    $query->bindValue(':id', $userId, PDO::PARAM_INT);
    $query->bindValue(':ticket', $_SESSION['ticket'], PDO::PARAM_STR);
    $query->execute();

    $user = $query->fetch(PDO::FETCH_ASSOC);
    return $user ?: null;
}
