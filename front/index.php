<?php
session_start();
if (isset($_SESSION["userId"])) {
    header("Location: /game.php");
    exit;
}

require_once __DIR__ . '/ticket.php';
require_once __DIR__ . '/db_connection.php';

if (isset($_POST["username"], $_POST["password"])) {
  $a = $dbh->prepare("SELECT ID, PASSWORD, ROLEFLAGS FROM users WHERE USERNAME = :uname");
  $a->bindParam('uname', $_POST['username']);
  $a->execute();
  $fetched  = $a->fetch(PDO::FETCH_ASSOC);
  if (!$fetched) {
    $error = "Нет такого смешарика";
  } else {
    if (password_verify(md5($_POST["password"]), $fetched["PASSWORD"])) {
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
            <p class="message"><?php if (isset($error)) echo $error; ?></p>
			<h1>Вход</h1>
            <input name='username' placeholder='Логин' /><br/>
            <input name='password' type='password' placeholder='Пароль'  /><br/>
            <br/>
            <button class='meow-btn' type='submit' style="display: inline-block;" name='btnLogin'>Войти</button>&nbsp;<a class='meow-btn' style='background:#ff8787; display: inline-block;' href='/register.php' name='btnReg'>Создать аккаунт</a>
		</form>
	</div>
</body>
</html>
