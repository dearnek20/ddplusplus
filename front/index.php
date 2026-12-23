<?php
session_start();
require_once __DIR__ . '/ticket.php';
require_once __DIR__ . '/db_connection.php';
require_once __DIR__ . '/session_user.php';

if (isset($_SESSION['userId']) || isset($_SESSION['ticket'])) {
    if (ddpp_get_session_user($dbh)) {
        header("Location: /game.php");
        exit;
    }

    // Another login may have rotated this account's game ticket.
    $_SESSION = array();
    session_regenerate_id(true);
}

if (isset($_POST["username"], $_POST["password"])) {
  if (!is_string($_POST["username"]) || !is_string($_POST["password"])) {
    $error = "Неправильные данные";
  } else {
    $a = $dbh->prepare("SELECT ID, PASSWORD, ROLEFLAGS FROM users WHERE USERNAME = :uname");
    $a->bindValue('uname', $_POST['username'], PDO::PARAM_STR);
    $a->execute();
    $fetched = $a->fetch(PDO::FETCH_ASSOC);
    if (!$fetched) {
      $error = "Нет такого смешарика";
    } else {
      $submittedPassword = $_POST["password"];
      $storedHash = (string)$fetched["PASSWORD"];

      // New accounts hash the password directly. Existing installations used
      // password_hash(md5(password)); accept that format and upgrade it on login.
      $passwordVerified = password_verify($submittedPassword, $storedHash);
      $legacyPasswordVerified = false;

      if (!$passwordVerified) {
        $legacyPasswordVerified = password_verify(md5($submittedPassword), $storedHash);
        $passwordVerified = $legacyPasswordVerified;
      }

      if ($passwordVerified) {
        if (
          $legacyPasswordVerified ||
          password_needs_rehash($storedHash, PASSWORD_DEFAULT)
        ) {
          // Bcrypt (the portable PASSWORD_DEFAULT on most supported hosts)
          // uses at most 72 input bytes. New registration enforces that limit.
          // Keep older longer passwords working, but do not migrate them to a
          // hash that would silently truncate their input.
          if (!$legacyPasswordVerified || strlen($submittedPassword) <= 72) {
            $newPasswordHash = password_hash($submittedPassword, PASSWORD_DEFAULT);
            if ($newPasswordHash !== false) {
              $upgrade = $dbh->prepare(
                'UPDATE users SET PASSWORD = :new_hash
                 WHERE ID = :id AND PASSWORD = :old_hash'
              );
              $upgrade->execute(array(
                'new_hash' => $newPasswordHash,
                'id' => (int)$fetched["ID"],
                'old_hash' => $storedHash
              ));
            }
          }
        }

        $token = generateTicket();

        $updTik = $dbh->prepare("UPDATE users SET TICKET = :token WHERE ID = :id");
        $updTik->bindValue(':token', $token, PDO::PARAM_STR);
        $updTik->bindValue(':id', (int)$fetched["ID"], PDO::PARAM_INT);
        $updTik->execute();

        session_regenerate_id(true);
        $_SESSION["userId"] = (int)$fetched["ID"];
        $_SESSION["ticket"] = $token;
        $_SESSION["roleflags"] = (int)$fetched["ROLEFLAGS"];
        header("Location: /");
        exit;
      } else {
        $error = "Неправильный пароль";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>Вход - DD++</title>
    <link rel="icon" type="image/png" href="/favicon.png" />
    <link rel="stylesheet" type="text/css" href="/style.css">
</head>
<body>
    <div class="loginbox">
        <img class="logo" src="/logo.png">
        <form action='' method='POST'>
            <p class="message"><?php if (isset($error)) echo htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
            <h1>Вход</h1>
            <input name='username' placeholder='Логин' /><br/>
            <input name='password' type='password' placeholder='Пароль' /><br/>
            <br/>
            <button class='meow-btn' type='submit' style="display: inline-block;" name='btnLogin'>Войти</button>&nbsp;<a class='meow-btn' style='background:#ff8787; display: inline-block;' href='/register.php' name='btnReg'>Создать аккаунт</a>
        </form>
    </div>
</body>
</html>